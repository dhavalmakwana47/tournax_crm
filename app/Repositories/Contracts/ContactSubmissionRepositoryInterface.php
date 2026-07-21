<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTOs\ContactSubmissionDTO;
use App\Models\ContactSubmission;
use App\Enums\ContactStatus;
use Illuminate\Database\Eloquent\Builder;

interface ContactSubmissionRepositoryInterface
{
    public function create(ContactSubmissionDTO $dto): ContactSubmission;

    public function query(): Builder;

    public function findById(int $id): ContactSubmission;

    public function updateStatus(ContactSubmission $submission, ContactStatus $status): ContactSubmission;

    public function delete(ContactSubmission $submission): bool;
}
