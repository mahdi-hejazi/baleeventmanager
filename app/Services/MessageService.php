<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Morilog\Jalali\Jalalian;

class MessageService
{
    private BaleApiService $baleApi;
    private KeyboardService $keyboardService;

    public function __construct(BaleApiService $baleApi, KeyboardService $keyboardService)
    {
        $this->baleApi = $baleApi;
        $this->keyboardService = $keyboardService;
    }

    /**
     * Send welcome message to user
     */
    public function sendWelcomeMessage(User $user): void
    {
        $welcomeMessage = config('messages.welcome');
        $eventInfo = $this->getEventInfoMessage();
        
        $fullMessage = $welcomeMessage . "\n\n" . $eventInfo;
        
        // Add Google Maps link
        $mapsLink = $this->getGoogleMapsLink();
        if ($mapsLink) {
            $fullMessage .= "\n\n🗺️ موقعیت مکانی: " . $mapsLink;
        }
        
        // Add group invite link if available
        $groupInviteLink = config('bale.group.invite_link');
        if ($groupInviteLink) {
            $fullMessage .= "\n\n🔗 لینک گروه: " . $groupInviteLink;
        }
        
        $keyboard = $this->keyboardService->getKeyboardForUser($user);
        
        $this->baleApi->sendMessage($user->bale_chat_id, $fullMessage, $keyboard);
    }

    /**
     * Send not registered message
     */
    public function sendNotRegisteredMessage(User $user): void
    {
        $message = config('messages.not_registered');
        $keyboard = $this->keyboardService->getUserKeyboard();
        
        $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
    }

    /**
     * Send phone request message
     */
    public function sendPhoneRequestMessage(User $user): void
    {
        $message = config('messages.phone_request');
        $keyboard = $this->keyboardService->getContactRequestKeyboard();
        
        $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
    }

    /**
     * Send verification mode message
     */
    public function sendVerificationModeMessage(User $user): void
    {
        $message = config('messages.verification_mode');
        $keyboard = $this->keyboardService->getVerificationModeKeyboard();
        
        $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
    }

    /**
     * Send normal mode message
     */
    public function sendNormalModeMessage(User $user): void
    {
        $message = config('messages.normal_mode');
        $keyboard = $this->keyboardService->getKeyboardForUser($user);
        
        $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
    }

    /**
     * Send Excel confirmation message
     */
    public function sendExcelConfirmationMessage(User $user): void
    {
        $message = config('messages.excel_confirm');
        $keyboard = $this->keyboardService->getExcelConfirmationKeyboard();
        
        $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
    }

    /**
     * Send enter phone or national message
     */
    public function sendEnterPhoneOrNationalMessage(User $user): void
    {
        $message = config('messages.enter_phone_or_national');
        $keyboard = $this->keyboardService->getVerificationModeKeyboard();
        
        $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
    }

    /**
     * Send invalid format message
     */
    public function sendInvalidFormatMessage(User $user): void
    {
        $message = config('messages.invalid_format');
        $keyboard = $this->keyboardService->getVerificationModeKeyboard();
        
        $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
    }

    /**
     * Send user not found message
     */
    public function sendUserNotFoundMessage(User $user): void
    {
        $message = config('messages.user_not_found');
        $keyboard = $this->keyboardService->getVerificationModeKeyboard();
        
        $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
    }

    /**
     * Send access denied message
     */
    public function sendAccessDeniedMessage(User $user): void
    {
        $message = config('messages.access_denied');
        $keyboard = $this->keyboardService->getVerificationModeKeyboard();
        
        $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
    }

    /**
     * Send already attended message
     */
    public function sendAlreadyAttendedMessage(User $user, User $attendedUser): void
    {
        $message = config('messages.already_attended') . "\n\n";
        $message .= $this->getUserInfoMessage($attendedUser);
        
        if ($attendedUser->attended_at && $attendedUser->attendVerifiedBy) {
            $message .= "\n\n⏰ زمان احراز: " . $attendedUser->attended_at->format('Y-m-d H:i:s');
            $message .= "\n👤 احرازکننده: " . $attendedUser->attendVerifiedBy->full_name;
        }
        
        $keyboard = $this->keyboardService->getVerificationModeKeyboard();
        
        $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
    }

