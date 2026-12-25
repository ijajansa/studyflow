<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesBranches;
use App\Models\TimingSlot;
use App\Services\SlotOverlap;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SlotController extends Controller
{
    use ScopesBranches;

    /** Standard slots + custom slots visible to this user. */
    private function visibleQuery(Request $request)
    {
        $user = $request->user();
        return TimingSlot::query()->where(function ($q) use ($user) {
            $q->where('is_standard', true);
            if ($user->isSuperadmin()) $q->orWhereNotNull('owner_id');
            if ($user->isOwner()) $q->orWhere('owner_id', $user->id);
            if ($user->isManager()) $q->orWhere('branch_id', $user->branch_id ?? 0);
        });
    }

    public function index(Request $request)
    {
        $q = $this->visibleQuery($request)->with(['owner:id,name', 'branch:id,name']);
        if ($request->filled('search')) $q->where('name', 'like', '%' . $request->search . '%');
        $slots = $q->orderBy('sort_order')->orderByDesc('id')->paginate(15)->withQueryString();
        // Overlap hints: which other visible slots each slot conflicts with.
        $all = $this->visibleQuery($request)->where('is_active', true)->get();
        $slots->through(function ($slot) use ($all) {
            $slot->conflicts_with = $all->reject(fn ($o) => $o->id === $slot->id)
                ->filter(fn ($o) => SlotOverlap::overlaps($slot, $o))->pluck('name')->values();
            // Computed display value, not a column — never persist it.
            $slot->syncOriginalAttribute('conflicts_with');
            return $slot;
        });
        return Inertia::render('panel/slots', [
            'slots' => $slots,
            'branches' => $this->branchQuery($request)->orderByDesc('id')->get(['id', 'name', 'city', 'owner_id']),
            'filters' => $request->only('search'),
            'canManage' => !$request->user()->isManager(),
        ]);
    }

    public function store(Request $request)
    {
        abort_if($request->user()->isManager(), 403);
        $data = $this->validated($request);
        $ownerId = $request->user()->id;
        if ($data['branch_id']) {
            $branch = $this->resolveBranch($request, $data['branch_id']);
            $ownerId = $branch->owner_id;
            $data['branch_id'] = $branch->id;
        }
        TimingSlot::create([...$data, 'owner_id' => $ownerId, 'is_standard' => false, 'sort_order' => 50]);
        return back()->with('success', "Custom slot {$data['name']} created.");
    }

    public function update(Request $request, int $slot)
    {
        abort_if($request->user()->isManager(), 403);
        $model = $this->resolveSlot($request, $slot);
        $data = $this->validated($request);
        if ($data['branch_id']) $data['branch_id'] = $this->resolveBranch($request, $data['branch_id'])->id;
        $model->update($data);
        return back()->with('success', "Slot {$model->name} updated.");
    }

    public function destroy(Request $request, int $slot)
    {
        abort_if($request->user()->isManager(), 403);
        $model = $this->resolveSlot($request, $slot);
        abort_if($model->is_standard, 403, 'Standard slots cannot be deleted.');
        $model->delete(); // prices cascade
        return back()->with('success', 'Custom slot deleted (its prices were removed too).');
    }

    private function resolveSlot(Request $request, int $id): TimingSlot
    {
        $slot = TimingSlot::findOrFail($id);
        $user = $request->user();
        if ($user->isSuperadmin()) return $slot;
        // Owner: only own custom slots. Standard slots are read-only for owners.
        abort_unless($slot->owner_id === $user->id && !$slot->is_standard, 404);
        return $slot;
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'is_24h' => 'boolean',
            'is_active' => 'boolean',
            'branch_id' => 'nullable|integer',
        ]);
        $data['is_24h'] = $data['is_24h'] ?? false;
        if ($data['is_24h']) { $data['start_time'] = '00:00'; $data['end_time'] = '00:00'; }
        $data['crosses_midnight'] = !$data['is_24h']
            && $data['end_time'] !== '00:00'
            && $data['end_time'] < $data['start_time'];
        $data['is_active'] = $data['is_active'] ?? true;
        return $data;
    }
}
