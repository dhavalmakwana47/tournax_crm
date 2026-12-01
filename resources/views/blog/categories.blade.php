@extends('layouts.app')
@section('title', 'Blog Categories')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <a href="{{ route('admin.blog.index') }}">Blog &amp; News</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">Categories</span>
@endsection

@section('content')
<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">Blog Categories</h1>
        <p class="page-subtitle">Powers SEO category pages like /blog/category/bgmi and /blog/category/guides</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.blog.index') }}" class="btn btn-muted btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Articles
        </a>
    </div>
</div>

@if($errors->any())
    <div class="tx-alert tx-alert-danger mb-4">
        {{ $errors->first() }}
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card-dark p-4">
            <h5 class="fw-bold mb-3">Add Category</h5>
            <form method="POST" action="{{ route('admin.blog.categories.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label fw-semibold">Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control bg-dark text-light border-secondary" placeholder="e.g. BGMI" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Slug <span class="text-muted small">(auto if blank)</span></label>
                    <input type="text" name="slug" class="form-control bg-dark text-light border-secondary" placeholder="bgmi">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">SEO Description</label>
                    <textarea name="description" rows="2" class="form-control bg-dark text-light border-secondary" placeholder="Latest BGMI updates, scrim guides & tournament breakdowns."></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Sort Order</label>
                    <input type="number" name="sort_order" value="0" min="0" class="form-control bg-dark text-light border-secondary">
                </div>
                <button type="submit" class="btn btn-accent w-100 fw-semibold">
                    <i class="bi bi-plus-lg me-1"></i> Create Category
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card-dark p-4">
            <h5 class="fw-bold mb-3">Existing Categories</h5>
            @if($categories->isEmpty())
                <p class="text-secondary small mb-0">No blog categories yet. Create categories like <code>bgmi</code>, <code>valorant</code>, or <code>guides</code>.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-dark align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>URL Path</th>
                                <th>Articles</th>
                                <th>Order</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($categories as $category)
                            <tr>
                                <td class="fw-semibold">{{ $category->name }}</td>
                                <td><code>/blog/category/{{ $category->slug }}</code></td>
                                <td><span class="badge badge-muted">{{ $category->posts_count ?? 0 }}</span></td>
                                <td>{{ $category->sort_order }}</td>
                                <td class="text-end">
                                    <a href="{{ route('blog.category', $category->slug) }}" target="_blank" class="btn btn-sm btn-muted" title="View Public">
                                        <i class="bi bi-box-arrow-up-right"></i>
                                    </a>
                                    <form method="POST" action="{{ route('admin.blog.categories.destroy', $category->id) }}" class="d-inline" onsubmit="return confirm('Delete this category? Posts will stay intact as Uncategorized.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger-soft" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

