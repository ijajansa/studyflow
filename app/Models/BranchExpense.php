<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class BranchExpense extends Model
{
    protected $guarded = [];
    protected $casts = ['expense_date' => 'date', 'amount' => 'integer'];
    public const CATEGORIES = ['rent','electricity','water','staff_salary','maintenance','cleaning','internet','other'];
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
