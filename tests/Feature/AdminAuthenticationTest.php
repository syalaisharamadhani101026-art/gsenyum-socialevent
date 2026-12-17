<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AdminNavigation;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public static function internalPages(): array
    {
        return ['dashboard' => ['/admin'], 'planned module' => ['/admin/rencana/master-acara']];
    }

    #[DataProvider('internalPages')]
    public function test_guests_are_redirected_to_admin_login(string $url): void
    {
        $this->get($url)->assertRedirectToRoute('admin.login');
    }

    public function test_admin_login_page_is_public(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('Email admin')->assertSee('Kata sandi');
    }

    public function test_admin_can_log_in_and_session_id_is_regenerated(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'admin@example.test']);
        $this->withSession(['marker' => 'retained']);
        $oldSession = session()->getId();

        $response = $this->post('/admin/login', ['email' => 'ADMIN@example.test', 'password' => 'password']);

        $response->assertRedirectToRoute('admin.dashboard')->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($admin);
        $this->assertNotSame($oldSession, session()->getId());
    }

    public function test_wrong_password_returns_clear_error_without_authenticating(): void
    {
        $admin = User::factory()->admin()->create();

        $this->from('/admin/login')->post('/admin/login', ['email' => $admin->email, 'password' => 'wrong-password'])
            ->assertRedirectToRoute('admin.login')
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi admin tidak sesuai.'])
            ->assertSessionMissing('_old_input.password');
        $this->assertGuest();
    }

    public function test_non_admin_cannot_log_in_even_with_correct_password_and_injected_flag(): void
    {
        $user = User::factory()->create();

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password', 'is_admin' => true])
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi admin tidak sesuai.']);
        $this->assertGuest();
        $this->assertFalse($user->fresh()->is_admin);
    }

    #[DataProvider('internalPages')]
    public function test_authenticated_non_admin_is_forbidden(string $url): void
    {
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden()->assertSee('Akses terbatas');
    }

    public static function invalidCredentials(): array
    {
        return [
            'required fields' => [[], ['email' => 'Email wajib diisi.', 'password' => 'Kata sandi wajib diisi.']],
            'invalid email' => [['email' => 'invalid', 'password' => 'password'], ['email' => 'Masukkan alamat email yang valid.']],
            'long email' => [['email' => str_repeat('a', 250).'@example.test', 'password' => 'password'], ['email' => 'Email maksimal 255 karakter.']],
            'email array' => [['email' => ['invalid'], 'password' => 'password'], ['email' => 'Masukkan alamat email yang valid.']],
            'password array' => [['email' => 'admin@example.test', 'password' => ['invalid']], ['password' => 'Kata sandi harus berupa teks.']],
            'long password' => [['email' => 'admin@example.test', 'password' => str_repeat('x', 1025)], ['password' => 'Kata sandi terlalu panjang.']],
        ];
    }

    #[DataProvider('invalidCredentials')]
    public function test_invalid_login_input_has_actionable_messages(array $input, array $errors): void
    {
        $this->from('/admin/login')->post('/admin/login', $input)
            ->assertRedirectToRoute('admin.login')->assertSessionHasErrors($errors);
        $this->assertGuest();
    }

    public function test_login_attempts_are_limited_and_unlock_after_one_minute(): void
    {
        $this->freezeTime();
        $admin = User::factory()->admin()->create();

        foreach (range(1, 5) as $attempt) {
            $this->post('/admin/login', ['email' => $admin->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        }
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Terlalu banyak percobaan. Coba lagi dalam 60 detik.']);
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirectToRoute('admin.dashboard');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_dashboard_shows_recorded_statistics_and_escapes_admin_name(): void
    {
        $admin = User::factory()->admin()->create(['name' => '<script>alert(1)</script>']);

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Data Tercatat')
            ->assertSee('Pendapatan Diakui')->assertSee('Rp 0')->assertDontSee('Rp 12.000.000')
            ->assertSee($admin->name)->assertDontSee($admin->name, false);
    }

    public function test_all_planned_menu_destinations_work_and_unknown_modules_return_404(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach (AdminNavigation::groups() as $modules) {
            foreach (array_diff_key($modules, AdminNavigation::ACTIVE_ROUTES) as $key => $item) {
                $this->get('/admin/rencana/'.$key)->assertOk()->assertSee($item['label'])->assertSee('Rencana');
            }
        }
        $this->get('/admin/rencana/tidak-ada')->assertNotFound();
    }

    public function test_logout_clears_authentication_and_invalidates_session(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->withSession(['internal-marker' => 'private', '_token' => 'old-token']);
        $oldSession = session()->getId();

        $this->post('/admin/logout')->assertRedirectToRoute('admin.login')->assertSessionMissing('internal-marker');
        $this->assertGuest();
        $this->assertNotSame($oldSession, session()->getId());
        $this->assertNotSame('old-token', session()->token());
        $this->get('/admin')->assertRedirectToRoute('admin.login');
    }

    public function test_authenticated_admin_is_redirected_away_from_login(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/admin/login')->assertRedirectToRoute('admin.dashboard');
    }

    public function test_authenticated_non_admin_is_redirected_to_customer_home_from_login(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/login')->assertRedirectToRoute('home');
    }

    public function test_login_and_logout_reject_requests_without_csrf_tokens(): void
    {
        $this->app['env'] = 'local';

        $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => 'password'])->assertStatus(419);
        $this->post('/admin/logout')->assertStatus(419);
    }
}
