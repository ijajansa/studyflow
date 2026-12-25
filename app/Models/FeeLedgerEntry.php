<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class FeeLedgerEntry extends Model {
    protected $guarded = [];
    protected $casts = ['amount'=>'integer','balance_after'=>'integer','entry_date'=>'date','due_date'=>'date'];
    public function membership(): BelongsTo { return $this->belongsTo(Membership::class); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function student(): BelongsTo { return $this->belongsTo(User::class,'student_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class,'created_by'); }
}
