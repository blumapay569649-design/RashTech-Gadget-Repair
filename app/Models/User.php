<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable, SoftDeletes;

    protected $fillable = [
        'last_name', 'first_name', 'username', 'email', 'phone', 'avatar_path', 'avatar_data', 'avatar_mime', 'password',
        'role', 'branch_id', 'status', 'must_change_password', 'last_login_at', 'two_factor_code', 'two_factor_expires_at', 'repair_capacity', 'two_factor_enabled',
    ];

    protected $hidden = ['password', 'remember_token', 'avatar_data'];

    protected function casts(): array
    {
        return [
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
        ];
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer()
    {
        return $this->hasOne(Customer::class);
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public function isEmployee(): bool
    {
        return $this->role === 'employee';
    }

    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    /**
     * Public URL of the profile picture, or null when none is uploaded.
     * The picture bytes live in the database (avatar_data) so they survive
     * deploys on hosts with an ephemeral filesystem. The old file path is
     * only a fallback for rows uploaded before this change.
     */
    public function getAvatarUrlAttribute(): ?string
    {
        if ($this->avatar_data) {
            return route('avatar.show', $this->id);
        }

        if ($this->avatar_path && is_file(public_path($this->avatar_path))) {
            return asset($this->avatar_path);
        }

        return null;
    }

    // "Dela Cruz, Juan"
    public function getFullNameAttribute(): string
    {
        return $this->last_name.', '.$this->first_name;
    }

    // Dela Cruz, Juan -> DJ
    public function getInitialsAttribute(): string
    {
        return strtoupper(mb_substr($this->last_name, 0, 1).mb_substr($this->first_name, 0, 1));
    }

    /**
     * The branch this user is looking at right now.
     * Employees: always their own branch. Owner: the branch picked in the top bar (null = all branches).
     */
    public function activeBranchId(): ?int
    {
        if ($this->isEmployee()) {
            return $this->branch_id;
        }

        $picked = session('branch_filter');

        return $picked ? (int) $picked : null;
    }

    public function canAccessBranch(?int $branchId): bool
    {
        return $this->isOwner() || ($this->isEmployee() && $branchId === $this->branch_id);
    }
}
