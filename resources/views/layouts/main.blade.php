<!DOCTYPE html>
<html lang="id">
<!--begin::Head-->

<head>
    <base href="{{ url('/') }}/" />
    <title>{{ $page_title ?? 'Page Title' }} - {{ $appSettings['name'] ?? 'PSB Online' }}</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <link rel="shortcut icon" href="{{ $appSettings['favicon'] ?? '/assets/media/favicon.ico' }}" />
    <!--begin::Fonts(mandatory for all pages)-->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700" />
    <!--end::Fonts-->
    <!--begin::Vendor Stylesheets(used for this page only)-->
    <link href="assets/plugins/custom/datatables/datatables.bundle.css" rel="stylesheet" type="text/css" />
    <!--end::Vendor Stylesheets-->
    <!--begin::Global Stylesheets Bundle(mandatory for all pages)-->
    <link href="assets/plugins/global/plugins.bundle.css" rel="stylesheet" type="text/css" />
    <link href="assets/css/style.bundle.css" rel="stylesheet" type="text/css" />
    <!--end::Global Stylesheets Bundle-->

    <!--begin::Dynamic Theme CSS-->
    <style>
        {!! $themeCSS !!}
    </style>
    <!--end::Dynamic Theme CSS-->
    @stack('styles')
    <script>
        // Frame-busting to prevent site from being loaded within a frame without permission (click-jacking) if (window.top != window.self) { window.top.location.replace(window.self.location.href); }
    </script>
</head>
<!--end::Head-->
<!--begin::Body-->

