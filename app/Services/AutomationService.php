<?php
namespace App\Services;

use App\Models\AttendanceSession;
use App\Models\AutomationRun;
use App\Models\Branch;
use App\Models\BranchExpense;
use App\Models\FeeLedgerEntry;
use App\Models\Membership;
use App\Models\MembershipReminder;
use App\Models\RecurringExpenseTemplate;
use App\Models\User;
use App\Notifications\MembershipNotification;
use Carbon\Carbon;

/**
 * Phase 5/6 automations. Every job is deduped (automation_runs /
 * membership_reminders / expense reference) so re-running is always safe.
 * Branch toggles: auto_daily_summary, auto_dues_reminder,
 * auto_absent_alert, auto_vacancy_alert, auto_birthday_wish.
 */
class AutomationService
{
    public static function runAll(?int $branchId = null, bool $force = false): array
    {
        return [
            'recurring_expenses' => self::recurringExpenses($branchId),
            'dues_reminders' => self::duesReminders($branchId, $force),
            'daily_summaries' => self::dailySummaries($branchId, $force),
            'vacancy_alerts' => self::vacancyAlerts($branchId, $force),
            'birthday_wishes' => self::birthdayWishes($branchId, $force),
        ];
    }

    private static function branches(?int $branchId)
    {
        return Branch::where('is_active', true)
            ->when($branchId, fn ($q) => $q->where('id', $branchId))->get();
    }

    private static function staff(Branch $branch)
    {
        return User::where(fn ($q) => $q
            ->where(fn ($w) => $w->where('role', 'owner')->where('id', $branch->owner_id))
            ->orWhere(fn ($w) => $w->where('role', 'manager')->where('branch_id', $branch->id)))
            ->get();
    }

    /** Recurring monthly expenses auto-create on/after their day of month. */
    public static function recurringExpenses(?int $branchId = null): int
    {
        $created = 0;
        $templates = RecurringExpenseTemplate::where('is_active', true)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->get();
        foreach ($templates as $t) {
            if (today()->day < min($t->day_of_month, today()->daysInMonth)) continue;
            $ref = "recurring:{$t->id}:" . today()->format('Y-m');
            $expense = BranchExpense::firstOrCreate(['reference' => $ref], [
                'branch_id' => $t->branch_id, 'category' => $t->category, 'title' => $t->title,
                'amount' => $t->amount,
                'expense_date' => today()->copy()->setDay(min($t->day_of_month, today()->daysInMonth))->toDateString(),
                'payment_mode' => $t->payment_mode, 'notes' => 'Auto-created recurring expense',
                'created_by' => $t->created_by,
            ]);
            if ($expense->wasRecentlyCreated) $created++;
        }
        return $created;
    }

    /** Weekly dues reminder to students with a balance (once per week). */
    public static function duesReminders(?int $branchId = null, bool $force = false): int
    {
        $sent = 0;
        $monday = today()->startOfWeek();
        foreach (self::branches($branchId) as $branch) {
            if (!$branch->auto_dues_reminder && !$force) continue;
            $members = Membership::where('branch_id', $branch->id)
                ->whereIn('status', ['active', 'grace', 'paused'])
                ->whereColumn('total_amount', '>', 'amount_paid')
                ->with(['student', 'seat', 'slot'])->get();
            foreach ($members as $m) {
                $exists = MembershipReminder::where('membership_id', $m->id)
                    ->where('kind', 'dues_weekly')->whereDate('for_end_date', $monday)->exists();
                if ($exists && !$force) continue;
                if (!$exists) MembershipReminder::create(['membership_id' => $m->id,
                    'kind' => 'dues_weekly', 'for_end_date' => $monday->toDateString(), 'sent_at' => now()]);
                $m->student?->notify(new MembershipNotification(
                    'Fee dues reminder — ₹' . number_format($m->balance),
                    "Namaste, ₹" . number_format($m->balance) . " is pending for seat {$m->seat?->seat_number} "
                        . "({$m->slot?->name}) at {$branch->name}. Pay online from My Payments or at the branch.",
                    '/account/payments', 'dues'));
                $sent++;
            }
        }
        return $sent;
    }

