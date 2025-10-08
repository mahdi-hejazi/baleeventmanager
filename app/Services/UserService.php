<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;

class UserService
{
    /**
     * Find user by bale chat id (no automatic creation)
     */
    public function findByBaleChatId(int $baleChatId): ?User
    {
        return User::where('bale_chat_id', $baleChatId)->first();
    }

    /**
     * Find or create user by bale chat id (only for specific cases like group management)
     */
    public function findOrCreateByBaleChatId(int $baleChatId, array $userData = []): User
    {
        $user = User::where('bale_chat_id', $baleChatId)->first();
        
        if (!$user) {
            $user = User::create([
                'bale_chat_id' => $baleChatId,
                'username' => $userData['username'] ?? null,
                'first_name' => $userData['first_name'] ?? null,
                'last_name' => $userData['last_name'] ?? null,
                'event_access_granted' => false,
            ]);
            
            Log::info('User created from Bale chat', [
                'user_id' => $user->id,
                'bale_chat_id' => $baleChatId
            ]);
        }
        
        return $user;
    }

    /**
     * Find user by phone number
     */
    public function findByPhoneNumber(string $phoneNumber): ?User
    {
        return User::where('phone_number', $phoneNumber)->first();
    }

    /**
     * Find user by national code
     */
    public function findByNationalCode(string $nationalCode): ?User
    {
        return User::where('national_code', $nationalCode)->first();
    }

    /**
     * Update user phone number
     */
    public function updatePhoneNumber(User $user, string $phoneNumber): User
    {
        $user->update(['phone_number' => $phoneNumber]);
        
        Log::info('User phone number updated', [
            'user_id' => $user->id,
            'phone_number' => $phoneNumber
        ]);
        
        return $user;
    }

    /**
     * Create or update user when phone number is shared
     * If user with phone number exists, update their bale_chat_id
     * If not, create new user
     */
    public function createOrUpdateUserByPhoneNumber(string $phoneNumber, int $baleChatId, array $userData = []): User
    {
        // First, try to find user by phone number
        $user = $this->findByPhoneNumber($phoneNumber);
        
        if ($user) {
            // User exists, update their bale_chat_id and other fields if they are null
            $updateData = ['bale_chat_id' => $baleChatId];
            
            if (is_null($user->username) && isset($userData['username'])) {
                $updateData['username'] = $userData['username'];
            }
            if (is_null($user->first_name) && isset($userData['first_name'])) {
                $updateData['first_name'] = $userData['first_name'];
            }
            if (is_null($user->last_name) && isset($userData['last_name'])) {
                $updateData['last_name'] = $userData['last_name'];
            }
            
            $user->update($updateData);
            
            Log::info('Existing user updated with bale_chat_id', [
                'user_id' => $user->id,
                'phone_number' => $phoneNumber,
                'bale_chat_id' => $baleChatId,
                'updated_fields' => array_keys($updateData)
            ]);
        } else {
            // User doesn't exist, create new user
            $user = User::create([
                'bale_chat_id' => $baleChatId,
                'phone_number' => $phoneNumber,
                'username' => $userData['username'] ?? null,
                'first_name' => $userData['first_name'] ?? null,
                'last_name' => $userData['last_name'] ?? null,
                'event_access_granted' => false,
            ]);
            
            Log::info('New user created with phone number', [
                'user_id' => $user->id,
                'phone_number' => $phoneNumber,
                'bale_chat_id' => $baleChatId
            ]);
        }
        
        return $user;
    }

    /**
     * Grant event access to user
     */
    public function grantEventAccess(User $user): User
    {
        $user->update(['event_access_granted' => true]);
        
        Log::info('Event access granted to user', [
            'user_id' => $user->id,
            'phone_number' => $user->phone_number
        ]);
        
        return $user;
    }

    /**
     * Revoke event access from user
     */
    public function revokeEventAccess(User $user): User
    {
        $user->update(['event_access_granted' => false]);
        
        Log::info('Event access revoked from user', [
            'user_id' => $user->id,
            'phone_number' => $user->phone_number
        ]);
        
        return $user;
    }

    /**
     * Mark user as attended
     */
    public function markAsAttended(User $user, User $verifiedBy): User
    {
        $user->update([
            'attended_at' => now(),
            'attend_verified_by' => $verifiedBy->id
        ]);
        
        Log::info('User marked as attended', [
            'user_id' => $user->id,
            'verified_by' => $verifiedBy->id
        ]);
        
        return $user;
    }

    /**
     * Change user role
     */
    public function changeRole(User $user, string $newRole): User
    {
        $oldRole = $user->role;
        $user->update(['role' => $newRole]);
        
        Log::info('User role changed', [
            'user_id' => $user->id,
            'old_role' => $oldRole,
            'new_role' => $newRole
        ]);
        
        return $user;
    }

    /**
     * Get system statistics
     */
    public function getSystemStats(): array
    {
        return [
            'total_users' => User::count(),
            'registered_users' => User::where('event_access_granted', true)->count(),
            'attended_users' => User::whereNotNull('attended_at')->count(),
            'super_admins' => User::where('role', 'super_admin')->count(),
            'admins' => User::where('role', 'admin')->count(),
        ];
    }

    /**
     * Get detailed user data for Excel export
     */
    public function getUsersForExcelExport(): \Illuminate\Database\Eloquent\Collection
    {
        return User::with(['attendVerifiedBy', 'groupStatuses.group'])
            ->orderBy('id')
            ->get();
    }

    /**
     * Get admin users
     */
    public function getAdminUsers(): \Illuminate\Database\Eloquent\Collection
    {
        return User::whereIn('role', ['admin', 'super_admin'])
            ->orderBy('role')
            ->orderBy('first_name')
            ->get();
    }

    /**
     * Validate phone number format
     */
    public function validatePhoneNumber(string $phoneNumber): bool
    {
        // Remove any non-digit characters
        $phoneNumber = preg_replace('/\D/', '', $phoneNumber);
        
        // Check if it's 11 digits and starts with 09, or 12 digits and starts with 98
        return preg_match('/^09\d{9}$/', $phoneNumber) || preg_match('/^98\d{10}$/', $phoneNumber);
    }

    /**
     * Validate national code format
     */
    public function validateNationalCode(string $nationalCode): bool
    {
        // Remove any non-digit characters
        $nationalCode = preg_replace('/\D/', '', $nationalCode);
        
        // Check if it's 10 digits
        return preg_match('/^\d{10}$/', $nationalCode);
    }

    /**
     * Normalize phone number
     */
    public function normalizePhoneNumber(string $phoneNumber): string
    {
        // Remove any non-digit characters
        $phoneNumber = preg_replace('/\D/', '', $phoneNumber);
        
        // If it starts with 09, convert to 98 format (remove 0, add 98)
        if (preg_match('/^09\d{9}$/', $phoneNumber)) {
            $phoneNumber = '98' . substr($phoneNumber, 1);
        }
        // If it starts with 9 (without 0), add 98
        elseif (preg_match('/^9\d{9}$/', $phoneNumber)) {
            $phoneNumber = '98' . $phoneNumber;
        }
        
        return $phoneNumber;
    }
}
