<?php

declare(strict_types=1);

namespace App\Http\Requests\Template;

use App\DTO\TemplateImportDTO;
use App\Enums\TemplateCategoryTypeEnum;
use App\Enums\TemplateImportModeEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImportTemplatesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file'              => ['nullable', 'file', 'mimes:json,txt', 'max:10240', 'required_without:payload'],
            'payload'           => ['nullable', 'string', 'required_without:file'],
            'duplicate_mode'    => ['nullable', Rule::enum(TemplateImportModeEnum::class)],
            'default_name'      => ['nullable', 'string', 'max:255'],
            'default_category'  => ['nullable', Rule::enum(TemplateCategoryTypeEnum::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required_without'    => 'Upload a JSON file or paste template JSON.',
            'payload.required_without' => 'Paste template JSON or upload a JSON file.',
            'file.mimes'               => 'Only .json files are supported.',
            'file.max'                 => 'The template JSON file must not exceed 10 MB.',
        ];
    }

    public function toDTO(): TemplateImportDTO
    {
        $file = $this->file('file');
        $rawJson = $file !== null
            ? (string) file_get_contents($file->getRealPath())
            : (string) $this->validated('payload');

        $modeValue = $this->validated('duplicate_mode');
        $mode = is_string($modeValue) && $modeValue !== ''
            ? TemplateImportModeEnum::from($modeValue)
            : TemplateImportModeEnum::CreateCopy;

        $categoryValue = $this->validated('default_category');
        $category = is_string($categoryValue) && $categoryValue !== ''
            ? TemplateCategoryTypeEnum::tryFrom($categoryValue)
            : null;

        $defaultName = $this->validated('default_name');

        return new TemplateImportDTO(
            rawJson: $rawJson,
            mode: $mode,
            fallbackName: is_string($defaultName) && trim($defaultName) !== '' ? trim($defaultName) : null,
            fallbackCategory: $category,
        );
    }
}

