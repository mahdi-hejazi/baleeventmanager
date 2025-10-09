<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\BaleApiService;
use App\Services\GroupService;
use App\Services\KeyboardService;
use App\Services\MessageService;
use App\Services\SessionService;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Morilog\Jalali\Jalalian;

class BaleController extends Controller
{
    private BaleApiService $baleApi;
    private UserService $userService;
    private GroupService $groupService;
    private MessageService $messageService;
    private SessionService $sessionService;

    public function __construct(
        BaleApiService $baleApi,
        UserService $userService,
        GroupService $groupService,
        MessageService $messageService,
        SessionService $sessionService
    ) {
        $this->baleApi = $baleApi;
        $this->userService = $userService;
        $this->groupService = $groupService;
        $this->messageService = $messageService;
        $this->sessionService = $sessionService;
    }

    /**
     * Handle webhook from Bale
     */
    public function webhook(Request $request)
    {
        $update = $request->all();
        
        Log::info('Webhook received', [
            'update_id' => $update['update_id'] ?? 'unknown',
            'message_type' => isset($update['message']) ? 'message' : (isset($update['callback_query']) ? 'callback_query' : 'other'),
            'chat_id' => $update['message']['chat']['id'] ?? $update['callback_query']['message']['chat']['id'] ?? 'unknown'
        ]);
        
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
        
        // Log full message for debugging
        Log::info('Message received', [
            'chat_id' => $chatId,
            'message_type' => 'message',
            'has_from' => !is_null($from),
            'has_new_chat_members' => isset($message['new_chat_members']),
            'has_left_chat_member' => isset($message['left_chat_member']),
            'has_my_chat_member' => isset($message['my_chat_member']),
            'has_chat_member' => isset($message['chat_member']),
            'has_contact' => isset($message['contact']),
            'has_document' => isset($message['document']),
            'has_text' => isset($message['text']),
            'message_keys' => array_keys($message)
        ]);
        
        if (!$from) {
            Log::warning('Message without from field', ['message' => $message]);
            return;
        }
        
        // Handle new chat members (group management)
        if (isset($message['new_chat_members'])) {
            Log::info('Processing new chat members', [
                'chat_id' => $chatId,
                'members_count' => count($message['new_chat_members']),
                'members' => $message['new_chat_members']
            ]);
            
            foreach ($message['new_chat_members'] as $member) {
                $this->groupService->handleNewChatMember($chatId, $member);
            }
            return;
        }
        
        // Handle my_chat_member (when bot is added to group)
        if (isset($message['my_chat_member'])) {
            Log::info('Processing my_chat_member', [
                'chat_id' => $chatId,
                'my_chat_member' => $message['my_chat_member']
            ]);
            
            $memberData = $message['my_chat_member'];
            if ($memberData['new_chat_member']['status'] === 'member') {
                // Bot was added to group
                $this->groupService->handleNewChatMember($chatId, $memberData['new_chat_member']);
            }
            return;
        }
        
        // Handle chat_member (when any member status changes)
        if (isset($message['chat_member'])) {
            Log::info('Processing chat_member', [
                'chat_id' => $chatId,
                'chat_member' => $message['chat_member']
            ]);
            
            $memberData = $message['chat_member'];
            $oldStatus = $memberData['old_chat_member']['status'] ?? null;
            $newStatus = $memberData['new_chat_member']['status'] ?? null;
            
            if ($oldStatus !== 'member' && $newStatus === 'member') {
                // User joined the group
                $this->groupService->handleNewChatMember($chatId, $memberData['new_chat_member']);
            } elseif ($oldStatus === 'member' && $newStatus !== 'member') {
                // User left or was banned
                $this->groupService->handleLeftChatMember($chatId, $memberData['new_chat_member']);
            }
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
        
        // Handle document uploads (Excel files)
        if (isset($message['document'])) {
            $this->handleDocumentMessage($message);
            return;
        }
        
        // Handle text messages
        if (isset($message['text'])) {
            $this->handleTextMessage($message);
        }
    }

    /**
     * Handle document message (Excel upload)
     */
    private function handleDocumentMessage(array $message): void
    {
        $chatId = $message['chat']['id'];
        $from = $message['from'];
        $document = $message['document'];
        $chatType = $message['chat']['type'] ?? 'private';
        
        // Ignore document messages from groups - only handle private messages
        if ($chatType !== 'private') {
            Log::info('Ignoring group document message', [
                'chat_id' => $chatId,
                'chat_type' => $chatType,
                'from_user_id' => $from['id'] ?? 'unknown',
                'file_name' => $document['file_name'] ?? 'unknown'
            ]);
            return;
        }
        
        // Try to find user, but don't create automatically
        $user = $this->userService->findByBaleChatId($from['id']);
        
        if (!$user) {
            $this->sendPhoneRequestForNewUser($from['id'], $from);
            return;
        }
        
        // Check if user is in Excel upload mode
        $currentState = $this->sessionService->getState($user);
        
        Log::info('Document message received', [
            'user_id' => $user->id,
            'current_state' => $currentState,
            'file_name' => $document['file_name'] ?? 'unknown',
            'file_id' => $document['file_id'] ?? 'unknown'
        ]);
        
        if ($currentState !== SessionService::STATE_EXCEL_UPLOAD_MODE) {
            Log::info('Excel upload denied - user not in upload mode', [
                'user_id' => $user->id,
                'current_state' => $currentState
            ]);
            $this->baleApi->sendMessage($user->bale_chat_id, 'لطفاً ابتدا از منوی اصلی دکمه "📊 آپلود Excel آپدیت" را انتخاب کنید.');
            return;
        }
        
        // Check if user is super admin
        if (!$user->isSuperAdmin()) {
            Log::info('Excel upload denied - user not super admin', [
                'user_id' => $user->id,
                'user_role' => $user->role
            ]);
            $this->baleApi->sendMessage($user->bale_chat_id, 'شما دسترسی لازم برای آپلود Excel ندارید.');
            return;
        }
        
        // Check file type
        $fileName = $document['file_name'] ?? '';
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        Log::info('Excel file upload started', [
            'user_id' => $user->id,
            'file_name' => $fileName,
            'file_extension' => $fileExtension,
            'file_size' => $document['file_size'] ?? 'unknown'
        ]);
        
        if (!in_array($fileExtension, ['xlsx', 'xls'])) {
            Log::info('Excel upload denied - invalid file type', [
                'user_id' => $user->id,
                'file_name' => $fileName,
                'file_extension' => $fileExtension
            ]);
            $this->baleApi->sendMessage($user->bale_chat_id, 'لطفاً فایل Excel (.xlsx یا .xls) ارسال کنید.');
            return;
        }
        
        try {
            // Download file
            $fileId = $document['file_id'];
            
            Log::info('Starting Excel file processing', [
                'user_id' => $user->id,
                'file_id' => $fileId,
                'file_name' => $fileName,
                'file_size' => $document['file_size'] ?? 'unknown'
            ]);
            
            $filePath = $this->downloadFile($fileId, $fileName);
            
            // Validate Excel file
            Log::info('Starting Excel file validation', [
                'user_id' => $user->id,
                'file_path' => $filePath,
                'file_name' => $fileName
            ]);
            
            $excelService = app(\App\Services\ExcelService::class);
            $validationErrors = $excelService->validateExcelFile($filePath);
            
            if (!empty($validationErrors)) {
                Log::info('Excel file validation failed', [
                    'user_id' => $user->id,
                    'file_name' => $fileName,
                    'error_count' => count($validationErrors),
                    'errors' => $validationErrors
                ]);
                
                // Send detailed error report to user
                $excelService->sendErrorReportToUser($user, $validationErrors, $fileName);
                
                // Clean up file
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
                return;
            }
            
            Log::info('Excel file validation successful', [
                'user_id' => $user->id,
                'file_name' => $fileName,
                'file_path' => $filePath
            ]);
            
            // Store file path in session and ask for confirmation
            $this->sessionService->setData($user, 'excel_file_path', $filePath);
            $this->sessionService->setData($user, 'excel_file_name', $fileName);
            $this->sessionService->setState($user, SessionService::STATE_WAITING_EXCEL_CONFIRMATION);
            
            $message = "✅ فایل Excel با موفقیت دریافت و اعتبارسنجی شد.\n\n";
            $message .= "📁 نام فایل: " . $fileName . "\n";
            $message .= "📊 فایل آماده پردازش است.\n\n";
            $message .= "آیا می‌خواهید اطلاعات کاربران را بروزرسانی کنید؟\n\n";
            $message .= "⚠️ توجه: این عملیات ممکن است کاربران جدید اضافه کند یا اجازه ورود کاربران موجود را تغییر دهد.";
            $keyboard = app(KeyboardService::class)->getExcelConfirmationKeyboard();
            $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
            
        } catch (\Exception $e) {
            Log::error('Excel upload error', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'file_id' => $fileId ?? 'unknown',
                'file_name' => $fileName ?? 'unknown'
            ]);
            
            $this->baleApi->sendMessage($user->bale_chat_id, '❌ خطا در پردازش فایل: ' . $e->getMessage());
        }
    }

