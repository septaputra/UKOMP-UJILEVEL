@forelse($items as $item)
    <div class="col-12 col-lg-6">
        <div class="card border-0 rounded-4 shadow-sm h-100">
            <div class="card-body bimbel-card-body">
                <div class="bimbel-card-media">
                    <div class="bimbel-logo-frame">
                        <img src="{{ !empty($item['logo_path']) ? $item['logo_path'] : (!empty($item['logo']) ? $item['logo'] : asset('images/default-toga.svg')) }}" alt="{{ __('tutoring.logo') }} {{ $item['nama'] }}">
                    </div>
                </div>
                <div class="bimbel-card-info">
                    <div class="fw-semibold">{{ $item['nama'] }}</div>
                    <div class="text-muted small">{{ $item['kota'] }}, {{ $item['provinsi'] }} · {{ ($item['jenjang'] ?? '') === 'Kuliah' ? __('tutoring.college') : $item['jenjang'] }}</div>
                    <div class="small mt-1">
                        <span class="badge text-bg-light">{{ __('tutoring.'.$item['category']) }}</span>
                        <span class="badge {{ $item['status'] === 'published' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ __('tutoring.'.$item['status']) }}</span>
                    </div>
                    <div class="small text-muted mt-2">{{ __('tutoring.maps_link') }}:
                        @if(!empty($item['maps']))
                            <a href="{{ $item['maps'] }}" target="_blank" rel="noopener">{{ __('common.open') }}</a>
                        @else
                            <span>{{ __('tutoring.no_maps') }}</span>
                        @endif
                        · {{ __('tutoring.website') }}:
                        @if(!empty($item['website']))
                            <a href="{{ $item['website'] }}" target="_blank" rel="noopener">{{ __('common.open') }}</a>
                        @else
                            <span>{{ __('tutoring.no_website') }}</span>
                        @endif
                    </div>
                    <div class="d-flex gap-2 mt-3">
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bimbel-edit data-item='@json($item)' data-bs-toggle="modal" data-bs-target="#bimbelModal">{{ __('common.edit') }}</button>
                        <form method="POST" action="{{ route('bimbel.delete') }}" class="d-inline">
                            @csrf
                            <input type="hidden" name="id" value="{{ $item['id'] }}">
                            <button type="button" class="btn btn-sm btn-outline-danger" data-delete-trigger data-delete-name="{{ $item['nama'] }}">{{ __('common.delete') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@empty
    <div class="col-12">
        <div class="text-center py-5 text-muted">
            @if(!empty($hasActiveFilters))
                <h5 class="fw-semibold mb-2">{{ __('tutoring.not_found_title') }}</h5>
                <div>{{ __('tutoring.not_found_description') }}</div>
            @else
                <h5 class="fw-semibold mb-2">{{ __('tutoring.empty_title') }}</h5>
                <div>{{ __('tutoring.empty_description') }}</div>
            @endif
        </div>
    </div>
@endforelse
