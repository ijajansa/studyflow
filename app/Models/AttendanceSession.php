<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceSession extends Model
{
    protected $guarded = [];
    protected $casts = [
        'attendance_date' => 'date', 'slot_start_at' => 'datetime', 'slot_end_at' => 'datetime',
        'checked_in_at' => 'datetime', 'checked_out_at' => 'datetime', 'break_started_at' => 'datetime',
        'break_minutes' => 'integer', 'break_count' => 'integer', 'is_late' => 'boolean',
        'late_minutes' => 'integer', 'is_overstay' => 'boolean', 'overstay_minutes' => 'integer',
        'study_minutes' => 'integer',
    ];
    protected $appends = ['live_study_minutes', 'is_present'];

    public function membership(): BelongsTo { return $this->belongsTo(Membership::class); }
    public function student(): BelongsTo { return $this->belongsTo(User::class, 'student_id'); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function seat(): BelongsTo { return $this->belongsTo(Seat::class); }
    public function slot(): BelongsTo { return $this->belongsTo(TimingSlot::class, 'timing_slot_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }

    public function getIsPresentAttribute(): bool
    {
        return in_array($this->status, ['present', 'on_break'], true) && !$this->checked_out_at;
    }

    /** Net study minutes so far (breaks excluded); final value once checked out. */
    public function getLiveStudyMinutesAttribute(): int
    {
        if ($this->study_minutes !== null) return (int) $this->study_minutes;
        $end = $this->checked_out_at ?? now();
        $gross = max(0, (int) $this->checked_in_at->diffInMinutes($end));
        $break = (int) $this->break_minutes;
        if ($this->status === 'on_break' && $this->break_started_at) {
            $break += max(0, (int) $this->break_started_at->diffInMinutes($end));
        }
        return max(0, $gross - $break);
    }
}
