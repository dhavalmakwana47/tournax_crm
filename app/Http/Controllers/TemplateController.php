<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\TemplateCategoryTypeEnum;
use App\Models\Template;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TemplateController extends Controller
{
    public function index(): View
    {
        return view('templates.index');
    }

    public function show(Template $template): View
    {
        return view('templates.show', compact('template'));
    }

    public function create(): View
    {
        return view('templates.create', [
            'categoryTypes' => TemplateCategoryTypeEnum::cases(),
        ]);
    }

    public function edit(Template $template): View
    {
        return view('templates.edit', [
            'template'      => $template,
            'categoryTypes' => TemplateCategoryTypeEnum::cases(),
        ]);
    }

    public function datatable(): JsonResponse
    {
        $templates = Template::orderBy('updated_at', 'desc')->get();

        $data = $templates->map(fn(Template $t) => [
            'id'            => $t->id,
            'name'          => $t->name,
            'category_type' => $t->category_type?->value ?? $t->category_type,
            'thumbnail'     => $t->thumbnail ? url('storage/' . $t->thumbnail) : null,
            'width'         => $t->width,
            'height'        => $t->height,
            'layers_count'  => $t->layers_count,
            'created_at'    => $t->created_at?->toIso8601String(),
            'actions'       => $t->id,
        ]);

        return response()->json(['data' => $data]);
    }
}
