<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Membership extends Model
{
    protected $guarded = [];
    protected $casts = [
        'start_date' => 'date', 'end_date' => 'date',
        'approved_at' => 'datetime', 'expiry_reminded_at' => 'datetime',
        'admission_fee' => 'integer', 'plan_fee' => 'integer', 'locker_deposit' => 'integer',
        'total_amount' => 'integer', 'amount_paid' => 'integer', 'pause_days' => 'integer',
        'grace_until' => 'date', 'locker_released_at' => 'datetime', 'last_renewed_at' => 'datetime', 'settled_at' => 'datetime',
        'renewal_count' => 'integer', 'absent_alerted_at' => 'datetime', 'deposit_deduction' => 'integer', 'deposit_refunded' => 'integer',
    ];
    protected $appends = ['balance', 'days_left', 'is_expiring_soon'];

    /** Statuses that hold the seat against overlapping allocations. */
    public const HOLDING = ['pending', 'active', 'paused', 'grace'];

    public function student(): BelongsTo { return $this->belongsTo(User::class, 'student_id'); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function seat(): BelongsTo { return $this->belongsTo(Seat::class); }
    public function locker(): BelongsTo { return $this->belongsTo(Locker::class); }
    public function slot(): BelongsTo { return $this->belongsTo(TimingSlot::class, 'timing_slot_id'); }
    public function attendance(): HasMany { return $this->hasMany(AttendanceSession::class); }
    public function pauses(): HasMany { return $this->hasMany(MembershipPause::class); }
    public function ledger(): HasMany { return $this->hasMany(FeeLedgerEntry::class); }
    public function renewals(): HasMany { return $this->hasMany(MembershipRenewal::class); }
    public function settlements(): HasMany { return $this->hasMany(DepositSettlement::class); }
    /** Date until which this membership blocks its seat (grace holds the seat). */
    public function seatHeldUntil() { return $this->status === 'grace' && $this->grace_until ? $this->grace_until : $this->end_date; }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function approver(): BelongsTo { return $this->belongsTo(User::class, 'approved_by'); }

    public function getBalanceAttribute(): int { return max(0, $this->total_amount - $this->amount_paid); }
    public function getDaysLeftAttribute(): ?int
    {
        if (!in_array($this->status, ['active', 'paused', 'pending', 'grace'], true)) return null;
        return (int) now()->startOfDay()->diffInDays($this->end_date->copy()->startOfDay(), false);
    }
    public function getIsExpiringSoonAttribute(): bool
    {
        $d = $this->days_left;
        return $d !== null && $d >= 0 && $d <= 3 && $this->status === 'active';
    }
}
