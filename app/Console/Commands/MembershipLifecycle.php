<?php
namespace App\Console\Commands;
use App\Models\Membership;
use App\Models\MembershipReminder;
use App\Services\LedgerService;
use App\Services\MembershipService;
use Illuminate\Console\Command;
/** Daily: renewal reminders 7/3/1, expiry->grace (seat held), grace end->expired+waiting list, late fees. */
class MembershipLifecycle extends Command
{
    protected $signature = 'studyflow:membership-lifecycle';
    protected $description = 'Renewal reminders, grace/expiry, late fees, waiting list alerts';
    private function remind(Membership $m, string $kind, string $title, string $body, string $url = '/account/memberships'): bool
    {
        if (MembershipReminder::where('membership_id',$m->id)->where('kind',$kind)->whereDate('for_end_date',$m->end_date)->exists()) return false;
        MembershipReminder::create(['membership_id'=>$m->id,'kind'=>$kind,'for_end_date'=>$m->end_date->toDateString(),'sent_at'=>now()]);
        MembershipService::notify($m->student,$title,$body,$url,'expiry');
        return true;
    }
    public function handle(): int
    {
        $reminded=0;$graced=0;$expired=0;$lateFees=0;
        foreach ([7,3,1] as $days) {
            $members = Membership::where('status','active')->whereDate('end_date',today()->addDays($days))
                ->with(['student','branch','slot','seat'])->get();
            foreach ($members as $m) {
                if ($this->remind($m,"renew_{$days}",'Renewal reminder',
                    "Your seat {$m->seat?->seat_number} ({$m->slot->name}) at {$m->branch->name} expires on {$m->end_date->format('d M Y')} ({$days} day(s) left). Renew online or at the branch to keep your seat.",
                    "/account/memberships/{$m->id}/renew")) { $reminded++; if($days<=3) $m->update(['expiry_reminded_at'=>now()]); }
            }
        }
        $finished = Membership::whereIn('status',['active','paused'])->whereDate('end_date','<',today())
            ->with(['student','branch','slot','seat'])->get();
        foreach ($finished as $m) {
            $graceDays=(int)($m->branch->grace_days ?? 3);
            $graceUntil=$m->end_date->copy()->addDays($graceDays);
            if ($graceDays>0 && today()->lte($graceUntil)) {
                $m->update(['status'=>'grace','grace_until'=>$graceUntil->toDateString()]); $graced++;
                $this->remind($m,'expired','Membership expired — grace period',
                    "Your {$m->slot->name} membership at {$m->branch->name} ended on {$m->end_date->format('d M Y')}. Seat {$m->seat?->seat_number} is held for you till {$graceUntil->format('d M Y')} — renew before then to keep it.",
                    "/account/memberships/{$m->id}/renew");
            } else { $this->expire($m); $expired++; }
        }
        foreach (Membership::where('status','grace')->with(['student','branch','slot','seat'])->get() as $m) {
            if ($m->grace_until && today()->gt($m->grace_until)) { $this->expire($m); $expired++; }
            elseif ($m->grace_until && today()->isSameDay($m->grace_until)) {
                if ($this->remind($m,'grace_last','Last day to renew',
                    "Today is the last grace day for seat {$m->seat?->seat_number} ({$m->slot->name}) at {$m->branch->name}. Renew today or the seat will be released.",
                    "/account/memberships/{$m->id}/renew")) $reminded++;
            }
        }
        Membership::whereIn('status',['active','paused','grace','expired'])
            ->whereColumn('total_amount','>','amount_paid')->with(['branch','student'])
            ->each(function($m) use (&$lateFees){ if(LedgerService::applyLateFeeIfDue($m)) $lateFees++; });
        $this->info("Reminded {$reminded}; moved to grace {$graced}; expired {$expired}; late fees {$lateFees}.");
        return self::SUCCESS;
    }
    private function expire(Membership $m): void
    {
        $m->update(['status'=>'expired','grace_until'=>null,'locker_released_at'=>now(),
            'deposit_status'=>$m->deposit_status==='held'?'settlement_pending':$m->deposit_status]);
        $this->remind($m,'expired_final','Membership expired',
            "Your {$m->slot->name} membership at {$m->branch->name} has expired and seat {$m->seat?->seat_number} is released. You can renew online if the seat is still free, or visit the branch for locker deposit settlement.",
            "/account/memberships/{$m->id}/renew");
        MembershipService::notifyWaitingList($m->branch,$m->slot);
    }
}
