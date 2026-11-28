<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\Log;

trait ReadsSecurityLog
{
    protected function securityLogPath(): string
    {
        return base_path(env('SECURITY_LOG_PATH', 'storage/logs/security-testing.log'));
    }

    protected function resetSecurityLog(): void
    {
        Log::forgetChannel('security');
        @unlink($this->securityLogPath());
    }

    /** @return array<int, array<string, mixed>> */
    protected function securityEvents(?string $event = null): array
    {
        if (! is_file($this->securityLogPath())) {
            return [];
        }

        $lines = array_filter(explode("\n", file_get_contents($this->securityLogPath())));
        $events = array_map(fn ($line) => json_decode($line, true, 512, JSON_THROW_ON_ERROR), $lines);

        return array_values(array_filter($events, fn ($e) => $event === null || $e['event'] === $event));
    }
}
