<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class AuditLog extends Model
{
    protected $guarded = [];
    public $timestamps = false;
    protected $casts = ['meta' => 'array', 'created_at' => 'datetime'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }

    public static function log(string $action, string $description, ?int $branchId = null,
        ?string $subjectType = null, ?int $subjectId = null, array $meta = []): void
    {
        try {
            static::create([
                'user_id' => auth()->id(), 'branch_id' => $branchId, 'action' => $action,
                'subject_type' => $subjectType, 'subject_id' => $subjectId,
                'description' => $description, 'meta' => $meta ?: null,
                'ip_address' => request()?->ip(), 'created_at' => now(),
            ]);
        } catch (\Throwable) { /* audit must never break the action */ }
    }
}
