<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\ContactSubmissionDTO;
use App\Models\ContactSubmission;
use App\Repositories\Contracts\ContactSubmissionRepositoryInterface;

class ContactService
{
    public function __construct(
        private readonly ContactSubmissionRepositoryInterface $repository,
    ) {}

    public function create(ContactSubmissionDTO $dto): ContactSubmission
    {
        return $this->repository->create($dto);
    }
}
