<?php
namespace App\Services;

use App\Models\TimingSlot;

/**
 * Timing-slot overlap logic — the foundation for phase 2 seat allocation.
 *
 * A seat may be given to different students in different time slots, as long
 * as those slots do not overlap on the 24-hour clock. Rules:
 *  - Touching endpoints do NOT overlap (Evening ends 10 PM, Night starts 10 PM).
 *  - A 24-hours slot conflicts with every other slot.
 *  - Slots crossing midnight (e.g. 10 PM – 2 AM) wrap around the clock.
 *  - Night 10 PM – 12 AM ends exactly at midnight and does not wrap.
 */
class SlotOverlap
{
    /** Segments of [startMinute, endMinute) on a 0..1440 clock. */
    public static function segments(string $start, string $end, bool $is24h = false, bool $crossesMidnight = false): array
    {
        if ($is24h) return [[0, 1440]];
        $s = self::minutes($start);
        $e = self::minutes($end);
        if ($e === 0 && $s > 0) $e = 1440;            // ends at midnight, e.g. 22:00–00:00
        if ($crossesMidnight || $e < $s) {              // wraps past midnight, e.g. 22:00–02:00
            return [[$s, 1440], [0, $e === 1440 ? 0 : $e]];
        }
        if ($e === $s) return [[0, 1440]];              // degenerate same start/end = full day
        return [[$s, $e]];
    }

    public static function overlaps(TimingSlot|array $a, TimingSlot|array $b): bool
    {
        foreach (self::segmentsOf($a) as [$s1, $e1]) {
            foreach (self::segmentsOf($b) as [$s2, $e2]) {
                if ($s1 < $e2 && $s2 < $e1) return true;
            }
        }
        return false;
    }

    /** True when $candidate can share a seat with every slot in $existing. */
    public static function fitsWithAll(TimingSlot|array $candidate, iterable $existing): bool
    {
        foreach ($existing as $slot) {
            if (self::overlaps($candidate, $slot)) return false;
        }
        return true;
    }

    private static function segmentsOf(TimingSlot|array $slot): array
    {
        if ($slot instanceof TimingSlot) {
            return self::segments($slot->start_time, $slot->end_time, (bool) $slot->is_24h, (bool) $slot->crosses_midnight);
        }
        return self::segments($slot['start_time'], $slot['end_time'], (bool) ($slot['is_24h'] ?? false), (bool) ($slot['crosses_midnight'] ?? false));
    }

    private static function minutes(string $time): int
    {
        [$h, $m] = array_map('intval', explode(':', substr($time, 0, 5)));
        return ($h % 24) * 60 + $m;
    }
}
