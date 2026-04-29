@php
    $currentRoute = request()->route()->getName() ?? request()->path();
    $isActive = function ($route) use ($currentRoute) {
        if (is_array($route)) {
            return in_array($currentRoute, $route) || in_array(request()->path(), $route);
        }
        return $currentRoute === $route || request()->path() === $route || str_starts_with(request()->path(), $route);
    };

    // Gunakan Session::get('user') seperti di sidebar lainnya
    $sessionUser = Session::get('user');
    $jenjangName = 'Jenjang';
    $profileActive = false;

    if ($sessionUser && $sessionUser->assigned_jenjang_id) {
        // Load relasi jika belum
        if (!$sessionUser->relationLoaded('assignedJenjang')) {
            $sessionUser->load('assignedJenjang');
        }
        $jenjangName = $sessionUser->assignedJenjang?->jenjang ?? 'Jenjang';
        $profileActive = $sessionUser->assignedJenjang?->profile_active ?? false;
    }
@endphp

<!-- Dashboard Section -->
<div class="menu-item">
    <a class="menu-link {{ $isActive('admin-jenjang.dashboard') ? 'active' : '' }}"
        href="{{ route('admin-jenjang.dashboard') }}">
        <span class="menu-icon me-5">
            <i class="fs-3 ki-solid ki-home"></i>
        </span>
        <span class="menu-title">Dashboard {{ $jenjangName }}</span>
    </a>
</div>

