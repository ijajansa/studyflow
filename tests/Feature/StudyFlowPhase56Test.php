<?php
namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\BranchExpense;
use App\Models\Membership;
use App\Models\RecurringExpenseTemplate;
use App\Models\Seat;
use App\Models\SlotPrice;
use App\Models\TimingSlot;
use App\Models\User;
use App\Services\AutomationService;
use App\Services\LedgerService;
use App\Services\MembershipService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class StudyFlowPhase56Test extends TestCase
{
    use RefreshDatabase;

    private User $super; private User $ownerA; private User $ownerB; private User $manager;
    private Branch $branchA; private Branch $branchB; private TimingSlot $day; private Seat $seat;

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
            'monthly_rent' => 45000,
        ]);
        $this->branchA = $branch($this->ownerA, 'Branch A', 'branch-a-pune', 'Pune');
        $this->branchB = $branch($this->ownerB, 'Branch B', 'branch-b-patna', 'Patna');
        $this->manager = $mk('manager@test.in', 'manager', $this->branchA->id);
        $this->day = TimingSlot::create(['name' => 'Day', 'start_time' => '09:00', 'end_time' => '21:00',
            'is_standard' => true, 'is_active' => true, 'sort_order' => 1]);
        SlotPrice::create(['branch_id' => $this->branchA->id, 'timing_slot_id' => $this->day->id,
            'duration' => 'month', 'price' => 1200]);
        $this->seat = Seat::create(['branch_id' => $this->branchA->id, 'seat_number' => 'A-01',
            'section' => 'A', 'status' => 'active', 'has_locker' => true, 'locker_number' => 'L-A1']);
    }

    private function member(string $email, int $paid = 1900, ?string $dob = null): Membership
    {
        $student = User::create(['name' => 'Student ' . $email, 'email' => $email, 'role' => 'student',
            'password' => 'password', 'is_active' => true, 'phone' => '9876500000', 'exam' => 'UPSC',
            'date_of_birth' => $dob]);
        $m = MembershipService::allocate([
            'student_id' => $student->id, 'branch_id' => $this->branchA->id, 'seat_id' => $this->seat->id,
            'timing_slot_id' => $this->day->id, 'plan_duration' => 'month',
            'start_date' => today()->subDays(5)->toDateString(),
            'end_date' => MembershipService::endDate(today()->subDays(5), 'month')->toDateString(),
            'status' => 'active', 'source' => 'walk_in',
            'admission_fee' => 200, 'plan_fee' => 1200, 'locker_deposit' => 500,
            'total_amount' => 1900, 'amount_paid' => $paid, 'payment_mode' => 'upi',
            'payment_status' => $paid >= 1900 ? 'paid' : 'partial',
        ]);
        LedgerService::initialCharges($m, null, 'upi');
        return $m->fresh();
    }

    public function test_expenses_crud_tenant_and_recurring_auto_create(): void
    {
        $this->actingAs($this->ownerA)->post('/panel/expenses', [
            'branch_id' => $this->branchA->id, 'category' => 'electricity',
            'title' => 'Electricity bill', 'amount' => 2800,
            'expense_date' => today()->toDateString(), 'payment_mode' => 'bank',
        ])->assertSessionHas('success');
        $expense = BranchExpense::first();
        $this->assertSame(2800, $expense->amount);
        // Other owner cannot edit/delete
        $this->actingAs($this->ownerB)->post("/panel/expenses/{$expense->id}/delete")->assertNotFound();
        // Manager can record expense for own branch
        $this->actingAs($this->manager)->post('/panel/expenses', [
            'branch_id' => $this->branchA->id, 'category' => 'cleaning', 'title' => 'Cleaning',
            'amount' => 500, 'expense_date' => today()->toDateString(), 'payment_mode' => 'cash',
        ])->assertSessionHas('success');

        // Recurring template due today auto-creates once (idempotent)
        RecurringExpenseTemplate::create(['branch_id' => $this->branchA->id, 'category' => 'rent',
            'title' => 'Monthly branch rent', 'amount' => 45000, 'day_of_month' => 1,
            'payment_mode' => 'bank', 'is_active' => true]);
        $this->assertSame(1, AutomationService::recurringExpenses($this->branchA->id));
        $this->assertSame(0, AutomationService::recurringExpenses($this->branchA->id));
        $this->assertSame(1, BranchExpense::where('category', 'rent')->count());
        $this->assertTrue(AuditLog::where('action', 'expense.create')->exists());
    }

    public function test_pl_reports_math_and_csv(): void
    {
        $this->member('pl@test.in', 1900); // income 1900 this month (ledger payment)
        BranchExpense::create(['branch_id' => $this->branchA->id, 'category' => 'electricity',
            'title' => 'Electricity', 'amount' => 700, 'expense_date' => today(), 'payment_mode' => 'bank']);
        $this->actingAs($this->ownerA)->get('/panel/reports')->assertOk()
            ->assertInertia(fn ($p) => $p->component('panel/reports')
                ->where('totals.income', 1900)->where('totals.expenses', 700)
                ->where('totals.profit', 1200)
                ->where('per_branch.0.utilisation_percent', 100)
                ->has('by_slot', 1)->has('trend', 6));
        // Other owner sees only own (empty) branches
        $this->actingAs($this->ownerB)->get('/panel/reports?branch_id=' . $this->branchA->id)->assertNotFound();
        $this->actingAs($this->super)->get('/panel/reports')->assertOk()
            ->assertInertia(fn ($p) => $p->where('totals.profit', 1200));
        $this->actingAs($this->ownerA)->get('/panel/reports/export')->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    public function test_appearance_manager_can_change_theme_persisted(): void
    {
        $this->actingAs($this->manager)->get('/panel/appearance')->assertOk()
            ->assertInertia(fn ($p) => $p->component('panel/appearance')->has('themes', 7)
                ->where('current', 'deep-green'));
        $this->actingAs($this->manager)->post('/panel/appearance', ['theme' => 'indigo-amber'])
            ->assertSessionHas('success');
        $this->assertSame('indigo-amber', $this->manager->fresh()->theme);
        // Shared with every panel page via Inertia props
        $this->actingAs($this->manager)->get('/panel')->assertOk()
            ->assertInertia(fn ($p) => $p->where('auth.user.theme', 'indigo-amber'));
        // Owner theme independent
        $this->assertSame('deep-green', $this->ownerA->fresh()->theme ?? 'deep-green');
        $this->actingAs($this->manager)->post('/panel/appearance', ['theme' => 'not-a-theme'])
            ->assertSessionHasErrors('theme');
        $this->actingAs($this->manager)->post('/panel/appearance/reset')->assertSessionHas('success');
        $this->assertSame('deep-green', $this->manager->fresh()->theme);
        // Student has no panel/appearance
        $student = User::create(['name' => 'S', 'email' => 's@test.in', 'role' => 'student',
            'password' => 'password', 'is_active' => true]);
        $this->actingAs($student)->get('/panel/appearance')->assertForbidden();
    }

    public function test_automations_dues_summary_vacancy_birthday_deduped(): void
    {
        $m = $this->member('dues@test.in', 1000, today()->subYears(24)->toDateString()); // dues 900 + birthday today
        $result = AutomationService::runAll($this->branchA->id);
        $this->assertSame(1, $result['dues_reminders']);
        $this->assertSame(1, $result['daily_summaries']);
        $this->assertSame(1, $result['birthday_wishes']);
        // 1 seat allocated of 1 active = 100% -> no vacancy alert
        $this->assertSame(0, $result['vacancy_alerts']);
        Notification::assertSentTo($m->student, \App\Notifications\MembershipNotification::class);
        Notification::assertSentTo($this->ownerA, \App\Notifications\MembershipNotification::class);
        // Second run same day/week: deduped
        $again = AutomationService::runAll($this->branchA->id);
        $this->assertSame(0, $again['dues_reminders']);
        $this->assertSame(0, $again['daily_summaries']);
        $this->assertSame(0, $again['birthday_wishes']);

        // Vacancy: add 9 empty seats -> 10% allocated -> alert fires once
        for ($i = 2; $i <= 10; $i++) {
            Seat::create(['branch_id' => $this->branchA->id, 'seat_number' => 'A-' . str_pad($i, 2, '0', STR_PAD_LEFT),
                'section' => 'A', 'status' => 'active']);
        }
        $this->assertSame(1, AutomationService::vacancyAlerts($this->branchA->id));
        $this->assertSame(0, AutomationService::vacancyAlerts($this->branchA->id));

        // Toggle off stops daily summary even when forced run via page for other branch
        $this->actingAs($this->manager)->post("/panel/automations/branches/{$this->branchA->id}", [
            'auto_daily_summary' => false, 'auto_dues_reminder' => true, 'auto_absent_alert' => true,
            'auto_vacancy_alert' => true, 'auto_birthday_wish' => true,
        ])->assertSessionHas('success');
        $this->assertFalse((bool) $this->branchA->fresh()->auto_daily_summary);
        $this->actingAs($this->ownerB)->post("/panel/automations/branches/{$this->branchA->id}", [])
            ->assertNotFound();
    }

    public function test_launch_city_sitemap_security_headers_health_remove_demo(): void
    {
        $this->get('/study-library/pune')->assertOk()
            ->assertInertia(fn ($p) => $p->component('public/city')->where('city', 'Pune')->has('branches', 1));
        $this->get('/study-library/nowhere')->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()
            ->assertHeader('Content-Type', 'application/xml')
            ->assertSee('/study-library/pune', false);
        $this->get('/')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->assertSame(0, Artisan::call('studyflow:health'));
        $this->assertSame(0, Artisan::call('studyflow:backup'));
        // remove-demo dry run + refusal without real superadmin
        User::create(['name' => 'Demo', 'email' => 'demo@studyflow.test', 'role' => 'student',
            'password' => 'password', 'is_active' => true]);
        $this->assertSame(0, Artisan::call('studyflow:remove-demo'));
        $this->assertDatabaseHas('users', ['email' => 'demo@studyflow.test']);
        // super@test.in is a real (non-demo) superadmin, so force works
        $this->assertSame(0, Artisan::call('studyflow:remove-demo', ['--force' => true]));
        $this->assertDatabaseMissing('users', ['email' => 'demo@studyflow.test']);
    }

    public function test_seed_idempotent_phase56(): void
    {
        $this->seed(DatabaseSeeder::class);
        $counts = [BranchExpense::count(), RecurringExpenseTemplate::count()];
        $this->assertGreaterThanOrEqual(15, $counts[0]);
        $this->assertSame(12, $counts[1]); // rent+salary+internet x 4 branches
        $this->assertSame('indigo-amber', User::where('email', 'manager.pune@studyflow.test')->first()->theme);
        $this->seed(DatabaseSeeder::class);
        $this->assertSame($counts, [BranchExpense::count(), RecurringExpenseTemplate::count()]);
    }
}
