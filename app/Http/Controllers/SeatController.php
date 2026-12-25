<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesBranches;
use App\Models\Membership;
use App\Models\Seat;
use App\Services\LockerService;
use App\Services\MembershipService;
use App\Services\SeatBulkService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SeatController extends Controller
{
    use ScopesBranches;

    public function index(Request $request)
    {
        $branches = $this->branchQuery($request)->orderByDesc('id')->get(['id', 'name', 'city']);
        $branchId = $request->integer('branch_id') ?: $branches->first()?->id;
        $branch = $branchId ? $this->resolveBranch($request, $branchId) : null;

        $seats = null;
        $counts = ['total' => 0, 'active' => 0, 'premium' => 0, 'maintenance' => 0, 'disabled' => 0];
        if ($branch) {
            $q = Seat::where('branch_id', $branch->id);
            if ($request->filled('search')) $q->where('seat_number', 'like', '%' . $request->search . '%');
            if ($request->filled('status')) $q->where('status', $request->status);
            if ($request->filled('type')) $q->where('seat_type', $request->type);
            if ($request->filled('section')) $q->where('section', $request->section);
            $seats = $q->orderByDesc('id')->paginate(20)->withQueryString();
            $all = Seat::where('branch_id', $branch->id);
            $counts = [
                'total' => (clone $all)->count(),
                'active' => (clone $all)->where('status', 'active')->count(),
                'premium' => (clone $all)->where('seat_type', 'premium')->count(),
                'maintenance' => (clone $all)->where('status', 'maintenance')->count(),
                'disabled' => (clone $all)->where('status', 'disabled')->count(),
            ];
        }
        return Inertia::render('panel/seats', [
            'branches' => $branches, 'branch' => $branch, 'seats' => $seats, 'counts' => $counts,
            'sections' => $branch ? Seat::where('branch_id', $branch->id)->distinct()->orderBy('section')->pluck('section') : [],
            'filters' => $request->only(['branch_id', 'search', 'status', 'type', 'section']),
            'canManage' => !$request->user()->isManager(),
        ]);
    }

    public function bulk(Request $request)
    {
        abort_if($request->user()->isManager(), 403);
        $data = $request->validate([
            'branch_id' => 'required|integer',
            'prefix' => 'required|string|max:6|regex:/^[A-Za-z0-9]+$/',
            'start_number' => 'required|integer|min:1|max:9999',
            'count' => 'required|integer|min:1|max:200',
            'section' => 'required|string|max:40',
            'seats_per_row' => 'nullable|integer|min:1|max:50',
            'seat_type' => 'required|in:standard,premium',
            'has_locker' => 'boolean', 'has_charging' => 'boolean', 'has_light' => 'boolean',
        ]);
        $branch = $this->resolveBranch($request, $data['branch_id']);
        $result = SeatBulkService::generate($branch, $data);
        LockerService::syncBranch($branch);
        $msg = "{$result['created']} seat(s) created in {$branch->name}.";
        if ($result['skipped']) {
            $msg .= ' Skipped ' . count($result['skipped']) . ' existing seat number(s): '
                . implode(', ', array_slice($result['skipped'], 0, 12))
                . (count($result['skipped']) > 12 ? '…' : '') . ' — nothing was duplicated.';
        }
        return back()->with($result['created'] ? 'success' : 'error', $msg);
    }

    public function store(Request $request)
    {
        abort_if($request->user()->isManager(), 403);
        $data = $request->validate([
            'branch_id' => 'required|integer',
            'seat_number' => 'required|string|max:20',
            'section' => 'required|string|max:40',
            'row_label' => 'nullable|string|max:20',
            'seat_type' => 'required|in:standard,premium',
            'status' => 'required|in:active,disabled,maintenance',
            'has_locker' => 'boolean', 'locker_number' => 'nullable|string|max:20',
            'has_charging' => 'boolean', 'has_light' => 'boolean',
        ]);
        $branch = $this->resolveBranch($request, $data['branch_id']);
        $request->validate([
            'seat_number' => Rule::unique('seats')->where('branch_id', $branch->id),
        ], ['seat_number.unique' => 'That seat number already exists in this branch.']);
        Seat::create([...$data, 'branch_id' => $branch->id]);
        LockerService::syncBranch($branch);
        return back()->with('success', "Seat {$data['seat_number']} added.");
    }

    public function update(Request $request, int $seat)
    {
        $model = $this->resolveSeat($request, $seat);
        // Managers may only change seat status in their branch.
        if ($request->user()->isManager()) {
            $data = $request->validate(['status' => 'required|in:active,disabled,maintenance']);
            $model->update($data);
            return back()->with('success', "Seat {$model->seat_number} is now {$data['status']}.");
        }
        $data = $request->validate([
            'seat_number' => ['required', 'string', 'max:20',
                Rule::unique('seats')->where('branch_id', $model->branch_id)->ignore($model->id)],
            'section' => 'required|string|max:40',
            'row_label' => 'nullable|string|max:20',
            'seat_type' => 'required|in:standard,premium',
            'status' => 'required|in:active,disabled,maintenance',
            'has_locker' => 'boolean', 'locker_number' => 'nullable|string|max:20',
            'has_charging' => 'boolean', 'has_light' => 'boolean',
        ], ['seat_number.unique' => 'That seat number already exists in this branch.']);
        $model->update($data);
        LockerService::syncBranch($model->branch);
        return back()->with('success', "Seat {$model->seat_number} updated.");
    }

    public function map(Request $request)
    {
        $branches = $this->branchQuery($request)->orderBy('id')->get(['id', 'name', 'city']);
        $branchId = $request->integer('branch_id') ?: $branches->first()?->id;
        $branch = $branchId ? $this->resolveBranch($request, $branchId) : null;
        $slots = $branch ? MembershipService::branchSlots($branch) : collect();
        $slot = $request->filled('slot_id')
            ? $slots->firstWhere('id', $request->integer('slot_id')) ?? $slots->first()
            : $slots->firstWhere('name', 'Day') ?? $slots->first();
        $date = $request->filled('date') ? \Carbon\Carbon::parse($request->date) : today();
        $occupancy = [];
        if ($branch && $slot) {
            $members = Membership::where('branch_id', $branch->id)
                ->whereIn('status', Membership::HOLDING)
                ->whereDate('start_date', '<=', $date)->whereDate('end_date', '>=', $date)
                ->with(['student', 'slot'])->get()
                ->filter(fn ($m) => $m->slot && \App\Services\SlotOverlap::overlaps($slot, $m->slot));
            foreach ($members as $m) {
                $occupancy[$m->seat_id] = [
                    'member_id' => $m->id, 'code' => $m->code, 'status' => $m->status,
                    'student' => $m->student?->name, 'exam' => $m->student?->exam,
                    'slot' => $m->slot->name, 'end_date' => $m->end_date->toDateString(),
                ];
            }
        }
        $seats = $branch ? Seat::where('branch_id', $branch->id)->orderBy('section')->orderBy('seat_number')->get()
            ->map(fn ($s) => [...$s->toArray(), 'occupant' => $occupancy[$s->id] ?? null]) : collect();
        return Inertia::render('panel/seat-map', [
            'branches' => $branches, 'branch' => $branch, 'seats' => $seats,
            'slots' => $slots->map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'time_label' => $s->time_label]),
            'slot' => $slot ? ['id' => $slot->id, 'name' => $slot->name, 'time_label' => $slot->time_label] : null,
            'date' => $date->toDateString(),
            'occupied' => count($occupancy),
            'counts' => [
                'total' => $seats->count(),
                'active' => $seats->where('status', 'active')->count(),
                'premium' => $seats->where('seat_type', 'premium')->where('status', 'active')->count(),
                'standard' => $seats->where('seat_type', 'standard')->where('status', 'active')->count(),
                'maintenance' => $seats->where('status', 'maintenance')->count(),
                'disabled' => $seats->where('status', 'disabled')->count(),
            ],
            'canManage' => !$request->user()->isManager(),
        ]);
    }

    private function resolveSeat(Request $request, int $id): Seat
    {
        $branchIds = $this->branchQuery($request)->pluck('id');
        return Seat::whereIn('branch_id', $branchIds)->findOrFail($id);
    }
}
