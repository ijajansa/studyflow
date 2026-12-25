<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesBranches;
use App\Models\Branch;
use App\Models\Membership;
use App\Models\MembershipPause;
use App\Models\Seat;
use App\Models\TimingSlot;
use App\Models\User;
use App\Models\WaitingListEntry;
use App\Services\LedgerService;
use App\Services\LockerService;
use App\Services\MembershipService;
use App\Services\RenewalService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class MembershipController extends Controller
{
    use ScopesBranches;

    private function memberQuery(Request $request)
    {
        $branchIds = $this->branchQuery($request)->pluck('id');
        return Membership::whereIn('branch_id', $branchIds);
    }

    private function resolveMember(Request $request, int $id): Membership
    {
        return $this->memberQuery($request)
            ->with(['student', 'branch', 'seat', 'slot', 'pauses', 'creator', 'approver'])
            ->findOrFail($id);
    }

    private function present(Membership $m): array
    {
        return [
            'id' => $m->id, 'code' => $m->code, 'status' => $m->status, 'source' => $m->source,
            'plan_duration' => $m->plan_duration,
            'start_date' => $m->start_date->toDateString(), 'end_date' => $m->end_date->toDateString(),
            'days_left' => $m->days_left, 'is_expiring_soon' => $m->is_expiring_soon,
            'locker_id' => $m->locker_id, 'locker_number' => $m->locker_number, 'locker_released_at' => $m->locker_released_at?->toDateTimeString(), 'pause_days' => $m->pause_days, 'attendance_token' => $m->attendance_token,
            'admission_fee' => $m->admission_fee, 'plan_fee' => $m->plan_fee,
            'locker_deposit' => $m->locker_deposit, 'total_amount' => $m->total_amount,
            'amount_paid' => $m->amount_paid, 'balance' => $m->balance,
            'payment_mode' => $m->payment_mode, 'payment_status' => $m->payment_status,
            'grace_until' => $m->grace_until?->toDateString(), 'renewal_count' => $m->renewal_count,
            'deposit_status' => $m->deposit_status, 'deposit_deduction' => $m->deposit_deduction,
            'deposit_refunded' => $m->deposit_refunded,
            'branch_rules' => $m->branch ? ['grace_days' => $m->branch->grace_days,
                'late_fee_amount' => $m->branch->late_fee_amount, 'late_fee_after_days' => $m->branch->late_fee_after_days] : null,
            'rejected_reason' => $m->rejected_reason, 'notes' => $m->notes,
            'created_at' => $m->created_at->toDateTimeString(),
            'student' => $m->student ? [
                'id' => $m->student->id, 'name' => $m->student->name, 'email' => $m->student->email,
                'phone' => $m->student->phone, 'exam' => $m->student->exam, 'address' => $m->student->address,
                'id_proof_type' => $m->student->id_proof_type,
                'id_proof_url' => $m->student->id_proof_path ? asset('storage/' . $m->student->id_proof_path) : null,
            ] : null,
            'branch' => $m->branch ? ['id' => $m->branch->id, 'name' => $m->branch->name, 'city' => $m->branch->city, 'slug' => $m->branch->slug] : null,
            'seat' => $m->seat ? ['id' => $m->seat->id, 'seat_number' => $m->seat->seat_number, 'section' => $m->seat->section, 'seat_type' => $m->seat->seat_type] : null,
            'slot' => $m->slot ? ['id' => $m->slot->id, 'name' => $m->slot->name, 'time_label' => $m->slot->time_label] : null,
            'pauses' => $m->relationLoaded('pauses') ? $m->pauses->map(fn ($p) => [
                'id' => $p->id, 'from_date' => $p->from_date->toDateString(),
                'to_date' => $p->to_date->toDateString(), 'days' => $p->days, 'reason' => $p->reason,
            ]) : [],
        ];
    }

    public function index(Request $request)
    {
        $q = $this->memberQuery($request)->with(['student', 'branch', 'seat', 'slot']);
        if ($request->filled('branch_id')) $q->where('branch_id', $request->integer('branch_id'));
        if ($request->filled('slot_id')) $q->where('timing_slot_id', $request->integer('slot_id'));
        if ($request->filled('status')) {
            if ($request->status === 'expiring') {
                $q->where('status', 'active')->whereDate('end_date', '>=', today())
                    ->whereDate('end_date', '<=', today()->addDays(3));
            } else {
                $q->where('status', $request->status);
            }
        }
        if ($request->filled('search')) {
            $s = '%' . $request->search . '%';
            $q->where(fn ($w) => $w->where('code', 'like', $s)
                ->orWhereHas('student', fn ($u) => $u->where('name', 'like', $s)->orWhere('phone', 'like', $s)->orWhere('email', 'like', $s)));
        }
        $members = $q->orderByDesc('id')->paginate(15)->withQueryString()
            ->through(fn ($m) => $this->present($m));
        $base = $this->memberQuery($request);
        return Inertia::render('panel/members', [
            'members' => $members,
            'branches' => $this->branchQuery($request)->orderByDesc('id')->get(['id', 'name', 'city']),
            'slots' => TimingSlot::where('is_active', true)->orderBy('sort_order')->orderByDesc('id')->get(['id', 'name']),
            'counts' => [
                'pending' => (clone $base)->where('status', 'pending')->count(),
                'active' => (clone $base)->where('status', 'active')->count(),
                'paused' => (clone $base)->where('status', 'paused')->count(),
                'expiring' => (clone $base)->where('status', 'active')
                    ->whereDate('end_date', '>=', today())->whereDate('end_date', '<=', today()->addDays(3))->count(),
                'waiting' => WaitingListEntry::whereIn('branch_id', $this->branchQuery($request)->pluck('id'))
                    ->where('status', 'waiting')->count(),
            ],
            'filters' => $request->only(['branch_id', 'slot_id', 'status', 'search']),
        ]);
    }

    /** Walk-in admission form: branch + slot + plan + start drive seat availability. */
    public function create(Request $request)
    {
        $branches = $this->branchQuery($request)->where('is_active', true)->orderBy('id')->get();
        $branch = $request->filled('branch_id')
            ? $this->resolveBranch($request, $request->integer('branch_id'))
            : $branches->first();
        $slots = $branch ? MembershipService::branchSlots($branch) : collect();
        $slot = $request->filled('slot_id')
            ? $slots->firstWhere('id', $request->integer('slot_id')) ?? $slots->first()
            : $slots->firstWhere('name', 'Day') ?? $slots->first();
        $duration = in_array($request->duration, ['day', 'week', 'month'], true) ? $request->duration : 'month';
        $start = $request->filled('start_date') ? Carbon::parse($request->start_date) : today();
        $end = MembershipService::endDate($start, $duration);
        $availableIds = ($branch && $slot) ? MembershipService::availableSeatIds($branch, $slot, $start, $end) : [];
        $seats = $branch ? Seat::where('branch_id', $branch->id)->orderBy('section')->orderBy('seat_number')->get()
            ->map(fn ($s) => [...$s->toArray(), 'available' => in_array($s->id, $availableIds, true)]) : collect();
        $prices = $branch ? $branch->prices()->get()->groupBy('timing_slot_id')
            ->map(fn ($g) => $g->pluck('price', 'duration')) : collect();
        return Inertia::render('panel/admission', [
            'branches' => $branches->map(fn ($b) => [
                'id' => $b->id, 'name' => $b->name, 'city' => $b->city,
                'admission_fee' => $b->admission_fee, 'locker_deposit' => $b->locker_deposit,
            ]),
            'branch' => $branch ? ['id' => $branch->id, 'name' => $branch->name, 'city' => $branch->city,
                'admission_fee' => $branch->admission_fee, 'locker_deposit' => $branch->locker_deposit] : null,
            'slots' => $slots->map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'time_label' => $s->time_label]),
            'prices' => $prices,
            'seats' => $seats,
            'lockers' => $branch ? LockerService::optionsFor($branch, $start, $end) : [],
            'selection' => [
                'branch_id' => $branch?->id, 'slot_id' => $slot?->id, 'duration' => $duration,
                'start_date' => $start->toDateString(), 'end_date' => $end->toDateString(),
                'plan_fee' => ($branch && $slot) ? MembershipService::planFee($branch, $slot, $duration) : null,
            ],
            'exams' => ['UPSC', 'SSC', 'Banking', 'NEET', 'JEE', 'Railway', 'State PSC', 'CA', 'College', 'Other'],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:160',
            'phone' => 'required|string|max:20',
            'exam' => 'nullable|string|max:60',
            'address' => 'nullable|string|max:255',
            'id_proof_type' => 'nullable|string|max:40',
            'id_proof' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
            'branch_id' => 'required|integer',
            'timing_slot_id' => 'required|integer',
            'seat_id' => 'required|integer',
            'plan_duration' => 'required|in:day,week,month',
            'start_date' => 'required|date',
            'locker' => 'boolean',
            'locker_id' => 'nullable',
            'amount_paid' => 'nullable|integer|min:0',
            'payment_mode' => 'nullable|in:cash,upi,card,bank',
            'notes' => 'nullable|string|max:500',
        ]);
        $branch = $this->resolveBranch($request, $data['branch_id']);
        $slot = MembershipService::branchSlots($branch)->firstWhere('id', $data['timing_slot_id']);
        abort_unless($slot, 404);
        $seat = Seat::where('branch_id', $branch->id)->findOrFail($data['seat_id']);
        $planFee = MembershipService::planFee($branch, $slot, $data['plan_duration']);
        if ($planFee === null) {
            return back()->withErrors(['plan_duration' => "The {$slot->name} {$data['plan_duration']} plan is not priced for this branch yet."])->withInput();
        }

        $student = User::where('email', $data['email'])->first();
        $tempPassword = null;
        if ($student && !$student->isStudent()) {
            return back()->withErrors(['email' => 'That email belongs to a staff account.'])->withInput();
        }
        if (!$student) {
            $tempPassword = Str::random(10);
            $student = User::create([
                'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'],
                'exam' => $data['exam'] ?? null, 'address' => $data['address'] ?? null,
                'id_proof_type' => $data['id_proof_type'] ?? null,
                'password' => $tempPassword, 'role' => 'student', 'is_active' => true,
            ]);
        } else {
            $student->update(array_filter([
                'phone' => $data['phone'], 'exam' => $data['exam'] ?? $student->exam,
                'address' => $data['address'] ?? $student->address,
                'id_proof_type' => $data['id_proof_type'] ?? $student->id_proof_type,
            ]));
        }
        if ($request->hasFile('id_proof')) {
            $student->update(['id_proof_path' => $request->file('id_proof')->store('id-proofs', 'public')]);
        }

        $start = Carbon::parse($data['start_date']);
        $end = MembershipService::endDate($start, $data['plan_duration']);
        $lockerChoice = ($data['locker_id'] ?? '') === 'none' ? null : ($data['locker_id'] ?? null);
        $wantsLocker = ($request->boolean('locker') && ($data['locker_id'] ?? '') !== 'none') || !empty($lockerChoice);
        $lockerDeposit = $wantsLocker ? $branch->locker_deposit : 0;
        $total = $branch->admission_fee + $planFee + $lockerDeposit;
        $paid = min((int) ($data['amount_paid'] ?? 0), $total);
        $membership = MembershipService::allocate([
            'student_id' => $student->id, 'branch_id' => $branch->id, 'seat_id' => $seat->id,
            'timing_slot_id' => $slot->id, 'plan_duration' => $data['plan_duration'],
            'start_date' => $start->toDateString(), 'end_date' => $end->toDateString(),
            'status' => 'active', 'source' => 'walk_in',
            'admission_fee' => $branch->admission_fee, 'plan_fee' => $planFee,
            'locker_deposit' => $lockerDeposit, 'total_amount' => $total, 'amount_paid' => $paid,
            'payment_mode' => $data['payment_mode'] ?? null,
            'payment_status' => $paid >= $total ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid'),
            'created_by' => $request->user()->id, 'approved_by' => $request->user()->id, 'approved_at' => now(),
            'notes' => $data['notes'] ?? null,
            'wants_locker' => $wantsLocker, 'locker_id' => $lockerChoice ? (int) $lockerChoice : null,
        ]);
        LedgerService::initialCharges($membership, $request->user()->id, $data['payment_mode'] ?? null);
        MembershipService::notify($student, 'Admission confirmed',
            "Seat {$seat->seat_number} ({$slot->name}) at {$branch->name} is yours from {$start->format('d M Y')} to {$end->format('d M Y')}. Membership {$membership->code}.",
            '/account/memberships');
        $response = redirect("/panel/members/{$membership->id}")
            ->with('success', "Admission done — {$student->name}, seat {$seat->seat_number}, {$slot->name} slot, valid till {$end->format('d M Y')}.");
        if ($tempPassword) $response->with('temp_password', $tempPassword);
        return $response;
    }

    public function show(Request $request, int $member)
    {
        $m = $this->resolveMember($request, $member);
        $branch = $m->branch;
        $slots = MembershipService::branchSlots($branch);
        $seatBranch = $request->filled('branch_id')
            ? $this->resolveBranch($request, $request->integer('branch_id')) : $branch;
        $availableIds = MembershipService::availableSeatIds($seatBranch, $m->slot, $m->start_date, $m->end_date);
        LedgerService::initialCharges($m);
        $m = $this->resolveMember($request, $member);
        return Inertia::render('panel/member-detail', [
            'member' => $this->present($m),
            'ledger' => $m->ledger()->orderByDesc('id')->get()->map(fn ($e) => LedgerService::present($e->load(['membership','branch','student']))),
            'renewals' => $m->renewals()->with(['oldSlot','newSlot'])->orderByDesc('id')->get()->map(fn ($r) => [
                'id' => $r->id, 'previous_end' => $r->previous_end_date->toDateString(),
                'new_start' => $r->new_start_date->toDateString(), 'new_end' => $r->new_end_date->toDateString(),
                'old_slot' => $r->oldSlot?->name, 'new_slot' => $r->newSlot?->name,
                'old_duration' => $r->old_duration, 'new_duration' => $r->new_duration,
                'plan_fee' => $r->plan_fee, 'late_fee' => $r->late_fee, 'amount_paid' => $r->amount_paid,
                'payment_mode' => $r->payment_mode, 'source' => $r->source,
                'created_at' => $r->created_at->toDateTimeString()]),
            'settlements' => $m->settlements()->orderByDesc('id')->get()->map(fn ($x) => [
                'id' => $x->id, 'deposit_amount' => $x->deposit_amount, 'locker_returned' => $x->locker_returned,
                'condition_note' => $x->condition_note, 'damage_deduction' => $x->damage_deduction,
                'dues_adjusted' => $x->dues_adjusted, 'refund_amount' => $x->refund_amount,
                'payable_amount' => $x->payable_amount, 'payment_mode' => $x->payment_mode,
                'created_at' => $x->created_at->toDateTimeString()]),
            'prices' => $branch->prices()->get()->groupBy('timing_slot_id')->map(fn ($g) => $g->pluck('price','duration')),
            'renew_quote' => in_array($m->status, ['active','paused','grace','expired'], true)
                ? RenewalService::quote($m, $m->plan_duration) : null,
            'branches' => $this->branchQuery($request)->where('is_active', true)->orderByDesc('id')
                ->get(['id', 'name', 'city']),
            'seat_branch_id' => $seatBranch->id,
            'slots' => $slots->map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'time_label' => $s->time_label]),
            'seats' => Seat::where('branch_id', $seatBranch->id)->orderBy('section')->orderBy('seat_number')->get()
                ->map(fn ($s) => [...$s->toArray(),
                    'available' => in_array($s->id, $availableIds, true) || $s->id === $m->seat_id]),
            'lockers' => LockerService::optionsFor($seatBranch, $m->start_date, $m->seatHeldUntil(), $m->id),
        ]);
    }

    public function approve(Request $request, int $member)
    {
        $m = $this->resolveMember($request, $member);
        abort_unless($m->status === 'pending', 422);
        $m->update(['status' => 'active', 'approved_by' => $request->user()->id, 'approved_at' => now()]);
        \App\Models\AuditLog::log('admission.approve', "Admission {$m->code} approved for {$m->student?->name}", $m->branch_id, 'Membership', $m->id);
        MembershipService::notify($m->student, 'Admission approved',
            "Your seat {$m->seat?->seat_number} ({$m->slot->name}) at {$m->branch->name} is confirmed till {$m->end_date->format('d M Y')}.",
            '/account/memberships');
        return back()->with('success', "Admission {$m->code} approved.");
    }

    public function reject(Request $request, int $member)
    {
        $data = $request->validate(['reason' => 'required|string|max:255']);
        $m = $this->resolveMember($request, $member);
        abort_unless($m->status === 'pending', 422);
        $branch = $m->branch; $slot = $m->slot;
        $m->update(['status' => 'rejected', 'rejected_reason' => $data['reason']]);
        LockerService::release($m->fresh());
        MembershipService::notify($m->student, 'Admission request update',
            "Your admission request at {$branch->name} could not be approved: {$data['reason']}", '/account/memberships');
        MembershipService::notifyWaitingList($branch, $slot);
        return back()->with('success', "Admission {$m->code} rejected and seat released.");
    }

    public function cancel(Request $request, int $member)
    {
        $m = $this->resolveMember($request, $member);
        abort_unless(in_array($m->status, ['pending', 'active', 'paused'], true), 422);
        $branch = $m->branch; $slot = $m->slot;
        $m->update(['status' => 'cancelled', 'grace_until' => null,
            'deposit_status' => $m->deposit_status === 'held' ? 'settlement_pending' : $m->deposit_status]);
        LockerService::release($m->fresh());
        MembershipService::notify($m->student, 'Membership cancelled',
            "Your {$slot->name} membership at {$branch->name} ({$m->code}) has been cancelled. Locker deposit settlement is handled at the branch.",
            '/account/memberships');
        MembershipService::notifyWaitingList($branch, $slot);
        return back()->with('success', "Membership {$m->code} cancelled; seat is free for the {$slot->name} slot.");
    }

    /** Pause / leave days: end date extends by the paused days, seat stays held. */
    public function pause(Request $request, int $member)
    {
        $data = $request->validate([
            'from_date' => 'required|date', 'days' => 'required|integer|min:1|max:90',
            'reason' => 'nullable|string|max:255',
        ]);
        $m = $this->resolveMember($request, $member);
        abort_unless(in_array($m->status, ['active', 'paused'], true), 422);
        $from = Carbon::parse($data['from_date']);
        MembershipPause::create([
            'membership_id' => $m->id, 'from_date' => $from->toDateString(),
            'to_date' => $from->copy()->addDays($data['days'] - 1)->toDateString(),
            'days' => $data['days'], 'reason' => $data['reason'] ?? null,
            'created_by' => $request->user()->id,
        ]);
        $newEnd = $m->end_date->copy()->addDays($data['days']);
        // Extended end must still not collide on the same seat/slot.
        if ($m->locker_id && !$m->locker_released_at
            && LockerService::conflicts($m->locker_id, $m->start_date, $newEnd, $m->id)->isNotEmpty()) {
            MembershipPause::where('membership_id', $m->id)->latest('id')->first()?->delete();
            return back()->withErrors(['days' => "Extending by those leave days would clash with the next student dedicated locker {$m->locker_number}. Change locker first."]);
        }
        if ($m->seat_id && !MembershipService::isSeatAvailable($m->seat_id, $m->slot, $m->start_date, $newEnd, $m->id)) {
            MembershipPause::where('membership_id', $m->id)->latest('id')->first()?->delete();
            return back()->withErrors(['days' => 'Extending by those leave days would clash with the next student on this seat. Change seat first.']);
        }
        $m->update([
            'status' => $from->isFuture() ? $m->status : 'paused',
            'end_date' => $newEnd->toDateString(),
            'pause_days' => $m->pause_days + $data['days'],
        ]);
        return back()->with('success', "{$data['days']} leave day(s) added — membership now valid till {$newEnd->format('d M Y')}.");
    }

    public function resume(Request $request, int $member)
    {
        $m = $this->resolveMember($request, $member);
        abort_unless($m->status === 'paused', 422);
        $m->update(['status' => 'active']);
        return back()->with('success', "Membership {$m->code} is active again.");
    }

    /** Seat change / slot change / branch transfer in one guarded action. */
    public function reallocate(Request $request, int $member)
    {
        $data = $request->validate([
            'branch_id' => 'nullable|integer', 'seat_id' => 'required|integer',
            'timing_slot_id' => 'required|integer',
            'locker_id' => 'nullable', 'locker' => 'boolean',
        ]);
        $m = $this->resolveMember($request, $member);
        abort_unless(in_array($m->status, Membership::HOLDING, true), 422);
        $branch = $this->resolveBranch($request, $data['branch_id'] ?? $m->branch_id);
        $slot = MembershipService::branchSlots($branch)->firstWhere('id', $data['timing_slot_id']);
        abort_unless($slot, 404);
        $seat = Seat::where('branch_id', $branch->id)->findOrFail($data['seat_id']);
        $oldBranch = $m->branch; $oldSlot = $m->slot;
        $changes = [
            'branch_id' => $branch->id, 'seat_id' => $seat->id, 'timing_slot_id' => $slot->id,
        ];
        // locker_id: ''/absent = keep current dedicated locker, 'none' = no
        // locker, numeric = choose that locker; locker=true = any free.
        if (($data['locker_id'] ?? '') === 'none') $changes['locker_id'] = null;
        elseif (!empty($data['locker_id'])) $changes['locker_id'] = (int) $data['locker_id'];
        elseif ($request->boolean('locker')) $changes['wants_locker'] = true;
        MembershipService::reallocate($m, $changes);
        MembershipService::notify($m->student, 'Seat updated',
            "Your seat is now {$seat->seat_number} ({$slot->name}) at {$branch->name}.", '/account/memberships');
        if ($oldBranch->id !== $branch->id || $oldSlot->id !== $slot->id) {
            MembershipService::notifyWaitingList($oldBranch, $oldSlot);
        }
        return back()->with('success', "Moved to seat {$seat->seat_number}, {$slot->name} slot, {$branch->name}.");
    }

    public function recordPayment(Request $request, int $member)
    {
        $data = $request->validate([
            'amount' => 'required|integer|min:1', 'payment_mode' => 'required|in:cash,upi,card,bank',
            'notes' => 'nullable|string|max:255',
        ]);
        $m = $this->resolveMember($request, $member);
        $entry = LedgerService::recordPayment($m, $data['amount'], $data['payment_mode'],
            $request->user()->id, null, $data['notes'] ?? 'Fee payment at branch');
        \App\Models\AuditLog::log('payment.record', "Payment ₹{$data['amount']} ({$data['payment_mode']}) for {$m->code}, receipt {$entry->receipt_code}", $m->branch_id, 'Membership', $m->id);
        MembershipService::notify($m->student, 'Payment received',
            '₹' . number_format($data['amount']) . " received for membership {$m->code}. Receipt {$entry->receipt_code}. Balance ₹" .
            number_format(max(0, LedgerService::balance($m->fresh()))) . '.',
            '/account/payments', 'payment');
        return back()->with('success', "Payment recorded ({$entry->receipt_code}). Balance now ₹" .
            number_format(max(0, LedgerService::balance($m->fresh()))) . '.');
    }

    public function idCard(Request $request, int $member)
    {
        $m = $this->resolveMember($request, $member);
        \App\Services\AttendanceService::ensureTokens($m->load('branch'));
        return Inertia::render('panel/id-card', ['member' => $this->present($m->fresh()->load(['student','branch','seat','slot']))]);
    }

    public function waitingList(Request $request)
    {
        $branchIds = $this->branchQuery($request)->pluck('id');
        $q = WaitingListEntry::whereIn('branch_id', $branchIds)->with(['student', 'branch', 'slot']);
        if ($request->filled('status')) $q->where('status', $request->status);
        if ($request->filled('branch_id')) $q->where('branch_id', $request->integer('branch_id'));
        $entries = $q->orderByDesc('id')->paginate(15)->withQueryString()->through(fn ($e) => [
            'id' => $e->id, 'status' => $e->status, 'plan_duration' => $e->plan_duration,
            'preferred_start' => $e->preferred_start?->toDateString(),
            'notified_at' => $e->notified_at?->toDateTimeString(),
            'created_at' => $e->created_at->toDateTimeString(),
            'student' => ['name' => $e->student->name, 'phone' => $e->student->phone, 'email' => $e->student->email, 'exam' => $e->student->exam],
            'branch' => ['id' => $e->branch->id, 'name' => $e->branch->name, 'city' => $e->branch->city],
            'slot' => ['name' => $e->slot->name, 'time_label' => $e->slot->time_label],
            'seats_available' => MembershipService::availableCount($e->branch, $e->slot,
                $e->preferred_start ?? today(),
                MembershipService::endDate($e->preferred_start ?? today(), $e->plan_duration)),
        ]);
        return Inertia::render('panel/waiting-list', [
            'entries' => $entries,
            'branches' => $this->branchQuery($request)->orderByDesc('id')->get(['id', 'name', 'city']),
            'filters' => $request->only(['status', 'branch_id']),
        ]);
    }

    public function waitingAction(Request $request, int $entry)
    {
        $data = $request->validate(['action' => 'required|in:notify,cancel']);
        $branchIds = $this->branchQuery($request)->pluck('id');
        $e = WaitingListEntry::whereIn('branch_id', $branchIds)->with(['student', 'branch', 'slot'])->findOrFail($entry);
        if ($data['action'] === 'cancel') {
            $e->update(['status' => 'cancelled']);
            return back()->with('success', 'Waiting list entry cancelled.');
        }
        $e->update(['status' => 'notified', 'notified_at' => now()]);
        MembershipService::notify($e->student, 'A seat opened up!',
            "A {$e->slot->name} seat is available at {$e->branch->name} ({$e->branch->city}). Please book or visit the branch soon.",
            "/branches/{$e->branch->slug}/book", 'waiting_list');
        return back()->with('success', "{$e->student->name} has been notified.");
    }
}
