<?php

namespace App\Support;

use App\Exceptions\PaymentProblem;
use App\Models\PaymentAttempt;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

class MidtransGateway
{
    public function environment(): string
    {
        return 'sandbox';
    }

    public function assertConfigured(): void
    {
        if (config('midtrans.is_production') !== false || ! $this->validKey('client') || ! $this->validKey('server')) {
            throw new PaymentProblem('Konfigurasi Midtrans Sandbox belum siap. Hubungi admin.');
        }
    }

    private function validKey(string $type): bool
    {
        $key = config('midtrans.'.$type.'_key');

        return is_string($key) && str_starts_with($key, 'SB-Mid-'.$type.'-')
            && strlen($key) > 20 && ! preg_match('/YOUR|PLACEHOLDER|EXAMPLE|CHANGE|ISI_DISINI/i', $key);
    }

    public function clientKey(): string
    {
        $this->assertConfigured();

        return config('midtrans.client_key');
    }

    public function validSignature(array $data): bool
    {
        $this->assertConfigured();
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $field) {
            if (! isset($data[$field]) || ! is_string($data[$field]) || strlen($data[$field]) > 200) {
                return false;
            }
        }
        $expected = hash('sha512', $data['order_id'].$data['status_code'].$data['gross_amount'].config('midtrans.server_key'));

        return hash_equals($expected, $data['signature_key']);
    }

    public function create(PaymentAttempt $attempt): array
    {
        $reservation = $attempt->reservation;
        $minutes = (int) $attempt->creation_started_at->diffInMinutes($attempt->page_expires_at);
        $response = $this->send('post', 'https://app.sandbox.midtrans.com/snap/v1/transactions', [
            'transaction_details' => ['order_id' => $attempt->order_id, 'gross_amount' => $attempt->amount],
            'customer_details' => ['first_name' => $reservation->buyer_name, 'email' => $reservation->buyer_email, 'phone' => $reservation->buyer_whatsapp],
            'item_details' => [['id' => 'reservation-'.$reservation->id, 'price' => $reservation->unit_price, 'quantity' => $reservation->quantity, 'name' => 'Tiket Social Event']],
            'enabled_payments' => ['credit_card', 'bca_va', 'bni_va', 'bri_va', 'permata_va'],
            'expiry' => ['start_time' => $attempt->creation_started_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s O'), 'duration' => $minutes, 'unit' => 'minutes'],
            'page_expiry' => ['duration' => max(5, (int) now()->diffInMinutes($attempt->page_expires_at, false)), 'unit' => 'minutes'],
        ]);
        $data = $response->json();
        if (! $response->successful() || ! is_array($data) || ! is_string($data['token'] ?? null)
            || ! preg_match('/^[a-zA-Z0-9-]{10,150}$/', $data['token'])
            || ! is_string($data['redirect_url'] ?? null)
            || ! str_starts_with($data['redirect_url'], 'https://app.sandbox.midtrans.com/snap/')) {
            throw new PaymentProblem('Respons pembuatan pembayaran belum dapat dipastikan. Periksa status sebelum mencoba kembali.');
        }

        return ['token' => $data['token'], 'redirect_url' => $data['redirect_url']];
    }

    public function status(PaymentAttempt $attempt): ?array
    {
        $response = $this->send('get', 'https://api.sandbox.midtrans.com/v2/'.rawurlencode($attempt->order_id).'/status');
        if ($response->status() === 404 || (string) $response->json('status_code') === '404') {
            return null;
        }
        if (! $response->successful() || ! is_array($response->json())) {
            throw new PaymentProblem('Status Midtrans belum dapat diperiksa. Kursi tetap ditahan; coba periksa kembali.');
        }
        foreach (['transaction_status', 'transaction_id', 'payment_type', 'fraud_status'] as $field) {
            if (isset($response->json()[$field]) && ! is_string($response->json()[$field])) {
                throw new PaymentProblem('Respons status Midtrans belum valid. Kursi tetap ditahan untuk pemeriksaan.');
            }
        }

        return $response->json();
    }

    public function expire(PaymentAttempt $attempt): void
    {
        $this->send('post', 'https://api.sandbox.midtrans.com/v2/'.rawurlencode($attempt->order_id).'/expire');
    }

    public function cancelTransaction(PaymentAttempt $attempt): void
    {
        $this->send('post', 'https://api.sandbox.midtrans.com/v2/'.rawurlencode($attempt->order_id).'/cancel');
    }

    public function cancelSession(PaymentAttempt $attempt): bool
    {
        if (! $attempt->snap_token) {
            return false;
        }
        $response = $this->send('post', 'https://app.sandbox.midtrans.com/snap/v1/transactions/'.rawurlencode($attempt->snap_token).'/cancel', [], true);
        $data = $response->json();
        if (! is_array($data)) {
            return false;
        }
        if (in_array($response->status(), [200, 400, 409, 410], true) && ($data['error_messages'] ?? null) === ['token already canceled']) {
            return true;
        }
        if (! empty($data['error_messages'])) {
            return false;
        }
        $date = $data['canceled_at'] ?? null;
        if (! $response->successful() || ! is_string($date) || ! preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/D', $date)) {
            return false;
        }
        try {
            return CarbonImmutable::parse($date)->format('Y-m-d\TH:i:s') === substr($date, 0, 19);
        } catch (Throwable) {
            return false;
        }
    }

    private function send(string $method, string $url, array $data = [], bool $snapSession = false): Response
    {
        $this->assertConfigured();
        try {
            $request = Http::acceptJson()->asJson()
                ->connectTimeout(5)->timeout(15)->withOptions(['allow_redirects' => false]);
            $request = $snapSession ? $request->withHeaders(['Authorization' => config('midtrans.server_key')])
                : $request->withBasicAuth(config('midtrans.server_key'), '');

            return $method === 'get' ? $request->get($url) : $request->post($url, $data);
        } catch (Throwable) {
            // Never propagate an HTTP exception carrying Authorization headers or request data.
            throw new PaymentProblem('Midtrans belum dapat dihubungi. Identitas pembayaran tetap disimpan; periksa status kembali.');
        }
    }
}
