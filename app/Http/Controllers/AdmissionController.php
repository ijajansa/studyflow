<?php
namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Membership;
use App\Models\Seat;
use App\Models\User;
use App\Models\WaitingListEntry;
use App\Services\LedgerService;
use App\Services\LockerService;
use App\Services\MembershipService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Student frontend: online admission, my membership, waiting list, notifications. */
class AdmissionController extends Controller
{
    private function branchCard(Branch $b): array
    {
        return [
            'id' => $b->id, 'name' => $b->name, 'slug' => $b->slug, 'city' => $b->city,
            'area' => $b->area, 'address' => $b->address, 'phone' => $b->phone,
            'photo_url' => $b->photo_url, 'facilities' => $b->facilities,
            'admission_fee' => $b->admission_fee, 'locker_deposit' => $b->locker_deposit,
        ];
    }

    /** Book-a-seat page: branch/slot/plan/start drive live seat availability. */
    public function book(Request $request, string $slug)
    {
        $branch = Branch::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $slots = MembershipService::branchSlots($branch);
        $slot = $request->filled('slot_id')
            ? $slots->firstWhere('id', $request->integer('slot_id')) ?? $slots->first()
            : $slots->firstWhere('name', 'Day') ?? $slots->first();
        $duration = in_array($request->duration, ['day', 'week', 'month'], true) ? $request->duration : 'month';
        $start = $request->filled('start_date') ? Carbon::parse($request->start_date) : today()->addDay();
        if ($start->isPast()) $start = today();
        $end = MembershipService::endDate($start, $duration);
        $availableIds = $slot ? MembershipService::availableSeatIds($branch, $slot, $start, $end) : [];
        $prices = $branch->prices()->get()->groupBy('timing_slot_id')
            ->map(fn ($g) => $g->pluck('price', 'duration'));
        $user = $request->user();
        return Inertia::render('public/book', [
            'branch' => $this->branchCard($branch),
            'slots' => $slots->map(fn ($s) => [
                'id' => $s->id, 'name' => $s->name, 'time_label' => $s->time_label,
                'seats_available' => MembershipService::availableCount($branch, $s, $start, $end),
            ]),
            'prices' => $prices,
            'seats' => Seat::where('branch_id', $branch->id)->orderBy('section')->orderBy('seat_number')->get()
                ->map(fn ($s) => [...$s->toArray(), 'available' => in_array($s->id, $availableIds, true)]),
            'lockers' => LockerService::optionsFor($branch, $start, $end),
            'selection' => [
                'slot_id' => $slot?->id, 'duration' => $duration,
                'start_date' => $start->toDateString(), 'end_date' => $end->toDateString(),
                'plan_fee' => $slot ? MembershipService::planFee($branch, $slot, $duration) : null,
                'seats_available' => count($availableIds),
            ],
            'student' => $user && $user->isStudent() ? [
                'name' => $user->name, 'phone' => $user->phone, 'exam' => $user->exam,
            ] : null,
            'exams' => ['UPSC', 'SSC', 'Banking', 'NEET', 'JEE', 'Railway', 'State PSC', 'CA', 'College', 'Other'],
        ]);
    }

