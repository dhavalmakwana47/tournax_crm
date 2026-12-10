<?php

declare(strict_types=1);

namespace App\Services\Ocr;

use App\Exceptions\MatchException;
use App\Services\Ocr\Contracts\MatchScoreboardOcrDriverInterface;
use Gemini;
use Gemini\Contracts\ClientContract;
use Gemini\Data\Blob;
use Gemini\Data\GenerationConfig;
use Gemini\Enums\MimeType;
use Gemini\Enums\ResponseMimeType;
use Gemini\Laravel\Exceptions\MissingApiKey;
use GuzzleHttp\Client as GuzzleClient;
use Illuminate\Support\Facades\Log;
use Throwable;

class GeminiScoreboardOcrDriver implements MatchScoreboardOcrDriverInterface
{
    public function extractFromImages(array $imagePaths, array $context = []): array
    {
        if ($imagePaths === []) {
            return [];
        }

        $personalKey = isset($context['api_key']) && is_string($context['api_key']) && trim($context['api_key']) !== ''
            ? trim($context['api_key'])
            : null;
        $client = $this->resolveClient($personalKey);
        $model  = (string) config('services.ocr.gemini_model', 'gemini-3.5-flash-lite');
        $prompt = $this->buildPrompt($context);
        $config = new GenerationConfig(
            temperature: 0.0,
            responseMimeType: ResponseMimeType::APPLICATION_JSON,
        );

        $results = [];
        foreach ($imagePaths as $index => $path) {
            $extracted = $this->extractSingleImage($client, $model, $config, $prompt, $path, $index);
            $results[] = [
                'image_index' => $index,
                'lines'       => $extracted['lines'],
                'usage'       => $extracted['usage'],
            ];
        }

        return $results;
    }

    private function resolveClient(?string $personalApiKey = null): ClientContract
    {
        if ($personalApiKey !== null) {
            $timeout = (int) config('gemini.request_timeout', 45);
            $baseUrl = config('gemini.base_url');
            $factory = Gemini::factory()
                ->withApiKey($personalApiKey)
                ->withHttpClient(new GuzzleClient(['timeout' => $timeout]));

            if (is_string($baseUrl) && $baseUrl !== '') {
                $factory->withBaseUrl($baseUrl);
            }

            return $factory->make();
        }

        try {
            return app(ClientContract::class);
        } catch (MissingApiKey) {
            throw new MatchException(
                'Google Gemini API key is not configured. Add your own key in Profile Settings or set GEMINI_API_KEY in .env.',
                422,
            );
        }
    }

    /**
     * @return array{
     *   lines: list<array{column: string, raw_text: string, ign_guess: string, finishes: ?int, detected_rank: ?int}>,
     *   usage: array{prompt_tokens: int, candidates_tokens: int, total_tokens: int, model: string}
     * }
     */
    private function extractSingleImage(
        ClientContract $client,
        string $model,
        GenerationConfig $config,
        string $prompt,
        string $path,
        int $imageIndex,
    ): array {
        $bytes = @file_get_contents($path);
        if (! is_string($bytes) || $bytes === '') {
            throw new MatchException('Unable to read uploaded screenshot image.', 422);
        }

        $blob = new Blob(
            mimeType: $this->detectMimeType($path),
            data: base64_encode($bytes),
        );

        try {
            $response = $client->generativeModel($model)
                ->withGenerationConfig($config)
                ->generateContent([$prompt, $blob]);

            $usage = $response->usageMetadata;

            return [
                'lines' => $this->decodeResponse($response->text()),
                'usage' => [
                    'prompt_tokens'     => (int) ($usage->promptTokenCount ?? 0),
                    'candidates_tokens' => (int) ($usage->candidatesTokenCount ?? 0),
                    'total_tokens'      => (int) ($usage->totalTokenCount ?? 0),
                    'model'             => $model,
                ],
            ];
        } catch (MatchException $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::warning('Gemini Vision OCR failed', [
                'image_index' => $imageIndex,
                'error'       => $e->getMessage(),
            ]);

            throw new MatchException('Google Gemini Vision OCR failed: ' . $e->getMessage(), 422);
        }
    }

    /**
     * @param array<string, mixed> $context
     */
    private function buildPrompt(array $context): string
    {
        $rosterHint = '';
        $names      = array_values(array_filter(array_map('strval', (array) ($context['roster_names'] ?? []))));
        if ($names !== []) {
            $rosterHint = "\nRegistered player IGN hints for disambiguation only (never invent players absent from the image): "
                . implode(', ', array_slice($names, 0, 120));
        }

        return <<<PROMPT
Extract all player scoreboard rows from this esports match result screenshot (handles BGMI, PUBG Mobile, Free Fire, CODM 2-column scoreboards or single-squad summary tables).
Return ONLY valid JSON matching this schema:
{"rows":[{"column":"left"|"right"|"summary","ign_guess":"exact player name text","finishes":0,"detected_rank":1}]}

Rules:
- Read every visible player row top-to-bottom per column.
- Set "column" to "summary" for a single-squad table (e.g. Player | Eliminations | Assists), or "left"/"right" for 2-column boards.
- "finishes" must be an integer (eliminations/kills) or null if unreadable.
- "detected_rank" must be the squad rank integer (1-100) where shown on the badge/card/banner (including rank 1 gold/wing badges), or null if no rank belongs to that row.{$rosterHint}
PROMPT;
    }

    /**
     * @return list<array{column: string, raw_text: string, ign_guess: string, finishes: ?int, detected_rank: ?int}>
     */
    private function decodeResponse(string $rawJson): array
    {
        $clean   = trim((string) preg_replace('/^```(?:json)?|```$/m', '', trim($rawJson)));
        $decoded = json_decode($clean, true);

        if (! is_array($decoded) || ! isset($decoded['rows']) || ! is_array($decoded['rows'])) {
            Log::warning('Gemini Vision OCR returned unexpected JSON payload', [
                'payload_preview' => mb_substr($rawJson, 0, 500),
            ]);

            return [];
        }

        $lines = [];
        foreach ($decoded['rows'] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $ign = trim((string) ($row['ign_guess'] ?? ''));
            $finishes = isset($row['finishes']) && is_numeric($row['finishes'])
                ? max(0, (int) $row['finishes'])
                : null;
            $rank = isset($row['detected_rank']) && is_numeric($row['detected_rank'])
                ? (int) $row['detected_rank']
                : null;
            if ($rank !== null && ($rank < 1 || $rank > 100)) {
                $rank = null;
            }

            if ($ign === '' && $finishes === null) {
                continue;
            }

            $column  = in_array($row['column'] ?? '', ['left', 'right', 'summary', 'full'], true)
                ? (string) $row['column']
                : 'full';
            $rawText = trim($ign . ($finishes !== null ? " {$finishes} finishes" : ''));

            $lines[] = [
                'column'        => $column,
                'raw_text'      => $rawText,
                'ign_guess'     => $ign,
                'finishes'      => $finishes,
                'detected_rank' => $rank,
            ];
        }

        return $lines;
    }

    private function detectMimeType(string $path): MimeType
    {
        $info = @getimagesize($path);
        $mime = is_array($info) ? ($info['mime'] ?? '') : '';

        return match ($mime) {
            'image/png'  => MimeType::IMAGE_PNG,
            'image/webp' => MimeType::IMAGE_WEBP,
            default      => MimeType::IMAGE_JPEG,
        };
    }
}

