<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return Auth::user()->is_admin
                ? redirect()->route('admin.dashboard')
                : redirect()->route(Auth::user()->hasVerifiedEmail() ? 'customer.dashboard' : 'verification.notice');
        }

        return view('customer.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:1024'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $email = Str::lower(trim($credentials['email']));
        $key = 'customer-login|'.$email.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $remember = $request->boolean('remember');

        if (! Auth::attempt(['email' => $email, 'password' => $credentials['password']], $remember)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak cocok.',
            ]);
        }

        RateLimiter::clear($key);
        $this->forgetReservationAccess($request);
        $request->session()->regenerate();

        $user = Auth::user();

        if ($user->is_admin) {
            return redirect()->intended(route('admin.dashboard'))->with('status', 'Selamat datang kembali di Portal Admin!');
        }

        return redirect()->intended(route($user->hasVerifiedEmail() ? 'customer.dashboard' : 'verification.notice'))
            ->with('status', 'Selamat datang kembali, '.$user->name.'!');
    }

    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->hasVerifiedEmail() ? 'customer.dashboard' : 'verification.notice');
        }

        return view('customer.auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(6), 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => Str::lower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'is_admin' => false,
        ]);

        $this->forgetReservationAccess($request);
        Auth::login($user);
        $request->session()->regenerate();

        try {
            $user->sendEmailVerificationNotification();

            return to_route('verification.notice')->with('verification_status', 'Pendaftaran berhasil. Email verifikasi masuk antrean; periksa kotak masuk atau Spam.');
        } catch (Throwable) {
            Log::warning('Customer verification notification unavailable.', ['user_id' => $user->id]);

            return to_route('verification.notice')->with('verification_error', 'Akun dibuat, tetapi email verifikasi belum dapat dikirim. Periksa pengaturan email demo bersama admin, lalu coba Kirim Ulang.');
        }
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Anda telah berhasil keluar.');
    }

    private function forgetReservationAccess(Request $request): void
    {
        $request->session()->forget(['reservation_owner', 'verified_reservations', 'last_reservation_id', 'recovered_reservations']);
    }
}
