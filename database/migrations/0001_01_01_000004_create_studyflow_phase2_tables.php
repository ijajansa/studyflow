<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('exam', 60)->nullable();              // UPSC / SSC / Banking / NEET ...
            $t->string('address')->nullable();
            $t->string('id_proof_type', 40)->nullable();     // Aadhaar / PAN / College ID ...
            $t->string('id_proof_path')->nullable();
        });

        Schema::create('memberships', function (Blueprint $t) {
            $t->id();
            $t->string('code', 24)->unique('sf_mem_code_uq');
            $t->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $t->foreignId('seat_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('timing_slot_id')->constrained()->restrictOnDelete();
            $t->string('plan_duration', 10);                 // day|week|month
            $t->date('start_date');
            $t->date('end_date');
            // pending|active|paused|cancelled|expired|rejected
            $t->string('status', 20)->default('pending')->index('sf_mem_status_idx');
            $t->string('source', 20)->default('online');     // online|walk_in
            $t->string('locker_number', 20)->nullable();
            $t->unsignedInteger('admission_fee')->default(0);
            $t->unsignedInteger('plan_fee')->default(0);
            $t->unsignedInteger('locker_deposit')->default(0);
            $t->unsignedInteger('total_amount')->default(0);
            $t->unsignedInteger('amount_paid')->default(0);
            $t->string('payment_mode', 20)->nullable();      // cash|upi|card|bank
            $t->string('payment_status', 20)->default('unpaid'); // unpaid|partial|paid
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->string('rejected_reason')->nullable();
            $t->unsignedSmallInteger('pause_days')->default(0);
            $t->timestamp('expiry_reminded_at')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->index(['branch_id', 'status'], 'sf_mem_branch_status_idx');
            $t->index(['seat_id', 'status'], 'sf_mem_seat_status_idx');
            $t->index(['student_id', 'status'], 'sf_mem_student_status_idx');
            $t->index(['end_date', 'status'], 'sf_mem_end_status_idx');
            $t->index(['timing_slot_id', 'status'], 'sf_mem_slot_status_idx');
        });

        Schema::create('membership_pauses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('membership_id')->constrained()->cascadeOnDelete();
            $t->date('from_date');
            $t->date('to_date');
            $t->unsignedSmallInteger('days');
            $t->string('reason')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index('membership_id', 'sf_pause_mem_idx');
        });

        Schema::create('waiting_list', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $t->foreignId('timing_slot_id')->constrained()->restrictOnDelete();
            $t->string('plan_duration', 10)->default('month');
            $t->date('preferred_start')->nullable();
            // waiting|notified|converted|cancelled
            $t->string('status', 20)->default('waiting')->index('sf_wait_status_idx');
            $t->timestamp('notified_at')->nullable();
            $t->foreignId('membership_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->index(['branch_id', 'timing_slot_id', 'status'], 'sf_wait_branch_slot_idx');
            $t->index(['student_id', 'status'], 'sf_wait_student_idx');
        });

        Schema::create('notifications', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('type');
            $t->morphs('notifiable', 'sf_notif_morph_idx');
            $t->text('data');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('waiting_list');
        Schema::dropIfExists('membership_pauses');
        Schema::dropIfExists('memberships');
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['exam', 'address', 'id_proof_type', 'id_proof_path']);
        });
    }
};
