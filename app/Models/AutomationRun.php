<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AutomationRun extends Model
{
    protected $guarded = [];
    protected $casts = ['run_date' => 'date'];
    /** True the first time this automation runs for branch+date (dedupe). */
    public static function claim(string $kind, ?int $branchId, $date, ?string $summary = null): bool
    {
        $date = \Carbon\Carbon::parse($date)->toDateString();
        $exists = static::where('kind', $kind)->where('branch_id', $branchId)
            ->whereDate('run_date', $date)->exists();
        if ($exists) return false;
        try {
            static::create(['kind' => $kind, 'branch_id' => $branchId,
                'run_date' => $date, 'summary' => $summary]);
            return true;
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            return false;
        }
    }
}
