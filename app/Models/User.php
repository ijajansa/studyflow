<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;
    protected $guarded = [];
    protected $hidden = ['password', 'remember_token'];
    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'is_active' => 'boolean', 'date_of_birth' => 'date'];
    }

    public function memberships(): HasMany { return $this->hasMany(Membership::class, 'student_id'); }
    public function branches(): HasMany { return $this->hasMany(Branch::class, 'owner_id'); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }

    public function isSuperadmin(): bool { return $this->role === 'superadmin'; }
    public function isOwner(): bool { return $this->role === 'owner'; }
    public function isManager(): bool { return $this->role === 'manager'; }
    public function isStudent(): bool { return $this->role === 'student'; }
    /** Backend panel access — students never get a panel. */
    public function hasPanel(): bool { return in_array($this->role, ['superadmin', 'owner', 'manager'], true); }
    public function homePath(): string { return $this->hasPanel() ? '/panel' : '/account'; }
}
