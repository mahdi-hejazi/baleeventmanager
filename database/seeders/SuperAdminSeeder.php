<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $superAdmins = [
            [
                'phone_number' => '989910691698',
                'first_name' => 'برنامه',
                'last_name' => 'نویس',
                'role' => 'super_admin',
                'event_access_granted' => true,
            ],
            [
                'phone_number' => '989112166887',
                'first_name' => 'هادی',
                'last_name' => 'رستم پور',
                'role' => 'super_admin',
                'event_access_granted' => true,
            ],
            [
                'phone_number' => '989111157181',
                'first_name' => 'مجتبی',
                'last_name' => 'فروغی',
                'role' => 'super_admin',
                'event_access_granted' => true,
            ],
        ];

        foreach ($superAdmins as $adminData) {
            User::updateOrCreate(
                ['phone_number' => $adminData['phone_number']],
                $adminData
            );
        }

        $this->command->info('Super admins seeded successfully!');
    }
}
