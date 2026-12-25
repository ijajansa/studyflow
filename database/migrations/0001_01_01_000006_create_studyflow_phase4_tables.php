<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $t) {
            // QR check-in: students scan the branch QR (token URL) at entry.
            $t->string('checkin_token', 48)->nullable()->unique('sf_branch_checkin_uq');
            $t->unsignedSmallInteger('checkin_early_minutes')->default(30);
        });

        Schema::table('memberships', function (Blueprint $t) {
            // Printed on the ID card as a QR the manager scans at the desk.
            $t->string('attendance_token', 48)->nullable()->unique('sf_mem_att_token_uq');
            $t->timestamp('absent_alerted_at')->nullable();
        });

        // Backfill tokens for existing branches / memberships.
        foreach (DB::table('branches')->whereNull('checkin_token')->pluck('id') as $id) {
            DB::table('branches')->where('id', $id)->update(['checkin_token' => Str::random(40)]);
        }
        foreach (DB::table('memberships')->whereNull('attendance_token')->pluck('id') as $id) {
            DB::table('memberships')->where('id', $id)->update(['attendance_token' => Str::random(40)]);
        }

        Schema::create('attendance_sessions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('membership_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $t->foreignId('seat_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('timing_slot_id')->constrained()->restrictOnDelete();
            $t->date('attendance_date'); // slot start date (night slot = evening date)
            $t->timestamp('slot_start_at');
            $t->timestamp('slot_end_at');
            $t->timestamp('checked_in_at');
            $t->timestamp('checked_out_at')->nullable();
            $t->timestamp('break_started_at')->nullable();
            $t->unsignedInteger('break_minutes')->default(0);
            $t->unsignedSmallInteger('break_count')->default(0);
            // present|on_break|completed|auto_closed
            $t->string('status', 16)->default('present')->index('sf_att_status_idx');
            $t->string('source', 16)->default('self'); // self|qr|manager|seed
            $t->boolean('is_late')->default(false);
            $t->unsignedInteger('late_minutes')->default(0);
            $t->boolean('is_overstay')->default(false);
            $t->unsignedInteger('overstay_minutes')->default(0);
            $t->unsignedInteger('study_minutes')->nullable(); // final, net of breaks
            $t->string('notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('seed_ref', 60)->nullable()->unique('sf_att_seed_uq');
            $t->timestamps();
            $t->index(['branch_id', 'attendance_date'], 'sf_att_branch_date_idx');
            $t->index(['student_id', 'checked_in_at'], 'sf_att_student_idx');
            $t->index(['membership_id', 'checked_in_at'], 'sf_att_mem_idx');
            $t->index(['branch_id', 'status'], 'sf_att_branch_status_idx');
            $t->index(['timing_slot_id', 'attendance_date'], 'sf_att_slot_date_idx');
        });

        Schema::create('branch_notices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained()->cascadeOnDelete();
            // silence|holiday|timing|general
            $t->string('kind', 16)->default('general')->index('sf_notice_kind_idx');
            $t->string('title', 160);
            $t->text('body');
            $t->date('starts_on')->nullable();
            $t->date('ends_on')->nullable();
            $t->boolean('is_pinned')->default(false);
            $t->boolean('is_active')->default(true);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('seed_ref', 60)->nullable()->unique('sf_notice_seed_uq');
            $t->timestamps();
            $t->index(['branch_id', 'is_active'], 'sf_notice_branch_idx');
        });

        Schema::create('branch_holidays', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $t->date('holiday_date');
            $t->string('title', 160);
            $t->boolean('extend_memberships')->default(false);
            $t->unsignedInteger('extended_count')->default(0);
            $t->timestamp('extension_applied_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('seed_ref', 60)->nullable()->unique('sf_holiday_seed_uq');
            $t->timestamps();
            $t->unique(['branch_id', 'holiday_date'], 'sf_holiday_branch_date_uq');
            $t->index(['holiday_date'], 'sf_holiday_date_idx');
        });

        Schema::create('complaints', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('membership_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('branch_id')->constrained()->cascadeOnDelete();
            // ac|water|noise|charging|locker|other
            $t->string('category', 16)->index('sf_complaint_cat_idx');
            $t->string('title', 160);
            $t->text('description');
            // open|in_progress|resolved|closed
            $t->string('status', 16)->default('open')->index('sf_complaint_status_idx');
            $t->string('priority', 10)->default('normal'); // low|normal|high
            $t->text('resolution_note')->nullable();
            $t->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('resolved_at')->nullable();
            $t->string('seed_ref', 60)->nullable()->unique('sf_complaint_seed_uq');
            $t->timestamps();
            $t->index(['branch_id', 'status'], 'sf_complaint_branch_idx');
            $t->index(['student_id', 'id'], 'sf_complaint_student_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaints');
        Schema::dropIfExists('branch_holidays');
        Schema::dropIfExists('branch_notices');
        Schema::dropIfExists('attendance_sessions');
        Schema::table('memberships', function (Blueprint $t) {
            $t->dropColumn(['attendance_token', 'absent_alerted_at']);
        });
        Schema::table('branches', function (Blueprint $t) {
            $t->dropColumn(['checkin_token', 'checkin_early_minutes']);
        });
    }
};
