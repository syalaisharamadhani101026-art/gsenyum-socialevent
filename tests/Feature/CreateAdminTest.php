<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CreateAdminTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_interactive_command_creates_admin_with_hashed_password_and_normalized_email(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Nama admin', 'Admin Hotel')
            ->expectsQuestion('Email admin', 'ADMIN@example.test')
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', 'A-long-password-2026')
            ->expectsQuestion('Ulangi kata sandi', 'A-long-password-2026')
            ->expectsOutput('Akun admin berhasil dibuat. Silakan masuk melalui /admin/login.')
            ->assertSuccessful();

        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $this->assertTrue($admin->is_admin);
        $this->assertTrue(Hash::check('A-long-password-2026', $admin->password));
        $this->assertNotSame('A-long-password-2026', $admin->password);
        $this->assertDatabaseCount('users', 1);
    }

    public static function invalidAdminDetails(): array
    {
        return [
            'empty name' => ['', 'new@example.test', 'A-long-password-2026', 'A-long-password-2026', 'Nama admin wajib diisi.'],
            'invalid email' => ['Admin Hotel', 'invalid-email', 'A-long-password-2026', 'A-long-password-2026', 'Masukkan alamat email yang valid.'],
            'short password' => ['Admin Hotel', 'new@example.test', 'short', 'short', 'Kata sandi minimal 12 karakter.'],
            'confirmation mismatch' => ['Admin Hotel', 'new@example.test', 'A-long-password-2026', 'different-password', 'Konfirmasi kata sandi tidak cocok.'],
        ];
    }

    #[DataProvider('invalidAdminDetails')]
    public function test_invalid_input_does_not_create_account(string $name, string $email, string $password, string $confirmation, string $error): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Nama admin', $name)
            ->expectsQuestion('Email admin', $email)
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', $password)
            ->expectsQuestion('Ulangi kata sandi', $confirmation)
            ->expectsOutput($error)->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_duplicate_email_never_promotes_or_overwrites_existing_account(): void
    {
        $user = User::factory()->create();
        $originalPassword = $user->password;

        $this->artisan('app:create-admin')
            ->expectsQuestion('Nama admin', 'New Admin')
            ->expectsQuestion('Email admin', $user->email)
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', 'A-long-password-2026')
            ->expectsQuestion('Ulangi kata sandi', 'A-long-password-2026')
            ->expectsOutput('Email sudah digunakan. Akun yang ada tidak diubah.')->assertFailed();

        $this->assertDatabaseCount('users', 1);
        $this->assertFalse($user->fresh()->is_admin);
        $this->assertSame($originalPassword, $user->fresh()->password);
    }

    public function test_non_interactive_execution_does_not_create_account(): void
    {
        $this->artisan('app:create-admin', ['--no-interaction' => true])
            ->expectsOutput('Jalankan perintah ini secara interaktif untuk memasukkan kata sandi tersembunyi.')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }
}
