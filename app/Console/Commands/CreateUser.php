<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class CreateUser extends Command
{
    protected $signature = 'serajaya:user:create';

    protected $description = 'Buat akun admin atau staff secara aman melalui terminal';

    public function handle(): int
    {
        $roles = Role::query()->orderBy('id')->get();

        if ($roles->isEmpty()) {
            $this->error('Role belum tersedia. Jalankan php artisan migrate --seed terlebih dahulu.');

            return self::FAILURE;
        }

        $name = $this->ask('Nama');
        $email = strtolower((string) $this->ask('Email'));
        $roleKey = $this->choice(
            'Pilih role',
            $roles->pluck('key')->all(),
        );

        if (User::where('email', $email)->exists()) {
            $this->error('Email tersebut sudah digunakan.');

            return self::FAILURE;
        }

        $password = $this->secret('Kata sandi (minimal 10 karakter)');
        $confirmation = $this->secret('Ulangi kata sandi');

        if (! is_string($password) || ! hash_equals($password, (string) $confirmation)) {
            $this->error('Kata sandi tidak sama.');

            return self::FAILURE;
        }

        try {
            Validator::make(
                ['name' => $name, 'email' => $email, 'password' => $password],
                [
                    'name' => ['required', 'string', 'max:255'],
                    'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                    'password' => ['required', Password::min(10)],
                ],
            )->validate();
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->error($message);
                }
            }

            return self::FAILURE;
        }

        User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role_id' => $roles->firstWhere('key', $roleKey)->id,
        ]);

        $this->info('Akun berhasil dibuat. Kata sandi tidak ditampilkan.');

        return self::SUCCESS;
    }
}
