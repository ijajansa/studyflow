<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class RecurringExpenseTemplate extends Model
{
    protected $guarded = [];
    protected $casts = ['amount' => 'integer', 'day_of_month' => 'integer', 'is_active' => 'boolean'];
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
}
