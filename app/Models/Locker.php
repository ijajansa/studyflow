<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Locker extends Model
{
    protected $guarded = [];
    public const STATUSES = ['active', 'maintenance', 'disabled'];

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function memberships(): HasMany { return $this->hasMany(Membership::class); }

    /** Membership currently holding this locker dedicated (any slot). */
    public function currentHolder(): ?Membership
    {
        return $this->memberships()
            ->whereIn('status', Membership::HOLDING)
            ->whereNull('locker_released_at')
            ->with(['student', 'seat', 'slot'])
            ->orderBy('start_date')->first();
    }
}
