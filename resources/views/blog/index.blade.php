@extends('layouts.app')
@section('title', 'Blog & News')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">Blog &amp; News</span>
@endsection

@push('styles')
<style>
    .blog-stat-card {
        min-width: 0;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .blog-stat-sub {
        color: var(--text-muted);
        font-size: .72rem;
        line-height: 1.35;
    }
    .blog-article-cell {
        min-width: 210px;
        max-width: 300px;
        white-space: normal;
        word-break: break-word;
    }
    .blog-article-slug {
        display: block;
        font-size: .72rem;
        color: var(--text-muted);
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        max-width: 100%;
    }
    #blogTable th,
    #blogTable td.blog-nowrap {
        white-space: nowrap;
    }
    @media (max-width: 575px) {
        .blog-stat-card {
            padding: .75rem !important;
        }
        .blog-stat-value {
            font-size: 1.25rem !important;
        }
    }
</style>
@endpush

@section('content')
<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">Esports Blog &amp; News Hub</h1>
        <p class="page-subtitle">Publish news, patch notes, scrim guides, and organizer playbooks with view analytics</p>
    </div>
    <div class="page-actions d-flex flex-wrap gap-2">
        <a href="{{ url('/blog') }}" target="_blank" class="btn btn-muted btn-sm">
            <i class="bi bi-box-arrow-up-right me-1"></i> Public Hub
        </a>
        <a href="{{ route('admin.blog.categories') }}" class="btn btn-muted btn-sm">
            <i class="bi bi-folder2-open me-1"></i> Categories
        </a>
        <a href="{{ route('admin.blog.create') }}" class="btn btn-accent btn-sm">
            <i class="bi bi-plus-lg me-1"></i> New Article
        </a>
    </div>
</div>

{{-- Stats Summary Cards (including Total Views) --}}
<div class="row g-2 g-sm-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card-dark p-3 h-100 blog-stat-card">
            <div class="text-secondary small fw-semibold text-uppercase">Total Articles</div>
            <div class="fs-4 fw-bold mt-1 blog-stat-value">{{ number_format($stats['totalPosts'] ?? 0) }}</div>
            <div class="blog-stat-sub">{{ $stats['publishedPosts'] ?? 0 }} live · {{ $stats['draftPosts'] ?? 0 }} drafts</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card-dark p-3 h-100 blog-stat-card">
            <div class="text-secondary small fw-semibold text-uppercase">Total Views</div>
            <div class="fs-4 fw-bold mt-1 blog-stat-value" style="color: var(--accent);">
                <i class="bi bi-eye me-1"></i>{{ number_format($stats['totalViews'] ?? 0) }}
            </div>
            <div class="blog-stat-sub">Across all articles</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card-dark p-3 h-100 blog-stat-card">
            <div class="text-secondary small fw-semibold text-uppercase">Published</div>
            <div class="fs-4 fw-bold mt-1 blog-stat-value text-success">{{ number_format($stats['publishedPosts'] ?? 0) }}</div>
            <div class="blog-stat-sub">Live on /blog &amp; /news</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card-dark p-3 h-100 blog-stat-card">
            <div class="text-secondary small fw-semibold text-uppercase">Top Article</div>
            <div class="fw-bold mt-1 text-truncate" title="{{ $stats['topPostTitle'] ?? 'None yet' }}">
                {{ $stats['topPostTitle'] ?: '—' }}
            </div>
            <div class="blog-stat-sub">{{ number_format($stats['topPostViews'] ?? 0) }} views</div>
        </div>
    </div>
</div>

<div class="card-dark p-2 p-sm-3">
    <div class="table-responsive-tx">
        <table id="blogTable" class="table table-dark w-100">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Article</th>
                    <th>Type</th>
                    <th>Category</th>
                    <th>Game</th>
                    <th>Views</th>
                    <th>Status</th>
                    <th>Published</th>
                    <th>Actions</th>
                </tr>
            </thead>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
