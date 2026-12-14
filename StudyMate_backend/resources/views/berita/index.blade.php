@extends('layouts.app')
@section('title', __('news.title'))
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 gap-3">
    <div>
        <div class="text-muted small">{{ __('news.description') }}</div>
        <h4 class="mb-0 fw-semibold">{{ __('news.title') }}</h4>
    </div>
    <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#beritaModal" id="beritaCreateBtn">
        <i class="fa fa-plus me-2"></i>{{ __('news.add') }}
    </button>
</div>

@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

<form method="GET" class="admin-filter-bar card border-0 shadow-sm rounded-4 p-3 mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-8">
            <label class="form-label">{{ __('news.search_label') }}</label>
            <input class="form-control" name="search" value="{{ request('search') }}" placeholder="{{ __('news.search_placeholder') }}">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label">{{ __('news.status') }}</label>
            <select class="form-select" name="status">
                <option value="">{{ __('common.all') }}</option>
                <option value="published" @selected(request('status') === 'published')>{{ __('common.published') }}</option>
                <option value="draft" @selected(request('status') === 'draft')>{{ __('common.draft') }}</option>
            </select>
        </div>
        <div class="col-6 col-md-2 d-flex gap-2">
            <button class="btn btn-outline-primary flex-fill" type="submit">{{ __('common.filter') }}</button>
            <a class="btn btn-outline-secondary" href="{{ route('berita') }}">{{ __('common.reset') }}</a>
        </div>
    </div>
</form>

<div class="text-muted small mb-3">{{ __('news.result_count', ['count' => $items->count(), 'total' => $totalCount]) }}</div>
<div class="row g-4">
    @forelse($items as $item)
        <div class="col-12 col-lg-6">
            <div class="card border-0 rounded-4 shadow-sm h-100 overflow-hidden">
                <div class="row g-0 h-100">
                    <div class="col-md-4">
                        <img src="{{ $item->thumbnail_url ?: asset('images/news-default.svg') }}" data-news-fallback="{{ asset('images/news-default.svg') }}" class="img-fluid h-100 w-100 object-fit-cover" alt="{{ $item->article_title }}" onerror="this.onerror=null;this.src=this.dataset.newsFallback;">
                    </div>
                    <div class="col-md-8"><div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div>
                                <div class="text-muted small">{{ __('news.original_title') }}</div>
                                <div class="fw-semibold">{{ $item->article_title }}</div>
                            </div>
                            <span class="badge text-bg-{{ $item->status === 'published' ? 'success' : 'secondary' }}">{{ $item->status === 'published' ? __('common.published') : __('common.draft') }}</span>
                        </div>
                        <div class="d-flex gap-2 flex-wrap">
                            <a href="{{ $item->source_url }}" class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener">{{ __('news.news_link') }}</a>
                            <button type="button" class="btn btn-sm btn-outline-primary" data-berita-edit data-item='@json($item)' data-bs-toggle="modal" data-bs-target="#beritaModal">{{ __('common.edit') }}</button>
                            <form method="POST" action="{{ route('berita.delete') }}" class="d-inline">
                                @csrf <input type="hidden" name="id" value="{{ $item->id }}">
                                <button type="button" class="btn btn-sm btn-outline-danger" data-delete-trigger data-delete-name="{{ $item->article_title }}">{{ __('common.delete') }}</button>
                            </form>
                        </div>
                    </div></div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="text-center py-5 text-muted">{{ __('common.empty_state') }}</div></div>
    @endforelse
</div>

