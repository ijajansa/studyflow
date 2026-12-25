<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class DepositSettlement extends Model {
    protected $guarded = [];
    protected $casts = ['locker_returned'=>'boolean','deposit_amount'=>'integer','damage_deduction'=>'integer',
        'dues_adjusted'=>'integer','refund_amount'=>'integer','payable_amount'=>'integer'];
    public function membership(): BelongsTo { return $this->belongsTo(Membership::class); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function settledBy(): BelongsTo { return $this->belongsTo(User::class,'settled_by'); }
}
