@forelse($items as $item)
    <div class="col-12 col-md-6 col-xl-4">
        <div class="card border-0 rounded-4 shadow-sm h-100 overflow-hidden">
            @if(!empty($item['image']))
                <img src="{{ $item['image'] }}" class="card-img-top" alt="banner">
            @else
                <div class="banner-card-image-placeholder"><i class="fa fa-image"></i> {{ __('common.no_image') }}</div>
            @endif
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <div class="fw-semibold">{{ $item['judul'] }}</div>
                        <div class="text-muted small">{{ ['Home Hero' => __('banners.home_hero'), 'Popup' => __('banners.popup')][$item['posisi']] ?? $item['posisi'] }}</div>
                    </div>
                    <span class="badge text-bg-{{ ($item['status'] ?? 'aktif') === 'aktif' ? 'success' : 'secondary' }}">{{ ($item['status'] ?? 'aktif') === 'aktif' ? __('common.active') : __('common.draft') }}</span>
                </div>
                <div class="small text-muted">{{ __('banners.order') }}: {{ $item['urutan'] ?? 1 }}</div>
                <div class="d-flex gap-2 mt-3">
                    <button type="button" class="btn btn-sm btn-outline-primary" data-banner-edit data-item='@json($item)' data-bs-toggle="modal" data-bs-target="#bannerModal">{{ __('common.edit') }}</button>
                    <form method="POST" action="{{ route('banners.delete') }}" class="d-inline">
                        @csrf
                        <input type="hidden" name="id" value="{{ $item['id'] }}">
                        <button type="button" class="btn btn-sm btn-outline-danger" data-delete-trigger data-delete-name="{{ $item['judul'] }}">{{ __('common.delete') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@empty
    <div class="col-12"><div class="text-center py-5 text-muted">{{ __('common.empty_state') }}</div></div>
@endforelse
