<?php

declare(strict_types=1);

namespace App\Http\Resources\Tournament;

use BackedEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class MatchResultSubmissionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $paths = is_array($this->image_paths) ? array_values($this->image_paths) : [];
        $disk  = Storage::disk('public');

        $type = $this->type instanceof BackedEnum ? (string) $this->type->value : (string) $this->type;
        $status = $this->status instanceof BackedEnum ? (string) $this->status->value : (string) $this->status;

        return [
            'id'             => $this->id,
            'match_id'       => $this->match_id,
            'team_id'        => $this->team_id,
            'team'           => $this->whenLoaded('team', fn (): ?array => $this->team ? [
                'id'         => $this->team->id,
                'name'       => $this->team->name,
                'short_name' => $this->team->short_name,
            ] : null),
            'submitted_by'   => $this->submitted_by,
            'submitter'      => $this->whenLoaded('submittedBy', fn (): ?array => $this->submittedBy ? [
                'id'       => $this->submittedBy->id,
                'name'     => $this->submittedBy->name,
                'username' => $this->submittedBy->username,
                'avatar'   => $this->submittedBy->resolvedAvatarUrl(),
            ] : null),
            'type'           => $type,
            'status'         => $status,
            'claimed_rank'   => $this->claimed_rank,
            'claimed_kills'  => $this->claimed_kills,
            'reason'         => $this->reason,
            'images'         => array_map(
                static fn (string $path, int $index): array => [
                    'index' => $index,
                    'path'  => $path,
                    'url'   => $disk->url($path),
                ],
                $paths,
                array_keys($paths),
            ),
            'reviewed_by'    => $this->reviewed_by,
            'reviewer'       => $this->whenLoaded('reviewer', fn (): ?array => $this->reviewer ? [
                'id'   => $this->reviewer->id,
                'name' => $this->reviewer->name,
            ] : null),
            'reviewed_at'    => $this->reviewed_at?->toIso8601String(),
            'organizer_note' => $this->organizer_note,
            'created_at'     => $this->created_at?->toIso8601String(),
        ];
    }
}

