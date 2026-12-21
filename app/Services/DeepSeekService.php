<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class DeepSeekService
{
    public function isConfigured(): bool
    {
        return $this->apiKey() !== '';
    }

    public function apiKey(): string
    {
        return trim((string) config('services.deepseek.api_key', ''));
    }

    public function baseUrl(): string
    {
        $configured = trim((string) config('services.deepseek.base_url', 'https://api.deepseek.com'));

        return rtrim($configured !== '' ? $configured : 'https://api.deepseek.com', '/');
    }

    public function model(): string
    {
        $configured = trim((string) config('services.deepseek.model', 'deepseek-flash'));

        return $configured !== '' ? $configured : 'deepseek-flash';
    }

    public function timeout(): int
    {
        return max(5, (int) config('services.deepseek.timeout', 30));
    }

    public function isThinkingEnabled(): bool
    {
        return (bool) config('services.deepseek.thinking_enabled', false);
    }

    /**
     * Sanitasi teks input pengguna sebelum dimasukkan ke prompt AI.
     */
    public function sanitizeForPrompt(?string $input, int $maxLength = 500): string
    {
        if ($input === null) {
            return '';
        }

        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', ' ', $input) ?? '';
        $clean = preg_replace('/\s+/u', ' ', trim($clean)) ?? '';

        return Str::limit($clean, $maxLength, '');
    }

    /**
     * Mengirim permintaan chat completion ke DeepSeek API dan mengembalikan teks jawaban.
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     * @param  array{
     *     max_tokens?: int,
     *     temperature?: float,
     *     json_mode?: bool,
     *     thinking_enabled?: bool
     * }  $options
     *
     * @throws RuntimeException
     */
    public function chat(array $messages, array $options = []): string
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Layanan Trippin Assistant belum diaktifkan.');
        }

        $thinkingEnabled = array_key_exists('thinking_enabled', $options)
            ? (bool) $options['thinking_enabled']
            : $this->isThinkingEnabled();

        $payload = [
            'model' => $this->model(),
            'messages' => $messages,
            'max_tokens' => max(128, (int) ($options['max_tokens'] ?? 1500)),
            'thinking' => [
                'type' => $thinkingEnabled ? 'enabled' : 'disabled',
            ],
        ];

        if (($options['json_mode'] ?? false) === true) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        if (! $thinkingEnabled && isset($options['temperature']) && is_numeric($options['temperature'])) {
            $payload['temperature'] = max(0.0, min(2.0, (float) $options['temperature']));
        }

        $endpoint = $this->baseUrl().'/chat/completions';

        try {
            $response = Http::withToken($this->apiKey())
                ->acceptJson()
                ->asJson()
                ->connectTimeout(8)
                ->timeout($this->timeout())
                ->post($endpoint, $payload);
        } catch (ConnectionException $exception) {
            Log::warning('DeepSeek API connection failed.', [
                'model' => $this->model(),
                'message' => $exception->getMessage(),
            ]);

            throw new RuntimeException('Layanan Trippin Assistant sedang tidak dapat dihubungi. Silakan coba beberapa saat lagi.', 0, $exception);
        }

        if (! $response->successful()) {
            $status = $response->status();

            Log::warning('DeepSeek API returned error response.', [
                'model' => $this->model(),
                'status' => $status,
                'error_type' => $response->json('error.type'),
                'error_code' => $response->json('error.code'),
            ]);

            throw new RuntimeException($this->mapHttpErrorMessage($status));
        }

        $content = $response->json('choices.0.message.content');

        if (! is_string($content) || trim($content) === '') {
            Log::warning('DeepSeek API returned empty or whitespace-only content.', [
                'model' => $this->model(),
                'finish_reason' => $response->json('choices.0.finish_reason'),
            ]);

            throw new RuntimeException('Trippin Assistant tidak menghasilkan respons yang valid. Silakan coba lagi.');
        }

        return trim($content);
    }

    /**
     * Mengirim permintaan JSON Output mode ke DeepSeek API dan mengembalikan array hasil decode.
     *
     * @param  array{
     *     max_tokens?: int,
     *     temperature?: float,
     *     thinking_enabled?: bool
     * }  $options
     * @return array<string, mixed>
     *
     * @throws RuntimeException
     */
    public function chatJson(string $systemPrompt, string $userPrompt, array $options = []): array
    {
        if (stripos($systemPrompt, 'json') === false) {
            $systemPrompt .= "\nSelalu jawab dalam format JSON object yang valid.";
        }

        $raw = $this->chat([
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt],
        ], array_merge($options, ['json_mode' => true]));

        $cleaned = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($raw)) ?? trim($raw);
        $decoded = json_decode($cleaned, true);

        if (! is_array($decoded)) {
            Log::warning('DeepSeek API JSON parsing failed.', [
                'model' => $this->model(),
                'json_error' => json_last_error_msg(),
            ]);

            throw new RuntimeException('Format respons Trippin Assistant tidak dapat diproses. Silakan coba lagi.');
        }

        return $decoded;
    }

    private function mapHttpErrorMessage(int $status): string
    {
        return match ($status) {
            400, 422 => 'Permintaan ke Trippin Assistant tidak valid. Silakan periksa input Anda.',
            401 => 'Konfigurasi layanan Trippin Assistant tidak valid.',
            402 => 'Kuota layanan Trippin Assistant saat ini tidak mencukupi.',
            429 => 'Layanan Trippin Assistant sedang sibuk. Coba lagi dalam beberapa detik.',
            500, 503, 504 => 'Layanan Trippin Assistant sedang mengalami gangguan sementara. Silakan coba lagi nanti.',
            default => 'Terjadi kendala saat menghubungi Trippin Assistant. Silakan coba lagi.',
        };
    }
}
