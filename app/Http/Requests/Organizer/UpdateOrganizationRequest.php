<?php

declare(strict_types=1);

namespace App\Http\Requests\Organizer;

use App\Enums\RoleEnum;
use App\Rules\MaxRichTextLength;
use Illuminate\Foundation\Http\FormRequest;

class UpdateOrganizationRequest extends FormRequest
{
    public const DESCRIPTION_MAX_LENGTH = 10000;
    public const DESCRIPTION_RAW_MAX_LENGTH = 50000;
    public const CONTACT_EMAIL_MAX_LENGTH = 255;
    public const LOGO_MAX_KB = 100;
    public const MAX_LINKS = 4;
    public const LINK_TITLE_MAX_LENGTH = 20;
    public const LINK_URL_MAX_LENGTH = 200;

    public function authorize(): bool
    {
        return $this->user()?->hasRole(RoleEnum::Organizer->value) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $updates = [];

        if ($this->has('remove_logo')) {
            $updates['remove_logo'] = filter_var(
                $this->input('remove_logo'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE
            );
        }

        if (is_string($this->input('organization_description'))) {
            // Browsers convert textarea LF newlines to CRLF on multipart/form-data submit; normalize before max:10000 check
            $updates['organization_description'] = str_replace(
                ["\r\n", "\r"],
                "\n",
                $this->input('organization_description')
            );
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    public function rules(): array
    {
        return [
            'organization_name'        => ['required', 'string', 'min:2', 'max:150'],
            'contact_email'            => ['nullable', 'string', 'email:rfc', 'max:' . self::CONTACT_EMAIL_MAX_LENGTH],
            'organization_description' => [
                'nullable',
                'string',
                'max:' . self::DESCRIPTION_RAW_MAX_LENGTH,
                new MaxRichTextLength(
                    self::DESCRIPTION_MAX_LENGTH,
                    'Organisation description cannot exceed 10,000 characters.',
                ),
            ],
            'logo'                     => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:' . self::LOGO_MAX_KB],
            'remove_logo'              => ['nullable', 'boolean'],
            'links'                    => ['nullable', 'array', 'max:' . self::MAX_LINKS],
            'links.*.title'            => ['required', 'string', 'min:1', 'max:' . self::LINK_TITLE_MAX_LENGTH],
            'links.*.url'              => ['required', 'url:http,https', 'max:' . self::LINK_URL_MAX_LENGTH],
        ];
    }

    public function messages(): array
    {
        return [
            'organization_name.required'   => 'Please enter your organisation name.',
            'contact_email.email'          => 'Please enter a valid contact email address.',
            'organization_description.max' => 'Organisation description formatting markup exceeds the allowed storage limit.',
            'logo.image'                   => 'Organisation logo must be an image file.',
            'logo.mimes'                   => 'Organisation logo must be a PNG, JPG, JPEG, or WebP image.',
            'logo.max'                     => 'Organisation logo cannot exceed 100 KB.',
            'links.max'                    => 'You can add a maximum of 4 links.',
            'links.*.title.required'       => 'Please enter a link title.',
            'links.*.title.max'            => 'Link title cannot exceed 20 characters.',
            'links.*.url.required'         => 'Please enter a link URL.',
            'links.*.url.url'              => 'Please enter a valid URL starting with http:// or https://.',
            'links.*.url.max'              => 'Link URL cannot exceed 200 characters.',
        ];
    }

    public function attributes(): array
    {
        return [
            'organization_name'        => 'organisation name',
            'contact_email'            => 'contact email',
            'organization_description' => 'organisation description',
            'logo'                     => 'organisation logo',
            'links'                    => 'links',
            'links.*.title'            => 'link title',
            'links.*.url'              => 'link URL',
        ];
    }
}
