<?php

namespace App\Http\Requests\Widget;

use App\Enums\TemplateStatusEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateWidgetTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('widgets.edit') ?? true;
    }

    public function rules(): array
    {
        $id = $this->route('id') ?? $this->route('widget');

        return [
            'widget_type_id' => 'required|exists:widget_types,id',
            'widget_category_id' => 'nullable|exists:widget_categories,id',
            'name' => 'required|string|max:255',
            'slug' => ['required', 'string', 'max:255', Rule::unique('widget_templates', 'slug')->ignore($id)],
            'description' => 'nullable|string|max:1000',
            'version' => 'required|string|max:20',
            'is_premium' => 'nullable|boolean',
            'min_app_version' => 'nullable|string|max:20',
            'status' => ['required', new Enum(TemplateStatusEnum::class)],
            'is_default' => 'nullable|boolean',
            'colors_config' => 'nullable',
            'layout_config' => 'nullable',
            'typography_config' => 'nullable',
            'animations_config' => 'nullable',
            'preview_thumbnail' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:5120',
            'assets' => 'nullable|array',
            'assets.*.key' => 'nullable|string|max:100',
            'assets.*.file' => 'nullable|file|mimes:png,jpg,jpeg,webp,svg,json,gif|max:10240',
        ];
    }
}
