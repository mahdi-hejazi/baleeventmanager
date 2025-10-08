<?php

namespace App\Services;

use App\Models\Group;
use App\Models\User;
use App\Models\UserGroupStatus;
use Illuminate\Support\Facades\Log;

class GroupService
{
    private BaleApiService $baleApi;

    public function __construct(BaleApiService $baleApi)
    {
        $this->baleApi = $baleApi;
    }

    /**
     * Find or create group by bale group id
     */
    public function findOrCreateGroup(int $baleGroupId, array $groupData = []): Group
    {
        $group = Group::where('group_id', $baleGroupId)->first();
        
        if (!$group) {
            $group = Group::create([
                'group_id' => $baleGroupId,
                'group_title' => $groupData['title'] ?? null,
                'group_type' => $groupData['type'] ?? null,
                'is_active' => true,
            ]);
            
            Log::info('Group created', [
                'group_id' => $group->id,
                'bale_group_id' => $baleGroupId
            ]);
        }
        
        return $group;
    }

    /**
     * Handle new chat member
     */
    public function handleNewChatMember(int $baleGroupId, array $memberData): void
    {
        Log::info('Handling new chat member', [
            'bale_group_id' => $baleGroupId,
            'member_data' => $memberData,
            'bot_id' => config('bale.bot_id')
        ]);
        
        $group = $this->findOrCreateGroup($baleGroupId);
        
        // Skip if it's the bot itself
        if (isset($memberData['is_bot']) && $memberData['is_bot'] && $memberData['id'] == config('bale.bot_id')) {
            Log::info('Skipping bot itself', [
                'member_id' => $memberData['id'],
                'bot_id' => config('bale.bot_id')
            ]);
            return;
        }
        
        // Only handle users who already exist in our database
        $user = app(UserService::class)->findByBaleChatId($memberData['id']);
        
        Log::info('User lookup result', [
            'member_id' => $memberData['id'],
            'user_found' => !is_null($user),
            'user_id' => $user ? $user->id : null
        ]);
        
        if (!$user) {
            // User doesn't exist in our database, ban them from group
            Log::info('Banning unknown user', [
                'bale_chat_id' => $memberData['id'],
                'group_id' => $group->id,
                'group_bale_id' => $group->group_id
            ]);
            
            $result = $this->baleApi->banChatMember($group->group_id, $memberData['id']);
            
            Log::info('Unknown user banned from group', [
                'bale_chat_id' => $memberData['id'],
                'group_id' => $group->id,
                'ban_result' => $result,
                'reason' => 'User not registered in system'
            ]);
            return;
        }
        
        // Create or update user group status
        $userGroupStatus = UserGroupStatus::firstOrCreate(
            [
                'user_id' => $user->id,
                'group_id' => $group->id
            ],
            [
                'status' => 'member',
                'joined_at' => now()
            ]
        );
        
        Log::info('User group status created/updated', [
            'user_id' => $user->id,
            'group_id' => $group->id,
            'status' => $userGroupStatus->status,
            'event_access_granted' => $user->event_access_granted,
            'is_admin' => $user->isAdmin()
        ]);
        
        // Check access and ban if necessary (admins are always allowed)
        if (!$user->event_access_granted && !$user->isAdmin()) {
            Log::info('User has no access, banning', [
                'user_id' => $user->id,
                'group_id' => $group->id,
                'event_access_granted' => $user->event_access_granted,
                'is_admin' => $user->isAdmin()
            ]);
            $this->banUserFromGroup($group, $user, 'No event access granted');
        } else {
            $userGroupStatus->update([
                'status' => 'member',
                'joined_at' => now()
            ]);
            
            Log::info('User allowed in group', [
                'user_id' => $user->id,
                'group_id' => $group->id,
                'event_access_granted' => $user->event_access_granted,
                'is_admin' => $user->isAdmin()
            ]);
        }
    }

    /**
     * Handle left chat member
     */
    public function handleLeftChatMember(int $baleGroupId, array $memberData): void
    {
        $group = Group::where('group_id', $baleGroupId)->first();
        $user = User::where('bale_chat_id', $memberData['id'])->first();
        
        if ($group && $user) {
            $userGroupStatus = UserGroupStatus::where('user_id', $user->id)
                ->where('group_id', $group->id)
                ->first();
                
            if ($userGroupStatus) {
                $userGroupStatus->update([
                    'status' => 'not_member',
                    'left_at' => now()
                ]);
                
                Log::info('User left group', [
                    'user_id' => $user->id,
                    'group_id' => $group->id
                ]);
            }
        }
    }

    /**
     * Ban user from group
     */
    public function banUserFromGroup(Group $group, User $user, string $reason = null): void
    {
        // Ban from Bale
        $result = $this->baleApi->banChatMember($group->group_id, $user->bale_chat_id);
        
        if ($result['ok']) {
            // Update status in database
            $userGroupStatus = UserGroupStatus::where('user_id', $user->id)
                ->where('group_id', $group->id)
                ->first();
                
            if ($userGroupStatus) {
                $userGroupStatus->update([
                    'status' => 'banned',
                    'banned_at' => now(),
                    'ban_reason' => $reason
                ]);
            }
            
            Log::warning('User banned from group', [
                'user_id' => $user->id,
                'group_id' => $group->id,
                'reason' => $reason
            ]);
        } else {
            Log::error('Failed to ban user from group', [
                'user_id' => $user->id,
                'group_id' => $group->id,
                'error' => $result['description'] ?? 'Unknown error'
            ]);
        }
    }

    /**
     * Unban user from group
     */
    public function unbanUserFromGroup(Group $group, User $user): void
    {
        // Unban from Bale
        $result = $this->baleApi->unbanChatMember($group->group_id, $user->bale_chat_id);
        
        if ($result['ok']) {
            // Update status in database
            $userGroupStatus = UserGroupStatus::where('user_id', $user->id)
                ->where('group_id', $group->id)
                ->first();
                
            if ($userGroupStatus) {
                $userGroupStatus->update([
                    'status' => 'member',
                    'unbanned_at' => now()
                ]);
            }
            
            Log::info('User unbanned from group', [
                'user_id' => $user->id,
                'group_id' => $group->id
            ]);
        } else {
            Log::error('Failed to unban user from group', [
                'user_id' => $user->id,
                'group_id' => $group->id,
                'error' => $result['description'] ?? 'Unknown error'
            ]);
        }
    }

    /**
     * Check and update group members based on access
     */
    public function checkGroupMembersAccess(Group $group): void
    {
        $members = $group->users()->get();
        
        foreach ($members as $user) {
            $userGroupStatus = UserGroupStatus::where('user_id', $user->id)
                ->where('group_id', $group->id)
                ->first();
                
            if (!$user->event_access_granted && !$user->isAdmin() && $userGroupStatus && $userGroupStatus->isMember()) {
                // User lost access, ban them (but not admins)
                $this->banUserFromGroup($group, $user, 'Access revoked');
            } elseif (($user->event_access_granted || $user->isAdmin()) && $userGroupStatus && $userGroupStatus->isBanned()) {
                // User gained access, unban them
                $this->unbanUserFromGroup($group, $user);
            }
        }
    }

    /**
     * Get group invite link
     */
    public function getGroupInviteLink(Group $group): ?string
    {
        if ($group->invite_link) {
            return $group->invite_link;
        }
        
        // Create new invite link
        $result = $this->baleApi->createChatInviteLink($group->group_id);
        
        if ($result['ok']) {
            $inviteLink = $result['result']['invite_link'];
            $group->update(['invite_link' => $inviteLink]);
            
            return $inviteLink;
        }
        
        return null;
    }
}
