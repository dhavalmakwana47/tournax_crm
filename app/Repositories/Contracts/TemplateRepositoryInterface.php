<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\TemplateCategoryTypeEnum;
use App\Models\Template;
use Illuminate\Database\Eloquent\Collection;

interface TemplateRepositoryInterface
{
    /**
     * @return Collection<int, Template>
     */
    public function listByCategory(?TemplateCategoryTypeEnum $category = null): Collection;

    /**
     * @param list<int> $ids
     * @return Collection<int, Template>
     */
    public function listForExport(?TemplateCategoryTypeEnum $category = null, array $ids = []): Collection;

    public function findByNameAndCategory(string $name, TemplateCategoryTypeEnum $category): ?Template;

    /**
     * @param array<string, mixed> $attributes
     */
    public function create(array $attributes): Template;

    /**
     * @param array<string, mixed> $attributes
     */
    public function update(Template $template, array $attributes): Template;

    public function delete(Template $template): bool;
}

