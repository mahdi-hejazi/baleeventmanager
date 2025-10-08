<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ExcelService
{
    private UserService $userService;
    private BaleApiService $baleApi;

    public function __construct(UserService $userService, BaleApiService $baleApi)
    {
        $this->userService = $userService;
        $this->baleApi = $baleApi;
    }

    /**
     * Process Excel file and update users
     */
    public function processExcelFile(string $filePath, User $uploadedBy): array
    {
        try {
            $spreadsheet = IOFactory::load($filePath);
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = $worksheet->toArray();
            
            // Skip header row
            $dataRows = array_slice($rows, 1);
            
            $results = [
                'total_records' => count($dataRows),
                'processed' => 0,
                'created' => 0,
                'updated' => 0,
                'errors' => []
            ];
            
            // Get all current users with access
            $currentUsersWithAccess = User::where('event_access_granted', true)
                ->pluck('phone_number')
                ->filter()
                ->toArray();
            
            $newUsersWithAccess = [];
            
            foreach ($dataRows as $index => $row) {
                try {
                    $phoneNumber = $this->userService->normalizePhoneNumber($row[1] ?? '');
                    
                    if (empty($phoneNumber) || !$this->userService->validatePhoneNumber($phoneNumber)) {
                        $results['errors'][] = "Row " . ($index + 2) . ": Invalid phone number";
                        continue;
                    }
                    
                    $newUsersWithAccess[] = $phoneNumber;
                    
                    $user = User::where('phone_number', $phoneNumber)->first();
                    
                    if (!$user) {
                        // Create new user
                        $user = User::create([
                            'phone_number' => $phoneNumber,
                            'first_name' => $row[0] ?? null, // نام
                            'national_code' => $row[2] ?? null, // کد ملی
                            'city' => $row[3] ?? null, // شهر
                            'event_access_granted' => true,
                        ]);
                        
                        $results['created']++;
                        
                        // Send welcome message if user has bale_chat_id
                        if ($user->bale_chat_id) {
                            $this->sendWelcomeMessage($user);
                        }
                        
                        Log::info('User created from Excel', [
                            'user_id' => $user->id,
                            'phone_number' => $phoneNumber,
                            'uploaded_by' => $uploadedBy->id
                        ]);
                    } else {
                        // Update existing user
                        $oldAccess = $user->event_access_granted;
                        
                        $user->update([
                            'first_name' => $row[0] ?? $user->first_name,
                            'national_code' => $row[2] ?? $user->national_code,
                            'city' => $row[3] ?? $user->city,
                            'event_access_granted' => true,
                        ]);
                        
                        $results['updated']++;
                        
                        // Send welcome message if user gained access
                        if (!$oldAccess && $user->bale_chat_id) {
                            $this->sendWelcomeMessage($user);
                        }
                        
                        Log::info('User updated from Excel', [
                            'user_id' => $user->id,
                            'phone_number' => $phoneNumber,
                            'uploaded_by' => $uploadedBy->id
                        ]);
                    }
                    
                    $results['processed']++;
                    
                } catch (\Exception $e) {
                    $results['errors'][] = "Row " . ($index + 2) . ": " . $e->getMessage();
                    Log::error('Excel processing error', [
                        'row' => $index + 2,
                        'error' => $e->getMessage()
                    ]);
                }
            }
            
            // Revoke access from users not in Excel
            $usersToRevokeAccess = array_diff($currentUsersWithAccess, $newUsersWithAccess);
            
            foreach ($usersToRevokeAccess as $phoneNumber) {
                $user = User::where('phone_number', $phoneNumber)->first();
                if ($user) {
                    $this->userService->revokeEventAccess($user);
                    
                    Log::info('User access revoked from Excel update', [
                        'user_id' => $user->id,
                        'phone_number' => $phoneNumber,
                        'uploaded_by' => $uploadedBy->id
                    ]);
                }
            }
            
            Log::info('Excel processing completed', [
                'uploaded_by' => $uploadedBy->id,
                'results' => $results
            ]);
            
            return $results;
            
        } catch (\Exception $e) {
            Log::error('Excel processing failed', [
                'file_path' => $filePath,
                'uploaded_by' => $uploadedBy->id,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Send welcome message to user
     */
    private function sendWelcomeMessage(User $user): void
    {
        if (!$user->bale_chat_id) {
            return;
        }
        
        $welcomeMessage = config('messages.welcome');
        $eventInfo = $this->getEventInfoMessage();
        
        $fullMessage = $welcomeMessage . "\n\n" . $eventInfo;
        
        // Add group invite link if available
        $groupInviteLink = config('bale.group.invite_link');
        if ($groupInviteLink) {
            $fullMessage .= "\n\n🔗 لینک گروه: " . $groupInviteLink;
        }
        
        $this->baleApi->sendMessage($user->bale_chat_id, $fullMessage);
        
        Log::info('Welcome message sent', [
            'user_id' => $user->id,
            'bale_chat_id' => $user->bale_chat_id
        ]);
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
     * Validate Excel file format
     */
    public function validateExcelFile(string $filePath): array
    {
        $errors = [];
        
        try {
            $spreadsheet = IOFactory::load($filePath);
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = $worksheet->toArray();
            
            if (count($rows) < 2) {
                $errors[] = 'فایل باید حداقل یک ردیف داده داشته باشد';
                return $errors;
            }
            
            // Check header row
            $header = $rows[0];
            $expectedHeaders = ['نام', 'شماره تماس', 'کد ملی', 'شهر'];
            
            foreach ($expectedHeaders as $index => $expectedHeader) {
                if (!isset($header[$index]) || trim($header[$index]) !== $expectedHeader) {
                    $errors[] = "ستون " . ($index + 1) . " باید '{$expectedHeader}' باشد";
                }
            }
            
            // Check data rows
            $dataRows = array_slice($rows, 1);
            foreach ($dataRows as $index => $row) {
                $rowNumber = $index + 2;
                
                if (empty($row[0])) {
                    $errors[] = "ردیف {$rowNumber}: نام نمی‌تواند خالی باشد";
                }
                
                if (empty($row[1])) {
                    $errors[] = "ردیف {$rowNumber}: شماره تماس نمی‌تواند خالی باشد";
                } else {
                    $phoneNumber = $this->userService->normalizePhoneNumber($row[1]);
                    if (!$this->userService->validatePhoneNumber($phoneNumber)) {
                        $errors[] = "ردیف {$rowNumber}: شماره تماس نامعتبر است";
                    }
                }
            }
            
        } catch (\Exception $e) {
            $errors[] = 'خطا در خواندن فایل: ' . $e->getMessage();
        }
        
        return $errors;
    }
}
