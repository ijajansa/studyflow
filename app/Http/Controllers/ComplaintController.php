<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesBranches;
use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\Membership;
use App\Models\User;
use App\Notifications\MembershipNotification;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ComplaintController extends Controller
{
    use ScopesBranches;

    // ---------- Student frontend ----------

    public function myComplaints(Request $request)
    {
        $student = $request->user();
        $memberships = Membership::where('student_id', $student->id)
            ->whereIn('status', ['active', 'grace', 'paused'])
            ->with(['branch:id,name,city', 'seat:id,seat_number'])->orderByDesc('id')->get()
            ->map(fn ($m) => ['id' => $m->id, 'code' => $m->code, 'branch' => $m->branch?->name,
                'city' => $m->branch?->city, 'seat' => $m->seat?->seat_number]);
        return Inertia::render('account/complaints', [
            'memberships' => $memberships,
            'complaints' => Complaint::where('student_id', $student->id)
                ->with(['branch:id,name,city', 'resolver:id,name'])
                ->orderByDesc('id')->paginate(15)->withQueryString(),
        ]);
    }

    public function storeMine(Request $request)
    {
        $data = $request->validate([
            'membership_id' => 'required|integer',
            'category' => 'required|in:ac,water,noise,charging,locker,other',
            'title' => 'required|string|max:160',
            'description' => 'required|string|max:2000',
            'priority' => 'nullable|in:low,normal,high',
        ]);
        $m = Membership::where('student_id', $request->user()->id)->findOrFail($data['membership_id']);
        $complaint = Complaint::create([
            'student_id' => $request->user()->id, 'membership_id' => $m->id,
            'branch_id' => $m->branch_id, 'category' => $data['category'],
            'title' => $data['title'], 'description' => $data['description'],
            'priority' => $data['priority'] ?? 'normal', 'status' => 'open',
        ]);
        // Alert owner + branch managers + superadmins.
        $m->loadMissing('branch');
        $recipients = User::where(fn ($q) => $q
                ->where('role', 'superadmin')
                ->orWhere(fn ($w) => $w->where('role', 'owner')->where('id', $m->branch->owner_id))
                ->orWhere(fn ($w) => $w->where('role', 'manager')->where('branch_id', $m->branch_id)))
            ->get();
        foreach ($recipients as $r) {
            $r->notify(new MembershipNotification(
                'New complaint at ' . $m->branch->name,
                $request->user()->name . ' reported: ' . $complaint->title
                    . ' (' . strtoupper($complaint->category) . ', seat ' . ($m->seat?->seat_number ?? '—') . ').',
                '/panel/complaints', 'complaint'));
        }
        return back()->with('success', 'Complaint raised. The branch team has been notified — track status here.');
    }

    public function closeMine(Request $request, int $complaint)
    {
        $c = Complaint::where('student_id', $request->user()->id)->findOrFail($complaint);
        if (in_array($c->status, ['open', 'in_progress'], true)) {
            $c->update(['status' => 'closed']);
        }
        return back()->with('success', 'Complaint closed.');
    }

    // ---------- Backend panel ----------

    public function panelIndex(Request $request)
    {
        $branches = $this->branchQuery($request)->orderBy('id')->get(['id', 'name', 'city']);
        $branchIds = $branches->pluck('id');
        $q = Complaint::whereIn('branch_id', $branchIds)
            ->with(['student:id,name,phone,exam', 'branch:id,name,city',
                'membership:id,code,seat_id', 'membership.seat:id,seat_number', 'resolver:id,name']);
        if ($request->filled('branch_id')) $q->where('branch_id', $request->integer('branch_id'));
        if ($request->filled('status')) $q->where('status', $request->status);
        if ($request->filled('category')) $q->where('category', $request->category);
        if ($request->filled('search')) {
            $term = '%' . $request->search . '%';
            $q->where(fn ($w) => $w->where('title', 'like', $term)
                ->orWhereHas('student', fn ($s) => $s->where('name', 'like', $term)));
        }
        $base = Complaint::whereIn('branch_id', $branchIds);
        return Inertia::render('panel/complaints', [
            'branches' => $branches,
            'complaints' => $q->orderByDesc('id')->paginate(15)->withQueryString(),
            'stats' => [
                'open' => (clone $base)->where('status', 'open')->count(),
                'in_progress' => (clone $base)->where('status', 'in_progress')->count(),
                'resolved_month' => (clone $base)->where('status', 'resolved')
                    ->where('resolved_at', '>=', today()->startOfMonth())->count(),
                'high_open' => (clone $base)->whereIn('status', ['open', 'in_progress'])
                    ->where('priority', 'high')->count(),
            ],
            'filters' => (object) $request->only(['branch_id', 'status', 'category', 'search']),
        ]);
    }

    public function updatePanel(Request $request, int $complaint)
    {
        $branchIds = $this->branchQuery($request)->pluck('id');
        $c = Complaint::whereIn('branch_id', $branchIds)->findOrFail($complaint);
        $data = $request->validate([
            'status' => 'required|in:open,in_progress,resolved,closed',
            'resolution_note' => 'nullable|string|max:2000',
            'priority' => 'nullable|in:low,normal,high',
        ]);
        $c->status = $data['status'];
        if (!empty($data['priority'])) $c->priority = $data['priority'];
        if (!empty($data['resolution_note'])) $c->resolution_note = $data['resolution_note'];
        if ($data['status'] === 'resolved') {
            $c->resolved_by = $request->user()->id;
            $c->resolved_at = now();
        }
        $c->save();
        AuditLog::log('complaint.update', "Complaint #{$c->id} {$c->title} -> {$c->status}", $c->branch_id, 'Complaint', $c->id);
        $c->student?->notify(new MembershipNotification(
            'Complaint ' . str_replace('_', ' ', $c->status) . ': ' . $c->title,
            $c->resolution_note ?: 'Your complaint status is now ' . str_replace('_', ' ', $c->status) . '.',
            '/account/complaints', 'complaint'));
        return back()->with('success', 'Complaint updated — student notified.');
    }
}
