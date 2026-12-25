<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Seat extends Model
{
    protected $guarded = [];
    protected $casts = ['has_locker' => 'boolean', 'has_charging' => 'boolean', 'has_light' => 'boolean'];
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function memberships(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(Membership::class); }
}
