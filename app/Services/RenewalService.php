<?php
namespace App\Services;

use App\Models\DepositSettlement;
use App\Models\Membership;
use App\Models\MembershipRenewal;
use App\Models\Seat;
use App\Models\TimingSlot;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Renewal + locker deposit settlement.
 * Renewal extends the same membership (same seat/slot unless changed),
 * charges current plan price in the ledger, records renewal history.
 * Seat conflict is re-checked under lock for the renewal window, so a
 * seat taken by another student after expiry/grace blocks renewal.
 */
class RenewalService
{
    /** Quote without mutating: dates, fees, late fee, deposit, seat availability. */
    public static function quote(Membership $m, string $duration, ?TimingSlot $slot = null, array $lockerOpts = []): array
    {
        $slot ??= $m->slot;
        $branch = $m->branch;
        $planFee = MembershipService::planFee($branch, $slot, $duration);
        $newStart = self::renewalStart($m);
        $newEnd = MembershipService::endDate($newStart, $duration);
        $lateFee = self::lateFeeFor($m);
        $deposit = self::depositToCharge($m, $lockerOpts);
        $seatAvailable = $m->seat_id
            ? MembershipService::isSeatAvailable($m->seat_id, $slot, $newStart, $newEnd, $m->id)
            : false;
        return [
            'new_start' => $newStart->toDateString(), 'new_end' => $newEnd->toDateString(),
            'plan_fee' => $planFee, 'late_fee' => $lateFee, 'deposit' => $deposit,
            'total' => ($planFee ?? 0) + $lateFee + $deposit,
            'seat_available' => $seatAvailable,
            'locker_number' => $m->locker_id && !$m->locker_released_at ? $m->locker_number : null,
            'locker_available' => self::lockerAvailableFor($m, $newStart, $newEnd, $lockerOpts),
            'lockers' => LockerService::optionsFor($branch, $newStart, $newEnd, $m->id),
            'slot_id' => $slot->id, 'slot_name' => $slot->name, 'duration' => $duration,
        ];
    }

    public static function renewalStart(Membership $m): Carbon
    {
        $dayAfterEnd = $m->end_date->copy()->addDay()->startOfDay();
        // Before expiry / in grace: continue seamlessly from day after end.
        // Long expired: restart from today.
        if (in_array($m->status, ['active', 'paused', 'grace', 'pending'], true)) return $dayAfterEnd;
        return $dayAfterEnd->isFuture() ? $dayAfterEnd : today();
    }

    public static function lateFeeFor(Membership $m): int
    {
        $branch = $m->branch;
        if (!$branch || (int) $branch->late_fee_amount <= 0) return 0;
        if (today()->lte($m->end_date->copy()->addDays((int) $branch->late_fee_after_days))) return 0;
        // Already charged for this period by lifecycle/dues run?
        $ref = "late:{$m->id}:{$m->end_date->toDateString()}";
        if (\App\Models\FeeLedgerEntry::where('reference', $ref)->exists()) return 0;
        return (int) $branch->late_fee_amount;
    }

    /** Deposit already held for a dedicated locker (incl. legacy rows). */
    public static function depositHeld(Membership $m): bool
    {
        return $m->deposit_status === 'held'
            || ($m->deposit_status === 'none' && (int) $m->locker_deposit > 0 && $m->locker_number);
    }

    public static function depositToCharge(Membership $m, array $lockerOpts = []): int
    {
        if (self::depositHeld($m) && $m->locker_id && !$m->locker_released_at) return 0;
        $wants = !empty($lockerOpts['locker_id']) || !empty($lockerOpts['wants_locker'])
            || (self::depositHeld($m) && $m->locker_id && !$m->locker_released_at);
        if (!$wants) return 0;
        return self::depositHeld($m) ? 0 : (int) $m->branch->locker_deposit;
    }

