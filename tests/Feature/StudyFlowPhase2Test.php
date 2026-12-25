<?php
namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Membership;
use App\Models\Seat;
use App\Models\SlotPrice;
use App\Models\TimingSlot;
use App\Models\User;
use App\Models\WaitingListEntry;
use App\Notifications\MembershipNotification;
use App\Services\MembershipService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StudyFlowPhase2Test extends TestCase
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
        $this->seatA2 = Seat::create(['branch_id' => $this->branchA->id, 'seat_number' => 'A2', 'section' => 'A',
            'status' => 'active', 'has_locker' => true, 'locker_number' => 'L-A2']);
    }

    private function student(string $email): User
    {
        return User::create(['name' => 'Student ' . $email, 'email' => $email, 'role' => 'student',
            'password' => 'password', 'is_active' => true, 'phone' => '9876500000', 'exam' => 'UPSC']);
    }

    private function allocate(User $student, Seat $seat, string $slot, string $start, string $duration = 'month', string $status = 'active'): Membership
    {
        return MembershipService::allocate([
            'student_id' => $student->id, 'branch_id' => $seat->branch_id, 'seat_id' => $seat->id,
            'timing_slot_id' => $this->slots[$slot]->id, 'plan_duration' => $duration,
            'start_date' => $start, 'end_date' => MembershipService::endDate($start, $duration)->toDateString(),
            'status' => $status, 'source' => 'walk_in', 'plan_fee' => 1200, 'total_amount' => 1900, 'amount_paid' => 1900,
            'payment_status' => 'paid',
        ]);
    }

    public function test_end_date_math(): void
    {
        $this->assertSame('2026-01-10', MembershipService::endDate('2026-01-10', 'day')->toDateString());
        $this->assertSame('2026-01-16', MembershipService::endDate('2026-01-10', 'week')->toDateString());
        $this->assertSame('2026-02-09', MembershipService::endDate('2026-01-10', 'month')->toDateString());
        $this->assertSame('2026-02-27', MembershipService::endDate('2026-01-31', 'month')->toDateString());
    }

    public function test_same_seat_overlapping_slot_blocked_different_slot_allowed(): void
    {
        $start = today()->addDay()->toDateString();
        $this->allocate($this->student('s1@test.in'), $this->seatA1, 'Day', $start);
        // Morning overlaps Day (9-12) -> blocked
        try {
            $this->allocate($this->student('s2@test.in'), $this->seatA1, 'Morning', $start);
            $this->fail('Overlapping slot allocation should have been blocked');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('seat_id', $e->errors());
        }
        // Night does not overlap Day -> same seat allowed
        $night = $this->allocate($this->student('s3@test.in'), $this->seatA1, 'Night', $start);
        $this->assertSame('active', $night->status);
        // Evening touches Night at 22:00 but overlaps Day -> blocked; on A2 fine
        $this->allocate($this->student('s4@test.in'), $this->seatA2, 'Evening', $start);
        $this->assertSame(3, Membership::count());
    }

    public function test_24h_blocks_all_and_date_range_non_overlap_allowed(): void
    {
        $start = today()->addDay();
        $this->allocate($this->student('s1@test.in'), $this->seatA1, '24 Hours', $start->toDateString());
        foreach (['Morning', 'Night'] as $slot) {
            try {
                $this->allocate($this->student("x{$slot}@test.in"), $this->seatA1, $slot, $start->toDateString());
                $this->fail("24h seat should block {$slot}");
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
        // After the 24h membership ends, same seat/slot is free again.
        $after = $start->copy()->addMonth()->addDay()->toDateString();
        $m = $this->allocate($this->student('s9@test.in'), $this->seatA1, 'Day', $after);
        $this->assertSame('active', $m->status);
        // Cancelled membership frees the seat immediately.
        $m2 = $this->allocate($this->student('s10@test.in'), $this->seatA2, 'Day', $start->toDateString());
        $m2->update(['status' => 'cancelled']);
        $this->allocate($this->student('s11@test.in'), $this->seatA2, 'Day', $start->toDateString());
        $this->assertTrue(true);
    }

    public function test_walk_in_admission_creates_student_and_membership(): void
    {
        $this->actingAs($this->ownerA)->post('/panel/members/admission', [
            'name' => 'Walk In Student', 'email' => 'walkin@test.in', 'phone' => '9876511111',
            'exam' => 'SSC', 'branch_id' => $this->branchA->id,
            'timing_slot_id' => $this->slots['Day']->id, 'seat_id' => $this->seatA1->id,
            'plan_duration' => 'month', 'start_date' => today()->toDateString(),
            'locker' => true, 'amount_paid' => 1900, 'payment_mode' => 'upi',
        ])->assertRedirect();
        $m = Membership::first();
        $this->assertSame('active', $m->status);
        $this->assertSame(1900, $m->total_amount); // 200 admission + 1200 plan + 500 locker
        $this->assertSame('paid', $m->payment_status);
        $this->assertSame('L-A1', $m->locker_number);
        $this->assertSame(MembershipService::endDate(today(), 'month')->toDateString(), $m->end_date->toDateString());
        $this->assertDatabaseHas('users', ['email' => 'walkin@test.in', 'role' => 'student', 'exam' => 'SSC']);
        Notification::assertSentTo($m->student, MembershipNotification::class);
        // Second walk-in same seat/slot rejected with validation error, no duplicate
        $this->actingAs($this->ownerA)->post('/panel/members/admission', [
            'name' => 'Second', 'email' => 'second@test.in', 'phone' => '9876522222',
            'branch_id' => $this->branchA->id, 'timing_slot_id' => $this->slots['Morning']->id,
            'seat_id' => $this->seatA1->id, 'plan_duration' => 'month',
            'start_date' => today()->toDateString(), 'locker' => true,
        ])->assertSessionHasErrors('seat_id');
        $this->assertSame(1, Membership::count());
    }

    public function test_online_admission_pending_then_approve_and_reject(): void
    {
        $student = $this->student('online@test.in');
        // Guest is sent to login at checkout
        $this->post('/branches/branch-a-pune/book', [])->assertRedirect('/login?redirect=' . urlencode('/branches/branch-a-pune/book'));
        $this->actingAs($student)->get('/branches/branch-a-pune/book')->assertOk()
            ->assertInertia(fn ($p) => $p->component('public/book')->where('selection.seats_available', 2));
        $this->actingAs($student)->post('/branches/branch-a-pune/book', [
            'timing_slot_id' => $this->slots['Day']->id, 'seat_id' => $this->seatA1->id,
            'plan_duration' => 'month', 'start_date' => today()->addDay()->toDateString(),
            'phone' => '9876533333', 'exam' => 'Banking', 'locker' => true,
        ])->assertRedirect('/account/memberships')->assertSessionHas('admission_success');
        $m = Membership::first();
        $this->assertSame('pending', $m->status);
        $this->assertSame('online', $m->source);
        // Pending holds the seat against another student
        $other = $this->student('other@test.in');
        $this->actingAs($other)->post('/branches/branch-a-pune/book', [
            'timing_slot_id' => $this->slots['Day']->id, 'seat_id' => $this->seatA1->id,
            'plan_duration' => 'month', 'start_date' => today()->addDay()->toDateString(),
            'phone' => '9876544444', 'locker' => false,
        ])->assertSessionHasErrors('seat_id');
        // Owner approves
        $this->actingAs($this->ownerA)->post("/panel/members/{$m->id}/approve")->assertRedirect();
        $this->assertSame('active', $m->fresh()->status);
        $this->actingAs($student)->get('/account/memberships')->assertOk()
            ->assertInertia(fn ($p) => $p->component('account/memberships')->has('memberships', 1)
                ->where('memberships.0.status', 'active'));
        // Reject flow frees seat
        $m2 = $this->allocate($other, $this->seatA2, 'Day', today()->addDay()->toDateString(), 'month', 'pending');
        $this->actingAs($this->manager)->post("/panel/members/{$m2->id}/reject", ['reason' => 'ID proof unclear'])
            ->assertRedirect();
        $this->assertSame('rejected', $m2->fresh()->status);
        $this->assertTrue(MembershipService::isSeatAvailable($this->seatA2->id, $this->slots['Day'],
            today()->addDay(), MembershipService::endDate(today()->addDay(), 'month')));
    }

    public function test_waiting_list_join_and_notify_on_cancel(): void
    {
        $holder = $this->allocate($this->student('holder@test.in'), $this->seatA1, 'Day', today()->toDateString());
        $this->allocate($this->student('holder2@test.in'), $this->seatA2, 'Day', today()->toDateString());
        $waiter = $this->student('waiter@test.in');
        $this->actingAs($waiter)->post('/branches/branch-a-pune/waiting-list', [
            'timing_slot_id' => $this->slots['Day']->id, 'plan_duration' => 'month',
            'start_date' => today()->addDay()->toDateString(), 'phone' => '9876555555',
        ])->assertRedirect('/account/memberships');
        $entry = WaitingListEntry::first();
        $this->assertSame('waiting', $entry->status);
        // Cancelling a membership notifies the earliest waiter
        $this->actingAs($this->ownerA)->post("/panel/members/{$holder->id}/cancel")->assertRedirect();
        $this->assertSame('notified', $entry->fresh()->status);
        Notification::assertSentTo($waiter, MembershipNotification::class);
        // Backend waiting list visible + tenant scoped
        $this->actingAs($this->ownerA)->get('/panel/waiting-list')->assertOk();
        $this->actingAs($this->ownerB)->post("/panel/waiting-list/{$entry->id}", ['action' => 'notify'])->assertNotFound();
    }

    public function test_pause_extends_end_and_seat_slot_change(): void
    {
        $m = $this->allocate($this->student('pause@test.in'), $this->seatA1, 'Day', today()->toDateString());
        $oldEnd = $m->end_date->copy();
        $this->actingAs($this->ownerA)->post("/panel/members/{$m->id}/pause", [
            'from_date' => today()->toDateString(), 'days' => 5, 'reason' => 'Home visit',
        ])->assertRedirect();
        $m->refresh();
        $this->assertSame('paused', $m->status);
        $this->assertSame($oldEnd->addDays(5)->toDateString(), $m->end_date->toDateString());
        $this->assertSame(5, $m->pause_days);
        $this->actingAs($this->ownerA)->post("/panel/members/{$m->id}/resume")->assertRedirect();
        $this->assertSame('active', $m->fresh()->status);
        // Seat change to A2 + slot change to Night
        $this->actingAs($this->ownerA)->post("/panel/members/{$m->id}/reallocate", [
            'branch_id' => $this->branchA->id, 'seat_id' => $this->seatA2->id,
            'timing_slot_id' => $this->slots['Night']->id,
        ])->assertRedirect();
        $m->refresh();
        $this->assertSame($this->seatA2->id, $m->seat_id);
        $this->assertSame($this->slots['Night']->id, $m->timing_slot_id);
        // Dedicated locker is separate from the seat: seat change does not move/take a locker.
        $this->assertNull($m->locker_number);
        // Conflicting reallocate blocked
        $blocker = $this->allocate($this->student('block@test.in'), $this->seatA1, 'Day', today()->toDateString());
        $this->actingAs($this->ownerA)->post("/panel/members/{$m->id}/reallocate", [
            'branch_id' => $this->branchA->id, 'seat_id' => $this->seatA1->id,
            'timing_slot_id' => $this->slots['Morning']->id,
        ])->assertSessionHasErrors('seat_id');
    }

    public function test_tenant_isolation_and_superadmin_parity(): void
    {
        $m = $this->allocate($this->student('iso@test.in'), $this->seatA1, 'Day', today()->toDateString(), 'month', 'pending');
        // Other owner cannot view/approve/admit into branch A
        $this->actingAs($this->ownerB)->get("/panel/members/{$m->id}")->assertNotFound();
        $this->actingAs($this->ownerB)->post("/panel/members/{$m->id}/approve")->assertNotFound();
        $this->actingAs($this->ownerB)->get('/panel/members')->assertOk()
            ->assertInertia(fn ($p) => $p->has('members.data', 0));
        // Manager of branch A can, superadmin can do everything
        $this->actingAs($this->manager)->get("/panel/members/{$m->id}")->assertOk();
        $this->actingAs($this->super)->post("/panel/members/{$m->id}/approve")->assertRedirect();
        $this->assertSame('active', $m->fresh()->status);
        $this->actingAs($this->super)->get('/panel/members')->assertOk()
            ->assertInertia(fn ($p) => $p->has('members.data', 1));
        // Student has no panel, sees only own memberships
        $student = $m->student;
        $this->actingAs($student)->get('/panel/members')->assertForbidden();
        $this->actingAs($this->student('nobody@test.in'))->get('/account/memberships')->assertOk()
            ->assertInertia(fn ($p) => $p->has('memberships', 0));
    }

    public function test_members_list_descending_filters_and_seat_map_occupancy(): void
    {
        $a = $this->allocate($this->student('a@test.in'), $this->seatA1, 'Day', today()->toDateString());
        $b = $this->allocate($this->student('b@test.in'), $this->seatA1, 'Night', today()->toDateString());
        $this->actingAs($this->ownerA)->get('/panel/members')->assertOk()
            ->assertInertia(fn ($p) => $p->component('panel/members')
                ->where('members.data.0.id', $b->id)->where('members.data.1.id', $a->id)
                ->where('counts.active', 2));
        $this->actingAs($this->ownerA)->get('/panel/members?status=pending')->assertOk()
            ->assertInertia(fn ($p) => $p->has('members.data', 0));
        // Seat map: Day slot shows A1 occupied, Night slot also (different student), Morning overlaps Day
        $this->actingAs($this->ownerA)->get("/panel/seat-map?branch_id={$this->branchA->id}&slot_id={$this->slots['Day']->id}")
            ->assertOk()->assertInertia(fn ($p) => $p->component('panel/seat-map')->where('occupied', 1));
        $this->actingAs($this->ownerA)->get("/panel/seat-map?branch_id={$this->branchA->id}&slot_id={$this->slots['Evening']->id}")
            ->assertOk()->assertInertia(fn ($p) => $p->where('occupied', 1)); // Evening overlaps Day
        // ID card renders
        $this->actingAs($this->ownerA)->get("/panel/members/{$a->id}/id-card")->assertOk()
            ->assertInertia(fn ($p) => $p->component('panel/id-card'));
    }

    public function test_lifecycle_command_expires_and_reminds(): void
    {
        $old = $this->allocate($this->student('old@test.in'), $this->seatA1, 'Day',
            today()->subDays(40)->toDateString());
        $soon = $this->allocate($this->student('soon@test.in'), $this->seatA2, 'Day',
            today()->subDays(28)->toDateString());
        $this->artisan('studyflow:membership-lifecycle')->assertSuccessful();
        $this->assertSame('expired', $old->fresh()->status);
        $this->assertNotNull($soon->fresh()->expiry_reminded_at);
        Notification::assertSentTo($soon->student, MembershipNotification::class);
    }

    public function test_seed_members_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $counts = [Membership::count(), User::where('role', 'student')->count(), WaitingListEntry::count()];
        $this->assertSame(14, $counts[0]); // 12 phase-2 + grace + settled (phase 3)
        $this->seed(DatabaseSeeder::class);
        $this->assertSame($counts, [Membership::count(), User::where('role', 'student')->count(), WaitingListEntry::count()]);
        // Same seat A1 Pune: Day + Night different students (slot sharing in seed)
        $pune = Branch::where('slug', 'studyflow-kothrud-pune')->first();
        $a1 = Seat::where('branch_id', $pune->id)->where('seat_number', 'A-01')->first();
        $this->assertSame(2, Membership::where('seat_id', $a1->id)->whereIn('status', Membership::HOLDING)->count());
    }
}
