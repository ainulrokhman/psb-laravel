@php
    $currentRoute = request()->route()->getName() ?? request()->path();
    $isActive = function ($route) use ($currentRoute) {
        if (is_array($route)) {
            return in_array($currentRoute, $route) || in_array(request()->path(), $route);
        }
        return $currentRoute === $route || request()->path() === $route || str_starts_with(request()->path(), $route);
    };
@endphp

<!-- Dashboard Section -->
<div class="menu-item">
    <a class="menu-link {{ $isActive('staff.dashboard') ? 'active' : '' }}" href="{{ route('staff.dashboard') }}">
        <span class="menu-icon me-5">
            <i class="fs-3 ki-solid ki-home"></i>
        </span>
        <span class="menu-title">Dashboard</span>
    </a>
</div>

<!-- Main Menu -->
<div id="kt_app_sidebar_menu" data-kt-menu="true" data-kt-menu-expand="false"
    class="menu menu-column menu-rounded menu-sub-indention">


    <!-- Referral Management Section -->
    <div class="menu-item pb-0 pt-0">
        <div class="menu-content">
            <span class="menu-heading">Sistem Referral</span>
        </div>
    </div>
    <div class="separator mb-4 mx-4"></div>

    <!-- Referral Management -->
    <div class="menu-item">
        <a class="menu-link {{ $isActive('staff.referral-management') ? 'active' : '' }}"
            href="{{ route('staff.referral-management') }}">
            <span class="menu-icon me-5">
                <i class="fs-3 ki-solid ki-gift"></i>
            </span>
            <span class="menu-title">Kelola Referral</span>
        </a>
    </div>

    <!-- Reports Section -->
    <div class="menu-item pb-0 pt-0">
        <div class="menu-content">
            <span class="menu-heading">Laporan</span>
        </div>
    </div>
    <div class="separator mb-4 mx-4"></div>

    <!-- Staff Reports -->
    <div class="menu-item">
        <a class="menu-link {{ $isActive('staff.reports') ? 'active' : '' }}" href="{{ route('staff.reports') }}">
            <span class="menu-icon me-5">
                <i class="fs-3 ki-solid ki-chart-bar"></i>
            </span>
            <span class="menu-title">Laporan Staff</span>
        </a>
    </div>

</div>
