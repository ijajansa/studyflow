<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Appearance (per user — manager/owner/superadmin) + birthday wishes
        Schema::table('users', function (Blueprint $t) {
            $t->string('theme', 32)->default('deep-green');
            $t->date('date_of_birth')->nullable();
        });

        // Automation toggles per branch
        Schema::table('branches', function (Blueprint $t) {
            $t->boolean('auto_daily_summary')->default(true);
            $t->boolean('auto_dues_reminder')->default(true);
            $t->boolean('auto_absent_alert')->default(true);
            $t->boolean('auto_vacancy_alert')->default(true);
            $t->boolean('auto_birthday_wish')->default(true);
        });

        Schema::create('branch_expenses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained()->cascadeOnDelete();
            // rent|electricity|water|staff_salary|maintenance|cleaning|internet|other
            $t->string('category', 24)->index('sf_exp_cat_idx');
            $t->string('title', 160);
            $t->unsignedInteger('amount');
            $t->date('expense_date');
            $t->string('payment_mode', 20)->nullable();
            $t->string('notes')->nullable();
            $t->string('reference', 80)->nullable()->unique('sf_exp_ref_uq');
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('seed_ref', 60)->nullable()->unique('sf_exp_seed_uq');
            $t->timestamps();
            $t->index(['branch_id', 'expense_date'], 'sf_exp_branch_date_idx');
        });

        Schema::create('recurring_expense_templates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $t->string('category', 24);
            $t->string('title', 160);
            $t->unsignedInteger('amount');
            $t->unsignedSmallInteger('day_of_month')->default(1);
            $t->string('payment_mode', 20)->nullable();
            $t->boolean('is_active')->default(true);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('seed_ref', 60)->nullable()->unique('sf_recur_seed_uq');
            $t->timestamps();
            $t->index(['branch_id', 'is_active'], 'sf_recur_branch_idx');
        });

        Schema::create('automation_runs', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 32)->index('sf_autorun_kind_idx');
            $t->foreignId('branch_id')->nullable()->constrained()->cascadeOnDelete();
            $t->date('run_date');
            $t->string('summary')->nullable();
            $t->timestamps();
            $t->unique(['kind', 'branch_id', 'run_date'], 'sf_autorun_uq');
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 48)->index('sf_audit_action_idx');
            $t->string('subject_type', 48)->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->string('description');
            $t->json('meta')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->timestamp('created_at')->nullable();
            $t->index(['branch_id', 'id'], 'sf_audit_branch_idx');
            $t->index(['user_id', 'id'], 'sf_audit_user_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('automation_runs');
        Schema::dropIfExists('recurring_expense_templates');
        Schema::dropIfExists('branch_expenses');
        Schema::table('branches', function (Blueprint $t) {
            $t->dropColumn(['auto_daily_summary', 'auto_dues_reminder', 'auto_absent_alert',
                'auto_vacancy_alert', 'auto_birthday_wish']);
        });
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['theme', 'date_of_birth']);
        });
    }
};
