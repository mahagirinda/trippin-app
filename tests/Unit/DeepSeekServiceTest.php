<?php

namespace Tests\Unit;

use App\Services\DeepSeekService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class DeepSeekServiceTest extends TestCase
{
    public function test_is_configured_returns_false_when_api_key_is_empty_or_whitespace(): void
    {
        config(['services.deepseek.api_key' => '']);
        $service = app(DeepSeekService::class);
        $this->assertFalse($service->isConfigured());

        config(['services.deepseek.api_key' => '   ']);
        $this->assertFalse($service->isConfigured());

        config(['services.deepseek.api_key' => 'sk-test-key']);
        $this->assertTrue($service->isConfigured());
    }

    public function test_chat_json_sends_deepseek_flash_payload_per_api_docs(): void
    {
        config([
            'services.deepseek.api_key' => 'sk-test-secret',
            'services.deepseek.base_url' => 'https://api.deepseek.com',
            'services.deepseek.model' => 'deepseek-flash',
            'services.deepseek.thinking_enabled' => false,
        ]);

        Http::fake([
            'https://api.deepseek.com/chat/completions' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => json_encode(['status' => 'ok', 'category' => 'pantai']),
                        ],
                        'finish_reason' => 'stop',
                    ],
                ],
            ], 200),
        ]);

        $service = app(DeepSeekService::class);
        $decoded = $service->chatJson('Jawab dalam JSON.', 'Pantai di Bali', [
            'max_tokens' => 400,
            'temperature' => 0.3,
        ]);

        $this->assertSame('ok', $decoded['status']);
        $this->assertSame('pantai', $decoded['category']);

        Http::assertSent(function (Request $request): bool {
            $body = $request->data();

            return $request->url() === 'https://api.deepseek.com/chat/completions'
                && $request->hasHeader('Authorization', 'Bearer sk-test-secret')
                && ($body['model'] ?? null) === 'deepseek-flash'
                && ($body['response_format']['type'] ?? null) === 'json_object'
                && ($body['thinking']['type'] ?? null) === 'disabled'
                && ($body['max_tokens'] ?? null) === 400
                && ($body['temperature'] ?? null) === 0.3;
        });
    }

    public function test_chat_json_throws_graceful_error_on_whitespace_only_response(): void
    {
        config([
            'services.deepseek.api_key' => 'sk-test-secret',
            'services.deepseek.base_url' => 'https://api.deepseek.com',
            'services.deepseek.model' => 'deepseek-flash',
        ]);

        Http::fake([
            'https://api.deepseek.com/chat/completions' => Http::response([
                'choices' => [
                    [
                        'message' => ['content' => '    '],
                        'finish_reason' => 'stop',
                    ],
                ],
            ], 200),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Trippin Assistant tidak menghasilkan respons yang valid');

        app(DeepSeekService::class)->chatJson('Output JSON.', 'Test');
    }

    public function test_chat_maps_deepseek_http_errors_and_connection_failures(): void
    {
        config([
            'services.deepseek.api_key' => 'sk-test-secret',
            'services.deepseek.base_url' => 'https://api.deepseek.com',
            'services.deepseek.model' => 'deepseek-flash',
        ]);

        Http::fake([
            'https://api.deepseek.com/chat/completions' => Http::response([
                'error' => ['type' => 'insufficient_balance'],
            ], 402),
        ]);

        try {
            app(DeepSeekService::class)->chatJson('Output JSON.', 'Test');
            $this->fail('Expected RuntimeException for HTTP 402.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Kuota layanan Trippin Assistant', $exception->getMessage());
        }

        Http::fake(function (): never {
            throw new ConnectionException('Network unreachable');
        });

        try {
            app(DeepSeekService::class)->chatJson('Output JSON.', 'Test');
            $this->fail('Expected RuntimeException for ConnectionException.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('tidak dapat dihubungi', $exception->getMessage());
        }
    }
}
