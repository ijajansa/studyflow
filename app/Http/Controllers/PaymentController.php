<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesBranches;
use App\Models\Branch;
use App\Models\FeeLedgerEntry;
use App\Models\Membership;
use App\Models\PaymentOrder;
use App\Models\TimingSlot;
use App\Services\LedgerService;
use App\Services\MembershipService;
use App\Services\PaymentGatewayService;
use App\Services\RenewalService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/** Phase 3: fee ledger, renewal, deposit settlement, dues & collections. */
class PaymentController extends Controller
{
    use ScopesBranches;

    private function memberQuery(Request $request)
    {
        return Membership::whereIn('branch_id', $this->branchQuery($request)->pluck('id'));
    }

    private function resolveMember(Request $request, int $id): Membership
    {
        return $this->memberQuery($request)->with(['student', 'branch', 'seat', 'slot'])->findOrFail($id);
    }

    private function presentMember(Membership $m): array
    {
        return [
            'id' => $m->id, 'code' => $m->code, 'status' => $m->status,
            'plan_duration' => $m->plan_duration,
            'start_date' => $m->start_date->toDateString(), 'end_date' => $m->end_date->toDateString(),
            'grace_until' => $m->grace_until?->toDateString(), 'days_left' => $m->days_left,
            'total_amount' => $m->total_amount, 'amount_paid' => $m->amount_paid, 'balance' => $m->balance,
            'payment_status' => $m->payment_status, 'deposit_status' => $m->deposit_status,
            'locker_deposit' => $m->locker_deposit, 'locker_id' => $m->locker_released_at ? null : $m->locker_id, 'locker_number' => $m->locker_released_at ? null : $m->locker_number,
            'renewal_count' => $m->renewal_count,
            'student' => ['name' => $m->student->name, 'phone' => $m->student->phone, 'email' => $m->student->email, 'exam' => $m->student->exam],
            'branch' => ['id' => $m->branch->id, 'name' => $m->branch->name, 'city' => $m->branch->city,
                'locker_deposit' => $m->branch->locker_deposit, 'grace_days' => $m->branch->grace_days, 'late_fee_amount' => $m->branch->late_fee_amount,
                'late_fee_after_days' => $m->branch->late_fee_after_days],
            'seat' => $m->seat ? ['seat_number' => $m->seat->seat_number] : null,
            'slot' => ['id' => $m->slot->id, 'name' => $m->slot->name, 'time_label' => $m->slot->time_label],
        ];
    }

    // ---------- Backend: collections & dues ----------

