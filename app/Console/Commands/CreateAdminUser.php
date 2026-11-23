<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CreateAdminUser extends Command
{
    protected $signature = 'app:create-admin-user';

    protected $description = 'Create the first Admin account using secure interactive prompts';

    public function handle(): int
    {
        $adminRole = Role::where('slug', 'admin')->first();

        if ($adminRole === null) {
            $this->components->error('Role sistem belum tersedia. Jalankan php artisan db:seed terlebih dahulu.');

            return self::FAILURE;
        }

        if ($adminRole->users()->exists()) {
            $this->components->error('Akun Admin sudah tersedia. Kelola akun melalui aplikasi.');

            return self::FAILURE;
        }

        $name = $this->ask('Nama admin');
        $email = $this->ask('Email admin');
        $password = $this->secret('Kata sandi admin (minimal 8 karakter)');
        $passwordConfirmation = $this->secret('Ulangi kata sandi admin');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($adminRole, $name, $email, $password): void {
            User::create([
                'role_id' => $adminRole->id,
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'is_active' => true,
            ]);
        });

        $this->components->info('Akun Admin berhasil dibuat.');

        return self::SUCCESS;
    }
}
