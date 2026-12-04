<?php

namespace App\Services\Ppob;

use InvalidArgumentException;

class PpobManager
{
    public function driver(?string $nama = null): PpobProvider
    {
        $driver = strtolower((string) ($nama ?? config('ppob.driver', 'sandbox')));

        return match ($driver) {
            'sandbox' => new SandboxPpobProvider(),
            'digiflazz' => new DigiflazzPpobProvider(
                username: (string) config('ppob.digiflazz.username', ''),
                apiKey: (string) config('ppob.digiflazz.api_key', ''),
                baseUrl: (string) config('ppob.digiflazz.base_url', 'https://api.digiflazz.com/v1'),
                testing: (bool) config('ppob.digiflazz.testing', true),
                timeout: (int) config('ppob.timeout', 15),
            ),
            default => throw new InvalidArgumentException('Driver PPOB tidak dikenali: '.$driver),
        };
    }
}
