<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 20)->default('student')->index('sf_users_role_idx');
            $t->string('phone', 20)->nullable();
            $t->unsignedBigInteger('branch_id')->nullable()->index('sf_users_branch_idx');
            $t->boolean('is_active')->default(true);
        });

        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $t->string('name');
            $t->string('slug')->unique('sf_branch_slug_uq');
            $t->string('city', 80)->index('sf_branch_city_idx');
            $t->string('area', 120)->nullable();
            $t->string('address')->nullable();
            $t->string('phone', 20)->nullable();
            $t->unsignedInteger('monthly_rent')->default(0); // note for phase 5 expenses
            $t->unsignedInteger('admission_fee')->default(200);
            $t->unsignedInteger('locker_deposit')->default(500);
            $t->boolean('has_ac')->default(true);
            $t->boolean('has_water')->default(true);
            $t->boolean('has_locker')->default(true);
            $t->boolean('has_charging')->default(true);
            $t->boolean('has_silence')->default(true);
            $t->boolean('has_wifi')->default(false);
            $t->boolean('has_cctv')->default(false);
            $t->string('opening_note')->nullable();
            $t->text('description')->nullable();
            $t->string('photo_path')->nullable();
            $t->boolean('is_active')->default(true)->index('sf_branch_active_idx');
            $t->timestamps();
            $t->index(['owner_id', 'is_active'], 'sf_branch_owner_idx');
        });

        Schema::table('users', function (Blueprint $t) {
            $t->foreign('branch_id', 'sf_users_branch_fk')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::create('seats', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $t->string('seat_number', 20);
            $t->string('section', 40)->default('A');
            $t->string('row_label', 20)->nullable();
            $t->string('seat_type', 20)->default('standard'); // standard|premium
            $t->string('status', 20)->default('active'); // active|disabled|maintenance
            $t->boolean('has_locker')->default(true);
            $t->string('locker_number', 20)->nullable();
            $t->boolean('has_charging')->default(true);
            $t->boolean('has_light')->default(true);
            $t->timestamps();
            $t->unique(['branch_id', 'seat_number'], 'sf_seat_branch_num_uq');
            $t->index(['branch_id', 'status'], 'sf_seat_branch_status_idx');
            $t->index(['branch_id', 'section'], 'sf_seat_branch_section_idx');
        });

        Schema::create('timing_slots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('owner_id')->nullable()->constrained('users')->cascadeOnDelete();
            $t->foreignId('branch_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('name', 80);
            $t->time('start_time');
            $t->time('end_time');
            $t->boolean('crosses_midnight')->default(false);
            $t->boolean('is_24h')->default(false);
            $t->boolean('is_standard')->default(false);
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
            $t->index(['owner_id', 'is_active'], 'sf_slot_owner_idx');
            $t->index(['branch_id', 'is_active'], 'sf_slot_branch_idx');
            $t->index('is_standard', 'sf_slot_standard_idx');
        });

        Schema::create('slot_prices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $t->foreignId('timing_slot_id')->constrained()->cascadeOnDelete();
            $t->string('duration', 10); // day|week|month
            $t->unsignedInteger('price'); // INR
            $t->timestamps();
            $t->unique(['branch_id', 'timing_slot_id', 'duration'], 'sf_price_branch_slot_dur_uq');
            $t->index(['branch_id', 'duration'], 'sf_price_branch_dur_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slot_prices');
        Schema::dropIfExists('timing_slots');
        Schema::dropIfExists('seats');
        Schema::table('users', function (Blueprint $t) { $t->dropForeign('sf_users_branch_fk'); });
        Schema::dropIfExists('branches');
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['role', 'phone', 'branch_id', 'is_active']);
        });
    }
};
