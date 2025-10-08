<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Group extends Model
{
    use HasFactory;

    protected $fillable = [
        'group_id',
        'group_title',
        'group_type',
        'invite_link',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get user statuses for this group
     */
    public function userStatuses(): HasMany
    {
        return $this->hasMany(UserGroupStatus::class);
    }

    /**
     * Get users through pivot table
     */
    public function users()
    {
        return $this->belongsToMany(User::class, 'user_group_status')
            ->withPivot('status', 'joined_at', 'left_at', 'banned_at', 'unbanned_at', 'ban_reason')
            ->withTimestamps();
    }

    /**
     * Get active members
     */
    public function activeMembers()
    {
        return $this->users()->wherePivot('status', 'member');
    }

    /**
     * Get banned members
     */
    public function bannedMembers()
    {
        return $this->users()->wherePivot('status', 'banned');
    }
}
