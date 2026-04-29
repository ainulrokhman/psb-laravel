@extends('layouts.main')

@php
$typeConfig = [
    'manual_input'        => ['label' => 'Manual oleh Admin',           'color' => 'warning',  'icon' => 'ki-user-edit'],
    'auto_age'            => ['label' => 'Otomatis · Umur',              'color' => 'info',     'icon' => 'ki-calendar'],
    'auto_biodata_field'  => ['label' => 'Otomatis · Field Biodata',     'color' => 'primary',  'icon' => 'ki-document'],
    'auto_profile_field'  => ['label' => 'Otomatis · Field Profil',      'color' => 'success',  'icon' => 'ki-profile-circle'],
    'auto_keuangan_field' => ['label' => 'Otomatis · Data Keuangan',     'color' => 'danger',   'icon' => 'ki-wallet'],
];

$operatorLabel = [
    '>='           => '≥',
    '<='           => '≤',
    '>'            => '>',
    '<'            => '<',
    '='            => '=',
    '=='           => '=',
    '!='           => '≠',
    'between'      => 'antara',
    'boolean_true' => 'ada / diisi',
    'boolean_false'=> 'kosong / tidak diisi',
    'contains'     => 'mengandung teks',
    'in'           => 'termasuk dalam',
];
@endphp

