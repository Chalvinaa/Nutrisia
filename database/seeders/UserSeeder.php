<?php
namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Login memakai EMAIL + PASSWORD. Peran menentukan halaman tujuan.
        User::updateOrCreate(['email' => 'kepala gizi@nutrisia.id'], [
            'nip'       => '198001012005012001',
            'name'      => 'Rina Astuti',
            'username'  => 'kepala_gizi',
            'role'      => 'kepala_gizi',
            'password'      => 'password',
            'sandi_terakhir' => 'password',
            'is_active' => true,
        ]);

        User::updateOrCreate(['email' => 'petugasgizi@nutrisia.id'], [
            'nip'       => '199001012015012002',
            'name'      => 'Chalvina Rahayu',
            'username'  => 'petugasgizi',
            'role'      => 'petugas_gizi',
            'password'      => 'password',
            'sandi_terakhir' => 'password',
            'is_active' => true,
        ]);
    }
}