    /** Daily owner summary: collection, occupancy, expiring, dues, absent. */
    public static function dailySummaries(?int $branchId = null, bool $force = false): int
    {
        $sent = 0;
        foreach (self::branches($branchId) as $branch) {
            if (!$branch->auto_daily_summary && !$force) continue;
            if (!$force && !AutomationRun::claim('daily_summary', $branch->id, today()->toDateString())) continue;
            $yesterday = today()->subDay();
            $collection = (int) FeeLedgerEntry::where('branch_id', $branch->id)
                ->where('entry_type', 'payment')->whereDate('entry_date', $yesterday)->sum('amount');
            $refunds = (int) FeeLedgerEntry::where('branch_id', $branch->id)
                ->where('entry_type', 'refund')->whereDate('entry_date', $yesterday)->sum('amount');
            $visits = AttendanceSession::where('branch_id', $branch->id)
                ->whereDate('attendance_date', $yesterday)->count();
            $present = AttendanceSession::where('branch_id', $branch->id)
                ->whereIn('status', ['present', 'on_break'])->count();
            $expiring = Membership::where('branch_id', $branch->id)->where('status', 'active')
                ->whereDate('end_date', '>=', today())->whereDate('end_date', '<=', today()->addDays(7))->count();
            $dues = (int) Membership::where('branch_id', $branch->id)
                ->whereIn('status', ['active', 'grace', 'paused'])
                ->get()->sum(fn ($m) => $m->balance);
            $absent = AttendanceService::absentMembers([$branch->id])->count();
            $body = "{$branch->name} daily summary ({$yesterday->format('d M')}): collection ₹"
                . number_format($collection - $refunds) . ", visits {$visits}, present now {$present}, "
                . "expiring in 7 days {$expiring}, total dues ₹" . number_format($dues)
                . ", absent 7+ days {$absent}.";
            foreach (self::staff($branch) as $user) {
                $user->notify(new MembershipNotification('Daily summary — ' . $branch->name, $body, '/panel/attendance', 'summary'));
            }
            $sent++;
        }
        return $sent;
    }

    /** Low occupancy / seat vacancy alert (weekly) when <60% seats allocated. */
    public static function vacancyAlerts(?int $branchId = null, bool $force = false): int
    {
        $sent = 0;
        $monday = today()->startOfWeek();
        foreach (self::branches($branchId) as $branch) {
            if (!$branch->auto_vacancy_alert && !$force) continue;
            $seats = max(1, $branch->activeSeats()->count());
            $allocated = Membership::where('branch_id', $branch->id)->where('status', 'active')
                ->whereDate('start_date', '<=', today())->whereDate('end_date', '>=', today())
                ->distinct()->count('seat_id');
            $percent = (int) round($allocated * 100 / $seats);
            if ($percent >= 60) continue;
            if (!$force && !AutomationRun::claim('vacancy', $branch->id, $monday->toDateString(), "{$percent}%")) continue;
            $body = "{$branch->name} is only {$percent}% allocated ({$allocated}/{$seats} seats). "
                . 'Consider a referral offer, day-pass push, or checking waiting-list students.';
            foreach (self::staff($branch) as $user) {
                $user->notify(new MembershipNotification('Seat vacancy alert — ' . $branch->name, $body, '/panel/seat-map', 'vacancy'));
            }
            $sent++;
        }
        return $sent;
    }

    /** Birthday wishes to students (optional, branch toggle). */
    public static function birthdayWishes(?int $branchId = null, bool $force = false): int
    {
        $sent = 0;
        foreach (self::branches($branchId) as $branch) {
            if (!$branch->auto_birthday_wish && !$force) continue;
            if (!$force && !AutomationRun::claim('birthday', $branch->id, today()->toDateString())) continue;
            $members = Membership::where('branch_id', $branch->id)->where('status', 'active')
                ->whereHas('student', fn ($q) => $q
                    ->whereMonth('date_of_birth', today()->month)
                    ->whereDay('date_of_birth', today()->day))
                ->with('student')->get();
            foreach ($members as $m) {
                $m->student?->notify(new MembershipNotification(
                    'Happy birthday, ' . explode(' ', $m->student->name)[0] . '! 🎂',
                    "Team {$branch->name} wishes you a wonderful birthday and a focused study year. "
                        . 'Your seat is waiting — complete silence, as always.',
                    '/account/attendance', 'birthday'));
                $sent++;
            }
        }
        return $sent;
    }
}
