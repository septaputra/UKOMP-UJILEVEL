@extends('layouts.app')
@section('title', __('tutoring.title'))
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <div class="text-muted small">{{ __('tutoring.description') }}</div>
        <h4 class="mb-0 fw-semibold">{{ __('tutoring.title') }}</h4>
    </div>
    <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#bimbelModal" id="bimbelCreateBtn">
        <i class="fa fa-plus me-2"></i>{{ __('tutoring.add') }}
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

<div class="card border-0 shadow-sm rounded-4 p-3 mb-4" id="bimbelSearchBar">
    <div class="d-flex gap-2 align-items-center flex-column flex-md-row">
        <div class="flex-grow-1 w-100">
            <label class="visually-hidden" for="bimbelLiveSearch">{{ __('tutoring.search_label') }}</label>
            <input type="search" class="form-control form-control-lg" id="bimbelLiveSearch" value="{{ request('search') }}" placeholder="{{ __('tutoring.search_placeholder') }}" autocomplete="off">
        </div>
        <button type="button" class="btn btn-outline-primary btn-lg flex-shrink-0 bimbel-category-button" id="bimbelCategoryBtn" data-bs-toggle="modal" data-bs-target="#bimbelCategoryModal">
            {{ __('common.category') }} <i class="fa fa-chevron-down ms-1"></i>
        </button>
    </div>
    <div class="small text-muted mt-2 d-none" id="bimbelSearchLoading"><span class="spinner-border spinner-border-sm me-1"></span>{{ __('tutoring.searching') }}</div>
</div>
<div class="text-muted small mb-3" id="bimbelResultCount">{{ __('tutoring.result_count', ['count' => $items->count(), 'total' => $totalCount]) }}</div>

@if($legacyItems->isNotEmpty())
    <div class="alert alert-warning">
        <div class="fw-semibold">{{ __('tutoring.legacy_title') }}</div>
        <div>{{ __('tutoring.legacy_notice', ['count' => $legacyItems->count()]) }}</div>
        <div class="mt-2">
            @foreach($legacyItems as $legacyItem)
                <details class="mb-2">
                    <summary>
                        {{ $legacyItem['nama'] }}
                        @if($legacyItem['kota'] || $legacyItem['provinsi'])
                            — {{ trim($legacyItem['kota'].' '.$legacyItem['provinsi']) }}
                        @endif
                        @if($legacyItem['jenjang'])
                            · {{ $legacyItem['jenjang'] }}
                        @endif
                    </summary>
                    <dl class="row small mt-2 mb-0">
                        <dt class="col-sm-3">{{ __('tutoring.address') }}</dt><dd class="col-sm-9">{{ $legacyItem['alamat'] ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('tutoring.description_label') }}</dt><dd class="col-sm-9">{{ $legacyItem['deskripsi'] ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('tutoring.contact') }}</dt><dd class="col-sm-9">{{ $legacyItem['kontak'] ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('tutoring.maps_link') }}</dt><dd class="col-sm-9">{{ $legacyItem['maps'] ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('tutoring.website') }}</dt><dd class="col-sm-9">{{ $legacyItem['website'] ?: '—' }}</dd>
                    </dl>
                    @if($legacyItem['has_legacy_image'])
                        <div class="small mt-2">{{ __('tutoring.legacy_image_notice') }}</div>
                    @endif
                </details>
            @endforeach
        </div>
    </div>
@endif

<div class="row g-4" id="bimbelCardList">
    @include('bimbel._cards', ['items' => $items, 'hasActiveFilters' => request('search') || request('jenjang') || request('provinsi') || request('kota')])
</div>

