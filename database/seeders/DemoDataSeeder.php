<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // --- Users (one per role) ---
        $admin = User::firstOrCreate(
            ['email' => 'admin@kms.test'],
            ['name' => 'KMS Admin', 'password' => Hash::make('password')]
        );
        $admin->syncRoles('admin');

        $clerk = User::firstOrCreate(
            ['email' => 'clerk@kms.test'],
            ['name' => 'Office Clerk', 'password' => Hash::make('password')]
        );
        $clerk->syncRoles('office_clerk');

        $viewer = User::firstOrCreate(
            ['email' => 'viewer@kms.test'],
            ['name' => 'Viewer', 'password' => Hash::make('password')]
        );
        $viewer->syncRoles('viewer');
    }
}
