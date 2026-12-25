<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesBranches;
use App\Models\Locker;
use App\Models\Membership;
use App\Services\LedgerService;
use App\Services\LockerService;
use App\Services\RenewalService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Locker management: a locker is dedicated to ONE student across all
 * timing slots. Occupancy is derived from holding memberships; deposit
 * is charged only when a locker is actually taken.
 */
class LockerController extends Controller
{
    use ScopesBranches;

    public function index(Request $request)
    {
        $branches = $this->branchQuery($request)->orderByDesc('id')->get(['id', 'name', 'city', 'locker_deposit']);
        $branchId = $request->integer('branch_id') ?: $branches->first()?->id;
        $branch = $branchId ? $this->resolveBranch($request, $branchId) : null;
        $lockers = collect();
        $members = collect();
        $counts = ['total' => 0, 'free' => 0, 'occupied' => 0, 'maintenance' => 0];
        if ($branch) {
            LockerService::syncBranch($branch);
            $q = Locker::where('branch_id', $branch->id);
            if ($request->filled('search')) $q->where('number', 'like', '%' . $request->search . '%');
            $all = (clone $q)->orderBy('number')->get();
            $lockers = $all->map(function (Locker $locker) {
                $holder = $locker->currentHolder();
                $state = $locker->status !== 'active' ? $locker->status : ($holder ? 'occupied' : 'free');
                return [
                    'id' => $locker->id, 'number' => $locker->number, 'status' => $locker->status,
                    'state' => $state, 'notes' => $locker->notes,
                    'holder' => $holder ? [
                        'membership_id' => $holder->id, 'code' => $holder->code,
                        'student' => $holder->student?->name, 'phone' => $holder->student?->phone,
                        'seat' => $holder->seat?->seat_number, 'slot' => $holder->slot?->name,
                        'status' => $holder->status,
                        'until' => $holder->seatHeldUntil()->toDateString(),
                        'deposit_status' => $holder->deposit_status,
                    ] : null,
                ];
            });
            if ($request->filled('state')) {
                $lockers = $lockers->where('state', $request->state)->values();
            }
            $counts = [
                'total' => $all->count(),
                'free' => $lockers->where('state', 'free')->count(),
                'occupied' => $lockers->where('state', 'occupied')->count(),
                'maintenance' => $all->where('status', '!=', 'active')->count(),
            ];
            // Holding members who can be assigned / changed / released.
            $members = Membership::where('branch_id', $branch->id)
                ->whereIn('status', Membership::HOLDING)
                ->with(['student', 'seat', 'slot'])->orderByDesc('id')->get()
                ->map(fn ($m) => [
                    'id' => $m->id, 'code' => $m->code, 'student' => $m->student?->name,
                    'seat' => $m->seat?->seat_number, 'slot' => $m->slot?->name,
                    'status' => $m->status, 'locker_id' => $m->locker_released_at ? null : $m->locker_id,
                    'locker_number' => $m->locker_released_at ? null : $m->locker_number,
                    'until' => $m->seatHeldUntil()->toDateString(),
                ]);
        }
        return Inertia::render('panel/lockers', [
            'branches' => $branches, 'branch' => $branch, 'lockers' => $lockers,
            'members' => $members, 'counts' => $counts,
            'filters' => $request->only(['branch_id', 'search', 'state']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'branch_id' => 'required|integer', 'number' => 'required|string|max:20',
            'notes' => 'nullable|string|max:255',
        ]);
        $branch = $this->resolveBranch($request, $data['branch_id']);
        $request->validate([
            'number' => Rule::unique('lockers')->where('branch_id', $branch->id),
        ], ['number.unique' => 'That locker number already exists in this branch.']);
        Locker::create(['branch_id' => $branch->id, 'number' => $data['number'],
            'status' => 'active', 'notes' => $data['notes'] ?? null]);
        return back()->with('success', "Locker {$data['number']} added to {$branch->name}.");
    }

    public function update(Request $request, int $locker)
    {
        $branchIds = $this->branchQuery($request)->pluck('id');
        $model = Locker::whereIn('branch_id', $branchIds)->findOrFail($locker);
        $data = $request->validate([
            'status' => 'required|in:active,maintenance,disabled',
            'notes' => 'nullable|string|max:255',
        ]);
        if ($data['status'] !== 'active' && $model->currentHolder()) {
            return back()->withErrors(['status' =>
                "Locker {$model->number} is dedicated to {$model->currentHolder()->student?->name} — release it before marking {$data['status']}."]);
        }
        $model->update($data);
        return back()->with('success', "Locker {$model->number} is now {$data['status']}.");
    }

    /** Assign / change / release a member's dedicated locker. */
    public function assign(Request $request, int $member)
    {
        $data = $request->validate(['locker_id' => 'nullable']);
        $branchIds = $this->branchQuery($request)->pluck('id');
        $m = Membership::whereIn('branch_id', $branchIds)->with(['branch', 'student', 'seat'])
            ->findOrFail($member);
        abort_unless(in_array($m->status, Membership::HOLDING, true), 422);
        $lockerId = ($data['locker_id'] ?? '') === '' || ($data['locker_id'] ?? '') === 'none'
            ? null : (int) $data['locker_id'];
        $hadLocker = $m->locker_id && !$m->locker_released_at;
        $updated = LockerService::assign($m, $lockerId);
        if ($lockerId && !$hadLocker && !RenewalService::depositHeld($m->fresh())) {
            // Deposit only when a locker is taken and none is held yet.
            $deposit = (int) $m->branch->locker_deposit;
            if ($deposit > 0) {
                LedgerService::initialCharges($updated, $request->user()->id);
                LedgerService::add($updated, 'charge', 'locker_deposit', $deposit, [
                    'reference' => "locker-assign:{$m->id}:{$lockerId}:" . now()->timestamp,
                    'due_date' => today(), 'notes' => "Locker {$updated->locker_number} deposit",
                    'created_by' => $request->user()->id,
                ]);
                $updated->update(['locker_deposit' => $deposit, 'deposit_status' => 'held']);
                LedgerService::sync($updated->fresh());
            }
        }
        if (!$lockerId && $m->deposit_status === 'held') {
            $updated->update(['deposit_status' => 'settlement_pending']);
        }
        return back()->with('success', $lockerId
            ? "Locker {$updated->locker_number} dedicated to {$m->student?->name} (all slots)."
            : "Locker released for {$m->student?->name}; deposit settlement at the branch.");
    }
}