<div class="modal fade" id="bimbelCategoryModal" tabindex="-1" aria-labelledby="bimbelCategoryModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0">
                <h5 class="modal-title" id="bimbelCategoryModalTitle">{{ __('tutoring.category_filter') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="bimbel_filter_jenjang">{{ __('tutoring.level') }}</label>
                        <select class="form-select" id="bimbel_filter_jenjang">
                            <option value="">{{ __('common.all') }}</option>
                            @foreach($levels as $level)
                                <option value="{{ $level }}" @selected(request('jenjang') === $level)>{{ in_array($level, ['Universitas', 'Kuliah'], true) ? __('tutoring.college') : $level }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="bimbel_filter_provinsi">{{ __('tutoring.province') }}</label>
                        <select class="form-select" id="bimbel_filter_provinsi">
                            <option value="">{{ __('common.all') }}</option>
                            @foreach($provinces as $province)
                                <option value="{{ $province }}" @selected(request('provinsi') === $province)>{{ $province }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="bimbel_filter_kota">{{ __('tutoring.city') }}</label>
                        <select class="form-select" id="bimbel_filter_kota" data-selected="{{ request('kota') }}">
                            <option value="">{{ __('common.all') }}</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-outline-secondary" id="bimbelCategoryReset">{{ __('common.reset') }}</button>
                <button type="button" class="btn btn-warning" id="bimbelCategoryApply">{{ __('common.apply') }}</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="bimbelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <form id="bimbelForm" method="POST" action="{{ route('bimbel.add') }}">
                @csrf
                <input type="hidden" name="id" id="bimbel_id">
                <div class="modal-header border-0">
                    <h5 class="modal-title" id="bimbelModalTitle">{{ __('tutoring.create_title') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">{{ __('tutoring.institution_name') }}</label>
                            <input type="text" class="form-control" name="nama" id="bimbel_nama" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('tutoring.address') }}</label>
                            <input type="text" class="form-control" name="alamat" id="bimbel_alamat" placeholder="{{ __('tutoring.address_placeholder') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('tutoring.province') }}</label>
                            <select class="form-select" name="provinsi" id="bimbel_provinsi" required>
                                <option value="">{{ __('tutoring.choose_province') }}</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('tutoring.city') }}</label>
                            <select class="form-select" name="kota" id="bimbel_kota" required>
                                <option value="">{{ __('tutoring.choose_city_after_province') }}</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('tutoring.description_label') }}</label>
                            <textarea class="form-control" name="deskripsi" id="bimbel_deskripsi" rows="3" required></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('tutoring.contact') }}</label>
                            <input type="text" class="form-control" name="kontak" id="bimbel_kontak" placeholder="0812-..." required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('tutoring.modality') }}</label>
                            <select class="form-select" name="category" id="bimbel_category" required>
                                <option value="">{{ __('tutoring.choose_modality') }}</option>
                                <option value="offline">{{ __('tutoring.offline') }}</option>
                                <option value="online">{{ __('tutoring.online') }}</option>
                                <option value="hybrid">{{ __('tutoring.hybrid') }}</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('tutoring.level') }}</label>
                            <select class="form-select" name="jenjang" id="bimbel_jenjang" required>
                                <option value="">{{ __('tutoring.choose_level') }}</option>
                                <option value="SD">SD</option>
                                <option value="SMP">SMP</option>
                                <option value="SMA">SMA</option>
                                <option value="SMK">SMK</option>
                                <option value="Kuliah">{{ __('tutoring.college') }}</option>
                                <option value="SD-SMP">SD-SMP</option>
                                <option value="SMP-SMA">SMP-SMA</option>
                                <option value="SD-SMA">SD-SMA</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('tutoring.status') }}</label>
                            <select class="form-select" name="status" id="bimbel_status" required>
                                <option value="draft">{{ __('tutoring.draft') }}</option>
                                <option value="published">{{ __('tutoring.published') }}</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('tutoring.minimum_price') }}</label>
                            <input type="number" class="form-control" name="minimum_price" id="bimbel_minimum_price" min="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('tutoring.maximum_price') }}</label>
                            <input type="number" class="form-control" name="maximum_price" id="bimbel_maximum_price" min="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('tutoring.logo_optional') }}</label>
                            <div class="image-upload-box">
                                <div class="image-upload-preview-wrap">
                                    <img id="bimbel_logo_preview" class="image-upload-preview d-none" alt="{{ __('common.preview') }} {{ __('tutoring.logo') }}">
                                    <div id="bimbel_logo_placeholder" class="image-upload-placeholder">
                                        <i class="fa fa-image"></i>
                                        <span class="image-upload-placeholder-title">{{ __('common.no_image') }}</span>
                                        <span class="image-upload-placeholder-help">{{ __('tutoring.drop_or_choose') }}</span>
                                    </div>
                                </div>
                                <div class="image-upload-meta">
                                    <div id="bimbel_logo_name" class="image-upload-file-name">{{ __('common.no_file') }}</div>
                                    <div class="image-upload-actions">
                                        <input type="file" id="bimbel_logo_file" class="image-upload-input" accept="image/jpeg,image/jpg,image/png">
                                        <button type="button" class="image-upload-button" data-trigger="bimbel_logo_file"><i class="fa fa-upload"></i> {{ __('common.choose_image') }}</button>
                                        <button type="button" id="bimbel_logo_clear" class="image-upload-clear"><i class="fa fa-trash"></i> {{ __('common.delete') }}</button>
                                    </div>
                                </div>
                                <input type="hidden" name="logo_path" id="bimbel_logo_path" value="">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('tutoring.poster_required') }}</label>
                            <div class="image-upload-box">
                                <div class="image-upload-preview-wrap">
                                    <img id="bimbel_poster_preview" class="image-upload-preview d-none" alt="{{ __('common.preview') }} {{ __('tutoring.poster') }}">
                                    <div id="bimbel_poster_placeholder" class="image-upload-placeholder">
                                        <i class="fa fa-image"></i>
                                        <span class="image-upload-placeholder-title">{{ __('common.no_image') }}</span>
                                        <span class="image-upload-placeholder-help">{{ __('tutoring.drop_or_choose') }}</span>
                                    </div>
                                </div>
                                <div class="image-upload-meta">
                                    <div id="bimbel_poster_name" class="image-upload-file-name">{{ __('common.no_file') }}</div>
                                    <div class="image-upload-actions">
                                        <input type="file" id="bimbel_poster_file" class="image-upload-input" accept="image/jpeg,image/jpg,image/png">
                                        <button type="button" class="image-upload-button" data-trigger="bimbel_poster_file"><i class="fa fa-upload"></i> {{ __('common.choose_image') }}</button>
                                        <button type="button" id="bimbel_poster_clear" class="image-upload-clear"><i class="fa fa-trash"></i> {{ __('common.delete') }}</button>
                                    </div>
                                </div>
                                <input type="hidden" name="poster_path" id="bimbel_poster_path" value="">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('tutoring.maps_link') }}</label>
                            <input type="url" class="form-control" name="maps" id="bimbel_maps" placeholder="https://maps.google.com/...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('tutoring.website') }}</label>
                            <input type="url" class="form-control" name="website" id="bimbel_website" placeholder="https://example.com">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-warning" id="bimbelSubmit">{{ __('common.save') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const text = {{ \Illuminate\Support\Js::from([
        'noFile' => __('common.no_file'),
        'imageNew' => __('common.image_new'),
        'imageCurrent' => __('common.image_current'),
        'imageFormatError' => __('common.image_format_error'),
        'imageSizeError' => __('common.image_size_error'),
        'createTitle' => __('tutoring.create_title'),
        'editTitle' => __('tutoring.edit_title'),
        'save' => __('common.save'),
        'update' => __('common.update'),
        'requiredError' => __('tutoring.required_error'),
        'mapsError' => __('tutoring.maps_error'),
        'websiteError' => __('tutoring.website_error'),
        'chooseProvince' => __('tutoring.choose_province'),
        'chooseCity' => __('tutoring.choose_city'),
        'chooseCityAfterProvince' => __('tutoring.choose_city_after_province'),
        'loading' => __('tutoring.loading_regions'),
        'regionLoadError' => __('tutoring.region_load_error'),
        'resultCount' => __('tutoring.result_count'),
        'searchFailed' => __('tutoring.search_failed'),
        'all' => __('common.all'),
        'cityLoadError' => __('tutoring.city_load_error'),
    ]) }};
    const form = document.getElementById('bimbelForm');
    const modalTitle = document.getElementById('bimbelModalTitle');
    const submitBtn = document.getElementById('bimbelSubmit');
    const uploaders = {
        logo: {
            file: document.getElementById('bimbel_logo_file'),
            hidden: document.getElementById('bimbel_logo_path'),
            preview: document.getElementById('bimbel_logo_preview'),
            placeholder: document.getElementById('bimbel_logo_placeholder'),
            name: document.getElementById('bimbel_logo_name'),
            clear: document.getElementById('bimbel_logo_clear'),
            box: document.getElementById('bimbel_logo_preview').closest('.image-upload-preview-wrap'),
        },
        poster: {
            file: document.getElementById('bimbel_poster_file'),
            hidden: document.getElementById('bimbel_poster_path'),
            preview: document.getElementById('bimbel_poster_preview'),
            placeholder: document.getElementById('bimbel_poster_placeholder'),
            name: document.getElementById('bimbel_poster_name'),
            clear: document.getElementById('bimbel_poster_clear'),
            box: document.getElementById('bimbel_poster_preview').closest('.image-upload-preview-wrap'),
        },
    };
    const fields = {
        id: document.getElementById('bimbel_id'),
        nama: document.getElementById('bimbel_nama'),
        alamat: document.getElementById('bimbel_alamat'),
        kota: document.getElementById('bimbel_kota'),
        provinsi: document.getElementById('bimbel_provinsi'),
        deskripsi: document.getElementById('bimbel_deskripsi'),
        kontak: document.getElementById('bimbel_kontak'),
        jenjang: document.getElementById('bimbel_jenjang'),
        category: document.getElementById('bimbel_category'),
        status: document.getElementById('bimbel_status'),
        minimumPrice: document.getElementById('bimbel_minimum_price'),
        maximumPrice: document.getElementById('bimbel_maximum_price'),
        maps: document.getElementById('bimbel_maps'),
        website: document.getElementById('bimbel_website')
    };
    const regenciesUrl = {{ \Illuminate\Support\Js::from(route('bimbel.regencies', ['provinceCode' => '__PROVINCE_CODE__'])) }};
    const fallbackProvinces = {{ \Illuminate\Support\Js::from(config('indonesian_regions.provinces')) }};

    function setSelectPlaceholder(select, label) {
        select.replaceChildren(new Option(label, ''));
    }

    function loadProvinces(selectedProvince = '') {
        setSelectPlaceholder(fields.provinsi, text.chooseProvince);
        fallbackProvinces.sort((first, second) => first.name.localeCompare(second.name, 'id'));
        fallbackProvinces.forEach(function (province) {
            const option = new Option(province.name, province.name);
            option.dataset.id = province.code;
            fields.provinsi.add(option);
        });
        const matchedProvince = fallbackProvinces.find(function (province) {
            return province.name.toLocaleLowerCase('id') === selectedProvince.toLocaleLowerCase('id');
        });
        fields.provinsi.value = matchedProvince ? matchedProvince.name : selectedProvince;
        fields.provinsi.disabled = false;
        return Promise.resolve(fallbackProvinces);
    }

    async function loadCities(provinceId, selectedCity = '') {
        setSelectPlaceholder(fields.kota, text.chooseCity);
        if (!provinceId) {
            setSelectPlaceholder(fields.kota, text.chooseCityAfterProvince);
            return;
        }
        fields.kota.options[0].textContent = text.loading;
        try {
            const endpoint = regenciesUrl.replace('__PROVINCE_CODE__', encodeURIComponent(provinceId));
            const response = await fetch(endpoint, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('City request failed');
            const result = await response.json();
            const cities = result.data;
            if (!Array.isArray(cities) || cities.length === 0) throw new Error('City list is empty');
            cities.sort((first, second) => first.name.localeCompare(second.name, 'id'));
            setSelectPlaceholder(fields.kota, text.chooseCity);
            cities.forEach(function (city) {
                fields.kota.add(new Option(city.name, city.name));
            });
            const matchedCity = cities.find(function (city) {
                return city.name.toLocaleLowerCase('id') === selectedCity.toLocaleLowerCase('id');
            });
            const cityValue = matchedCity ? matchedCity.name : selectedCity;
            if (selectedCity && !matchedCity) {
                fields.kota.add(new Option(selectedCity, selectedCity));
            }
            fields.kota.value = cityValue;
        } catch (error) {
            setSelectPlaceholder(fields.kota, text.regionLoadError);
        }
    }

    const provincesReady = loadProvinces();
    function resizeBimbelDescription() {
        const textarea = fields.deskripsi;
        if (!textarea) return;
        textarea.style.height = 'auto';
        const nextHeight = Math.min(Math.max(textarea.scrollHeight, 96), 240);
        textarea.style.height = nextHeight + 'px';
        textarea.style.overflowY = textarea.scrollHeight > 240 ? 'auto' : 'hidden';
    }
    fields.deskripsi.addEventListener('input', resizeBimbelDescription);
    fields.deskripsi.addEventListener('change', resizeBimbelDescription);
    document.getElementById('bimbelModal').addEventListener('shown.bs.modal', resizeBimbelDescription);
    fields.provinsi.addEventListener('change', function () {
        const selectedOption = fields.provinsi.selectedOptions[0];
        loadCities(selectedOption ? selectedOption.dataset.id : '');
    });

    function updateImagePreview(uploader, value) {
        if (value && /^data:image\//i.test(value)) {
            uploader.preview.src = value;
            uploader.preview.classList.remove('d-none');
            uploader.placeholder.classList.add('d-none');
        } else if (value && /^https?:\/\//i.test(value)) {
            uploader.preview.src = value;
            uploader.preview.classList.remove('d-none');
            uploader.placeholder.classList.add('d-none');
        } else {
            uploader.preview.src = '';
            uploader.preview.classList.add('d-none');
            uploader.placeholder.classList.remove('d-none');
        }

        uploader.name.textContent = value ? (value.startsWith('data:image') ? text.imageNew : text.imageCurrent) : text.noFile;
    }

    function setupImageUploader(uploader) {
        document.querySelector('[data-trigger="' + uploader.file.id + '"]').addEventListener('click', function () {
            uploader.file.click();
        });

        uploader.clear.addEventListener('click', function () {
            uploader.file.value = '';
            uploader.hidden.value = '';
            updateImagePreview(uploader, '');
            uploader.name.textContent = text.noFile;
        });

        function processFile(file) {
            if (!file) return;
            if (!file.type.match(/^image\/(jpeg|png|jpg)$/i)) {
                alert(text.imageFormatError);
                uploader.file.value = '';
                return;
            }
            if (file.size > 2 * 1024 * 1024) {
                alert(text.imageSizeError);
                uploader.file.value = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = function (event) {
                uploader.hidden.value = event.target.result;
                updateImagePreview(uploader, event.target.result);
                uploader.name.textContent = file.name;
                uploader.file.value = '';
            };
            reader.readAsDataURL(file);
        }

        uploader.file.addEventListener('change', function () {
            processFile(uploader.file.files && uploader.file.files[0]);
        });

        uploader.box.addEventListener('dragover', function (event) {
            event.preventDefault();
            uploader.box.classList.add('is-dragover');
        });
        uploader.box.addEventListener('dragleave', function () {
            uploader.box.classList.remove('is-dragover');
        });
        uploader.box.addEventListener('drop', function (event) {
            event.preventDefault();
            uploader.box.classList.remove('is-dragover');
            processFile(event.dataTransfer && event.dataTransfer.files && event.dataTransfer.files[0]);
        });
    }

    function resetForm() {
        fields.id.value = '';
        fields.nama.value = '';
        fields.alamat.value = '';
        fields.kota.value = '';
        fields.provinsi.value = '';
        setSelectPlaceholder(fields.kota, text.chooseCityAfterProvince);
        fields.deskripsi.value = '';
        fields.kontak.value = '';
        fields.jenjang.value = '';
        fields.category.value = '';
        fields.status.value = 'draft';
        fields.minimumPrice.value = '';
        fields.maximumPrice.value = '';
        uploaders.logo.hidden.value = '';
        uploaders.poster.hidden.value = '';
        fields.maps.value = '';
        fields.website.value = '';
        updateImagePreview(uploaders.logo, '');
        updateImagePreview(uploaders.poster, '');
        resizeBimbelDescription();
        form.action = '{{ route('bimbel.add') }}';
        modalTitle.textContent = text.createTitle;
        submitBtn.textContent = text.save;
    }

    setupImageUploader(uploaders.logo);
    setupImageUploader(uploaders.poster);
    updateImagePreview(uploaders.logo, uploaders.logo.hidden.value || '');
    updateImagePreview(uploaders.poster, uploaders.poster.hidden.value || '');

    document.getElementById('bimbelCreateBtn').addEventListener('click', function () {
        resetForm();
    });

    document.addEventListener('click', async function (event) {
        const button = event.target.closest('[data-bimbel-edit]');
        if (!button) return;
        const item = JSON.parse(button.dataset.item || '{}');
            await provincesReady;
            fields.id.value = item.id || '';
            fields.nama.value = item.nama || '';
            fields.alamat.value = item.alamat || '';
            fields.provinsi.value = item.provinsi || '';
            const selectedProvince = fields.provinsi.selectedOptions[0];
            await loadCities(selectedProvince ? selectedProvince.dataset.id : '', item.kota || '');
            fields.deskripsi.value = item.deskripsi || '';
            resizeBimbelDescription();
            fields.kontak.value = item.kontak || '';
            fields.jenjang.value = item.jenjang || '';
            fields.category.value = item.category || '';
            fields.status.value = item.status || 'draft';
            fields.minimumPrice.value = item.minimum_price ?? '';
            fields.maximumPrice.value = item.maximum_price ?? '';
            uploaders.logo.hidden.value = item.logo_path || item.logo || '';
            uploaders.poster.hidden.value = item.poster_path || item.poster || '';
            fields.maps.value = item.maps || '';
            fields.website.value = item.website || '';
            updateImagePreview(uploaders.logo, uploaders.logo.hidden.value);
            updateImagePreview(uploaders.poster, uploaders.poster.hidden.value);
            form.action = '{{ route('bimbel.edit') }}';
            modalTitle.textContent = text.editTitle;
            submitBtn.textContent = text.update;
    });

    form.addEventListener('submit', function (event) {
        const nama = fields.nama.value.trim();
        const kota = fields.kota.value.trim();
        const provinsi = fields.provinsi.value.trim();
        const alamat = fields.alamat.value.trim();
        const deskripsi = fields.deskripsi.value.trim();
        const kontak = fields.kontak.value.trim();
        const jenjang = fields.jenjang.value.trim();
        const category = fields.category.value;
        const status = fields.status.value;
        if (!nama || !alamat || !deskripsi || !kontak || !kota || !provinsi || !jenjang || !category || !status) {
            event.preventDefault();
            alert(text.requiredError);
            return;
        }
        if (fields.maps.value && !/^https?:\/\//i.test(fields.maps.value.trim())) {
            event.preventDefault();
            alert(text.mapsError);
            return;
        }
        if (fields.website.value && !/^https?:\/\//i.test(fields.website.value.trim())) {
            event.preventDefault();
            alert(text.websiteError);
        }
    });
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('bimbelLiveSearch');
    const cardList = document.getElementById('bimbelCardList');
    const resultCount = document.getElementById('bimbelResultCount');
    const searchLoading = document.getElementById('bimbelSearchLoading');
    const categoryModalElement = document.getElementById('bimbelCategoryModal');
    const province = document.getElementById('bimbel_filter_provinsi');
    const city = document.getElementById('bimbel_filter_kota');
    const level = document.getElementById('bimbel_filter_jenjang');
    const resetButton = document.getElementById('bimbelCategoryReset');
    const applyButton = document.getElementById('bimbelCategoryApply');
    const endpointTemplate = @json(route('bimbel.regencies', ['provinceCode' => '__PROVINCE_CODE__']));
    const provinceCodes = {{ \Illuminate\Support\Js::from([
        'Aceh' => '11', 'Sumatera Utara' => '12', 'Sumatera Barat' => '13', 'Riau' => '14',
        'Jambi' => '15', 'Sumatera Selatan' => '16', 'Bengkulu' => '17', 'Lampung' => '18',
        'Kepulauan Bangka Belitung' => '19', 'Kepulauan Riau' => '21', 'DKI Jakarta' => '31',
        'Jawa Barat' => '32', 'Jawa Tengah' => '33', 'Daerah Istimewa Yogyakarta' => '34',
        'Jawa Timur' => '35', 'Banten' => '36', 'Bali' => '51', 'Nusa Tenggara Barat' => '52',
        'Nusa Tenggara Timur' => '53', 'Kalimantan Barat' => '61', 'Kalimantan Tengah' => '62',
        'Kalimantan Selatan' => '63', 'Kalimantan Timur' => '64', 'Kalimantan Utara' => '65',
        'Sulawesi Utara' => '71', 'Sulawesi Tengah' => '72', 'Sulawesi Selatan' => '73',
        'Sulawesi Tenggara' => '74', 'Gorontalo' => '75', 'Sulawesi Barat' => '76',
        'Maluku' => '81', 'Maluku Utara' => '82', 'Papua' => '91', 'Papua Barat' => '92',
        'Papua Selatan' => '93', 'Papua Tengah' => '94', 'Papua Pegunungan' => '95',
        'Papua Barat Daya' => '96'
    ]) }};

    let activeJenjang = {{ \Illuminate\Support\Js::from(request('jenjang', '')) }};
    let activeProvinsi = {{ \Illuminate\Support\Js::from(request('provinsi', '')) }};
    let activeKota = {{ \Illuminate\Support\Js::from(request('kota', '')) }};
    let debounceTimer = null;
    let activeController = null;
    let requestSequence = 0;

    async function loadCategoryCities(selectedCity = '', preserveCity = true) {
        city.replaceChildren(new Option(text.all, ''));
        const provinceCode = provinceCodes[province.value] || '';
        if (!provinceCode) return;
        try {
            const response = await fetch(endpointTemplate.replace('__PROVINCE_CODE__', encodeURIComponent(provinceCode)), {
                headers: { Accept: 'application/json' }
            });
            if (!response.ok) throw new Error('City request failed');
            const result = await response.json();
            if (!Array.isArray(result.data)) throw new Error('City list is empty');
            result.data.sort((first, second) => first.name.localeCompare(second.name, 'id'));
            result.data.forEach(function (item) {
                city.add(new Option(item.name, item.name));
            });
            if (preserveCity && selectedCity) {
                const matchedCity = result.data.find(function (item) {
                    return item.name.toLocaleLowerCase('id') === selectedCity.toLocaleLowerCase('id');
                });
                city.value = matchedCity ? matchedCity.name : '';
            }
        } catch (error) {
            city.replaceChildren(new Option(text.cityLoadError, ''));
        }
    }

    async function runLiveSearch() {
        const sequence = ++requestSequence;
        if (activeController) activeController.abort();
        activeController = new AbortController();
        const controller = activeController;
        const params = new URLSearchParams();
        params.set('live', '1');
        params.set('search', searchInput.value.trim());
        if (activeJenjang) params.set('jenjang', activeJenjang);
        if (activeProvinsi) params.set('provinsi', activeProvinsi);
        if (activeKota) params.set('kota', activeKota);

        searchLoading.classList.remove('d-none');
        try {
            const response = await fetch('{{ route('bimbel') }}?' + params.toString(), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: controller.signal
            });
            if (!response.ok) throw new Error(text.searchFailed);
            const result = await response.json();
            if (sequence !== requestSequence) return;
            cardList.innerHTML = result.html;
            resultCount.textContent = text.resultCount.replace(':count', result.count).replace(':total', result.total);

            const pageUrl = new URL(window.location.href);
            const value = searchInput.value.trim();
            if (value) pageUrl.searchParams.set('search', value); else pageUrl.searchParams.delete('search');
            if (activeJenjang) pageUrl.searchParams.set('jenjang', activeJenjang); else pageUrl.searchParams.delete('jenjang');
            if (activeProvinsi) pageUrl.searchParams.set('provinsi', activeProvinsi); else pageUrl.searchParams.delete('provinsi');
            if (activeKota) pageUrl.searchParams.set('kota', activeKota); else pageUrl.searchParams.delete('kota');
            window.history.replaceState({}, document.title, pageUrl);
        } catch (error) {
            if (sequence === requestSequence && error.name !== 'AbortError') {
                resultCount.textContent = text.searchFailed;
            }
        } finally {
            if (sequence === requestSequence) {
                searchLoading.classList.add('d-none');
                activeController = null;
            }
        }
    }

    searchInput.addEventListener('input', function () {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(runLiveSearch, 300);
    });

    categoryModalElement.addEventListener('show.bs.modal', function () {
        level.value = activeJenjang;
        province.value = activeProvinsi;
        if (activeProvinsi) {
            loadCategoryCities(activeKota, true);
        } else {
            city.replaceChildren(new Option(text.all, ''));
        }
    });

    province.addEventListener('change', function () {
        city.dataset.selected = '';
        loadCategoryCities('', false);
    });

    resetButton.addEventListener('click', function () {
        level.value = '';
        province.value = '';
        city.replaceChildren(new Option(text.all, ''));
    });

    applyButton.addEventListener('click', function () {
        activeJenjang = level.value;
        activeProvinsi = province.value;
        activeKota = city.value;
        bootstrap.Modal.getInstance(categoryModalElement)?.hide();
        runLiveSearch();
    });

    level.value = activeJenjang;
    province.value = activeProvinsi;
    if (activeProvinsi) {
        loadCategoryCities(activeKota, true);
    }
});
</script>
@endsection