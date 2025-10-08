<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserSession;
use Carbon\Carbon;

class SessionService
{
    // Session states
    public const STATE_IDLE = 'idle';
    public const STATE_VERIFICATION_MODE = 'verification_mode';
    public const STATE_ROLE_CHANGE_MODE = 'role_change_mode';
    public const STATE_EXCEL_UPLOAD_MODE = 'excel_upload_mode';
    public const STATE_WAITING_EXCEL_CONFIRMATION = 'waiting_excel_confirmation';

    /**
     * Get or create user session
     */
    public function getOrCreateSession(User $user): UserSession
    {
        $session = UserSession::where('user_id', $user->id)
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->first();

        if (!$session) {
            $session = UserSession::create([
                'user_id' => $user->id,
                'state' => self::STATE_IDLE,
                'expires_at' => now()->addHours(2) // 2 hours session timeout
            ]);
        }

        return $session;
    }

    /**
     * Set session state
     */
    public function setState(User $user, string $state, array $data = []): UserSession
    {
        $session = $this->getOrCreateSession($user);
        
        $session->update([
            'state' => $state,
            'data' => array_merge($session->data ?? [], $data),
            'expires_at' => now()->addHours(2)
        ]);

        return $session;
    }

    /**
     * Get current session state
     */
    public function getState(User $user): ?string
    {
        $session = $this->getOrCreateSession($user);
        return $session->state;
    }

    /**
     * Get session data
     */
    public function getData(User $user, string $key = null, $default = null)
    {
        $session = $this->getOrCreateSession($user);
        
        if ($key === null) {
            return $session->data ?? [];
        }
        
        return $session->getData($key, $default);
    }

    /**
     * Set session data
     */
    public function setData(User $user, string $key, $value): void
    {
        $session = $this->getOrCreateSession($user);
        $session->setData($key, $value);
    }

    /**
     * Clear session (set to idle)
     */
    public function clearSession(User $user): void
    {
        $session = $this->getOrCreateSession($user);
        $session->update([
            'state' => self::STATE_IDLE,
            'data' => null,
            'expires_at' => now()->addHours(2)
        ]);
    }

    /**
     * Check if user is in specific state
     */
    public function isInState(User $user, string $state): bool
    {
        return $this->getState($user) === $state;
    }

    /**
     * Check if user is in verification mode
     */
    public function isInVerificationMode(User $user): bool
    {
        return $this->isInState($user, self::STATE_VERIFICATION_MODE);
    }

    /**
     * Check if user is in role change mode
     */
    public function isInRoleChangeMode(User $user): bool
    {
        return $this->isInState($user, self::STATE_ROLE_CHANGE_MODE);
    }

    /**
     * Check if user is in Excel upload mode
     */
    public function isInExcelUploadMode(User $user): bool
    {
        return $this->isInState($user, self::STATE_EXCEL_UPLOAD_MODE) ||
               $this->isInState($user, self::STATE_WAITING_EXCEL_CONFIRMATION);
    }

    /**
     * Clean expired sessions
     */
    public function cleanExpiredSessions(): int
    {
        return UserSession::where('expires_at', '<', now())->delete();
    }
}
