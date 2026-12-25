<?php
namespace App\Http\Controllers;
use App\Http\Controllers\Concerns\ScopesBranches;
use App\Models\AuditLog;
use App\Models\AutomationRun;
use App\Services\AutomationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Inertia\Inertia;

class AutomationController extends Controller
{
    use ScopesBranches;

    public function index(Request $request)
    {
        $branches = $this->branchQuery($request)->orderBy('id')->get();
        return Inertia::render('panel/automations', [
            'branches' => $branches->map(fn ($b) => [
                'id' => $b->id, 'name' => $b->name, 'city' => $b->city,
                'auto_daily_summary' => (bool) $b->auto_daily_summary,
                'auto_dues_reminder' => (bool) $b->auto_dues_reminder,
                'auto_absent_alert' => (bool) $b->auto_absent_alert,
                'auto_vacancy_alert' => (bool) $b->auto_vacancy_alert,
                'auto_birthday_wish' => (bool) $b->auto_birthday_wish,
            ]),
            'runs' => AutomationRun::whereIn('branch_id', $branches->pluck('id'))
                ->orderByDesc('id')->limit(20)->get(),
            'jobs' => [
                ['key' => 'lifecycle', 'label' => 'Renewal reminders 7/3/1 + grace release + waiting list + late fee', 'schedule' => 'Daily 7:00 AM'],
                ['key' => 'automations', 'label' => 'Daily owner summary + dues reminders + vacancy + birthday + recurring expenses', 'schedule' => 'Daily 8:00 AM'],
                ['key' => 'attendance', 'label' => 'Absent 7+ days alert + auto-close forgotten check-ins', 'schedule' => 'Hourly'],
                ['key' => 'backup', 'label' => 'Database backup (keep 14)', 'schedule' => 'Daily 2:30 AM'],
            ],
        ]);
    }

    public function updateToggles(Request $request, int $branch)
    {
        $model = $this->resolveBranch($request, $branch);
        $data = $request->validate([
            'auto_daily_summary' => 'boolean', 'auto_dues_reminder' => 'boolean',
            'auto_absent_alert' => 'boolean', 'auto_vacancy_alert' => 'boolean',
            'auto_birthday_wish' => 'boolean',
        ]);
        foreach (['auto_daily_summary','auto_dues_reminder','auto_absent_alert','auto_vacancy_alert','auto_birthday_wish'] as $k) {
            $model->$k = (bool) ($data[$k] ?? false);
        }
        $model->save();
        AuditLog::log('automation.toggles', "Automation toggles updated for {$model->name}", $model->id, 'Branch', $model->id);
        return back()->with('success', "Automations updated for {$model->name}.");
    }

    public function runNow(Request $request)
    {
        $data = $request->validate([
            'job' => 'required|in:lifecycle,automations,attendance,backup',
            'branch_id' => 'nullable|integer',
        ]);
        $branchId = !empty($data['branch_id']) ? $this->resolveBranch($request, $data['branch_id'])->id : null;
        $message = match ($data['job']) {
            'lifecycle' => tap(Artisan::call('studyflow:membership-lifecycle'), fn () => null) ?? trim(Artisan::output()),
            'attendance' => tap(Artisan::call('studyflow:attendance-alerts'), fn () => null) ?? trim(Artisan::output()),
            'backup' => tap(Artisan::call('studyflow:backup'), fn () => null) ?? trim(Artisan::output()),
            'automations' => collect(AutomationService::runAll($branchId, force: true))
                ->map(fn ($v, $k) => str_replace('_', ' ', $k) . ": {$v}")->implode(' · '),
        };
        AuditLog::log('automation.run', "Automation run now: {$data['job']} — {$message}", $branchId);
        return back()->with('success', 'Done — ' . $message);
    }
}
