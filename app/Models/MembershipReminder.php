<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class MembershipReminder extends Model {
    protected $guarded = [];
    protected $casts = ['for_end_date'=>'date','sent_at'=>'datetime'];
    public function membership(): BelongsTo { return $this->belongsTo(Membership::class); }
}
