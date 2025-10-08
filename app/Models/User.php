<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Model
{
    use HasFactory;

    protected $fillable = [
        'bale_chat_id',
        'username',
        'first_name',
        'last_name',
        'phone_number',
        'national_code',
        'city',
        'role',
        'event_access_granted',
        'attended_at',
        'attend_verified_by',
    ];

    protected $casts = [
        'event_access_granted' => 'boolean',
        'attended_at' => 'datetime',
    ];

    /**
     * Get the user who verified this user's attendance
     */
    public function attendVerifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'attend_verified_by');
    }

    /**
     * Get users verified by this user
     */
    public function verifiedUsers(): HasMany
    {
        return $this->hasMany(User::class, 'attend_verified_by');
    }

    /**
     * Get user's group statuses
     */
    public function groupStatuses(): HasMany
    {
        return $this->hasMany(UserGroupStatus::class);
    }

    /**
     * Get user's groups through pivot table
     */
    public function groups()
    {
        return $this->belongsToMany(Group::class, 'user_group_status')
            ->withPivot('status', 'joined_at', 'left_at', 'banned_at', 'unbanned_at', 'ban_reason')
            ->withTimestamps();
    }

    /**
     * Check if user is super admin
     */
    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    /**
     * Check if user is admin
     */
    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'super_admin']);
    }

    /**
     * Get full name
     */
    public function getFullNameAttribute(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }
}
