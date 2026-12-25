<?php
namespace App\Services;

use App\Models\Branch;
use App\Models\Membership;
use App\Models\Seat;
use App\Models\SlotPrice;
use App\Models\TimingSlot;
use App\Models\User;
use App\Models\WaitingListEntry;
use App\Notifications\MembershipNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Seat allocation engine.
 *
 * A seat can serve different students in different timing slots. Two
 * memberships conflict only when ALL of these are true:
 *  - same seat, both in a holding status (pending/active/paused),
 *  - their timing slots overlap on the 24h clock (24h slot blocks all),
 *  - their date ranges overlap.
 * Allocation runs in a transaction with the seat row locked, so two
 * simultaneous admissions for the same seat+slot cannot both succeed.
 */
class MembershipService
{
    public static function endDate(string|Carbon $start, string $duration): Carbon
    {
        $s = Carbon::parse($start)->startOfDay();
        return match ($duration) {
            'day' => $s->copy(),
            'week' => $s->copy()->addDays(6),
            default => $s->copy()->addMonthNoOverflow()->subDay(),
        };
    }

    public static function planFee(Branch $branch, TimingSlot $slot, string $duration): ?int
    {
        $price = SlotPrice::where('branch_id', $branch->id)
            ->where('timing_slot_id', $slot->id)->where('duration', $duration)->value('price');
        return $price === null ? null : (int) $price;
    }

    /** Memberships on this seat that conflict with slot + date range. */
    public static function conflicts(int $seatId, TimingSlot $slot, string|Carbon $start, string|Carbon $end, ?int $excludeId = null)
    {
        $start = Carbon::parse($start)->toDateString();
        $end = Carbon::parse($end)->toDateString();
        return Membership::where('seat_id', $seatId)
            ->whereIn('status', Membership::HOLDING)
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->whereDate('start_date', '<=', $end)
            ->where(fn ($q) => $q->whereDate('end_date', '>=', $start)
                ->orWhereDate('grace_until', '>=', $start))
            ->with('slot')
            ->get()
            ->filter(fn (Membership $m) => $m->slot && SlotOverlap::overlaps($slot, $m->slot)
                && $m->seatHeldUntil()->toDateString() >= $start)
            ->values();
    }

    public static function isSeatAvailable(int $seatId, TimingSlot $slot, $start, $end, ?int $excludeId = null): bool
    {
        return self::conflicts($seatId, $slot, $start, $end, $excludeId)->isEmpty();
    }

    /** Ids of seats in a branch free for slot+dates (active seats only). */
    public static function availableSeatIds(Branch $branch, TimingSlot $slot, $start, $end): array
    {
        $seats = Seat::where('branch_id', $branch->id)->where('status', 'active')->pluck('id');
        $start = Carbon::parse($start)->toDateString();
        $end = Carbon::parse($end)->toDateString();
        $holding = Membership::whereIn('seat_id', $seats)
            ->whereIn('status', Membership::HOLDING)
            ->whereDate('start_date', '<=', $end)
            ->where(fn ($q) => $q->whereDate('end_date', '>=', $start)
                ->orWhereDate('grace_until', '>=', $start))
            ->with('slot')->get();
        $blocked = $holding
            ->filter(fn (Membership $m) => $m->slot && SlotOverlap::overlaps($slot, $m->slot)
                && $m->seatHeldUntil()->toDateString() >= $start)
            ->pluck('seat_id')->unique();
        return $seats->diff($blocked)->values()->all();
    }

    public static function availableCount(Branch $branch, TimingSlot $slot, $start, $end): int
    {
        return count(self::availableSeatIds($branch, $slot, $start, $end));
    }

    /**
     * Create a membership with the seat row locked; throws ValidationException
     * when the seat was just taken for an overlapping slot/date range.
     */
    public static function allocate(array $data): Membership
    {
        return DB::transaction(function () use ($data) {
            $seat = Seat::where('id', $data['seat_id'])->lockForUpdate()->firstOrFail();
            $slot = TimingSlot::findOrFail($data['timing_slot_id']);
            if ($seat->status !== 'active') {
                throw ValidationException::withMessages(['seat_id' => "Seat {$seat->seat_number} is {$seat->status} and cannot be allocated."]);
            }
            $conflicts = self::conflicts($seat->id, $slot, $data['start_date'], $data['end_date'], $data['exclude_id'] ?? null);
            if ($conflicts->isNotEmpty()) {
                throw ValidationException::withMessages(['seat_id' =>
                    "Seat {$seat->seat_number} was just booked for an overlapping timing slot ({$slot->name}). Please pick another seat."]);
            }
            unset($data['exclude_id']);
            $data['code'] ??= self::nextCode();
            // Dedicated locker: separate from the seat, blocked in ALL slots.
            // Only assigned when explicitly wanted/chosen — never auto-taken
            // just because the seat has a locker number.
            $wantsLocker = (bool) ($data['wants_locker'] ?? ((int) ($data['locker_deposit'] ?? 0) > 0));
            unset($data['wants_locker']);
            $branch = Branch::findOrFail($data['branch_id']);
            $locker = LockerService::resolve($branch, $seat, $data['start_date'], $data['end_date'],
                $data['locker_id'] ?? null, $wantsLocker);
            $data['locker_id'] = $locker?->id;
            $data['locker_number'] = $locker?->number;
            $data['locker_released_at'] = null;
            if (!$locker) $data['locker_deposit'] = 0;
            return Membership::create($data);
        });
    }

