@extends('layouts.app')
@section('title', __('banners.title'))
@section('body-class', 'banner-management-page')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <div class="text-muted small">{{ __('banners.description') }}</div>
        <h4 class="mb-0 fw-semibold">{{ __('banners.title') }}</h4>
    </div>
    <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#bannerModal" id="bannerCreateBtn">
        <i class="fa fa-plus me-2"></i>{{ __('banners.add') }}
    </button>
</div>

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card border-0 shadow-sm rounded-4 p-3 mb-4">
    <div class="banner-search-toolbar">
        <div>
            <label class="visually-hidden" for="bannerLiveSearch">{{ __('banners.search_label') }}</label>
            <input type="search" class="form-control" id="bannerLiveSearch" value="{{ request('search') }}" placeholder="{{ __('banners.search_placeholder') }}" aria-busy="false">
        </div>
        <button type="button" class="btn btn-outline-primary banner-category-button" id="bannerCategoryBtn" data-bs-toggle="modal" data-bs-target="#bannerCategoryModal">{{ __('common.category') }} <i class="fa fa-chevron-down ms-1"></i></button>
    </div>
</div>
<div class="text-muted small mb-3 d-flex align-items-center" id="bannerResultCount" aria-live="polite">
    <span class="spinner-border spinner-border-sm text-warning me-2 d-none" id="bannerSearchLoading" role="status" aria-label="{{ __('common.loading') }}"></span>
    <span>{{ __('banners.result_count', ['count' => $items->count(), 'total' => $totalCount]) }}</span>
</div>

<div class="row g-4" id="bannerCardList">
    @include('banner._cards', ['items' => $items])
</div>

