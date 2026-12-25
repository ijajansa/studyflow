<?php
namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Seat;
use App\Models\SlotPrice;
use App\Models\TimingSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudyFlowPlansPricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_plans_pricing_menu_target_page_lists_branches_slots_and_prices(): void
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@test.in', 'role' => 'owner',
            'password' => 'password', 'is_active' => true]);
        $branch = Branch::create(['owner_id' => $owner->id, 'name' => 'Branch A', 'slug' => 'branch-a-pune',
            'city' => 'Pune', 'area' => 'FC Road', 'is_active' => true,
            'admission_fee' => 200, 'locker_deposit' => 500]);
        $hidden = Branch::create(['owner_id' => $owner->id, 'name' => 'Hidden', 'slug' => 'hidden-pune',
            'city' => 'Pune', 'is_active' => false]);
        $slot = TimingSlot::create(['name' => 'Day', 'start_time' => '09:00', 'end_time' => '21:00',
            'is_standard' => true, 'is_active' => true, 'sort_order' => 2]);
        Seat::create(['branch_id' => $branch->id, 'seat_number' => 'A-01', 'section' => 'A', 'status' => 'active']);
        foreach (['day' => 100, 'week' => 500, 'month' => 1200] as $duration => $price) {
            SlotPrice::create(['branch_id' => $branch->id, 'timing_slot_id' => $slot->id,
                'duration' => $duration, 'price' => $price]);
        }

        // Header/footer "Plans & Pricing" points here (not /branches, which made
        // the menu look dead when already on the Branches page).
        $this->get('/plans-pricing')->assertOk()
            ->assertInertia(fn ($p) => $p->component('public/plans-pricing')
                ->has('branches', 1)
                ->where('branches.0.slug', 'branch-a-pune')
                ->where('branches.0.admission_fee', 200)
                ->where('branches.0.plans.0.slot.name', 'Day')
                ->where('branches.0.plans.0.day', 100)
                ->where('branches.0.plans.0.week', 500)
                ->where('branches.0.plans.0.month', 1200)
                ->where('branches.0.plans.0.seats_available', 1));

        $this->get('/plans-pricing?city=Pune')->assertOk()
            ->assertInertia(fn ($p) => $p->has('branches', 1));
        $this->get('/plans-pricing?city=Delhi')->assertOk()
            ->assertInertia(fn ($p) => $p->has('branches', 0));
        $this->get('/sitemap.xml')->assertOk()->assertSee('/plans-pricing', false);
    }
}
