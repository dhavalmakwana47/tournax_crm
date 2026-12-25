<?php

declare(strict_types=1);

namespace App\Exceptions;

use DomainException;

class IncompleteChildrenException extends DomainException
{
    /**
     * @param  list<string>  $incompleteNames
     */
    public function __construct(
        string $message,
        public readonly string $parentType,
        public readonly string $childType,
        public readonly int $incompleteCount,
        public readonly array $incompleteNames = [],
        int $code = 422,
    ) {
        parent::__construct($message, $code);
    }
}

