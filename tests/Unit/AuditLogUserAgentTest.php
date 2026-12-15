<?php

namespace Tests\Unit;

use App\Models\AuditLog;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AuditLogUserAgentTest extends TestCase
{
    /**
     * @return array<string, array{?string, string, string, string, bool}>
     */
    public static function userAgentProvider(): array
    {
        return [
            'empty user agent' => [
                null,
                'Perangkat Tidak Dikenal',
                'Tidak diketahui',
                'Tidak diketahui',
                true,
            ],
            'macos chrome desktop' => [
                'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
                'Desktop',
                'macOS',
                'Chrome',
                true,
            ],
            'windows edge desktop' => [
                'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0.0.0 Safari/537.36 Edg/124.0.0.0',
                'Desktop',
                'Windows',
                'Microsoft Edge',
                true,
            ],
            'iphone safari mobile' => [
                'Mozilla/5.0 (iPhone; CPU iPhone OS 17_4 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.4 Mobile/15E148 Safari/604.1',
                'Mobile',
                'iOS',
                'Safari',
                false,
            ],
            'ipad safari tablet' => [
                'Mozilla/5.0 (iPad; CPU OS 17_4 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.4 Safari/604.1',
                'Tablet',
                'iOS',
                'Safari',
                false,
            ],
            'android mobile chrome' => [
                'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Mobile Safari/537.36',
                'Mobile',
                'Android',
                'Chrome',
                false,
            ],
            'android tablet firefox' => [
                'Mozilla/5.0 (Linux; Android 14; Tab S9) Gecko/124.0 Firefox/124.0',
                'Tablet',
                'Android',
                'Firefox',
                false,
            ],
            'linux opera desktop' => [
                'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/124.0.0.0 Safari/537.36 OPR/109.0.0.0',
                'Desktop',
                'Linux',
                'Opera',
                true,
            ],
        ];
    }

    #[DataProvider('userAgentProvider')]
    public function test_parses_user_agent_accurately(
        ?string $userAgent,
        string $expectedDevice,
        string $expectedPlatform,
        string $expectedBrowser,
        bool $expectedDesktop,
    ): void {
        $parsed = AuditLog::parseUserAgent($userAgent);

        $this->assertSame($expectedDevice, $parsed['device']);
        $this->assertSame($expectedPlatform, $parsed['platform']);
        $this->assertSame($expectedBrowser, $parsed['browser']);
        $this->assertSame($expectedDesktop, $parsed['is_desktop']);
    }
}
