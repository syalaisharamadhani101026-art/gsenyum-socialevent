<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Throwable;

class EmailVerificationController extends Controller
{
    public function notice(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        if ($user->is_admin) {
            return to_route('admin.dashboard');
        }
        if ($user->hasVerifiedEmail()) {
            return to_route('customer.dashboard');
        }

        return $this->page();
    }

    public function verify(Request $request): Response|RedirectResponse
    {
        if (! URL::hasValidSignature($request)) {
            return $this->page('Tautan verifikasi tidak valid atau sudah kedaluwarsa. Masuk lalu minta tautan baru.', 410);
        }
        if (! $request->user()) {
            return redirect()->guest(route('login'))->with('status', 'Masuk ke akun yang menerima email verifikasi untuk melanjutkan.');
        }

        $user = $request->user();
        if ($user->is_admin || ! hash_equals((string) $user->getKey(), (string) $request->route('id'))
            || ! hash_equals(sha1($user->getEmailForVerification()), (string) $request->route('hash'))) {
            return $this->page('Tautan ini milik akun atau alamat email lain. Keluar lalu masuk dengan akun yang sesuai.', 403);
        }
        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        return to_route('customer.dashboard')->with('status', 'Alamat email berhasil diverifikasi. Riwayat dengan email ini kini tersedia.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->is_admin) {
            return to_route('admin.dashboard');
        }
        if ($user->hasVerifiedEmail()) {
            return to_route('customer.dashboard');
        }

        try {
            $user->sendEmailVerificationNotification();

            return to_route('verification.notice')->with('verification_status', 'Email verifikasi masuk antrean. Periksa kotak masuk atau Spam; jika belum tiba, Anda dapat mencoba kirim ulang.');
        } catch (Throwable) {
            Log::warning('Customer verification notification unavailable.', ['user_id' => $user->id]);

            return to_route('verification.notice')->with('verification_error', 'Email verifikasi belum dapat dikirim. Periksa pengaturan email demo bersama admin, lalu coba Kirim Ulang.');
        }
    }

    private function page(?string $problem = null, int $status = 200): Response
    {
        return response()->view('customer.auth.verify-email', compact('problem'), $status)
            ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
