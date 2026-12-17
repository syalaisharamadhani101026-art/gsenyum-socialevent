<?php

namespace Tests\Feature;

use App\Models\EventSchedule;
use App\Support\MidtransGateway;
use App\Support\Payments;
use App\Support\ReserveSeats;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class LiveMidtransSandboxTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_real_sandbox_can_create_checkout_and_query_status_without_paying(): void
    {
        if (getenv('RUN_MIDTRANS_SANDBOX') !== '1') {
            $this->markTestSkipped('Opt-in RUN_MIDTRANS_SANDBOX=1: akses API Sandbox sungguhan, tanpa menyelesaikan pembayaran.');
        }
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $schedule = EventSchedule::factory()->published()->create(['capacity' => 3]);
        $order = app(ReserveSeats::class)->confirm($schedule->id, [
            'buyer_name' => 'Sandbox Integration Test', 'buyer_email' => 'sandbox@example.test',
            'buyer_whatsapp' => '081234567890', 'quantity' => 3, 'holders' => ['Sandbox Satu', 'Sandbox Dua', 'Sandbox Tiga'],
        ], 350000, (string) Str::uuid(), hash('sha256', 'sandbox-test'));
        $attempt = app(Payments::class)->checkout($order);
        $this->assertNotEmpty($attempt->snap_token);
        $this->assertStringStartsWith('https://app.sandbox.midtrans.com/snap/', $attempt->redirect_url);
        $status = app(MidtransGateway::class)->status($attempt);
        $this->assertTrue($status === null || ($status['order_id'] ?? '') === $attempt->order_id);
        $this->assertSame(0, $order->tickets()->whereNotNull('code')->count());
        $this->assertSame('pending', $order->fresh()->status);

        // An unselected Snap page can return 404 in Core API. Its short expiry is retained remotely.
    }
}
