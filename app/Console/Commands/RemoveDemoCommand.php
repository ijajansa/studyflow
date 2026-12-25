<?php
namespace App\Console\Commands;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Console\Command;
class RemoveDemoCommand extends Command
{
    protected $signature = 'studyflow:remove-demo {--force}';
    protected $description = 'Remove seeded demo accounts/branches (dry-run unless --force; refuses without a real superadmin)';
    public function handle(): int
    {
        $demoUsers = User::where('email', 'like', '%@studyflow.test')->get();
        $realSuper = User::where('role', 'superadmin')->where('email', 'not like', '%@studyflow.test')->exists();
        $this->info('Demo users found: ' . $demoUsers->count());
        $demoUsers->each(fn ($u) => $this->line("  - {$u->email} ({$u->role})"));
        if (!$this->option('force')) {
            $this->warn('Dry run only. Re-run with --force to delete demo data.');
            return self::SUCCESS;
        }
        if (!$realSuper) {
            $this->error('Refusing: create a real superadmin (non-demo email) first, or you will lock yourself out.');
            return self::FAILURE;
        }
        $demoOwnerIds = $demoUsers->where('role', 'owner')->pluck('id');
        $branches = Branch::whereIn('owner_id', $demoOwnerIds)->get();
        foreach ($branches as $b) $b->delete(); // cascades seats/members/attendance/expenses
        foreach ($demoUsers as $u) $u->delete();
        $this->info("Removed {$branches->count()} demo branch(es) and {$demoUsers->count()} demo user(s).");
        return self::SUCCESS;
    }
}
