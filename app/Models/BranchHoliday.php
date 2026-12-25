<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchHoliday extends Model
{
    protected $guarded = [];
    protected $casts = ['holiday_date' => 'date', 'extend_memberships' => 'boolean',
        'extended_count' => 'integer', 'extension_applied_at' => 'datetime'];
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
