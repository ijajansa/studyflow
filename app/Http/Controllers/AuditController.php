<?php
namespace App\Http\Controllers;
use App\Http\Controllers\Concerns\ScopesBranches;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
class AuditController extends Controller
{
    use ScopesBranches;
    public function index(Request $request)
    {
        $branchIds = $this->branchQuery($request)->pluck('id');
        $q = AuditLog::with(['user:id,name,role', 'branch:id,name,city'])
            ->when(!$request->user()->isSuperadmin(), fn ($w) => $w->whereIn('branch_id', $branchIds));
        if ($request->filled('action')) $q->where('action', 'like', $request->action . '%');
        if ($request->filled('search')) $q->where('description', 'like', '%' . $request->search . '%');
        return Inertia::render('panel/audit', [
            'logs' => $q->orderByDesc('id')->paginate(25)->withQueryString(),
            'filters' => (object) $request->only(['action', 'search']),
        ]);
    }
}
