<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class CustomerHeaderTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_customer_header_omits_admin_controls_for_guest_customer_and_admin(): void
    {
        foreach ([null, User::factory()->create(), User::factory()->create(['is_admin' => true])] as $user) {
            if ($user) {
                $this->actingAs($user);
            }

            $response = $this->get('/')->assertOk();
            $header = explode('</header>', explode('<header class="customer-header">', $response->getContent(), 2)[1], 2)[0];
            $this->assertStringNotContainsString('Dashboard Admin', $header);
            $this->assertStringNotContainsString('badge demo', $header);
            $this->assertStringNotContainsString('admin.dashboard', $header);
            $this->assertStringContainsString('Lihat Acara', $header);
            $this->assertStringContainsString('Jelajahi Acara', $header);
            $this->assertStringContainsString('Paket Banquet', $header);
            $this->assertStringContainsString('Cek Reservasi', $header);
            $this->assertStringContainsString('Chatbot AI', $header);
            $this->assertStringContainsString('mobile-event-link', $header);
        }

        $this->get('/admin')->assertOk();
    }
}