<div class="modal fade" id="bannerCategoryModal" tabindex="-1" aria-labelledby="bannerCategoryModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0">
                <h5 class="modal-title" id="bannerCategoryModalTitle">{{ __('banners.category_filter') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">{{ __('common.status') }}</label>
                        <select class="form-select" id="banner_filter_status">
                            <option value="">{{ __('common.all') }}</option>
                            <option value="aktif" @selected(request('status') === 'aktif')>{{ __('common.active') }}</option>
                            <option value="draft" @selected(request('status') === 'draft')>{{ __('common.draft') }}</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">{{ __('banners.position') }}</label>
                        <select class="form-select" id="banner_filter_posisi">
                            <option value="">{{ __('common.all') }}</option>
                            <option value="Home Hero" @selected(request('posisi') === 'Home Hero')>{{ __('banners.home_hero') }}</option>
                            <option value="Popup" @selected(request('posisi') === 'Popup')>{{ __('banners.popup') }}</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-outline-secondary" id="bannerCategoryReset">{{ __('common.reset') }}</button>
                <button type="button" class="btn btn-warning" id="bannerCategoryApply">{{ __('common.apply') }}</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="bannerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <form id="bannerForm" method="POST" enctype="multipart/form-data" action="{{ route('banners.add') }}">
                @csrf
                <input type="hidden" name="id" id="banner_id">
                <input type="hidden" name="remove_image" id="banner_remove_image" value="0">
                <div class="modal-header border-0">
                    <h5 class="modal-title" id="bannerModalTitle">{{ __('banners.create_title') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">{{ __('banners.banner_title') }}</label>
                            <input type="text" class="form-control" name="judul" id="banner_judul" value="{{ old('judul') }}" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('banners.image') }}</label>
                            <div class="image-upload-box">
                                <div class="image-upload-preview-wrap">
                                    <img id="banner_image_preview" class="image-upload-preview d-none" alt="{{ __('common.preview') }} {{ __('banners.title') }}">
                                    <div id="banner_image_placeholder" class="image-upload-placeholder">
                                        <i class="fa fa-image"></i>
                                        <span>{{ __('common.no_image') }}</span>
                                    </div>
                                </div>
                                <div class="image-upload-meta">
                                    <div id="banner_image_name" class="image-upload-file-name">{{ __('common.no_file') }}</div>
                                    <div class="image-upload-actions">
                                        <input type="file" name="image" id="banner_image_file" class="image-upload-input" accept=".jpg,.jpeg,.png,image/jpeg,image/png" aria-label="{{ __('banners.image') }}">
                                        <button type="button" class="image-upload-button" data-trigger="banner_image_file"><i class="fa fa-upload"></i> {{ __('common.choose_image') }}</button>
                                        <button type="button" id="banner_image_clear" class="image-upload-clear"><i class="fa fa-trash"></i> {{ __('common.delete') }}</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('banners.position') }}</label>
                            <select class="form-select" name="posisi" id="banner_posisi" required>
                                <option value="Home Hero">{{ __('banners.home_hero') }}</option>
                                <option value="Popup">{{ __('banners.popup') }}</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">{{ __('common.status') }}</label>
                            <select class="form-select" name="status" id="banner_status" required>
                                <option value="aktif">{{ __('common.active') }}</option>
                                <option value="draft">{{ __('common.draft') }}</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">{{ __('banners.order') }}</label>
                            <input type="number" class="form-control" name="urutan" id="banner_urutan" min="1" value="1" required>
                        </div>
                        <div class="col-12">
                            <hr class="my-1">
                            <label class="form-label fw-semibold">{{ __('banners.target_section') }}</label>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">{{ __('banners.target_type') }}</label>
                            <select class="form-select" name="target_type" id="banner_target_type">
                                <option value="none">{{ __('banners.target_none') }}</option>
                                <option value="internal">{{ __('banners.target_internal') }}</option>
                                <option value="news">{{ __('news.title') }}</option>
                                <option value="video">{{ __('videos.title') }}</option>
                                <option value="bimbel">{{ __('tutoring.title') }}</option>
                                <option value="external">{{ __('banners.target_external') }}</option>
                            </select>
                        </div>
                        <div class="col-md-7 d-none" id="banner_target_internal_wrap">
                            <label class="form-label">{{ __('banners.internal_page') }}</label>
                            <select class="form-select" id="banner_target_internal">
                                <option value="dashboard">{{ __('banners.internal_pages.dashboard') }}</option>
                                <option value="schedule">{{ __('banners.internal_pages.schedule') }}</option>
                                <option value="notes">{{ __('banners.internal_pages.notes') }}</option>
                                <option value="pomodoro">{{ __('banners.internal_pages.pomodoro') }}</option>
                                <option value="user">{{ __('banners.internal_pages.user') }}</option>
                                <option value="progress">{{ __('banners.internal_pages.progress') }}</option>
                                <option value="news_list">{{ __('banners.internal_pages.news_list') }}</option>
                                <option value="learning_videos">{{ __('banners.internal_pages.learning_videos') }}</option>
                                <option value="tutoring_list">{{ __('banners.internal_pages.tutoring_list') }}</option>
                            </select>
                        </div>
                        <div class="col-md-7 d-none" id="banner_target_news_wrap">
                            <label class="form-label">{{ __('news.title') }}</label>
                            <select class="form-select" id="banner_target_news">
                                <option value="">{{ __('banners.choose_news') }}</option>
                                @foreach($newsOptions as $news)
                                    <option value="{{ $news->id }}">{{ $news->article_title ?: $news->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-7 d-none" id="banner_target_video_wrap">
                            <label class="form-label">{{ __('videos.title') }}</label>
                            <select class="form-select" id="banner_target_video">
                                <option value="">{{ __('banners.choose_video') }}</option>
                                @foreach($videoOptions as $video)
                                    <option value="{{ $video->id }}">{{ $video->youtube_title ?: $video->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-7 d-none" id="banner_target_bimbel_wrap">
                            <label class="form-label">{{ __('tutoring.title') }}</label>
                            <select class="form-select" id="banner_target_bimbel">
                                <option value="">{{ __('banners.choose_tutoring') }}</option>
                                @foreach($bimbelOptions as $bimbel)
                                    <option value="{{ $bimbel->id }}">{{ $bimbel->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-7 d-none" id="banner_target_external_wrap">
                            <label class="form-label">{{ __('banners.target_url') }}</label>
                            <input type="url" class="form-control" id="banner_target_url" placeholder="{{ __('banners.external_url_placeholder') }}">
                        </div>
                        <input type="hidden" name="target_id" id="banner_target_id">
                        <input type="hidden" name="target_url" id="banner_target_url_value">
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-warning" id="bannerSubmit">{{ __('common.save') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const search = document.getElementById('bannerLiveSearch');
    const list = document.getElementById('bannerCardList');
    const count = document.getElementById('bannerResultCount');
    const loading = document.getElementById('bannerSearchLoading');
    const modalElement = document.getElementById('bannerCategoryModal');
    const status = document.getElementById('banner_filter_status');
    const position = document.getElementById('banner_filter_posisi');
    let activeStatus = @json(request('status', ''));
    let activePosition = @json(request('posisi', ''));
    let timer = null;
    let controller = null;
    let sequence = 0;

    function setSearchLoading(isLoading) {
        loading.classList.toggle('d-none', !isLoading);
        search.setAttribute('aria-busy', isLoading ? 'true' : 'false');
    }

    async function runSearch() {
        const current = ++sequence;
        if (controller) controller.abort();
        controller = new AbortController();
        setSearchLoading(true);
        const params = new URLSearchParams();
        params.set('live', '1');
        params.set('search', search.value.trim());
        if (activeStatus) params.set('status', activeStatus);
        if (activePosition) params.set('posisi', activePosition);
        try {
            const response = await fetch('{{ route('banners') }}?' + params.toString(), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: controller.signal
            });
            if (!response.ok) throw new Error(text.searchFailed);
            const result = await response.json();
            if (current !== sequence) return;
            list.innerHTML = result.html;
            count.querySelector('span:last-child').textContent = text.resultCount.replace(':count', result.count).replace(':total', result.total);
        } catch (error) {
            if (current === sequence && error.name !== 'AbortError') {
                count.querySelector('span:last-child').textContent = text.searchFailed;
            }
        } finally {
            if (current === sequence) setSearchLoading(false);
        }
    }

    search.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(runSearch, 300);
    });
    document.getElementById('bannerCategoryReset').addEventListener('click', function () {
        status.value = '';
        position.value = '';
        activeStatus = '';
        activePosition = '';
        bootstrap.Modal.getInstance(modalElement)?.hide();
        runSearch();
    });
    document.getElementById('bannerCategoryApply').addEventListener('click', function () {
        activeStatus = status.value;
        activePosition = position.value;
        bootstrap.Modal.getInstance(modalElement)?.hide();
        runSearch();
    });
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const text = {{ \Illuminate\Support\Js::from([
        'noFile' => __('common.no_file'),
        'imageCurrent' => __('common.image_current'),
        'imageFormatError' => __('common.image_format_error'),
        'imageSizeError' => __('common.image_size_error'),
        'createTitle' => __('banners.create_title'),
        'editTitle' => __('banners.edit_title'),
        'save' => __('common.save'),
        'update' => __('common.update'),
        'requiredError' => __('banners.required_error'),
        'resultCount' => __('banners.result_count'),
        'searchFailed' => __('banners.search_failed'),
        'targetRequired' => __('banners.target_required'),
        'internalTargetRequired' => __('banners.internal_target_required'),
        'externalUrlError' => __('banners.external_url_error'),
    ]) }};
    const modal = document.getElementById('bannerModal');
    const form = document.getElementById('bannerForm');
    const modalTitle = document.getElementById('bannerModalTitle');
    const submitBtn = document.getElementById('bannerSubmit');
    const fileInput = document.getElementById('banner_image_file');
    const removeImageInput = document.getElementById('banner_remove_image');
    const preview = document.getElementById('banner_image_preview');
    const placeholder = document.getElementById('banner_image_placeholder');
    const fileName = document.getElementById('banner_image_name');
    let existingImageUrl = '';
    let existingImageName = '';
    let previewObjectUrl = '';
    let removeExistingImage = false;
    const fields = {
        id: document.getElementById('banner_id'),
        judul: document.getElementById('banner_judul'),
        posisi: document.getElementById('banner_posisi'),
        status: document.getElementById('banner_status'),
        urutan: document.getElementById('banner_urutan'),
        targetType: document.getElementById('banner_target_type'),
        targetId: document.getElementById('banner_target_id'),
        targetUrl: document.getElementById('banner_target_url_value'),
        internal: document.getElementById('banner_target_internal'),
        news: document.getElementById('banner_target_news'),
        video: document.getElementById('banner_target_video'),
        bimbel: document.getElementById('banner_target_bimbel'),
        externalUrl: document.getElementById('banner_target_url')
    };

    function showImagePreview(value, name) {
        if (value) {
            preview.src = value;
            preview.classList.remove('d-none');
            placeholder.classList.add('d-none');
        } else {
            preview.src = '';
            preview.classList.add('d-none');
            placeholder.classList.remove('d-none');
        }

        fileName.textContent = name || text.noFile;
    }

    function releasePreviewObjectUrl() {
        if (previewObjectUrl) {
            URL.revokeObjectURL(previewObjectUrl);
            previewObjectUrl = '';
        }
    }

    function restoreExistingImage() {
        releasePreviewObjectUrl();
        showImagePreview(removeExistingImage ? '' : existingImageUrl, removeExistingImage ? '' : existingImageName);
    }

    function updateTargetFields() {
        const type = fields.targetType.value;
        document.getElementById('banner_target_internal_wrap').classList.toggle('d-none', type !== 'internal');
        document.getElementById('banner_target_news_wrap').classList.toggle('d-none', type !== 'news');
        document.getElementById('banner_target_video_wrap').classList.toggle('d-none', type !== 'video');
        document.getElementById('banner_target_bimbel_wrap').classList.toggle('d-none', type !== 'bimbel');
        document.getElementById('banner_target_external_wrap').classList.toggle('d-none', type !== 'external');

        if (type === 'internal') {
            fields.targetId.value = '';
            fields.targetUrl.value = fields.internal.value;
        } else if (type === 'news') {
            fields.targetId.value = fields.news.value;
            fields.targetUrl.value = '';
        } else if (type === 'video') {
            fields.targetId.value = fields.video.value;
            fields.targetUrl.value = '';
        } else if (type === 'bimbel') {
            fields.targetId.value = fields.bimbel.value;
            fields.targetUrl.value = '';
        } else if (type === 'external') {
            fields.targetId.value = '';
            fields.targetUrl.value = fields.externalUrl.value.trim();
        } else {
            fields.targetId.value = '';
            fields.targetUrl.value = '';
        }
    }

    function setupImageUploader() {
        document.querySelector('[data-trigger="banner_image_file"]').addEventListener('click', function () {
            fileInput.click();
        });

        document.getElementById('banner_image_clear').addEventListener('click', function () {
            const hadNewSelection = Boolean(fileInput.files && fileInput.files.length);
            fileInput.value = '';
            if (!hadNewSelection && existingImageUrl && !removeExistingImage) {
                removeExistingImage = true;
                removeImageInput.value = '1';
                showImagePreview('', '');
                return;
            }
            removeExistingImage = false;
            removeImageInput.value = '0';
            restoreExistingImage();
        });

        fileInput.addEventListener('change', function () {
            const file = fileInput.files && fileInput.files[0];
            if (!file) return;
            if (!file.type.match(/^image\/(jpeg|png)$/i) || !/\.(jpe?g|png)$/i.test(file.name)) {
                alert(text.imageFormatError);
                fileInput.value = '';
                restoreExistingImage();
                return;
            }
            if (file.size > 2 * 1024 * 1024) {
                alert(text.imageSizeError);
                fileInput.value = '';
                restoreExistingImage();
                return;
            }

            releasePreviewObjectUrl();
            previewObjectUrl = URL.createObjectURL(file);
            removeExistingImage = false;
            removeImageInput.value = '0';
            showImagePreview(previewObjectUrl, file.name);
        });
    }

    function resetForm() {
        fileInput.value = '';
        releasePreviewObjectUrl();
        existingImageUrl = '';
        existingImageName = '';
        removeExistingImage = false;
        removeImageInput.value = '0';
        fields.id.value = '';
        fields.judul.value = '';
        fields.posisi.value = 'Home Hero';
        fields.status.value = 'aktif';
        fields.urutan.value = 1;
        fields.targetType.value = 'none';
        fields.targetId.value = '';
        fields.targetUrl.value = '';
        fields.internal.value = 'dashboard';
        fields.news.value = '';
        fields.video.value = '';
        fields.bimbel.value = '';
        fields.externalUrl.value = '';
        updateTargetFields();
        showImagePreview('', '');
        form.action = '{{ route('banners.add') }}';
        modalTitle.textContent = text.createTitle;
        submitBtn.textContent = text.save;
    }

    setupImageUploader();
    showImagePreview('', '');
    updateTargetFields();
    fields.targetType.addEventListener('change', updateTargetFields);
    [fields.internal, fields.news, fields.video, fields.bimbel, fields.externalUrl].forEach(function (field) {
        field.addEventListener(field === fields.externalUrl ? 'input' : 'change', updateTargetFields);
    });

    document.getElementById('bannerCreateBtn').addEventListener('click', function () {
        resetForm();
    });

    document.addEventListener('click', function (event) {
        const button = event.target.closest('[data-banner-edit]');
        if (!button) return;
        const item = JSON.parse(button.dataset.item || '{}');
        fileInput.value = '';
        releasePreviewObjectUrl();
        fields.id.value = item.id || '';
        fields.judul.value = item.judul || '';
        existingImageUrl = item.image || '';
        removeExistingImage = false;
        removeImageInput.value = '0';
        try {
            existingImageName = existingImageUrl ? decodeURIComponent(new URL(existingImageUrl, window.location.href).pathname.split('/').pop()) : '';
        } catch (error) {
            existingImageName = text.imageCurrent;
        }
        fields.posisi.value = ['Home Hero', 'Popup'].includes(item.posisi) ? item.posisi : 'Home Hero';
        fields.status.value = item.status || 'aktif';
        fields.urutan.value = item.urutan || 1;
        fields.targetType.value = item.target_type || 'none';
        fields.targetId.value = item.target_id || '';
        fields.targetUrl.value = item.target_url || '';
        if (item.target_type === 'internal') fields.internal.value = item.target_url || 'dashboard';
        if (item.target_type === 'news') fields.news.value = item.target_id || '';
        if (item.target_type === 'video') fields.video.value = item.target_id || '';
        if (item.target_type === 'bimbel') fields.bimbel.value = item.target_id || '';
        if (item.target_type === 'external') fields.externalUrl.value = item.target_url || '';
        updateTargetFields();
        restoreExistingImage();
        form.action = '{{ route('banners.edit') }}';
        modalTitle.textContent = text.editTitle;
        submitBtn.textContent = text.update;
    });

    form.addEventListener('submit', function (event) {
        updateTargetFields();
        const judul = fields.judul.value.trim();
        const hasImage = fileInput.files && fileInput.files.length > 0;
        const hasExistingImage = Boolean(fields.id.value && existingImageUrl && !removeExistingImage);
        const posisi = fields.posisi.value.trim();
        const urutan = Number(fields.urutan.value);

        if (!judul || (!hasImage && !hasExistingImage && !removeExistingImage) || !posisi || !fields.status.value || !Number.isInteger(urutan) || urutan < 1) {
            event.preventDefault();
            alert(text.requiredError);
            return;
        }
        if (fields.targetType.value === 'news' || fields.targetType.value === 'video' || fields.targetType.value === 'bimbel') {
            if (!fields.targetId.value) {
                event.preventDefault();
                alert(text.targetRequired);
                return;
            }
        }
        if (fields.targetType.value === 'internal' && !fields.targetUrl.value) {
            event.preventDefault();
            alert(text.internalTargetRequired);
            return;
        }
        if (fields.targetType.value === 'external') {
            const url = fields.targetUrl.value.trim();
            if (!/^https?:\/\//i.test(url)) {
                event.preventDefault();
                alert(text.externalUrlError);
            }
        }
    });

    @if($errors->any())
        const oldInput = @json(old());
        const oldId = String(oldInput.id || '');
        if (oldId) {
            const editButton = Array.from(document.querySelectorAll('[data-banner-edit]')).find(function (button) {
                try {
                    return String(JSON.parse(button.dataset.item || '{}').id) === oldId;
                } catch (error) {
                    return false;
                }
            });
            if (editButton) {
                const item = JSON.parse(editButton.dataset.item || '{}');
                fields.id.value = item.id || '';
                existingImageUrl = item.image || '';
                removeExistingImage = oldInput.remove_image === '1' || oldInput.remove_image === 1;
                removeImageInput.value = removeExistingImage ? '1' : '0';
                try {
                    existingImageName = existingImageUrl ? decodeURIComponent(new URL(existingImageUrl, window.location.href).pathname.split('/').pop()) : '';
                } catch (error) {
                    existingImageName = text.imageCurrent;
                }
                form.action = '{{ route('banners.edit') }}';
                modalTitle.textContent = text.editTitle;
                submitBtn.textContent = text.update;
            } else {
                form.action = '{{ route('banners.add') }}';
            }
        }
        fields.judul.value = oldInput.judul || '';
        fields.posisi.value = oldInput.posisi || 'Home Hero';
        fields.status.value = oldInput.status || 'aktif';
        fields.urutan.value = oldInput.urutan || 1;
        fields.targetType.value = oldInput.target_type || 'none';
        fields.targetId.value = oldInput.target_id || '';
        fields.targetUrl.value = oldInput.target_url || '';
        if (oldInput.target_type === 'internal') fields.internal.value = oldInput.target_url || 'dashboard';
        if (oldInput.target_type === 'news') fields.news.value = oldInput.target_id || '';
        if (oldInput.target_type === 'video') fields.video.value = oldInput.target_id || '';
        if (oldInput.target_type === 'bimbel') fields.bimbel.value = oldInput.target_id || '';
        if (oldInput.target_type === 'external') fields.externalUrl.value = oldInput.target_url || '';
        restoreExistingImage();
        updateTargetFields();
        bootstrap.Modal.getOrCreateInstance(modal).show();
    @endif
});
</script>
@endsection