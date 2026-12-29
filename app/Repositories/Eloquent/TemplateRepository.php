<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\TemplateCategoryTypeEnum;
use App\Models\Template;
use App\Repositories\Contracts\TemplateRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class TemplateRepository implements TemplateRepositoryInterface
{
    /**
     * @return Collection<int, Template>
     */
    public function listByCategory(?TemplateCategoryTypeEnum $category = null): Collection
    {
        return Template::query()
            ->when($category !== null, static fn ($q) => $q->where('category_type', $category->value))
            ->orderByDesc('updated_at')
            ->get();
    }

    /**
     * @param list<int> $ids
     * @return Collection<int, Template>
     */
    public function listForExport(?TemplateCategoryTypeEnum $category = null, array $ids = []): Collection
    {
        return Template::query()
            ->when($category !== null, static fn ($q) => $q->where('category_type', $category->value))
            ->when($ids !== [], static fn ($q) => $q->whereIn('id', $ids))
            ->orderBy('id')
            ->get();
    }

    public function findByNameAndCategory(string $name, TemplateCategoryTypeEnum $category): ?Template
    {
        return Template::query()
            ->where('name', $name)
            ->where('category_type', $category->value)
            ->first();
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function create(array $attributes): Template
    {
        return Template::query()->create($attributes);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function update(Template $template, array $attributes): Template
    {
        $template->fill($attributes);
        $template->save();

        return $template;
    }

    public function delete(Template $template): bool
    {
        return (bool) $template->delete();
    }
}