    /** Submit online admission request (pending approval). Login at booking. */
    public function store(Request $request, string $slug)
    {
        $branch = Branch::where('slug', $slug)->where('is_active', true)->firstOrFail();
        if (!$request->user()) {
            return redirect('/login?redirect=' . urlencode("/branches/{$slug}/book"));
        }
        abort_unless($request->user()->isStudent(), 403);
        $data = $request->validate([
            'timing_slot_id' => 'required|integer',
            'seat_id' => 'required|integer',
            'plan_duration' => 'required|in:day,week,month',
            'start_date' => 'required|date|after_or_equal:today',
            'phone' => 'required|string|max:20',
            'exam' => 'nullable|string|max:60',
            'address' => 'nullable|string|max:255',
            'id_proof_type' => 'nullable|string|max:40',
            'id_proof' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
            'locker' => 'boolean',
            'locker_id' => 'nullable',
        ]);
        $slot = MembershipService::branchSlots($branch)->firstWhere('id', $data['timing_slot_id']);
        abort_unless($slot, 404);
        $seat = Seat::where('branch_id', $branch->id)->findOrFail($data['seat_id']);
        $planFee = MembershipService::planFee($branch, $slot, $data['plan_duration']);
        if ($planFee === null) {
            return back()->withErrors(['plan_duration' => "The {$slot->name} {$data['plan_duration']} plan is not offered at this branch."])->withInput();
        }
        $student = $request->user();
        $student->update(array_filter([
            'phone' => $data['phone'], 'exam' => $data['exam'] ?? $student->exam,
            'address' => $data['address'] ?? $student->address,
            'id_proof_type' => $data['id_proof_type'] ?? $student->id_proof_type,
        ]));
        if ($request->hasFile('id_proof')) {
            $student->update(['id_proof_path' => $request->file('id_proof')->store('id-proofs', 'public')]);
        }
        $start = Carbon::parse($data['start_date']);
        $end = MembershipService::endDate($start, $data['plan_duration']);
        $lockerChoice = ($data['locker_id'] ?? '') === 'none' ? null : ($data['locker_id'] ?? null);
        $wantsLocker = ($request->boolean('locker') && ($data['locker_id'] ?? '') !== 'none') || !empty($lockerChoice);
        $lockerDeposit = $wantsLocker ? $branch->locker_deposit : 0;
        $membership = MembershipService::allocate([
            'student_id' => $student->id, 'branch_id' => $branch->id, 'seat_id' => $seat->id,
            'timing_slot_id' => $slot->id, 'plan_duration' => $data['plan_duration'],
            'start_date' => $start->toDateString(), 'end_date' => $end->toDateString(),
            'status' => 'pending', 'source' => 'online',
            'admission_fee' => $branch->admission_fee, 'plan_fee' => $planFee,
            'locker_deposit' => $lockerDeposit,
            'total_amount' => $branch->admission_fee + $planFee + $lockerDeposit,
            'amount_paid' => 0, 'payment_status' => 'unpaid',
            'wants_locker' => $wantsLocker, 'locker_id' => $lockerChoice ? (int) $lockerChoice : null,
        ]);
        LedgerService::initialCharges($membership);
        // Alert owner + branch managers.
        $staff = User::where(fn ($q) => $q->where('id', $branch->owner_id)
            ->orWhere(fn ($w) => $w->where('role', 'manager')->where('branch_id', $branch->id)))->get();
        foreach ($staff as $member) {
            MembershipService::notify($member, 'New admission request',
                "{$student->name} requested seat {$seat->seat_number} ({$slot->name}, {$data['plan_duration']}) at {$branch->name} from {$start->format('d M Y')}.",
                "/panel/members/{$membership->id}", 'admission_request');
        }
        MembershipService::notify($student, 'Admission request received',
            "Seat {$seat->seat_number} ({$slot->name}) at {$branch->name} is held for you while the branch approves your admission {$membership->code}.",
            '/account/memberships');
        return redirect('/account/memberships')->with('admission_success', [
            'code' => $membership->code, 'seat' => $seat->seat_number, 'slot' => $slot->name,
            'branch' => $branch->name, 'city' => $branch->city,
            'start' => $start->format('d M Y'), 'end' => $end->format('d M Y'),
            'total' => $membership->total_amount,
        ]);
    }

    public function joinWaitingList(Request $request, string $slug)
    {
        $branch = Branch::where('slug', $slug)->where('is_active', true)->firstOrFail();
        if (!$request->user()) {
            return redirect('/login?redirect=' . urlencode("/branches/{$slug}/book"));
        }
        abort_unless($request->user()->isStudent(), 403);
        $data = $request->validate([
            'timing_slot_id' => 'required|integer',
            'plan_duration' => 'required|in:day,week,month',
            'start_date' => 'nullable|date',
            'phone' => 'nullable|string|max:20',
        ]);
        $slot = MembershipService::branchSlots($branch)->firstWhere('id', $data['timing_slot_id']);
        abort_unless($slot, 404);
        if (!empty($data['phone'])) $request->user()->update(['phone' => $data['phone']]);
        $existing = WaitingListEntry::where('student_id', $request->user()->id)
            ->where('branch_id', $branch->id)->where('timing_slot_id', $slot->id)
            ->whereIn('status', ['waiting', 'notified'])->first();
        if (!$existing) {
            WaitingListEntry::create([
                'student_id' => $request->user()->id, 'branch_id' => $branch->id,
                'timing_slot_id' => $slot->id, 'plan_duration' => $data['plan_duration'],
                'preferred_start' => $data['start_date'] ?? null, 'status' => 'waiting',
            ]);
        }
        return redirect('/account/memberships')
            ->with('success', "You are on the waiting list for the {$slot->name} slot at {$branch->name}. We will notify you when a seat opens.");
    }

