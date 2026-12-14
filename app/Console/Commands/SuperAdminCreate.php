<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class SuperAdminCreate extends Command
{
    protected $signature = 'superadmin:create {email} {name="Super Admin"}';
    protected $description = 'Buat akun Super Admin pertama (kata sandi diminta interaktif).';

    public function handle(): int
    {
        if (User::where('email', $this->argument('email'))->exists()) {
            $this->error('Email sudah terdaftar.');
            return self::FAILURE;
        }

        $password = $this->secret('Kata sandi (min. 12 karakter)');

        if (! is_string($password) || mb_strlen($password) < 12) {
            $this->error('Kata sandi minimal 12 karakter.');
            return self::FAILURE;
        }

        if ($password !== $this->secret('Ulangi kata sandi')) {
            $this->error('Konfirmasi tidak sama.');
            return self::FAILURE;
        }

        User::create([
            'name' => $this->argument('name'),
            'email' => $this->argument('email'),
            'password' => Hash::make($password),
            'role' => 'super_admin',
            'status' => 'active',
        ]);

        $this->info('Super Admin dibuat.');
        return self::SUCCESS;
    }
}