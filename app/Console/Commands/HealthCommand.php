<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class HealthCommand extends Command
{
    protected $signature = 'studyflow:health';
    protected $description = 'Go-live health check: DB, tables, storage, scheduler hints, gateway config';
    public function handle(): int
    {
        $ok = true;
        $check = function (string $label, bool $pass, string $hint = '') use (&$ok) {
            $this->line(($pass ? '  [OK]  ' : '  [FAIL]') . " {$label}" . ($hint ? " — {$hint}" : ''));
            if (!$pass) $ok = false;
        };
        try { DB::connection()->getPdo(); $check('Database connection (' . DB::connection()->getDriverName() . ')', true); }
        catch (\Throwable $e) { $check('Database connection', false, $e->getMessage()); }
        foreach (['branches','seats','memberships','fee_ledger_entries','attendance_sessions',
                  'branch_expenses','audit_logs','complaints','branch_notices'] as $table) {
            $check("Table {$table}", Schema::hasTable($table), Schema::hasTable($table) ? '' : 'run php artisan migrate');
        }
        $check('Storage writable', is_writable(storage_path('app')), storage_path('app'));
        $check('Public storage link', file_exists(public_path('storage')), 'run php artisan storage:link');
        $check('App key set', !empty(config('app.key')));
        $check('Timezone Asia/Kolkata', config('app.timezone') === 'Asia/Kolkata', config('app.timezone'));
        $this->line('  [INFO] Razorpay ' . (env('RAZORPAY_KEY') ? 'configured' : 'not configured (test/pay-at-branch mode)'));
        $this->line('  [INFO] Mailer: ' . config('mail.default') . (config('mail.default') === 'log' ? ' (set SMTP for real email)' : ''));
        $this->line('  [INFO] Scheduler cron: * * * * * php artisan schedule:run (lifecycle 07:00, automations 08:00, attendance hourly, backup 02:30)');
        $this->info($ok ? 'StudyFlow is healthy.' : 'Some checks failed — fix the [FAIL] lines above.');
        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
