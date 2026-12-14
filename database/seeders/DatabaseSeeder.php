<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Seeder akun demo dilewati di production.');
            return;
        }

        $password = env('SEED_PASSWORD') ?: Str::random(16);

        foreach ([
            ['Super Admin', 'superadmin@perusahaan.test', 'super_admin'],
            ['Test Admin',  'testadmin@perusahaan.test',  'admin'],
            ['Test Sales',  'testsales@perusahaan.test',  'sales'],
            ['Test Gudang', 'testgudang@perusahaan.test', 'gudang'],
            ['Test Pabrik', 'testpabrik@perusahaan.test', 'pabrik'],
        ] as [$name, $email, $role]) {
            User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => Hash::make($password),
                'role' => $role,
                'status' => 'active',
            ]);
        }

        $this->command?->info("Akun demo dibuat. Kata sandi: {$password}");
    }
}