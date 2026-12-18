<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateSuperAdmin extends Command
{
    protected $signature = 'user:super-admin {username} {--name=} {--email=}';

    protected $description = 'Buat atau perbarui akun Super Admin (password diketik, tidak ada password bawaan)';

    public function handle(): int
    {
        $username = trim($this->argument('username'));
        if (! preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
            $this->error('Username 3–50 karakter: huruf, angka, titik, garis bawah, atau strip.');
            return self::FAILURE;
        }

        $email = $this->option('email');
        if ($email !== null && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Email tidak valid.');
            return self::FAILURE;
        }

        $name = $this->option('name') ?: $this->ask('Nama lengkap', 'Super Admin');
        $password = (string) $this->secret('Password (min. 8 karakter)');
        $confirm = (string) $this->secret('Ulangi password');

        if (strlen($password) < 8) {
            $this->error('Password minimal 8 karakter.');
            return self::FAILURE;
        }
        if ($password !== $confirm) {
            $this->error('Konfirmasi password tidak sama.');
            return self::FAILURE;
        }

        $user = User::firstOrNew(['username' => $username]);
        $exists = $user->exists;

        $user->forceFill([
            'name' => $name,
            'email' => $email ? strtolower($email) : $user->email,
            'password' => Hash::make($password),
            'role' => Role::SuperAdmin,
            'is_active' => true,
        ])->save();

        $this->info(($exists ? 'Akun diperbarui: ' : 'Akun dibuat: ') . "{$username} (Super Admin)");

        return self::SUCCESS;
    }
}