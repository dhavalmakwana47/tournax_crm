@extends('layouts.app')
@section('title', $post ? 'Edit Article' : 'New Article')

@section('breadcrumb')
    <a href="{{ url('/dashboard') }}">Dashboard</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <a href="{{ route('admin.blog.index') }}">Blog &amp; News</a>
    <span class="sep"><i class="bi bi-chevron-right" style="font-size:.6rem;"></i></span>
    <span class="current">{{ $post ? 'Edit' : 'Create' }}</span>
@endsection

@push('styles')
    @vite(['resources/js/admin-blog-editor.js'])
    <style>
        .tx-tiptap-wrap {
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            overflow: hidden;
        }
        .tx-tiptap-toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: .35rem;
            padding: .55rem .7rem;
            background: var(--surface-2);
            border-bottom: 1px solid var(--border);
        }
        .tx-tiptap-btn {
            border: 1px solid transparent;
            background: transparent;
            color: var(--text-secondary);
            padding: .25rem .5rem;
            border-radius: .375rem;
            font-size: .78rem;
            font-weight: 600;
            cursor: pointer;
            transition: all .15s;
        }
        .tx-tiptap-btn:hover {
            background: rgba(255,255,255,.06);
            color: var(--text-primary);
        }
        .tx-tiptap-btn.is-active {
            background: var(--accent-soft);
            border-color: rgba(249,115,22,.4);
            color: var(--accent);
        }
        .tx-tiptap-prose {
            min-height: 320px;
            padding: 1rem 1.15rem;
            color: var(--text-primary);
            font-size: .92rem;
            line-height: 1.7;
        }
        .tx-tiptap-prose h1 { font-size: 1.55rem; font-weight: 700; margin: .8rem 0 .45rem; }
        .tx-tiptap-prose h2 { font-size: 1.25rem; font-weight: 700; margin: .7rem 0 .4rem; }
        .tx-tiptap-prose h3 { font-size: 1.05rem; font-weight: 700; margin: .6rem 0 .3rem; }
        .tx-tiptap-prose p { margin: 0 0 .7rem; }
        .tx-tiptap-prose ul, .tx-tiptap-prose ol { padding-left: 1.3rem; margin-bottom: .75rem; }
        .tx-tiptap-prose blockquote {
            border-left: 3px solid var(--accent);
            padding: .35rem .85rem;
            margin: .75rem 0;
            background: rgba(255,255,255,.03);
            color: var(--text-secondary);
        }
        .tx-tiptap-prose a { color: #60a5fa; text-decoration: underline; }
        .tx-tiptap-prose p.is-editor-empty:first-child::before {
            content: attr(data-placeholder);
            color: var(--text-muted);
            float: left;
            height: 0;
            pointer-events: none;
        }
    </style>
@endpush

@section('content')
<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">{{ $post ? 'Edit Article' : 'Publish New Article' }}</h1>
        <p class="page-subtitle">Write esports news, patch breakdowns, scrim guides, or organizer playbooks</p>
    </div>
    <div class="page-actions d-flex flex-wrap gap-2 align-items-center">
        @if($post)
            <span class="badge px-3 py-2" style="background:rgba(59,130,246,.15);color:#93c5fd;">
                <i class="bi bi-eye me-1"></i> {{ number_format($post->views_count) }} views
            </span>
            @if(($post->status?->value ?? $post->status) === 'published')
                <a href="{{ route('blog.show', $post->slug) }}" target="_blank" class="btn btn-muted btn-sm">
                    <i class="bi bi-box-arrow-up-right me-1"></i> View Live
                </a>
            @endif
        @endif
        <a href="{{ route('admin.blog.index') }}" class="btn btn-muted btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </div>
</div>

@if($errors->any())
    <div class="tx-alert tx-alert-danger mb-4">
        <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon-fill me-1"></i> Please fix the highlighted fields:</div>
        <ul class="mb-0 ps-3 small">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form
    method="POST"
    action="{{ $post ? route('admin.blog.update', $post->id) : route('admin.blog.store') }}"
    enctype="multipart/form-data"
>
    @csrf
    @if($post)
        @method('PUT')
    @endif

    <div class="row g-4">
        {{-- Main Editorial Column --}}
        <div class="col-lg-8">
            <div class="card-dark p-4 mb-4">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Article Title <span class="text-danger">*</span></label>
                    <input
                        type="text"
                        id="blogTitleInput"
                        name="title"
                        class="form-control bg-dark text-light border-secondary"
                        value="{{ old('title', $post?->title) }}"
                        placeholder="e.g. BGMI 3.6 Update Meta Changes & Competitive Drops"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">URL Slug <span class="text-muted small">(auto-generated if blank)</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-dark text-secondary border-secondary">/blog/</span>
                        <input
                            type="text"
                            id="blogSlugInput"
                            name="slug"
                            class="form-control bg-dark text-light border-secondary"
                            value="{{ old('slug', $post?->slug) }}"
                            placeholder="bgmi-3-6-update-meta-changes"
                        >
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Short Summary / Excerpt</label>
                    <textarea
                        name="excerpt"
                        rows="2"
                        class="form-control bg-dark text-light border-secondary"
                        placeholder="1–2 sentence hook shown on article cards and search results (auto-generated if blank)"
                    >{{ old('excerpt', $post?->excerpt) }}</textarea>
                </div>

                <div class="mb-2">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label fw-semibold mb-0">Article Body (Tiptap Editor) <span class="text-danger">*</span></label>
                        <span id="adminEditorStats" class="small text-secondary">0 words</span>
                    </div>

                    <input type="hidden" name="content" id="contentHiddenInput" value="{{ old('content', $post?->content ?? '') }}">

                    <div class="tx-tiptap-wrap">
                        <div id="adminTiptapToolbar" class="tx-tiptap-toolbar">
                            <button type="button" class="tx-tiptap-btn" data-tiptap-action="paragraph" title="Paragraph">P</button>
                            <button type="button" class="tx-tiptap-btn" data-tiptap-action="h1" title="Heading 1">H1</button>
                            <button type="button" class="tx-tiptap-btn" data-tiptap-action="h2" title="Heading 2">H2</button>
                            <button type="button" class="tx-tiptap-btn" data-tiptap-action="h3" title="Heading 3">H3</button>
                            <span class="border-end border-secondary mx-1"></span>
                            <button type="button" class="tx-tiptap-btn" data-tiptap-action="bold" title="Bold"><i class="bi bi-type-bold"></i></button>
                            <button type="button" class="tx-tiptap-btn" data-tiptap-action="italic" title="Italic"><i class="bi bi-type-italic"></i></button>
                            <button type="button" class="tx-tiptap-btn" data-tiptap-action="underline" title="Underline"><i class="bi bi-type-underline"></i></button>
                            <button type="button" class="tx-tiptap-btn" data-tiptap-action="strike" title="Strike"><i class="bi bi-type-strikethrough"></i></button>
                            <span class="border-end border-secondary mx-1"></span>
                            <button type="button" class="tx-tiptap-btn" data-tiptap-action="bulletList" title="Bullet List"><i class="bi bi-list-ul"></i></button>
                            <button type="button" class="tx-tiptap-btn" data-tiptap-action="orderedList" title="Numbered List"><i class="bi bi-list-ol"></i></button>
                            <button type="button" class="tx-tiptap-btn" data-tiptap-action="blockquote" title="Quote"><i class="bi bi-quote"></i></button>
                            <button type="button" class="tx-tiptap-btn" data-tiptap-action="codeBlock" title="Code Block"><i class="bi bi-code-square"></i></button>
                            <button type="button" class="tx-tiptap-btn" data-tiptap-action="link" title="Link"><i class="bi bi-link-45deg"></i></button>
                            <button type="button" class="tx-tiptap-btn" data-tiptap-action="hr" title="Divider"><i class="bi bi-hr"></i></button>
                            <span class="border-end border-secondary mx-1"></span>
                            <button type="button" class="tx-tiptap-btn" data-tiptap-action="undo" title="Undo"><i class="bi bi-arrow-counterclockwise"></i></button>
                            <button type="button" class="tx-tiptap-btn" data-tiptap-action="redo" title="Redo"><i class="bi bi-arrow-clockwise"></i></button>
                        </div>
                        <div id="adminTiptapEditor"></div>
                    </div>
                </div>
            </div>

            {{-- SEO Settings --}}
            <div class="card-dark p-4">
                <h5 class="fw-bold mb-3"><i class="bi bi-search me-2" style="color:var(--accent);"></i>SEO &amp; Search Snippet</h5>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Meta Title <span class="text-muted small">(optional, defaults to article title)</span></label>
                    <input
                        type="text"
                        name="meta_title"
                        maxlength="160"
                        class="form-control bg-dark text-light border-secondary"
                        value="{{ old('meta_title', $post?->meta_title) }}"
                        placeholder="Custom Google search title (max 160 chars)"
                    >
                </div>
                <div>
                    <label class="form-label fw-semibold">Meta Description <span class="text-muted small">(optional, defaults to excerpt)</span></label>
                    <textarea
                        name="meta_description"
                        rows="2"
                        maxlength="320"
                        class="form-control bg-dark text-light border-secondary"
                        placeholder="Search engine snippet description (max 320 chars)"
                    >{{ old('meta_description', $post?->meta_description) }}</textarea>
                </div>
            </div>
        </div>

        {{-- Sidebar Settings Column --}}
        <div class="col-lg-4">
            <div class="card-dark p-4 mb-4">
                <h5 class="fw-bold mb-3">Publishing</h5>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Status</label>
                    <select name="status" class="form-select bg-dark text-light border-secondary">
                        <option value="draft" @selected(old('status', $post?->status?->value ?? 'draft') === 'draft')>Draft (Hidden)</option>
                        <option value="published" @selected(old('status', $post?->status?->value) === 'published')>Published (Live)</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Publish Date/Time <span class="text-muted small">(optional)</span></label>
                    <input
                        type="datetime-local"
                        name="published_at"
                        class="form-control bg-dark text-light border-secondary"
                        value="{{ old('published_at', $post?->published_at?->format('Y-m-d\TH:i')) }}"
                    >
                </div>

                <div class="form-check form-switch mb-3">
                    <input
                        class="form-check-input"
                        type="checkbox"
                        id="isFeaturedSwitch"
                        name="is_featured"
                        value="1"
                        @checked(old('is_featured', $post?->is_featured))
                    >
                    <label class="form-check-label" for="isFeaturedSwitch">Pin as Featured Story</label>
                </div>

                <button type="submit" class="btn btn-accent w-100 fw-semibold">
                    <i class="bi bi-check2-circle me-1"></i> {{ $post ? 'Save Changes' : 'Save Article' }}
                </button>
            </div>

            <div class="card-dark p-4 mb-4">
                <h5 class="fw-bold mb-3">Classification &amp; Game</h5>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Article Type</label>
                    <select name="post_type" class="form-select bg-dark text-light border-secondary">
                        @foreach($postTypes as $type)
                            <option value="{{ $type->value }}" @selected(old('post_type', $post?->post_type?->value ?? 'news') === $type->value)>
                                {{ $type->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Category</label>
                    <select name="blog_category_id" class="form-select bg-dark text-light border-secondary">
                        <option value="">— Uncategorized —</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('blog_category_id', $post?->blog_category_id) === (string) $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Linked Game <span class="text-muted small">(powers CTA tournaments)</span></label>
                    <select name="game_id" class="form-select bg-dark text-light border-secondary">
                        <option value="">— All / General Esports —</option>
                        @foreach($games as $game)
                            <option value="{{ $game->id }}" @selected((string) old('game_id', $post?->game_id) === (string) $game->id)>
                                {{ $game->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label fw-semibold">Tags <span class="text-muted small">(comma separated)</span></label>
                    <input
                        type="text"
                        name="tags_input"
                        class="form-control bg-dark text-light border-secondary"
                        value="{{ old('tags_input', $post?->tags?->pluck('name')->implode(', ')) }}"
                        placeholder="bgmi, patch-notes, erangel, meta"
                    >
                </div>
            </div>

            {{-- Embedded Conversion CTA Widget --}}
            <div class="card-dark p-4 mb-4">
                <h5 class="fw-bold mb-2">Embedded CTA Widget</h5>
                <p class="small text-secondary mb-3">Shows an action card inside the article converting readers to players or organizers.</p>

                <div class="mb-3">
                    <label class="form-label fw-semibold">CTA Mode</label>
                    <select name="cta_type" class="form-select bg-dark text-light border-secondary">
                        @foreach($ctaTypes as $cta)
                            <option value="{{ $cta->value }}" @selected(old('cta_type', $post?->cta_type?->value ?? 'tournaments') === $cta->value)>
                                {{ $cta->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Custom Headline <span class="text-muted small">(optional)</span></label>
                    <input
                        type="text"
                        name="cta_label"
                        class="form-control bg-dark text-light border-secondary"
                        value="{{ old('cta_label', $post?->cta_label) }}"
                        placeholder="Join Upcoming BGMI Tournaments on TournaX"
                    >
                </div>

                <div>
                    <label class="form-label fw-semibold">Custom Button URL <span class="text-muted small">(optional)</span></label>
                    <input
                        type="text"
                        name="cta_url"
                        class="form-control bg-dark text-light border-secondary"
                        value="{{ old('cta_url', $post?->cta_url) }}"
                        placeholder="/tournaments or /portal/register?role=organizer"
                    >
                </div>
            </div>

            {{-- Cover Image --}}
            <div class="card-dark p-4">
                <h5 class="fw-bold mb-3">Cover Image</h5>
                @if($post?->coverImagePublicUrl())
                    <div class="mb-3">
                        <img src="{{ $post->coverImagePublicUrl() }}" alt="Cover preview" class="img-fluid rounded border border-secondary mb-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remove_cover_image" value="1" id="removeCoverCheck">
                            <label class="form-check-label small text-danger" for="removeCoverCheck">Remove current cover image</label>
                        </div>
                    </div>
                @endif
                <input
                    type="file"
                    name="cover_image"
                    accept="image/jpeg,image/png,image/webp"
                    class="form-control bg-dark text-light border-secondary"
                >
                <div class="small text-muted mt-1">JPG, PNG, or WEBP up to 2MB.</div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
(() => {
    const titleInput = document.getElementById('blogTitleInput');
    const slugInput = document.getElementById('blogSlugInput');
    if (!titleInput || !slugInput) return;

    let manuallyEdited = slugInput.value.trim().length > 0;
    slugInput.addEventListener('input', () => {
        manuallyEdited = slugInput.value.trim().length > 0;
    });

    titleInput.addEventListener('input', () => {
        if (manuallyEdited) return;
        slugInput.value = titleInput.value
            .toLowerCase()
            .trim()
            .replace(/[^a-z0-9\s-]/g, '')
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-');
    });
})();
</script>
@endpush

