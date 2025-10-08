<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BaleApiService
{
    private string $botToken;
    private string $apiUrl;

    public function __construct()
    {
        $this->botToken = config('bale.bot_token');
        $this->apiUrl = config('bale.api_url');
    }

    /**
     * Send message to user
     */
    public function sendMessage(int $chatId, string $text, array $replyMarkup = null): array
    {
        $data = [
            'chat_id' => $chatId,
            'text' => $text,
        ];

        if ($replyMarkup) {
            $data['reply_markup'] = json_encode($replyMarkup);
        }

        return $this->makeRequest('sendMessage', $data);
    }

    /**
     * Send contact request keyboard
     */
    public function sendContactRequest(int $chatId, string $text): array
    {
        $keyboard = [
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

        return $this->sendMessage($chatId, $text, $keyboard);
    }

    /**
     * Send inline keyboard
     */
    public function sendInlineKeyboard(int $chatId, string $text, array $inlineKeyboard): array
    {
        $replyMarkup = [
            'inline_keyboard' => $inlineKeyboard
        ];

        return $this->sendMessage($chatId, $text, $replyMarkup);
    }

    /**
     * Remove keyboard
     */
    public function removeKeyboard(int $chatId, string $text): array
    {
        $replyMarkup = [
            'remove_keyboard' => true
        ];

        return $this->sendMessage($chatId, $text, $replyMarkup);
    }

    /**
     * Ban chat member
     */
    public function banChatMember(int $chatId, int $userId): array
    {
        $data = [
            'chat_id' => $chatId,
            'user_id' => $userId,
        ];

        return $this->makeRequest('banChatMember', $data);
    }

    /**
     * Unban chat member
     */
    public function unbanChatMember(int $chatId, int $userId): array
    {
        $data = [
            'chat_id' => $chatId,
            'user_id' => $userId,
        ];

        return $this->makeRequest('unbanChatMember', $data);
    }

    /**
     * Get chat information
     */
    public function getChat(int $chatId): array
    {
        $data = [
            'chat_id' => $chatId,
        ];

        return $this->makeRequest('getChat', $data);
    }

    /**
     * Get file information
     */
    public function getFile(string $fileId): array
    {
        $data = [
            'file_id' => $fileId,
        ];

        return $this->makeRequest('getFile', $data);
    }

    /**
     * Create chat invite link
     */
    public function createChatInviteLink(int $chatId, int $expireDate = null, int $memberLimit = null): array
    {
        $data = [
            'chat_id' => $chatId,
        ];

        if ($expireDate) {
            $data['expire_date'] = $expireDate;
        }

        if ($memberLimit) {
            $data['member_limit'] = $memberLimit;
        }

        return $this->makeRequest('createChatInviteLink', $data);
    }

    /**
     * Answer callback query
     */
    public function answerCallbackQuery(string $callbackQueryId, string $text = null, bool $showAlert = false): array
    {
        $data = [
            'callback_query_id' => $callbackQueryId,
        ];

        if ($text) {
            $data['text'] = $text;
        }

        if ($showAlert) {
            $data['show_alert'] = $showAlert;
        }

        return $this->makeRequest('answerCallbackQuery', $data);
    }

    /**
     * Make HTTP request to Bale API
     */
    private function makeRequest(string $method, array $data): array
    {
        try {
            $url = "{$this->apiUrl}{$this->botToken}/{$method}";
            
            Log::info('Making Bale API Request', [
                'method' => $method,
                'url' => $url,
                'data' => $data
            ]);
            
            // Configure HTTP client with SSL options
            $sslConfig = config('ssl');
            $httpClient = Http::timeout(30)
                ->withOptions([
                    'verify' => $sslConfig['verify_peer'],
                    'curl' => $sslConfig['curl_options']
                ]);
            
            $response = $httpClient->post($url, $data);
            
            $result = $response->json();
            
            Log::info('Bale API Request Successful', [
                'method' => $method,
                'url' => $url,
                'response_ok' => $result['ok'] ?? false
            ]);
            
            if (!$result['ok']) {
                Log::error('Bale API Error', [
                    'method' => $method,
                    'data' => $data,
                    'error' => $result['description'] ?? 'Unknown error',
                    'url' => $url,
                    'response' => $result
                ]);
            }
            
            return $result;
        } catch (\Exception $e) {
            Log::error('Bale API Request Failed', [
                'method' => $method,
                'data' => $data,
                'error' => $e->getMessage(),
                'url' => $url
            ]);
            
            return ['ok' => false, 'description' => $e->getMessage()];
        }
    }

    /**
     * Send document to chat
     */
    public function sendDocument(int $chatId, string $filePath, ?string $caption = null, ?array $replyMarkup = null): array
    {
        // Get file info
        $fileName = basename($filePath);
        $mimeType = mime_content_type($filePath);
        
        // Create CURLFile with proper parameters
        $curlFile = new \CURLFile($filePath, $mimeType, $fileName);
        
        $data = [
            'chat_id' => $chatId,
            'document' => $curlFile,
        ];

        if ($caption) {
            $data['caption'] = $caption;
        }

        if ($replyMarkup) {
            $data['reply_markup'] = json_encode($replyMarkup);
        }

        Log::info('Sending document via Bale API', [
            'chat_id' => $chatId,
            'file_path' => $filePath,
            'file_name' => $fileName,
            'mime_type' => $mimeType,
            'has_caption' => !is_null($caption),
            'caption_length' => $caption ? strlen($caption) : 0
        ]);

        return $this->makeFileUploadRequest('sendDocument', $data);
    }

    /**
     * Make HTTP request with file upload to Bale API
     */
    private function makeFileUploadRequest(string $method, array $data): array
    {
        try {
            $url = "{$this->apiUrl}{$this->botToken}/{$method}";
            
            Log::info('Making Bale API File Upload Request', [
                'method' => $method,
                'url' => $url,
                'data_keys' => array_keys($data)
            ]);
            
            // Use cURL for file uploads
            $sslConfig = config('ssl');
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            
            // Apply SSL configuration
            foreach ($sslConfig['curl_options'] as $option => $value) {
                curl_setopt($ch, $option, $value);
            }
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);
            
            if ($response === false || $httpCode !== 200) {
                Log::error('Bale API File Upload Request Failed', [
                    'method' => $method,
                    'url' => $url,
                    'http_code' => $httpCode,
                    'curl_error' => $curlError
                ]);
                
                return ['ok' => false, 'description' => $curlError ?: "HTTP Code: {$httpCode}"];
            }
            
            $result = json_decode($response, true);
            
            Log::info('Bale API File Upload Request Successful', [
                'method' => $method,
                'url' => $url,
                'response_ok' => $result['ok'] ?? false
            ]);
            
            if (!$result['ok']) {
                Log::error('Bale API File Upload Error', [
                    'method' => $method,
                    'data_keys' => array_keys($data),
                    'error' => $result['description'] ?? 'Unknown error',
                    'url' => $url,
                    'response' => $result
                ]);
            }
            
            return $result;
            
        } catch (\Exception $e) {
            Log::error('Bale API File Upload Request Exception', [
                'method' => $method,
                'data_keys' => array_keys($data),
                'error' => $e->getMessage(),
                'url' => $url
            ]);
            
            return ['ok' => false, 'description' => $e->getMessage()];
        }
    }
}
