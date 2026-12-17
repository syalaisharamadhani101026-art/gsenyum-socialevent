<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin';

    protected $description = 'Membuat akun admin hotel lokal secara interaktif';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Jalankan perintah ini secara interaktif untuk memasukkan kata sandi tersembunyi.');

            return self::FAILURE;
        }

        $name = $this->ask('Nama admin');
        $email = Str::lower(trim((string) $this->ask('Email admin')));
        $password = $this->secret('Kata sandi (minimal 12 karakter)', false);
        $confirmation = $this->secret('Ulangi kata sandi', false);

        $validator = Validator::make([
            'name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'max:1024', 'confirmed'],
        ], [
            'name.required' => 'Nama admin wajib diisi.',
            'name.max' => 'Nama admin maksimal 255 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.max' => 'Email maksimal 255 karakter.',
            'email.unique' => 'Email sudah digunakan. Akun yang ada tidak diubah.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 12 karakter.',
            'password.max' => 'Kata sandi maksimal 1024 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $admin = new User($validator->safe()->only(['name', 'email', 'password']));
        $admin->is_admin = true;
        $admin->save();
        $this->info('Akun admin berhasil dibuat. Silakan masuk melalui /admin/login.');

        return self::SUCCESS;
    }
}
