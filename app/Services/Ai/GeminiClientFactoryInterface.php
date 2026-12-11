<?php

declare(strict_types=1);

namespace App\Services\Ai;

use Gemini\Contracts\ClientContract;

interface GeminiClientFactoryInterface
{
    public function make(?string $personalApiKey): ClientContract;
}
