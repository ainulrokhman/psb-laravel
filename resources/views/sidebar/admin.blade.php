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
    <a class="menu-link {{ $isActive('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
        <span class="menu-icon me-5">
            <i class="fs-3 ki-solid ki-home"></i>
        </span>
        <span class="menu-title">Dashboard</span>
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

    <div class="menu-item">
        <a class="menu-link {{ $isActive('admin.wali.index') ? 'active' : '' }}" href="{{ route('admin.wali.index') }}">
            <span class="menu-icon me-5">
                <i class="fs-3 ki-solid ki-profile-user"></i>
            </span>
            <span class="menu-title">Data Wali</span>
        </a>
    </div>

    <!-- Unified User Management -->
    <div class="menu-item">
        <a class="menu-link {{ $isActive('admin.user-management.index') ? 'active' : '' }}"
            href="{{ route('admin.user-management.index') }}">
            <span class="menu-icon me-5">
                <i class="fs-3 ki-solid ki-people"></i>
            </span>
            <span class="menu-title">Manajemen User</span>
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
    <div class="menu-item">
        <a class="menu-link {{ $isActive('admin.profile-completion-report.index') ? 'active' : '' }}"
            href="{{ route('admin.profile-completion-report.index') }}">
            <span class="menu-icon me-5">
                <i class="fs-3 ki-solid ki-file-added"></i>
            </span>
            <span class="menu-title">Lengkapi Profile</span>
        </a>
    </div>

    <!-- Laporan Wawancara -->
    <div class="menu-item">
        <a class="menu-link {{ $isActive('admin.interview-report.index') ? 'active' : '' }}"
            href="{{ route('admin.interview-report.index') }}">
            <span class="menu-icon me-5">
                <i class="fs-3 ki-solid ki-file-added"></i>
            </span>
            <span class="menu-title">Wawancara</span>
        </a>
    </div>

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

    <div class="menu-item">
        <a class="menu-link {{ $isActive('admin.dynamic-form.show') ? 'active' : '' }}"
            href="{{ route('admin.dynamic-form.show', 'mcu') }}">
            <span class="menu-icon me-5">
                <i class="fs-3 ki-solid ki-pulse"></i>
            </span>
            <span class="menu-title">Medical Check Up</span>
        </a>
    </div>

    <div data-kt-menu-trigger="click"
        class="menu-item menu-accordion {{ $isActive(['admin.interview-questions.*', 'admin.interview-answers.*']) ? 'here show' : '' }}">
        <span class="menu-link">
            <span class="menu-icon me-5">
                <i class="fs-3 ki-solid ki-message-question"></i>
            </span>
            <span class="menu-title">Wawancara</span>
            <span class="menu-arrow"></span>
        </span>
        <div
            class="menu-sub menu-sub-accordion {{ $isActive(['admin.interview-questions.*', 'admin.interview-answers.*']) ? 'menu-active-bg' : '' }}">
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
        </div>
    </div>

    <!-- Pengaturan Section -->
    <div class="menu-item pb-0 pt-0">
        <div class="menu-content">
            <span class="menu-heading">Pengaturan</span>
        </div>
    </div>
    <div class="separator mb-4 mx-4"></div>

    <!-- Master Data Menu Accordion -->
    <div data-kt-menu-trigger="click"
        class="menu-item menu-accordion {{ $isActive(['admin.jenjang-kategori.index', 'admin.jenjang.index', 'admin.kategori.index']) ? 'show' : '' }}">
        <span
            class="menu-link {{ $isActive(['admin.jenjang-kategori.index', 'admin.jenjang.index', 'admin.kategori.index']) ? 'active' : '' }}">
            <span class="menu-icon me-5">
                <i class="fs-3 ki-solid ki-setting"></i>
            </span>
            <span class="menu-title">Master Data</span>
            <span class="menu-arrow"></span>
        </span>
        <div
            class="menu-sub menu-sub-accordion {{ $isActive(['admin.jenjang-kategori.index', 'admin.jenjang.index', 'admin.kategori.index']) ? 'show' : '' }}">
            <!-- Akademik -->
            <div class="menu-item">
                <a class="menu-link ms-3 {{ $isActive('admin.jenjang-kategori.index') ? 'active' : '' }}"
                    href="{{ route('admin.jenjang-kategori.index') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">Jenjang</span>
                </a>
            </div>
            <div class="menu-item">
                <a class="menu-link ms-3 {{ $isActive('admin.jenjang.index') ? 'active' : '' }}"
                    href="{{ route('admin.jenjang.index') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">Kategori Jenjang</span>
                </a>
            </div>
            <div class="menu-item">
                <a class="menu-link ms-3 {{ $isActive('admin.kategori.index') ? 'active' : '' }}"
                    href="{{ route('admin.kategori.index') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">Kategori Pendaftar</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Biaya & Keuangan -->
    <div data-kt-menu-trigger="click"
        class="menu-item menu-accordion {{ $isActive(['admin.keuangan.bills-item', 'admin.keuangan.biaya', 'admin.tagihan.index', 'admin.term.index', 'admin.laporan-pendapatan.index']) ? 'show' : '' }}">
        <span
            class="menu-link {{ $isActive(['admin.keuangan.bills-item', 'admin.keuangan.biaya', 'admin.tagihan.index', 'admin.term.index', 'admin.laporan-pendapatan.index']) ? 'active' : '' }}">
            <span class="menu-icon me-5">
                <i class="fs-3 ki-solid ki-bill"></i>
            </span>
            <span class="menu-title">Biaya & Keuangan</span>
            <span class="menu-arrow"></span>
        </span>
        <div
            class="menu-sub menu-sub-accordion {{ $isActive(['admin.keuangan.bills-item', 'admin.keuangan.biaya', 'admin.tagihan.index', 'admin.term.index', 'admin.laporan-pendapatan.index']) ? 'show' : '' }}">
            <div class="menu-item">
                <a class="menu-link ms-3 {{ $isActive('admin.keuangan.bills-item') ? 'active' : '' }}"
                    href="{{ route('admin.keuangan.bills-item') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">Item Biaya</span>
                </a>
            </div>
            <div class="menu-item">
                <a class="menu-link ms-3 {{ $isActive('admin.keuangan.biaya') ? 'active' : '' }}"
                    href="{{ route('admin.keuangan.biaya') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">Kelompok Biaya</span>
                </a>
            </div>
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
            <div class="menu-item">
                <a class="menu-link ms-3 {{ $isActive('admin.laporan-pendapatan.index') ? 'active' : '' }}"
                    href="{{ route('admin.laporan-pendapatan.index') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">Laporan Pendapatan</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Ujian & Tryout -->
    <div data-kt-menu-trigger="click"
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
    </div>

    <!-- Form & Dokumen -->
    <div data-kt-menu-trigger="click"
        class="menu-item menu-accordion {{ $isActive(['admin.form.index', 'admin.note.index', 'admin.biodata-config.index', 'admin.profile-config.index', 'admin.seleksi-point.index']) ? 'show' : '' }}">
        <span
            class="menu-link {{ $isActive(['admin.form.index', 'admin.note.index', 'admin.biodata-config.index', 'admin.profile-config.index', 'admin.seleksi-point.index']) ? 'active' : '' }}">
            <span class="menu-icon me-5">
                <i class="fs-3 ki-solid ki-document"></i>
            </span>
            <span class="menu-title">Form & Dokumen</span>
            <span class="menu-arrow"></span>
        </span>
        <div
            class="menu-sub menu-sub-accordion {{ $isActive(['admin.form.index', 'admin.note.index', 'admin.biodata-config.index', 'admin.profile-config.index', 'admin.seleksi-point.index']) ? 'show' : '' }}">
            <div class="menu-item">
                <a class="menu-link ms-3 {{ $isActive('admin.form.index') ? 'active' : '' }}"
                    href="{{ route('admin.form.index') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">Form</span>
                </a>
            </div>
            <div class="menu-item">
                <a class="menu-link ms-3 {{ $isActive('admin.note.index') ? 'active' : '' }}"
                    href="{{ route('admin.note.index') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">Surat Pernyataan</span>
                </a>
            </div>
            <div class="menu-item">
                <a class="menu-link ms-3 {{ $isActive('admin.biodata-config.index') ? 'active' : '' }}"
                    href="{{ route('admin.biodata-config.index') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">Konfigurasi Biodata</span>
                </a>
            </div>
            <div class="menu-item">
                <a class="menu-link ms-3 {{ $isActive('admin.profile-config.index') ? 'active' : '' }}"
                    href="{{ route('admin.profile-config.index') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">Konfigurasi Profile</span>
                </a>
            </div>
            <div class="menu-item">
                <a class="menu-link ms-3 {{ $isActive('admin.seleksi-point.index') ? 'active' : '' }}"
                    href="{{ route('admin.seleksi-point.index') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">Pengaturan Poin Seleksi</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Tanya Jawab -->
    <div class="menu-item">
        <a class="menu-link {{ $isActive('admin.qna.index') ? 'active' : '' }}"
            href="{{ route('admin.qna.index') }}">
            <span class="menu-icon me-5">
                <i class="fs-3 ki-solid ki-message-text"></i>
            </span>
            <span class="menu-title">Tanya Jawab</span>
        </a>
    </div>

    <!-- Referral Management Section -->
    <div class="menu-item pb-0 pt-0">
        <div class="menu-content">
            <span class="menu-heading">Sistem Referral</span>
        </div>
    </div>
    <div class="separator mb-4 mx-4"></div>

    <!-- Referral Management -->
    <div data-kt-menu-trigger="click"
        class="menu-item menu-accordion {{ $isActive(['admin.referral.dashboard', 'admin.referral.codes', 'admin.referral.relationships', 'admin.referral.rewards', 'admin.referral.activities', 'admin.referral.settings']) ? 'show' : '' }}">
        <span
            class="menu-link {{ $isActive(['admin.referral.dashboard', 'admin.referral.codes', 'admin.referral.relationships', 'admin.referral.rewards', 'admin.referral.activities', 'admin.referral.settings']) ? 'active' : '' }}">
            <span class="menu-icon me-5">
                <i class="fs-3 ki-solid ki-gift"></i>
            </span>
            <span class="menu-title">Manajemen Referral</span>
            <span class="menu-arrow"></span>
        </span>
        <div
            class="menu-sub menu-sub-accordion {{ $isActive(['admin.referral.dashboard', 'admin.referral.codes', 'admin.referral.relationships', 'admin.referral.rewards', 'admin.referral.activities', 'admin.referral.settings']) ? 'show' : '' }}">
            <div class="menu-item">
                <a class="menu-link ms-3 {{ $isActive('admin.referral.dashboard') ? 'active' : '' }}"
                    href="{{ route('admin.referral.dashboard') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">Dashboard Referral</span>
                </a>
            </div>
            <div class="menu-item">
                <a class="menu-link ms-3 {{ $isActive('admin.referral.codes') ? 'active' : '' }}"
                    href="{{ route('admin.referral.codes') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">Kode Referral</span>
                </a>
            </div>
            <div class="menu-item">
                <a class="menu-link ms-3 {{ $isActive('admin.referral.relationships') ? 'active' : '' }}"
                    href="{{ route('admin.referral.relationships') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">Relasi Referral</span>
                </a>
            </div>
            <div class="menu-item">
                <a class="menu-link ms-3 {{ $isActive('admin.referral.rewards') ? 'active' : '' }}"
                    href="{{ route('admin.referral.rewards') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">Reward & Hadiah</span>
                </a>
            </div>
            <div class="menu-item">
                <a class="menu-link ms-3 {{ $isActive('admin.referral.activities') ? 'active' : '' }}"
                    href="{{ route('admin.referral.activities') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">Aktivitas Referral</span>
                </a>
            </div>
            <div class="menu-item">
                <a class="menu-link ms-3 {{ $isActive('admin.referral.settings') ? 'active' : '' }}"
                    href="{{ route('admin.referral.settings') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">Pengaturan Referral</span>
                </a>
            </div>
        </div>
    </div>

    <!-- WhatsApp Management -->
    <div data-kt-menu-trigger="click"
        class="menu-item menu-accordion {{ $isActive(['admin.message-templates.index', 'admin.whatsapp-blast.index']) ? 'show' : '' }}">
        <span
            class="menu-link {{ $isActive(['admin.message-templates.index', 'admin.whatsapp-blast.index']) ? 'active' : '' }}">
            <span class="menu-icon me-5">
                <i class="fs-3 ki-solid ki-message-text-2"></i>
            </span>
            <span class="menu-title">WhatsApp Management</span>
            <span class="menu-arrow"></span>
        </span>
        <div
            class="menu-sub menu-sub-accordion {{ $isActive(['admin.message-templates.index', 'admin.whatsapp-blast.index']) ? 'show' : '' }}">
            <div class="menu-item">
                <a class="menu-link ms-3 {{ $isActive('admin.message-templates.index') ? 'active' : '' }}"
                    href="{{ route('admin.message-templates.index') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">Template Pesan</span>
                </a>
            </div>
            <div class="menu-item">
                <a class="menu-link ms-3 {{ $isActive('admin.whatsapp-blast.index') ? 'active' : '' }}"
                    href="{{ route('admin.whatsapp-blast.index') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">Blast WhatsApp</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Pengaturan Sistem -->
    <div class="menu-item">
        <a class="menu-link {{ $isActive('settings.index') ? 'active' : '' }}" href="{{ route('settings.index') }}">
            <span class="menu-icon me-5">
                <i class="fs-3 ki-solid ki-gear"></i>
            </span>
            <span class="menu-title">Pengaturan Sistem</span>
        </a>
    </div>

</div>
