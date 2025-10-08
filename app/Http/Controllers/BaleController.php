<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\BaleApiService;
use App\Services\GroupService;
use App\Services\MessageService;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class BaleController extends Controller
{
    private BaleApiService $baleApi;
    private UserService $userService;
    private GroupService $groupService;
    private MessageService $messageService;

    public function __construct(
        BaleApiService $baleApi,
        UserService $userService,
        GroupService $groupService,
        MessageService $messageService
    ) {
        $this->baleApi = $baleApi;
        $this->userService = $userService;
        $this->groupService = $groupService;
        $this->messageService = $messageService;
    }

    /**
     * Handle webhook from Bale
     */
    public function webhook(Request $request)
    {
        $update = $request->all();
        
        Log::info('Webhook received', $update);
        
        try {
            if (isset($update['message'])) {
                $this->handleMessage($update['message']);
            }
            
            if (isset($update['callback_query'])) {
                $this->handleCallbackQuery($update['callback_query']);
            }
            
            return response('OK', 200);
        } catch (\Exception $e) {
            Log::error('Webhook processing error', [
                'error' => $e->getMessage(),
                'update' => $update
            ]);
            
            return response('Error', 500);
        }
    }

    /**
     * Handle incoming message
     */
    private function handleMessage(array $message): void
    {
        $chatId = $message['chat']['id'];
        $from = $message['from'] ?? null;
        
        if (!$from) {
            return;
        }
        
        // Handle new chat members (group management)
        if (isset($message['new_chat_members'])) {
            $this->groupService->handleNewChatMember($chatId, $message['new_chat_members']);
            return;
        }
        
        // Handle left chat member
        if (isset($message['left_chat_member'])) {
            $this->groupService->handleLeftChatMember($chatId, $message['left_chat_member']);
            return;
        }
        
        // Handle contact sharing
        if (isset($message['contact'])) {
            $this->handleContactMessage($message);
            return;
        }
        
        // Handle text messages
        if (isset($message['text'])) {
            $this->handleTextMessage($message);
        }
    }

    /**
     * Handle contact message
     */
    private function handleContactMessage(array $message): void
    {
        $chatId = $message['chat']['id'];
        $from = $message['from'];
        $contact = $message['contact'];
        
        $user = $this->userService->findOrCreateByBaleChatId($from['id'], $from);
        
        // Update user with contact info
        $phoneNumber = $this->userService->normalizePhoneNumber($contact['phone_number']);
        $this->userService->updatePhoneNumber($user, $phoneNumber);
        
        // Check if user has access
        if ($user->event_access_granted) {
            $this->messageService->sendWelcomeMessage($user);
        } else {
            $this->messageService->sendNotRegisteredMessage($user);
        }
    }

    /**
     * Handle text message
     */
    private function handleTextMessage(array $message): void
    {
        $chatId = $message['chat']['id'];
        $from = $message['from'];
        $text = $message['text'];
        
        $user = $this->userService->findOrCreateByBaleChatId($from['id'], $from);
        
        // Handle commands
        if (str_starts_with($text, '/')) {
            $this->handleCommand($user, $text);
            return;
        }
        
        // Handle button clicks
        $this->handleButtonClick($user, $text);
    }

    /**
     * Handle commands
     */
    private function handleCommand(User $user, string $command): void
    {
        switch ($command) {
            case '/start':
                $this->handleStartCommand($user);
                break;
            default:
                // Unknown command
                break;
        }
    }

    /**
     * Handle start command
     */
    private function handleStartCommand(User $user): void
    {
        if ($user->phone_number) {
            // User already has phone number
            if ($user->event_access_granted) {
                $this->messageService->sendWelcomeMessage($user);
            } else {
                $this->messageService->sendNotRegisteredMessage($user);
            }
        } else {
            // Request phone number
            $this->messageService->sendPhoneRequestMessage($user);
        }
    }

    /**
     * Handle button clicks
     */
    private function handleButtonClick(User $user, string $text): void
    {
        switch ($text) {
            case '📊 آپلود Excel آپدیت':
                if ($user->isSuperAdmin()) {
                    $this->messageService->sendExcelConfirmationMessage($user);
                }
                break;
                
            case '👥 مدیریت ادمین':
                if ($user->isSuperAdmin()) {
                    $this->baleApi->sendMessage($user->bale_chat_id, 'مدیریت ادمین‌ها', $this->getAdminManagementKeyboard());
                }
                break;
                
            case '📈 وضعیت کل':
                if ($user->isSuperAdmin()) {
                    $stats = $this->userService->getSystemStats();
                    $this->messageService->sendSystemStatusMessage($user, $stats);
                }
                break;
                
            case '✅ احراز ورود':
                if ($user->isAdmin()) {
                    $this->messageService->sendVerificationModeMessage($user);
                }
                break;
                
            case '🔄 بررسی مجدد':
                $this->handleStartCommand($user);
                break;
                
            case '🏠 برگشت به خانه':
                $this->baleApi->sendMessage($user->bale_chat_id, 'بازگشت به منوی اصلی', $this->getKeyboardForUser($user));
                break;
                
            case '✅ بله، آپدیت کن':
                if ($user->isSuperAdmin()) {
                    // This will be handled by file upload
                    $this->baleApi->sendMessage($user->bale_chat_id, 'لطفاً فایل Excel را ارسال کنید');
                }
                break;
                
            case '❌ لغو':
                $this->baleApi->sendMessage($user->bale_chat_id, 'عملیات لغو شد', $this->getKeyboardForUser($user));
                break;
                
            case '👥 لیست ادمین‌ها':
                if ($user->isSuperAdmin()) {
                    $admins = $this->userService->getAdminUsers();
                    $this->messageService->sendAdminListMessage($user, $admins);
                }
                break;
                
            case '🔄 تغییر نقش':
                if ($user->isSuperAdmin()) {
                    $this->baleApi->sendMessage($user->bale_chat_id, 'آی‌دی کاربر را وارد کنید:');
                }
                break;
                
            case '📞 احراز مخاطب':
                if ($user->isAdmin()) {
                    $this->messageService->sendEnterPhoneOrNationalMessage($user);
                }
                break;
                
            default:
                // Handle phone number or national code input
                if ($user->isAdmin()) {
                    $this->handleVerificationInput($user, $text);
                }
                break;
        }
    }

    /**
     * Handle verification input (phone or national code)
     */
    private function handleVerificationInput(User $user, string $input): void
    {
        $input = trim($input);
        
        // Check if it's a phone number
        if ($this->userService->validatePhoneNumber($input)) {
            $phoneNumber = $this->userService->normalizePhoneNumber($input);
            $targetUser = $this->userService->findByPhoneNumber($phoneNumber);
        }
        // Check if it's a national code
        elseif ($this->userService->validateNationalCode($input)) {
            $targetUser = $this->userService->findByNationalCode($input);
        }
        else {
            $this->messageService->sendInvalidFormatMessage($user);
            return;
        }
        
        if (!$targetUser) {
            $this->messageService->sendUserNotFoundMessage($user);
            return;
        }
        
        if (!$targetUser->event_access_granted) {
            $this->messageService->sendAccessDeniedMessage($user);
            return;
        }
        
        if ($targetUser->attended_at) {
            $this->messageService->sendAlreadyAttendedMessage($user, $targetUser);
            return;
        }
        
        $this->messageService->sendUserInfoForVerification($user, $targetUser);
    }

    /**
     * Handle callback query
     */
    private function handleCallbackQuery(array $callbackQuery): void
    {
        $callbackQueryId = $callbackQuery['id'];
        $from = $callbackQuery['from'];
        $data = $callbackQuery['data'] ?? '';
        
        $user = $this->userService->findOrCreateByBaleChatId($from['id'], $from);
        
        // Answer callback query first
        $this->baleApi->answerCallbackQuery($callbackQueryId);
        
        if (str_starts_with($data, 'role_')) {
            $this->handleRoleChangeCallback($user, $data);
        } elseif (str_starts_with($data, 'confirm_attendance_')) {
            $this->handleConfirmAttendanceCallback($user, $data);
        } elseif (str_starts_with($data, 'cancel_attendance_')) {
            $this->handleCancelAttendanceCallback($user, $data);
        }
    }

    /**
     * Handle role change callback
     */
    private function handleRoleChangeCallback(User $user, string $data): void
    {
        if (!$user->isSuperAdmin()) {
            return;
        }
        
        $parts = explode('_', $data);
        $newRole = $parts[1] . '_' . $parts[2]; // admin or super_admin
        $targetUserId = $parts[3];
        
        $targetUser = User::find($targetUserId);
        if (!$targetUser) {
            return;
        }
        
        $oldRole = $targetUser->role;
        $this->userService->changeRole($targetUser, $newRole);
        
        $this->messageService->sendRoleChangedMessage($user, $targetUser, $oldRole, $newRole);
    }

    /**
     * Handle confirm attendance callback
     */
    private function handleConfirmAttendanceCallback(User $user, string $data): void
    {
        if (!$user->isAdmin()) {
            return;
        }
        
        $targetUserId = str_replace('confirm_attendance_', '', $data);
        $targetUser = User::find($targetUserId);
        
        if (!$targetUser) {
            return;
        }
        
        $this->userService->markAsAttended($targetUser, $user);
        $this->messageService->sendAttendanceRegisteredMessage($user, $targetUser);
    }

    /**
     * Handle cancel attendance callback
     */
    private function handleCancelAttendanceCallback(User $user, string $data): void
    {
        $this->baleApi->sendMessage($user->bale_chat_id, 'عملیات لغو شد', $this->getVerificationModeKeyboard());
    }

    /**
     * Get keyboard for user based on role
     */
    private function getKeyboardForUser(User $user): array
    {
        if ($user->isSuperAdmin()) {
            return [
                'keyboard' => [
                    [
                        ['text' => '📊 آپلود Excel آپدیت'],
                        ['text' => '👥 مدیریت ادمین']
                    ],
                    [
                        ['text' => '📈 وضعیت کل'],
                        ['text' => '✅ احراز ورود']
                    ]
                ],
                'resize_keyboard' => true
            ];
        } elseif ($user->isAdmin()) {
            return [
                'keyboard' => [
                    [
                        ['text' => '✅ احراز ورود']
                    ]
                ],
                'resize_keyboard' => true
            ];
        } else {
            return [
                'keyboard' => [
                    [
                        ['text' => '🔄 بررسی مجدد']
                    ]
                ],
                'resize_keyboard' => true
            ];
        }
    }

    /**
     * Get admin management keyboard
     */
    private function getAdminManagementKeyboard(): array
    {
        return [
            'keyboard' => [
                [
                    ['text' => '👥 لیست ادمین‌ها'],
                    ['text' => '🔄 تغییر نقش']
                ],
                [
                    ['text' => '🏠 برگشت به خانه']
                ]
            ],
            'resize_keyboard' => true
        ];
    }

    /**
     * Get verification mode keyboard
     */
    private function getVerificationModeKeyboard(): array
    {
        return [
            'keyboard' => [
                [
                    ['text' => '📞 احراز مخاطب']
                ],
                [
                    ['text' => '🏠 برگشت به خانه']
                ]
            ],
            'resize_keyboard' => true
        ];
    }
}
