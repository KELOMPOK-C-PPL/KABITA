<?php
namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@kabita.id'],
            [
                'name' => 'Administrator KABITA',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'warga@kabita.id'],
            [
                'name' => 'Ahmad Fauzi (Mahasiswa)',
                'password' => Hash::make('password'),
                'role' => 'warga',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'siti@kabita.id'],
            [
                'name' => 'Siti Nurhaliza',
                'password' => Hash::make('password'),
                'role' => 'warga',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'budi@kabita.id'],
            [
                'name' => 'Budi Santoso',
                'password' => Hash::make('password'),
                'role' => 'warga',
                'is_active' => true,
            ]
        );
    }
}
