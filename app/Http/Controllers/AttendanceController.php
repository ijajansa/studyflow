<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesBranches;
use App\Models\AttendanceSession;
use App\Models\Branch;
use App\Models\BranchHoliday;
use App\Models\BranchNotice;
use App\Models\Membership;
use App\Services\AttendanceService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use RuntimeException;

class AttendanceController extends Controller
{
    use ScopesBranches;

    // ---------- Student frontend (no panel) ----------

    public function myAttendance(Request $request)
    {
        $student = $request->user();
        $memberships = Membership::where('student_id', $student->id)
            ->whereIn('status', ['active', 'grace', 'paused'])
            ->with(['branch', 'seat', 'slot'])->orderByDesc('id')->get();
        $open = AttendanceSession::where('student_id', $student->id)
            ->whereIn('status', ['present', 'on_break'])->with(['branch', 'seat', 'slot'])->latest('id')->first();

        $cards = $memberships->map(function ($m) {
            AttendanceService::ensureTokens($m);
            $window = AttendanceService::slotWindow($m->slot, now(), (int) ($m->branch->checkin_early_minutes ?? 30));
            $holiday = BranchHoliday::where('branch_id', $m->branch_id)
                ->whereDate('holiday_date', $window['date'])->first();
            return [
                'id' => $m->id, 'code' => $m->code, 'status' => $m->status,
                'branch' => $m->branch?->only(['id', 'name', 'city', 'area']),
                'seat_number' => $m->seat?->seat_number, 'locker_number' => $m->locker_number,
                'slot' => $m->slot?->only(['id', 'name', 'time_label']),
                'end_date' => $m->end_date->toDateString(),
                'slot_open' => $window['open'],
                'opens_at' => $window['start']->copy()->subMinutes((int) ($m->branch->checkin_early_minutes ?? 30))->format('d M, g:i A'),
                'slot_end' => $window['end']->format('g:i A'),
                'holiday' => $holiday?->title,
                'qr_token' => $m->attendance_token,
            ];
        });

        $branchIds = $memberships->pluck('branch_id')->unique();
        $notices = BranchNotice::visibleOn()->whereIn('branch_id', $branchIds)
            ->with('branch:id,name,city')->orderByDesc('is_pinned')->orderByDesc('id')->limit(6)->get();
        $holidays = BranchHoliday::whereIn('branch_id', $branchIds)
            ->whereDate('holiday_date', '>=', today())->orderBy('holiday_date')->limit(6)
            ->with('branch:id,name,city')->get();

        $history = AttendanceSession::where('student_id', $student->id)
            ->with(['branch:id,name,city', 'seat:id,seat_number', 'slot:id,name'])
            ->orderByDesc('checked_in_at')->paginate(15)->withQueryString()
            ->through(fn ($s) => $this->presentSession($s));

        return Inertia::render('account/attendance', [
            'memberships' => $cards,
            'open_session' => $open ? $this->presentSession($open) : null,
            'summary' => AttendanceService::studentSummary($student->id),
            'history' => $history,
            'notices' => $notices,
            'holidays' => $holidays,
            'server_now' => now()->format('d M Y, g:i A'),
        ]);
    }

