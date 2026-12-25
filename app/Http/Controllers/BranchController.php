<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesBranches;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class BranchController extends Controller
{
    use ScopesBranches;

    public function index(Request $request)
    {
        $q = $this->branchQuery($request)->with('owner:id,name')->withCount(['seats', 'activeSeats']);
        if ($request->filled('search')) {
            $s = '%' . $request->search . '%';
            $q->where(fn ($w) => $w->where('name', 'like', $s)->orWhere('area', 'like', $s)->orWhere('city', 'like', $s));
        }
        if ($request->filled('city')) $q->where('city', $request->city);
        if ($request->filled('status')) $q->where('is_active', $request->status === 'active');
        return Inertia::render('panel/branches', [
            'branches' => $q->orderByDesc('id')->paginate(10)->withQueryString(),
            'cities' => $this->branchQuery($request)->distinct()->orderBy('city')->pluck('city'),
            'filters' => $request->only(['search', 'city', 'status']),
            'canManage' => !$request->user()->isManager(),
        ]);
    }

    public function create(Request $request)
    {
        abort_if($request->user()->isManager(), 403);
        return Inertia::render('panel/branch-form', [
            'branch' => null,
            'owners' => $request->user()->isSuperadmin()
                ? User::where('role', 'owner')->where('is_active', true)->orderBy('name')->get(['id', 'name', 'email']) : [],
        ]);
    }

    public function store(Request $request)
    {
        abort_if($request->user()->isManager(), 403);
        $data = $this->validated($request);
        $data['owner_id'] = $this->branchOwnerId($request, $data['owner_id'] ?? null);
        $data['slug'] = $this->uniqueSlug($data['name'] . ' ' . $data['city']);
        if ($request->hasFile('photo')) $data['photo_path'] = $request->file('photo')->store('branches', 'public');
        unset($data['photo']);
        $branch = Branch::create($data);
        return redirect('/panel/branches')->with('success', "Branch {$branch->name} created. Now generate its seats and set plan pricing.");
    }

    public function edit(Request $request, int $branch)
    {
        $model = $this->resolveBranch($request, $branch);
        return Inertia::render('panel/branch-form', [
            'branch' => $model,
            'owners' => $request->user()->isSuperadmin()
                ? User::where('role', 'owner')->orderBy('name')->get(['id', 'name', 'email']) : [],
            'canManage' => !$request->user()->isManager(),
        ]);
    }

    public function update(Request $request, int $branch)
    {
        abort_if($request->user()->isManager(), 403);
        $model = $this->resolveBranch($request, $branch);
        $data = $this->validated($request, $model);
        if ($request->user()->isSuperadmin() && !empty($data['owner_id'])) {
            $model->owner_id = $data['owner_id'];
        }
        unset($data['owner_id']);
        if ($request->hasFile('photo')) $data['photo_path'] = $request->file('photo')->store('branches', 'public');
        unset($data['photo']);
        $model->update($data);
        return redirect('/panel/branches')->with('success', "Branch {$model->name} updated.");
    }

    public function toggle(Request $request, int $branch)
    {
        abort_if($request->user()->isManager(), 403);
        $model = $this->resolveBranch($request, $branch);
        $model->update(['is_active' => !$model->is_active]);
        return back()->with('success', $model->is_active ? 'Branch is now active.' : 'Branch marked inactive — hidden from the public site.');
    }

    private function validated(Request $request, ?Branch $existing = null): array
    {
        $rules = [
            'name' => 'required|string|max:140',
            'city' => 'required|string|max:80',
            'area' => 'nullable|string|max:120',
            'address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'monthly_rent' => 'nullable|integer|min:0|max:10000000',
            'admission_fee' => 'nullable|integer|min:0|max:100000',
            'locker_deposit' => 'nullable|integer|min:0|max:100000',
            'opening_note' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:2000',
            'photo' => 'nullable|image|max:4096',
            'is_active' => 'boolean',
        ];
        foreach (['has_ac', 'has_water', 'has_locker', 'has_charging', 'has_silence', 'has_wifi', 'has_cctv'] as $f) {
            $rules[$f] = 'boolean';
        }
        if ($request->user()->isSuperadmin()) {
            $rules['owner_id'] = ['required', Rule::exists('users', 'id')->where('role', 'owner')];
        }
        $data = $request->validate($rules);
        foreach (['monthly_rent', 'admission_fee', 'locker_deposit'] as $f) $data[$f] = $data[$f] ?? 0;
        return $data;
    }

    private function uniqueSlug(string $base): string
    {
        $slug = Str::slug($base) ?: 'branch';
        $candidate = $slug;
        $i = 2;
        while (Branch::where('slug', $candidate)->exists()) $candidate = $slug . '-' . $i++;
        return $candidate;
    }
}
