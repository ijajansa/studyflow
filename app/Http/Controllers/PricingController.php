<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesBranches;
use App\Models\SlotPrice;
use App\Models\TimingSlot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class PricingController extends Controller
{
    use ScopesBranches;

    /** Slots usable for pricing a branch: standard + owner's custom + branch custom. */
    public static function slotsForBranch($branch)
    {
        return TimingSlot::where('is_active', true)
            ->where(fn ($q) => $q->where('is_standard', true)
                ->orWhere('branch_id', $branch->id)
                ->orWhere(fn ($w) => $w->where('owner_id', $branch->owner_id)->whereNull('branch_id')))
            ->orderBy('sort_order')->orderByDesc('id')->get();
    }

    public function index(Request $request)
    {
        $branches = $this->branchQuery($request)->orderByDesc('id')->get(['id', 'name', 'city']);
        $branchId = $request->integer('branch_id') ?: $branches->first()?->id;
        $branch = $branchId ? $this->resolveBranch($request, $branchId) : null;
        $rows = [];
        if ($branch) {
            $prices = SlotPrice::where('branch_id', $branch->id)->get()->groupBy('timing_slot_id');
            $rows = self::slotsForBranch($branch)->map(fn ($slot) => [
                'slot' => $slot,
                'day' => $prices->get($slot->id)?->firstWhere('duration', 'day')?->price,
                'week' => $prices->get($slot->id)?->firstWhere('duration', 'week')?->price,
                'month' => $prices->get($slot->id)?->firstWhere('duration', 'month')?->price,
            ])->values();
        }
        return Inertia::render('panel/pricing', [
            'branches' => $branches, 'branch' => $branch, 'rows' => $rows,
            'canManage' => !$request->user()->isManager(),
        ]);
    }

    public function update(Request $request)
    {
        abort_if($request->user()->isManager(), 403);
        $data = $request->validate([
            'branch_id' => 'required|integer',
            'admission_fee' => 'required|integer|min:0|max:100000',
            'locker_deposit' => 'required|integer|min:0|max:100000',
            'prices' => 'array',
            'prices.*.slot_id' => 'required|integer',
            'prices.*.day' => 'nullable|integer|min:0|max:1000000',
            'prices.*.week' => 'nullable|integer|min:0|max:1000000',
            'prices.*.month' => 'nullable|integer|min:0|max:1000000',
        ]);
        $branch = $this->resolveBranch($request, $data['branch_id']);
        $allowedSlotIds = self::slotsForBranch($branch)->pluck('id')->flip();
        DB::transaction(function () use ($data, $branch, $allowedSlotIds) {
            $branch->update(['admission_fee' => $data['admission_fee'], 'locker_deposit' => $data['locker_deposit']]);
            foreach ($data['prices'] ?? [] as $row) {
                if (!$allowedSlotIds->has($row['slot_id'])) continue; // ignore foreign slots
                foreach (['day', 'week', 'month'] as $duration) {
                    $price = $row[$duration] ?? null;
                    if ($price === null || $price === '') {
                        SlotPrice::where('branch_id', $branch->id)
                            ->where('timing_slot_id', $row['slot_id'])->where('duration', $duration)->delete();
                    } else {
                        SlotPrice::updateOrCreate(
                            ['branch_id' => $branch->id, 'timing_slot_id' => $row['slot_id'], 'duration' => $duration],
                            ['price' => (int) $price]
                        );
                    }
                }
            }
        });
        return back()->with('success', "Pricing saved for {$branch->name}. It is live on the public branch page.");
    }
}
