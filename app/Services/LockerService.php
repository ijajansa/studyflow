<?php
namespace App\Services;

use App\Models\Branch;
use App\Models\Locker;
use App\Models\Membership;
use App\Models\Seat;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Dedicated locker rule.
 *
 * A seat may be shared by different students in different timing slots,
 * but a locker is personal storage (books stay inside) and is dedicated
 * to ONE student across ALL slots for the whole membership date range.
 * A second student on the same seat in another slot must take a
 * different free locker, or no locker at all (and pays no deposit).
 */
class LockerService
{
    /** Create locker rows for every seat locker number in the branch. */
    public static function syncBranch(Branch $branch): void
    {
        $numbers = Seat::where('branch_id', $branch->id)->where('has_locker', true)
            ->whereNotNull('locker_number')->where('locker_number', '!=', '')
            ->pluck('locker_number')->unique();
        foreach ($numbers as $number) {
            Locker::firstOrCreate(
                ['branch_id' => $branch->id, 'number' => $number],
                ['status' => 'active']
            );
        }
    }

    /**
     * Memberships holding this locker against a date range — slot is
     * deliberately ignored: dedicated means every slot is blocked.
     * Released lockers (settlement/cancel/expire) no longer block.
     */
    public static function conflicts(int $lockerId, $start, $end, ?int $excludeMembershipId = null): Collection
    {
        $start = Carbon::parse($start)->toDateString();
        $end = Carbon::parse($end)->toDateString();
        return Membership::where('locker_id', $lockerId)
            ->whereIn('status', Membership::HOLDING)
            ->whereNull('locker_released_at')
            ->when($excludeMembershipId, fn ($q) => $q->where('id', '!=', $excludeMembershipId))
            ->whereDate('start_date', '<=', $end)
            ->where(fn ($q) => $q->whereDate('end_date', '>=', $start)
                ->orWhereDate('grace_until', '>=', $start))
            ->with(['student', 'slot'])
            ->get()
            ->filter(fn (Membership $m) => $m->seatHeldUntil()->toDateString() >= $start)
            ->values();
    }

    public static function isAvailable(int $lockerId, $start, $end, ?int $excludeMembershipId = null): bool
    {
        $locker = Locker::find($lockerId);
        return $locker && $locker->status === 'active'
            && self::conflicts($lockerId, $start, $end, $excludeMembershipId)->isEmpty();
    }

    /** Lockers of a branch with availability for a date range (all slots). */
    public static function optionsFor(Branch $branch, $start, $end, ?int $excludeMembershipId = null): Collection
    {
        self::syncBranch($branch);
        return Locker::where('branch_id', $branch->id)->orderBy('number')->get()
            ->map(function (Locker $locker) use ($start, $end, $excludeMembershipId) {
                $holder = self::conflicts($locker->id, $start, $end, $excludeMembershipId)->first();
                return [
                    'id' => $locker->id, 'number' => $locker->number, 'status' => $locker->status,
                    'available' => $locker->status === 'active' && !$holder,
                    'holder' => $holder ? [
                        'membership_id' => $holder->id, 'code' => $holder->code,
                        'student' => $holder->student?->name, 'slot' => $holder->slot?->name,
                        'until' => $holder->seatHeldUntil()->toDateString(),
                    ] : null,
                ];
            });
    }

    public static function availableLockers(Branch $branch, $start, $end, ?int $excludeMembershipId = null): Collection
    {
        return self::optionsFor($branch, $start, $end, $excludeMembershipId)
            ->where('available', true)->values();
    }

    /**
     * Resolve the locker for a new/changed membership inside the caller's
     * transaction. $lockerId explicit choice, or $wantsLocker auto-pick
     * (seat's own locker first, then any free locker). Returns null when
     * no locker is taken. Throws with a clear message when the chosen /
     * every locker is dedicated to another student.
     */
    public static function resolve(Branch $branch, ?Seat $seat, $start, $end,
        ?int $lockerId, bool $wantsLocker, ?int $excludeMembershipId = null): ?Locker
    {
        if (!$lockerId && !$wantsLocker) return null;
        self::syncBranch($branch);
        if ($lockerId) {
            $locker = Locker::where('id', $lockerId)->lockForUpdate()->first();
            if (!$locker || $locker->branch_id !== $branch->id) {
                throw ValidationException::withMessages(['locker_id' => 'That locker does not belong to this branch.']);
            }
            if ($locker->status !== 'active') {
                throw ValidationException::withMessages(['locker_id' =>
                    "Locker {$locker->number} is {$locker->status} and cannot be assigned. Pick another locker or continue without a locker."]);
            }
            $holder = self::conflicts($locker->id, $start, $end, $excludeMembershipId)->first();
            if ($holder) {
                throw ValidationException::withMessages(['locker_id' =>
                    "Locker {$locker->number} is dedicated to {$holder->student?->name} ({$holder->slot?->name} slot) till " .
                    $holder->seatHeldUntil()->format('d M Y') .
                    " — a locker is personal and blocked in every slot. Pick a different free locker or continue without a locker."]);
            }
            return $locker;
        }
        // Auto-pick: seat's locker first, then any free locker in branch.
        $options = self::optionsFor($branch, $start, $end, $excludeMembershipId);
        $preferred = $seat?->locker_number
            ? $options->firstWhere('number', $seat->locker_number) : null;
        $pick = ($preferred && $preferred['available']) ? $preferred
            : $options->firstWhere('available', true);
        if (!$pick) {
            throw ValidationException::withMessages(['locker_id' =>
                'No free locker in this branch for those dates — every locker is dedicated to a student. Continue without a locker (no deposit) or join the waiting list.']);
        }
        return Locker::where('id', $pick['id'])->lockForUpdate()->firstOrFail();
    }

    /** Release a membership's locker (settlement / cancel / expire). */
    public static function release(Membership $membership): void
    {
        if ($membership->locker_id && !$membership->locker_released_at) {
            $membership->update(['locker_released_at' => now()]);
        }
    }

    /**
     * Assign / change / remove a locker on an existing membership.
     * Deposit charge is handled by the caller when a locker is newly taken
     * and no deposit is held.
     */
    public static function assign(Membership $membership, ?int $lockerId): Membership
    {
        return DB::transaction(function () use ($membership, $lockerId) {
            $m = Membership::where('id', $membership->id)->lockForUpdate()->with('branch')->firstOrFail();
            if (!$lockerId) {
                $m->update(['locker_id' => null, 'locker_number' => null, 'locker_released_at' => now()]);
                return $m->fresh();
            }
            $locker = self::resolve($m->branch, $m->seat, $m->start_date,
                $m->seatHeldUntil(), $lockerId, true, $m->id);
            $m->update(['locker_id' => $locker->id, 'locker_number' => $locker->number,
                'locker_released_at' => null]);
            return $m->fresh();
        });
    }
}
