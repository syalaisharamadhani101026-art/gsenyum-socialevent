<?php

namespace Tests\Feature;

use App\Support\GeminiEventClassifier;
use GuzzleHttp\TransferStats;
use Illuminate\Http\Client\Events\ResponseReceived;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LiveGeminiEventHelpTest extends TestCase
{
    public function test_live_gemini_classifies_public_fixture_without_private_data(): void
    {
        if (getenv('RUN_GEMINI_LIVE') !== '1') {
            $this->markTestSkipped('Opt-in RUN_GEMINI_LIVE=1 mengirim satu permintaan klasifikasi ke Gemini sungguhan.');
        }
        $classifier = app(GeminiEventClassifier::class);
        if (! $classifier->configured()) {
            $this->markTestSkipped('GEMINI_API_KEY atau GEMINI_MODEL belum siap. Tidak ada nilai konfigurasi yang ditampilkan.');
        }
        $httpStatus = null;
        $transport = [];
        Http::globalOptions(['on_stats' => function (TransferStats $stats) use (&$transport): void {
            foreach (['namelookup_time', 'connect_time', 'appconnect_time', 'starttransfer_time', 'total_time'] as $field) {
                $value = $stats->getHandlerStat($field);
                $transport[$field.'_ms'] = is_numeric($value) ? (int) round((float) $value * 1000) : null;
            }
            $error = $stats->getHandlerErrorData();
            $transport['curl_errno'] = is_int($error) ? $error : null;
            $transport['response_received'] = $stats->hasResponse();
        }]);
        Event::listen(ResponseReceived::class, function (ResponseReceived $event) use (&$httpStatus): void {
            $httpStatus = $event->response->status();
        });
        $result = $classifier->classify('Berapa harga acara ini?', [
            ['ref' => 'e1', 'title' => 'Gala Dinner Contoh', 'category' => 'Kuliner', 'date' => '2026-11-23', 'location' => 'Ballroom Contoh'],
        ], 'e1', null);
        $diagnosis = ['runtime_php' => PHP_VERSION, 'runtime_binary' => PHP_BINARY,
            'configuration_checks' => $classifier->configurationChecks(), 'configuration_cached' => app()->configurationIsCached(),
            ...$classifier->diagnostics(), 'transport' => $transport, 'processable' => $result !== null];
        fwrite(STDOUT, 'Gemini live diagnosis: '.json_encode($diagnosis).PHP_EOL);
        $this->assertNotNull($result, 'Klasifikasi live belum valid. HTTP: '.($httpStatus ?? 'respons tidak diterima').'. Diagnosis: '.json_encode($diagnosis).'. Key dan payload tidak dicetak.');
        $this->assertSame('price', $result['intent']);
        $this->assertEmpty(array_diff($result['event_refs'], ['e1']));

    }
}
