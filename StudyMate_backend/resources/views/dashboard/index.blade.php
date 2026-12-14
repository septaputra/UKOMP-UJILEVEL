@extends('layouts.app')
@section('title', __('dashboard.title'))
@section('content')
<div class="row g-3 mb-4">
    @php
        $cards = [
            ['label'=>__('dashboard.total_users'),'value'=>$stats['total_user'],'icon'=>'users'],
            ['label'=>__('dashboard.active_users'),'value'=>$stats['user_aktif'] ?? 0,'icon'=>'user-check'],
            ['label'=>__('dashboard.active_banners'),'value'=>$stats['banner'] ?? 0,'icon'=>'image'],
            ['label'=>__('dashboard.total_news'),'value'=>$stats['berita'] ?? 0,'icon'=>'newspaper'],
            ['label'=>__('dashboard.total_videos'),'value'=>$stats['video'] ?? 0,'icon'=>'circle-play'],
            ['label'=>__('dashboard.total_tutoring'),'value'=>$stats['tempat_bimbel'] ?? 0,'icon'=>'location-dot'],
        ];
    @endphp
    @foreach($cards as $card)
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="card border-0 rounded-4 shadow-sm h-100 hover-card app-surface">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small">{{ $card['label'] }}</div>
                        <div class="fs-3 fw-bold">{{ $card['value'] }}</div>
                    </div>
                    <div class="accent-circle"><i class="fa fa-{{ $card['icon'] }}"></i></div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card border-0 rounded-4 shadow-sm h-100 app-surface dashboard-activity-card">
            <div class="card-body d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <div class="text-muted small">{{ __('dashboard.activity_chart') }}</div>
                        <div class="fw-semibold">{{ __('dashboard.weekly_trend') }}</div>
                    </div>
                    <span class="badge text-bg-warning">{{ __('dashboard.realtime_theme') }}</span>
                </div>
                <div class="dashboard-activity-chart">
                    <canvas id="dashboardChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card border-0 rounded-4 shadow-sm h-100 app-surface dashboard-activity-card">
            <div class="card-body d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                    <div class="text-muted small">{{ __('dashboard.recent_activity') }}</div>
                    @if($activityCount > $activities->count())
                        <button type="button" class="btn btn-sm dashboard-view-all-button" data-bs-toggle="modal" data-bs-target="#allActivityModal" id="viewAllActivities">
                            {{ __('dashboard.view_all_activity') }} &gt;
                        </button>
                    @endif
                </div>
                <div class="list-group list-group-flush dashboard-activity-preview" id="dashboardActivityPreview">
                    @include('dashboard._activity-list', ['activities' => $activities, 'compact' => true])
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="allActivityModal" tabindex="-1" aria-labelledby="allActivityModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg app-surface">
            <div class="modal-header border-0">
                <h5 class="modal-title" id="allActivityModalTitle">{{ __('dashboard.all_activity') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button>
            </div>
            <div class="modal-body" id="allActivityList" aria-live="polite">
                <div class="text-muted text-center py-4">
                    <span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>{{ __('common.loading') }}
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 rounded-4 shadow-sm h-100 app-surface">
            <div class="card-body">
                <div class="fw-semibold mb-3">{{ __('dashboard.quick_actions') }}</div>
                <div class="row g-3">
                    @foreach([
                        ['label'=>__('dashboard.add_banner'),'icon'=>'image','href'=>'/banners'],
                        ['label'=>__('dashboard.add_news'),'icon'=>'newspaper','href'=>'/berita'],
                        ['label'=>__('dashboard.add_video'),'icon'=>'circle-play','href'=>'/videos'],
                        ['label'=>__('dashboard.add_tutoring'),'icon'=>'location-dot','href'=>'/bimbel'],
                        ['label'=>__('dashboard.monitor_users'),'description'=>__('dashboard.monitor_users_description'),'icon'=>'users','href'=>route('users')],
                    ] as $action)
                    <div class="col-12 col-md-6">
                        <a href="{{ $action['href'] }}" class="text-decoration-none">
                            <div class="card border-0 rounded-4 h-100 quick-action-card">
                                <div class="card-body d-flex align-items-center gap-3">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center accent-circle alt"><i class="fa fa-{{ $action['icon'] }}"></i></div>
                                    <div>
                                        <div class="fw-semibold">{{ $action['label'] }}</div>
                                        <div class="text-muted small">{{ $action['description'] ?? __('dashboard.shortcut') }}</div>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card border-0 rounded-4 shadow-sm h-100 app-surface">
            <div class="card-body">
                <div class="fw-semibold mb-3">{{ __('dashboard.admin_focus') }}</div>
                <div class="d-flex flex-column gap-3">
                    <div class="p-3 rounded-4 accent-panel">
                        <div class="small text-muted">{{ __('dashboard.core_task') }}</div>
                        <div class="fw-semibold">{{ __('dashboard.core_task_description') }}</div>
                    </div>
                    <div class="p-3 rounded-4 accent-panel alt">
                        <div class="small text-muted">{{ __('dashboard.target') }}</div>
                        <div class="fw-semibold">{{ __('dashboard.target_description') }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){
    const activityModal = document.getElementById('allActivityModal');
    const activityList = document.getElementById('allActivityList');
    let activityHistoryLoaded = false;

    if (activityModal) {
        activityModal.addEventListener('show.bs.modal', async function () {
            if (activityHistoryLoaded) return;

            try {
                const response = await fetch(@json(route('dashboard.activities')), {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!response.ok) throw new Error('Failed to load activity history.');
                const result = await response.json();
                activityList.innerHTML = result.html;
                activityHistoryLoaded = true;
            } catch (error) {
                activityList.innerHTML = '<div class="alert alert-danger mb-0">{{ __('dashboard.activity_load_error') }}</div>';
            }
        });
    }

    const canvas = document.getElementById('dashboardChart');
    if(!canvas || typeof Chart === 'undefined') return;

    const readThemeColors = () => {
        const styles = getComputedStyle(document.documentElement);
        return {
            textColor: styles.getPropertyValue('--text').trim() || '#E5E7EB',
            mutedColor: styles.getPropertyValue('--muted').trim() || '#9CA3AF',
            borderColor: styles.getPropertyValue('--border').trim() || '#1F2933',
            primary: styles.getPropertyValue('--primary').trim() || '#F97316',
            card: styles.getPropertyValue('--card').trim() || '#111827',
        };
    };

    const colors = readThemeColors();
    const chart = new Chart(canvas, {
        type: 'bar',
        data: {
            labels: @json(array_values(__('dashboard.days'))),
            datasets: [{
                label: @json(__('dashboard.chart_label')),
                data: @json($chartData),
                backgroundColor: colors.primary,
                borderRadius: 12,
                barThickness: 18,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    labels: { color: colors.textColor }
                },
                tooltip: {
                    backgroundColor: colors.card,
                    titleColor: colors.textColor,
                    bodyColor: colors.textColor,
                    borderColor: colors.borderColor,
                    borderWidth: 1
                }
            },
            scales: {
                x: {
                    grid: { color: colors.borderColor },
                    ticks: { color: colors.mutedColor }
                },
                y: {
                    beginAtZero: true,
                    grid: { color: colors.borderColor },
                    ticks: { color: colors.mutedColor }
                }
            }
        }
    });

    document.addEventListener('studymate:theme-change', () => {
        const next = readThemeColors();
        chart.data.datasets[0].backgroundColor = next.primary;
        chart.options.plugins.legend.labels.color = next.textColor;
        chart.options.plugins.tooltip.backgroundColor = next.card;
        chart.options.plugins.tooltip.titleColor = next.textColor;
        chart.options.plugins.tooltip.bodyColor = next.textColor;
        chart.options.plugins.tooltip.borderColor = next.borderColor;
        chart.options.scales.x.grid.color = next.borderColor;
        chart.options.scales.x.ticks.color = next.mutedColor;
        chart.options.scales.y.grid.color = next.borderColor;
        chart.options.scales.y.ticks.color = next.mutedColor;
        chart.update();
    });
});
</script>

@endsection