    /**
     * Send user info for verification
     */
    public function sendUserInfoForVerification(User $admin, User $targetUser): void
    {
        $message = config('messages.user_info') . "\n\n";
        $message .= $this->getUserInfoMessage($targetUser);
        
        $keyboard = $this->keyboardService->getAttendanceVerificationKeyboard($targetUser->id);
        
        $this->baleApi->sendMessage($admin->bale_chat_id, $message, $keyboard);
    }

    /**
     * Send attendance registered message
     */
    public function sendAttendanceRegisteredMessage(User $admin, User $targetUser): void
    {
        $message = "✅ احراز ورود با موفقیت انجام شد!\n\n";
        $message .= $this->getUserInfoMessage($targetUser);
        $message .= "\n\n⏰ زمان احراز: " . $this->formatPersianDateTime(now());
        $message .= "\n👤 احرازکننده: " . $admin->full_name;
        $message .= "\n\nبرای احراز شماره بعدی، شماره تماس یا کد ملی را وارد کنید:";
        
        $keyboard = $this->keyboardService->getVerificationModeKeyboard();
        
        $this->baleApi->sendMessage($admin->bale_chat_id, $message, $keyboard);
    }

    /**
     * Send role changed message
     */
    public function sendRoleChangedMessage(User $admin, User $targetUser, string $oldRole, string $newRole): void
    {
        $message = config('messages.role_changed') . "\n\n";
        $message .= "👤 کاربر: " . $targetUser->full_name . "\n";
        $message .= "🆔 آی‌دی: " . $targetUser->id . "\n";
        $message .= "🔄 نقش قدیم: " . $this->getRoleName($oldRole) . "\n";
        $message .= "🆕 نقش جدید: " . $this->getRoleName($newRole);
        
        $keyboard = $this->keyboardService->getAdminManagementKeyboard();
        
        $this->baleApi->sendMessage($admin->bale_chat_id, $message, $keyboard);
    }

    /**
     * Send system status message
     */
    public function sendSystemStatusMessage(User $user, array $stats): void
    {
        $message = config('messages.system_status') . "\n\n";
        $message .= str_replace('{count}', $stats['total_users'], config('messages.total_users')) . "\n";
        $message .= str_replace('{count}', $stats['registered_users'], config('messages.registered_users')) . "\n";
        $message .= str_replace('{count}', $stats['attended_users'], config('messages.attended_users'));
        
        $keyboard = $this->keyboardService->getKeyboardForUser($user);
        
        $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
    }

