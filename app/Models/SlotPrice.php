<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlotPrice extends Model
{
    protected $guarded = [];
    protected $casts = ['price' => 'integer'];
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function slot(): BelongsTo { return $this->belongsTo(TimingSlot::class, 'timing_slot_id'); }
}
