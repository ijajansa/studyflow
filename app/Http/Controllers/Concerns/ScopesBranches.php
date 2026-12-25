<?php
namespace App\Http\Controllers\Concerns;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Tenant isolation + superadmin parity.
 * Superadmin sees/manages every owner's branches; an owner only their own;
 * a branch manager only their assigned branch. Anything outside scope = 404.
 */
trait ScopesBranches
{
    protected function branchQuery(Request $request): Builder
    {
        $user = $request->user();
        $q = Branch::query();
        if ($user->isOwner()) $q->where('owner_id', $user->id);
        if ($user->isManager()) $q->where('id', $user->branch_id ?? 0);
        return $q;
    }

    protected function resolveBranch(Request $request, int|string $id): Branch
    {
        return $this->branchQuery($request)->findOrFail($id);
    }

    /** Owner id a new branch belongs to (superadmin picks, owner is self). */
    protected function branchOwnerId(Request $request, ?int $requested): int
    {
        return $request->user()->isSuperadmin() ? (int) $requested : $request->user()->id;
    }
}
