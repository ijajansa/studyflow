<?php
namespace App\Console\Commands;

use App\Models\Branch;
use App\Models\User;
use App\Notifications\MembershipNotification;
use App\Services\AttendanceService;
use Illuminate\Console\Command;

class AttendanceAlerts extends Command
{
    protected $signature = 'studyflow:attendance-alerts';
    protected $description = 'Auto-close forgotten check-ins and alert owners about members absent 7+ days';

    public function handle(): int
    {
        $closed = AttendanceService::autoCloseStale();
        $this->info("Auto-closed {$closed} stale session(s).");

        $absent = AttendanceService::absentMembers(
            Branch::where('auto_absent_alert', true)->pluck('id')->all(), 7);
        $alerted = 0;
        foreach ($absent as $m) {
            // Alert once a week per member, not every run.
            if ($m->absent_alerted_at && $m->absent_alerted_at->gt(now()->subDays(7))) continue;
            $recipients = User::where(fn ($q) => $q
                    ->where(fn ($w) => $w->where('role', 'owner')->where('id', $m->branch->owner_id))
                    ->orWhere(fn ($w) => $w->where('role', 'manager')->where('branch_id', $m->branch_id)))
                ->get();
            foreach ($recipients as $r) {
                $r->notify(new MembershipNotification(
                    'Member absent ' . $m->days_absent . ' days: ' . $m->student?->name,
                    $m->student?->name . ' (seat ' . ($m->seat?->seat_number ?? '—') . ', ' . ($m->slot?->name ?? '')
                        . ' slot, ' . $m->branch->name . ') last visited '
                        . ($m->last_visit ?? 'never') . '. A friendly call may save the renewal.',
                    '/panel/attendance', 'attendance'));
            }
            // Update only the real column via query: $m carries computed
            // last_visit/days_absent attributes that must never be persisted.
            $alertedAt = now();
            $m->newQuery()->whereKey($m->getKey())->update(['absent_alerted_at' => $alertedAt]);
            $m->absent_alerted_at = $alertedAt;
            $m->syncOriginalAttribute('absent_alerted_at');
            $alerted++;
        }
        $this->info("Absent-member alerts sent for {$alerted} member(s).");
        return self::SUCCESS;
    }
}
