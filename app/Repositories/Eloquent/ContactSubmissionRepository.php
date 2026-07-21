<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\ContactSubmissionDTO;
use App\Models\ContactSubmission;
use App\Enums\ContactStatus;
use App\Repositories\Contracts\ContactSubmissionRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;

class ContactSubmissionRepository implements ContactSubmissionRepositoryInterface
{
    public function create(ContactSubmissionDTO $dto): ContactSubmission
    {
        return ContactSubmission::create([
            'name'    => $dto->name,
            'email'   => $dto->email,
            'subject' => $dto->subject,
            'message' => $dto->message,
            'status'  => $dto->status,
        ]);
    }

    public function query(): Builder
    {
        return ContactSubmission::query();
    }

    public function findById(int $id): ContactSubmission
    {
        return ContactSubmission::findOrFail($id);
    }

    public function updateStatus(ContactSubmission $submission, ContactStatus $status): ContactSubmission
    {
        $submission->update(['status' => $status->value]);
        return $submission;
    }

    public function delete(ContactSubmission $submission): bool
    {
        return (bool) $submission->delete();
    }
}
