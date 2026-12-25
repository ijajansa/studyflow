<?php
namespace App\Console\Commands;
use App\Services\AutomationService;
use Illuminate\Console\Command;
class RunAutomations extends Command
{
    protected $signature = 'studyflow:automations {--branch=} {--force}';
    protected $description = 'Recurring expenses, dues reminders, daily owner summary, vacancy + birthday alerts';
    public function handle(): int
    {
        $r = AutomationService::runAll(
            $this->option('branch') ? (int) $this->option('branch') : null,
            (bool) $this->option('force'));
        foreach ($r as $k => $v) $this->info("{$k}: {$v}");
        return self::SUCCESS;
    }
}