    public function checkInMine(Request $request, int $member)
    {
        $m = Membership::where('student_id', $request->user()->id)->findOrFail($member);
        try {
            $s = AttendanceService::checkIn($m, 'self', $request->user()->id);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', "Checked in at {$s->branch->name}, seat {$s->seat?->seat_number}. Happy studying — complete silence!");
    }

    /** Branch QR scanned at the door: /checkin/{branch token} */
    public function qrCheckIn(Request $request, string $token)
    {
        $branch = Branch::where('checkin_token', $token)->where('is_active', true)->firstOrFail();
        $student = $request->user();
        if (!$student) {
            $request->session()->put('url.intended', "/checkin/{$token}");
            return redirect('/login')->with('error', "Login to check in at {$branch->name}.");
        }
        abort_unless($student->isStudent(), 403);
        $m = Membership::where('student_id', $student->id)->where('branch_id', $branch->id)
            ->whereIn('status', ['active', 'grace'])->orderByDesc('id')->first();
        if (!$m) {
            return redirect('/account/attendance')
                ->with('error', "No active membership at {$branch->name} for your account.");
        }
        try {
            AttendanceService::checkIn($m, 'qr', $student->id);
        } catch (RuntimeException $e) {
            return redirect('/account/attendance')->with('error', $e->getMessage());
        }
        return redirect('/account/attendance')
            ->with('success', "QR check-in done at {$branch->name}. Seat {$m->seat?->seat_number} is yours — complete silence!");
    }

    public function sessionActionMine(Request $request, int $session, string $action)
    {
        $s = AttendanceSession::where('student_id', $request->user()->id)->findOrFail($session);
        return $this->runAction($s, $action);
    }

    private function runAction(AttendanceSession $s, string $action)
    {
        try {
            $msg = match ($action) {
                'break-start' => tap(AttendanceService::startBreak($s), fn () => null) ? 'Break started. Seat stays yours.' : '',
                'break-end' => tap(AttendanceService::endBreak($s), fn () => null) ? 'Welcome back — break time excluded from study hours.' : '',
                'check-out' => $this->checkoutMessage(AttendanceService::checkOut($s)),
                default => abort(404),
            };
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', $msg);
    }

    private function checkoutMessage(AttendanceSession $s): string
    {
        $msg = 'Checked out. Studied ' . AttendanceService::fmtMinutes($s->live_study_minutes) . ' today'
            . ($s->break_minutes ? ' (break ' . AttendanceService::fmtMinutes($s->break_minutes) . ' excluded)' : '') . '.';
        if ($s->is_overstay) $msg .= " Overstay {$s->overstay_minutes} min beyond slot — flagged for the branch.";
        return $msg;
    }

    // ---------- Backend panel ----------

    public function panelIndex(Request $request)
    {
        $branches = $this->branchQuery($request)->orderBy('id')->get(['id', 'name', 'city', 'checkin_token', 'checkin_early_minutes']);
        $branchId = $request->integer('branch_id') ?: $branches->first()?->id;
        $branch = $branchId ? $this->resolveBranch($request, $branchId) : null;
        if ($branch && !$branch->checkin_token) {
            $branch->forceFill(['checkin_token' => \Illuminate\Support\Str::random(40)])->save();
        }

        $occupancy = $branch ? AttendanceService::occupancy($branch) : null;
        $presentSeats = [];
        if ($occupancy) {
            foreach ($occupancy['present'] as $s) $presentSeats[$s->seat_id] = $this->presentSession($s);
            $occupancy['present'] = $occupancy['present']->map(fn ($s) => $this->presentSession($s))->values();
        }
        $seats = $branch ? $branch->seats()->orderBy('section')->orderBy('seat_number')->get()
            ->map(fn ($seat) => [...$seat->only(['id', 'seat_number', 'section', 'seat_type', 'status']),
                'present' => $presentSeats[$seat->id] ?? null]) : collect();

        // Register (descending) with branch/slot/date/status filters
        $branchIds = $this->branchQuery($request)->pluck('id');
        $q = AttendanceSession::whereIn('branch_id', $branchIds)
            ->with(['student:id,name,phone,exam', 'branch:id,name,city', 'seat:id,seat_number', 'slot:id,name', 'membership:id,code']);
        if ($request->filled('branch_id')) $q->where('branch_id', $request->integer('branch_id'));
        if ($request->filled('slot_id')) $q->where('timing_slot_id', $request->integer('slot_id'));
        if ($request->filled('date')) $q->whereDate('attendance_date', $request->date);
        if ($request->filled('status')) $q->where('status', $request->status);
        if ($request->boolean('flagged')) $q->where(fn ($w) => $w->where('is_late', true)->orWhere('is_overstay', true));
        if ($request->filled('search')) {
            $term = '%' . $request->search . '%';
            $q->whereHas('student', fn ($w) => $w->where('name', 'like', $term)->orWhere('phone', 'like', $term));
        }
        $register = $q->orderByDesc('checked_in_at')->paginate(20)->withQueryString()
            ->through(fn ($s) => $this->presentSession($s));

        // Monthly summary for the selected branch (or all in scope)
        $monthQ = AttendanceSession::whereIn('branch_id', $branchIds)
            ->whereDate('attendance_date', '>=', today()->startOfMonth());
        if ($branch) $monthQ->where('branch_id', $branch->id);
        $monthSessions = (clone $monthQ)->get();
        $monthly = [
            'visits' => $monthSessions->count(),
            'study_minutes' => (int) $monthSessions->sum(fn ($s) => $s->live_study_minutes),
            'unique_students' => $monthSessions->pluck('student_id')->unique()->count(),
            'late' => $monthSessions->where('is_late', true)->count(),
            'overstay' => $monthSessions->where('is_overstay', true)->count(),
        ];

        $absent = AttendanceService::absentMembers($branchIds->all())
            ->when($branch, fn ($c) => $c->where('branch_id', $branch->id))
            ->map(fn ($m) => [
                'id' => $m->id, 'code' => $m->code, 'student' => $m->student?->name,
                'phone' => $m->student?->phone, 'branch' => $m->branch?->name,
                'seat' => $m->seat?->seat_number, 'slot' => $m->slot?->name,
                'last_visit' => $m->last_visit, 'days_absent' => $m->days_absent,
            ])->values();

        // Members available for manual check-in at selected branch
        $members = $branch ? Membership::where('branch_id', $branch->id)
            ->whereIn('status', ['active', 'grace'])->with(['student:id,name,phone', 'seat:id,seat_number', 'slot:id,name'])
            ->orderByDesc('id')->limit(200)->get()
            ->map(fn ($m) => ['id' => $m->id, 'code' => $m->code, 'student' => $m->student?->name,
                'seat' => $m->seat?->seat_number, 'slot' => $m->slot?->name]) : collect();

        return Inertia::render('panel/attendance', [
            'branches' => $branches, 'branch' => $branch, 'seats' => $seats,
            'occupancy' => $occupancy, 'register' => $register, 'monthly' => $monthly,
            'absent' => $absent, 'members' => $members,
            'slots' => \App\Models\TimingSlot::where('is_standard', true)->where('is_active', true)
                ->orderBy('sort_order')->get(['id', 'name']),
            'filters' => (object) $request->only(['branch_id', 'slot_id', 'date', 'status', 'search', 'flagged']),
            'server_now' => now()->format('d M Y, g:i A'),
        ]);
    }

    public function manualCheckIn(Request $request)
    {
        $data = $request->validate([
            'membership_id' => 'nullable|integer',
            'attendance_token' => 'nullable|string|max:80',
            'force' => 'boolean',
        ]);
        $branchIds = $this->branchQuery($request)->pluck('id');
        $m = Membership::whereIn('branch_id', $branchIds)
            ->when($data['membership_id'] ?? null, fn ($q, $id) => $q->where('id', $id))
            ->when($data['attendance_token'] ?? null, fn ($q, $t) => $q->where('attendance_token', trim($t)))
            ->firstOrFail();
        try {
            $s = AttendanceService::checkIn($m, 'manager', $request->user()->id, (bool) ($data['force'] ?? false));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage() . ' Tick override to force check-in.');
        }
        return back()->with('success', "{$m->student?->name} checked in — seat {$s->seat?->seat_number}, {$m->slot?->name} slot.");
    }

    public function sessionActionPanel(Request $request, int $session, string $action)
    {
        $branchIds = $this->branchQuery($request)->pluck('id');
        $s = AttendanceSession::whereIn('branch_id', $branchIds)->findOrFail($session);
        return $this->runAction($s, $action);
    }

    public function exportRegister(Request $request)
    {
        $branchIds = $this->branchQuery($request)->pluck('id');
        $q = AttendanceSession::whereIn('branch_id', $branchIds)
            ->with(['student', 'branch', 'seat', 'slot', 'membership']);
        if ($request->filled('branch_id')) $q->where('branch_id', $request->integer('branch_id'));
        if ($request->filled('slot_id')) $q->where('timing_slot_id', $request->integer('slot_id'));
        if ($request->filled('date')) $q->whereDate('attendance_date', $request->date);
        if ($request->filled('from')) $q->whereDate('attendance_date', '>=', $request->from);
        if ($request->filled('to')) $q->whereDate('attendance_date', '<=', $request->to);
        $rows = $q->orderByDesc('checked_in_at')->limit(5000)->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Student', 'Phone', 'Membership', 'Branch', 'Seat', 'Slot',
                'Check-in', 'Check-out', 'Break (min)', 'Study (min)', 'Status', 'Source', 'Late (min)', 'Overstay (min)']);
            foreach ($rows as $s) {
                fputcsv($out, [
                    $s->attendance_date->toDateString(), $s->student?->name, $s->student?->phone,
                    $s->membership?->code, $s->branch?->name, $s->seat?->seat_number, $s->slot?->name,
                    $s->checked_in_at->format('d M Y g:i A'), $s->checked_out_at?->format('d M Y g:i A'),
                    $s->break_minutes, $s->live_study_minutes, $s->status, $s->source,
                    $s->late_minutes, $s->overstay_minutes,
                ]);
            }
            fclose($out);
        }, 'studyflow-attendance-' . today()->toDateString() . '.csv', ['Content-Type' => 'text/csv']);
    }

    public function presentSession(AttendanceSession $s): array
    {
        $s->loadMissing(['student', 'branch', 'seat', 'slot', 'membership']);
        return [
            'id' => $s->id, 'membership_id' => $s->membership_id, 'code' => $s->membership?->code,
            'student' => $s->student?->name, 'phone' => $s->student?->phone, 'exam' => $s->student?->exam,
            'branch' => $s->branch?->name, 'city' => $s->branch?->city,
            'seat_number' => $s->seat?->seat_number, 'slot' => $s->slot?->name,
            'attendance_date' => $s->attendance_date->toDateString(),
            'checked_in_at' => $s->checked_in_at->format('d M, g:i A'),
            'checked_out_at' => $s->checked_out_at?->format('d M, g:i A'),
            'slot_end' => $s->slot_end_at->format('g:i A'),
            'status' => $s->status, 'source' => $s->source,
            'break_minutes' => $s->break_minutes, 'break_count' => $s->break_count,
            'study_minutes' => $s->live_study_minutes,
            'study_label' => AttendanceService::fmtMinutes($s->live_study_minutes),
            'is_late' => $s->is_late, 'late_minutes' => $s->late_minutes,
            'is_overstay' => $s->is_overstay, 'overstay_minutes' => $s->overstay_minutes,
        ];
    }
}
