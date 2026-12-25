<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class PaymentOrder extends Model {
    protected $guarded = [];
    protected $casts = ['amount'=>'integer','meta'=>'array','paid_at'=>'datetime'];
    public function membership(): BelongsTo { return $this->belongsTo(Membership::class); }
    public function student(): BelongsTo { return $this->belongsTo(User::class,'student_id'); }
}
