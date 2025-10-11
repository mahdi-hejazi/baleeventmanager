<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\BaleApiService;

class TestBotPermissions extends Command
{
    protected $signature = 'test:bot-permissions {chat_id}';
    protected $description = 'Test bot permissions in a chat';

    public function handle()
    {
        $chatId = $this->argument('chat_id');
        $baleApi = app(BaleApiService::class);
        
        $this->info("Testing bot permissions for chat: {$chatId}");
        
        // Get chat information
        $chatInfo = $baleApi->getChat($chatId);
        
        if ($chatInfo['ok']) {
            $chat = $chatInfo['result'];
            $this->info("Chat Title: " . ($chat['title'] ?? 'N/A'));
            $this->info("Chat Type: " . ($chat['type'] ?? 'N/A'));
            
            // Check if bot is admin
            if (isset($chat['permissions'])) {
                $permissions = $chat['permissions'];
                $this->info("Bot Permissions:");
                $this->info("- Can delete messages: " . ($permissions['can_delete_messages'] ? 'Yes' : 'No'));
                $this->info("- Can ban users: " . ($permissions['can_restrict_members'] ? 'Yes' : 'No'));
                $this->info("- Can add admins: " . ($permissions['can_promote_members'] ? 'Yes' : 'No'));
                $this->info("- Can invite users: " . ($permissions['can_invite_users'] ? 'Yes' : 'No'));
            }
            
            // Check bot status
            if (isset($chat['all_members_are_administrators'])) {
                $this->info("All members are admins: " . ($chat['all_members_are_administrators'] ? 'Yes' : 'No'));
            }
            
        } else {
            $this->error("Failed to get chat info: " . ($chatInfo['description'] ?? 'Unknown error'));
        }
        
        // Test ban functionality
        $this->info("\nTesting ban functionality...");
        $testUserId = 123456789; // Replace with a real user ID for testing
        
        $banResult = $baleApi->banChatMember($chatId, $testUserId);
        if ($banResult['ok']) {
            $this->info("✅ Ban functionality works");
            
            // Unban immediately
            $unbanResult = $baleApi->unbanChatMember($chatId, $testUserId);
            if ($unbanResult['ok']) {
                $this->info("✅ Unban functionality works");
            } else {
                $this->warn("⚠️ Unban failed: " . ($unbanResult['description'] ?? 'Unknown error'));
            }
        } else {
            $this->error("❌ Ban failed: " . ($banResult['description'] ?? 'Unknown error'));
        }
    }
}