    /**
     * Send user data Excel export
     */
    public function sendUserDataExport(User $user, array $stats): void
    {
        try {
            // Get user data for export
            $userService = app(\App\Services\UserService::class);
            $users = $userService->getUsersForExcelExport();
            
            // Create Excel file
            $excelService = app(\App\Services\ExcelService::class);
            $filePath = $excelService->createUserDataExport($users);
            
            // Send Excel file
            $caption = "📊 گزارش کامل کاربران\n\n";
            $caption .= "📈 آمار کلی:\n";
            $caption .= "• کل کاربران: " . $stats['total_users'] . "\n";
            $caption .= "• کاربران ثبت‌نام شده: " . $stats['registered_users'] . "\n";
            $caption .= "• کاربران حاضر: " . $stats['attended_users'] . "\n";
            $caption .= "• سوپر ادمین‌ها: " . $stats['super_admins'] . "\n";
            $caption .= "• ادمین‌ها: " . $stats['admins'] . "\n\n";
            $caption .= "📁 فایل شامل اطلاعات کامل کاربران، زمان حضور، احرازکننده و گروه‌های عضو است.";
            
            $result = $this->baleApi->sendDocument($user->bale_chat_id, $filePath, $caption);
            
            if ($result['ok']) {
                Log::info('User data export sent successfully', [
                    'user_id' => $user->id,
                    'file_path' => $filePath,
                    'user_count' => count($users)
                ]);
            } else {
                Log::error('Failed to send user data export', [
                    'user_id' => $user->id,
                    'file_path' => $filePath,
                    'error' => $result['description'] ?? 'Unknown error'
                ]);
                
                // Send error message
                $this->baleApi->sendMessage($user->bale_chat_id, '❌ خطا در ارسال فایل Excel: ' . ($result['description'] ?? 'خطای نامشخص'));
            }
            
            // Clean up file
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            
        } catch (\Exception $e) {
            Log::error('Error creating user data export', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            
            $this->baleApi->sendMessage($user->bale_chat_id, '❌ خطا در ایجاد فایل Excel: ' . $e->getMessage());
        }
    }

    /**
     * Send admin list message
     */
    public function sendAdminListMessage(User $user, $admins): void
    {
        $message = config('messages.admin_list') . "\n\n";
        
        foreach ($admins as $admin) {
            $message .= "👤 " . $admin->full_name . "\n";
            $message .= "🆔 آی‌دی: " . $admin->id . "\n";
            $message .= "📱 شماره: " . ($admin->phone_number ?? 'ندارد') . "\n";
            $message .= "🔑 نقش: " . $this->getRoleName($admin->role) . "\n\n";
        }
        
        $keyboard = $this->keyboardService->getAdminManagementKeyboard();
        
        $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
    }

    /**
     * Get formatted event info message
     */
    private function getEventInfoMessage(): string
    {
        $eventConfig = config('bale.event');
        
        return str_replace(
            ['{location}', '{date}', '{time}', '{description}'],
            [
                $eventConfig['location'],
                $eventConfig['date'],
                $eventConfig['time'],
                $eventConfig['description']
            ],
            config('messages.event_info')
        );
    }

    /**
     * Get Google Maps link for event location
     */
    private function getGoogleMapsLink(): ?string
    {
        $eventConfig = config('bale.event');
        $latitude = $eventConfig['latitude'] ?? null;
        $longitude = $eventConfig['longitude'] ?? null;
        
        if ($latitude && $longitude) {
            // Create Google Maps link with coordinates
            return "https://www.google.com/maps?q={$latitude},{$longitude}";
        }
        
        return null;
    }

    /**
     * Get user info message
     */
    private function getUserInfoMessage(User $user): string
    {
        $message = "👤 نام: " . $user->full_name . "\n";
        $message .= "🆔 آی‌دی: " . $user->id . "\n";
        $message .= "📱 شماره: " . ($user->phone_number ?? 'ندارد') . "\n";
        $message .= "🆔 کد ملی: " . ($user->national_code ?? 'ندارد') . "\n";
        $message .= "🏙️ شهر: " . ($user->city ?? 'ندارد') . "\n";
        $message .= "🔑 نقش: " . $this->getRoleName($user->role) . "\n";
        $message .= "✅ مجوز ورود: " . ($user->event_access_granted ? 'دارد' : 'ندارد');
        
        return $message;
    }

    /**
     * Get role name in Persian
     */
    private function getRoleName(string $role): string
    {
        return match ($role) {
            'super_admin' => 'سوپر ادمین',
            'admin' => 'ادمین',
            'user' => 'کاربر عادی',
            default => 'نامشخص'
        };
    }

    /**
     * Format datetime to Persian (Shamsi) with Tehran timezone
     */
    private function formatPersianDateTime($datetime): string
    {
        if (!$datetime) {
            return '';
        }

        // Convert to Tehran timezone
        $tehranDateTime = $datetime->setTimezone('Asia/Tehran');
        
        // Convert to Persian date
        $jalali = Jalalian::fromCarbon($tehranDateTime);
        
        return $jalali->format('Y/m/d H:i:s');
    }
}