    public static function lockerAvailableFor(Membership $m, $start, $end, array $lockerOpts = []): bool
    {
        if (!empty($lockerOpts['locker_id'])) {
            return LockerService::isAvailable((int) $lockerOpts['locker_id'], $start, $end, $m->id);
        }
        if ($m->locker_id && !$m->locker_released_at) {
            return LockerService::conflicts($m->locker_id, $start, $end, $m->id)->isEmpty();
        }
        if (!empty($lockerOpts['wants_locker'])) {
            return LockerService::availableLockers($m->branch, $start, $end, $m->id)->isNotEmpty();
        }
        return true; // renewing without a locker is always fine
    }

    /**
     * Execute renewal. $opts: duration, slot (TimingSlot), amount_paid,
     * payment_mode, source (online|backend), created_by, reference.
     */
    public static function renew(Membership $m, array $opts): MembershipRenewal
    {
        $duration = $opts['duration'] ?? $m->plan_duration;
        $slot = $opts['slot'] ?? $m->slot;
        return DB::transaction(function () use ($m, $opts, $duration, $slot) {
            $m = Membership::where('id', $m->id)->lockForUpdate()->with(['branch', 'seat', 'slot', 'student'])->firstOrFail();
            if (!empty($opts['reference'])) {
                $existing = MembershipRenewal::where('reference', $opts['reference'])->first();
                if ($existing) return $existing;
            }
            if (!in_array($m->status, ['active', 'paused', 'grace', 'expired'], true)) {
                throw ValidationException::withMessages(['membership' => "Membership {$m->code} ({$m->status}) cannot be renewed."]);
            }
            if (!$m->seat_id) {
                throw ValidationException::withMessages(['seat_id' => 'No seat assigned to this membership.']);
            }
            $lockerOpts = ['locker_id' => $opts['locker_id'] ?? null, 'wants_locker' => $opts['wants_locker'] ?? false];
            $quote = self::quote($m, $duration, $slot, $lockerOpts);
            if ($quote['plan_fee'] === null) {
                throw ValidationException::withMessages(['plan_duration' => "The {$slot->name} {$duration} plan is not priced for this branch yet."]);
            }
            $seat = Seat::where('id', $m->seat_id)->lockForUpdate()->firstOrFail();
            if ($seat->status !== 'active') {
                throw ValidationException::withMessages(['seat_id' => "Seat {$seat->seat_number} is {$seat->status} and cannot be renewed."]);
            }
            $conflicts = MembershipService::conflicts($seat->id, $slot, $quote['new_start'], $quote['new_end'], $m->id);
            if ($conflicts->isNotEmpty()) {
                throw ValidationException::withMessages(['seat_id' =>
                    "Seat {$seat->seat_number} is no longer available for the {$slot->name} slot in that period — it was allocated to another student. Please visit the branch to pick another seat."]);
            }

            // Dedicated locker: keep it while deposit is held; otherwise
            // only take one when chosen (blocked in every slot).
            $locker = null;
            if ($m->locker_id && !$m->locker_released_at && self::depositHeld($m)
                && empty($lockerOpts['locker_id'])) {
                $holder = LockerService::conflicts($m->locker_id, $quote['new_start'], $quote['new_end'], $m->id)->first();
                if ($holder) {
                    throw ValidationException::withMessages(['locker_id' =>
                        "Locker {$m->locker_number} is dedicated to another student in the renewal period. Pick a different free locker or renew without a locker."]);
                }
                $locker = \App\Models\Locker::find($m->locker_id);
            } elseif (!empty($lockerOpts['locker_id']) || !empty($lockerOpts['wants_locker'])
                || (self::depositHeld($m) && !$m->locker_id)) {
                // Legacy membership with deposit held but no locker row yet:
                // assign a dedicated locker now, deposit carries forward.
                $locker = LockerService::resolve($m->branch, $seat, $quote['new_start'], $quote['new_end'],
                    $lockerOpts['locker_id'] ? (int) $lockerOpts['locker_id'] : null,
                    true, $m->id);
            }
            LedgerService::initialCharges($m, $opts['created_by'] ?? null);
            $previousEnd = $m->end_date->copy();
            $renewal = MembershipRenewal::create([
                'membership_id' => $m->id, 'branch_id' => $m->branch_id,
                'previous_end_date' => $previousEnd->toDateString(),
                'new_start_date' => $quote['new_start'], 'new_end_date' => $quote['new_end'],
                'old_slot_id' => $m->timing_slot_id, 'new_slot_id' => $slot->id,
                'old_duration' => $m->plan_duration, 'new_duration' => $duration,
                'plan_fee' => $quote['plan_fee'], 'late_fee' => $quote['late_fee'],
                'deposit_charged' => $quote['deposit'],
                'amount_paid' => (int) ($opts['amount_paid'] ?? 0),
                'payment_mode' => $opts['payment_mode'] ?? null,
                'source' => $opts['source'] ?? 'backend',
                'reference' => $opts['reference'] ?? null,
                'created_by' => $opts['created_by'] ?? null,
            ]);
            $tag = "renewal:{$renewal->id}";
            LedgerService::add($m, 'charge', 'renewal', $quote['plan_fee'], [
                'reference' => "{$tag}:plan", 'due_date' => $quote['new_start'],
                'notes' => "Renewal — {$slot->name} {$duration} plan till " . Carbon::parse($quote['new_end'])->format('d M Y'),
                'created_by' => $opts['created_by'] ?? null,
            ]);
            if ($quote['late_fee'] > 0) {
                LedgerService::add($m, 'charge', 'late_fee', $quote['late_fee'], [
                    'reference' => "late:{$m->id}:{$previousEnd->toDateString()}",
                    'due_date' => today(), 'notes' => 'Late renewal fee',
                    'created_by' => $opts['created_by'] ?? null,
                ]);
            }
            if ($quote['deposit'] > 0) {
                LedgerService::add($m, 'charge', 'locker_deposit', $quote['deposit'], [
                    'reference' => "{$tag}:deposit", 'due_date' => $quote['new_start'],
                    'notes' => 'Locker deposit (charged again after settlement)',
                    'created_by' => $opts['created_by'] ?? null,
                ]);
            }
            $paid = (int) ($opts['amount_paid'] ?? 0);
            if ($paid > 0) {
                LedgerService::add($m, 'payment', 'payment', $paid, [
                    'reference' => "{$tag}:payment", 'payment_mode' => $opts['payment_mode'] ?? null,
                    'notes' => 'Renewal payment', 'created_by' => $opts['created_by'] ?? null, 'receipt' => true,
                ]);
            }
            $m->update([
                'status' => 'active', 'timing_slot_id' => $slot->id, 'plan_duration' => $duration,
                'end_date' => $quote['new_end'], 'grace_until' => null,
                'renewal_count' => $m->renewal_count + 1, 'last_renewed_at' => now(),
                'expiry_reminded_at' => null,
                'deposit_status' => $locker && ($quote['deposit'] > 0 || self::depositHeld($m))
                    ? 'held' : ($locker ? $m->deposit_status : ($m->deposit_status === 'held' ? 'settlement_pending' : $m->deposit_status)),
                'locker_deposit' => $quote['deposit'] > 0 ? $quote['deposit'] : ($locker ? $m->locker_deposit : 0),
                'locker_id' => $locker?->id,
                'locker_number' => $locker?->number,
                'locker_released_at' => $locker ? null : ($m->locker_released_at ?? now()),
                'payment_mode' => $opts['payment_mode'] ?? $m->payment_mode,
            ]);
            LedgerService::sync($m->fresh());
            MembershipService::notify($m->student, 'Membership renewed',
                "Seat {$seat->seat_number} ({$slot->name}) at {$m->branch->name} is renewed till " .
                Carbon::parse($quote['new_end'])->format('d M Y') . ". Membership {$m->code}.",
                '/account/memberships', 'renewal');
            return $renewal->fresh();
        });
    }

