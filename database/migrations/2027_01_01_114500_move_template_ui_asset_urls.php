<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const OLD_PREFIX = '/template_assets/slot_list_background/';

    private const NEW_PREFIX = '/template_assets/ui/';

    public function up(): void
    {
        $this->rewriteUiAssetUrls(self::OLD_PREFIX, self::NEW_PREFIX);
    }

    public function down(): void
    {
        $this->rewriteUiAssetUrls(self::NEW_PREFIX, self::OLD_PREFIX);
    }

    private function rewriteUiAssetUrls(string $fromPrefix, string $toPrefix): void
    {
        $pattern = '#' . preg_quote($fromPrefix, '#') . '([^/"\\\\]*_ui_[^"\\\\]*)#';

        DB::table('templates')
            ->select(['id', 'thumbnail', 'json_data'])
            ->orderBy('id')
            ->chunkById(50, function ($rows) use ($pattern, $toPrefix): void {
                foreach ($rows as $row) {
                    $updates = [];

                    if (is_string($row->thumbnail) && $row->thumbnail !== '') {
                        $updatedThumbnail = preg_replace($pattern, $toPrefix . '$1', $row->thumbnail);
                        if (is_string($updatedThumbnail) && $updatedThumbnail !== $row->thumbnail) {
                            $updates['thumbnail'] = $updatedThumbnail;
                        }
                    }

                    if (is_string($row->json_data) && $row->json_data !== '') {
                        $decoded = json_decode($row->json_data, true);
                        if (is_array($decoded)) {
                            $changed = false;
                            $rewritten = $this->rewriteArrayUrls($decoded, $pattern, $toPrefix, $changed);
                            if ($changed) {
                                $updates['json_data'] = json_encode($rewritten, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                            }
                        }
                    }

                    if ($updates !== []) {
                        DB::table('templates')->where('id', $row->id)->update($updates);
                    }
                }
            });
    }

    /**
     * @param array<int|string, mixed> $node
     * @return array<int|string, mixed>
     */
    private function rewriteArrayUrls(array $node, string $pattern, string $toPrefix, bool &$changed): array
    {
        foreach ($node as $key => $value) {
            if (is_array($value)) {
                $node[$key] = $this->rewriteArrayUrls($value, $pattern, $toPrefix, $changed);
                continue;
            }

            if (! is_string($value) || ! str_contains($value, '_ui_')) {
                continue;
            }

            $updated = preg_replace($pattern, $toPrefix . '$1', $value);
            if (is_string($updated) && $updated !== $value) {
                $node[$key] = $updated;
                $changed = true;
            }
        }

        return $node;
    }
};

