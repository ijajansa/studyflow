<?php
namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Seat;
use App\Models\SlotPrice;
use App\Models\TimingSlot;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudyFlowPhase1Test extends TestCase
{
    use RefreshDatabase;

    private User $super; private User $ownerA; private User $ownerB;
    private User $manager; private User $student;
    private Branch $branchA; private Branch $branchB; private TimingSlot $daySlot;

    protected function setUp(): void
    {
        parent::setUp();
        $mk = fn ($email, $role, $branchId = null) => User::create([
            'name' => ucfirst($role) . ' ' . $email, 'email' => $email, 'role' => $role,
            'branch_id' => $branchId, 'password' => 'password', 'is_active' => true,
        ]);
        $this->super = $mk('super@test.in', 'superadmin');
        $this->ownerA = $mk('ownera@test.in', 'owner');
        $this->ownerB = $mk('ownerb@test.in', 'owner');
        $this->student = $mk('student@test.in', 'student');
        $branch = fn ($owner, $name, $slug, $city) => Branch::create([
            'owner_id' => $owner->id, 'name' => $name, 'slug' => $slug, 'city' => $city,
            'area' => 'Test Area', 'is_active' => true, 'admission_fee' => 200, 'locker_deposit' => 500,
        ]);
        $this->branchA = $branch($this->ownerA, 'Branch A', 'branch-a-pune', 'Pune');
        $this->branchB = $branch($this->ownerB, 'Branch B', 'branch-b-patna', 'Patna');
        $this->manager = $mk('manager@test.in', 'manager', $this->branchA->id);
        $this->daySlot = TimingSlot::create(['name' => 'Day', 'start_time' => '09:00', 'end_time' => '21:00',
            'is_standard' => true, 'is_active' => true, 'sort_order' => 2]);
    }

    public function test_public_home_listing_and_detail_render(): void
    {
        Seat::create(['branch_id' => $this->branchA->id, 'seat_number' => 'A-01', 'section' => 'A', 'status' => 'active']);
        SlotPrice::create(['branch_id' => $this->branchA->id, 'timing_slot_id' => $this->daySlot->id, 'duration' => 'month', 'price' => 1200]);
        $this->get('/')->assertOk();
        $this->get('/branches')->assertOk();
        $this->get('/branches?city=Pune')->assertOk();
        $this->get('/branches/branch-a-pune')->assertOk()
            ->assertInertia(fn ($p) => $p->component('public/branch')
                ->where('branch.seat_count', 1)
                ->where('plans.0.month', 1200)
                ->where('plans.0.seats_available', 1));
        $this->get('/branches/branch-a-pune/book')->assertOk();
        $this->get('/login')->assertOk();
    }

    public function test_student_has_no_backend_panel(): void
    {
        $this->actingAs($this->student)->get('/panel')->assertForbidden();
        $this->actingAs($this->student)->get('/panel/branches')->assertForbidden();
        $this->actingAs($this->student)->get('/account')->assertOk();
    }

    public function test_role_redirects_on_login(): void
    {
        $this->post('/login', ['email' => 'student@test.in', 'password' => 'password'])->assertRedirect('/account');
        auth()->logout();
        $this->post('/login', ['email' => 'ownera@test.in', 'password' => 'password'])->assertRedirect('/panel');
    }

    public function test_owner_tenant_isolation_404s(): void
    {
        Seat::create(['branch_id' => $this->branchB->id, 'seat_number' => 'B-01', 'section' => 'B', 'status' => 'active']);
        $seatB = Seat::where('branch_id', $this->branchB->id)->first();
        // Other owner's branch edit / seats / pricing / seat edit => 404
        $this->actingAs($this->ownerA)->get("/panel/branches/{$this->branchB->id}/edit")->assertNotFound();
        $this->actingAs($this->ownerA)->get("/panel/seats?branch_id={$this->branchB->id}")->assertNotFound();
        $this->actingAs($this->ownerA)->get("/panel/seat-map?branch_id={$this->branchB->id}")->assertNotFound();
        $this->actingAs($this->ownerA)->get("/panel/pricing?branch_id={$this->branchB->id}")->assertNotFound();
        $this->actingAs($this->ownerA)->post("/panel/seats/{$seatB->id}", ['status' => 'disabled'])->assertNotFound();
        $this->actingAs($this->ownerA)->post('/panel/pricing', [
            'branch_id' => $this->branchB->id, 'admission_fee' => 1, 'locker_deposit' => 1, 'prices' => [],
        ])->assertNotFound();
        $this->actingAs($this->ownerA)->post('/panel/seats/bulk', [
            'branch_id' => $this->branchB->id, 'prefix' => 'X', 'start_number' => 1, 'count' => 5,
            'section' => 'X', 'seat_type' => 'standard',
        ])->assertNotFound();
        $this->assertSame(1, Seat::where('branch_id', $this->branchB->id)->count());
    }

    public function test_superadmin_parity_across_owners(): void
    {
        $this->actingAs($this->super)->get("/panel/branches/{$this->branchB->id}/edit")->assertOk();
        $this->actingAs($this->super)->get("/panel/pricing?branch_id={$this->branchB->id}")->assertOk();
        $this->actingAs($this->super)->post('/panel/seats/bulk', [
            'branch_id' => $this->branchB->id, 'prefix' => 'S', 'start_number' => 1, 'count' => 10,
            'section' => 'A', 'seat_type' => 'standard', 'has_locker' => true, 'has_charging' => true, 'has_light' => true,
        ])->assertRedirect();
        $this->assertSame(10, Seat::where('branch_id', $this->branchB->id)->count());
        // Superadmin creates owner with temp password shown once
        $this->actingAs($this->super)->post('/panel/owners', [
            'name' => 'New Owner', 'email' => 'newowner@test.in', 'phone' => '9000000000',
        ])->assertRedirect()->assertSessionHas('temp_password');
        $this->assertDatabaseHas('users', ['email' => 'newowner@test.in', 'role' => 'owner']);
        // Owner cannot reach superadmin owners page
        $this->actingAs($this->ownerA)->get('/panel/owners')->assertForbidden();
    }

    public function test_bulk_seats_unique_numbers_and_duplicate_skip(): void
    {
        $payload = ['branch_id' => $this->branchA->id, 'prefix' => 'A', 'start_number' => 1, 'count' => 60,
            'section' => 'A · Window', 'seats_per_row' => 10, 'seat_type' => 'standard',
            'has_locker' => true, 'has_charging' => true, 'has_light' => true];
        $this->actingAs($this->ownerA)->post('/panel/seats/bulk', $payload)->assertRedirect();
        $this->assertSame(60, Seat::where('branch_id', $this->branchA->id)->count());
        $this->assertSame(60, Seat::where('branch_id', $this->branchA->id)->distinct()->count('seat_number'));
        $this->assertDatabaseHas('seats', ['branch_id' => $this->branchA->id, 'seat_number' => 'A-01', 'locker_number' => 'L-01']);
        $this->assertDatabaseHas('seats', ['branch_id' => $this->branchA->id, 'seat_number' => 'A-60', 'row_label' => 'Row 6']);
        // Re-running same bulk: all skipped, no duplicates, no partial mess
        $this->actingAs($this->ownerA)->post('/panel/seats/bulk', $payload)->assertRedirect()->assertSessionHas('error');
        $this->assertSame(60, Seat::where('branch_id', $this->branchA->id)->count());
        // Overlapping range: only new numbers created
        $this->actingAs($this->ownerA)->post('/panel/seats/bulk', [...$payload, 'start_number' => 55, 'count' => 10])->assertRedirect();
        $this->assertSame(64, Seat::where('branch_id', $this->branchA->id)->count());
        // Same seat number allowed in a different branch
        $this->actingAs($this->ownerB)->post('/panel/seats', [
            'branch_id' => $this->branchB->id, 'seat_number' => 'A-01', 'section' => 'A',
            'seat_type' => 'standard', 'status' => 'active',
        ])->assertRedirect();
        $this->assertDatabaseHas('seats', ['branch_id' => $this->branchB->id, 'seat_number' => 'A-01']);
        // Duplicate single seat in same branch is rejected
        $this->actingAs($this->ownerA)->post('/panel/seats', [
            'branch_id' => $this->branchA->id, 'seat_number' => 'A-01', 'section' => 'A',
            'seat_type' => 'standard', 'status' => 'active',
        ])->assertSessionHasErrors('seat_number');
    }

    public function test_plan_pricing_save_and_read(): void
    {
        $this->actingAs($this->ownerA)->post('/panel/pricing', [
            'branch_id' => $this->branchA->id, 'admission_fee' => 250, 'locker_deposit' => 600,
            'prices' => [['slot_id' => $this->daySlot->id, 'day' => 100, 'week' => 500, 'month' => 1200]],
        ])->assertRedirect();
        $this->assertDatabaseHas('branches', ['id' => $this->branchA->id, 'admission_fee' => 250, 'locker_deposit' => 600]);
        $this->assertDatabaseHas('slot_prices', ['branch_id' => $this->branchA->id, 'duration' => 'month', 'price' => 1200]);
        // Clearing a price removes that duration
        $this->actingAs($this->ownerA)->post('/panel/pricing', [
            'branch_id' => $this->branchA->id, 'admission_fee' => 250, 'locker_deposit' => 600,
            'prices' => [['slot_id' => $this->daySlot->id, 'day' => '', 'week' => 500, 'month' => 1200]],
        ])->assertRedirect();
        $this->assertDatabaseMissing('slot_prices', ['branch_id' => $this->branchA->id, 'duration' => 'day']);
        $this->get('/branches/branch-a-pune')->assertOk()
            ->assertInertia(fn ($p) => $p->where('plans.0.month', 1200)->where('branch.admission_fee', 250));
    }

    public function test_custom_slot_creation_and_isolation(): void
    {
        $this->actingAs($this->ownerA)->post('/panel/slots', [
            'name' => 'Late Night', 'start_time' => '22:00', 'end_time' => '02:00', 'branch_id' => null,
        ])->assertRedirect();
        $slot = TimingSlot::where('name', 'Late Night')->first();
        $this->assertNotNull($slot);
        $this->assertTrue((bool) $slot->crosses_midnight);
        $this->assertSame($this->ownerA->id, $slot->owner_id);
        // Owner B cannot edit/delete owner A's custom slot, nor standard slot
        $this->actingAs($this->ownerB)->post("/panel/slots/{$slot->id}", [
            'name' => 'Hacked', 'start_time' => '01:00', 'end_time' => '02:00',
        ])->assertNotFound();
        $this->actingAs($this->ownerA)->post("/panel/slots/{$this->daySlot->id}", [
            'name' => 'Hacked', 'start_time' => '01:00', 'end_time' => '02:00',
        ])->assertNotFound();
    }

    public function test_manager_scoped_to_assigned_branch(): void
    {
        Seat::create(['branch_id' => $this->branchA->id, 'seat_number' => 'A-01', 'section' => 'A', 'status' => 'active']);
        $seat = Seat::first();
        $this->actingAs($this->manager)->get('/panel')->assertOk();
        $this->actingAs($this->manager)->get("/panel/seats?branch_id={$this->branchA->id}")->assertOk();
        $this->actingAs($this->manager)->get("/panel/seats?branch_id={$this->branchB->id}")->assertNotFound();
        $this->actingAs($this->manager)->get("/panel/branches/{$this->branchB->id}/edit")->assertNotFound();
        // Manager can change seat status, but cannot bulk-create or edit pricing
        $this->actingAs($this->manager)->post("/panel/seats/{$seat->id}", ['status' => 'maintenance'])->assertRedirect();
        $this->assertSame('maintenance', $seat->fresh()->status);
        $this->actingAs($this->manager)->post('/panel/seats/bulk', [
            'branch_id' => $this->branchA->id, 'prefix' => 'Z', 'start_number' => 1, 'count' => 5,
            'section' => 'Z', 'seat_type' => 'standard',
        ])->assertForbidden();
        $this->actingAs($this->manager)->post('/panel/pricing', [
            'branch_id' => $this->branchA->id, 'admission_fee' => 1, 'locker_deposit' => 1, 'prices' => [],
        ])->assertForbidden();
        $this->actingAs($this->manager)->get('/panel/managers')->assertForbidden();
    }

    public function test_seeder_is_idempotent_and_reconciles(): void
    {
        (new DatabaseSeeder)->run();
        $counts1 = [User::count(), Branch::count(), Seat::count(), TimingSlot::count(), SlotPrice::count()];
        (new DatabaseSeeder)->run();
        $counts2 = [User::count(), Branch::count(), Seat::count(), TimingSlot::count(), SlotPrice::count()];
        $this->assertSame($counts1, $counts2);
        // 4 seeded branches (+2 from setUp), 225 seeded seats, 5 standard slots (+Day from setUp = Day reused)
        $this->assertSame(6, Branch::count());
        $this->assertSame(225, Seat::count());
        foreach (['Pune' => 60, 'Indore' => 52, 'Patna' => 55, 'Delhi' => 58] as $city => $seats) {
            $branch = Branch::where('city', $city)->where('slug', 'like', 'studyflow-%')->first();
            $this->assertNotNull($branch, $city);
            $this->assertSame($seats, $branch->seats()->count(), $city);
            $this->assertSame(15, $branch->prices()->count(), $city); // 5 slots x 3 durations
        }
        $this->assertDatabaseHas('users', ['email' => 'superadmin@studyflow.test', 'role' => 'superadmin']);
        $this->assertDatabaseHas('users', ['email' => 'student@studyflow.test', 'role' => 'student']);
        $this->assertSame(5, User::where('role', 'manager')->count()); // 4 seeded + 1 from setUp
    }
}
