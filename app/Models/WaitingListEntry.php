<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaitingListEntry extends Model
{
    protected $table = 'waiting_list';
    protected $guarded = [];
    protected $casts = ['preferred_start' => 'date', 'notified_at' => 'datetime'];

    public function student(): BelongsTo { return $this->belongsTo(User::class, 'student_id'); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function slot(): BelongsTo { return $this->belongsTo(TimingSlot::class, 'timing_slot_id'); }
    public function membership(): BelongsTo { return $this->belongsTo(Membership::class); }
}
