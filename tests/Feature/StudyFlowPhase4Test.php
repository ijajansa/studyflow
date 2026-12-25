<?php
namespace Tests\Feature;

use App\Models\AttendanceSession;
use App\Models\Branch;
use App\Models\BranchHoliday;
use App\Models\BranchNotice;
use App\Models\Complaint;
use App\Models\Membership;
use App\Models\Seat;
use App\Models\SlotPrice;
use App\Models\TimingSlot;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\MembershipService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class StudyFlowPhase4Test extends TestCase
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
            'checkin_early_minutes' => 30,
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
            SlotPrice::create(['branch_id' => $this->branchA->id, 'timing_slot_id' => $this->slots[$name]->id,
                'duration' => 'month', 'price' => 1200]);
        }
        $this->seatA1 = Seat::create(['branch_id' => $this->branchA->id, 'seat_number' => 'A-01', 'section' => 'A',
            'status' => 'active', 'has_locker' => true, 'locker_number' => 'L-A1']);
        $this->seatA2 = Seat::create(['branch_id' => $this->branchA->id, 'seat_number' => 'A-02', 'section' => 'A',
            'status' => 'active', 'has_locker' => true, 'locker_number' => 'L-A2']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function student(string $email): User
    {
        return User::create(['name' => 'Student ' . $email, 'email' => $email, 'role' => 'student',
            'password' => 'password', 'is_active' => true, 'phone' => '9876500000', 'exam' => 'UPSC']);
    }

    private function allocate(User $student, Seat $seat, string $slot, ?string $start = null): Membership
    {
        $start ??= today()->subDays(5)->toDateString();
        return MembershipService::allocate([
            'student_id' => $student->id, 'branch_id' => $seat->branch_id, 'seat_id' => $seat->id,
            'timing_slot_id' => $this->slots[$slot]->id, 'plan_duration' => 'month',
            'start_date' => $start, 'end_date' => MembershipService::endDate($start, 'month')->toDateString(),
            'status' => 'active', 'source' => 'walk_in',
            'admission_fee' => 200, 'plan_fee' => 1200, 'locker_deposit' => 0, 'wants_locker' => false,
            'total_amount' => 1400, 'amount_paid' => 1400, 'payment_mode' => 'upi', 'payment_status' => 'paid',
        ])->fresh();
    }

    public function test_slot_time_checkin_gate_incl_early_grace_and_night_and_24h(): void
    {
        $day = $this->allocate($this->student('day@test.in'), $this->seatA1, 'Day');
        // 08:45 = inside 30-min early grace before 9 AM slot
        Carbon::setTestNow(today()->setTime(8, 45));
        $this->actingAs($day->student)->post("/account/memberships/{$day->id}/check-in")
            ->assertRedirect()->assertSessionHas('success');
        $this->assertSame(1, AttendanceSession::where('membership_id', $day->id)->where('status', 'present')->count());
        // Double check-in blocked
        $this->actingAs($day->student)->post("/account/memberships/{$day->id}/check-in")
            ->assertSessionHas('error');

        // Morning member at 15:00 — slot closed
        $morning = $this->allocate($this->student('morn@test.in'), $this->seatA2, 'Morning');
        Carbon::setTestNow(today()->setTime(15, 0));
        $this->actingAs($morning->student)->post("/account/memberships/{$morning->id}/check-in")
            ->assertSessionHas('error');
        $this->assertSame(0, AttendanceSession::where('membership_id', $morning->id)->count());

        // Night member at 23:30 — open, attendance date is today (evening)
        $nightSeat = Seat::create(['branch_id' => $this->branchA->id, 'seat_number' => 'A-03', 'section' => 'A', 'status' => 'active']);
        $night = $this->allocate($this->student('night@test.in'), $nightSeat, 'Night');
        Carbon::setTestNow(today()->setTime(23, 30));
        $this->actingAs($night->student)->post("/account/memberships/{$night->id}/check-in")->assertSessionHas('success');
        $s = AttendanceSession::where('membership_id', $night->id)->first();
        $this->assertSame(today()->toDateString(), $s->attendance_date->toDateString());
        $this->assertTrue($s->is_late); // 90 min after 10 PM start

        // 24-hours member at 03:00 — open
        $allSeat = Seat::create(['branch_id' => $this->branchA->id, 'seat_number' => 'A-04', 'section' => 'A', 'status' => 'active']);
        $all = $this->allocate($this->student('all@test.in'), $allSeat, '24 Hours');
        Carbon::setTestNow(today()->setTime(3, 0));
        $this->actingAs($all->student)->post("/account/memberships/{$all->id}/check-in")->assertSessionHas('success');
    }

    public function test_break_hours_math_and_overstay_flag(): void
    {
        $m = $this->allocate($this->student('break@test.in'), $this->seatA1, 'Day');
        Carbon::setTestNow(today()->setTime(9, 42)); // late 42m
        $s = AttendanceService::checkIn($m, 'self', $m->student_id);
        $this->assertTrue($s->is_late);
        $this->assertSame(42, $s->late_minutes);

        Carbon::setTestNow(today()->setTime(13, 0));
        AttendanceService::startBreak($s);
        Carbon::setTestNow(today()->setTime(13, 45));
        $s = AttendanceService::endBreak($s->fresh());
        $this->assertSame(45, $s->break_minutes);

        Carbon::setTestNow(today()->setTime(21, 35)); // overstay 35m beyond 9 PM
        $s = AttendanceService::checkOut($s->fresh());
        $this->assertTrue($s->is_overstay);
        $this->assertSame(35, $s->overstay_minutes);
        // 9:42 -> 21:35 = 713 gross - 45 break = 668
        $this->assertSame(668, $s->study_minutes);
        $summary = AttendanceService::studentSummary($m->student_id);
        $this->assertSame(668, $summary['today_minutes']);
        $this->assertSame(1, $summary['streak_days']);
    }

    public function test_occupancy_counts_and_absent_alert_and_auto_close(): void
    {
        $a = $this->allocate($this->student('occ1@test.in'), $this->seatA1, 'Day', today()->subDays(20)->toDateString());
        $b = $this->allocate($this->student('occ2@test.in'), $this->seatA2, 'Day', today()->subDays(20)->toDateString());
        Carbon::setTestNow(today()->setTime(10, 0));
        AttendanceService::checkIn($a, 'self', $a->student_id);
        $occ = AttendanceService::occupancy($this->branchA);
        $this->assertSame(1, $occ['present_now']);
        $daySlot = collect($occ['by_slot'])->firstWhere('slot', 'Day');
        $this->assertSame(1, $daySlot['present']);
        $this->assertSame(2, $daySlot['expected']);
        $this->assertSame(50, $daySlot['occupancy_percent']);
        $this->assertCount(24, $occ['peak_hours']);

        // b never visited in 20 days -> absent list; a visited today -> not absent
        $absent = AttendanceService::absentMembers([$this->branchA->id]);
        $this->assertTrue($absent->contains('id', $b->id));
        $this->assertFalse($absent->contains('id', $a->id));

        // Forgotten checkout auto-closes capped at slot end
        Carbon::setTestNow(today()->setTime(23, 30));
        $this->assertSame(1, AttendanceService::autoCloseStale());
        $s = AttendanceSession::where('membership_id', $a->id)->first();
        $this->assertSame('auto_closed', $s->status);
        $this->assertSame('21:00', $s->checked_out_at->format('H:i'));
    }

    /** Regression: MySQL 1054 Unknown column 'last_visit' — computed
     *  last_visit/days_absent must never be persisted by the alert save. */
    public function test_absent_alert_command_runs_and_only_updates_absent_alerted_at(): void
    {
        $b = $this->allocate($this->student('absent@test.in'), $this->seatA2, 'Day',
            today()->subDays(20)->toDateString());
        Carbon::setTestNow(today()->setTime(10, 0));

        // Computed attributes are present for display but not dirty/persisted.
        $absent = AttendanceService::absentMembers([$this->branchA->id]);
        $member = $absent->firstWhere('id', $b->id);
        $this->assertNotNull($member);
        $this->assertSame(20, $member->days_absent);
        $this->assertNull($member->last_visit);
        $this->assertFalse($member->isDirty('last_visit'));
        $this->assertFalse($member->isDirty('days_absent'));

        $this->artisan('studyflow:attendance-alerts')->assertExitCode(0);
        $this->assertNotNull($b->fresh()->absent_alerted_at);
        Notification::assertSentTo($this->ownerA, \App\Notifications\MembershipNotification::class);

        // Second run within a week: deduped, still no error.
        $firstAlertedAt = $b->fresh()->absent_alerted_at;
        Carbon::setTestNow(today()->addDay()->setTime(10, 0));
        $this->artisan('studyflow:attendance-alerts')->assertExitCode(0);
        $this->assertTrue($firstAlertedAt->equalTo($b->fresh()->absent_alerted_at));
    }

    public function test_qr_branch_checkin_and_manager_manual_and_tenant_isolation(): void
    {
        $m = $this->allocate($this->student('qr@test.in'), $this->seatA1, 'Day');
        AttendanceService::ensureTokens($m->load('branch'));
        Carbon::setTestNow(today()->setTime(10, 0));
        $this->actingAs($m->student)->get('/checkin/' . $this->branchA->fresh()->checkin_token)
            ->assertRedirect('/account/attendance')->assertSessionHas('success');
        $this->assertSame('qr', AttendanceSession::where('membership_id', $m->id)->first()->source);

        // Other owner cannot see/manual-check-in this branch's member (404)
        $m2 = $this->allocate($this->student('qr2@test.in'), $this->seatA2, 'Day');
        $this->actingAs($this->ownerB)->post('/panel/attendance/check-in', ['membership_id' => $m2->id])
            ->assertNotFound();
        // Manager of branch A can, superadmin parity too
        $this->actingAs($this->manager)->post('/panel/attendance/check-in', ['membership_id' => $m2->id])
            ->assertSessionHas('success');
        $this->actingAs($this->ownerB)->get('/panel/attendance?branch_id=' . $this->branchA->id)->assertNotFound();
        $this->actingAs($this->super)->get('/panel/attendance?branch_id=' . $this->branchA->id)->assertOk()
            ->assertInertia(fn ($p) => $p->component('panel/attendance')
                ->where('occupancy.present_now', 2));
        // Student has no panel
        $this->actingAs($m->student)->get('/panel/attendance')->assertForbidden();
    }

    public function test_notice_visibility_tenant_and_holiday_extension(): void
    {
        $m = $this->allocate($this->student('notice@test.in'), $this->seatA1, 'Day');
        $oldEnd = $m->end_date->copy();
        $this->actingAs($this->ownerA)->post('/panel/notices', [
            'branch_id' => $this->branchA->id, 'kind' => 'silence', 'title' => 'Complete silence please',
            'body' => 'Phones on silent.', 'is_pinned' => true, 'notify' => true,
        ])->assertSessionHas('success');
        // Student sees it; other owner's student does not
        $this->actingAs($m->student)->get('/account/notices')->assertOk()
            ->assertInertia(fn ($p) => $p->component('account/notices')->has('notices.data', 1));
        $other = $this->student('other@test.in');
        $this->actingAs($other)->get('/account/notices')->assertOk()
            ->assertInertia(fn ($p) => $p->has('notices.data', 0));
        // Other owner cannot edit/delete the notice
        $notice = BranchNotice::first();
        $this->actingAs($this->ownerB)->post("/panel/notices/{$notice->id}/delete")->assertNotFound();

        // Holiday with extension: membership covering that day gains 1 day, check-in blocked that day
        $holidayDate = today()->addDays(3);
        $this->actingAs($this->ownerA)->post('/panel/holidays', [
            'branch_id' => $this->branchA->id, 'holiday_date' => $holidayDate->toDateString(),
            'title' => 'Deep cleaning', 'extend_memberships' => true,
        ])->assertSessionHas('success');
        $this->assertSame($oldEnd->addDay()->toDateString(), $m->fresh()->end_date->toDateString());
        $this->assertSame(1, BranchHoliday::first()->extended_count);

        Carbon::setTestNow($holidayDate->copy()->setTime(10, 0));
        $this->actingAs($m->student)->post("/account/memberships/{$m->id}/check-in")
            ->assertSessionHas('error');
    }

    public function test_complaint_flow_and_student_own_attendance(): void
    {
        $m = $this->allocate($this->student('comp@test.in'), $this->seatA1, 'Day');
        Carbon::setTestNow(today()->setTime(10, 0));
        AttendanceService::checkIn($m, 'self', $m->student_id);

        $this->actingAs($m->student)->post('/account/complaints', [
            'membership_id' => $m->id, 'category' => 'ac', 'title' => 'AC not cooling',
            'description' => 'Warm since morning.', 'priority' => 'high',
        ])->assertSessionHas('success');
        $c = Complaint::first();
        $this->assertSame('open', $c->status);
        Notification::assertSentTo($this->ownerA, \App\Notifications\MembershipNotification::class);

        // Other owner cannot resolve; manager can
        $this->actingAs($this->ownerB)->post("/panel/complaints/{$c->id}", ['status' => 'resolved'])->assertNotFound();
        $this->actingAs($this->manager)->post("/panel/complaints/{$c->id}", [
            'status' => 'resolved', 'resolution_note' => 'AC serviced.',
        ])->assertSessionHas('success');
        $this->assertSame('resolved', $c->fresh()->status);
        $this->assertNotNull($c->fresh()->resolved_at);

        // Student attendance page shows own session only
        $this->actingAs($m->student)->get('/account/attendance')->assertOk()
            ->assertInertia(fn ($p) => $p->component('account/attendance')
                ->has('history.data', 1)->where('summary.streak_days', 1));
        $stranger = $this->student('stranger@test.in');
        $this->actingAs($stranger)->get('/account/attendance')->assertOk()
            ->assertInertia(fn ($p) => $p->has('history.data', 0));
        // Register CSV export for owner
        $this->actingAs($this->ownerA)->get('/panel/attendance/export?branch_id=' . $this->branchA->id)
            ->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    public function test_seed_idempotent_phase4(): void
    {
        $this->seed(DatabaseSeeder::class);
        $counts = [AttendanceSession::count(), BranchNotice::count(), BranchHoliday::count(), Complaint::count()];
        $this->assertGreaterThan(10, $counts[0]);
        $this->assertSame(3, $counts[1]);
        $this->assertSame(1, $counts[2]);
        $this->assertSame(3, $counts[3]);
        $this->assertGreaterThanOrEqual(3, AttendanceSession::whereIn('status', ['present', 'on_break'])->count());
        $this->seed(DatabaseSeeder::class);
        $this->assertSame($counts, [AttendanceSession::count(), BranchNotice::count(), BranchHoliday::count(), Complaint::count()]);
    }
}
