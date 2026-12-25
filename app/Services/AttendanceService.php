<?php
namespace App\Services;

use App\Models\AttendanceSession;
use App\Models\Branch;
use App\Models\BranchHoliday;
use App\Models\Membership;
use App\Models\TimingSlot;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Phase 4 attendance engine.
 *
 * A student may check in only inside their membership timing slot
 * (plus the branch early-entry grace, default 30 min before slot start).
 * Night slots crossing midnight belong to the evening's attendance date.
 * 24-hours members may check in any time. Breaks are excluded from
 * study minutes; late entry (>15 min after slot start) and overstay
 * (>15 min after slot end) are flagged, never silently hidden.
 */
class AttendanceService
{
    public const LATE_GRACE_MINUTES = 15;
    public const OVERSTAY_GRACE_MINUTES = 15;

    /** Slot occurrence [start, end, attendance_date] containing/nearest $now. */
    public static function slotWindow(TimingSlot $slot, ?Carbon $now = null, int $earlyMinutes = 30): array
    {
        $now = ($now ?? now())->copy();
        $best = null;
        foreach ([-1, 0, 1] as $offset) {
            $date = $now->copy()->startOfDay()->addDays($offset);
            [$start, $end] = self::occurrence($slot, $date);
            if ($now->gte($start->copy()->subMinutes($earlyMinutes)) && $now->lt($end)) {
                return ['start' => $start, 'end' => $end, 'date' => $date, 'open' => true];
            }
            // Remember the next upcoming occurrence for a helpful message.
            if ($start->gt($now) && ($best === null || $start->lt($best['start']))) {
                $best = ['start' => $start, 'end' => $end, 'date' => $date, 'open' => false];
            }
        }
        return $best ?? ['start' => $now, 'end' => $now, 'date' => $now->copy()->startOfDay(), 'open' => false];
    }

    public static function occurrence(TimingSlot $slot, Carbon $date): array
    {
        $start = $date->copy()->startOfDay()->setTimeFromTimeString(substr($slot->start_time, 0, 8));
        if ($slot->is_24h) {
            return [$date->copy()->startOfDay(), $date->copy()->startOfDay()->addDay()];
        }
        $end = $date->copy()->startOfDay()->setTimeFromTimeString(substr($slot->end_time, 0, 8));
        if ($end->lte($start)) $end->addDay(); // 22:00-00:00 and 22:00-02:00 wrap
        return [$start, $end];
    }

    public static function ensureTokens(Membership $m): Membership
    {
        if (!$m->attendance_token) $m->forceFill(['attendance_token' => Str::random(40)])->save();
        if ($m->branch && !$m->branch->checkin_token) {
            $m->branch->forceFill(['checkin_token' => Str::random(40)])->save();
        }
        return $m;
    }

    public static function openSession(Membership $m): ?AttendanceSession
    {
        return AttendanceSession::where('membership_id', $m->id)
            ->whereIn('status', ['present', 'on_break'])->latest('id')->first();
    }

    /**
     * @throws RuntimeException with a student-friendly reason when blocked.
     */
    public static function checkIn(Membership $m, string $source = 'self', ?int $byUserId = null, bool $force = false, ?Carbon $now = null): AttendanceSession
    {
        $now = ($now ?? now())->copy();
        $m->loadMissing(['branch', 'seat', 'slot', 'student']);
        if (!in_array($m->status, ['active', 'grace'], true)) {
            throw new RuntimeException("Membership is {$m->status} — check-in needs an active membership.");
        }
        if (!$m->slot || !$m->branch) throw new RuntimeException('Membership has no branch/timing slot.');
        if (self::openSession($m)) throw new RuntimeException('Already checked in — check out first.');

        $early = (int) ($m->branch->checkin_early_minutes ?? 30);
        $window = self::slotWindow($m->slot, $now, $early);
        if (!$window['open'] && !$force) {
            throw new RuntimeException(
                "Your {$m->slot->name} slot ({$m->slot->time_label}) is not open now. "
                . 'Next check-in opens ' . $window['start']->copy()->subMinutes($early)->format('d M, g:i A') . '.'
            );
        }
        $date = $window['date'];
        $validUntil = $m->status === 'grace' && $m->grace_until ? $m->grace_until : $m->end_date;
        if ($date->lt($m->start_date->copy()->startOfDay()) || $date->gt($validUntil->copy()->startOfDay())) {
            throw new RuntimeException('Membership is not valid for today — please renew at the branch.');
        }
        $holiday = BranchHoliday::where('branch_id', $m->branch_id)
            ->whereDate('holiday_date', $date)->first();
        if ($holiday && !$force) {
            throw new RuntimeException("Branch is closed today ({$holiday->title}). See you next study day!");
        }

        $lateMinutes = max(0, (int) $window['start']->diffInMinutes($now, false));
        return DB::transaction(function () use ($m, $source, $byUserId, $now, $window, $date, $lateMinutes) {
            // Re-check inside the transaction so double-taps cannot create two open sessions.
            $open = AttendanceSession::where('membership_id', $m->id)
                ->whereIn('status', ['present', 'on_break'])->lockForUpdate()->exists();
            if ($open) throw new RuntimeException('Already checked in — check out first.');
            return AttendanceSession::create([
                'membership_id' => $m->id, 'student_id' => $m->student_id,
                'branch_id' => $m->branch_id, 'seat_id' => $m->seat_id,
                'timing_slot_id' => $m->timing_slot_id,
                'attendance_date' => $date->toDateString(),
                'slot_start_at' => $window['start'], 'slot_end_at' => $window['end'],
                'checked_in_at' => $now, 'status' => 'present', 'source' => $source,
                'is_late' => $lateMinutes > self::LATE_GRACE_MINUTES,
                'late_minutes' => $lateMinutes > self::LATE_GRACE_MINUTES ? $lateMinutes : 0,
                'created_by' => $byUserId,
            ]);
        });
    }