<div class="modal fade" id="beritaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content border-0 shadow-lg">
        <form id="beritaForm" method="POST" action="{{ route('berita.add') }}">
            @csrf <input type="hidden" name="id" id="berita_id">
            <div class="modal-header border-0"><h5 class="modal-title" id="beritaModalTitle">{{ __('news.create_title') }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button></div>
            <div class="modal-body"><div class="row g-3">
                <div class="col-12">
                    <label class="form-label">{{ __('news.link_label') }}</label>
                    <div class="input-group"><input type="url" class="form-control" name="source_url" id="berita_link" placeholder="https://example.com/article" required><button type="button" class="btn btn-outline-primary" id="beritaPreviewBtn">{{ __('common.preview') }}</button></div>
                    <div class="form-text" id="beritaPreviewStatus"></div>
                    <div class="form-text text-primary" id="beritaThumbnailStatus"></div>
                    <button type="button" class="btn btn-sm btn-outline-warning d-none" id="beritaRetryBtn"><i class="fa fa-rotate-right me-1"></i>{{ __('news.retry') }}</button>
                </div>
                <div class="col-12 col-md-4">
                    <img id="berita_image_preview" class="img-fluid rounded-3 d-none" alt="{{ __('news.preview_alt') }}" data-news-fallback="{{ asset('images/news-default.svg') }}">
                    <div id="berita_image_placeholder" class="border rounded-3 p-5 text-center text-muted">{{ __('news.default_thumbnail') }}</div>
                    <input type="hidden" name="thumbnail_url" id="berita_thumbnail">
                </div>
                <div class="col-12 col-md-8">
                    <label class="form-label">{{ __('news.original_title') }}</label>
                    <input type="text" class="form-control" name="article_title" id="berita_article_title" maxlength="255" required>
                    <div class="form-text">{{ __('news.manual_title_help') }}</div>
                    <div class="form-text" id="beritaTitleStatus"></div>
                </div>
                <div class="col-12">
                    <label class="form-label">{{ __('news.status') }}</label>
                    <select class="form-select" name="status" id="berita_status" required><option value="published">{{ __('common.published') }}</option><option value="draft">{{ __('common.draft') }}</option></select>
                </div>
            </div></div>
            <div class="modal-footer border-0"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button><button type="submit" class="btn btn-warning" id="beritaSubmit">{{ __('common.save') }}</button></div>
        </form>
    </div></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const text = {{ \Illuminate\Support\Js::from([
        'processingPreview' => __('news.processing_preview'),
        'loadingThumbnail' => __('news.loading_thumbnail'),
        'waitingThumbnail' => __('news.waiting_thumbnail'),
        'thumbnailFallback' => __('news.thumbnail_fallback'),
        'thumbnailLoaded' => __('news.thumbnail_loaded'),
        'loadingTitle' => __('news.loading_title'),
        'titleLoaded' => __('news.title_loaded'),
        'metadataProcessed' => __('news.metadata_processed'),
        'titleLoadFailed' => __('news.title_load_failed'),
        'metadataPartial' => __('news.metadata_partial'),
        'metadataTimeout' => __('news.metadata_timeout'),
        'metadataFailed' => __('news.metadata_failed'),
        'metadataInvalid' => __('news.metadata_invalid'),
        'previewFailed' => __('news.preview_failed'),
        'titleRequired' => __('news.title_required'),
    ]) }};
    const form = document.getElementById('beritaForm');
    const fields = { id: document.getElementById('berita_id'), articleTitle: document.getElementById('berita_article_title'), url: document.getElementById('berita_link'), status: document.getElementById('berita_status') };
    const image = document.getElementById('berita_image_preview'), placeholder = document.getElementById('berita_image_placeholder'), thumbnail = document.getElementById('berita_thumbnail'), status = document.getElementById('beritaPreviewStatus'), thumbnailStatus = document.getElementById('beritaThumbnailStatus'), titleStatus = document.getElementById('beritaTitleStatus'), previewBtn = document.getElementById('beritaPreviewBtn'), retryBtn = document.getElementById('beritaRetryBtn');
    let requestId = 0, debounceTimer = null, lastPreviewUrl = '', activeController = null;
    function clearPreview() {
        requestId++;
        if (activeController) activeController.abort();
        activeController = null;
        if (fields.articleTitle.dataset.autoFilled === 'true') {
            fields.articleTitle.value = '';
            delete fields.articleTitle.dataset.autoFilled;
        }
        thumbnail.value = '';
        image.classList.add('d-none');
        image.src = '';
        placeholder.classList.remove('d-none');
        thumbnailStatus.textContent = '';
        titleStatus.textContent = '';
        retryBtn.classList.add('d-none');
    }
    function verifyImageUrl(url) {
        return new Promise(function (resolve) {
            if (!url) {
                resolve(false);
                return;
            }
            const probe = new Image();
            probe.onload = function () { resolve(true); };
            probe.onerror = function () { resolve(false); };
            probe.src = url;
        });
    }
    function renderThumbnail(url) {
        const candidate = url || image.dataset.newsFallback;
        const isDefault = candidate === image.dataset.newsFallback;
        image.src = candidate;
        image.classList.remove('d-none');
        placeholder.classList.add('d-none');
        thumbnail.value = isDefault ? '' : candidate;
        image.onerror = function () {
            this.onerror = null;
            this.src = this.dataset.newsFallback;
            thumbnail.value = '';
        };
    }
    async function loadPreview(force = false) {
        const current = ++requestId, url = fields.url.value.trim();
        if (!force && url === lastPreviewUrl && fields.articleTitle.value) return true;
        if (fields.articleTitle.dataset.autoFilled === 'true') {
            fields.articleTitle.value = '';
            delete fields.articleTitle.dataset.autoFilled;
        }
        thumbnail.value = '';
        image.classList.add('d-none');
        placeholder.classList.remove('d-none');
        lastPreviewUrl = '';
        if (!url) return false;
        previewBtn.disabled = true;
        status.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>' + text.processingPreview;
        thumbnailStatus.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>' + text.loadingThumbnail;
        titleStatus.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>' + text.waitingThumbnail;
        if (activeController) activeController.abort();
        const controller = new AbortController();
        activeController = controller;
        const timeoutId = setTimeout(function () { controller.abort(); }, 10000);
        try {
            const response = await fetch('{{ route('berita.preview') }}', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json'},
                body: JSON.stringify({source_url: url}),
                signal: controller.signal
            });
            const contentType = response.headers.get('content-type') || '';
            console.debug('Berita preview HTTP', { status: response.status, contentType: contentType, url: url });
            let result;
            try {
                result = await response.json();
            } catch (parseError) {
                console.error('Berita preview JSON parsing failed', { status: response.status, contentType: contentType, parseError: parseError.message });
                throw new Error(text.metadataInvalid);
            }
            console.debug('Berita preview JSON', { success: result.success, title: result.title, thumbnailUrl: result.thumbnail_url, message: result.message });
            if (!response.ok) throw new Error(result.message || text.previewFailed);
            if (current !== requestId) return;

            const rawThumbnail = result.thumbnail_url === '/images/news-default.svg'
                ? image.dataset.newsFallback
                : (result.thumbnail_url || image.dataset.newsFallback);
            const thumbnailLoaded = await verifyImageUrl(rawThumbnail);
            if (current !== requestId) return;
            if (thumbnailLoaded) {
                renderThumbnail(rawThumbnail);
                thumbnailStatus.textContent = rawThumbnail === image.dataset.newsFallback
                    ? text.thumbnailFallback
                    : text.thumbnailLoaded;
            } else {
                renderThumbnail(image.dataset.newsFallback);
                thumbnailStatus.textContent = text.thumbnailFallback;
            }

            titleStatus.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>' + text.loadingTitle;
            if (!fields.articleTitle.value || fields.articleTitle.dataset.autoFilled === 'true') {
                fields.articleTitle.value = result.title || '';
                fields.articleTitle.dataset.autoFilled = result.title ? 'true' : 'false';
            }
            lastPreviewUrl = url;
            if (result.success && result.title) {
                titleStatus.textContent = text.titleLoaded;
                status.textContent = text.metadataProcessed;
            } else {
                titleStatus.textContent = text.titleLoadFailed;
                status.textContent = text.metadataPartial;
            }
            retryBtn.classList.toggle('d-none', thumbnailLoaded && Boolean(result.title));
            return Boolean(fields.articleTitle.value);
        } catch (error) {
            console.error('Berita preview request failed', { url: url, error: error.message, name: error.name });
            if (current === requestId) {
                status.textContent = error.name === 'AbortError'
                    ? text.metadataTimeout
                    : (error.message || text.metadataFailed);
                thumbnailStatus.textContent = text.thumbnailFallback;
                titleStatus.textContent = text.titleLoadFailed;
                retryBtn.classList.remove('d-none');
            }
            image.onerror = null;
            image.src = image.dataset.newsFallback;
            image.classList.remove('d-none');
            placeholder.classList.add('d-none');
            thumbnail.value = '';
            return false;
        }
        finally { clearTimeout(timeoutId); if (activeController === controller) activeController = null; previewBtn.disabled = false; }
    }
    function resetForm() { fields.id.value = ''; fields.articleTitle.value = ''; delete fields.articleTitle.dataset.autoFilled; fields.url.value = ''; fields.status.value = 'published'; clearPreview(); lastPreviewUrl = ''; status.textContent = ''; form.action = '{{ route('berita.add') }}'; document.getElementById('beritaModalTitle').textContent = @json(__('news.create_title')); }
    document.getElementById('beritaCreateBtn').addEventListener('click', resetForm);
    previewBtn.addEventListener('click', function () { loadPreview(true); });
    retryBtn.addEventListener('click', function () { loadPreview(true); });
    fields.articleTitle.addEventListener('input', function () {
        fields.articleTitle.dataset.autoFilled = 'false';
        fields.articleTitle.dataset.manual = 'true';
    });
    fields.url.addEventListener('input', function () { clearTimeout(debounceTimer); clearPreview(); status.textContent = ''; debounceTimer = setTimeout(function () { loadPreview(); }, 650); });
    form.addEventListener('submit', function (event) {
        if (!fields.articleTitle.value.trim()) {
            event.preventDefault();
            status.textContent = text.titleRequired;
            fields.articleTitle.focus();
        }
    });
    document.querySelectorAll('[data-berita-edit]').forEach(function (button) { button.addEventListener('click', function () { const item = JSON.parse(this.dataset.item || '{}'); fields.id.value = item.id || ''; fields.articleTitle.value = item.article_title || ''; fields.url.value = item.source_url || ''; fields.status.value = item.status || 'draft'; thumbnail.value = item.thumbnail_url || ''; lastPreviewUrl = item.source_url || ''; image.src = item.thumbnail_url || image.dataset.newsFallback; image.classList.remove('d-none'); placeholder.classList.add('d-none'); status.textContent = ''; form.action = '{{ route('berita.edit') }}'; document.getElementById('beritaModalTitle').textContent = @json(__('news.edit_title')); }); });
});
</script>
@endsection
