<?php

declare(strict_types=1);

namespace App\Services\Ai;

use Gemini;
use Gemini\Contracts\ClientContract;
use Gemini\Laravel\Exceptions\MissingApiKey;
use GuzzleHttp\Client as GuzzleClient;

final class GeminiClientFactory implements GeminiClientFactoryInterface
{
    public function make(?string $personalApiKey): ClientContract
    {
        $key = $personalApiKey !== null ? trim($personalApiKey) : '';
        if ($key === '') {
            $key = trim((string) config('gemini.api_key', ''));
        }

        if ($key === '') {
            throw MissingApiKey::create();
        }

        return $this->buildClient($key);
    }

    private function buildClient(string $apiKey): ClientContract
    {
        $timeout = max(5, (int) config('gemini.request_timeout', 25));
        $baseUrl = config('gemini.base_url');
        $factory = Gemini::factory()
            ->withApiKey($apiKey)
            ->withHttpClient(new GuzzleClient([
                'timeout' => $timeout,
                'connect_timeout' => min(10, $timeout),
            ]));

        if (is_string($baseUrl) && $baseUrl !== '') {
            $factory->withBaseUrl($baseUrl);
        }

        return $factory->make();
    }
}
