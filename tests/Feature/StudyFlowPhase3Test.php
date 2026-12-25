<?php
namespace Tests\Feature;

use App\Models\Branch;
use App\Models\FeeLedgerEntry;
use App\Models\Membership;
use App\Models\Seat;
use App\Models\SlotPrice;
use App\Models\TimingSlot;
use App\Models\User;
use App\Models\WaitingListEntry;
use App\Notifications\MembershipNotification;
use App\Services\LedgerService;
use App\Services\MembershipService;
use App\Services\RenewalService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class StudyFlowPhase3Test extends TestCase
{
    use RefreshDatabase;

    private User $super; private User $ownerA; private User $ownerB; private User $manager;
    private Branch $branchA; private Branch $branchB;
    private array $slots = []; private Seat $seatA1; private Seat $seatA2;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $mk = fn ($email, $role, $branchId = null) => User::create([
            'name' => ucfirst($role) . ' ' . $email, 'email' => $email, 'role' => $role,
            'branch_id' => $branchId, 'password' => 'password', 'is_active' => true, 'phone' => '9876543210',
        ]);
        $this->super = $mk('super@test.in', 'superadmin');
        $this->ownerA = $mk('ownera@test.in', 'owner');
        $this->ownerB = $mk('ownerb@test.in', 'owner');
        $branch = fn ($owner, $name, $slug, $city) => Branch::create([
            'owner_id' => $owner->id, 'name' => $name, 'slug' => $slug, 'city' => $city,
            'area' => 'Test Area', 'is_active' => true, 'admission_fee' => 200, 'locker_deposit' => 500,
            'grace_days' => 3, 'late_fee_amount' => 100, 'late_fee_after_days' => 3,
        ]);
        $this->branchA = $branch($this->ownerA, 'Branch A', 'branch-a-pune', 'Pune');
        $this->branchB = $branch($this->ownerB, 'Branch B', 'branch-b-patna', 'Patna');
        $this->manager = $mk('manager@test.in', 'manager', $this->branchA->id);
        $defs = [
            'Morning' => ['06:00', '12:00', false], 'Day' => ['09:00', '21:00', false],
            'Evening' => ['16:00', '22:00', false], 'Night' => ['22:00', '00:00', false],
            '24 Hours' => ['00:00', '00:00', true],
        ];
        $i = 1;
        foreach ($defs as $name => [$start, $end, $is24]) {
            $this->slots[$name] = TimingSlot::create(['name' => $name, 'start_time' => $start, 'end_time' => $end,
                'is_24h' => $is24, 'is_standard' => true, 'is_active' => true, 'sort_order' => $i++]);
            foreach (['day' => 100, 'week' => 500, 'month' => 1200] as $dur => $price) {
                SlotPrice::create(['branch_id' => $this->branchA->id, 'timing_slot_id' => $this->slots[$name]->id,
                    'duration' => $dur, 'price' => $price]);
            }
        }
        $this->seatA1 = Seat::create(['branch_id' => $this->branchA->id, 'seat_number' => 'A-01', 'section' => 'A',
            'status' => 'active', 'has_locker' => true, 'locker_number' => 'L-A1']);
        $this->seatA2 = Seat::create(['branch_id' => $this->branchA->id, 'seat_number' => 'A-02', 'section' => 'A',
            'status' => 'active', 'has_locker' => true, 'locker_number' => 'L-A2']);
    }

    private function student(string $email): User
    {
        return User::create(['name' => 'Student ' . $email, 'email' => $email, 'role' => 'student',
            'password' => 'password', 'is_active' => true, 'phone' => '9876500000', 'exam' => 'UPSC']);
    }

    private function allocate(User $student, Seat $seat, string $slot, string $start, string $duration = 'month',
        string $status = 'active', int $paid = 1900): Membership
    {
        $m = MembershipService::allocate([
            'student_id' => $student->id, 'branch_id' => $seat->branch_id, 'seat_id' => $seat->id,
            'timing_slot_id' => $this->slots[$slot]->id, 'plan_duration' => $duration,
            'start_date' => $start, 'end_date' => MembershipService::endDate($start, $duration)->toDateString(),
            'status' => $status, 'source' => 'walk_in',
            'admission_fee' => 200, 'plan_fee' => 1200, 'locker_deposit' => 500,
            'total_amount' => 1900, 'amount_paid' => $paid, 'payment_mode' => 'upi',
            'payment_status' => $paid >= 1900 ? 'paid' : 'partial',
        ]);
        LedgerService::initialCharges($m, null, 'upi');
        return $m->fresh();
    }

    public function test_ledger_balance_math_partial_charge_refund(): void
    {
        $m = $this->allocate($this->student('led@test.in'), $this->seatA1, 'Day', today()->toDateString(), 'month', 'active', 1000);
        $this->assertSame(900, LedgerService::balance($m)); // 1900 charges - 1000 paid
        $this->assertSame(900, $m->balance);
        $this->assertSame(4, FeeLedgerEntry::where('membership_id', $m->id)->count()); // 3 charges + 1 payment
        // Partial payment via backend
        $this->actingAs($this->ownerA)->post("/panel/members/{$m->id}/payment",
            ['amount' => 400, 'payment_mode' => 'cash'])->assertRedirect();
        $this->assertSame(500, LedgerService::balance($m->fresh()));
        // Damage charge
        $this->actingAs($this->ownerA)->post("/panel/members/{$m->id}/charge",
            ['category' => 'damage', 'amount' => 150, 'notes' => 'Locker lock'])->assertRedirect();
        $this->assertSame(650, LedgerService::balance($m->fresh()));
        // Pay full then refund excess: balance returns correctly
        LedgerService::recordPayment($m, 650, 'upi', $this->ownerA->id);
        $this->assertSame(0, LedgerService::balance($m->fresh()));
        $this->actingAs($this->ownerA)->post("/panel/members/{$m->id}/refund",
            ['amount' => 200, 'payment_mode' => 'upi', 'notes' => 'Excess refund'])->assertRedirect();
        $this->assertSame(200, LedgerService::balance($m->fresh())); // refund paid out re-opens balance
        $receipt = FeeLedgerEntry::where('membership_id', $m->id)->where('entry_type', 'refund')->first();
        $this->assertNotNull($receipt->receipt_code);
        // Receipt page + WhatsApp link
        $this->actingAs($this->ownerA)->get("/panel/receipts/{$receipt->id}")->assertOk()
            ->assertInertia(fn ($p) => $p->component('account/receipt')
                ->where('entry.receipt_code', $receipt->receipt_code)
                ->where('entry.whatsapp_url', fn ($u) => str_contains($u, 'wa.me/919876500000')));
    }

    public function test_renewal_extends_end_date_and_charges_current_price(): void
    {
        $m = $this->allocate($this->student('ren@test.in'), $this->seatA1, 'Day', today()->subDays(20)->toDateString());
        $oldEnd = $m->end_date->copy();
        // Price rises before renewal: renewal uses current price
        SlotPrice::where('branch_id', $this->branchA->id)->where('timing_slot_id', $this->slots['Day']->id)
            ->where('duration', 'month')->update(['price' => 1500]);
        $this->actingAs($m->student)->post("/account/memberships/{$m->id}/renew", [
            'plan_duration' => 'month', 'timing_slot_id' => $this->slots['Day']->id, 'payment_method' => 'test',
        ])->assertRedirect('/account/memberships')->assertSessionHas('renewal_success');
        $m->refresh();
        $expectedEnd = MembershipService::endDate($oldEnd->copy()->addDay(), 'month');
        $this->assertSame($expectedEnd->toDateString(), $m->end_date->toDateString());
        $this->assertSame(1, $m->renewal_count);
        $this->assertSame(0, LedgerService::balance($m)); // paid 1500 online test
        $this->assertDatabaseHas('membership_renewals', ['membership_id' => $m->id, 'plan_fee' => 1500, 'source' => 'online']);
        $this->assertDatabaseHas('payment_orders', ['membership_id' => $m->id, 'provider' => 'test', 'status' => 'paid', 'amount' => 1500]);
        // Renewal history visible on renew page
        $this->actingAs($m->student)->get("/account/memberships/{$m->id}/renew")->assertOk()
            ->assertInertia(fn ($p) => $p->component('account/renew')->has('renewals', 1));
    }

    public function test_renewal_slot_change_and_backend_renewal_partial(): void
    {
        $m = $this->allocate($this->student('ren2@test.in'), $this->seatA1, 'Day', today()->subDays(10)->toDateString());
        $this->actingAs($this->ownerA)->post("/panel/members/{$m->id}/renew", [
            'plan_duration' => 'week', 'timing_slot_id' => $this->slots['Night']->id,
            'amount_paid' => 200, 'payment_mode' => 'cash',
        ])->assertRedirect();
        $m->refresh();
        $this->assertSame($this->slots['Night']->id, $m->timing_slot_id);
        $this->assertSame('week', $m->plan_duration);
        $this->assertSame(300, LedgerService::balance($m)); // 500 week - 200 paid
    }

    public function test_renewal_blocked_when_seat_taken_after_expiry(): void
    {
        $old = $this->allocate($this->student('old@test.in'), $this->seatA1, 'Day', today()->subDays(40)->toDateString());
        $old->update(['status' => 'expired']);
        // Another student takes the seat now
        $this->allocate($this->student('new@test.in'), $this->seatA1, 'Day', today()->toDateString());
        $this->actingAs($old->student)->post("/account/memberships/{$old->id}/renew", [
            'plan_duration' => 'month', 'timing_slot_id' => $this->slots['Day']->id, 'payment_method' => 'test',
        ])->assertSessionHasErrors('seat_id');
        $this->assertSame('expired', $old->fresh()->status);
        $this->assertSame(0, $old->fresh()->renewal_count);
    }

    public function test_grace_holds_seat_then_releases_and_notifies_waiting(): void
    {
        $m = $this->allocate($this->student('grace@test.in'), $this->seatA1, 'Day', today()->subDays(31)->toDateString());
        // end was yesterday-ish; force end = yesterday
        $m->update(['end_date' => today()->subDay()->toDateString()]);
        $waiter = $this->student('wait@test.in');
        $entry = WaitingListEntry::create(['student_id' => $waiter->id, 'branch_id' => $this->branchA->id,
            'timing_slot_id' => $this->slots['Day']->id, 'plan_duration' => 'month', 'status' => 'waiting']);
        $this->artisan('studyflow:membership-lifecycle')->assertSuccessful();
        $m->refresh();
        $this->assertSame('grace', $m->status);
        $this->assertSame(today()->addDays(2)->toDateString(), $m->grace_until->toDateString());
        // Seat held during grace: another admission overlapping grace is blocked
        $this->assertFalse(MembershipService::isSeatAvailable($this->seatA1->id, $this->slots['Day'], today(), today()->addDays(20)));
        $this->assertSame('waiting', $entry->fresh()->status);
        // Renewal during grace works seamlessly from day after end
        $this->actingAs($m->student)->post("/account/memberships/{$m->id}/renew", [
            'plan_duration' => 'month', 'timing_slot_id' => $this->slots['Day']->id, 'payment_method' => 'pay_at_branch',
        ])->assertRedirect('/account/memberships');
        $this->assertSame('active', $m->fresh()->status);
        $this->assertNull($m->fresh()->grace_until);

        // Second member: grace lapses -> expired + waiting notified
        $m2 = $this->allocate($this->student('grace2@test.in'), $this->seatA2, 'Day', today()->subDays(40)->toDateString());
        $m2->update(['status' => 'grace', 'end_date' => today()->subDays(5)->toDateString(),
            'grace_until' => today()->subDay()->toDateString()]);
        $this->artisan('studyflow:membership-lifecycle')->assertSuccessful();
        $this->assertSame('expired', $m2->fresh()->status);
        $this->assertSame('settlement_pending', $m2->fresh()->deposit_status);
        $this->assertSame('notified', $entry->fresh()->status);
        Notification::assertSentTo($waiter, MembershipNotification::class);
    }

    public function test_renewal_reminders_7_3_1_once_only(): void
    {
        foreach ([7, 3, 1] as $i => $days) {
            $seat = Seat::create(['branch_id' => $this->branchA->id, 'seat_number' => "R-0{$i}", 'section' => 'R',
                'status' => 'active', 'has_locker' => true, 'locker_number' => "L-R{$i}"]);
            $m = $this->allocate($this->student("rem{$days}@test.in"), $seat, 'Day',
                today()->addDays($days)->subMonth()->addDay()->toDateString());
            $m->update(['end_date' => today()->addDays($days)->toDateString()]);
        }
        $this->artisan('studyflow:membership-lifecycle')->assertSuccessful();
        $this->assertSame(3, \App\Models\MembershipReminder::count());
        $this->artisan('studyflow:membership-lifecycle')->assertSuccessful();
        $this->assertSame(3, \App\Models\MembershipReminder::count()); // no duplicates
    }

    public function test_deposit_settlement_refund_damage_and_dues_adjust(): void
    {
        // Paid in full, damage 100 -> refund 400, balance 0
        $m = $this->allocate($this->student('dep@test.in'), $this->seatA1, 'Day', today()->subDays(20)->toDateString());
        $m->update(['status' => 'cancelled', 'deposit_status' => 'settlement_pending']);
        $this->actingAs($this->ownerA)->post("/panel/members/{$m->id}/settle-deposit", [
            'locker_returned' => true, 'damage_deduction' => 100,
            'condition_note' => 'Lock replaced', 'payment_mode' => 'upi',
        ])->assertRedirect();
        $m->refresh();
        $this->assertSame('refunded', $m->deposit_status);
        $this->assertSame(400, $m->deposit_refunded);
        $this->assertSame(100, $m->deposit_deduction);
        $this->assertSame(0, LedgerService::balance($m));
        $this->assertDatabaseHas('deposit_settlements', ['membership_id' => $m->id, 'refund_amount' => 400, 'dues_adjusted' => 0]);

        // Dues 700 outstanding (paid 1200 of 1900), damage 0 -> deposit 500 adjusted, payable 200
        $m2 = $this->allocate($this->student('dep2@test.in'), $this->seatA2, 'Day', today()->subDays(20)->toDateString(), 'month', 'active', 1200);
        $m2->update(['status' => 'expired', 'deposit_status' => 'settlement_pending']);
        $s = RenewalService::settleDeposit($m2->fresh(), ['damage_deduction' => 0, 'payment_mode' => 'cash']);
        $this->assertSame(0, $s->refund_amount);
        $this->assertSame(500, $s->dues_adjusted);
        $this->assertSame(200, $s->payable_amount);
        $this->assertSame(200, LedgerService::balance($m2->fresh()));
    }

    public function test_dues_late_fee_and_collections_dashboard(): void
    {
        $m = $this->allocate($this->student('due@test.in'), $this->seatA1, 'Day', today()->subDays(40)->toDateString(), 'month', 'active', 1000);
        $m->update(['end_date' => today()->subDays(10)->toDateString()]);
        // Late fee: balance 900, overdue > 3 days -> +100 once
        $this->actingAs($this->ownerA)->post('/panel/collections/apply-late-fees')->assertRedirect();
        $this->assertSame(1000, LedgerService::balance($m->fresh()));
        $this->actingAs($this->ownerA)->post('/panel/collections/apply-late-fees')->assertRedirect();
        $this->assertSame(1000, LedgerService::balance($m->fresh())); // not twice
        // Collections page: dues descending, stats reconcile
        LedgerService::recordPayment($m->fresh(), 300, 'upi', $this->ownerA->id, null, 'Part payment', today());
        $this->actingAs($this->ownerA)->get('/panel/collections')->assertOk()
            ->assertInertia(fn ($p) => $p->component('panel/collections')
                ->where('stats.today', 300)
                ->where('stats.dues_amount', 700)
                ->has('dues.data', 1)
                ->where('dues.data.0.balance', 700));
        // CSV export
        $this->actingAs($this->ownerA)->get('/panel/collections/export')->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        // Branch rules configurable by owner, not manager
        $this->actingAs($this->manager)->post("/panel/collections/branch-settings/{$this->branchA->id}",
            ['grace_days' => 5, 'late_fee_amount' => 150, 'late_fee_after_days' => 2])->assertForbidden();
        $this->actingAs($this->ownerA)->post("/panel/collections/branch-settings/{$this->branchA->id}",
            ['grace_days' => 5, 'late_fee_amount' => 150, 'late_fee_after_days' => 2])->assertRedirect();
        $this->assertSame(5, $this->branchA->fresh()->grace_days);
    }

    public function test_tenant_isolation_and_student_own_payments(): void
    {
        $m = $this->allocate($this->student('iso@test.in'), $this->seatA1, 'Day', today()->toDateString(), 'month', 'active', 1000);
        // Other owner: no collections dues, cannot renew/settle/receipt
        $this->actingAs($this->ownerB)->get('/panel/collections')->assertOk()
            ->assertInertia(fn ($p) => $p->has('dues.data', 0)->where('stats.dues_amount', 0));
        $this->actingAs($this->ownerB)->post("/panel/members/{$m->id}/renew",
            ['plan_duration' => 'month'])->assertNotFound();
        $this->actingAs($this->ownerB)->post("/panel/members/{$m->id}/settle-deposit", [])->assertNotFound();
        $entry = FeeLedgerEntry::where('membership_id', $m->id)->where('entry_type', 'payment')->first();
        $this->actingAs($this->ownerB)->get("/panel/receipts/{$entry->id}")->assertNotFound();
        // Superadmin parity
        $this->actingAs($this->super)->get('/panel/collections')->assertOk()
            ->assertInertia(fn ($p) => $p->has('dues.data', 1));
        // Student sees only own payments; other student cannot receipt/renew/pay
        $other = $this->student('other@test.in');
        $this->actingAs($other)->get("/account/payments/{$entry->id}/receipt")->assertNotFound();
        $this->actingAs($other)->get("/account/memberships/{$m->id}/renew")->assertNotFound();
        $this->actingAs($other)->post("/account/memberships/{$m->id}/pay-dues",
            ['amount' => 100, 'payment_method' => 'test'])->assertNotFound();
        $this->actingAs($m->student)->get('/account/payments')->assertOk()
            ->assertInertia(fn ($p) => $p->component('account/payments')->has('entries.data', 4));
        // Student pays dues via test gateway
        $this->actingAs($m->student)->post("/account/memberships/{$m->id}/pay-dues",
            ['amount' => 900, 'payment_method' => 'test'])->assertRedirect();
        $this->assertSame(0, LedgerService::balance($m->fresh()));
        // Razorpay honestly unavailable without keys
        $this->actingAs($m->student)->post("/account/memberships/{$m->id}/renew", [
            'plan_duration' => 'month', 'payment_method' => 'razorpay',
        ])->assertSessionHasErrors('payment_method');
    }

    public function test_seed_phase3_idempotent_and_reconciles(): void
    {
        $this->seed(DatabaseSeeder::class);
        $counts = [Membership::count(), FeeLedgerEntry::count(),
            \App\Models\MembershipRenewal::count(), \App\Models\DepositSettlement::count()];
        $this->assertSame(14, $counts[0]);
        $this->seed(DatabaseSeeder::class);
        $this->assertSame($counts, [Membership::count(), FeeLedgerEntry::count(),
            \App\Models\MembershipRenewal::count(), \App\Models\DepositSettlement::count()]);
        // Every seeded membership ledger balance matches cached balance
        foreach (Membership::all() as $m) {
            $this->assertSame($m->balance, LedgerService::balance($m), $m->code);
        }
        $grace = Membership::where('code', 'SFM900013')->first();
        $this->assertSame('grace', $grace->status);
        $settled = Membership::where('code', 'SFM900014')->first();
        $this->assertSame('refunded', $settled->deposit_status);
        $this->assertSame(400, $settled->deposit_refunded);
        $ananya = Membership::where('code', 'SFM900002')->first();
        $this->assertSame(1, $ananya->renewal_count);
        $this->assertSame(0, $ananya->balance);
    }
}