    /**
     * Download file from Bale
     */
    private function downloadFile(string $fileId, string $fileName): string
    {
        // Get file info
        Log::info('Requesting file info from Bale API', [
            'file_id' => $fileId,
            'file_name' => $fileName
        ]);
        
        $fileInfo = $this->baleApi->getFile($fileId);
        
        Log::info('File info received from Bale API', [
            'file_id' => $fileId,
            'file_info' => $fileInfo
        ]);
        
        // Use file_id as file_path if file_path is not available
        $baleFilePath = $fileInfo['result']['file_path'] ?? $fileId;
        
        if (!$fileInfo || !$baleFilePath) {
            Log::error('Invalid file info from Bale API', [
                'file_id' => $fileId,
                'file_info' => $fileInfo
            ]);
            throw new \Exception('خطا در دریافت فایل');
        }
        
        // Create storage directory if not exists
        $storageDir = storage_path('app/temp');
        if (!file_exists($storageDir)) {
            mkdir($storageDir, 0755, true);
        }
        
        // Generate unique filename
        $extension = pathinfo($fileName, PATHINFO_EXTENSION);
        $uniqueFileName = uniqid() . '_' . time() . '.' . $extension;
        $localFilePath = $storageDir . '/' . $uniqueFileName;
        
        // Construct proper Bale file URL
        $botToken = config('bale.bot_token');
        $fileUrl = "https://tapi.bale.ai/file/bot{$botToken}/{$baleFilePath}";
        
        // Log the file URL for debugging (without sensitive data)
        Log::info('Starting file download from Bale', [
            'file_id' => $fileId,
            'file_name' => $fileName,
            'file_url' => $fileUrl,
            'bale_file_path' => $baleFilePath,
            'local_file_path' => $localFilePath,
            'bot_token_preview' => substr($botToken, 0, 10) . '...' // Show only first 10 chars for security
        ]);
        
        // Download file using cURL with proper SSL handling
        $sslConfig = config('ssl');
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $fileUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        // Apply SSL configuration
        foreach ($sslConfig['curl_options'] as $option => $value) {
            curl_setopt($ch, $option, $value);
        }
        
        $fileContent = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($fileContent === false || $httpCode !== 200) {
            Log::error('Failed to download file from Bale', [
                'file_id' => $fileId,
                'file_url' => $fileUrl,
                'http_code' => $httpCode,
                'curl_error' => $curlError,
                'file_name' => $fileName,
                'bale_file_path' => $baleFilePath,
                'local_file_path' => $localFilePath
            ]);
            throw new \Exception('خطا در دانلود فایل: ' . ($curlError ?: "HTTP Code: {$httpCode}"));
        }
        
        file_put_contents($localFilePath, $fileContent);
        
        Log::info('File downloaded successfully', [
            'file_id' => $fileId,
            'file_url' => $fileUrl,
            'file_name' => $fileName,
            'local_file_path' => $localFilePath,
            'bale_file_path' => $baleFilePath,
            'file_size' => strlen($fileContent)
        ]);
        
        return $localFilePath;
    }

