<?php

declare(strict_types=1);

namespace App\Rules;

use App\Services\RichTextSanitizer;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final readonly class MaxRichTextLength implements ValidationRule
{
    public function __construct(
        private int $maxLength,
        private ?string $customMessage = null,
        private RichTextSanitizer $sanitizer = new RichTextSanitizer(),
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        if ($this->sanitizer->plainTextLength($value) > $this->maxLength) {
            $fail($this->customMessage ?? sprintf(
                'The :attribute cannot exceed %s characters.',
                number_format($this->maxLength),
            ));
        }
    }
}
