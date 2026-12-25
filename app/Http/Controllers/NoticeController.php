<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesBranches;
use App\Models\BranchHoliday;
use App\Models\BranchNotice;
use App\Models\Membership;
use App\Notifications\MembershipNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class NoticeController extends Controller
{
    use ScopesBranches;

    public function panelIndex(Request $request)
    {
        $branches = $this->branchQuery($request)->orderBy('id')->get(['id', 'name', 'city']);
        $branchIds = $branches->pluck('id');
        $notices = BranchNotice::whereIn('branch_id', $branchIds)
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->integer('branch_id')))
            ->with(['branch:id,name,city', 'creator:id,name'])
            ->orderByDesc('is_pinned')->orderByDesc('id')
            ->paginate(15)->withQueryString();
        $holidays = BranchHoliday::whereIn('branch_id', $branchIds)
            ->with('branch:id,name,city')
            ->orderByDesc('holiday_date')->paginate(15, ['*'], 'holidays_page')->withQueryString();

        return Inertia::render('panel/notices', [
            'branches' => $branches, 'notices' => $notices, 'holidays' => $holidays,
            'filters' => (object) $request->only(['branch_id']),
        ]);
    }

    public function storeNotice(Request $request)
    {
        $data = $request->validate([
            'branch_id' => 'required|integer',
            'kind' => 'required|in:silence,holiday,timing,general',
            'title' => 'required|string|max:160',
            'body' => 'required|string|max:2000',
            'starts_on' => 'nullable|date', 'ends_on' => 'nullable|date|after_or_equal:starts_on',
            'is_pinned' => 'boolean', 'notify' => 'boolean',
        ]);
        $branch = $this->resolveBranch($request, $data['branch_id']);
        $notice = BranchNotice::create([
            'branch_id' => $branch->id, 'kind' => $data['kind'], 'title' => $data['title'],
            'body' => $data['body'], 'starts_on' => $data['starts_on'] ?? null,
            'ends_on' => $data['ends_on'] ?? null, 'is_pinned' => (bool) ($data['is_pinned'] ?? false),
            'is_active' => true, 'created_by' => $request->user()->id,
        ]);
        if ($data['notify'] ?? true) $this->notifyBranchStudents($branch->id, $notice);
        return back()->with('success', "Notice posted for {$branch->name} students.");
    }

    public function updateNotice(Request $request, int $notice)
    {
        $model = $this->resolveNotice($request, $notice);
        $data = $request->validate([
            'kind' => 'required|in:silence,holiday,timing,general',
            'title' => 'required|string|max:160', 'body' => 'required|string|max:2000',
            'starts_on' => 'nullable|date', 'ends_on' => 'nullable|date|after_or_equal:starts_on',
            'is_pinned' => 'boolean', 'is_active' => 'boolean',
        ]);
        $model->update([...$data, 'is_pinned' => (bool) ($data['is_pinned'] ?? false),
            'is_active' => (bool) ($data['is_active'] ?? true)]);
        return back()->with('success', 'Notice updated.');
    }

    public function deleteNotice(Request $request, int $notice)
    {
        $this->resolveNotice($request, $notice)->delete();
        return back()->with('success', 'Notice deleted.');
    }

    public function storeHoliday(Request $request)
    {
        $data = $request->validate([
            'branch_id' => 'required|integer', 'holiday_date' => 'required|date',
            'title' => 'required|string|max:160', 'extend_memberships' => 'boolean',
        ]);
        $branch = $this->resolveBranch($request, $data['branch_id']);
        $exists = BranchHoliday::where('branch_id', $branch->id)
            ->whereDate('holiday_date', $data['holiday_date'])->exists();
        if ($exists) return back()->with('error', 'That date is already a holiday for this branch.');

        $holiday = DB::transaction(function () use ($branch, $data, $request) {
            $holiday = BranchHoliday::create([
                'branch_id' => $branch->id, 'holiday_date' => $data['holiday_date'],
                'title' => $data['title'], 'extend_memberships' => (bool) ($data['extend_memberships'] ?? false),
                'created_by' => $request->user()->id,
            ]);
            if ($holiday->extend_memberships) {
                // Every membership covering the closed day gains one day.
                $members = Membership::where('branch_id', $branch->id)
                    ->whereIn('status', ['active', 'paused', 'grace'])
                    ->whereDate('start_date', '<=', $data['holiday_date'])
                    ->whereDate('end_date', '>=', $data['holiday_date'])->get();
                foreach ($members as $m) {
                    $m->end_date = $m->end_date->addDay();
                    if ($m->status === 'grace' && $m->grace_until) $m->grace_until = $m->grace_until->addDay();
                    $m->save();
                }
                $holiday->update(['extended_count' => $members->count(), 'extension_applied_at' => now()]);
            }
            return $holiday;
        });

        BranchNotice::create([
            'branch_id' => $branch->id, 'kind' => 'holiday',
            'title' => 'Branch closed: ' . $holiday->title,
            'body' => $branch->name . ' will remain closed on '
                . $holiday->holiday_date->format('d M Y') . ' (' . $holiday->title . ').'
                . ($holiday->extend_memberships
                    ? " Your membership is extended by 1 day ({$holiday->extended_count} members extended)."
                    : ''),
            'starts_on' => today(), 'ends_on' => $holiday->holiday_date,
            'is_pinned' => true, 'is_active' => true, 'created_by' => $request->user()->id,
        ]);
        $this->notifyBranchStudents($branch->id, null,
            'Branch closed: ' . $holiday->title,
            $branch->name . ' is closed on ' . $holiday->holiday_date->format('d M Y') . '.'
            . ($holiday->extend_memberships ? ' Your membership gains 1 extra day.' : ''));

        return back()->with('success', "Holiday added for {$branch->name}"
            . ($holiday->extend_memberships ? " — {$holiday->extended_count} membership(s) extended by 1 day." : '.'));
    }

    public function deleteHoliday(Request $request, int $holiday)
    {
        $branchIds = $this->branchQuery($request)->pluck('id');
        BranchHoliday::whereIn('branch_id', $branchIds)->findOrFail($holiday)->delete();
        return back()->with('success', 'Holiday removed. Membership extensions already applied stay applied.');
    }

    /** Student frontend: notices + holidays for my branches. */
    public function myNotices(Request $request)
    {
        $branchIds = Membership::where('student_id', $request->user()->id)
            ->whereIn('status', ['active', 'grace', 'paused', 'pending'])
            ->pluck('branch_id')->unique();
        return Inertia::render('account/notices', [
            'notices' => BranchNotice::visibleOn()->whereIn('branch_id', $branchIds)
                ->with('branch:id,name,city')->orderByDesc('is_pinned')->orderByDesc('id')
                ->paginate(15)->withQueryString(),
            'holidays' => BranchHoliday::whereIn('branch_id', $branchIds)
                ->whereDate('holiday_date', '>=', today()->subDays(7))
                ->with('branch:id,name,city')->orderByDesc('holiday_date')->limit(20)->get(),
        ]);
    }

    private function resolveNotice(Request $request, int $id): BranchNotice
    {
        $branchIds = $this->branchQuery($request)->pluck('id');
        return BranchNotice::whereIn('branch_id', $branchIds)->findOrFail($id);
    }

    private function notifyBranchStudents(int $branchId, ?BranchNotice $notice, ?string $title = null, ?string $body = null): void
    {
        $students = Membership::where('branch_id', $branchId)
            ->whereIn('status', ['active', 'grace', 'paused'])
            ->with('student')->get()->pluck('student')->filter()->unique('id');
        foreach ($students as $student) {
            $student->notify(new MembershipNotification(
                $title ?? ('Notice: ' . $notice->title),
                $body ?? $notice->body,
                '/account/notices', 'notice'));
        }
    }
}
