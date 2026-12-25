<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    protected $guarded = [];
    protected $casts = [
        'has_ac' => 'boolean', 'has_water' => 'boolean', 'has_locker' => 'boolean',
        'has_charging' => 'boolean', 'has_silence' => 'boolean', 'has_wifi' => 'boolean',
        'has_cctv' => 'boolean', 'is_active' => 'boolean',
        'monthly_rent' => 'integer', 'admission_fee' => 'integer', 'locker_deposit' => 'integer',
        'grace_days' => 'integer', 'late_fee_amount' => 'integer', 'late_fee_after_days' => 'integer',
        'checkin_early_minutes' => 'integer', 'auto_daily_summary' => 'boolean',
        'auto_dues_reminder' => 'boolean', 'auto_absent_alert' => 'boolean',
        'auto_vacancy_alert' => 'boolean', 'auto_birthday_wish' => 'boolean',
    ];
    protected $appends = ['photo_url', 'facilities'];

    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'owner_id'); }
    public function seats(): HasMany { return $this->hasMany(Seat::class); }
    public function lockers(): HasMany { return $this->hasMany(Locker::class); }
    public function activeSeats(): HasMany { return $this->hasMany(Seat::class)->where('status', 'active'); }
    public function memberships(): HasMany { return $this->hasMany(Membership::class); }
    public function prices(): HasMany { return $this->hasMany(SlotPrice::class); }
    public function ledger(): HasMany { return $this->hasMany(FeeLedgerEntry::class); }
    public function expenses(): HasMany { return $this->hasMany(BranchExpense::class); }
    public function attendance(): HasMany { return $this->hasMany(AttendanceSession::class); }
    public function notices(): HasMany { return $this->hasMany(BranchNotice::class); }
    public function holidays(): HasMany { return $this->hasMany(BranchHoliday::class); }
    public function complaints(): HasMany { return $this->hasMany(Complaint::class); }
    public function managers(): HasMany { return $this->hasMany(User::class, 'branch_id')->where('role', 'manager'); }

    public function getPhotoUrlAttribute(): ?string
    {
        if (!$this->photo_path) return null;
        return str_starts_with($this->photo_path, 'http') || str_starts_with($this->photo_path, '/')
            ? $this->photo_path : asset('storage/' . $this->photo_path);
    }

    public function getFacilitiesAttribute(): array
    {
        $map = ['has_ac' => 'Air conditioning', 'has_water' => 'Drinking water', 'has_locker' => 'Personal locker',
            'has_charging' => 'Charging port', 'has_silence' => 'Complete silence', 'has_wifi' => 'WiFi', 'has_cctv' => 'CCTV'];
        return collect($map)->filter(fn ($label, $key) => $this->$key)->values()->all();
    }
}
