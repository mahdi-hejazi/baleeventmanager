<?php

namespace App\Services;

use App\Models\User;

class KeyboardService
{
    /**
     * Get main keyboard for super admin
     */
    public function getSuperAdminKeyboard(): array
    {
        return [
            'keyboard' => [
                [
                    ['text' => '📊 آپلود Excel آپدیت'],
                    ['text' => '👥 مدیریت ادمین']
                ],
                [
                    ['text' => '📈 وضعیت کل'],
                    ['text' => '📋 خروجی Excel']
                ],
                [
                    ['text' => '✅ احراز ورود']
                ]
            ],
            'resize_keyboard' => true,
            'one_time_keyboard' => false
        ];
    }

    /**
     * Get main keyboard for admin
     */
    public function getAdminKeyboard(): array
    {
        return [
            'keyboard' => [
                [
                    ['text' => '✅ احراز ورود']
                ]
            ],
            'resize_keyboard' => true,
            'one_time_keyboard' => false
        ];
    }

    /**
     * Get main keyboard for regular user
     */
    public function getUserKeyboard(): array
    {
        return [
            'keyboard' => [
                [
                    ['text' => '🔄 بررسی مجدد']
                ]
            ],
            'resize_keyboard' => true,
            'one_time_keyboard' => false
        ];
    }

    /**
     * Get admin management keyboard
     */
    public function getAdminManagementKeyboard(): array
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
            'resize_keyboard' => true,
            'one_time_keyboard' => false
        ];
    }



    /**
     * Get attendance verification keyboard
     */
    public function getAttendanceVerificationKeyboard(int $userId): array
    {
        return [
            'inline_keyboard' => [
                [
                    [
                        'text' => '✅ ثبت ورود',
                        'callback_data' => "confirm_attendance_{$userId}"
                    ],
                    [
                        'text' => '❌ لغو',
                        'callback_data' => "cancel_attendance_{$userId}"
                    ]
                ]
            ]
        ];
    }

    /**
     * Get appropriate keyboard for user
     */
    public function getKeyboardForUser(User $user): array
    {
        if ($user->isSuperAdmin()) {
            return $this->getSuperAdminKeyboard();
        } elseif ($user->isAdmin()) {
            return $this->getAdminKeyboard();
        } else {
            return $this->getUserKeyboard();
        }
    }

    /**
     * Get contact request keyboard
     */
    public function getContactRequestKeyboard(): array
    {
        return [
            'keyboard' => [
                [
                    [
                        'text' => '📱 اشتراک‌گذاری شماره تماس',
                        'request_contact' => true
                    ]
                ]
            ],
            'resize_keyboard' => true,
            'one_time_keyboard' => true
        ];
    }

    /**
     * Get verification mode keyboard
     */
    public function getVerificationModeKeyboard(): array
    {
        return [
            'keyboard' => [
                [
                    ['text' => '🔙 بازگشت']
                ]
            ],
            'resize_keyboard' => true
        ];
    }

    /**
     * Get role change mode keyboard
     */
    public function getRoleChangeModeKeyboard(): array
    {
        return [
            'keyboard' => [
                [
                    ['text' => '🔙 بازگشت']
                ]
            ],
            'resize_keyboard' => true
        ];
    }

    /**
     * Get Excel upload mode keyboard
     */
    public function getExcelUploadModeKeyboard(): array
    {
        return [
            'keyboard' => [
                [
                    ['text' => '🔙 بازگشت']
                ]
            ],
            'resize_keyboard' => true
        ];
    }

    /**
     * Get Excel confirmation keyboard
     */
    public function getExcelConfirmationKeyboard(): array
    {
        return [
            'keyboard' => [
                [
                    ['text' => '✅ بله، آپدیت کن'],
                    ['text' => '❌ لغو']
                ]
            ],
            'resize_keyboard' => true
        ];
    }

    /**
     * Get user verification keyboard (for attendance)
     */
    public function getUserVerificationKeyboard(int $userId): array
    {
        return [
            'inline_keyboard' => [
                [
                    [
                        'text' => '✅ تأیید ورود',
                        'callback_data' => 'confirm_attendance_' . $userId
                    ],
                    [
                        'text' => '❌ لغو',
                        'callback_data' => 'cancel_attendance_' . $userId
                    ]
                ]
            ]
        ];
    }

    /**
     * Get role selection keyboard
     */
    public function getRoleSelectionKeyboard(int $targetUserId): array
    {
        return [
            'inline_keyboard' => [
                [
                    [
                        'text' => '👤 کاربر عادی',
                        'callback_data' => 'role_user_' . $targetUserId
                    ],
                    [
                        'text' => '👨‍💼 ادمین',
                        'callback_data' => 'role_admin_' . $targetUserId
                    ]
                ],
                [
                    [
                        'text' => '👑 سوپر ادمین',
                        'callback_data' => 'role_super_admin_' . $targetUserId
                    ]
                ],
                [
                    [
                        'text' => '🔙 بازگشت',
                        'callback_data' => 'back_to_role_change'
                    ]
                ]
            ]
        ];
    }

    /**
     * Remove keyboard
     */
    public function removeKeyboard(): array
    {
        return [
            'remove_keyboard' => true
        ];
    }
}


