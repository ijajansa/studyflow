<?php
namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Membership;
use App\Models\Seat;
use App\Models\WaitingListEntry;
use App\Services\MembershipService;
use App\Models\SlotPrice;
use App\Models\TimingSlot;
use App\Models\User;
use App\Models\DepositSettlement;
use App\Models\FeeLedgerEntry;
use App\Models\MembershipRenewal;
use App\Services\LedgerService;
use App\Services\LockerService;
use App\Models\Locker;
use App\Services\SeatBulkService;
use App\Models\AttendanceSession;
use App\Models\BranchHoliday;
use App\Models\BranchNotice;
use App\Models\Complaint;
use App\Services\AttendanceService;
use App\Models\AuditLog;
use App\Models\BranchExpense;
use App\Models\RecurringExpenseTemplate;
use Illuminate\Database\Seeder;

/**
 * StudyFlow phase 1 demo seed — fictional data, idempotent (safe to re-run).
 * Every record is keyed by a natural key: user email, branch slug,
 * slot name (standard), seat number per branch, price branch+slot+duration.
 * Demo password for every account: `password`.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = fn (string $name, string $email, string $role, ?string $phone = null, ?int $branchId = null) =>
            User::updateOrCreate(['email' => $email], [
                'name' => $name, 'role' => $role, 'phone' => $phone,
                'branch_id' => $branchId, 'password' => 'password', 'is_active' => true,
            ]);

        $user('StudyFlow Superadmin', 'superadmin@studyflow.test', 'superadmin', '9000000001');
        $ownerA = $user('Aarav Mehta', 'owner.pune@studyflow.test', 'owner', '9822000001');
        $ownerB = $user('Priya Singh', 'owner.patna@studyflow.test', 'owner', '9431000002');
        $user('Demo Student', 'student@studyflow.test', 'student', '9876500003');

        // Standard timing slots
        $slotDefs = [
            ['Morning', '06:00', '12:00', false, false, 1],
            ['Day', '09:00', '21:00', false, false, 2],
            ['Evening', '16:00', '22:00', false, false, 3],
            ['Night', '22:00', '00:00', false, false, 4],
            ['24 Hours', '00:00', '00:00', false, true, 5],
        ];
        $slots = [];
        foreach ($slotDefs as [$name, $start, $end, $cross, $is24, $order]) {
            $slots[$name] = TimingSlot::updateOrCreate(
                ['name' => $name, 'is_standard' => true],
                ['owner_id' => null, 'branch_id' => null, 'start_time' => $start, 'end_time' => $end,
                 'crosses_midnight' => $cross, 'is_24h' => $is24, 'is_active' => true, 'sort_order' => $order]
            );
        }

        // Branches: name, slug, owner, city, area, seats, price factor, rent, image
        $branchDefs = [
            ['StudyFlow Kothrud', 'studyflow-kothrud-pune', $ownerA, 'Pune', 'Kothrud, near MIT College', 60, 1.00, 45000, '/images/branch-pune.svg'],
            ['StudyFlow Vijay Nagar', 'studyflow-vijay-nagar-indore', $ownerA, 'Indore', 'Vijay Nagar, near C21 Mall', 52, 0.90, 35000, '/images/branch-indore.svg'],
            ['StudyFlow Boring Road', 'studyflow-boring-road-patna', $ownerB, 'Patna', 'Boring Road, near AN College', 55, 0.85, 30000, '/images/branch-patna.svg'],
            ['StudyFlow Laxmi Nagar', 'studyflow-laxmi-nagar-delhi', $ownerB, 'Delhi', 'Laxmi Nagar, near metro station', 58, 1.15, 55000, '/images/branch-delhi.svg'],
        ];

        // Base pricing (INR): slot => [day, week, month]
        $basePrices = [
            'Morning' => [60, 300, 800],
            'Day' => [100, 500, 1200],
            'Evening' => [60, 300, 800],
            'Night' => [50, 250, 800],
            '24 Hours' => [150, 800, 2000],
        ];

        $seedBranches = [];
        foreach ($branchDefs as [$name, $slug, $owner, $city, $area, $seatCount, $factor, $rent, $image]) {
            $branch = Branch::updateOrCreate(['slug' => $slug], [
                'owner_id' => $owner->id, 'name' => $name, 'city' => $city, 'area' => $area,
                'address' => $area . ', ' . $city, 'phone' => '98' . str_pad((string) crc32($slug) % 100000000, 8, '0', STR_PAD_LEFT),
                'monthly_rent' => $rent, 'admission_fee' => 200, 'locker_deposit' => 500,
                'has_ac' => true, 'has_water' => true, 'has_locker' => true, 'has_charging' => true,
                'has_silence' => true, 'has_wifi' => true, 'has_cctv' => true,
                'opening_note' => 'Open every day · Morning 6 AM to 24-hours seats',
                'description' => 'A calm 1 BHK reading room converted into ' . $seatCount . ' personal study seats. '
                    . 'Every seat has a desk, stool, locker, desk light and charging port. Complete silence, '
                    . 'air conditioning and drinking water — just bring your books and focus.',
                'photo_path' => $image, 'is_active' => true,
            ]);

            // Seats via the same bulk logic owners use: A/B standard, C premium.
            $premium = 12;
            $standard = $seatCount - $premium;
            $a = intdiv($standard, 2);
            SeatBulkService::generate($branch, ['prefix' => 'A', 'start_number' => 1, 'count' => $a,
                'section' => 'A · Window side', 'seats_per_row' => 8, 'seat_type' => 'standard',
                'has_locker' => true, 'has_charging' => true, 'has_light' => true]);
            SeatBulkService::generate($branch, ['prefix' => 'B', 'start_number' => 1, 'count' => $standard - $a,
                'section' => 'B · Middle hall', 'seats_per_row' => 8, 'seat_type' => 'standard',
                'has_locker' => true, 'has_charging' => true, 'has_light' => true]);
            SeatBulkService::generate($branch, ['prefix' => 'C', 'start_number' => 1, 'count' => $premium,
                'section' => 'C · Premium cabin side', 'seats_per_row' => 6, 'seat_type' => 'premium',
                'has_locker' => true, 'has_charging' => true, 'has_light' => true]);

            foreach ($basePrices as $slotName => [$day, $week, $month]) {
                foreach (['day' => $day, 'week' => $week, 'month' => $month] as $duration => $price) {
                    SlotPrice::updateOrCreate(
                        ['branch_id' => $branch->id, 'timing_slot_id' => $slots[$slotName]->id, 'duration' => $duration],
                        ['price' => (int) (round($price * $factor / 10) * 10)]
                    );
                }
            }

            $seedBranches[$city] = $branch;
            $managerEmail = 'manager.' . strtolower($city) . '@studyflow.test';
            $user('Branch Manager ' . $city, $managerEmail, 'manager', '9000000010', $branch->id);
        }

        // ---- Phase 2 demo members (idempotent by membership code) ----
        $studentDefs = [
            ['Ananya Sharma', 'ananya@studyflow.test', 'UPSC'], ['Rohan Verma', 'rohan@studyflow.test', 'SSC'],
            ['Sneha Patil', 'sneha@studyflow.test', 'Banking'], ['Arjun Yadav', 'arjun@studyflow.test', 'NEET'],
            ['Kavita Singh', 'kavita@studyflow.test', 'UPSC'], ['Vikram Kumar', 'vikram@studyflow.test', 'Railway'],
            ['Pooja Gupta', 'pooja@studyflow.test', 'SSC'], ['Nikhil Rao', 'nikhil@studyflow.test', 'JEE'],
            ['Meera Joshi', 'meera@studyflow.test', 'Banking'], ['Aditya Mishra', 'aditya@studyflow.test', 'State PSC'],
            ['Ritu Kumari', 'ritu@studyflow.test', 'NEET'], ['Sahil Khan', 'sahil@studyflow.test', 'UPSC'],
        ];
        $students = [];
        foreach ($studentDefs as $i => [$name, $email, $exam]) {
            $students[$email] = User::updateOrCreate(['email' => $email], [
                'name' => $name, 'role' => 'student', 'exam' => $exam,
                'phone' => '98765' . str_pad((string) (10000 + $i), 5, '0', STR_PAD_LEFT),
                'password' => 'password', 'is_active' => true,
            ]);
        }
        // code, student, city, seat, slot, duration, start offset days, status, source, paid fraction
        $memberDefs = [
            ['SFM900001', 'student@studyflow.test', 'Pune', 'A-01', 'Day', 'month', -10, 'active', 'walk_in', 1],
            ['SFM900002', 'ananya@studyflow.test', 'Pune', 'A-01', 'Night', 'month', -5, 'active', 'online', 1],
            ['SFM900003', 'rohan@studyflow.test', 'Pune', 'A-02', 'Morning', 'month', -2, 'active', 'walk_in', 0.5],
            ['SFM900004', 'sneha@studyflow.test', 'Pune', 'C-01', '24 Hours', 'month', -15, 'active', 'walk_in', 1],
            ['SFM900005', 'arjun@studyflow.test', 'Pune', 'B-03', 'Evening', 'week', -1, 'active', 'online', 1],
            ['SFM900006', 'kavita@studyflow.test', 'Patna', 'A-05', 'Day', 'month', -27, 'active', 'walk_in', 1],
            ['SFM900007', 'vikram@studyflow.test', 'Patna', 'A-05', 'Night', 'month', -3, 'active', 'walk_in', 1],
            ['SFM900008', 'pooja@studyflow.test', 'Delhi', 'C-02', 'Day', 'month', -8, 'active', 'online', 1],
            ['SFM900009', 'nikhil@studyflow.test', 'Indore', 'B-01', 'Morning', 'month', 1, 'pending', 'online', 0],
            ['SFM900010', 'meera@studyflow.test', 'Pune', 'B-07', 'Day', 'month', 2, 'pending', 'online', 0],
            ['SFM900011', 'aditya@studyflow.test', 'Delhi', 'A-09', 'Evening', 'month', -20, 'paused', 'walk_in', 1],
            ['SFM900012', 'ritu@studyflow.test', 'Patna', 'B-02', 'Day', 'day', 0, 'active', 'walk_in', 1],
        ];
        foreach ($memberDefs as [$code, $email, $city, $seatNo, $slotName, $duration, $offset, $status, $source, $paidFrac]) {
            $branch = $seedBranches[$city];
            $seat = Seat::where('branch_id', $branch->id)->where('seat_number', $seatNo)->first();
            $slot = $slots[$slotName];
            $student = $email === 'student@studyflow.test'
                ? User::where('email', $email)->first() : $students[$email];
            if ($email === 'student@studyflow.test') $student->update(['exam' => 'UPSC']);
            $start = today()->addDays($offset);
            $end = MembershipService::endDate($start, $duration);
            if ($status === 'paused') $end = $end->addDays(5);
            $planFee = MembershipService::planFee($branch, $slot, $duration) ?? 0;
            $total = $branch->admission_fee + $planFee + $branch->locker_deposit;
            $paid = (int) round($total * $paidFrac);
            Membership::updateOrCreate(['code' => $code], [
                'student_id' => $student->id, 'branch_id' => $branch->id, 'seat_id' => $seat?->id,
                'timing_slot_id' => $slot->id, 'plan_duration' => $duration,
                'start_date' => $start->toDateString(), 'end_date' => $end->toDateString(),
                'status' => $status, 'source' => $source,
                'locker_number' => $seat?->locker_number,
                'admission_fee' => $branch->admission_fee, 'plan_fee' => $planFee,
                'locker_deposit' => $branch->locker_deposit, 'total_amount' => $total,
                'amount_paid' => $paid, 'payment_mode' => $paid > 0 ? 'upi' : null,
                'payment_status' => $paid >= $total ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid'),
                'approved_at' => $status === 'pending' ? null : now(),
                'pause_days' => $status === 'paused' ? 5 : 0,
            ]);
        }

        // ---- Phase 3 demo: ledger, renewal, grace, dues, deposit settlement ----
        // Branch payment rules (grace days / late fee) — varied per city.
        foreach (['Pune' => [3, 100, 3], 'Indore' => [2, 50, 5], 'Patna' => [3, 50, 3], 'Delhi' => [5, 200, 2]] as $city => [$grace, $late, $after]) {
            $seedBranches[$city]->update(['grace_days' => $grace, 'late_fee_amount' => $late, 'late_fee_after_days' => $after]);
        }
        // Opening ledger for every seeded membership (idempotent references).
        Membership::whereIn('code', array_column($memberDefs, 0))->get()
            ->each(fn ($m) => LedgerService::initialCharges($m, null, 'upi'));

        // Extra demo students for grace / settled examples.
        $extraStudents = [];
        foreach ([['Gaurav Tiwari', 'gaurav@studyflow.test', 'SSC'], ['Ishita Bose', 'ishita@studyflow.test', 'Banking']] as [$n, $e, $exam]) {
            $extraStudents[$e] = User::updateOrCreate(['email' => $e], [
                'name' => $n, 'role' => 'student', 'exam' => $exam, 'phone' => '9876500099',
                'password' => 'password', 'is_active' => true,
            ]);
        }
        // Grace member: Day membership ended 2 days ago, seat held 1 more day (Pune grace=3).
        $pune = $seedBranches['Pune'];
        $graceSeat = Seat::where('branch_id', $pune->id)->where('seat_number', 'B-10')->first();
        $graceStart = today()->subDays(32);
        $graceEnd = MembershipService::endDate($graceStart, 'month');
        $graceFee = MembershipService::planFee($pune, $slots['Day'], 'month') ?? 1200;
        $graceTotal = $pune->admission_fee + $graceFee + $pune->locker_deposit;
        $graceMember = Membership::updateOrCreate(['code' => 'SFM900013'], [
            'student_id' => $extraStudents['gaurav@studyflow.test']->id, 'branch_id' => $pune->id,
            'seat_id' => $graceSeat?->id, 'timing_slot_id' => $slots['Day']->id, 'plan_duration' => 'month',
            'start_date' => $graceStart->toDateString(), 'end_date' => $graceEnd->toDateString(),
            'status' => 'grace', 'source' => 'walk_in', 'grace_until' => $graceEnd->copy()->addDays(3)->toDateString(),
            'locker_number' => $graceSeat?->locker_number,
            'admission_fee' => $pune->admission_fee, 'plan_fee' => $graceFee, 'locker_deposit' => $pune->locker_deposit,
            'total_amount' => $graceTotal, 'amount_paid' => $graceTotal,
            'payment_mode' => 'cash', 'payment_status' => 'paid', 'deposit_status' => 'held',
            'approved_at' => now(),
        ]);
        LedgerService::initialCharges($graceMember, null, 'cash');

        // Settled member: cancelled, locker damage ₹100, deposit refund ₹400.
        $settledSeat = Seat::where('branch_id', $pune->id)->where('seat_number', 'B-12')->first();
        $settledStart = today()->subDays(20);
        $settledMember = Membership::updateOrCreate(['code' => 'SFM900014'], [
            'student_id' => $extraStudents['ishita@studyflow.test']->id, 'branch_id' => $pune->id,
            'seat_id' => $settledSeat?->id, 'timing_slot_id' => $slots['Evening']->id, 'plan_duration' => 'month',
            'start_date' => $settledStart->toDateString(),
            'end_date' => MembershipService::endDate($settledStart, 'month')->toDateString(),
            'status' => 'cancelled', 'source' => 'walk_in',
            'locker_number' => $settledSeat?->locker_number,
            'admission_fee' => $pune->admission_fee,
            'plan_fee' => MembershipService::planFee($pune, $slots['Evening'], 'month') ?? 800,
            'locker_deposit' => $pune->locker_deposit,
            'total_amount' => $pune->admission_fee + (MembershipService::planFee($pune, $slots['Evening'], 'month') ?? 800) + $pune->locker_deposit,
            'amount_paid' => $pune->admission_fee + (MembershipService::planFee($pune, $slots['Evening'], 'month') ?? 800) + $pune->locker_deposit,
            'payment_mode' => 'upi', 'payment_status' => 'paid', 'deposit_status' => 'held',
            'approved_at' => now(),
        ]);
        LedgerService::initialCharges($settledMember, null, 'upi');
        if (!DepositSettlement::where('reference', 'seed3:settlement:ishita')->exists()) {
            \App\Services\RenewalService::settleDeposit($settledMember->fresh(), [
                'locker_returned' => true, 'damage_deduction' => 100,
                'condition_note' => 'Locker lock replaced', 'payment_mode' => 'upi',
                'reference' => 'seed3:settlement:ishita',
            ]);
        } else {
            $settledMember->update(['deposit_status' => 'refunded', 'deposit_deduction' => 100,
                'deposit_refunded' => 400, 'settled_at' => now()]);
            LedgerService::sync($settledMember->fresh());
        }

        // Renewal today: Ananya (Night, Pune) pre-renews for another month, paid online test.
        $ananya = Membership::where('code', 'SFM900002')->first();
        if ($ananya && !MembershipRenewal::where('reference', 'seed3:renewal:ananya')->exists()) {
            \App\Services\RenewalService::renew($ananya, [
                'duration' => 'month', 'slot' => $slots['Night'],
                'amount_paid' => MembershipService::planFee($pune, $slots['Night'], 'month') ?? 800,
                'payment_mode' => 'online_test', 'source' => 'online',
                'reference' => 'seed3:renewal:ananya',
            ]);
        } elseif ($ananya) {
            // Re-seed resets end_date; re-apply the recorded renewal end.
            $r = MembershipRenewal::where('reference', 'seed3:renewal:ananya')->first();
            $ananya->update(['end_date' => $r->new_end_date->toDateString(), 'status' => 'active',
                'renewal_count' => 1, 'last_renewed_at' => $r->created_at]);
            LedgerService::sync($ananya->fresh());
        }

        // Dues top-up today: Rohan (partial) pays ₹200 more, balance remains.
        $rohan = Membership::where('code', 'SFM900003')->first();
        if ($rohan && !FeeLedgerEntry::where('reference', 'seed3:rohan-topup')->exists()) {
            LedgerService::recordPayment($rohan, 200, 'upi', null, 'seed3:rohan-topup', 'Part payment at branch', today());
        }


        // ---- Phase 4 demo: attendance today/history, notices, holiday, complaints ----
        foreach ($seedBranches as $b) {
            if (!$b->checkin_token) $b->forceFill(['checkin_token' => \Illuminate\Support\Str::random(40)])->save();
        }
        Membership::whereNull('attendance_token')->each(fn ($m) =>
            $m->forceFill(['attendance_token' => \Illuminate\Support\Str::random(40)])->save());

        $seedSession = function (string $code, $in, $out, string $status, int $breakMins, string $ref, bool $late = false, bool $overstay = false) {
            $m = Membership::where('code', $code)->with(['branch', 'seat', 'slot'])->first();
            if (!$m) return;
            $windowDate = $in->copy()->startOfDay();
            // Night slot sessions belong to the evening date.
            if ($m->slot && $m->slot->name === 'Night' && (int) $in->format('G') < 12) $windowDate->subDay();
            [$slotStart, $slotEnd] = AttendanceService::occurrence($m->slot, $windowDate);
            AttendanceSession::updateOrCreate(['seed_ref' => $ref], [
                'membership_id' => $m->id, 'student_id' => $m->student_id, 'branch_id' => $m->branch_id,
                'seat_id' => $m->seat_id, 'timing_slot_id' => $m->timing_slot_id,
                'attendance_date' => $windowDate->toDateString(),
                'slot_start_at' => $slotStart, 'slot_end_at' => $slotEnd,
                'checked_in_at' => $in, 'checked_out_at' => $out,
                'break_started_at' => $status === 'on_break' ? now()->subMinutes(12) : null,
                'break_minutes' => $breakMins, 'break_count' => $breakMins > 0 || $status === 'on_break' ? 1 : 0,
                'status' => $status, 'source' => 'seed',
                'is_late' => $late, 'late_minutes' => $late ? 42 : 0,
                'is_overstay' => $overstay, 'overstay_minutes' => $overstay ? 35 : 0,
                'study_minutes' => $out ? max(0, (int) $in->diffInMinutes($out) - $breakMins) : null,
            ]);
        };
        // Present now (demo occupancy at any hour) + on break
        $seedSession('SFM900001', now()->subHours(3)->subMinutes(20), null, 'present', 15, 'seed4:today:student');
        $seedSession('SFM900004', now()->subHours(5), null, 'present', 30, 'seed4:today:sneha');
        $seedSession('SFM900003', now()->subHours(2), null, 'on_break', 0, 'seed4:today:rohan');
        $seedSession('SFM900008', now()->subHours(4), null, 'present', 20, 'seed4:today:pooja');
        // Completed earlier today with late + overstay examples
        $seedSession('SFM900005', today()->setTime(16, 42), today()->setTime(22, 35), 'completed', 20, 'seed4:today:arjun', true, true);
        // History: streaks + peak-hour data (Kavita deliberately absent 7+ days)
        foreach (range(1, 13) as $d) {
            $day = today()->subDays($d);
            $seedSession('SFM900001', $day->copy()->setTime(9, 10), $day->copy()->setTime(17, 30), 'completed', 45, "seed4:hist:student:{$d}");
            if ($d % 2 === 0) $seedSession('SFM900004', $day->copy()->setTime(8, 0), $day->copy()->setTime(20, 0), 'completed', 60, "seed4:hist:sneha:{$d}");
            if ($d % 3 !== 0) $seedSession('SFM900002', $day->copy()->setTime(22, 5), $day->copy()->addDay()->setTime(0, 0), 'completed', 0, "seed4:hist:ananya:{$d}");
            if ($d % 2 === 1) $seedSession('SFM900003', $day->copy()->setTime(6, 20), $day->copy()->setTime(11, 40), 'completed', 15, "seed4:hist:rohan:{$d}");
        }

        BranchNotice::updateOrCreate(['seed_ref' => 'seed4:notice:silence-pune'], [
            'branch_id' => $pune->id, 'kind' => 'silence', 'is_pinned' => true, 'is_active' => true,
            'title' => 'Complete silence — phones on silent, calls outside',
            'body' => "Dear students, this is a complete silence zone. Please keep phones on silent, take calls outside the hall, and avoid group discussion inside. Your focus is everyone's focus.",
            'starts_on' => today()->subDays(2)->toDateString(), 'ends_on' => today()->addDays(30)->toDateString(),
        ]);
        BranchNotice::updateOrCreate(['seed_ref' => 'seed4:notice:timing-pune'], [
            'branch_id' => $pune->id, 'kind' => 'timing', 'is_pinned' => false, 'is_active' => true,
            'title' => 'Night slot entry from 9:45 PM',
            'body' => 'Night slot students may enter from 9:45 PM so the Day slot can leave calmly. Check-in opens 30 minutes before every slot.',
            'starts_on' => today()->toDateString(), 'ends_on' => today()->addDays(14)->toDateString(),
        ]);
        BranchNotice::updateOrCreate(['seed_ref' => 'seed4:notice:water-patna'], [
            'branch_id' => $seedBranches['Patna']->id, 'kind' => 'general', 'is_pinned' => true, 'is_active' => true,
            'title' => 'RO drinking water refilled twice daily',
            'body' => 'Drinking water is refilled at 8 AM and 4 PM. Please carry your own bottle and keep the area dry.',
            'starts_on' => today()->subDay()->toDateString(), 'ends_on' => null,
        ]);
        if (!BranchHoliday::where('seed_ref', 'seed4:holiday:pune')->exists()) {
            BranchHoliday::create([
                'branch_id' => $pune->id, 'holiday_date' => today()->addDays(10)->toDateString(),
                'title' => 'Branch deep cleaning & AC service', 'extend_memberships' => true,
                'extended_count' => 0, 'seed_ref' => 'seed4:holiday:pune',
            ]);
        }

        $complaintDefs = [
            ['seed4:complaint:ac', 'SFM900001', 'ac', 'AC cooling low in A section', 'Since yesterday afternoon the A-section AC is blowing normal air. Seat A-01 gets warm by 2 PM.', 'open', 'high', null],
            ['seed4:complaint:noise', 'SFM900004', 'noise', 'Group discussion near premium seats', 'Two students discuss loudly near C section in the evening. Please remind everyone about silence.', 'in_progress', 'normal', 'Manager spoke to the students; monitoring this week.'],
            ['seed4:complaint:charging', 'SFM900003', 'charging', 'Charging port loose at A-02', 'The charging socket is loose and phone disconnects again and again.', 'resolved', 'normal', 'Electrician replaced the socket today. Please test and confirm.'],
        ];
        foreach ($complaintDefs as [$ref, $code, $cat, $title, $desc, $status, $priority, $note]) {
            $m = Membership::where('code', $code)->first();
            if (!$m) continue;
            Complaint::updateOrCreate(['seed_ref' => $ref], [
                'student_id' => $m->student_id, 'membership_id' => $m->id, 'branch_id' => $m->branch_id,
                'category' => $cat, 'title' => $title, 'description' => $desc,
                'status' => $status, 'priority' => $priority, 'resolution_note' => $note,
                'resolved_at' => $status === 'resolved' ? now()->subHours(3) : null,
            ]);
        }


        // ---- Phase 5/6 demo: expenses, recurring templates, appearance, birthday, audit ----
        $expenseDefs = [
            // ref, city, category, title, amount, date, mode
            ['seed5:exp:pune-elec', 'Pune', 'electricity', 'Electricity bill (AC + lights)', 2800, today()->subDays(4), 'bank'],
            ['seed5:exp:pune-water', 'Pune', 'water', 'RO water + drinking water', 600, today()->subDays(6), 'upi'],
            ['seed5:exp:pune-clean', 'Pune', 'cleaning', 'Cleaning staff (part month)', 1200, today()->subDays(2), 'cash'],
            ['seed5:exp:pune-net', 'Pune', 'internet', 'WiFi broadband', 600, today()->subDays(9), 'upi'],
            ['seed5:exp:indore-elec', 'Indore', 'electricity', 'Electricity bill', 1900, today()->subDays(5), 'bank'],
            ['seed5:exp:indore-clean', 'Indore', 'cleaning', 'Cleaning', 700, today()->subDays(3), 'cash'],
            ['seed5:exp:indore-water', 'Indore', 'water', 'Drinking water', 500, today()->subDays(7), 'upi'],
            ['seed5:exp:patna-elec', 'Patna', 'electricity', 'Electricity bill', 2100, today()->subDays(4), 'bank'],
            ['seed5:exp:patna-maint', 'Patna', 'maintenance', 'Chair repair x6', 900, today()->subDays(8), 'cash'],
            ['seed5:exp:delhi-elec', 'Delhi', 'electricity', 'Electricity bill', 3400, today()->subDays(4), 'bank'],
            ['seed5:exp:delhi-net', 'Delhi', 'internet', 'WiFi broadband', 999, today()->subDays(10), 'upi'],
            // Last month running costs (trend chart; rent/salary live in recurring templates)
            ['seed5:exp:pune-elec-lm', 'Pune', 'electricity', 'Electricity bill', 3200, today()->subMonth()->setDay(12), 'bank'],
            ['seed5:exp:pune-clean-lm', 'Pune', 'cleaning', 'Cleaning', 1500, today()->subMonth()->setDay(15), 'cash'],
            ['seed5:exp:indore-elec-lm', 'Indore', 'electricity', 'Electricity bill', 2400, today()->subMonth()->setDay(12), 'bank'],
            ['seed5:exp:patna-elec-lm', 'Patna', 'electricity', 'Electricity bill', 2600, today()->subMonth()->setDay(12), 'bank'],
            ['seed5:exp:delhi-elec-lm', 'Delhi', 'electricity', 'Electricity bill', 3600, today()->subMonth()->setDay(12), 'bank'],
        ];
        foreach ($expenseDefs as [$ref, $city, $cat, $title, $amount, $date, $mode]) {
            BranchExpense::updateOrCreate(['seed_ref' => $ref], [
                'branch_id' => $seedBranches[$city]->id, 'category' => $cat, 'title' => $title,
                'amount' => $amount, 'expense_date' => $date->toDateString(), 'payment_mode' => $mode,
            ]);
        }
        foreach ($seedBranches as $city => $branch) {
            RecurringExpenseTemplate::updateOrCreate(['seed_ref' => 'seed5:tpl:rent:' . strtolower($city)], [
                'branch_id' => $branch->id, 'category' => 'rent', 'title' => 'Monthly branch rent',
                'amount' => $branch->monthly_rent, 'day_of_month' => 28, 'payment_mode' => 'bank', 'is_active' => true,
            ]);
            RecurringExpenseTemplate::updateOrCreate(['seed_ref' => 'seed5:tpl:salary:' . strtolower($city)], [
                'branch_id' => $branch->id, 'category' => 'staff_salary', 'title' => 'Branch manager salary',
                'amount' => $city === 'Delhi' ? 22000 : ($city === 'Pune' ? 18000 : 15000),
                'day_of_month' => 28, 'payment_mode' => 'bank', 'is_active' => true,
            ]);
            RecurringExpenseTemplate::updateOrCreate(['seed_ref' => 'seed5:tpl:net:' . strtolower($city)], [
                'branch_id' => $branch->id, 'category' => 'internet', 'title' => 'WiFi broadband',
                'amount' => 999, 'day_of_month' => 28, 'payment_mode' => 'upi', 'is_active' => true,
            ]);
        }
        // Manager appearance demo + birthday demo (today, so the wish automation fires)
        User::where('email', 'manager.pune@studyflow.test')->update(['theme' => 'indigo-amber']);
        User::where('email', 'student@studyflow.test')
            ->update(['date_of_birth' => today()->subYears(24)->toDateString()]);
        User::where('email', 'ananya@studyflow.test')
            ->update(['date_of_birth' => today()->addDays(5)->subYears(23)->toDateString()]);
        if (!AuditLog::where('action', 'seed.demo')->exists()) {
            AuditLog::create(['action' => 'seed.demo', 'branch_id' => $pune->id,
                'description' => 'Demo data seeded (phases 1-6)', 'created_at' => now()]);
        }

        // Dedicated lockers: sync locker rows and reconcile demo members so
        // no locker is shared across slots (Day + Night on seat A-01 get
        // different lockers; the seat is shared, the locker is not).
        foreach ($seedBranches as $branch) LockerService::syncBranch($branch);
        $takenLockers = [];
        Membership::whereIn('code', [...array_column($memberDefs, 0), 'SFM900013', 'SFM900014'])
            ->orderBy('id')->with(['branch', 'seat'])->get()
            ->each(function ($m) use (&$takenLockers) {
                if ((int) $m->locker_deposit <= 0) {
                    $m->update(['locker_id' => null, 'locker_number' => null]);
                    return;
                }
                $preferred = $m->seat?->locker_number;
                $lockers = Locker::where('branch_id', $m->branch_id)->where('status', 'active')
                    ->orderByRaw('CASE WHEN number = ? THEN 0 ELSE 1 END', [$preferred])
                    ->orderBy('number')->get();
                $holding = in_array($m->status, Membership::HOLDING, true);
                $chosen = $holding
                    ? $lockers->first(fn ($l) => !in_array($l->id, $takenLockers, true))
                    : $lockers->firstWhere('number', $preferred);
                if ($holding && $chosen) $takenLockers[] = $chosen->id;
                $m->update([
                    'locker_id' => $chosen?->id,
                    'locker_number' => $chosen?->number,
                    'locker_released_at' => $holding ? null : ($m->settled_at ?? now()),
                ]);
            });

        WaitingListEntry::updateOrCreate(
            ['student_id' => $students['sahil@studyflow.test']->id,
             'branch_id' => $seedBranches['Pune']->id, 'timing_slot_id' => $slots['Day']->id],
            ['plan_duration' => 'month', 'preferred_start' => today()->addDays(3)->toDateString(), 'status' => 'waiting']
        );
    }
}
