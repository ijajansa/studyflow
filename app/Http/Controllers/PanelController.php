<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesBranches;
use App\Models\AttendanceSession;
use App\Models\Complaint;
use App\Models\Membership;
use App\Models\Seat;
use App\Models\WaitingListEntry;
use App\Models\SlotPrice;
use App\Models\TimingSlot;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PanelController extends Controller
{
    use ScopesBranches;

    public function dashboard(Request $request)
    {
        $user = $request->user();
        $branches = $this->branchQuery($request)->withCount(['seats', 'activeSeats'])->orderByDesc('id')->get();
        $branchIds = $branches->pluck('id');
        $stats = [
            'branches' => $branches->count(),
            'active_branches' => $branches->where('is_active', true)->count(),
            'seats' => Seat::whereIn('branch_id', $branchIds)->count(),
            'active_seats' => Seat::whereIn('branch_id', $branchIds)->where('status', 'active')->count(),
            'premium_seats' => Seat::whereIn('branch_id', $branchIds)->where('seat_type', 'premium')->count(),
            'plans_configured' => SlotPrice::whereIn('branch_id', $branchIds)->count(),
            'slots' => TimingSlot::where('is_active', true)
                ->where(fn ($q) => $q->where('is_standard', true)
                    ->when($user->isOwner(), fn ($w) => $w->orWhere('owner_id', $user->id))
                    ->when($user->isSuperadmin(), fn ($w) => $w->orWhereNotNull('owner_id')))
                ->count(),
            'owners' => $user->isSuperadmin() ? User::where('role', 'owner')->count() : null,
            'managers' => User::where('role', 'manager')
                ->when($user->isOwner(), fn ($q) => $q->whereIn('branch_id', $branchIds))
                ->when($user->isManager(), fn ($q) => $q->where('branch_id', $user->branch_id))
                ->count(),
            'students' => $user->isSuperadmin() ? User::where('role', 'student')->count() : null,
            'cities' => $branches->pluck('city')->unique()->count(),
            'members_active' => Membership::whereIn('branch_id', $branchIds)->where('status', 'active')->count(),
            'members_pending' => Membership::whereIn('branch_id', $branchIds)->where('status', 'pending')->count(),
            'members_expiring' => Membership::whereIn('branch_id', $branchIds)->where('status', 'active')
                ->whereDate('end_date', '>=', today())->whereDate('end_date', '<=', today()->addDays(3))->count(),
            'waiting' => WaitingListEntry::whereIn('branch_id', $branchIds)->where('status', 'waiting')->count(),
            'present_now' => AttendanceSession::whereIn('branch_id', $branchIds)->whereIn('status', ['present', 'on_break'])->count(),
            'absent_7' => \App\Services\AttendanceService::absentMembers($branchIds->all())->count(),
            'complaints_open' => Complaint::whereIn('branch_id', $branchIds)->whereIn('status', ['open', 'in_progress'])->count(),
        ];
        return Inertia::render('panel/dashboard', [
            'stats' => $stats,
            'branches' => $branches->map(fn ($b) => [
                'id' => $b->id, 'name' => $b->name, 'city' => $b->city, 'area' => $b->area,
                'slug' => $b->slug, 'is_active' => $b->is_active, 'photo_url' => $b->photo_url,
                'seats_count' => $b->seats_count, 'active_seats_count' => $b->active_seats_count,
                'owner_name' => $b->owner?->name,
            ]),
            'slots' => TimingSlot::where('is_standard', true)->where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }
}
