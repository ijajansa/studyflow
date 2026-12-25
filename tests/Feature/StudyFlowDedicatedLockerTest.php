<?php
namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Locker;
use App\Models\Membership;
use App\Models\Seat;
use App\Models\SlotPrice;
use App\Models\TimingSlot;
use App\Models\User;
use App\Notifications\MembershipNotification;
use App\Services\LockerService;
use App\Services\MembershipService;
use App\Services\RenewalService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StudyFlowDedicatedLockerTest extends TestCase
{
    use RefreshDatabase;

    private User $owner; private Branch $branch; private array $slots = [];
    private Seat $seatA1; private Seat $seatA2;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->owner = User::create(['name' => 'Owner', 'email' => 'owner@test.in', 'role' => 'owner',
            'password' => 'password', 'is_active' => true, 'phone' => '9876543210']);
        $this->branch = Branch::create(['owner_id' => $this->owner->id, 'name' => 'Branch A',
            'slug' => 'branch-a-pune', 'city' => 'Pune', 'area' => 'Test', 'is_active' => true,
            'admission_fee' => 200, 'locker_deposit' => 500, 'grace_days' => 3]);
        $i = 0;
        foreach (['Day' => ['09:00', '21:00'], 'Night' => ['22:00', '00:00']] as $name => [$start, $end]) { $i++;
            $this->slots[$name] = TimingSlot::create(['name' => $name, 'start_time' => $start, 'end_time' => $end,
                'is_24h' => false, 'is_standard' => true, 'is_active' => true, 'sort_order' => $i]);
            SlotPrice::create(['branch_id' => $this->branch->id, 'timing_slot_id' => $this->slots[$name]->id,
                'duration' => 'month', 'price' => 1200]);
        }
        $this->seatA1 = Seat::create(['branch_id' => $this->branch->id, 'seat_number' => 'A-01', 'section' => 'A',
            'status' => 'active', 'has_locker' => true, 'locker_number' => 'L-01']);
        $this->seatA2 = Seat::create(['branch_id' => $this->branch->id, 'seat_number' => 'A-02', 'section' => 'A',
            'status' => 'active', 'has_locker' => true, 'locker_number' => 'L-02']);
        LockerService::syncBranch($this->branch);
    }

    private function student(string $email): User
    {
        return User::create(['name' => 'Student ' . $email, 'email' => $email, 'role' => 'student',
            'password' => 'password', 'is_active' => true, 'phone' => '9876500000', 'exam' => 'UPSC']);
    }

    private function locker(string $number): Locker
    {
        return Locker::where('branch_id', $this->branch->id)->where('number', $number)->firstOrFail();
    }

    public function test_same_locker_different_slot_blocked_seat_shared_with_different_or_no_locker(): void
    {
        $start = today()->toDateString();
        // Day student: seat A-01 + dedicated locker L-01.
        $this->actingAs($this->owner)->post('/panel/members/admission', [
            'name' => 'Day Student', 'email' => 'day@test.in', 'phone' => '9876511111', 'exam' => 'SSC',
            'branch_id' => $this->branch->id, 'timing_slot_id' => $this->slots['Day']->id,
            'seat_id' => $this->seatA1->id, 'plan_duration' => 'month', 'start_date' => $start,
            'locker' => true, 'locker_id' => $this->locker('L-01')->id,
            'amount_paid' => 1900, 'payment_mode' => 'upi',
        ])->assertRedirect();
        $day = Membership::whereHas('student', fn ($q) => $q->where('email', 'day@test.in'))->firstOrFail();
        $this->assertSame('L-01', $day->locker_number);
        $this->assertSame(500, $day->locker_deposit);

        // Night student on the SAME seat asking for the SAME locker: blocked.
        $this->actingAs($this->owner)->post('/panel/members/admission', [
            'name' => 'Night Student', 'email' => 'night@test.in', 'phone' => '9876522222', 'exam' => 'SSC',
            'branch_id' => $this->branch->id, 'timing_slot_id' => $this->slots['Night']->id,
            'seat_id' => $this->seatA1->id, 'plan_duration' => 'month', 'start_date' => $start,
            'locker' => true, 'locker_id' => $this->locker('L-01')->id,
            'amount_paid' => 1900, 'payment_mode' => 'upi',
        ])->assertSessionHasErrors('locker_id');

        // Same seat, different slot, different free locker: allowed.
        $this->actingAs($this->owner)->post('/panel/members/admission', [
            'name' => 'Night Student', 'email' => 'night@test.in', 'phone' => '9876522222', 'exam' => 'SSC',
            'branch_id' => $this->branch->id, 'timing_slot_id' => $this->slots['Night']->id,
            'seat_id' => $this->seatA1->id, 'plan_duration' => 'month', 'start_date' => $start,
            'locker' => true, 'locker_id' => $this->locker('L-02')->id,
            'amount_paid' => 1900, 'payment_mode' => 'upi',
        ])->assertRedirect();
        $night = Membership::whereHas('student', fn ($q) => $q->where('email', 'night@test.in'))->firstOrFail();
        $this->assertSame($this->seatA1->id, $night->seat_id);
        $this->assertSame('L-02', $night->locker_number);

        // Online admission without locker: no deposit charged.
        $online = $this->student('online@test.in');
        $this->actingAs($online)->post('/branches/branch-a-pune/book', [
            'timing_slot_id' => $this->slots['Night']->id, 'seat_id' => $this->seatA2->id,
            'plan_duration' => 'month', 'start_date' => today()->addDay()->toDateString(),
            'phone' => '9876533333', 'exam' => 'Banking', 'locker' => false, 'locker_id' => 'none',
        ])->assertRedirect('/account/memberships');
        $m = Membership::where('student_id', $online->id)->firstOrFail();
        $this->assertNull($m->locker_id);
        $this->assertSame(0, $m->locker_deposit);
        $this->assertSame(1400, $m->total_amount); // 200 + 1200, no deposit
    }

    public function test_locker_released_on_cancel_settlement_and_expire(): void
    {
        $start = today()->toDateString();
        $mk = function (string $email, Seat $seat, string $slot, string $locker) use ($start) {
            return MembershipService::allocate([
                'student_id' => $this->student($email)->id, 'branch_id' => $this->branch->id,
                'seat_id' => $seat->id, 'timing_slot_id' => $this->slots[$slot]->id,
                'plan_duration' => 'month', 'start_date' => $start,
                'end_date' => MembershipService::endDate($start, 'month')->toDateString(),
                'status' => 'active', 'source' => 'walk_in', 'admission_fee' => 200, 'plan_fee' => 1200,
                'locker_deposit' => 500, 'total_amount' => 1900, 'amount_paid' => 1900,
                'payment_status' => 'paid', 'wants_locker' => true,
                'locker_id' => $this->locker($locker)->id,
            ]);
        };
        // Cancel releases L-01 so a night student can take it.
        $a = $mk('a@test.in', $this->seatA1, 'Day', 'L-01');
        $this->actingAs($this->owner)->post("/panel/members/{$a->id}/cancel")->assertRedirect();
        $this->assertNotNull($a->fresh()->locker_released_at);
        $b = $mk('b@test.in', $this->seatA1, 'Night', 'L-01');
        $this->assertSame('L-01', $b->locker_number);

        // Settlement releases L-02.
        $c = $mk('c@test.in', $this->seatA2, 'Day', 'L-02');
        $c->update(['deposit_status' => 'held']);
        RenewalService::settleDeposit($c->fresh(), ['locker_returned' => true, 'damage_deduction' => 0,
            'payment_mode' => 'upi']);
        $this->assertNotNull($c->fresh()->locker_released_at);
        $this->assertTrue(LockerService::isAvailable($this->locker('L-02')->id, $start, $start));

        // Expire (after grace) releases the locker via lifecycle command.
        $b->update(['end_date' => today()->subDays(10)->toDateString(), 'status' => 'grace',
            'grace_until' => today()->subDay()->toDateString(), 'deposit_status' => 'held']);
        $this->artisan('studyflow:membership-lifecycle')->assertSuccessful();
        $this->assertSame('expired', $b->fresh()->status);
        $this->assertNotNull($b->fresh()->locker_released_at);
    }

    public function test_locker_management_assign_change_release_and_deposit_only_with_locker(): void
    {
        $this->actingAs($this->owner)->get('/panel/lockers')->assertOk()
            ->assertInertia(fn ($p) => $p->component('panel/lockers')->has('lockers', 2));
        // Member without locker, then assign from locker management.
        $m = MembershipService::allocate([
            'student_id' => $this->student('nolocker@test.in')->id, 'branch_id' => $this->branch->id,
            'seat_id' => $this->seatA1->id, 'timing_slot_id' => $this->slots['Day']->id,
            'plan_duration' => 'month', 'start_date' => today()->toDateString(),
            'end_date' => MembershipService::endDate(today(), 'month')->toDateString(),
            'status' => 'active', 'source' => 'walk_in', 'admission_fee' => 200, 'plan_fee' => 1200,
            'locker_deposit' => 0, 'total_amount' => 1400, 'amount_paid' => 1400, 'payment_status' => 'paid',
        ]);
        $this->assertNull($m->locker_id);
        $this->actingAs($this->owner)->post("/panel/lockers/assign/{$m->id}",
            ['locker_id' => $this->locker('L-01')->id])->assertRedirect();
        $m->refresh();
        $this->assertSame('L-01', $m->locker_number);
        $this->assertSame(500, $m->locker_deposit); // deposit charged on taking locker
        $this->assertSame('held', $m->deposit_status);
        // Change to L-02, then release.
        $this->actingAs($this->owner)->post("/panel/lockers/assign/{$m->id}",
            ['locker_id' => $this->locker('L-02')->id])->assertRedirect();
        $this->assertSame('L-02', $m->fresh()->locker_number);
        $this->actingAs($this->owner)->post("/panel/lockers/assign/{$m->id}",
            ['locker_id' => 'none'])->assertRedirect();
        $this->assertNull($m->fresh()->locker_id);
        // Maintenance locker cannot be assigned.
        $this->actingAs($this->owner)->post("/panel/lockers/{$this->locker('L-01')->id}",
            ['status' => 'maintenance'])->assertRedirect();
        try {
            LockerService::assign($m->fresh(), $this->locker('L-01')->id);
            $this->fail('Maintenance locker assignment should be blocked');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('locker_id', $e->errors());
        }
    }

    public function test_seed_lockers_are_dedicated_and_reconciled(): void
    {
        $this->seed(DatabaseSeeder::class);
        $holding = Membership::whereIn('status', Membership::HOLDING)
            ->whereNotNull('locker_id')->whereNull('locker_released_at')->get();
        $this->assertGreaterThan(5, $holding->count());
        // No locker held by two holding memberships.
        $this->assertSame($holding->count(), $holding->pluck('locker_id')->unique()->count());
        // Day + Night sharing seat A-01 Pune have different lockers.
        $day = Membership::where('code', 'SFM900001')->firstOrFail();
        $night = Membership::where('code', 'SFM900002')->firstOrFail();
        $this->assertSame($day->seat_id, $night->seat_id);
        $this->assertNotNull($day->locker_id);
        $this->assertNotNull($night->locker_id);
        $this->assertNotSame($day->locker_id, $night->locker_id);
        // Re-seed stays reconciled.
        $this->seed(DatabaseSeeder::class);
        $holding = Membership::whereIn('status', Membership::HOLDING)
            ->whereNotNull('locker_id')->whereNull('locker_released_at')->get();
        $this->assertSame($holding->count(), $holding->pluck('locker_id')->unique()->count());
    }
}
