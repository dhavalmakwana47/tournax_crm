<?php

declare(strict_types=1);

namespace App\DTOs\Organizer;

use App\Services\RichTextSanitizer;
use Illuminate\Http\UploadedFile;

final readonly class UpdateOrganizationDTO
{
    /**
     * @param list<OrganizationLinkDTO> $links
     */
    public function __construct(
        public string $organizationName,
        public ?string $organizationDescription,
        public array $links = [],
        public ?string $contactEmail = null,
        public ?UploadedFile $logo = null,
        public bool $removeLogo = false,
    ) {}

    public static function fromArray(array $data, ?UploadedFile $logo = null): self
    {
        $sanitizer = new RichTextSanitizer();
        $description = isset($data['organization_description'])
            ? $sanitizer->sanitize((string) $data['organization_description'])
            : null;

        $contactEmail = isset($data['contact_email'])
            ? trim((string) $data['contact_email'])
            : '';

        $links = [];
        foreach (array_values((array) ($data['links'] ?? [])) as $index => $link) {
            if (! is_array($link)) {
                continue;
            }

            $links[] = new OrganizationLinkDTO(
                title: trim((string) ($link['title'] ?? '')),
                url: trim((string) ($link['url'] ?? '')),
                sortOrder: $index,
            );
        }

        return new self(
            organizationName:        trim((string) $data['organization_name']),
            organizationDescription: $description,
            links:                   $links,
            contactEmail:            $contactEmail !== '' ? $contactEmail : null,
            logo:                    $logo ?? (($data['logo'] ?? null) instanceof UploadedFile ? $data['logo'] : null),
            removeLogo:              filter_var($data['remove_logo'] ?? false, FILTER_VALIDATE_BOOLEAN),
        );
    }
}