    /** Re-check + move an existing membership (seat / slot / branch / dates). */
    public static function reallocate(Membership $membership, array $changes): Membership
    {
        return DB::transaction(function () use ($membership, $changes) {
            $seatId = $changes['seat_id'] ?? $membership->seat_id;
            $seat = Seat::where('id', $seatId)->lockForUpdate()->firstOrFail();
            $slot = TimingSlot::findOrFail($changes['timing_slot_id'] ?? $membership->timing_slot_id);
            $start = $changes['start_date'] ?? $membership->start_date;
            $end = $changes['end_date'] ?? $membership->end_date;
            if ($seat->status !== 'active') {
                throw ValidationException::withMessages(['seat_id' => "Seat {$seat->seat_number} is {$seat->status}."]);
            }
            if (self::conflicts($seat->id, $slot, $start, $end, $membership->id)->isNotEmpty()) {
                throw ValidationException::withMessages(['seat_id' =>
                    "Seat {$seat->seat_number} is already booked for an overlapping slot in that date range."]);
            }
            // Dedicated locker handling: seat/slot change keeps the same
            // locker; branch transfer needs a free locker in the new branch;
            // explicit locker_id chooses / removes (null) the locker.
            $branchId = $changes['branch_id'] ?? $membership->branch_id;
            $branch = Branch::findOrFail($branchId);
            $heldUntil = $membership->status === 'grace' && $membership->grace_until
                ? $membership->grace_until : $end;
            if (array_key_exists('locker_id', $changes) || !empty($changes['wants_locker'])) {
                $locker = LockerService::resolve($branch, $seat, $start, $heldUntil,
                    $changes['locker_id'] ?? null, (bool) ($changes['wants_locker'] ?? false), $membership->id);
                $changes['locker_id'] = $locker?->id;
                $changes['locker_number'] = $locker?->number;
                $changes['locker_released_at'] = $locker ? null : now();
            } elseif ($branchId !== $membership->branch_id && $membership->locker_id && !$membership->locker_released_at) {
                $locker = LockerService::resolve($branch, $seat, $start, $heldUntil, null, true, $membership->id);
                $changes['locker_id'] = $locker->id;
                $changes['locker_number'] = $locker->number;
                $changes['locker_released_at'] = null;
            } elseif ($membership->locker_id && !$membership->locker_released_at) {
                $holder = LockerService::conflicts($membership->locker_id, $start, $heldUntil, $membership->id)->first();
                if ($holder) {
                    throw ValidationException::withMessages(['locker_id' =>
                        "Locker {$membership->locker_number} is dedicated to another student in that period. Pick a different locker."]);
                }
            }
            unset($changes['wants_locker']);
            $membership->update($changes);
            return $membership->fresh();
        });
    }

    public static function nextCode(): string
    {
        do {
            $code = 'SFM' . str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT);
        } while (Membership::where('code', $code)->exists());
        return $code;
    }

    public static function notify(User $user, string $title, string $body, ?string $url = null, string $kind = 'membership'): void
    {
        $user->notify(new MembershipNotification($title, $body, $url, $kind));
    }

    /** When a seat frees up, alert the earliest waiting student for branch+slot. */
    public static function notifyWaitingList(Branch $branch, TimingSlot $slot): ?WaitingListEntry
    {
        $entry = WaitingListEntry::where('branch_id', $branch->id)
            ->where('timing_slot_id', $slot->id)->where('status', 'waiting')
            ->orderBy('id')->with('student')->first();
        if (!$entry) return null;
        $entry->update(['status' => 'notified', 'notified_at' => now()]);
        self::notify($entry->student, 'A seat opened up!',
            "A {$slot->name} seat is now available at {$branch->name} ({$branch->city}). Book soon — seats go fast.",
            "/branches/{$branch->slug}/book", 'waiting_list');
        return $entry;
    }

    /** Slots a branch offers: standard + owner/branch custom slots with prices. */
    public static function branchSlots(Branch $branch)
    {
        return TimingSlot::where('is_active', true)
            ->where(fn ($q) => $q->where('is_standard', true)->orWhere('branch_id', $branch->id)
                ->orWhere(fn ($w) => $w->where('owner_id', $branch->owner_id)->whereNull('branch_id')))
            ->orderBy('sort_order')->orderByDesc('id')->get();
    }
}
