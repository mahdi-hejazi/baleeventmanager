<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserGroupStatus extends Model
{
    use HasFactory;

    protected $table = 'user_group_status';

    protected $fillable = [
        'user_id',
        'group_id',
        'status',
        'joined_at',
        'left_at',
        'banned_at',
        'unbanned_at',
        'ban_reason',
    ];

    protected $casts = [
        'joined_at' => 'datetime',
        'left_at' => 'datetime',
        'banned_at' => 'datetime',
        'unbanned_at' => 'datetime',
    ];

    /**
     * Get the user
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the group
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /**
     * Check if user is member
     */
    public function isMember(): bool
    {
        return $this->status === 'member';
    }

    /**
     * Check if user is banned
     */
    public function isBanned(): bool
    {
        return $this->status === 'banned';
    }

    /**
     * Check if user is not member
     */
    public function isNotMember(): bool
    {
        return $this->status === 'not_member';
    }
}
