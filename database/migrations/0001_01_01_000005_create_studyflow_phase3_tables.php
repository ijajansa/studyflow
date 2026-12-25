<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $t) {
            $t->unsignedSmallInteger('grace_days')->default(3);
            $t->unsignedInteger('late_fee_amount')->default(100);
            $t->unsignedSmallInteger('late_fee_after_days')->default(3);
        });

        Schema::table('memberships', function (Blueprint $t) {
            $t->date('grace_until')->nullable();
            $t->unsignedSmallInteger('renewal_count')->default(0);
            $t->timestamp('last_renewed_at')->nullable();
            // none|held|settlement_pending|refunded|adjusted
            $t->string('deposit_status', 24)->default('none')->index('sf_mem_deposit_idx');
            $t->unsignedInteger('deposit_deduction')->default(0);
            $t->unsignedInteger('deposit_refunded')->default(0);
            $t->timestamp('settled_at')->nullable();
        });

        Schema::create('fee_ledger_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('membership_id')->constrained()->cascadeOnDelete();
            $t->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            // charge|payment|refund
            $t->string('entry_type', 16)->index('sf_ledger_type_idx');
            // admission|plan|locker_deposit|renewal|late_fee|damage|other|payment|refund|deposit_refund
            $t->string('category', 24)->index('sf_ledger_cat_idx');
            $t->unsignedInteger('amount');
            $t->integer('balance_after')->default(0);
            $t->date('entry_date');
            $t->date('due_date')->nullable();
            $t->string('payment_mode', 20)->nullable(); // cash|upi|card|bank|online|online_test
            $t->string('receipt_code', 24)->nullable()->unique('sf_ledger_receipt_uq');
            $t->string('reference', 120)->nullable()->unique('sf_ledger_ref_uq');
            $t->string('notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['membership_id', 'id'], 'sf_ledger_mem_idx');
            $t->index(['branch_id', 'entry_date'], 'sf_ledger_branch_date_idx');
            $t->index(['student_id', 'id'], 'sf_ledger_student_idx');
            $t->index(['entry_type', 'entry_date'], 'sf_ledger_type_date_idx');
        });

        Schema::create('membership_renewals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('membership_id')->constrained()->cascadeOnDelete();
            $t->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $t->date('previous_end_date');
            $t->date('new_start_date');
            $t->date('new_end_date');
            $t->foreignId('old_slot_id')->nullable()->constrained('timing_slots')->nullOnDelete();
            $t->foreignId('new_slot_id')->constrained('timing_slots')->restrictOnDelete();
            $t->string('old_duration', 10);
            $t->string('new_duration', 10);
            $t->unsignedInteger('plan_fee')->default(0);
            $t->unsignedInteger('late_fee')->default(0);
            $t->unsignedInteger('deposit_charged')->default(0);
            $t->unsignedInteger('amount_paid')->default(0);
            $t->string('payment_mode', 20)->nullable();
            $t->string('source', 20)->default('backend'); // online|backend
            $t->string('reference', 120)->nullable()->unique('sf_renew_ref_uq');
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['membership_id', 'id'], 'sf_renew_mem_idx');
            $t->index(['branch_id', 'created_at'], 'sf_renew_branch_idx');
        });

        Schema::create('deposit_settlements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('membership_id')->constrained()->cascadeOnDelete();
            $t->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('deposit_amount')->default(0);
            $t->boolean('locker_returned')->default(true);
            $t->string('condition_note')->nullable();
            $t->unsignedInteger('damage_deduction')->default(0);
            $t->unsignedInteger('dues_adjusted')->default(0);
            $t->unsignedInteger('refund_amount')->default(0);
            $t->unsignedInteger('payable_amount')->default(0);
            $t->string('payment_mode', 20)->nullable();
            $t->string('reference', 120)->nullable()->unique('sf_settle_ref_uq');
            $t->foreignId('settled_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['membership_id', 'id'], 'sf_settle_mem_idx');
        });

        Schema::create('payment_orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('membership_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $t->string('purpose', 20)->default('renewal'); // renewal|dues
            $t->unsignedInteger('amount');
            $t->string('provider', 20)->default('test'); // test|razorpay
            $t->string('provider_order_id', 80)->nullable()->unique('sf_payorder_prov_uq');
            $t->string('provider_payment_id', 80)->nullable();
            $t->string('status', 20)->default('created')->index('sf_payorder_status_idx');
            $t->json('meta')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
            $t->index(['membership_id', 'status'], 'sf_payorder_mem_idx');
        });

        Schema::create('membership_reminders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('membership_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 24); // renew_7|renew_3|renew_1|expired|grace_last
            $t->date('for_end_date');
            $t->timestamp('sent_at')->nullable();
            $t->timestamps();
            $t->unique(['membership_id', 'kind', 'for_end_date'], 'sf_remind_uq');
        });

        // Backfill: deposit status + initial ledger for phase-2 memberships.
        DB::table('memberships')->where('locker_deposit', '>', 0)
            ->whereIn('status', ['pending', 'active', 'paused'])
            ->update(['deposit_status' => 'held']);
        DB::table('memberships')->where('locker_deposit', '>', 0)
            ->whereIn('status', ['cancelled', 'expired'])
            ->update(['deposit_status' => 'settlement_pending']);

        foreach (DB::table('memberships')->orderBy('id')->get() as $m) {
            $balance = 0;
            $charges = [
                'admission' => $m->admission_fee, 'plan' => $m->plan_fee, 'locker_deposit' => $m->locker_deposit,
            ];
            foreach ($charges as $category => $amount) {
                if ((int) $amount <= 0) continue;
                $balance += (int) $amount;
                DB::table('fee_ledger_entries')->insert([
                    'membership_id' => $m->id, 'branch_id' => $m->branch_id, 'student_id' => $m->student_id,
                    'entry_type' => 'charge', 'category' => $category, 'amount' => (int) $amount,
                    'balance_after' => $balance, 'entry_date' => $m->start_date, 'due_date' => $m->start_date,
                    'reference' => "initial:{$m->id}:{$category}",
                    'notes' => 'Opening charge (phase 3 ledger backfill)',
                    'created_at' => $m->created_at, 'updated_at' => $m->updated_at,
                ]);
            }
            if ((int) $m->amount_paid > 0) {
                $balance -= (int) $m->amount_paid;
                DB::table('fee_ledger_entries')->insert([
                    'membership_id' => $m->id, 'branch_id' => $m->branch_id, 'student_id' => $m->student_id,
                    'entry_type' => 'payment', 'category' => 'payment', 'amount' => (int) $m->amount_paid,
                    'balance_after' => $balance, 'entry_date' => $m->start_date, 'due_date' => null,
                    'payment_mode' => $m->payment_mode,
                    'receipt_code' => 'SFR' . str_pad((string) $m->id, 6, '0', STR_PAD_LEFT),
                    'reference' => "initial:{$m->id}:payment",
                    'notes' => 'Opening payment (phase 3 ledger backfill)',
                    'created_at' => $m->created_at, 'updated_at' => $m->updated_at,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_reminders');
        Schema::dropIfExists('payment_orders');
        Schema::dropIfExists('deposit_settlements');
        Schema::dropIfExists('membership_renewals');
        Schema::dropIfExists('fee_ledger_entries');
        Schema::table('memberships', function (Blueprint $t) {
            $t->dropColumn(['grace_until', 'renewal_count', 'last_renewed_at', 'deposit_status',
                'deposit_deduction', 'deposit_refunded', 'settled_at']);
        });
        Schema::table('branches', function (Blueprint $t) {
            $t->dropColumn(['grace_days', 'late_fee_amount', 'late_fee_after_days']);
        });
    }
};
