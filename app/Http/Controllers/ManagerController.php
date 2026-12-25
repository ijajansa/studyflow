<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesBranches;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

/** Branch managers: superadmin any branch, owner own branches. */
class ManagerController extends Controller
{
    use ScopesBranches;

    public function index(Request $request)
    {
        $branchIds = $this->branchQuery($request)->pluck('id');
        $q = User::where('role', 'manager')->whereIn('branch_id', $branchIds)->with('branch:id,name,city');
        if ($request->filled('search')) {
            $s = '%' . $request->search . '%';
            $q->where(fn ($w) => $w->where('name', 'like', $s)->orWhere('email', 'like', $s));
        }
        return Inertia::render('panel/managers', [
            'managers' => $q->orderByDesc('id')->paginate(10)->withQueryString(),
            'branches' => $this->branchQuery($request)->orderByDesc('id')->get(['id', 'name', 'city']),
            'filters' => $request->only('search'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:160|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'branch_id' => 'required|integer',
        ]);
        $branch = $this->resolveBranch($request, $data['branch_id']); // 404 outside scope
        $temp = Str::password(10, letters: true, numbers: true, symbols: false);
        User::create([...$data, 'branch_id' => $branch->id, 'role' => 'manager', 'password' => $temp, 'is_active' => true]);
        return back()
            ->with('success', "Branch manager {$data['name']} created for {$branch->name}. Temporary password shown only once.")
            ->with('temp_password', $temp);
    }

    public function update(Request $request, User $manager)
    {
        abort_unless($manager->role === 'manager', 404);
        $this->resolveBranch($request, $manager->branch_id ?? 0);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'nullable|string|max:20',
            'branch_id' => 'required|integer',
            'is_active' => 'required|boolean',
        ]);
        $branch = $this->resolveBranch($request, $data['branch_id']);
        $manager->update([...$data, 'branch_id' => $branch->id]);
        return back()->with('success', 'Branch manager updated.');
    }
}