    public function collections(Request $request)
    {
        $branchIds = $this->branchQuery($request)->pluck('id');
        // Lazy-backfill ledger for any membership missing entries.
        Membership::whereIn('branch_id', $branchIds)->whereDoesntHave('ledger')
            ->each(fn ($m) => LedgerService::initialCharges($m));

        $cash = fn () => FeeLedgerEntry::whereIn('branch_id', $branchIds)
            ->where(fn ($q) => $q->where(fn ($w) => $w->where('entry_type', 'payment')->where('category', 'payment'))
                ->orWhere('entry_type', 'refund'));
        $sumRange = function ($from, $to) use ($cash) {
            $rows = $cash()->whereDate('entry_date', '>=', $from)->whereDate('entry_date', '<=', $to)
                ->selectRaw("entry_type, SUM(amount) as total")->groupBy('entry_type')->pluck('total', 'entry_type');
            return (int) ($rows['payment'] ?? 0) - (int) ($rows['refund'] ?? 0);
        };
        $branchWise = Branch::whereIn('id', $branchIds)->orderByDesc('id')->get()->map(function ($b) use ($cash) {
            $month = $cash()->where('branch_id', $b->id)
                ->whereDate('entry_date', '>=', today()->startOfMonth())
                ->selectRaw("entry_type, SUM(amount) as total")->groupBy('entry_type')->pluck('total', 'entry_type');
            $dues = Membership::where('branch_id', $b->id)
                ->whereIn('status', ['pending', 'active', 'paused', 'grace', 'expired', 'cancelled'])
                ->whereColumn('total_amount', '>', 'amount_paid')
                ->selectRaw('COUNT(*) as members, SUM(total_amount - amount_paid) as amount')->first();
            return [
                'id' => $b->id, 'name' => $b->name, 'city' => $b->city,
                'grace_days' => $b->grace_days, 'late_fee_amount' => $b->late_fee_amount,
                'late_fee_after_days' => $b->late_fee_after_days,
                'month_collection' => (int) ($month['payment'] ?? 0) - (int) ($month['refund'] ?? 0),
                'dues_members' => (int) ($dues->members ?? 0), 'dues_amount' => (int) ($dues->amount ?? 0),
            ];
        });

        $q = $this->memberQuery($request)->with(['student', 'branch', 'seat', 'slot'])
            ->whereColumn('total_amount', '>', 'amount_paid')
            ->whereIn('status', ['pending', 'active', 'paused', 'grace', 'expired', 'cancelled']);
        if ($request->filled('branch_id')) $q->where('branch_id', $request->integer('branch_id'));
        if ($request->filled('filter') && $request->filter === 'overdue') {
            $q->whereDate('end_date', '<', today());
        }
        if ($request->filled('search')) {
            $s = '%' . $request->search . '%';
            $q->where(fn ($w) => $w->where('code', 'like', $s)
                ->orWhereHas('student', fn ($u) => $u->where('name', 'like', $s)->orWhere('phone', 'like', $s)));
        }
        $dues = $q->orderByDesc('id')->paginate(15)->withQueryString()
            ->through(fn ($m) => [...$this->presentMember($m),
                'overdue_days' => max(0, (int) $m->end_date->diffInDays(today(), false))]);

        $recent = FeeLedgerEntry::whereIn('branch_id', $branchIds)->with(['membership', 'branch', 'student'])
            ->orderByDesc('id')->limit(12)->get()->map(fn ($e) => LedgerService::present($e));

        return Inertia::render('panel/collections', [
            'stats' => [
                'today' => $sumRange(today(), today()),
                'week' => $sumRange(today()->startOfWeek(), today()),
                'month' => $sumRange(today()->startOfMonth(), today()),
                'dues_amount' => (int) $branchWise->sum('dues_amount'),
                'dues_members' => (int) $branchWise->sum('dues_members'),
                'overdue_members' => $this->memberQuery($request)
                    ->whereColumn('total_amount', '>', 'amount_paid')->whereDate('end_date', '<', today())
                    ->whereIn('status', ['active', 'paused', 'grace', 'expired', 'cancelled'])->count(),
            ],
            'branch_wise' => $branchWise,
            'dues' => $dues,
            'recent' => $recent,
            'branches' => $this->branchQuery($request)->orderByDesc('id')->get(['id', 'name', 'city']),
            'can_configure' => !$request->user()->isManager(),
            'filters' => array_merge(['branch_id' => null, 'filter' => null, 'search' => null], $request->only(['branch_id', 'filter', 'search'])),
        ]);
    }