    public static function startBreak(AttendanceSession $s, ?Carbon $now = null): AttendanceSession
    {
        if ($s->status !== 'present') throw new RuntimeException('Break can start only while present.');
        $s->update(['status' => 'on_break', 'break_started_at' => $now ?? now(),
            'break_count' => $s->break_count + 1]);
        return $s->fresh();
    }

    public static function endBreak(AttendanceSession $s, ?Carbon $now = null): AttendanceSession
    {
        if ($s->status !== 'on_break' || !$s->break_started_at) throw new RuntimeException('No break is running.');
        $now = ($now ?? now())->copy();
        $mins = max(0, (int) $s->break_started_at->diffInMinutes($now));
        $s->update(['status' => 'present', 'break_started_at' => null,
            'break_minutes' => $s->break_minutes + $mins]);
        return $s->fresh();
    }

    public static function checkOut(AttendanceSession $s, ?Carbon $now = null, bool $auto = false): AttendanceSession
    {
        if (!$s->is_present) throw new RuntimeException('Already checked out.');
        $now = ($now ?? now())->copy();
        if ($s->status === 'on_break' && $s->break_started_at) {
            $s->break_minutes += max(0, (int) $s->break_started_at->diffInMinutes($now));
            $s->break_started_at = null;
        }
        $overstay = max(0, (int) $s->slot_end_at->diffInMinutes($now, false));
        $gross = max(0, (int) $s->checked_in_at->diffInMinutes($now));
        $s->forceFill([
            'checked_out_at' => $now,
            'status' => $auto ? 'auto_closed' : 'completed',
            'is_overstay' => $overstay > self::OVERSTAY_GRACE_MINUTES,
            'overstay_minutes' => $overstay > self::OVERSTAY_GRACE_MINUTES ? $overstay : 0,
            'study_minutes' => max(0, $gross - (int) $s->break_minutes),
            'notes' => $auto ? trim(($s->notes ?? '') . ' Auto-closed after slot end.') : $s->notes,
        ])->save();
        return $s->fresh();
    }

    /** Close forgotten sessions 2h after slot end, capped at slot end. */
    public static function autoCloseStale(?Carbon $now = null): int
    {
        $now = ($now ?? now())->copy();
        $count = 0;
        AttendanceSession::whereIn('status', ['present', 'on_break'])
            ->where('slot_end_at', '<', $now->copy()->subHours(2))
            ->chunkById(100, function ($sessions) use (&$count) {
                foreach ($sessions as $s) {
                    self::checkOut($s, $s->slot_end_at->copy(), auto: true);
                    $count++;
                }
            });
        return $count;
    }