const blogTable = $('#blogTable').DataTable({
    scrollX: true,
    autoWidth: false,
    processing: true,
    serverSide: true,
    ajax: '{{ route('admin.blog.datatable') }}',
    columns: [
        { data: 'id', name: 'id', visible: false, searchable: false },
        {
            data: 'title',
            name: 'title',
            className: 'blog-article-cell',
            render: (v, t, r) => {
                const feat = r.is_featured
                    ? `<span class="badge ms-1" style="background:rgba(249,115,22,.18);color:#fb923c;font-size:.65rem;">Featured</span>`
                    : '';
                return `<div class="blog-article-cell">
                    <div style="font-weight:600;line-height:1.35;">${escapeHtml(v)} ${feat}</div>
                    <code class="blog-article-slug">/blog/${escapeHtml(r.slug)}</code>
                </div>`;
            }
        },
        {
            data: 'post_type_label',
            name: 'post_type',
            className: 'blog-nowrap',
            render: v => `<span class="badge badge-muted">${escapeHtml(v)}</span>`
        },
        {
            data: 'category_name',
            name: 'blog_category_id',
            searchable: false,
            className: 'blog-nowrap',
            render: v => `<span class="text-secondary">${escapeHtml(v)}</span>`
        },
        {
            data: 'game_name',
            name: 'game_id',
            searchable: false,
            className: 'blog-nowrap',
            render: v => `<span class="badge badge-muted">${escapeHtml(v)}</span>`
        },
        {
            data: 'views_count',
            name: 'views_count',
            searchable: false,
            className: 'blog-nowrap',
            render: v => `<span class="badge" style="background:rgba(59,130,246,.15);color:#93c5fd;font-size:.75rem;">
                <i class="bi bi-eye me-1"></i>${Number(v || 0).toLocaleString()}
            </span>`
        },
        {
            data: 'status_value',
            name: 'status',
            className: 'blog-nowrap',
            render: v => v === 'published'
                ? `<span class="badge badge-success"><i class="bi bi-check-circle me-1"></i>Published</span>`
                : `<span class="badge badge-muted"><i class="bi bi-file-earmark me-1"></i>Draft</span>`
        },
        {
            data: 'published_at',
            name: 'published_at',
            className: 'blog-nowrap',
            render: v => v ? new Date(v).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) : '—'
        },
        {
            data: 'actions',
            name: 'actions',
            orderable: false,
            searchable: false,
            className: 'blog-nowrap',
            render: (id, t, r) => {
                const liveLink = r.status_value === 'published'
                    ? `<a href="/blog/${encodeURIComponent(r.slug)}" target="_blank" class="btn btn-sm btn-muted" style="padding:.25rem .45rem;" title="View Public Article"><i class="bi bi-box-arrow-up-right" style="font-size:.8rem;"></i></a>`
                    : '';
                const edit = `<a href="/admin/blog/${id}/edit" class="btn btn-sm btn-muted" style="padding:.25rem .45rem;" title="Edit"><i class="bi bi-pencil" style="font-size:.8rem;"></i></a>`;
                const del = `<button type="button" onclick="deleteBlogPost(${id})" class="btn btn-sm btn-danger-soft" style="padding:.25rem .45rem;" title="Delete"><i class="bi bi-trash" style="font-size:.8rem;"></i></button>`;
                return `<div class="d-flex gap-1">${liveLink}${edit}${del}</div>`;
            }
        }
    ],
    order: [[5, 'desc']],
    pageLength: 15,
    language: { search: '', searchPlaceholder: 'Search articles…', zeroRecords: 'No articles found yet.' },
});

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function deleteBlogPost(id) {
    if (!confirm('Delete this article permanently?')) return;
    fetch(`/admin/blog/${id}`, {
        method: 'DELETE',
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': window.csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
        },
    }).then(r => r.json().then(j => {
        if (r.ok) blogTable.ajax.reload();
        else alert(j.message || 'Unable to delete article.');
    }));
}
</script>
@endpush