    /**
     * Handle contact message
     */
    private function handleContactMessage(array $message): void
    {
        $chatId = $message['chat']['id'];
        $from = $message['from'];
        $contact = $message['contact'];
        $chatType = $message['chat']['type'] ?? 'private';
        
        // Ignore contact messages from groups - only handle private messages
        if ($chatType !== 'private') {
            Log::info('Ignoring group contact message', [
                'chat_id' => $chatId,
                'chat_type' => $chatType,
                'from_user_id' => $from['id'] ?? 'unknown'
            ]);
            return;
        }
        
        // Create or update user based on phone number
        $phoneNumber = $this->userService->normalizePhoneNumber($contact['phone_number']);
        $user = $this->userService->createOrUpdateUserByPhoneNumber($phoneNumber, $from['id'], $from);
        
        // Check if user has access or is admin
        if ($user->event_access_granted || $user->isAdmin()) {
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
        $chatType = $message['chat']['type'] ?? 'private';
        
        // Ignore messages from groups - only handle private messages
        if ($chatType !== 'private') {
            Log::info('Ignoring group message', [
                'chat_id' => $chatId,
                'chat_type' => $chatType,
                'from_user_id' => $from['id'] ?? 'unknown',
                'text' => $text
            ]);
            return;
        }
        
        // Try to find user, but don't create automatically
        $user = $this->userService->findByBaleChatId($from['id']);
        
        // Handle commands
        if (str_starts_with($text, '/')) {
            if ($user) {
                $this->handleCommand($user, $text);
            } else {
                // User doesn't exist, send phone request message
                $this->sendPhoneRequestForNewUser($from['id'], $from);
            }
            return;
        }
        
        // If user doesn't exist, send phone request message
        if (!$user) {
            $this->sendPhoneRequestForNewUser($from['id'], $from);
            return;
        }
        
        // Handle session-based conversation flow
        $currentState = $this->sessionService->getState($user);
        
        if ($currentState && $currentState !== SessionService::STATE_IDLE) {
            // User is in an active session, handle input based on current state
            $this->handleSessionBasedInput($user, $text, $currentState);
            return;
        }
        
        // User is in idle state, handle as button click or regular input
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
            case '/home':
                $this->handleHomeCommand($user);
                break;
            default:
                // Unknown command
                break;
        }
    }

