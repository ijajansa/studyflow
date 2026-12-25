<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dedicated lockers: a locker is a physical box assigned to ONE student
 * across ALL timing slots (books stay inside), while a seat may be shared
 * by different students in different slots. Lockers become their own
 * entity; memberships.locker_id points at the dedicated locker and
 * locker_number stays as a display snapshot.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('lockers')) {
            Schema::create('lockers', function (Blueprint $t) {
                $t->id();
                $t->foreignId('branch_id')->constrained()->cascadeOnDelete();
                $t->string('number', 20);
                // active | maintenance | disabled (occupancy is derived)
                $t->string('status', 20)->default('active')->index('sf_lockers_status_idx');
                $t->string('notes')->nullable();
                $t->timestamps();
                $t->unique(['branch_id', 'number'], 'sf_lockers_branch_number_unique');
            });
        }
        if (!Schema::hasColumn('memberships', 'locker_id')) {
            Schema::table('memberships', function (Blueprint $t) {
                $t->foreignId('locker_id')->nullable()->after('seat_id')
                    ->constrained('lockers')->nullOnDelete();
                $t->timestamp('locker_released_at')->nullable()->after('locker_number');
            });
        }

        // Backfill lockers from seat locker numbers + membership snapshots.
        $now = now();
        $numbers = collect();
        if (Schema::hasTable('seats')) {
            $numbers = $numbers->merge(DB::table('seats')->where('has_locker', true)
                ->whereNotNull('locker_number')->where('locker_number', '!=', '')
                ->get(['branch_id', 'locker_number'])
                ->map(fn ($r) => [$r->branch_id, $r->locker_number]));
        }
        $numbers = $numbers->merge(DB::table('memberships')
            ->whereNotNull('locker_number')->where('locker_number', '!=', '')
            ->get(['branch_id', 'locker_number'])
            ->map(fn ($r) => [$r->branch_id, $r->locker_number]));
        foreach ($numbers->unique(fn ($p) => $p[0] . '|' . $p[1]) as [$branchId, $number]) {
            DB::table('lockers')->insertOrIgnore([
                'branch_id' => $branchId, 'number' => $number, 'status' => 'active',
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // Assign dedicated lockers: earliest holding membership keeps its
        // locker; a conflicting later one (e.g. night student on same seat)
        // is moved to another free locker in the branch, or left unassigned
        // (deposit snapshot kept) when none is free.
        $holding = ['pending', 'active', 'paused', 'grace'];
        $taken = []; // locker_id => list of [start, heldUntil]
        $memberships = DB::table('memberships')->orderBy('id')->get();
        foreach ($memberships as $m) {
            if (!$m->locker_number || (int) $m->locker_deposit <= 0) continue;
            $isHolding = in_array($m->status, $holding, true);
            $depositHeld = in_array($m->deposit_status ?? 'none', ['held', 'settlement_pending'], true);
            if (!$isHolding && !$depositHeld) {
                // Historical/settled: link for record, already released.
                $locker = DB::table('lockers')->where('branch_id', $m->branch_id)
                    ->where('number', $m->locker_number)->first();
                if ($locker) {
                    DB::table('memberships')->where('id', $m->id)->update([
                        'locker_id' => $locker->id,
                        'locker_released_at' => $m->settled_at ?? $m->updated_at ?? $now,
                    ]);
                }
                continue;
            }
            $start = substr((string) $m->start_date, 0, 10);
            $heldUntil = ($m->status === 'grace' && $m->grace_until)
                ? substr((string) $m->grace_until, 0, 10)
                : substr((string) $m->end_date, 0, 10);
            $candidates = DB::table('lockers')->where('branch_id', $m->branch_id)
                ->where('status', 'active')
                ->orderByRaw('CASE WHEN number = ? THEN 0 ELSE 1 END', [$m->locker_number])
                ->orderBy('number')->get();
            $chosen = null;
            foreach ($candidates as $locker) {
                $clash = false;
                foreach ($taken[$locker->id] ?? [] as [$s, $e]) {
                    if ($s <= $heldUntil && $start <= $e) { $clash = true; break; }
                }
                if (!$clash) { $chosen = $locker; break; }
            }
            if ($chosen) {
                $taken[$chosen->id][] = [$start, $heldUntil];
                DB::table('memberships')->where('id', $m->id)->update([
                    'locker_id' => $chosen->id, 'locker_number' => $chosen->number,
                    'locker_released_at' => null,
                ]);
            } else {
                DB::table('memberships')->where('id', $m->id)->update([
                    'locker_id' => null, 'locker_number' => null,
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('memberships', 'locker_id')) {
            Schema::table('memberships', function (Blueprint $t) {
                $t->dropForeign(['locker_id']);
                $t->dropColumn(['locker_id', 'locker_released_at']);
            });
        }
        Schema::dropIfExists('lockers');
    }
};
