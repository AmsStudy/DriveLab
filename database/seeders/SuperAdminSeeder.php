<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'superadmin@labsoal.com'],
            [
                'name'        => 'Super Admin',
                'email'       => 'superadmin@labsoal.com',
                'password'    => Hash::make('superadmin123'),
                'role'        => 'superadmin',
                'status'      => 'active',
                'institution' => 'Laboratorium Pusat',
            ]
        );

        if ($user->wasRecentlyCreated) {
            $this->command->info('Super Admin berhasil dibuat! Segera ubah password default setelah login.');
            $this->command->info('Email: superadmin@labsoal.com');
        } else {
            $this->command->info('Super Admin sudah ada (password tidak ditimpa).');
        }
    }
}