@section('content')
<div class="container">

    {{-- Header --}}
    <div class="d-flex align-items-start justify-content-between mb-5">
        <div>
            <a href="{{ route('admin.seleksi-point.index') }}" class="btn btn-sm btn-light mb-2">
                <i class="ki-outline ki-arrow-left"></i> Kembali
            </a>
            <h2 class="mb-0">Poin Seleksi &mdash; <span class="text-primary">{{ $jenjang->jenjang }}</span></h2>
            <p class="text-muted fs-7 mt-1">Kelola parameter dan aturan penilaian poin seleksi untuk jenjang ini.</p>
        </div>

        {{-- Tombol Hitung Ulang Poin --}}
        <form action="{{ route('admin.seleksi-point.evaluate', $jenjang->id) }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-warning btn-sm"
                    onclick="return confirm('Jalankan kalkulasi ulang poin untuk semua santri jenjang {{ addslashes($jenjang->jenjang) }}?')">
                <i class="ki-outline ki-calculator fs-5 me-1"></i> Hitung Ulang Poin
            </button>
        </form>
    </div>

    {{-- Settings Card --}}
    <div class="card mb-6 border border-dashed">
        <div class="card-header min-h-50px border-bottom-0 pt-4 pb-0">
            <h5 class="card-title fw-bold fs-6 text-gray-700 mb-0">
                <i class="ki-outline ki-setting-2 fs-5 me-2 text-gray-500"></i>Pengaturan
            </h5>
        </div>
        <div class="card-body pt-3 pb-4">
            <div class="row g-4">

                {{-- Kolom 1: Status Aktif --}}
                <div class="col-md-6">
                    <form action="{{ route('admin.seleksi-point.update-setting', $jenjang->id) }}" method="POST" id="form-toggle">
                        @csrf
                        <input type="hidden" name="is_active" value="0" id="hidden_is_active">
                        {{-- Jaga age_reference_date agar tidak ter-reset saat toggle --}}
                        <input type="hidden" name="age_reference_date" value="{{ $setting->age_reference_date ?? '' }}">
                        <div class="d-flex align-items-center justify-content-between rounded bg-light px-4 py-3 h-100">
                            <div>
                                <div class="fw-bold fs-6 mb-1">Status Fitur</div>
                                <div class="text-muted fs-7">Aktifkan untuk menghitung poin seleksi santri otomatis</div>
                                <span class="badge badge-{{ $setting->is_active ? 'success' : 'secondary' }} mt-2">
                                    {{ $setting->is_active ? '● Aktif' : '○ Non-Aktif' }}
                                </span>
                            </div>
                            <div class="form-check form-switch form-check-custom form-check-solid ms-4">
                                <input class="form-check-input w-45px h-30px" type="checkbox"
                                       name="is_active" value="1" id="is_active_toggle"
                                       {{ $setting->is_active ? 'checked' : '' }}
                                       onchange="document.getElementById('hidden_is_active').disabled = this.checked; this.form.submit();">
                            </div>
                        </div>
                    </form>
                </div>

                {{-- Kolom 2: Tanggal Acuan Usia --}}
                <div class="col-md-6">
                    <form action="{{ route('admin.seleksi-point.update-setting', $jenjang->id) }}" method="POST">
                        @csrf
                        <input type="hidden" name="is_active" value="{{ $setting->is_active ? '1' : '0' }}">
                        <div class="rounded bg-light px-4 py-3 h-100">
                            <div class="d-flex align-items-center mb-1">
                                <i class="ki-outline ki-calendar fs-5 text-info me-2"></i>
                                <span class="fw-bold fs-6">Tanggal Acuan Usia</span>
                                @if($setting->age_reference_date)
                                    <span class="badge badge-light-info ms-2 fs-8">
                                        {{ \Carbon\Carbon::parse($setting->age_reference_date)->format('d M Y') }}
                                    </span>
                                @else
                                    <span class="badge badge-light-secondary ms-2 fs-8">Hari Ini</span>
                                @endif
                            </div>
                            <div class="text-muted fs-8 mb-3">
                                Usia santri dihitung per tanggal ini. Kosongkan untuk pakai tanggal hari ini.
                            </div>
                            <div class="d-flex gap-2 align-items-center">
                                <input type="date" name="age_reference_date"
                                       class="form-control form-control-sm"
                                       value="{{ $setting->age_reference_date ? \Carbon\Carbon::parse($setting->age_reference_date)->format('Y-m-d') : '' }}">
                                <button type="submit" class="btn btn-sm btn-info text-nowrap">Simpan</button>
                                @if($setting->age_reference_date)
                                    <button type="submit" name="age_reference_date" value=""
                                            class="btn btn-sm btn-light-danger text-nowrap"
                                            onclick="return confirm('Reset ke tanggal hari ini?')">
                                        <i class="ki-outline ki-cross fs-7"></i>
                                    </button>
                                @endif
                            </div>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="alert alert-success d-flex align-items-center mb-5">
            <i class="ki-outline ki-check-circle fs-2 me-3 text-success"></i>
            {{ session('success') }}
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger mb-5">
            <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- Panduan Singkat --}}
    <div class="notice d-flex bg-light-primary rounded border border-primary border-dashed p-4 mb-6">
        <i class="ki-outline ki-information fs-2tx text-primary me-4 flex-shrink-0"></i>
        <div>
            <h5 class="mb-1">Cara Kerja</h5>
            <ul class="mb-0 text-gray-700 fs-7 ps-4">
                <li><strong>Parameter</strong> adalah nama kategori penilaian (misal: Usia, Saudara Alumni, Ijazah Orang Tua).</li>
                <li><strong>Aturan</strong> menentukan kondisi dan berapa poin yang didapat jika kondisi terpenuhi.</li>
                <li>Tipe <span class="badge badge-light-warning">Manual</span> diisi admin secara manual di halaman Laporan Poin.</li>
                <li>Tipe <span class="badge badge-light-info">Otomatis</span> dihitung secara otomatis dari data biodata santri.</li>
            </ul>
        </div>
    </div>

    {{-- Card Daftar Parameter --}}
    <div class="card">
        <div class="card-header border-0 pt-5">
            <h3 class="card-title">
                <span class="card-label fw-bold fs-4">Daftar Parameter Penilaian</span>
                <span class="text-muted fs-7 fw-normal ms-2">({{ $categories->count() }} parameter)</span>
            </h3>
            <div class="card-toolbar">
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modal-add-category">
                    <i class="ki-outline ki-plus fs-2"></i> Tambah Parameter
                </button>
            </div>
        </div>

        <div class="card-body py-4">
            @forelse($categories as $idx => $category)
                @php
                    $cfg = $typeConfig[$category->calculation_type] ?? ['label' => $category->calculation_type, 'color' => 'secondary', 'icon' => 'ki-question'];
                @endphp
                <div class="border rounded-3 mb-6 overflow-hidden shadow-sm">

                    {{-- Category Header --}}
                    <div class="d-flex align-items-center justify-content-between px-5 py-4 bg-light-{{ $cfg['color'] }} border-bottom">
                        <div class="d-flex align-items-center gap-3">
                            <div class="symbol symbol-40px">
                                <span class="symbol-label bg-{{ $cfg['color'] }} bg-opacity-10">
                                    <i class="ki-outline {{ $cfg['icon'] }} fs-2 text-{{ $cfg['color'] }}"></i>
                                </span>
                            </div>
                            <div>
                                <h5 class="mb-0 fw-bold">{{ $idx + 1 }}. {{ $category->name }}</h5>
                                <div class="d-flex align-items-center gap-2 mt-1">
                                    <span class="badge badge-light-{{ $cfg['color'] }} fw-semibold">
                                        {{ $cfg['label'] }}
                                    </span>
                                    @if($category->reference_field)
                                        <span class="badge badge-light-dark fw-semibold" title="Field biodata yang direferensikan">
                                            <i class="ki-outline ki-abstract-26 fs-8 me-1"></i>{{ $category->reference_field }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            <button class="btn btn-sm btn-icon btn-light btn-edit-category"
                                    title="Edit Parameter"
                                    data-id="{{ $category->id }}"
                                    data-name="{{ $category->name }}"
                                    data-type="{{ $category->calculation_type }}"
                                    data-ref="{{ $category->reference_field }}">
                                <i class="ki-outline ki-pencil fs-4"></i>
                            </button>
                            <form action="{{ route('admin.seleksi-point.delete-category', $category->id) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Yakin hapus parameter \'{{ addslashes($category->name) }}\' beserta semua aturannya?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-icon btn-light-danger" title="Hapus Parameter">
                                    <i class="ki-outline ki-trash fs-4"></i>
                                </button>
                            </form>
                        </div>
                    </div>

                    {{-- Rules --}}
                    <div class="px-5 py-4">
                        @if($category->rules->isEmpty())
                            <div class="d-flex align-items-center text-muted py-2">
                                <i class="ki-outline ki-information-5 fs-4 me-2 text-warning"></i>
                                Belum ada aturan poin. Tambahkan aturan untuk menentukan berapa poin yang diberikan.
                            </div>
                        @else
                            <div class="d-flex flex-column gap-2 mb-3">
                                @foreach($category->rules->sortBy('is_default_else') as $rIdx => $rule)
                                    <div class="d-flex align-items-center justify-content-between rounded bg-light px-4 py-3 border">
                                        <div class="d-flex align-items-center gap-3 flex-grow-1">
                                            {{-- Step badge --}}
                                            <span class="badge badge-{{ $rule->is_default_else ? 'dark' : 'light-primary' }} fw-bold" style="min-width:42px;text-align:center;">
                                                {{ $rule->is_default_else ? 'ELSE' : 'Jika' }}
                                            </span>

                                            {{-- Condition --}}
                                            <div class="fs-6 text-gray-800">
                                                @if($rule->is_default_else)
                                                    <span class="text-muted">Selain kondisi di atas</span>
                                                @elseif($rule->operator === 'boolean_true')
                                                    Field <strong>ada/diisi</strong> (tidak kosong)
                                                @elseif($rule->operator === 'boolean_false')
                                                    Field <strong>kosong</strong> / belum diupload
                                                @elseif($rule->operator === 'between')
                                                    Nilai antara <strong>{{ $rule->value_1 }}</strong> &ndash; <strong>{{ $rule->value_2 }}</strong>
                                                @elseif($rule->operator === 'contains')
                                                    Nilai <strong>mengandung</strong> &ldquo;{{ $rule->value_1 }}&rdquo;
                                                @elseif($rule->operator === 'in')
                                                    Nilai <strong>termasuk dalam</strong>: {{ $rule->value_1 }}
                                                @else
                                                    Nilai {{ $operatorLabel[$rule->operator] ?? $rule->operator }} <strong>{{ $rule->value_1 }}</strong>
                                                @endif
                                            </div>

                                            <i class="ki-outline ki-arrow-right fs-5 text-muted"></i>

                                            {{-- Point badge --}}
                                            <span class="badge badge-{{ $rule->point > 0 ? 'success' : ($rule->point < 0 ? 'danger' : 'secondary') }} fs-7 fw-bold px-3">
                                                {{ $rule->point > 0 ? '+' : '' }}{{ $rule->point }} Poin
                                            </span>
                                        </div>

                                        {{-- Actions --}}
                                        <div class="d-flex gap-1 ms-3">
                                            <button class="btn btn-xs btn-icon btn-light-primary btn-edit-rule"
                                                    title="Edit Aturan"
                                                    data-id="{{ $rule->id }}"
                                                    data-catid="{{ $category->id }}"
                                                    data-operator="{{ $rule->operator }}"
                                                    data-v1="{{ $rule->value_1 }}"
                                                    data-v2="{{ $rule->value_2 }}"
                                                    data-point="{{ $rule->point }}"
                                                    data-else="{{ $rule->is_default_else ? 1 : 0 }}">
                                                <i class="ki-outline ki-pencil fs-5"></i>
                                            </button>
                                            <form action="{{ route('admin.seleksi-point.delete-rule', $rule->id) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('Hapus aturan ini?');">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-xs btn-icon btn-light-danger" title="Hapus Aturan">
                                                    <i class="ki-outline ki-trash fs-5"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <button class="btn btn-sm btn-light-primary btn-add-rule mt-1" data-catid="{{ $category->id }}">
                            <i class="ki-outline ki-plus fs-4 me-1"></i> Tambah Aturan
                        </button>
                    </div>
                </div>
            @empty
                <div class="text-center py-15">
                    <img src="{{ asset('assets/media/svg/illustrations/easy/2.svg') }}" class="mw-100 mh-200px mb-6" alt=""/>
                    <h4>Belum Ada Parameter Penilaian</h4>
                    <p class="text-muted mb-5">Klik tombol di bawah untuk membuat parameter poin pertama.</p>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-add-category">
                        <i class="ki-outline ki-plus"></i> Tambah Parameter Pertama
                    </button>
                </div>
            @endforelse
        </div>
    </div>
</div>

{{-- ════════════════════════════════════════
    Modal: Tambah / Edit Parameter (Kategori)
════════════════════════════════════════ --}}
<div class="modal fade" tabindex="-1" id="modal-add-category">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <div>
                    <h4 class="modal-title mb-0" id="modal-category-title">Tambah Parameter</h4>
                    <p class="text-muted fs-7 mb-0">Parameter adalah nama kategori penilaian</p>
                </div>
                <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal">
                    <span class="ki-outline ki-cross fs-1"></span>
                </div>
            </div>
            <form action="{{ route('admin.seleksi-point.store-category', $jenjang->id) }}" method="POST" id="form-category">
                @csrf
                <input type="hidden" name="_method" value="POST" id="form-category-method">
                <div class="modal-body py-5">

                    <div class="mb-5">
                        <label class="form-label fw-bold required">Nama Parameter</label>
                        <input type="text" name="name" id="cat_name" class="form-control form-control-solid"
                               placeholder="Contoh: Usia, Saudara Alumni, Ijazah Orang Tua" required>
                    </div>

                    <div class="mb-5">
                        <label class="form-label fw-bold required">Tipe Kalkulasi</label>
                        <select name="calculation_type" id="cat_type" class="form-select form-select-solid" required>
                            <option value="manual_input">🖊️ Manual (Diisi Admin)</option>
                            <option value="auto_age">📅 Otomatis — Dari Umur / Tanggal Lahir</option>
                            <option value="auto_biodata_field">📋 Otomatis — Dari Field Biodata</option>
                            <option value="auto_profile_field">👤 Otomatis — Dari Field Profil</option>
                            <option value="auto_keuangan_field">💰 Otomatis — Dari Data Keuangan (spp_amount, dll.)</option>
                        </select>
                        <div class="form-text" id="cat_type_hint"></div>
                    </div>

                    <div class="mb-3" id="cat_ref_container" style="display:none;">
                        <label class="form-label fw-bold">Field Referensi</label>
                        <input type="text" name="reference_field" id="cat_ref" class="form-control form-control-solid"
                               placeholder="Contoh: ijazah_saudara_1, ijazah_saudara_2">
                        <div class="form-text text-muted">
                            Nama field dari database biodata. Boleh diisi lebih dari satu dipisah koma
                            (contoh: <code>ijazah_ayah, ijazah_ibu</code>).
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Parameter</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ════════════════════════════════════════
    Modal: Tambah / Edit Aturan (Rule)
════════════════════════════════════════ --}}
<div class="modal fade" tabindex="-1" id="modal-rule">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <div>
                    <h4 class="modal-title mb-0" id="modal-rule-title">Tambah Aturan Poin</h4>
                    <p class="text-muted fs-7 mb-0">Tentukan kondisi dan poin yang diberikan</p>
                </div>
                <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal">
                    <span class="ki-outline ki-cross fs-1"></span>
                </div>
            </div>
            <form action="" method="POST" id="form-rule">
                @csrf
                <input type="hidden" name="_method" value="POST" id="form-rule-method">
                <div class="modal-body py-5">

                    {{-- Default / Else toggle --}}
                    <div class="notice d-flex bg-light-warning rounded p-4 mb-5">
                        <div class="form-check form-switch form-check-custom form-check-solid">
                            <input type="hidden" name="is_default_else" value="0">
                            <input class="form-check-input" type="checkbox" value="1" name="is_default_else" id="rule_else">
                            <label class="form-check-label fw-bold ms-2" for="rule_else">
                                Jadikan aturan <span class="badge badge-dark">ELSE</span> (default jika tidak ada kondisi lain yang terpenuhi)
                            </label>
                        </div>
                    </div>

                    {{-- Conditions --}}
                    <div id="rule_conditions">
                        <div class="row g-4 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-bold required">Operator</label>
                                                        <select name="operator" id="rule_op" class="form-select form-select-solid">
                                    <optgroup label="── Perbandingan Numerik">
                                        <option value="=">= &nbsp; Sama Dengan</option>
                                        <option value="!=">≠ &nbsp; Tidak Sama Dengan</option>
                                        <option value=">=">≥ &nbsp; Lebih Besar / Sama Dengan</option>
                                        <option value="<=">≤ &nbsp; Lebih Kecil / Sama Dengan</option>
                                        <option value=">">> &nbsp; Lebih Besar Dari (Ketat)</option>
                                        <option value="<">< &nbsp; Lebih Kecil Dari (Ketat)</option>
                                        <option value="between">↔ &nbsp; Di Antara (Between)</option>
                                    </optgroup>
                                    <optgroup label="── Teks / String">
                                        <option value="contains">🔍 &nbsp; Mengandung Teks (Contains)</option>
                                        <option value="in">📋 &nbsp; Termasuk Dalam Daftar (In)</option>
                                    </optgroup>
                                    <optgroup label="── Keberadaan Field">
                                        <option value="boolean_true">✓ &nbsp; Ada / Diisi (Boolean True)</option>
                                        <option value="boolean_false">✗ &nbsp; Kosong / Tidak Diisi (Boolean False)</option>
                                    </optgroup>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Nilai 1</label>
                                <input type="text" name="value_1" id="rule_v1" class="form-control form-control-solid"
                                       placeholder="Contoh: 7, Ya, Lulus">
                            </div>
                        </div>
                        <div class="mb-4" id="rule_v2_container" style="display:none;">
                            <label class="form-label fw-bold">Nilai 2 <span class="text-muted fw-normal">(batas atas untuk Between)</span></label>
                            <input type="text" name="value_2" id="rule_v2" class="form-control form-control-solid"
                                   placeholder="Contoh: 9">
                        </div>
                        <div class="form-text text-info" id="rule_op_hint"></div>
                    </div>

                    {{-- Poin --}}
                    <div class="separator my-4"></div>
                    <div>
                        <label class="form-label fw-bold required">Poin yang Diberikan</label>
                        <div class="input-group">
                            <span class="input-group-text fw-bold text-success">+</span>
                            <input type="number" name="point" id="rule_point" class="form-control form-control-solid"
                                   placeholder="0" required>
                            <span class="input-group-text">Poin</span>
                        </div>
                        <div class="form-text text-muted">Gunakan angka negatif untuk pengurangan poin.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Aturan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {

    // ── Hint teks per tipe kalkulasi ──────────────────────────────────
    const catTypeHints = {
        manual_input:        'Admin akan mengisi poin ini secara manual di halaman Laporan Poin Seleksi.',
        auto_age:            'Poin dihitung otomatis dari umur santri berdasarkan tanggal lahir.',
        auto_biodata_field:  'Poin dihitung otomatis dari nilai field biodata yang ditentukan di bawah.',
        auto_profile_field:  'Poin dihitung otomatis dari field profil santri.',
        auto_keuangan_field: 'Poin dihitung otomatis dari field tabel keuangas. Isi field referensi dengan nama kolom, contoh: spp_amount, infaq_amount, uang_pangkal_plan.',
    };

    const catType = document.getElementById('cat_type');
    const catRef  = document.getElementById('cat_ref_container');
    const catHint = document.getElementById('cat_type_hint');

    function updateCatType() {
        const v = catType.value;
        catRef.style.display  = ['auto_biodata_field', 'auto_profile_field', 'auto_keuangan_field'].includes(v) ? 'block' : 'none';
        catHint.textContent   = catTypeHints[v] || '';
    }
    catType.addEventListener('change', updateCatType);

    // ── Modal Kategori: Tambah ──────────────────────────────────────────
    const modalCategory = new bootstrap.Modal(document.getElementById('modal-add-category'));
    const btnAddCat = document.querySelector('[data-bs-target="#modal-add-category"]');
    if (btnAddCat) {
        btnAddCat.addEventListener('click', function (e) {
            e.preventDefault();
            document.getElementById('modal-category-title').innerText = 'Tambah Parameter';
            document.getElementById('form-category').action = "{{ route('admin.seleksi-point.store-category', $jenjang->id) }}";
            document.getElementById('form-category-method').value = 'POST';
            document.getElementById('cat_name').value = '';
            catType.value = 'manual_input';
            document.getElementById('cat_ref').value = '';
            updateCatType();
            modalCategory.show();
        });
    }

    // ── Modal Kategori: Edit ────────────────────────────────────────────
    document.querySelectorAll('.btn-edit-category').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('modal-category-title').innerText = 'Edit Parameter';
            document.getElementById('form-category').action = '/admin/seleksi-point/category/' + this.dataset.id;
            document.getElementById('form-category-method').value = 'PUT';
            document.getElementById('cat_name').value  = this.dataset.name;
            catType.value = this.dataset.type;
            document.getElementById('cat_ref').value   = this.dataset.ref;
            updateCatType();
            modalCategory.show();
        });
    });

    // ── Rule modal: operator visibility & hints ───────────────────────
    const ruleOp   = document.getElementById('rule_op');
    const ruleElse = document.getElementById('rule_else');
    const opHints  = {
        '=':             'Cocok untuk pilihan/select: nilai harus persis sama (tidak case-sensitive).',
        '!=':            'Poin diberikan jika nilai TIDAK sama dengan nilai yang ditentukan.',
        '>=':            'Cocok untuk angka/umur: nilai lebih besar atau sama dengan batas.',
        '<=':            'Cocok untuk angka/umur: nilai lebih kecil atau sama dengan batas.',
        '>':             'Ketat: nilai harus lebih besar dari batas (tidak termasuk batas).',
        '<':             'Ketat: nilai harus lebih kecil dari batas (tidak termasuk batas).',
        'between':       'Isi Nilai 1 (batas bawah) dan Nilai 2 (batas atas). Cocok untuk rentang umur.',
        'boolean_true':  'Cocok untuk field file/upload: poin diberikan jika field sudah diisi/upload.',
        'boolean_false': 'Poin diberikan jika field BELUM diisi atau file belum diupload.',
        'contains':      'Nilai 1 adalah substring yang dicari. Tidak case-sensitive. Cocok untuk field teks.',
        'in':            'Isi Nilai 1 dengan daftar opsi yang valid, dipisah koma. Contoh: SMA, SMK, MA',
    };

    function updateRuleOp() {
        const v = ruleOp.value;
        const noValue  = ['boolean_true', 'boolean_false'];
        const needTwo  = ['between'];
        document.getElementById('rule_v2_container').style.display = needTwo.includes(v) ? 'block' : 'none';
        document.getElementById('rule_v1').closest('.col-md-6').style.display = noValue.includes(v) ? 'none' : 'block';
        document.getElementById('rule_op_hint').textContent = opHints[v] || '';
    }
    function updateRuleElse() {
        document.getElementById('rule_conditions').style.display = ruleElse.checked ? 'none' : 'block';
    }
    ruleOp.addEventListener('change', updateRuleOp);
    ruleElse.addEventListener('change', updateRuleElse);

    // ── Modal Rule: Tambah ─────────────────────────────────────────────
    const modalRule = new bootstrap.Modal(document.getElementById('modal-rule'));
    document.querySelectorAll('.btn-add-rule').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('modal-rule-title').innerText = 'Tambah Aturan';
            document.getElementById('form-rule').action = '/admin/seleksi-point/category/' + this.dataset.catid + '/rule';
            document.getElementById('form-rule-method').value = 'POST';
            ruleElse.checked = false;
            ruleOp.value     = '=';
            document.getElementById('rule_v1').value    = '';
            document.getElementById('rule_v2').value    = '';
            document.getElementById('rule_point').value = '';
            updateRuleElse();
            updateRuleOp();
            modalRule.show();
        });
    });

    // ── Modal Rule: Edit ───────────────────────────────────────────────
    document.querySelectorAll('.btn-edit-rule').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('modal-rule-title').innerText = 'Edit Aturan';
            document.getElementById('form-rule').action = '/admin/seleksi-point/rule/' + this.dataset.id;
            document.getElementById('form-rule-method').value = 'PUT';
            ruleElse.checked  = this.dataset.else === '1';
            ruleOp.value      = this.dataset.operator || '=';
            document.getElementById('rule_v1').value    = this.dataset.v1 || '';
            document.getElementById('rule_v2').value    = this.dataset.v2 || '';
            document.getElementById('rule_point').value = this.dataset.point || '';
            updateRuleElse();
            updateRuleOp();
            modalRule.show();
        });
    });
});
</script>
@endpush
