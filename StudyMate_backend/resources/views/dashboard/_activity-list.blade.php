@forelse($activities as $activity)
    <div class="list-group-item px-0 {{ !empty($compact) ? 'py-2' : 'py-3' }} bg-transparent border-0 d-flex gap-3 align-items-start dashboard-activity-item">
        <div class="status-dot mt-1"></div>
        <div class="min-w-0">
            <div class="{{ !empty($compact) ? 'dashboard-activity-description' : '' }}">{{ $activity->localized_description }}</div>
            <small class="text-muted">{{ $activity->created_at->copy()->timezone('Asia/Jakarta')->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }}</small>
        </div>
    </div>
@empty
    <div class="text-muted py-4 text-center">{{ __('dashboard.activity_unavailable') }}</div>
@endforelse
