<?php

namespace Tests\Feature;

use App\Support\GeminiEventClassifier;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GeminiEventClassifierTest extends TestCase
{
    public static function invalidConfiguration(): array
    {
        return ['missing key' => [null, 'gemini-test', 'key_present', false],
            'short key' => ['short', 'gemini-test', 'key_length_valid', false],
            'placeholder key' => ['YOUR_GEMINI_API_KEY_CHANGE_ME', 'gemini-test', 'key_placeholder', true],
            'missing model' => ['unit-test-gemini-secret-for-tests', '', 'model_present', false],
            'invalid model format' => ['unit-test-gemini-secret-for-tests', '../models/wrong', 'model_format_valid', false]];
    }

    #[DataProvider('invalidConfiguration')]
    public function test_configuration_failure_identifies_failed_check_without_sending_request(?string $key, string $model, string $check, bool $expected): void
    {
        config(['event_help.api_key' => $key, 'event_help.model' => $model]);
        Http::preventStrayRequests();
        $classifier = app(GeminiEventClassifier::class);

        $this->assertNull($classifier->classify('Rincian acara', [], null, null));
        $this->assertSame($expected, $classifier->configurationChecks()[$check]);
        $this->assertSame(['outcome' => 'configuration', 'request_attempted' => false, 'http_status' => null], $classifier->diagnostics());
        Http::assertNothingSent();
    }

    public static function providerResponses(): array
    {
        $valid = ['status' => 'completed', 'steps' => [['type' => 'model_output', 'content' => [['type' => 'text',
            'text' => '{"intent":"price","event_query":"","event_refs":["e1"]}']]]]];

        return ['forbidden' => [403, [], 'http_error'], 'rate limited' => [429, [], 'http_error'],
            'unavailable' => [503, [], 'http_error'], 'incomplete response' => [200, ['status' => 'in_progress'], 'response_validation'],
            'invalid json' => [200, ['status' => 'completed', 'steps' => [['type' => 'model_output', 'content' => [['type' => 'text', 'text' => '{invalid']]]]], 'invalid_json'],
            'untrusted reference' => [200, ['status' => 'completed', 'steps' => [['type' => 'model_output', 'content' => [['type' => 'text',
                'text' => '{"intent":"price","event_query":"","event_refs":["private"]}']]]]], 'response_validation'],
            'success' => [200, $valid, 'success']];
    }

    #[DataProvider('providerResponses')]
    public function test_http_and_validation_diagnostics_are_distinct_and_sanitized(int $status, array $body, string $outcome): void
    {
        config(['event_help.api_key' => 'unit-test-gemini-secret-for-tests', 'event_help.model' => 'gemini-test']);
        Http::preventStrayRequests();
        Http::fake([GeminiEventClassifier::ENDPOINT => Http::response($body, $status)]);
        $classifier = app(GeminiEventClassifier::class);

        $result = $classifier->classify('Berapa dana yang perlu disiapkan?', [
            ['ref' => 'e1', 'title' => 'Gala', 'category' => 'Budaya', 'date' => '2026-11-23', 'location' => 'Ballroom'],
        ], 'e1', null);

        $this->assertSame(['outcome' => $outcome, 'request_attempted' => true, 'http_status' => $status], $classifier->diagnostics());
        $this->assertSame($outcome === 'success' ? ['intent' => 'price', 'event_query' => '', 'event_refs' => ['e1']] : null, $result);
        $this->assertStringNotContainsString('unit-test-gemini-secret-for-tests', json_encode($classifier->diagnostics()));
        Http::assertSentCount(1);
    }

    public static function connectionFailures(): array
    {
        return ['timeout' => ['cURL error 28: secret-unit-test-value', 'timeout'],
            'connection' => ['cURL error 6: secret-unit-test-value', 'connection_error']];
    }

    #[DataProvider('connectionFailures')]
    public function test_connection_and_timeout_diagnostics_never_return_exception_messages(string $message, string $outcome): void
    {
        config(['event_help.api_key' => 'unit-test-gemini-secret-for-tests', 'event_help.model' => 'gemini-test']);
        Http::preventStrayRequests();
        Http::fake([GeminiEventClassifier::ENDPOINT => fn () => throw new ConnectionException($message)]);
        $classifier = app(GeminiEventClassifier::class);

        $this->assertNull($classifier->classify('Rincian acara', [], null, null));
        $this->assertSame(['outcome' => $outcome, 'request_attempted' => true, 'http_status' => null], $classifier->diagnostics());
        $this->assertStringNotContainsString('secret-unit-test-value', json_encode($classifier->diagnostics()));
        Http::assertNothingSent();
    }
}