    /** Study minutes + visits + streak for a student. */
    public static function studentSummary(int $studentId, ?Carbon $now = null): array
    {
        $now = ($now ?? now())->copy();
        $sum = function (Carbon $from, Carbon $to) use ($studentId) {
            return AttendanceSession::where('student_id', $studentId)
                ->whereDate('attendance_date', '>=', $from->toDateString())
                ->whereDate('attendance_date', '<=', $to->toDateString())
                ->get()->sum(fn ($s) => $s->live_study_minutes);
        };
        $days = AttendanceSession::where('student_id', $studentId)
            ->whereDate('attendance_date', '>=', $now->copy()->subDays(90)->toDateString())
            ->distinct()->pluck('attendance_date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())->flip();
        $streak = 0;
        $cursor = $now->copy()->startOfDay();
        if (!isset($days[$cursor->toDateString()])) $cursor->subDay(); // streak survives until end of today
        while (isset($days[$cursor->toDateString()])) { $streak++; $cursor->subDay(); }

        return [
            'today_minutes' => (int) $sum($now, $now),
            'week_minutes' => (int) $sum($now->copy()->startOfWeek(), $now->copy()->endOfWeek()),
            'month_minutes' => (int) $sum($now->copy()->startOfMonth(), $now->copy()->endOfMonth()),
            'visits_month' => AttendanceSession::where('student_id', $studentId)
                ->whereDate('attendance_date', '>=', $now->copy()->startOfMonth()->toDateString())->count(),
            'streak_days' => $streak,
        ];
    }

    /** Live occupancy for one branch: present now, expected by slot, peak hours. */
    public static function occupancy(Branch $branch, ?Carbon $now = null): array
    {
        $now = ($now ?? now())->copy();
        $present = AttendanceSession::where('branch_id', $branch->id)
            ->whereIn('status', ['present', 'on_break'])->with(['student', 'seat', 'slot'])->get();
        $activeSeats = max(1, $branch->activeSeats()->count());

        $bySlot = TimingSlot::where('is_active', true)
            ->where(fn ($q) => $q->where('is_standard', true)->orWhere('branch_id', $branch->id)
                ->orWhere('owner_id', $branch->owner_id))
            ->orderBy('sort_order')->get()
            ->map(function ($slot) use ($branch, $present, $now) {
                $expected = Membership::where('branch_id', $branch->id)
                    ->where('timing_slot_id', $slot->id)->whereIn('status', ['active', 'grace'])
                    ->whereDate('start_date', '<=', $now)->whereDate('end_date', '>=', $now->copy()->subDays(7))
                    ->count();
                $here = $present->where('timing_slot_id', $slot->id)->count();
                return [
                    'slot_id' => $slot->id, 'slot' => $slot->name, 'time_label' => $slot->time_label,
                    'present' => $here, 'expected' => $expected,
                    'occupancy_percent' => $expected > 0 ? (int) round($here * 100 / $expected) : 0,
                    'open_now' => self::slotWindow($slot, $now, (int) ($branch->checkin_early_minutes ?? 30))['open'],
                ];
            })->values()->all();

        // Peak hours: average sessions overlapping each clock hour, last 14 days.
        $recent = AttendanceSession::where('branch_id', $branch->id)
            ->where('checked_in_at', '>=', $now->copy()->subDays(14))->get(['checked_in_at', 'checked_out_at']);
        $peak = [];
        for ($h = 0; $h < 24; $h++) {
            $hits = $recent->filter(function ($s) use ($h) {
                $in = $s->checked_in_at; $out = $s->checked_out_at ?? $in->copy()->addHours(2);
                // session overlaps hour h on its start day (night wrap counts both sides)
                $startH = (int) $in->format('G');
                $span = max(1, (int) ceil($in->diffInMinutes($out) / 60));
                for ($i = 0; $i < $span; $i++) if (($startH + $i) % 24 === $h) return true;
                return false;
            })->count();
            $peak[] = ['hour' => $h, 'label' => Carbon::createFromTime($h)->format('g A'),
                'avg_present' => round($hits / 14, 1)];
        }

        return [
            'present_now' => $present->count(),
            'on_break' => $present->where('status', 'on_break')->count(),
            'active_seats' => $activeSeats,
            'occupancy_percent' => (int) round($present->count() * 100 / $activeSeats),
            'by_slot' => $bySlot,
            'peak_hours' => $peak,
            'present' => $present->sortByDesc('checked_in_at')->values(),
        ];
    }

    /** Active members who have not visited in $days days (alert list). */
    public static function absentMembers(array $branchIds, int $days = 7, ?Carbon $now = null)
    {
        $now = ($now ?? now())->copy();
        return Membership::whereIn('branch_id', $branchIds)
            ->where('status', 'active')
            ->whereDate('start_date', '<=', $now->copy()->subDays($days))
            ->whereDate('end_date', '>=', $now)
            ->with(['student', 'branch', 'seat', 'slot'])
            ->get()
            ->map(function ($m) use ($now) {
                $last = AttendanceSession::where('membership_id', $m->id)->max('attendance_date');
                // Computed display values only — there are no last_visit /
                // days_absent columns. Mark them as "original" so a later
                // save() (e.g. absent_alerted_at in AttendanceAlerts) does
                // not try to UPDATE non-existent columns (MySQL 1054).
                $m->last_visit = $last ? Carbon::parse($last)->toDateString() : null;
                $m->days_absent = $last
                    ? (int) Carbon::parse($last)->diffInDays($now->copy()->startOfDay())
                    : (int) $m->start_date->diffInDays($now->copy()->startOfDay());
                $m->syncOriginalAttributes(['last_visit', 'days_absent']);
                return $m;
            })
            ->filter(fn ($m) => $m->days_absent >= $days)
            ->sortByDesc('days_absent')->values();
    }

    public static function fmtMinutes(int $mins): string
    {
        if ($mins < 60) return $mins . ' min';
        $h = intdiv($mins, 60); $m = $mins % 60;
        return $m ? "{$h}h {$m}m" : "{$h}h";
    }
}
