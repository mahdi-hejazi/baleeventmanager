<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Morilog\Jalali\Jalalian;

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
            
            if (count($rows) < 2) {
                throw new \Exception('فایل باید حداقل یک ردیف داده داشته باشد');
            }
            
            // Get header row and find column indices
            $headerRow = $rows[0];
            $columnIndices = $this->findColumnIndices($headerRow);
            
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
            $emptyRowsCount = 0;
            $processedRowsCount = 0;
            
            foreach ($dataRows as $index => $row) {
                try {
                    // Skip empty rows (rows where all cells are empty)
                    if ($this->isRowEmpty($row)) {
                        $emptyRowsCount++;
                        continue;
                    }
                    
                    $processedRowsCount++;
                    
                    // Extract data based on column indices
                    $name = $row[$columnIndices['name']] ?? '';
                    $phone = $row[$columnIndices['phone']] ?? '';
                    $nationalCode = $row[$columnIndices['national_code']] ?? '';
                    $city = $row[$columnIndices['city']] ?? '';
                    
                    $phoneNumber = $this->userService->normalizePhoneNumber($phone);
                    
                    if (empty($phoneNumber) || !$this->userService->validatePhoneNumber($phoneNumber)) {
                        $results['errors'][] = "ردیف " . ($index + 2) . ": شماره تماس نامعتبر - " . $phone;
                        continue;
                    }
                    
                    $newUsersWithAccess[] = $phoneNumber;
                    
                    $user = User::where('phone_number', $phoneNumber)->first();
                    
                    if (!$user) {
                        // Create new user
                        $user = User::create([
                            'phone_number' => $phoneNumber,
                            'first_name' => $name ?: null,
                            'national_code' => $nationalCode ?: null,
                            'city' => $city ?: null,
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
                            'first_name' => $name ?: $user->first_name,
                            'national_code' => $nationalCode ?: $user->national_code,
                            'city' => $city ?: $user->city,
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
                    $results['errors'][] = "ردیف " . ($index + 2) . ": " . $e->getMessage();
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
                'results' => $results,
                'empty_rows_skipped' => $emptyRowsCount,
                'processed_rows' => $processedRowsCount,
                'total_rows' => count($dataRows)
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
     * Find column indices based on header row
     */
    private function findColumnIndices(array $headerRow): array
    {
        $indices = [
            'name' => null,
            'phone' => null,
            'national_code' => null,
            'city' => null
        ];
        
        $foundColumns = [];
        
        foreach ($headerRow as $index => $header) {
            $header = strtolower(trim($header));
            
            // Check for name column
            if (in_array($header, ['name', 'نام', 'full_name', 'first_name'])) {
                $indices['name'] = $index;
                $foundColumns[] = 'نام';
            }
            // Check for phone column
            elseif (in_array($header, ['phone', 'شماره تماس', 'phone_number', 'mobile', 'موبایل'])) {
                $indices['phone'] = $index;
                $foundColumns[] = 'شماره تماس';
            }
            // Check for national code column
            elseif (in_array($header, ['national_code', 'کد ملی', 'کدملی', 'national_id', 'id_number'])) {
                $indices['national_code'] = $index;
                $foundColumns[] = 'کد ملی';
            }
            // Check for city column
            elseif (in_array($header, ['city', 'شهر', 'location', 'address'])) {
                $indices['city'] = $index;
                $foundColumns[] = 'شهر';
            }
        }
        
        return $indices;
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
            
            // Check header row and find column indices
            $headerRow = $rows[0];
            $columnIndices = $this->findColumnIndices($headerRow);
            
            // Check for missing required columns
            $missingColumns = [];
            $foundColumns = [];
            
            if ($columnIndices['phone'] === null) {
                $missingColumns[] = 'شماره تماس';
            } else {
                $foundColumns[] = 'شماره تماس';
            }
            
            if ($columnIndices['name'] !== null) {
                $foundColumns[] = 'نام';
            }
            
            if ($columnIndices['national_code'] !== null) {
                $foundColumns[] = 'کد ملی';
            }
            
            if ($columnIndices['city'] !== null) {
                $foundColumns[] = 'شهر';
            }
            
            if (!empty($missingColumns)) {
                $errors[] = 'ستون‌های ' . implode(' و ', $missingColumns) . ' وجود ندارد.';
                
                if (!empty($foundColumns)) {
                    $errors[] = 'ستون‌های یافت شده: ' . implode('، ', $foundColumns);
                }
                
                $errors[] = 'لطفاً مطمئن شوید که ستون‌های زیر در فایل Excel موجود است:';
                $errors[] = '• شماره تماس (phone, شماره تماس, phone_number, mobile, موبایل)';
                $errors[] = '• نام (اختیاری: name, نام, full_name, first_name)';
                $errors[] = '• کد ملی (اختیاری: national_code, کد ملی, کدملی, national_id, id_number)';
                $errors[] = '• شهر (اختیاری: city, شهر, location, address)';
                return $errors;
            }
            
            // Check data rows
            $dataRows = array_slice($rows, 1);
            $emptyRowsCount = 0;
            $processedRowsCount = 0;
            
            foreach ($dataRows as $index => $row) {
                $rowNumber = $index + 2;
                
                // Skip empty rows (rows where all cells are empty)
                if ($this->isRowEmpty($row)) {
                    $emptyRowsCount++;
                    continue;
                }
                
                $processedRowsCount++;
                
                // Check phone number (required)
                if ($columnIndices['phone'] !== null) {
                    $phone = $row[$columnIndices['phone']] ?? '';
                    if (empty($phone)) {
                        $errors[] = "ردیف {$rowNumber}: شماره تماس نمی‌تواند خالی باشد";
                    } else {
                        $phoneNumber = $this->userService->normalizePhoneNumber($phone);
                        if (!$this->userService->validatePhoneNumber($phoneNumber)) {
                            $errors[] = "ردیف {$rowNumber}: شماره تماس نامعتبر است - " . $phone;
                        }
                    }
                }
                
                // Check name (optional but recommended)
                if ($columnIndices['name'] !== null) {
                    $name = $row[$columnIndices['name']] ?? '';
                    if (empty($name)) {
                        $errors[] = "ردیف {$rowNumber}: نام خالی است (اختیاری)";
                    }
                }
            }
            
            // Log validation statistics
            Log::info('Excel file validation completed', [
                'total_rows' => count($dataRows),
                'processed_rows' => $processedRowsCount,
                'empty_rows_skipped' => $emptyRowsCount,
                'validation_errors' => count($errors)
            ]);
            
        } catch (\Exception $e) {
            $errors[] = 'خطا در خواندن فایل: ' . $e->getMessage();
        }
        
        return $errors;
    }

    /**
     * Check if a row is empty (all cells are empty or null)
     */
    private function isRowEmpty(array $row): bool
    {
        foreach ($row as $cell) {
            if (!empty(trim($cell))) {
                return false;
            }
        }
        return true;
    }

    /**
     * Send detailed error report to user
     */
    public function sendErrorReportToUser(User $user, array $errors, string $fileName = ''): void
    {
        if (empty($errors)) {
            return;
        }

        $message = "❌ گزارش خطاهای فایل Excel\n\n";
        
        if ($fileName) {
            $message .= "📁 فایل: " . $fileName . "\n\n";
        }
        
        $message .= "🔍 خطاهای یافت شده:\n\n";
        
        // Limit errors to prevent message being too long
        $maxErrors = 10;
        $errorsToShow = array_slice($errors, 0, $maxErrors);
        
        foreach ($errorsToShow as $index => $error) {
            $message .= ($index + 1) . ". " . $error . "\n";
        }
        
        if (count($errors) > $maxErrors) {
            $message .= "\n... و " . (count($errors) - $maxErrors) . " خطای دیگر\n";
        }
        
        $message .= "\n💡 راهنمایی:\n";
        $message .= "• شماره تماس باید با فرمت 09xxxxxxxxx باشد\n";
        $message .= "• ستون شماره تماس الزامی است\n";
        $message .= "• نام، کد ملی و شهر اختیاری هستند\n";
        $message .= "• فایل را اصلاح کرده و دوباره ارسال کنید";
        
        $this->baleApi->sendMessage($user->bale_chat_id, $message);
        
        Log::info('Excel error report sent to user', [
            'user_id' => $user->id,
            'error_count' => count($errors),
            'file_name' => $fileName
        ]);
    }

    /**
     * Create Excel file with user data for export
     */
    public function createUserDataExport($users): string
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Set headers
        $headers = [
            'A1' => 'ID',
            'B1' => 'نام کامل',
            'C1' => 'شماره تماس',
            'D1' => 'کد ملی',
            'E1' => 'شهر',
            'F1' => 'نقش',
            'G1' => 'مجوز ورود',
            'H1' => 'وضعیت حضور',
            'I1' => 'زمان حضور',
            'J1' => 'احرازکننده',
            'K1' => 'گروه‌ها',
            'L1' => 'تاریخ ایجاد',
            'M1' => 'تاریخ بروزرسانی',
            'N1' => 'وضعیت ربات',
            'O1' => 'چت آی‌دی'
        ];
        
        foreach ($headers as $cell => $value) {
            $sheet->setCellValue($cell, $value);
        }
        
        // Style headers
        $headerRange = 'A1:O1';
        $sheet->getStyle($headerRange)->getFont()->setBold(true);
        $sheet->getStyle($headerRange)->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE0E0E0');
        
        // Add data rows
        $row = 2;
        foreach ($users as $user) {
            $sheet->setCellValue('A' . $row, $user->id);
            $sheet->setCellValue('B' . $row, $user->full_name);
            $sheet->setCellValue('C' . $row, $user->phone_number ?? '');
            $sheet->setCellValue('D' . $row, $user->national_code ?? '');
            $sheet->setCellValue('E' . $row, $user->city ?? '');
            $sheet->setCellValue('F' . $row, $this->getRoleName($user->role));
            $sheet->setCellValue('G' . $row, $user->event_access_granted ? 'دارد' : 'ندارد');
            $sheet->setCellValue('H' . $row, $user->attended_at ? 'حاضر' : 'غایب');
            $sheet->setCellValue('I' . $row, $user->attended_at ? $this->formatPersianDateTime($user->attended_at) : '');
            $sheet->setCellValue('J' . $row, $user->attendVerifiedBy ? $user->attendVerifiedBy->full_name : '');
            
            // Get group names
            $groupNames = $user->groupStatuses->map(function ($status) {
                return $status->group ? $status->group->title : 'نامشخص';
            })->implode(', ');
            $sheet->setCellValue('K' . $row, $groupNames);
            
            $sheet->setCellValue('L' . $row, $this->formatPersianDateTime($user->created_at));
            $sheet->setCellValue('M' . $row, $this->formatPersianDateTime($user->updated_at));
            
            // Check if user has started the bot (has bale_chat_id)
            $botStatus = $user->bale_chat_id ? 'استارت زده' : 'استارت نزده';
            $sheet->setCellValue('N' . $row, $botStatus);
            
            // Add Bale chat ID
            $sheet->setCellValue('O' . $row, $user->bale_chat_id ?? '');
            
            $row++;
        }
        
        // Auto-size columns
        foreach (range('A', 'O') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
        
        // Create temporary file
        $fileName = 'user_data_export_' . date('Y-m-d_H-i-s') . '.xlsx';
        $filePath = storage_path('app/temp/' . $fileName);
        
        // Ensure temp directory exists
        $tempDir = dirname($filePath);
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
        
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save($filePath);
        
        Log::info('User data export Excel file created', [
            'file_path' => $filePath,
            'file_name' => $fileName,
            'user_count' => count($users)
        ]);
        
        return $filePath;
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