    public function myMemberships(Request $request)
    {
        $memberships = Membership::where('student_id', $request->user()->id)
            ->with(['branch', 'seat', 'slot', 'pauses'])->orderByDesc('id')->get()
            ->map(fn ($m) => [
                'id' => $m->id, 'code' => $m->code, 'status' => $m->status, 'source' => $m->source,
                'plan_duration' => $m->plan_duration,
                'start_date' => $m->start_date->toDateString(), 'end_date' => $m->end_date->toDateString(),
                'days_left' => $m->days_left, 'is_expiring_soon' => $m->is_expiring_soon,
                'locker_number' => $m->locker_number, 'pause_days' => $m->pause_days,
                'admission_fee' => $m->admission_fee, 'plan_fee' => $m->plan_fee,
                'locker_deposit' => $m->locker_deposit, 'total_amount' => $m->total_amount,
                'amount_paid' => $m->amount_paid, 'balance' => $m->balance,
                'payment_status' => $m->payment_status, 'rejected_reason' => $m->rejected_reason,
                'grace_until' => $m->grace_until?->toDateString(), 'renewal_count' => $m->renewal_count,
                'deposit_status' => $m->deposit_status, 'deposit_refunded' => $m->deposit_refunded,
                'can_renew' => in_array($m->status, ['active','paused','grace','expired'], true),
                'branch' => ['name' => $m->branch->name, 'city' => $m->branch->city, 'slug' => $m->branch->slug, 'phone' => $m->branch->phone],
                'seat' => $m->seat ? ['seat_number' => $m->seat->seat_number, 'section' => $m->seat->section, 'seat_type' => $m->seat->seat_type] : null,
                'slot' => ['name' => $m->slot->name, 'time_label' => $m->slot->time_label],
            ]);
        $waiting = WaitingListEntry::where('student_id', $request->user()->id)
            ->whereIn('status', ['waiting', 'notified'])->with(['branch', 'slot'])->orderByDesc('id')->get()
            ->map(fn ($e) => [
                'id' => $e->id, 'status' => $e->status, 'plan_duration' => $e->plan_duration,
                'branch' => ['name' => $e->branch->name, 'city' => $e->branch->city, 'slug' => $e->branch->slug],
                'slot' => ['name' => $e->slot->name, 'time_label' => $e->slot->time_label],
                'created_at' => $e->created_at->toDateString(),
            ]);
        return Inertia::render('account/memberships', [
            'memberships' => $memberships, 'waiting' => $waiting,
        ]);
    }

    public function cancelMine(Request $request, int $member)
    {
        $m = Membership::where('student_id', $request->user()->id)->with(['branch', 'slot'])->findOrFail($member);
        abort_unless(in_array($m->status, ['pending', 'active', 'paused'], true), 422);
        $branch = $m->branch; $slot = $m->slot;
        $m->update(['status' => 'cancelled', 'grace_until' => null,
            'deposit_status' => $m->deposit_status === 'held' ? 'settlement_pending' : $m->deposit_status]);
        LockerService::release($m->fresh());
        MembershipService::notifyWaitingList($branch, $slot);
        return back()->with('success', "Membership {$m->code} cancelled. Locker released — please visit the branch for locker deposit settlement.");
    }

    public function leaveWaitingList(Request $request, int $entry)
    {
        $e = WaitingListEntry::where('student_id', $request->user()->id)->findOrFail($entry);
        $e->update(['status' => 'cancelled']);
        return back()->with('success', 'Removed from the waiting list.');
    }

    public function notifications(Request $request)
    {
        $items = $request->user()->notifications()->latest()->paginate(20)->through(fn ($n) => [
            'id' => $n->id, 'title' => $n->data['title'] ?? 'StudyFlow',
            'body' => $n->data['body'] ?? '', 'url' => $n->data['url'] ?? null,
            'kind' => $n->data['kind'] ?? 'membership',
            'read' => $n->read_at !== null, 'created_at' => $n->created_at->toDateTimeString(),
        ]);
        return Inertia::render('account/notifications', ['notifications' => $items]);
    }

    public function markNotificationsRead(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();
        return back()->with('success', 'All notifications marked read.');
    }
}
