<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AdminSeeders extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'adminganteng@gmail.com'],
            [
                'name' => 'adminganteng',
                'password' => Hash::make('21122007'),
                'role' => 'admin',
            ]
        );

        $this->command->info('Seeder Admin berhasil dijalankan');
    }
}
