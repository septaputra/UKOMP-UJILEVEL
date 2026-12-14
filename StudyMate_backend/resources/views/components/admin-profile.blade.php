<div class="admin-sidebar-profile" role="group" aria-label="{{ __('navigation.admin_identity') }}">
    <div class="admin-profile-avatar" aria-hidden="true">
        @if($adminProfile['photo_url'])
            <img
                src="{{ $adminProfile['photo_url'] }}"
                alt=""
                class="admin-profile-photo"
                data-admin-profile-image
                loading="lazy"
                decoding="async"
            >
            <span class="admin-profile-avatar-fallback d-none">{{ $adminProfile['initials'] }}</span>
        @else
            <span class="admin-profile-avatar-fallback">{{ $adminProfile['initials'] }}</span>
        @endif
    </div>
    <div class="admin-profile-details">
        <div class="admin-profile-name" title="{{ $adminProfile['name'] }}">{{ $adminProfile['name'] }}</div>
        <div class="admin-profile-email" title="{{ $adminProfile['email'] }}">{{ $adminProfile['email'] }}</div>
    </div>
</div>