<!-- Main Menu -->
<div id="kt_app_sidebar_menu" data-kt-menu="true" data-kt-menu-expand="false"
    class="menu menu-column menu-rounded menu-sub-indention">

    <!-- Manajemen Data Section -->
    <div class="menu-item pb-0 pt-0">
        <div class="menu-content">
            <span class="menu-heading">Manajemen Data</span>
        </div>
    </div>
    <div class="separator mb-4 mx-4"></div>

    <!-- Data Santri & Wali -->
    <div class="menu-item">
        <a class="menu-link {{ $isActive('admin.santri.index') ? 'active' : '' }}"
            href="{{ route('admin.santri.index') }}">
            <span class="menu-icon me-5">
                <i class="fs-3 ki-solid ki-user"></i>
            </span>
            <span class="menu-title">Data Santri</span>
        </a>
    </div>

    <!-- Laporan Section -->
    <div class="menu-item pb-0 pt-0">
        <div class="menu-content">
            <span class="menu-heading">Laporan</span>
        </div>
    </div>
    <div class="separator mb-4 mx-4"></div>

    <!-- Laporan Biodata -->
    <div class="menu-item">
        <a class="menu-link {{ $isActive('admin.biodata-report.index') ? 'active' : '' }}"
            href="{{ route('admin.biodata-report.index') }}">
            <span class="menu-icon me-5">
                <i class="fs-3 ki-solid ki-file-added"></i>
            </span>
            <span class="menu-title">Biodata</span>
        </a>
    </div>

    <!-- Laporan Lengkapi Profile -->
    @if ($profileActive)
        <div class="menu-item">
            <a class="menu-link {{ $isActive('admin.profile-completion-report.index') ? 'active' : '' }}"
                href="{{ route('admin.profile-completion-report.index') }}">
                <span class="menu-icon me-5">
                    <i class="fs-3 ki-solid ki-file-added"></i>
                </span>
                <span class="menu-title">Lengkapi Profile</span>
            </a>
        </div>
    @endif

    <!-- Laporan Poin Seleksi -->
    <div class="menu-item">
        <a class="menu-link {{ $isActive('admin.laporan-poin-seleksi.index') ? 'active' : '' }}"
            href="{{ route('admin.laporan-poin-seleksi.index') }}">
            <span class="menu-icon me-5">
                <i class="fs-3 ki-solid ki-medal-star"></i>
            </span>
            <span class="menu-title">Poin Seleksi</span>
        </a>
    </div>

    <!-- Wawancara Section -->
    <div data-kt-menu-trigger="click"
        class="menu-item menu-accordion {{ $isActive(['admin.interview-questions.*', 'admin.interview-answers.*', 'admin.interview-report.*']) ? 'here show' : '' }}">
        <span class="menu-link">
            <span class="menu-icon me-5">
                <i class="fs-3 ki-solid ki-message-question"></i>
            </span>
            <span class="menu-title">Wawancara</span>
            <span class="menu-arrow"></span>
        </span>
        <div
            class="menu-sub menu-sub-accordion {{ $isActive(['admin.interview-questions.*', 'admin.interview-answers.*', 'admin.interview-report.*']) ? 'menu-active-bg' : '' }}">
            <div class="menu-item">
                <a class="menu-link {{ $isActive(['admin.interview-questions.index', 'admin.interview-questions.bulk-create']) ? 'active' : '' }}"
                    href="{{ route('admin.interview-questions.index') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">Soal Wawancara</span>
                </a>
            </div>
            <div class="menu-item">
                <a class="menu-link {{ $isActive(['admin.interview-answers.index', 'admin.interview-answers.show']) ? 'active' : '' }}"
                    href="{{ route('admin.interview-answers.index') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">Isi Wawancara Siswa</span>
                </a>
            </div>
            <div class="menu-item">
                <a class="menu-link {{ $isActive('admin.interview-report.index') ? 'active' : '' }}"
                    href="{{ route('admin.interview-report.index') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">Laporan Wawancara</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Form & Survey Section -->
    <div class="menu-item pb-0 pt-0">
        <div class="menu-content">
            <span class="menu-heading">Form & Survey</span>
        </div>
    </div>
    <div class="separator mb-4 mx-4"></div>

    <div class="menu-item">
        <a class="menu-link {{ $isActive('admin.parent-readiness.index') ? 'active' : '' }}"
            href="{{ route('admin.parent-readiness.index') }}">
            <span class="menu-icon me-5">
                <i class="fs-3 ki-solid ki-questionnaire-tablet"></i>
            </span>
            <span class="menu-title">Form Kesiapan Orang Tua</span>
        </a>
    </div>

    <div class="menu-item">
        <a class="menu-link {{ $isActive('admin.dynamic-form.show') ? 'active' : '' }}"
            href="{{ route('admin.dynamic-form.show', 'survey') }}">
            <span class="menu-icon me-5">
                <i class="fs-3 ki-solid ki-chart-simple"></i>
            </span>
            <span class="menu-title">Survey</span>
        </a>
    </div>

    <!-- Pengaturan Section -->
    <div class="menu-item pb-0 pt-0">
        <div class="menu-content">
            <span class="menu-heading">Pengaturan</span>
        </div>
    </div>
    <div class="separator mb-4 mx-4"></div>

    <!-- Biaya & Keuangan (Limited) -->
    {{-- <div data-kt-menu-trigger="click"
        class="menu-item menu-accordion {{ $isActive(['admin.tagihan.index', 'admin.term.index']) ? 'show' : '' }}">
        <span class="menu-link {{ $isActive(['admin.tagihan.index', 'admin.term.index']) ? 'active' : '' }}">
            <span class="menu-icon me-5">
                <i class="fs-3 ki-solid ki-bill"></i>
            </span>
            <span class="menu-title">Biaya & Keuangan</span>
            <span class="menu-arrow"></span>
        </span>
        <div
            class="menu-sub menu-sub-accordion {{ $isActive(['admin.tagihan.index', 'admin.term.index']) ? 'show' : '' }}">
            <div class="menu-item">
                <a class="menu-link ms-3 {{ $isActive('admin.tagihan.index') ? 'active' : '' }}"
                    href="{{ route('admin.tagihan.index') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">Manajemen Tagihan</span>
                </a>
            </div>
            <div class="menu-item">
                <a class="menu-link ms-3 {{ $isActive('admin.term.index') ? 'active' : '' }}"
                    href="{{ route('admin.term.index') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">Daftar Ulang</span>
                </a>
            </div>
        </div>
    </div> --}}

    <!-- Ujian & Tryout -->
    {{-- <div data-kt-menu-trigger="click"
        class="menu-item menu-accordion {{ $isActive(['admin.tryouts.index', 'admin.exam.index']) ? 'show' : '' }}">
        <span class="menu-link {{ $isActive(['admin.tryouts.index', 'admin.exam.index']) ? 'active' : '' }}">
            <span class="menu-icon me-5">
                <i class="fs-3 ki-solid ki-teacher"></i>
            </span>
            <span class="menu-title">Ujian & Tryout</span>
            <span class="menu-arrow"></span>
        </span>
        <div
            class="menu-sub menu-sub-accordion {{ $isActive(['admin.tryouts.index', 'admin.exam.index']) ? 'show' : '' }}">
            <div class="menu-item">
                <a class="menu-link ms-3 {{ $isActive('admin.tryouts.index') ? 'active' : '' }}"
                    href="{{ route('admin.tryouts.index') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">Tryout</span>
                </a>
            </div>
            <div class="menu-item">
                <a class="menu-link ms-3 {{ $isActive('admin.exam.index') ? 'active' : '' }}"
                    href="{{ route('admin.exam.index') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">Soal Ujian</span>
                </a>
            </div>
        </div>
    </div> --}}

    <!-- Form & Dokumen (READ ONLY) -->
    <div class="menu-item">
        <a class="menu-link {{ $isActive('admin.biodata-config.index') ? 'active' : '' }}"
            href="{{ route('admin.biodata-config.index') }}">
            <span class="menu-icon me-5">
                <i class="fs-3 ki-solid ki-document"></i>
            </span>
            <span class="menu-title">Konfigurasi Biodata</span>
        </a>
    </div>

    <!-- Poin Seleksi -->
    <div class="menu-item">
        <a class="menu-link {{ $isActive('admin.seleksi-point.index') ? 'active' : '' }}"
            href="{{ route('admin.seleksi-point.index') }}">
            <span class="menu-icon me-5">
                <i class="fs-3 ki-solid ki-medal-star"></i>
            </span>
            <span class="menu-title">Pengaturan Poin Seleksi</span>
        </a>
    </div>

    <!-- Tanya Jawab -->
    {{-- <div class="menu-item">
        <a class="menu-link {{ $isActive('admin.qna.index') ? 'active' : '' }}" href="{{ route('admin.qna.index') }}">
            <span class="menu-icon me-5">
                <i class="fs-3 ki-solid ki-message-text"></i>
            </span>
            <span class="menu-title">Tanya Jawab</span>
        </a>
    </div> --}}

</div>