    public function exportPayments(Request $request)
    {
        $branchIds = $this->branchQuery($request)->pluck('id');
        $from = $request->filled('from') ? Carbon::parse($request->from) : today()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->to) : today();
        $rows = FeeLedgerEntry::whereIn('branch_id', $branchIds)
            ->whereDate('entry_date', '>=', $from)->whereDate('entry_date', '<=', $to)
            ->with(['membership', 'branch', 'student'])->orderByDesc('id')->get();
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Receipt', 'Membership', 'Student', 'Phone', 'Branch', 'Type', 'Category', 'Amount', 'Mode', 'Balance after', 'Notes']);
            foreach ($rows as $e) {
                fputcsv($out, [$e->entry_date->toDateString(), $e->receipt_code, $e->membership?->code,
                    $e->student?->name, $e->student?->phone, $e->branch?->name, $e->entry_type, $e->category,
                    $e->amount, $e->payment_mode, $e->balance_after, $e->notes]);
            }
            fclose($out);
        }, 'studyflow-payments-' . $from->toDateString() . '-to-' . $to->toDateString() . '.csv',
            ['Content-Type' => 'text/csv']);
    }

    public function updateBranchSettings(Request $request, int $branch)
    {
        abort_if($request->user()->isManager(), 403);
        $data = $request->validate([
            'grace_days' => 'required|integer|min:0|max:30',
            'late_fee_amount' => 'required|integer|min:0|max:100000',
            'late_fee_after_days' => 'required|integer|min:0|max:60',
        ]);
        $b = $this->resolveBranch($request, $branch);
        $b->update($data);
        return back()->with('success', "Payment rules saved for {$b->name}: {$data['grace_days']} grace day(s), late fee ₹" .
            number_format($data['late_fee_amount']) . " after {$data['late_fee_after_days']} day(s).");
    }

    public function applyLateFees(Request $request)
    {
        $count = 0;
        $this->memberQuery($request)->whereColumn('total_amount', '>', 'amount_paid')
            ->whereIn('status', ['active', 'paused', 'grace', 'expired'])
            ->with(['branch', 'student'])->each(function ($m) use (&$count, $request) {
                if (LedgerService::applyLateFeeIfDue($m, $request->user()->id)) $count++;
            });
        return back()->with('success', $count ? "Late fee applied to {$count} member(s)." : 'No new late fees were due.');
    }

    // ---------- Backend: member ledger actions ----------

    public function addCharge(Request $request, int $member)
    {
        $data = $request->validate([
            'category' => 'required|in:late_fee,damage,other,plan,admission',
            'amount' => 'required|integer|min:1|max:1000000',
            'notes' => 'nullable|string|max:255',
        ]);
        $m = $this->resolveMember($request, $member);
        LedgerService::initialCharges($m, $request->user()->id);
        LedgerService::add($m, 'charge', $data['category'], $data['amount'], [
            'due_date' => today(), 'notes' => $data['notes'] ?? ucfirst(str_replace('_', ' ', $data['category'])) . ' charge',
            'created_by' => $request->user()->id,
        ]);
        return back()->with('success', 'Charge added. Balance now ₹' . number_format(max(0, LedgerService::balance($m->fresh()))) . '.');
    }

    public function addRefund(Request $request, int $member)
    {
        $data = $request->validate([
            'amount' => 'required|integer|min:1|max:1000000',
            'payment_mode' => 'required|in:cash,upi,card,bank',
            'notes' => 'nullable|string|max:255',
        ]);
        $m = $this->resolveMember($request, $member);
        LedgerService::initialCharges($m, $request->user()->id);
        LedgerService::add($m, 'refund', 'refund', $data['amount'], [
            'payment_mode' => $data['payment_mode'], 'notes' => $data['notes'] ?? 'Fee refund',
            'created_by' => $request->user()->id, 'receipt' => true,
        ]);
        MembershipService::notify($m->student, 'Refund recorded',
            'A refund of ₹' . number_format($data['amount']) . " was recorded for membership {$m->code}.",
            '/account/payments', 'payment');
        return back()->with('success', 'Refund recorded with receipt.');
    }

    public function renewBackend(Request $request, int $member)
    {
        $data = $request->validate([
            'plan_duration' => 'required|in:day,week,month',
            'timing_slot_id' => 'nullable|integer',
            'amount_paid' => 'nullable|integer|min:0',
            'payment_mode' => 'nullable|in:cash,upi,card,bank',
            'locker_id' => 'nullable', 'locker' => 'boolean',
        ]);
        $m = $this->resolveMember($request, $member);
        $slot = ($data['timing_slot_id'] ?? null)
            ? MembershipService::branchSlots($m->branch)->firstWhere('id', $data['timing_slot_id']) : $m->slot;
        abort_unless($slot, 404);
        $renewal = RenewalService::renew($m, [
            'duration' => $data['plan_duration'], 'slot' => $slot,
            'amount_paid' => (int) ($data['amount_paid'] ?? 0),
            'payment_mode' => $data['payment_mode'] ?? null,
            'source' => 'backend', 'created_by' => $request->user()->id,
            'locker_id' => !empty($data['locker_id']) && $data['locker_id'] !== 'none' ? (int) $data['locker_id'] : null,
            'wants_locker' => $request->boolean('locker'),
        ]);
        return back()->with('success', "Renewed till {$renewal->new_end_date->format('d M Y')} ({$slot->name}, {$data['plan_duration']}). Balance ₹" .
            number_format(max(0, LedgerService::balance($m->fresh()))) . '.');
    }

    public function settleDeposit(Request $request, int $member)
    {
        $data = $request->validate([
            'locker_returned' => 'boolean',
            'damage_deduction' => 'nullable|integer|min:0|max:1000000',
            'condition_note' => 'nullable|string|max:255',
            'payment_mode' => 'nullable|in:cash,upi,card,bank',
        ]);
        $m = $this->resolveMember($request, $member);
        $s = RenewalService::settleDeposit($m, [
            'locker_returned' => $request->boolean('locker_returned', true),
            'damage_deduction' => (int) ($data['damage_deduction'] ?? 0),
            'condition_note' => $data['condition_note'] ?? null,
            'payment_mode' => $data['payment_mode'] ?? 'cash',
            'settled_by' => $request->user()->id,
        ]);
        return back()->with('success', "Deposit settled — refund ₹" . number_format($s->refund_amount) .
            ", dues adjusted ₹" . number_format($s->dues_adjusted) .
            ($s->payable_amount ? ", still payable ₹" . number_format($s->payable_amount) : '') . '.');
    }

    public function receiptPanel(Request $request, int $entry)
    {
        $branchIds = $this->branchQuery($request)->pluck('id');
        $e = FeeLedgerEntry::whereIn('branch_id', $branchIds)
            ->with(['membership.seat', 'membership.slot', 'branch', 'student'])->findOrFail($entry);
        return Inertia::render('account/receipt', ['entry' => $this->receiptData($e), 'back_url' => "/panel/members/{$e->membership_id}"]);
    }

    private function receiptData(FeeLedgerEntry $e): array
    {
        $m = $e->membership;
        $whatsText = "StudyFlow receipt {$e->receipt_code}: {$e->student?->name}, membership {$m?->code}, " .
            ucfirst(str_replace('_', ' ', $e->category)) . ' ₹' . number_format($e->amount) .
            " at {$e->branch?->name} on {$e->entry_date->format('d M Y')}. Balance after: ₹" .
            number_format(max(0, $e->balance_after)) . '.';
        $phone = preg_replace('/\D/', '', (string) $e->student?->phone);
        if (strlen($phone) === 10) $phone = '91' . $phone;
        return [
            ...LedgerService::present($e),
            'seat' => $m?->seat?->seat_number, 'slot' => $m?->slot?->name,
            'validity' => $m ? $m->start_date->format('d M Y') . ' → ' . $m->end_date->format('d M Y') : null,
            'whatsapp_url' => 'https://wa.me/' . $phone . '?text=' . urlencode($whatsText),
            'whatsapp_share_url' => 'https://wa.me/?text=' . urlencode($whatsText),
        ];
    }

    // ---------- Student frontend ----------

    public function myPayments(Request $request)
    {
        $user = $request->user();
        Membership::where('student_id', $user->id)->whereDoesntHave('ledger')
            ->each(fn ($m) => LedgerService::initialCharges($m));
        $entries = FeeLedgerEntry::where('student_id', $user->id)
            ->with(['membership', 'branch', 'student'])->orderByDesc('id')
            ->paginate(20)->withQueryString()->through(fn ($e) => LedgerService::present($e));
        $memberships = Membership::where('student_id', $user->id)
            ->with(['branch', 'seat', 'slot'])->orderByDesc('id')->get()
            ->map(fn ($m) => $this->presentMember($m));
        return Inertia::render('account/payments', [
            'entries' => $entries, 'memberships' => $memberships,
            'razorpay_configured' => PaymentGatewayService::razorpayConfigured(),
        ]);
    }

    public function receiptMine(Request $request, int $entry)
    {
        $e = FeeLedgerEntry::where('student_id', $request->user()->id)
            ->with(['membership.seat', 'membership.slot', 'branch', 'student'])->findOrFail($entry);
        return Inertia::render('account/receipt', ['entry' => $this->receiptData($e), 'back_url' => '/account/payments']);
    }

    public function renewPage(Request $request, int $member)
    {
        $m = Membership::where('student_id', $request->user()->id)
            ->with(['branch', 'seat', 'slot'])->findOrFail($member);
        $duration = in_array($request->duration, ['day', 'week', 'month'], true) ? $request->duration : $m->plan_duration;
        $slots = MembershipService::branchSlots($m->branch);
        $slot = $request->filled('slot_id')
            ? $slots->firstWhere('id', $request->integer('slot_id')) ?? $m->slot : $m->slot;
        $prices = $m->branch->prices()->get()->groupBy('timing_slot_id')
            ->map(fn ($g) => $g->pluck('price', 'duration'));
        return Inertia::render('account/renew', [
            'member' => $this->presentMember($m),
            'slots' => $slots->map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'time_label' => $s->time_label]),
            'prices' => $prices,
            'selection' => ['slot_id' => $slot->id, 'duration' => $duration],
            'quote' => RenewalService::quote($m, $duration, $slot),
            'renewals' => $m->renewals()->with(['oldSlot', 'newSlot'])->orderByDesc('id')->get()->map(fn ($r) => [
                'id' => $r->id, 'previous_end' => $r->previous_end_date->toDateString(),
                'new_start' => $r->new_start_date->toDateString(), 'new_end' => $r->new_end_date->toDateString(),
                'old_slot' => $r->oldSlot?->name, 'new_slot' => $r->newSlot?->name,
                'old_duration' => $r->old_duration, 'new_duration' => $r->new_duration,
                'plan_fee' => $r->plan_fee, 'late_fee' => $r->late_fee,
                'amount_paid' => $r->amount_paid, 'payment_mode' => $r->payment_mode,
                'source' => $r->source, 'created_at' => $r->created_at->toDateTimeString(),
            ]),
            'razorpay_configured' => PaymentGatewayService::razorpayConfigured(),
            'razorpay_key' => config('studyflow.razorpay.key'),
        ]);
    }

    public function renewMine(Request $request, int $member)
    {
        $data = $request->validate([
            'plan_duration' => 'required|in:day,week,month',
            'timing_slot_id' => 'nullable|integer',
            'payment_method' => 'required|in:test,razorpay,pay_at_branch',
            'amount_paid' => 'nullable|integer|min:0',
            'locker_id' => 'nullable', 'locker' => 'boolean',
        ]);
        $m = Membership::where('student_id', $request->user()->id)
            ->with(['branch', 'seat', 'slot', 'student'])->findOrFail($member);
        $slot = ($data['timing_slot_id'] ?? null)
            ? MembershipService::branchSlots($m->branch)->firstWhere('id', $data['timing_slot_id']) : $m->slot;
        abort_unless($slot, 404);
        $lockerOpts = ['locker_id' => !empty($data['locker_id']) && $data['locker_id'] !== 'none' ? (int) $data['locker_id'] : null,
            'wants_locker' => $request->boolean('locker')];
        $quote = RenewalService::quote($m, $data['plan_duration'], $slot, $lockerOpts);
        if ($quote['plan_fee'] === null) {
            return back()->withErrors(['plan_duration' => 'That plan is not priced at this branch yet.']);
        }
        if (!$quote['seat_available']) {
            return back()->withErrors(['seat_id' => 'Your seat is no longer available for that slot/period. Please visit the branch to pick another seat.']);
        }
        if (!$quote['locker_available']) {
            return back()->withErrors(['locker_id' => 'That locker is dedicated to another student (all slots). Pick a different free locker or renew without a locker.']);
        }
        $total = $quote['total'] + max(0, LedgerService::balance($m)); // include old dues in online payment
        if ($data['payment_method'] === 'pay_at_branch') {
            $renewal = RenewalService::renew($m, [
                'duration' => $data['plan_duration'], 'slot' => $slot,
                'amount_paid' => 0, 'payment_mode' => null, 'source' => 'online',
                'created_by' => $request->user()->id,
                'locker_id' => $lockerOpts['locker_id'], 'wants_locker' => $lockerOpts['wants_locker'],
            ]);
            return redirect('/account/memberships')->with('renewal_success', $this->renewalFlash($m->fresh(), $renewal, 0));
        }
        $order = PaymentGatewayService::createOrder($m, 'renewal', max(1, $total), $data['payment_method'], [
            'duration' => $data['plan_duration'], 'slot_id' => $slot->id,
            'locker_id' => $lockerOpts['locker_id'], 'wants_locker' => $lockerOpts['wants_locker'],
        ]);
        if ($data['payment_method'] === 'test') {
            $renewal = $this->completePaidOrder($order, 'online_test', 'test_pay_' . $order->id);
            return redirect('/account/memberships')->with('renewal_success',
                $this->renewalFlash($m->fresh(), $renewal, $order->amount));
        }
        // Razorpay: hand checkout details to the frontend; verify completes renewal.
        return back()->with('razorpay_checkout', [
            'key' => config('studyflow.razorpay.key'), 'order_id' => $order->provider_order_id,
            'amount' => $order->amount * 100, 'membership_id' => $m->id,
            'name' => 'StudyFlow', 'description' => "Renewal {$m->code}",
        ]);
    }

    public function verifyRazorpay(Request $request, int $member)
    {
        $data = $request->validate([
            'razorpay_order_id' => 'required|string', 'razorpay_payment_id' => 'required|string',
            'razorpay_signature' => 'required|string',
        ]);
        $m = Membership::where('student_id', $request->user()->id)->findOrFail($member);
        $order = PaymentOrder::where('membership_id', $m->id)
            ->where('provider_order_id', $data['razorpay_order_id'])->firstOrFail();
        if (!PaymentGatewayService::verifyRazorpaySignature($data['razorpay_order_id'], $data['razorpay_payment_id'], $data['razorpay_signature'])) {
            $order->update(['status' => 'failed']);
            return back()->withErrors(['payment_method' => 'Payment verification failed. If money was deducted, contact the branch.']);
        }
        $result = $this->completePaidOrder($order, 'online', $data['razorpay_payment_id']);
        if ($order->purpose === 'renewal') {
            return redirect('/account/memberships')->with('renewal_success', $this->renewalFlash($m->fresh(), $result, $order->amount));
        }
        return redirect('/account/payments')->with('success', 'Payment successful. Receipt is in your payments.');
    }

    /** Razorpay webhook (signature-verified, idempotent). */
    public function razorpayWebhook(Request $request)
    {
        $payload = $request->getContent();
        if (!PaymentGatewayService::verifyWebhookSignature($payload, $request->header('X-Razorpay-Signature'))) {
            return response()->json(['error' => 'invalid signature'], 400);
        }
        $event = $request->input('event');
        if (in_array($event, ['payment.captured', 'order.paid'], true)) {
            $entity = $request->input('payload.payment.entity', []);
            $order = PaymentOrder::where('provider_order_id', $entity['order_id'] ?? '')->first();
            if ($order && $order->status !== 'paid') {
                $this->completePaidOrder($order, 'online', $entity['id'] ?? null);
            }
        }
        return response()->json(['ok' => true]);
    }

    private function completePaidOrder(PaymentOrder $order, string $mode, ?string $paymentId)
    {
        return DB::transaction(function () use ($order, $mode, $paymentId) {
            $order = PaymentOrder::where('id', $order->id)->lockForUpdate()->firstOrFail();
            if ($order->status === 'paid') {
                return $order->purpose === 'renewal'
                    ? \App\Models\MembershipRenewal::where('reference', "order:{$order->id}")->first() : null;
            }
            $order->update(['status' => 'paid', 'provider_payment_id' => $paymentId, 'paid_at' => now()]);
            $m = Membership::with(['branch', 'seat', 'slot', 'student'])->findOrFail($order->membership_id);
            if ($order->purpose === 'renewal') {
                $slot = TimingSlot::find($order->meta['slot_id'] ?? $m->timing_slot_id) ?? $m->slot;
                return RenewalService::renew($m, [
                    'duration' => $order->meta['duration'] ?? $m->plan_duration, 'slot' => $slot,
                    'amount_paid' => $order->amount, 'payment_mode' => $mode,
                    'source' => 'online', 'created_by' => $m->student_id,
                    'reference' => "order:{$order->id}",
                    'locker_id' => $order->meta['locker_id'] ?? null,
                    'wants_locker' => $order->meta['wants_locker'] ?? false,
                ]);
            }
            LedgerService::recordPayment($m, $order->amount, $mode, $m->student_id,
                "order:{$order->id}:payment", 'Online dues payment');
            return null;
        });
    }

    private function renewalFlash(Membership $m, $renewal, int $paid): array
    {
        return [
            'code' => $m->code, 'seat' => $m->seat?->seat_number, 'slot' => $m->slot?->name,
            'branch' => $m->branch?->name, 'city' => $m->branch?->city,
            'new_end' => $renewal->new_end_date->format('d M Y'),
            'paid' => $paid, 'balance' => max(0, LedgerService::balance($m)),
        ];
    }

    public function payDuesMine(Request $request, int $member)
    {
        $data = $request->validate([
            'amount' => 'required|integer|min:1',
            'payment_method' => 'required|in:test,razorpay',
        ]);
        $m = Membership::where('student_id', $request->user()->id)
            ->with(['branch', 'seat', 'slot', 'student'])->findOrFail($member);
        LedgerService::initialCharges($m);
        $balance = LedgerService::balance($m->fresh());
        if ($balance <= 0) return back()->with('success', 'No dues pending for this membership.');
        $amount = min($data['amount'], $balance);
        $order = PaymentGatewayService::createOrder($m, 'dues', $amount, $data['payment_method']);
        if ($data['payment_method'] === 'test') {
            $this->completePaidOrder($order, 'online_test', 'test_pay_' . $order->id);
            return back()->with('success', 'Test payment successful — ₹' . number_format($amount) . ' paid. Receipt added below.');
        }
        return back()->with('razorpay_checkout', [
            'key' => config('studyflow.razorpay.key'), 'order_id' => $order->provider_order_id,
            'amount' => $order->amount * 100, 'membership_id' => $m->id,
            'name' => 'StudyFlow', 'description' => "Dues {$m->code}",
        ]);
    }
}
