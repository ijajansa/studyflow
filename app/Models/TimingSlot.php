<?php
namespace App\Models;
use App\Services\SlotOverlap;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TimingSlot extends Model
{
    protected $guarded = [];
    protected $casts = ['crosses_midnight' => 'boolean', 'is_24h' => 'boolean', 'is_standard' => 'boolean', 'is_active' => 'boolean'];
    protected $appends = ['time_label'];

    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'owner_id'); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function prices(): HasMany { return $this->hasMany(SlotPrice::class); }

    public function getTimeLabelAttribute(): string
    {
        if ($this->is_24h) return '24 hours · open all day & night';
        $fmt = fn ($t) => date('g:i A', strtotime($t));
        return $fmt($this->start_time) . ' – ' . $fmt($this->end_time) . ($this->crosses_midnight ? ' (next day)' : '');
    }

    public function overlapsWith(self $other): bool { return SlotOverlap::overlaps($this, $other); }
}
