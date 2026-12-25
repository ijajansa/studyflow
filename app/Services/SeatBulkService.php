<?php
namespace App\Services;

use App\Models\Branch;
use App\Models\Seat;
use Illuminate\Support\Facades\DB;

/**
 * Bulk seat generation for a branch (e.g. 50–60 seats in one go).
 * Idempotent-safe: seat numbers that already exist in the branch are skipped
 * (never duplicated, never partially applied) and reported back.
 */
class SeatBulkService
{
    /** @return array{created:int, skipped:array<int,string>} */
    public static function generate(Branch $branch, array $opts): array
    {
        $prefix = strtoupper(trim($opts['prefix'] ?? 'S'));
        $start = (int) ($opts['start_number'] ?? 1);
        $count = (int) ($opts['count'] ?? 0);
        $section = $opts['section'] ?? 'A';
        $perRow = max(1, (int) ($opts['seats_per_row'] ?? 10));
        $type = $opts['seat_type'] ?? 'standard';
        $locker = (bool) ($opts['has_locker'] ?? true);
        $charging = (bool) ($opts['has_charging'] ?? true);
        $light = (bool) ($opts['has_light'] ?? true);

        return DB::transaction(function () use ($branch, $prefix, $start, $count, $section, $perRow, $type, $locker, $charging, $light) {
            $existing = Seat::where('branch_id', $branch->id)->pluck('seat_number')->flip();
            // Locker numbers are unique per branch (dedicated lockers):
            // continue after the highest existing locker count.
            $lockerSeq = Seat::where('branch_id', $branch->id)->where('has_locker', true)
                ->whereNotNull('locker_number')->distinct()->count('locker_number');
            $created = 0;
            $skipped = [];
            for ($i = 0; $i < $count; $i++) {
                $num = $start + $i;
                $seatNumber = $prefix . '-' . str_pad((string) $num, 2, '0', STR_PAD_LEFT);
                if ($existing->has($seatNumber)) { $skipped[] = $seatNumber; continue; }
                Seat::create([
                    'branch_id' => $branch->id,
                    'seat_number' => $seatNumber,
                    'section' => $section,
                    'row_label' => 'Row ' . (intdiv($i, $perRow) + 1),
                    'seat_type' => $type,
                    'status' => 'active',
                    'has_locker' => $locker,
                    'locker_number' => $locker ? 'L-' . str_pad((string) (++$lockerSeq), 2, '0', STR_PAD_LEFT) : null,
                    'has_charging' => $charging,
                    'has_light' => $light,
                ]);
                $created++;
            }
            LockerService::syncBranch($branch);
            return ['created' => $created, 'skipped' => $skipped];
        });
    }
}
