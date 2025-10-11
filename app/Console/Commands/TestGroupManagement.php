<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\GroupService;
use App\Services\BaleApiService;
use App\Models\Group;
use App\Models\User;

class TestGroupManagement extends Command
{
    protected $signature = 'test:group-management {group_id} {user_id}';
    protected $description = 'Test group management functionality manually';

    public function handle()
    {
        $groupId = $this->argument('group_id');
        $userId = $this->argument('user_id');
        
        $this->info("Testing group management for group: {$groupId}, user: {$userId}");
        
        // Check if group exists
        $group = Group::where('group_id', $groupId)->first();
        if (!$group) {
            $this->error("Group not found in database. Creating...");
            $groupService = app(GroupService::class);
            $group = $groupService->findOrCreateGroup($groupId, [
                'title' => 'Test Group',
                'type' => 'group'
            ]);
        }
        
        $this->info("Group ID: {$group->id}, Bale Group ID: {$group->group_id}");
        
        // Check if user exists
        $user = User::where('bale_chat_id', $userId)->first();
        if (!$user) {
            $this->error("User not found in database. Creating test user...");
            $user = User::create([
                'bale_chat_id' => $userId,
                'first_name' => 'Test',
                'last_name' => 'User',
                'phone_number' => '09123456789',
                'event_access_granted' => false, // No access
                'role' => 'user'
            ]);
        }
        
        $this->info("User ID: {$user->id}, Name: {$user->full_name}");
        $this->info("User has access: " . ($user->event_access_granted ? 'Yes' : 'No'));
        $this->info("User is admin: " . ($user->isAdmin() ? 'Yes' : 'No'));
        
        // Test ban functionality
        $this->info("\nTesting ban functionality...");
        $baleApi = app(BaleApiService::class);
        
        $banResult = $baleApi->banChatMember($groupId, $userId);
        if ($banResult['ok']) {
            $this->info("✅ User banned successfully");
            
            // Wait a moment
            sleep(2);
            
            // Test unban
            $unbanResult = $baleApi->unbanChatMember($groupId, $userId);
            if ($unbanResult['ok']) {
                $this->info("✅ User unbanned successfully");
            } else {
                $this->warn("⚠️ Unban failed: " . ($unbanResult['description'] ?? 'Unknown error'));
            }
        } else {
            $this->error("❌ Ban failed: " . ($banResult['description'] ?? 'Unknown error'));
        }
        
        // Test group service
        $this->info("\nTesting GroupService...");
        $groupService = app(GroupService::class);
        
        // Simulate new member
        $memberData = [
            'id' => $userId,
            'is_bot' => false,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name
        ];
        
        $this->info("Simulating new member join...");
        $groupService->handleNewChatMember($groupId, $memberData);
        
        $this->info("Group management test completed!");
    }
}

