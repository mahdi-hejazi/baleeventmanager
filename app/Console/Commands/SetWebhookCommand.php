<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SetWebhookCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'bale:set-webhook {url?} {--delete : Delete webhook} {--info : Get webhook info}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Set, delete or get info about Bale bot webhook';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $botToken = config('bale.bot_token');
        $webhookUrl = $this->argument('url') ?? config('bale.webhook_url');
        
        if (!$botToken) {
            $this->error('❌ BALE_BOT_TOKEN is not set in .env file');
            return 1;
        }

        $apiUrl = "https://tapi.bale.ai/bot{$botToken}";

        if ($this->option('delete')) {
            return $this->deleteWebhook($apiUrl);
        }

        if ($this->option('info')) {
            return $this->getWebhookInfo($apiUrl);
        }

        if (!$webhookUrl) {
            $this->error('❌ Webhook URL is not provided and BALE_WEBHOOK_URL is not set in .env file');
            $this->info('Usage: php artisan bale:set-webhook <url>');
            return 1;
        }

        return $this->setWebhook($apiUrl, $webhookUrl);
    }

    /**
     * Set webhook
     */
    private function setWebhook(string $apiUrl, string $webhookUrl): int
    {
        $this->info('🔄 Setting webhook...');
        $this->info("📡 URL: {$webhookUrl}");

        try {
            $response = Http::timeout(30)->post("{$apiUrl}/setWebhook", [
                'url' => $webhookUrl
            ]);

            $result = $response->json();

            if ($result['ok']) {
                $this->info('✅ Webhook set successfully!');
                $this->info("🔗 Webhook URL: {$webhookUrl}");
                
                Log::info('Webhook set successfully', [
                    'url' => $webhookUrl,
                    'response' => $result
                ]);
                
                return 0;
            } else {
                $this->error('❌ Failed to set webhook');
                $this->error("Error: {$result['description']}");
                
                Log::error('Failed to set webhook', [
                    'url' => $webhookUrl,
                    'error' => $result['description']
                ]);
                
                return 1;
            }
        } catch (\Exception $e) {
            $this->error('❌ Exception occurred while setting webhook');
            $this->error("Error: {$e->getMessage()}");
            
            Log::error('Exception while setting webhook', [
                'url' => $webhookUrl,
                'error' => $e->getMessage()
            ]);
            
            return 1;
        }
    }

    /**
     * Delete webhook
     */
    private function deleteWebhook(string $apiUrl): int
    {
        $this->info('🔄 Deleting webhook...');

        try {
            $response = Http::timeout(30)->post("{$apiUrl}/deleteWebhook");

            $result = $response->json();

            if ($result['ok']) {
                $this->info('✅ Webhook deleted successfully!');
                
                Log::info('Webhook deleted successfully', [
                    'response' => $result
                ]);
                
                return 0;
            } else {
                $this->error('❌ Failed to delete webhook');
                $this->error("Error: {$result['description']}");
                
                Log::error('Failed to delete webhook', [
                    'error' => $result['description']
                ]);
                
                return 1;
            }
        } catch (\Exception $e) {
            $this->error('❌ Exception occurred while deleting webhook');
            $this->error("Error: {$e->getMessage()}");
            
            Log::error('Exception while deleting webhook', [
                'error' => $e->getMessage()
            ]);
            
            return 1;
        }
    }

    /**
     * Get webhook info
     */
    private function getWebhookInfo(string $apiUrl): int
    {
        $this->info('🔄 Getting webhook info...');

        try {
            $response = Http::timeout(30)->get("{$apiUrl}/getWebhookInfo");

            $result = $response->json();

            if ($result['ok']) {
                $webhookInfo = $result['result'];
                
                $this->info('📊 Webhook Information:');
                $this->line("🔗 URL: " . ($webhookInfo['url'] ?: 'Not set'));
                $this->line("✅ Has custom certificate: " . ($webhookInfo['has_custom_certificate'] ? 'Yes' : 'No'));
                $this->line("⏰ Pending update count: " . ($webhookInfo['pending_update_count'] ?? 0));
                
                if (isset($webhookInfo['last_error_date'])) {
                    $this->line("❌ Last error date: " . date('Y-m-d H:i:s', $webhookInfo['last_error_date']));
                    $this->line("❌ Last error message: " . ($webhookInfo['last_error_message'] ?? 'Unknown'));
                }
                
                if (isset($webhookInfo['max_connections'])) {
                    $this->line("🔌 Max connections: " . $webhookInfo['max_connections']);
                }
                
                if (isset($webhookInfo['allowed_updates'])) {
                    $this->line("📝 Allowed updates: " . implode(', ', $webhookInfo['allowed_updates']));
                }
                
                Log::info('Webhook info retrieved', [
                    'webhook_info' => $webhookInfo
                ]);
                
                return 0;
            } else {
                $this->error('❌ Failed to get webhook info');
                $this->error("Error: {$result['description']}");
                
                Log::error('Failed to get webhook info', [
                    'error' => $result['description']
                ]);
                
                return 1;
            }
        } catch (\Exception $e) {
            $this->error('❌ Exception occurred while getting webhook info');
            $this->error("Error: {$e->getMessage()}");
            
            Log::error('Exception while getting webhook info', [
                'error' => $e->getMessage()
            ]);
            
            return 1;
        }
    }
}