    /**
     * Locker deposit settlement on membership end/cancel.
     * Dues are adjusted from deposit first, then damage; remainder refunded,
     * shortfall stays payable. Ledger: damage charge (if any) + deposit
     * refund credit for deposit minus damage.
     */
    public static function settleDeposit(Membership $m, array $opts): DepositSettlement
    {
        return DB::transaction(function () use ($m, $opts) {
            $m = Membership::where('id', $m->id)->lockForUpdate()->with(['branch', 'student', 'seat'])->firstOrFail();
            if (!empty($opts['reference'])) {
                $existing = DepositSettlement::where('reference', $opts['reference'])->first();
                if ($existing) return $existing;
            }
            if ($m->deposit_status !== 'held' && $m->deposit_status !== 'settlement_pending') {
                throw ValidationException::withMessages(['deposit' => 'No locker deposit is held for this membership.']);
            }
            LedgerService::initialCharges($m, $opts['settled_by'] ?? null);
            $deposit = (int) $m->locker_deposit;
            $damage = max(0, (int) ($opts['damage_deduction'] ?? 0));
            $balanceBefore = LedgerService::balance($m->fresh()); // includes deposit charge
            // After damage charge + full deposit release credit:
            $balanceAfterRelease = $balanceBefore + $damage - $deposit;
            $refund = max(0, -$balanceAfterRelease);
            $payable = max(0, $balanceAfterRelease);
            $duesAdjusted = max(0, $deposit - $damage - $refund);

            $settlement = DepositSettlement::create([
                'membership_id' => $m->id, 'branch_id' => $m->branch_id,
                'deposit_amount' => $deposit,
                'locker_returned' => $opts['locker_returned'] ?? true,
                'condition_note' => $opts['condition_note'] ?? null,
                'damage_deduction' => $damage, 'dues_adjusted' => $duesAdjusted,
                'refund_amount' => $refund, 'payable_amount' => $payable,
                'payment_mode' => $opts['payment_mode'] ?? null,
                'reference' => $opts['reference'] ?? null,
                'settled_by' => $opts['settled_by'] ?? null,
            ]);
            $tag = "settlement:{$settlement->id}";
            if ($damage > 0) {
                LedgerService::add($m, 'charge', 'damage', $damage, [
                    'reference' => "{$tag}:damage", 'due_date' => today(),
                    'notes' => 'Locker damage deduction' . (!empty($opts['condition_note']) ? " — {$opts['condition_note']}" : ''),
                    'created_by' => $opts['settled_by'] ?? null,
                ]);
            }
            // Release the full deposit as a credit, then record cash refund
            // payout as a refund entry — settled balance returns to payable/0.
            if ($deposit > 0) {
                LedgerService::add($m, 'payment', 'deposit_refund', $deposit, [
                    'reference' => "{$tag}:release", 'payment_mode' => $opts['payment_mode'] ?? null,
                    'notes' => 'Locker deposit released' . ($duesAdjusted > 0 ? " (₹" . number_format($duesAdjusted) . " adjusted against dues/damage)" : ''),
                    'created_by' => $opts['settled_by'] ?? null, 'receipt' => true,
                ]);
            }
            if ($refund > 0) {
                LedgerService::add($m, 'refund', 'deposit_refund', $refund, [
                    'reference' => "{$tag}:refund", 'payment_mode' => $opts['payment_mode'] ?? null,
                    'notes' => "Locker deposit refund paid ₹" . number_format($refund),
                    'created_by' => $opts['settled_by'] ?? null, 'receipt' => true,
                ]);
            }
            $m->update([
                'locker_released_at' => now(),
                'deposit_status' => $damage >= $deposit && $deposit > 0 ? 'adjusted' : 'refunded',
                'deposit_deduction' => $damage, 'deposit_refunded' => $refund,
                'settled_at' => now(),
            ]);
            LedgerService::sync($m->fresh());
            MembershipService::notify($m->student, 'Locker deposit settled',
                "Deposit ₹" . number_format($deposit) . " settled for {$m->code}: damage deduction ₹" .
                number_format($damage) . ", dues adjusted ₹" . number_format($duesAdjusted) .
                ", refund ₹" . number_format($refund) . ($payable > 0 ? ", still payable ₹" . number_format($payable) : '') . '.',
                '/account/payments', 'payment');
            return $settlement->fresh();
        });
    }
}
