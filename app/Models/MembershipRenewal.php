<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class MembershipRenewal extends Model {
    protected $guarded = [];
    protected $casts = ['previous_end_date'=>'date','new_start_date'=>'date','new_end_date'=>'date',
        'plan_fee'=>'integer','late_fee'=>'integer','deposit_charged'=>'integer','amount_paid'=>'integer'];
    public function membership(): BelongsTo { return $this->belongsTo(Membership::class); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function oldSlot(): BelongsTo { return $this->belongsTo(TimingSlot::class,'old_slot_id'); }
    public function newSlot(): BelongsTo { return $this->belongsTo(TimingSlot::class,'new_slot_id'); }
}