    /**
     * Handle home command - reset to initial state
     */
    private function handleHomeCommand(User $user): void
    {
        // Clean up Excel file if exists
        $filePath = $this->sessionService->getData($user, 'excel_file_path');
        if ($filePath && file_exists($filePath)) {
            unlink($filePath);
        }
        
        // Clear any active session
        $this->sessionService->clearSession($user);
        
        // Send appropriate message based on user role and status
        if ($user->phone_number) {
            if ($user->event_access_granted || $user->isAdmin()) {
                $this->messageService->sendWelcomeMessage($user);
            } else {
                $this->messageService->sendNotRegisteredMessage($user);
            }
        } else {
            $this->messageService->sendPhoneRequestMessage($user);
        }
    }

    /**
     * Handle start command
     */
    private function handleStartCommand(User $user): void
    {
        if ($user->phone_number) {
            // User already has phone number
            if ($user->event_access_granted || $user->isAdmin()) {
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
     * Send phone request message to new user who doesn't exist in database
     */
    private function sendPhoneRequestForNewUser(int $baleChatId, array $userData): void
    {
        $message = "👋 سلام! به ربات مدیریت دسترسی رویداد خوش آمدید.\n\n";
        $message .= "برای استفاده از ربات، لطفاً شماره تماس خود را به اشتراک بگذارید.\n\n";
        $message .= "📱 برای اشتراک‌گذاری شماره تماس، روی دکمه '📞 اشتراک‌گذاری شماره تماس' کلیک کنید.";
        
        $keyboard = [
            'keyboard' => [
                [
                    [
                        'text' => '📞 اشتراک‌گذاری شماره تماس',
                        'request_contact' => true
                    ]
                ]
            ],
            'resize_keyboard' => true,
            'one_time_keyboard' => true
        ];
        
        $this->baleApi->sendMessage($baleChatId, $message, $keyboard);
    }

    /**
     * Handle button clicks
     */
    private function handleButtonClick(User $user, string $text): void
    {
        switch ($text) {
                
            case '👥 مدیریت ادمین':
                if ($user->isSuperAdmin()) {
                    $keyboardService = app(KeyboardService::class);
                    $this->baleApi->sendMessage($user->bale_chat_id, 'مدیریت ادمین‌ها', $keyboardService->getAdminManagementKeyboard());
                }
                break;
                
            case '📈 وضعیت کل':
                if ($user->isSuperAdmin()) {
                    $stats = $this->userService->getSystemStats();
                    $this->messageService->sendUserDataExport($user, $stats);
                }
                break;
                
            case '📋 خروجی Excel':
                if ($user->isSuperAdmin()) {
                    $this->handleExcelExport($user);
                }
                break;
                
            case '✅ احراز ورود':
                if ($user->isAdmin()) {
                    $this->sessionService->setState($user, SessionService::STATE_VERIFICATION_MODE);
                    $message = "برای احراز شماره تماس را وارد کنید.";
                    $keyboard = app(KeyboardService::class)->getVerificationModeKeyboard();
                    $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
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
                    $this->sessionService->setState($user, SessionService::STATE_ROLE_CHANGE_MODE);
                    $message = "شماره تماس بده.";
                    $keyboard = app(KeyboardService::class)->getRoleChangeModeKeyboard();
                    $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
                }
                break;
                
            case '📊 آپلود Excel آپدیت':
                if ($user->isSuperAdmin()) {
                    $this->sessionService->setState($user, SessionService::STATE_EXCEL_UPLOAD_MODE);
                    $message = "لطفاً فایل Excel را ارسال کنید.";
                    $keyboard = app(KeyboardService::class)->getExcelUploadModeKeyboard();
                    $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
                }
                break;
                
            default:
                // Unknown button or text input in idle state
                $this->baleApi->sendMessage($user->bale_chat_id, 'دستور نامعتبر است. لطفاً از دکمه‌ها استفاده کنید.');
                break;
        }
    }

    /**
     * Handle session-based input
     */
    private function handleSessionBasedInput(User $user, string $input, string $currentState): void
    {
        // Handle back button for all states
        if ($input === '🔙 بازگشت' || $input === 'بازگشت') {
            $this->handleBackButton($user, $currentState);
            return;
        }

        switch ($currentState) {
            case SessionService::STATE_VERIFICATION_MODE:
                $this->handleVerificationInput($user, $input);
                break;
                
            case SessionService::STATE_ROLE_CHANGE_MODE:
                $this->handleRoleChangeInput($user, $input);
                break;
                
            case SessionService::STATE_EXCEL_UPLOAD_MODE:
                $this->handleExcelUploadInput($user, $input);
                break;
                
            case SessionService::STATE_WAITING_EXCEL_CONFIRMATION:
                $this->handleExcelConfirmationInput($user, $input);
                break;
                
            default:
                // Unknown state, clear session and send home message
                $this->sessionService->clearSession($user);
                $this->baleApi->sendMessage($user->bale_chat_id, 'وضعیت نامعتبر. به صفحه اصلی بازگشتید.', $this->getKeyboardForUser($user));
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
            $message = "❌ فرمت شماره تماس یا کد ملی نامعتبر است.\n\n";
            $message .= "لطفاً شماره تماس (09xxxxxxxxx) یا کد ملی (10 رقم) وارد کنید.\n\n";
            $message .= "برای خروج از حالت احراز 'بازگشت' را تایپ کنید یا دکمه 🔙 بازگشت را بزنید.";
            $keyboard = app(KeyboardService::class)->getVerificationModeKeyboard();
            $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
            return;
        }
        
        if (!$targetUser) {
            $message = "❌ کاربر با این شماره یا کد ملی یافت نشد.\n\n";
            $message .= "لطفاً شماره تماس یا کد ملی صحیح وارد کنید.\n\n";
            $message .= "برای خروج از حالت احراز 'بازگشت' را تایپ کنید یا دکمه 🔙 بازگشت را بزنید.";
            $keyboard = app(KeyboardService::class)->getVerificationModeKeyboard();
            $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
            return;
        }
        
        if (!$targetUser->event_access_granted) {
            $message = "❌ کاربر اجازه ورود به رویداد را ندارد.\n\n";
            $message .= $this->getUserInfoMessage($targetUser);
            $message .= "\n\nبرای احراز شماره بعدی، شماره تماس یا کد ملی را وارد کنید:";
            $keyboard = app(KeyboardService::class)->getVerificationModeKeyboard();
            $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
            return;
        }
        
        if ($targetUser->attended_at) {
            $message = "⚠️ کاربر قبلاً وارد شده است.\n\n";
            $message .= $this->getUserInfoMessage($targetUser);
            
            if ($targetUser->attended_at && $targetUser->attendVerifiedBy) {
                $message .= "\n\n⏰ زمان احراز: " . $this->formatPersianDateTime($targetUser->attended_at);
                $message .= "\n👤 احرازکننده: " . $targetUser->attendVerifiedBy->full_name;
            }
            
            $message .= "\n\nبرای احراز شماره بعدی، شماره تماس یا کد ملی را وارد کنید:";
            $keyboard = app(KeyboardService::class)->getVerificationModeKeyboard();
            $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
            return;
        }
        
        // User found, has access, and hasn't attended yet
        $message = $this->getUserInfoMessage($targetUser);
        $keyboard = app(KeyboardService::class)->getUserVerificationKeyboard($targetUser->id);
        $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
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
     * Handle role change input
     */
    private function handleRoleChangeInput(User $user, string $input): void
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
            $message = "لطفاً فرمت شماره تماس وارد کنید.\n\n";
            $message .= "برای خروج از حالت تغییر نقش 'بازگشت' را تایپ کنید یا دکمه 🔙 بازگشت را بزنید.";
            $keyboard = app(KeyboardService::class)->getRoleChangeModeKeyboard();
            $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
            return;
        }
        
        if (!$targetUser) {
            $message = "کاربر وجود ندارد.\n\n";
            $message .= "برای خروج از حالت تغییر نقش 'بازگشت' را تایپ کنید یا دکمه 🔙 بازگشت را بزنید.";
            $keyboard = app(KeyboardService::class)->getRoleChangeModeKeyboard();
            $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
            return;
        }
        
        // Store target user in session and show role selection
        $this->sessionService->setData($user, 'target_user_id', $targetUser->id);
        
        $message = "👤 نام: " . $targetUser->full_name . "\n";
        $message .= "🆔 آی‌دی: " . $targetUser->id . "\n";
        $message .= "📱 شماره: " . ($targetUser->phone_number ?? 'ندارد') . "\n";
        $message .= "🔑 نقش فعلی: " . $this->getRoleName($targetUser->role) . "\n\n";
        $message .= "لطفاً نقش جدید را انتخاب کنید:";
        
        $keyboard = app(KeyboardService::class)->getRoleSelectionKeyboard($targetUser->id);
        $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
    }

    /**
     * Handle Excel upload input
     */
    private function handleExcelUploadInput(User $user, string $input): void
    {
        // This will be handled by file upload, not text input
        $message = "لطفاً فایل Excel را ارسال کنید.\n\n";
        $message .= "برای خروج از حالت آپلود Excel 'بازگشت' را تایپ کنید یا دکمه 🔙 بازگشت را بزنید.";
        $keyboard = app(KeyboardService::class)->getExcelUploadModeKeyboard();
        $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
    }

    /**
     * Handle Excel confirmation input
     */
    private function handleExcelConfirmationInput(User $user, string $input): void
    {
        if ($input === '✅ بله، آپدیت کن') {
            // Get file path from session
            $filePath = $this->sessionService->getData($user, 'excel_file_path');
            $fileName = $this->sessionService->getData($user, 'excel_file_name', 'نامشخص');
            
            if (!$filePath || !file_exists($filePath)) {
                $this->sessionService->clearSession($user);
                $this->baleApi->sendMessage($user->bale_chat_id, '❌ فایل Excel یافت نشد. لطفاً دوباره تلاش کنید.', $this->getKeyboardForUser($user));
                return;
            }
            
            // Send processing message
            $this->baleApi->sendMessage($user->bale_chat_id, "⏳ در حال پردازش فایل Excel...\n📁 فایل: " . $fileName);
            
            try {
                // Process Excel file
                Log::info('Starting Excel file processing', [
                    'user_id' => $user->id,
                    'file_path' => $filePath,
                    'file_name' => $fileName
                ]);
                
                $excelService = app(\App\Services\ExcelService::class);
                $results = $excelService->processExcelFile($filePath, $user);
                
                Log::info('Excel file processing completed', [
                    'user_id' => $user->id,
                    'file_name' => $fileName,
                    'results' => $results
                ]);
                
                // Clean up file
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
                
                // Clear session
                $this->sessionService->clearSession($user);
                
                // Send results
                $message = "✅ پردازش فایل Excel تکمیل شد!\n\n";
                $message .= "📁 فایل: " . $fileName . "\n";
                $message .= "📊 آمار:\n";
                $message .= "• کل رکوردها: " . $results['total_records'] . "\n";
                $message .= "• پردازش شده: " . $results['processed'] . "\n";
                $message .= "• ایجاد شده: " . $results['created'] . "\n";
                $message .= "• بروزرسانی شده: " . $results['updated'] . "\n";
                
                if (!empty($results['errors'])) {
                    $message .= "\n⚠️ خطاها (" . count($results['errors']) . "):\n";
                    foreach (array_slice($results['errors'], 0, 5) as $error) {
                        $message .= "• " . $error . "\n";
                    }
                    if (count($results['errors']) > 5) {
                        $message .= "... و " . (count($results['errors']) - 5) . " خطای دیگر\n";
                    }
                    
                    // Send detailed error report as a separate message
                    $excelService->sendErrorReportToUser($user, $results['errors'], $fileName);
                }
                
                $message .= "\n🎉 عملیات با موفقیت انجام شد!";
                $this->baleApi->sendMessage($user->bale_chat_id, $message, $this->getKeyboardForUser($user));
                
            } catch (\Exception $e) {
                Log::error('Excel file processing failed', [
                    'user_id' => $user->id,
                    'file_name' => $fileName,
                    'file_path' => $filePath,
                    'error' => $e->getMessage()
                ]);
                
                // Clean up file
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
                
                $this->sessionService->clearSession($user);
                $this->baleApi->sendMessage($user->bale_chat_id, '❌ خطا در پردازش فایل: ' . $e->getMessage(), $this->getKeyboardForUser($user));
            }
            
        } elseif ($input === '❌ لغو') {
            // Get file path from session and clean up
            $filePath = $this->sessionService->getData($user, 'excel_file_path');
            $fileName = $this->sessionService->getData($user, 'excel_file_name', 'نامشخص');
            
            Log::info('Excel upload cancelled by user', [
                'user_id' => $user->id,
                'file_name' => $fileName,
                'file_path' => $filePath
            ]);
            
            if ($filePath && file_exists($filePath)) {
                unlink($filePath);
            }
            
            $this->sessionService->clearSession($user);
            $this->baleApi->sendMessage($user->bale_chat_id, "❌ آپلود Excel لغو شد\n📁 فایل: " . $fileName, $this->getKeyboardForUser($user));
        } else {
            $fileName = $this->sessionService->getData($user, 'excel_file_name', 'نامشخص');
            $message = "📁 فایل: " . $fileName . "\n\n";
            $message .= "لطفاً یکی از گزینه‌های زیر را انتخاب کنید:\n\n";
            $message .= "برای خروج از حالت تأیید 'بازگشت' را تایپ کنید یا دکمه 🔙 بازگشت را بزنید.";
            $keyboard = app(KeyboardService::class)->getExcelConfirmationKeyboard();
            $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
        }
    }


    /**
     * Handle back button with proper cleanup
     */
    private function handleBackButton(User $user, string $currentState): void
    {
        // Clean up Excel file if in Excel-related states
        if ($currentState === SessionService::STATE_WAITING_EXCEL_CONFIRMATION || 
            $currentState === SessionService::STATE_EXCEL_UPLOAD_MODE) {
            $filePath = $this->sessionService->getData($user, 'excel_file_path');
            if ($filePath && file_exists($filePath)) {
                unlink($filePath);
            }
        }
        
        $this->sessionService->clearSession($user);
        $this->baleApi->sendMessage($user->bale_chat_id, 'بازگشت به منوی اصلی', $this->getKeyboardForUser($user));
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
     * Handle callback query
     */
    private function handleCallbackQuery(array $callbackQuery): void
    {
        $callbackQueryId = $callbackQuery['id'];
        $from = $callbackQuery['from'];
        $data = $callbackQuery['data'] ?? '';
        
        Log::info('Callback query received', [
            'callback_query_id' => $callbackQueryId,
            'from_user_id' => $from['id'],
            'callback_data' => $data
        ]);
        
        // Try to find user, but don't create automatically
        $user = $this->userService->findByBaleChatId($from['id']);
        
        // Answer callback query first
        $this->baleApi->answerCallbackQuery($callbackQueryId);
        
        if (!$user) {
            Log::info('User not found for callback query', [
                'from_user_id' => $from['id'],
                'callback_data' => $data
            ]);
            $this->sendPhoneRequestForNewUser($from['id'], $from);
            return;
        }
        
        Log::info('Processing callback query for user', [
            'user_id' => $user->id,
            'user_role' => $user->role,
            'callback_data' => $data
        ]);
        
        if (str_starts_with($data, 'role_')) {
            Log::info('Handling role change callback', ['callback_data' => $data]);
            $this->handleRoleChangeCallback($user, $data);
        } elseif (str_starts_with($data, 'confirm_attendance_')) {
            Log::info('Handling confirm attendance callback', ['callback_data' => $data]);
            $this->handleConfirmAttendanceCallback($user, $data);
        } elseif (str_starts_with($data, 'cancel_attendance_')) {
            Log::info('Handling cancel attendance callback', ['callback_data' => $data]);
            $this->handleCancelAttendanceCallback($user, $data);
        } elseif ($data === 'back_to_role_change') {
            Log::info('Handling back to role change callback');
            $this->sessionService->setState($user, SessionService::STATE_ROLE_CHANGE_MODE);
            $message = "شماره تماس بده.";
            $keyboard = app(KeyboardService::class)->getRoleChangeModeKeyboard();
            $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
        } else {
            Log::warning('Unknown callback data', [
                'callback_data' => $data,
                'user_id' => $user->id
            ]);
        }
    }

    /**
     * Handle role change callback
     */
    private function handleRoleChangeCallback(User $user, string $data): void
    {
        if (!$user->isSuperAdmin()) {
            Log::info('Role change denied - user not super admin', [
                'user_id' => $user->id,
                'user_role' => $user->role,
                'callback_data' => $data
            ]);
            return;
        }
        
        Log::info('Processing role change callback', [
            'user_id' => $user->id,
            'callback_data' => $data
        ]);
        
        $parts = explode('_', $data);
        
        Log::info('Callback data parts', [
            'parts' => $parts,
            'count' => count($parts)
        ]);
        
        // Handle different role formats
        if (count($parts) >= 4 && $parts[1] === 'super' && $parts[2] === 'admin') {
            // role_super_admin_{targetUserId}
            $newRole = 'super_admin';
            $targetUserId = $parts[3];
        } elseif (count($parts) >= 3) {
            // role_user_{targetUserId} or role_admin_{targetUserId}
            $newRole = $parts[1];
            $targetUserId = $parts[2];
        } else {
            Log::warning('Invalid role change callback data format', [
                'callback_data' => $data,
                'parts' => $parts
            ]);
            return;
        }
        
        Log::info('Parsed role change data', [
            'new_role' => $newRole,
            'target_user_id' => $targetUserId
        ]);
        
        $targetUser = User::find($targetUserId);
        if (!$targetUser) {
            Log::warning('Target user not found for role change', [
                'target_user_id' => $targetUserId,
                'callback_data' => $data
            ]);
            return;
        }
        
        $oldRole = $targetUser->role;
        
        Log::info('Changing user role', [
            'target_user_id' => $targetUser->id,
            'old_role' => $oldRole,
            'new_role' => $newRole
        ]);
        
        $this->userService->changeRole($targetUser, $newRole);
        
        // Clear session
        $this->sessionService->clearSession($user);
        
        $this->messageService->sendRoleChangedMessage($user, $targetUser, $oldRole, $newRole);
        
        Log::info('Role change completed successfully', [
            'target_user_id' => $targetUser->id,
            'old_role' => $oldRole,
            'new_role' => $newRole
        ]);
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
        
        // Check if user is still in verification mode
        $currentState = $this->sessionService->getState($user);
        
        if ($currentState === SessionService::STATE_VERIFICATION_MODE) {
            // User is still in verification mode, keep them there
            $message = "✅ احراز ورود با موفقیت انجام شد!\n\n";
            $message .= $this->getUserInfoMessage($targetUser);
            $message .= "\n\n⏰ زمان احراز: " . $this->formatPersianDateTime(now());
            $message .= "\n👤 احرازکننده: " . $user->full_name;
            $message .= "\n\nبرای احراز شماره بعدی، شماره تماس یا کد ملی را وارد کنید:";
            
            $keyboard = app(KeyboardService::class)->getVerificationModeKeyboard();
            $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
        } else {
            // User is no longer in verification mode, send success message with appropriate keyboard
            $message = "✅ احراز ورود با موفقیت انجام شد!\n\n";
            $message .= $this->getUserInfoMessage($targetUser);
            $message .= "\n\n⏰ زمان احراز: " . $this->formatPersianDateTime(now());
            $message .= "\n👤 احرازکننده: " . $user->full_name;
            
            $keyboard = $this->getKeyboardForUser($user);
            $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
        }
    }

    /**
     * Handle cancel attendance callback
     */
    private function handleCancelAttendanceCallback(User $user, string $data): void
    {
        // Check if user is still in verification mode
        $currentState = $this->sessionService->getState($user);
        
        if ($currentState === SessionService::STATE_VERIFICATION_MODE) {
            // User is still in verification mode, keep them there
            $message = "❌ عملیات احراز لغو شد.\n\n";
            $message .= "برای احراز شماره بعدی، شماره تماس یا کد ملی را وارد کنید:";
            
            $keyboard = app(KeyboardService::class)->getVerificationModeKeyboard();
            $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
        } else {
            // User is no longer in verification mode, send cancel message with appropriate keyboard
            $message = "❌ عملیات احراز لغو شد.";
            
            $keyboard = $this->getKeyboardForUser($user);
            $this->baleApi->sendMessage($user->bale_chat_id, $message, $keyboard);
        }
    }

    /**
     * Handle Excel export request
     */
    private function handleExcelExport(User $user): void
    {
        $stats = $this->userService->getSystemStats();
        $this->messageService->sendUserDataExport($user, $stats);
    }

    /**
     * Get keyboard for user based on role
     */
    private function getKeyboardForUser(User $user): array
    {
        $keyboardService = app(KeyboardService::class);
        return $keyboardService->getKeyboardForUser($user);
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
