<?php
namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Login memakai EMAIL + PASSWORD. Peran menentukan halaman tujuan.
        User::updateOrCreate(['email' => 'operator@nutrisia.id'], [
            'name'      => 'Rina Astuti',
            'username'  => 'operator',
            'role'      => 'operator',
            'password'  => 'password',
            'is_active' => true,
        ]);

        User::updateOrCreate(['email' => 'ahligizi@nutrisia.id'], [
            'name'      => 'Chalvina Rahayu',
            'username'  => 'ahligizi',
            'role'      => 'ahli_gizi',
            'password'  => 'password',
            'is_active' => true,
        ]);
    }
}
