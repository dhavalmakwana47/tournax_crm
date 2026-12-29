<?php

declare(strict_types=1);

namespace App\DTO;

final readonly class TemplateImportResultDTO
{
    /**
     * @param list<string> $errors
     */
    public function __construct(
        public int $created,
        public int $updated,
        public int $skipped,
        public int $failed,
        public array $errors = [],
    ) {}

    /**
     * @return array{created: int, updated: int, skipped: int, failed: int}
     */
    public function summary(): array
    {
        return [
            'created' => $this->created,
            'updated' => $this->updated,
            'skipped' => $this->skipped,
            'failed'  => $this->failed,
        ];
    }

    public function message(): string
    {
        $parts = [];
        if ($this->created > 0) {
            $parts[] = "{$this->created} created";
        }
        if ($this->updated > 0) {
            $parts[] = "{$this->updated} updated";
        }
        if ($this->skipped > 0) {
            $parts[] = "{$this->skipped} skipped";
        }
        if ($this->failed > 0) {
            $parts[] = "{$this->failed} failed";
        }

        return $parts === []
            ? 'No templates were processed.'
            : 'Import completed: ' . implode(', ', $parts) . '.';
    }
}

