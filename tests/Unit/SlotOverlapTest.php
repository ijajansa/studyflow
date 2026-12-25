<?php
namespace Tests\Unit;

use App\Services\SlotOverlap;
use PHPUnit\Framework\TestCase;

class SlotOverlapTest extends TestCase
{
    private array $morning = ['start_time' => '06:00', 'end_time' => '12:00'];
    private array $day = ['start_time' => '09:00', 'end_time' => '21:00'];
    private array $evening = ['start_time' => '16:00', 'end_time' => '22:00'];
    private array $night = ['start_time' => '22:00', 'end_time' => '00:00'];
    private array $full = ['start_time' => '00:00', 'end_time' => '00:00', 'is_24h' => true];

    public function test_non_overlapping_slots_can_share_a_seat(): void
    {
        $this->assertFalse(SlotOverlap::overlaps($this->morning, $this->evening));
        $this->assertFalse(SlotOverlap::overlaps($this->morning, $this->night));
        $this->assertTrue(SlotOverlap::fitsWithAll($this->night, [$this->morning, $this->evening]));
    }

    public function test_touching_endpoints_do_not_overlap(): void
    {
        // Evening ends 10 PM, Night starts 10 PM.
        $this->assertFalse(SlotOverlap::overlaps($this->evening, $this->night));
        $this->assertFalse(SlotOverlap::overlaps(
            ['start_time' => '06:00', 'end_time' => '09:00'],
            ['start_time' => '09:00', 'end_time' => '12:00']
        ));
    }

    public function test_overlapping_slots_conflict(): void
    {
        $this->assertTrue(SlotOverlap::overlaps($this->day, $this->morning));
        $this->assertTrue(SlotOverlap::overlaps($this->day, $this->evening));
        $this->assertTrue(SlotOverlap::overlaps($this->morning, $this->morning));
        $this->assertFalse(SlotOverlap::fitsWithAll($this->day, [$this->morning, $this->night]));
    }

    public function test_24_hours_conflicts_with_everything(): void
    {
        foreach ([$this->morning, $this->day, $this->evening, $this->night, $this->full] as $slot) {
            $this->assertTrue(SlotOverlap::overlaps($this->full, $slot));
            $this->assertTrue(SlotOverlap::overlaps($slot, $this->full));
        }
    }

    public function test_midnight_crossing_slot_wraps(): void
    {
        $lateNight = ['start_time' => '22:00', 'end_time' => '02:00', 'crosses_midnight' => true];
        $earlyBird = ['start_time' => '01:00', 'end_time' => '05:00'];
        $morning = ['start_time' => '06:00', 'end_time' => '12:00'];
        $this->assertTrue(SlotOverlap::overlaps($lateNight, $earlyBird));   // 1–2 AM shared
        $this->assertTrue(SlotOverlap::overlaps($lateNight, $this->night)); // 10 PM–12 AM shared
        $this->assertFalse(SlotOverlap::overlaps($lateNight, $morning));
        // Even without the flag, end < start is treated as crossing.
        $this->assertTrue(SlotOverlap::overlaps(['start_time' => '22:00', 'end_time' => '02:00'], $earlyBird));
    }

    public function test_night_slot_ending_at_midnight(): void
    {
        $afterMidnight = ['start_time' => '00:00', 'end_time' => '06:00'];
        $this->assertFalse(SlotOverlap::overlaps($this->night, $afterMidnight));
        $this->assertSame([[1320, 1440]], SlotOverlap::segments('22:00', '00:00'));
    }
}