<body id="kt_app_body" data-kt-app-sidebar-enabled="true" data-kt-app-sidebar-fixed="true"
    data-kt-app-sidebar-push-header="true" data-kt-app-sidebar-push-toolbar="true"
    data-kt-app-sidebar-push-footer="true" class="app-default">
    <!--begin::Theme mode setup on page load-->
    <script>
        var defaultThemeMode = "light";
        var themeMode;
        if (document.documentElement) {
            if (document.documentElement.hasAttribute("data-bs-theme-mode")) {
                themeMode = document.documentElement.getAttribute("data-bs-theme-mode");
            } else {
                if (localStorage.getItem("data-bs-theme") !== null) {
                    themeMode = localStorage.getItem("data-bs-theme");
                } else {
                    themeMode = defaultThemeMode;
                }
            }
            if (themeMode === "system") {
                themeMode = window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
            }
            document.documentElement.setAttribute("data-bs-theme", themeMode);
        }
    </script>
    <!--end::Theme mode setup on page load-->
    <!--begin::App-->
    <div class="d-flex flex-column flex-root app-root" id="kt_app_root">
        <!--begin::Page-->
        <div class="app-page flex-column flex-column-fluid" id="kt_app_page">
            <!--begin::Header-->
            <div id="kt_app_header" class="app-header" data-kt-sticky="true"
                data-kt-sticky-activate="{default: true, lg: true}" data-kt-sticky-name="app-header-sticky"
                data-kt-sticky-offset="{default: '200px', lg: '300px'}">
                <!--begin::Header container-->
                <div class="app-container container-fluid d-flex flex-stack" id="kt_app_header_container">
                    <!--begin::Header logo-->
                    <div class="d-flex d-lg-none align-items-center me-lg-20 gap-1 gap-lg-2">
                        <!--begin::Mobile toggle-->
                        <div class="btn btn-icon btn-color-gray-500 btn-active-color-primary w-35px h-35px d-flex d-lg-none"
                            id="kt_app_sidebar_toggle">
                            <i class="ki-outline ki-abstract-14 lh-0 fs-1"></i>
                        </div>
                        <!--end::Mobile toggle-->
                        <!--begin::Logo image-->
                        {{-- <a href="/">
                            <img alt="Logo" src="assets/media/logos/demo63.svg" class="h-25px theme-light-show" />
                            <img alt="Logo" src="assets/media/logos/demo63-dark.svg"
                                class="h-25px theme-dark-show" />
                        </a> --}}
                        <!--end::Logo image-->
                    </div>
                    <!--end::Header logo-->
                    <!--begin::Header wrapper-->
                    <div class="d-flex flex-stack flex-lg-row-fluid" id="kt_app_header_wrapper">
                        <!--begin::Page title-->
                        <div class="app-page-title d-flex flex-column gap-1 me-3 mb-5 mb-lg-0" data-kt-swapper="true"
                            data-kt-swapper-mode="{default: 'prepend', lg: 'prepend'}"
                            data-kt-swapper-parent="{default: '#kt_app_content_container', lg: '#kt_app_header_wrapper'}">
                            <!--begin::Title-->
                            <h1 class="fs-2 text-gray-900 fw-bold m-0 text-uppercase">{{ $page_title ?? 'Page Title' }}
                            </h1>
                            <!--end::Title-->
                            <!--begin::Breadcrumb-->
                            <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 mb-2">
                                <!--begin::Item-->
                                <li class="breadcrumb-item text-gray-600 fw-bold lh-1">
                                    <a href="/" class="text-gray-700 text-hover-primary me-1">
                                        <i class="ki-outline ki-home text-gray-500 fs-7"></i>
                                    </a>
                                </li>
                                <!--end::Item-->
                                <!--begin::Item-->
                                <li class="breadcrumb-item">
                                    <i class="ki-outline ki-right fs-7 text-gray-500 mx-n1"></i>
                                </li>
                                <!--end::Item-->
                                <!--begin::Item-->
                                <li class="breadcrumb-item text-gray-600 fw-bold lh-1">{{ $page_title ?? 'Page Title' }}
                                </li>
                                <!--end::Item-->
                                {{-- <!--begin::Item-->
                                <li class="breadcrumb-item">
                                    <i class="ki-outline ki-right fs-7 text-gray-500 mx-n1"></i>
                                </li>
                                <!--end::Item-->
                                <!--begin::Item-->
                                <li class="breadcrumb-item text-gray-600 fw-bold lh-1">Customers</li>
                                <!--end::Item--> --}}
                            </ul>
                            <!--end::Breadcrumb-->
                        </div>
                        <!--end::Page title-->
                        <!--begin::Navbar-->
                        <div class="app-navbar flex-shrink-0 gap-2 gap-lg-4">
                            <!--begin::User menu-->
                            <div class="app-navbar-item ms-lg-5" id="kt_header_user_menu_toggle">
                                <!--begin::Menu wrapper-->
                                <div class="d-flex align-items-center"
                                    data-kt-menu-trigger="{default: 'click', lg: 'hover'}" data-kt-menu-attach="parent"
                                    data-kt-menu-placement="bottom-end">
                                    <!--begin:Info-->
                                    <div class="text-end d-none d-sm-flex flex-column justify-content-center me-3">
                                        <span class="text-gray-500 fs-8 fw-bold">Selamat Datang</span>
                                        <a href="pages/user-profile/overview.html"
                                            class="text-gray-800 text-hover-primary fs-7 fw-bold d-block">{{ $user->full_name }}</a>
                                    </div>
                                    <!--end:Info-->
                                    <!--begin::User-->
                                    <div class="cursor-pointer symbol symbol symbol-circle symbol-35px symbol-md-40px">
                                        <img class=""
                                            src="{{ $user->photo ?: '/assets/media/avatars/blank.png' }}"
                                            alt="user" />
                                        <div
                                            class="position-absolute translate-middle bottom-0 mb-1 start-100 ms-n1 bg-success rounded-circle h-8px w-8px">
                                        </div>
                                    </div>
                                    <!--end::User-->
                                </div>
                                <!--begin::User account menu-->
                                <div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-gray-800 menu-state-bg menu-state-color fw-semibold py-4 fs-6 w-275px"
                                    data-kt-menu="true">
                                    <!--begin::Menu item-->
                                    <div class="menu-item px-3">
                                        <div class="menu-content d-flex align-items-center px-3">
                                            <!--begin::Avatar-->
                                            <div class="symbol symbol-50px me-5">
                                                <img alt="Logo"
                                                    src="{{ $user->photo ?: '/assets/media/avatars/blank.png' }}" />
                                            </div>
                                            <!--end::Avatar-->
                                            <!--begin::Username-->
                                            <div class="d-flex flex-column">
                                                <span
                                                    class="badge badge-light-success fw-bold fs-8 px-2 py-1">{{ $user->role->name }}</span>
                                                <div class="fw-bold d-flex align-items-center fs-5">
                                                    {{ $user->full_name }}
                                                </div>
                                                <a href="#"
                                                    class="fw-semibold text-muted text-hover-primary fs-7">{{ $user->email }}</a>
                                            </div>
                                            <!--end::Username-->
                                        </div>
                                    </div>
                                    <!--end::Menu item-->
                                    <!--begin::Menu separator-->
                                    <div class="separator my-2"></div>
                                    <!--end::Menu separator-->
                                    <!--begin::Menu item-->
                                    <div class="menu-item px-5">
                                        <a href="{{ route('my-profile') }}" class="menu-link px-5">
                                            <i class="ki-outline ki-profile-user fs-4 me-2"></i>
                                            Profil Saya
                                        </a>
                                    </div>
                                    <!--begin::Menu item-->
                                    <div class="menu-item px-5">
                                        <a href="{{ route('logout') }}" class="menu-link px-5">
                                            <i class="ki-outline ki-exit-right fs-4 me-2"></i>
                                            Logout
                                        </a>
                                    </div>
                                    <!--end::Menu item-->
                                </div>
                                <!--end::User account menu-->
                                <!--end::Menu wrapper-->
                            </div>
                            <!--end::User menu-->
                            <!--begin::Sidebar menu toggle-->
                            <!--end::Sidebar menu toggle-->
                        </div>
                        <!--end::Navbar-->
                    </div>
                    <!--end::Header wrapper-->
                </div>
                <!--end::Header container-->
            </div>
            <!--end::Header-->
            <!--begin::Wrapper-->
            <div class="app-wrapper flex-column flex-row-fluid" id="kt_app_wrapper">
                <!--begin::Sidebar-->
                <div id="kt_app_sidebar" class="app-sidebar" data-kt-drawer="true" data-kt-drawer-name="app-sidebar"
                    data-kt-drawer-activate="{default: true, lg: false}" data-kt-drawer-overlay="true"
                    data-kt-drawer-width="250px" data-kt-drawer-direction="start"
                    data-kt-drawer-toggle="#kt_app_sidebar_toggle">
                    <!--begin::Header-->
                    <div class="d-none d-lg-flex flex-center px-6 pt-10 pb-10" id="kt_app_sidebar_header">
                        <a href="/">
                            {{-- <img alt="Logo" src="assets/media/logos/demo63-dark.svg" class="h-25px" /> --}}
                            <span
                                class="text-white fs-1 fw-bold text-center">{{ $appSettings['name'] ?? 'PSB Online' }}</span>
                        </a>
                    </div>
                    <!--end::Header-->
                    <div class="flex-grow-1">
                        <div id="kt_app_sidebar_menu_wrapper" class="hover-scroll-y" data-kt-scroll="true"
                            data-kt-scroll-height="auto"
                            data-kt-scroll-dependencies="#kt_app_sidebar_header, #kt_app_sidebar_footer"
                            data-kt-scroll-offset="20px">
                            {{-- <div class="app-sidebar-navs-default px-5 mb-10">
                                <div id="#kt_app_sidebar_menu" data-kt-menu="true" data-kt-menu-expand="false"
                                    class="menu menu-column menu-rounded menu-sub-indention">
                                    <div class="menu-item pb-0 pt-0">
                                        <div class="menu-content">
                                            <span class="menu-heading">Public</span>
                                        </div>
                                    </div>
                                    <div class="separator mb-4 mx-4"></div>
                                    <!--begin:Menu item-->
                                    <div data-kt-menu-trigger="click" class="menu-item here show menu-accordion">
                                        <!--begin:Menu link-->
                                        <span class="menu-link">
                                            <span class="menu-title">Apps</span>
                                            <span class="menu-arrow"></span>
                                        </span>
                                        <!--end:Menu link-->
                                        <!--begin:Menu sub-->
                                        <div class="menu-sub menu-sub-accordion">
                                            <!--begin:Menu item-->
                                            <div data-kt-menu-trigger="click" class="menu-item menu-accordion">
                                                <!--begin:Menu link-->
                                                <span class="menu-link">
                                                    <span class="menu-bullet">
                                                        <span class="bullet bullet-dot"></span>
                                                    </span>
                                                    <span class="menu-title">User Management</span>
                                                    <span class="menu-arrow"></span>
                                                </span>
                                                <!--end:Menu link-->
                                                <!--begin:Menu sub-->
                                                <div class="menu-sub menu-sub-accordion">
                                                    <!--begin:Menu item-->
                                                    <div data-kt-menu-trigger="click"
                                                        class="menu-item menu-accordion mb-1">
                                                        <!--begin:Menu link-->
                                                        <span class="menu-link">
                                                            <span class="menu-bullet">
                                                                <span class="bullet bullet-dot"></span>
                                                            </span>
                                                            <span class="menu-title">Users</span>
                                                            <span class="menu-arrow"></span>
                                                        </span>
                                                        <!--end:Menu link-->
                                                        <!--begin:Menu sub-->
                                                        <div class="menu-sub menu-sub-accordion">
                                                            <!--begin:Menu item-->
                                                            <div class="menu-item">
                                                                <!--begin:Menu link-->
                                                                <a class="menu-link"
                                                                    href="apps/user-management/users/list.html">
                                                                    <span class="menu-bullet">
                                                                        <span class="bullet bullet-dot"></span>
                                                                    </span>
                                                                    <span class="menu-title">Users List</span>
                                                                </a>
                                                                <!--end:Menu link-->
                                                            </div>
                                                            <!--end:Menu item-->
                                                            <!--begin:Menu item-->
                                                            <div class="menu-item">
                                                                <!--begin:Menu link-->
                                                                <a class="menu-link"
                                                                    href="apps/user-management/users/view.html">
                                                                    <span class="menu-bullet">
                                                                        <span class="bullet bullet-dot"></span>
                                                                    </span>
                                                                    <span class="menu-title">View User</span>
                                                                </a>
                                                                <!--end:Menu link-->
                                                            </div>
                                                            <!--end:Menu item-->
                                                        </div>
                                                        <!--end:Menu sub-->
                                                    </div>
                                                    <!--end:Menu item-->
                                                    <!--begin:Menu item-->
                                                    <div data-kt-menu-trigger="click"
                                                        class="menu-item menu-accordion">
                                                        <!--begin:Menu link-->
                                                        <span class="menu-link">
                                                            <span class="menu-bullet">
                                                                <span class="bullet bullet-dot"></span>
                                                            </span>
                                                            <span class="menu-title">Roles</span>
                                                            <span class="menu-arrow"></span>
                                                        </span>
                                                        <!--end:Menu link-->
                                                        <!--begin:Menu sub-->
                                                        <div class="menu-sub menu-sub-accordion">
                                                            <!--begin:Menu item-->
                                                            <div class="menu-item">
                                                                <!--begin:Menu link-->
                                                                <a class="menu-link"
                                                                    href="apps/user-management/roles/list.html">
                                                                    <span class="menu-bullet">
                                                                        <span class="bullet bullet-dot"></span>
                                                                    </span>
                                                                    <span class="menu-title">Roles List</span>
                                                                </a>
                                                                <!--end:Menu link-->
                                                            </div>
                                                            <!--end:Menu item-->
                                                            <!--begin:Menu item-->
                                                            <div class="menu-item">
                                                                <!--begin:Menu link-->
                                                                <a class="menu-link"
                                                                    href="apps/user-management/roles/view.html">
                                                                    <span class="menu-bullet">
                                                                        <span class="bullet bullet-dot"></span>
                                                                    </span>
                                                                    <span class="menu-title">View Role</span>
                                                                </a>
                                                                <!--end:Menu link-->
                                                            </div>
                                                            <!--end:Menu item-->
                                                        </div>
                                                        <!--end:Menu sub-->
                                                    </div>
                                                    <!--end:Menu item-->
                                                    <!--begin:Menu item-->
                                                    <div class="menu-item">
                                                        <!--begin:Menu link-->
                                                        <a class="menu-link"
                                                            href="apps/user-management/permissions.html">
                                                            <span class="menu-bullet">
                                                                <span class="bullet bullet-dot"></span>
                                                            </span>
                                                            <span class="menu-title">Permissions</span>
                                                        </a>
                                                        <!--end:Menu link-->
                                                    </div>
                                                    <!--end:Menu item-->
                                                </div>
                                                <!--end:Menu sub-->
                                            </div>
                                            <!--end:Menu item-->
                                            <!--begin:Menu item-->
                                            <div data-kt-menu-trigger="click"
                                                class="menu-item here show menu-accordion">
                                                <!--begin:Menu link-->
                                                <span class="menu-link">
                                                    <span class="menu-bullet">
                                                        <span class="bullet bullet-dot"></span>
                                                    </span>
                                                    <span class="menu-title">Customers</span>
                                                    <span class="menu-arrow"></span>
                                                </span>
                                                <!--end:Menu link-->
                                                <!--begin:Menu sub-->
                                                <div class="menu-sub menu-sub-accordion">
                                                    <!--begin:Menu item-->
                                                    <div class="menu-item">
                                                        <!--begin:Menu link-->
                                                        <a class="menu-link"
                                                            href="apps/customers/getting-started.html">
                                                            <span class="menu-bullet">
                                                                <span class="bullet bullet-dot"></span>
                                                            </span>
                                                            <span class="menu-title">Getting Started</span>
                                                        </a>
                                                        <!--end:Menu link-->
                                                    </div>
                                                    <!--end:Menu item-->
                                                    <!--begin:Menu item-->
                                                    <div class="menu-item">
                                                        <!--begin:Menu link-->
                                                        <a class="menu-link active" href="apps/customers/list.html">
                                                            <span class="menu-bullet">
                                                                <span class="bullet bullet-dot"></span>
                                                            </span>
                                                            <span class="menu-title">Customer Listing</span>
                                                        </a>
                                                        <!--end:Menu link-->
                                                    </div>
                                                    <!--end:Menu item-->
                                                    <!--begin:Menu item-->
                                                    <div class="menu-item">
                                                        <!--begin:Menu link-->
                                                        <a class="menu-link" href="apps/customers/view.html">
                                                            <span class="menu-bullet">
                                                                <span class="bullet bullet-dot"></span>
                                                            </span>
                                                            <span class="menu-title">Customer Details</span>
                                                        </a>
                                                        <!--end:Menu link-->
                                                    </div>
                                                    <!--end:Menu item-->
                                                </div>
                                                <!--end:Menu sub-->
                                            </div>
                                            <!--end:Menu item-->
                                            <!--begin:Menu item-->
                                            <div class="menu-item">
                                                <!--begin:Menu link-->
                                                <a class="menu-link" href="apps/calendar.html">
                                                    <span class="menu-bullet">
                                                        <span class="bullet bullet-dot"></span>
                                                    </span>
                                                    <span class="menu-title">Calendar</span>
                                                </a>
                                                <!--end:Menu link-->
                                            </div>
                                            <!--end:Menu item-->
                                        </div>
                                        <!--end:Menu sub-->
                                    </div>
                                    <!--end:Menu item-->
                                </div>
                            </div> --}}
                            <div class="app-sidebar-navs-default px-5">
                                <div class="menu menu-rounded menu-column">

                                    {{-- begin:sidebar --}}
                                    @php
                                        $sessionUser = Session::get('user');
                                        $isMember =
                                            $sessionUser &&
                                            isset($sessionUser->role) &&
                                            $sessionUser->role->name == 'Santri';
                                        $isStaff =
                                            $sessionUser &&
                                            isset($sessionUser->role) &&
                                            $sessionUser->role->name == 'Staff';
                                        $isAdminJenjang =
                                            $sessionUser &&
                                            isset($sessionUser->role) &&
                                            $sessionUser->role->name == 'Administrator' &&
                                            $sessionUser->assigned_jenjang_id !== null;
                                    @endphp
                                    @if ($isMember)
                                        @include('sidebar.member')
                                    @elseif ($isStaff)
                                        @include('sidebar.staff')
                                    @elseif ($isAdminJenjang)
                                        @include('sidebar.admin-jenjang')
                                    @else
                                        @include('sidebar.admin')
                                    @endif
                                    {{-- begin:sidebar --}}

                                    {{-- <div class="menu-item pb-0 pt-0">
                                        <div class="menu-content">
                                            <span class="menu-heading">Menu</span>
                                        </div>
                                    </div>
                                    <div class="separator mb-3 mx-4"></div> --}}
                                    <!--begin::Menu Item-->
                                    {{-- <div class="menu-item"> --}}

                                    <!--begin::Menu link-->
                                    {{-- <a class="menu-link"
                                            href="https://preview.keenthemes.com/html/metronic/docs/getting-started/changelog">
                                            <!--begin::Bullet-->
                                            <span class="menu-bullet">
                                                <span class="bullet bullet-dot"></span>
                                            </span>
                                            <!--end::Bullet-->
                                            <!--begin::Title-->
                                            <span class="menu-title">Changelog</span>
                                            <!--end::Title-->
                                        </a> --}}
                                    <!--end::Menu link-->
                                    {{-- </div> --}}
                                    <!--end::Menu Item-->
                                </div>
                            </div>
                        </div>
                    </div>
                    <!--begin::Footer-->
                    <div class="d-flex flex-stack px-10 px-lg-15 pb-8" id="kt_app_sidebar_footer">
                        <span class="d-flex flex-center gap-1 text-white theme-light-show fs-5 px-0">
                            <i class="ki-outline ki-night-day text-gray-500 fs-2"></i>Dark Mode</span>
                        <span class="d-flex flex-center gap-1 text-white theme-dark-show fs-5 px-0">
                            <i class="ki-outline ki-moon text-gray-500 fs-2"></i>Light Mode</span>
                        <div data-bs-theme="dark">
                            <div class="form-check form-switch form-check-custom form-check-solid">
                                <input class="form-check-input h-25px w-45px" type="checkbox" value="1"
                                    id="kt_sidebar_theme_mode_toggle" />
                            </div>
                        </div>
                    </div>
                    <!--end::Footer-->
                </div>
                <!--end::Sidebar-->
                <!--begin::Main-->
                <div class="app-main flex-column flex-row-fluid" id="kt_app_main">
                    <!--begin::Content wrapper-->
                    <div class="d-flex flex-column flex-column-fluid">
                        <!--begin::Content-->
                        <div id="kt_app_content" class="app-content flex-column-fluid">
                            <!--begin::Content container ============================================================================================ -->
                            <div id="kt_app_content_container" class="app-container container-fluid">
                                @yield('content')
                            </div>
                            <!--end::Content container ============================================================================================== -->
                        </div>
                        <!--end::Content-->
                    </div>
                    <!--end::Content wrapper-->
                    <!--begin::Footer-->
                    <div id="kt_app_footer" class="app-footer">
                        <!--begin::Footer container-->
                        <div
                            class="app-container container-fluid d-flex flex-column flex-md-row flex-center flex-md-stack py-3">
                            <!--begin::Copyright-->
                            <div class="text-gray-900 order-2 order-md-1">
                                <span class="text-muted fw-semibold me-1">2024&copy;</span>
                                <span class="text-gray-800">{{ $appSettings['name'] ?? 'PSB Online' }}</span>
                                @if (isset($appSettings['description']))
                                    <span class="text-muted ms-2">- {{ $appSettings['description'] }}</span>
                                @endif
                            </div>
                            <!--end::Copyright-->
                        </div>
                        <!--end::Footer container-->
                    </div>
                    <!--end::Footer-->
                </div>
                <!--end:::Main-->
            </div>
            <!--end::Wrapper-->
        </div>
        <!--end::Page-->
    </div>
    <!--end::App-->
    <!--begin::Scrolltop-->
    <div id="kt_scrolltop" class="scrolltop" data-kt-scrolltop="true">
        <i class="ki-outline ki-arrow-up"></i>
    </div>
    <!--end::Scrolltop-->
    <!--begin::Javascript-->
    <script>
        var hostUrl = "assets/";
    </script>
    <!--begin::Global Javascript Bundle(mandatory for all pages)-->
    <script src="assets/plugins/global/plugins.bundle.js"></script>
    <script src="assets/js/scripts.bundle.js"></script>
    <!--end::Global Javascript Bundle-->
    <!--end::Javascript-->
    <script>
        function highlightActiveMenu() {
            // Mendapatkan pathname dari URL
            var currentPath = window.location.pathname;

            // Mendapatkan semua elemen dengan kelas 'menu-link'
            var menuLinks = document.getElementsByClassName('menu-link');

            // Loop melalui semua elemen menu-link
            for (var i = 0; i < menuLinks.length; i++) {
                // Mendapatkan href dari elemen <a> di dalam menu-link
                var linkHref = menuLinks[i].parentElement.getAttribute('href');
                var parent = menuLinks[i].parentElement.parentElement.parentElement.parentElement;

                // Memeriksa apakah currentPath cocok dengan linkHref
                if (currentPath === linkHref) {
                    // Menambahkan kelas 'active' jika cocok
                    menuLinks[i].classList.add('active');
                    parent.classList.add('here');
                    parent.classList.add('show');
                }
            }
        }

        // Panggil fungsi untuk mengaktifkan menu yang sesuai saat halaman dimuat
        document.addEventListener('DOMContentLoaded', highlightActiveMenu);

        @if (session('success'))
            Swal.fire({
                title: "{{ session('success') }}",
                icon: "success",
                showConfirmButton: false,
                timer: 2000,
            });
        @endif
        @if (session('error'))
            Swal.fire({
                title: "{{ session('error') }}",
                icon: "error",
                showConfirmButton: false,
                timer: 2000,
            });
        @endif
    </script>
    @stack('scripts')
</body>
<!--end::Body-->

</html>
