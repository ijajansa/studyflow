<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Complaint extends Model
{
    protected $guarded = [];
    protected $casts = ['resolved_at' => 'datetime'];
    public const CATEGORIES = ['ac', 'water', 'noise', 'charging', 'locker', 'other'];
    public const STATUSES = ['open', 'in_progress', 'resolved', 'closed'];
    public function student(): BelongsTo { return $this->belongsTo(User::class, 'student_id'); }
    public function membership(): BelongsTo { return $this->belongsTo(Membership::class); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function resolver(): BelongsTo { return $this->belongsTo(User::class, 'resolved_by'); }
}
