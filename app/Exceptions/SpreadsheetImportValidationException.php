<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class SpreadsheetImportValidationException extends ValidationException
{
    /**
     * @param array<string, mixed> $report
     */
    public function __construct(
        ValidatorContract $validator,
        public readonly array $report = [],
        ?Response $response = null,
        string $errorBag = 'default',
    ) {
        parent::__construct($validator, $response, $errorBag);
    }

    /**
     * @param array<string, string|list<string>> $messages
     * @param array<string, mixed> $report
     */
    public static function withReport(array $messages, array $report): self
    {
        $validator = Validator::make([], []);

        foreach ($messages as $key => $value) {
            foreach ((array) $value as $line) {
                $validator->errors()->add($key, $line);
            }
        }

        return new self($validator, $report);
    }
}

