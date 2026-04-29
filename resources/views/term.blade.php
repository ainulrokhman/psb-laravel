@extends('layouts.main')

@push('styles')
<style>
    @keyframes pulse-primary {
        0% { box-shadow: 0 0 0 0 rgba(13, 110, 253, 0.6); }
        70% { box-shadow: 0 0 0 12px rgba(13, 110, 253, 0); }
        100% { box-shadow: 0 0 0 0 rgba(13, 110, 253, 0); }
    }
    .btn-pay-pulse { animation: pulse-primary 2s infinite; }

    /* Payment summary card */
    .payment-summary-card {
        background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
        border-radius: 16px;
        color: #fff;
        overflow: hidden;
        position: relative;
    }
    .payment-summary-card::before {
        content: '';
        position: absolute;
        top: -40px; right: -40px;
        width: 150px; height: 150px;
        border-radius: 50%;
        background: rgba(255,255,255,0.04);
    }
    .payment-summary-card::after {
        content: '';
        position: absolute;
        bottom: -30px; left: -30px;
        width: 110px; height: 110px;
        border-radius: 50%;
        background: rgba(255,255,255,0.03);
    }

    /* Rincian item rows */
    .rincian-row {
        display: flex;
        align-items: center;
        padding: 10px 0;
        border-bottom: 1px dashed #e9ecef;
    }
    .rincian-row:last-child { border-bottom: none; }
    .rincian-row .rincian-icon {
        width: 36px; height: 36px;
        border-radius: 8px;
        display: flex; align-items: center; justify-content: center;
        flex-shrink: 0;
        margin-right: 12px;
    }

    /* History timeline */
    .payment-timeline-item {
        display: flex;
        align-items: stretch;
        gap: 14px;
        padding-bottom: 18px;
    }
    .payment-timeline-item:last-child { padding-bottom: 0; }
    .timeline-line-col {
        display: flex;
        flex-direction: column;
        align-items: center;
        width: 32px;
        flex-shrink: 0;
    }
    .timeline-dot {
        width: 32px; height: 32px;
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        flex-shrink: 0;
    }
    .timeline-connector {
        width: 2px;
        flex: 1;
        background: #e9ecef;
        margin-top: 4px;
    }
</style>
@endpush

@section('content')
@php
    // Standarisasi variabel lunas — digunakan konsisten di seluruh template
    $is_lunas = $term_invoice
        && in_array($term_invoice->status, ['paid', 'settlement'])
        && !$pending_invoice;
@endphp
    <div class="row">
        @if ($parent_readiness_form_enabled)
            <div class="col-sm-12 col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title fw-bold mb-4 text-uppercase text-center">
                            Instruksi Pengisian Form Surat Pernyataan
                        </h3>
                    </div>
                    <div class="card-body" style="text-align: justify">
                        <!-- Status Upload Form -->
                        @if ($parent_readiness_form)
                            <div class="alert alert-info d-flex align-items-center p-4 mb-4">
                                <i class="ki-outline ki-information-5 fs-2hx text-info me-4"></i>
                                <div class="d-flex flex-column flex-grow-1">
                                    <h5 class="mb-2 text-info fw-bold">Status Form Surat Pernyataan</h5>
                                    <div class="d-flex align-items-center mb-2">
                                        <span class="fw-bold text-gray-700 me-2">Status:</span>
                                        @if ($parent_readiness_form->status == 'approved')
                                            <span class="badge badge-success fs-6 p-2">
                                                <i class="ki-outline ki-check-circle fs-5 me-1"></i>
                                                Disetujui
                                            </span>
                                        @elseif($parent_readiness_form->status == 'rejected')
                                            <span class="badge badge-danger fs-6 p-2">
                                                <i class="ki-outline ki-cross-circle fs-5 me-1"></i>
                                                Ditolak
                                            </span>
                                        @elseif($parent_readiness_form->status == 'submitted')
                                            <span class="badge badge-info fs-6 p-2">
                                                <i class="ki-outline ki-file-added fs-5 me-1"></i>
                                                Sudah Diupload
                                            </span>
                                        @else
                                            <span class="badge badge-warning fs-6 p-2">
                                                <i class="ki-outline ki-clock fs-5 me-1"></i>
                                                Pending
                                            </span>
                                        @endif
                                    </div>
                                    @if ($parent_readiness_form->submitted_at)
                                        <div class="mb-2">
                                            <span class="fw-bold text-gray-700 me-2">Tanggal Upload:</span>
                                            <span
                                                class="text-gray-600">{{ $parent_readiness_form->submitted_at->format('d F Y H:i') }}</span>
                                        </div>
                                    @endif
                                    @if ($parent_readiness_form->status == 'rejected' && $parent_readiness_form->admin_notes)
                                        <div class="mt-2">
                                            <span class="fw-bold text-danger me-2">Catatan Admin:</span>
                                            <span class="text-gray-700">{{ $parent_readiness_form->admin_notes }}</span>
                                        </div>
                                    @endif
                                    @if ($parent_readiness_form->signed_pdf_path)
                                        <div class="mt-2">
                                            <a href="{{ route('santri.parent-readiness.view-signed', $parent_readiness_form->id) }}"
                                                target="_blank" class="btn btn-sm btn-light-primary">
                                                <i class="fas fa-eye me-1"></i> Lihat File yang Diupload
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @else
                            <div class="alert alert-warning d-flex align-items-center p-4 mb-4">
                                <i class="ki-outline ki-information-5 fs-2hx text-warning me-4"></i>
                                <div class="d-flex flex-column">
                                    <h5 class="mb-2 text-warning fw-bold">Form Belum Diupload</h5>
                                    <p class="mb-0">Silakan download, isi, dan upload form surat pernyataan sesuai
                                        langkah-langkah di bawah.</p>
                                </div>
                            </div>
                        @endif

                        <div class="row">
                            <h6><i class="fas fa-download text-primary"></i> Langkah 1: Download Form
                            </h6>
                            <p>Klik tombol "Download Form PDF" untuk mendapatkan form yang harus diisi
                                dan ditandatangani.</p>

                            <h6><i class="fas fa-edit text-warning"></i> Langkah 2: Isi dan Tandatangani
                            </h6>
                            <p>Isi form dengan lengkap dan tandatangani di tempat yang disediakan.</p>
                            <h6><i class="fas fa-upload text-success"></i> Langkah 3: Upload Form</h6>
                            <p>Upload form yang sudah ditandatangani menggunakan tombol "Upload Form
                                TTD".</p>
                        </div>

                        @if ($user->jenjang && $user->jenjang->jenjangKategori)
                            <div class="row mt-4">
                                <div class="col-12 text-center">
                                    <!-- Download Button - Always visible -->
                                    <a href="{{ route('santri.parent-readiness.download') }}"
                                        class="btn btn-primary btn-lg me-3">
                                        <i class="fas fa-download"></i> Download Form PDF
                                    </a>

                                    <!-- Upload Button - Always visible -->
                                    <button type="button" class="btn btn-success btn-lg" data-bs-toggle="modal"
                                        data-bs-target="#uploadModal">
                                        <i class="fas fa-upload"></i> Upload Form TTD
                                    </button>
                                </div>
                            </div>
                        @else
                            <div class="row mt-4">
                                <div class="col-12 text-center">
                                    <p>Form surat pernyataan tidak tersedia untuk jenjang ini.</p>
                                    <p>Silakan hubungi admin untuk informasi lebih lanjut.</p>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif
        <div class="col-sm-12 col-lg-6">

            {{-- ============================================================
                 BLOK 1: RIWAYAT PEMBAYARAN LUNAS (Timeline)
            ============================================================ --}}
            @if ($paid_tagihans->count() > 0)
            <div class="card mb-4 shadow-sm">
                <div class="card-header py-4" style="background: linear-gradient(90deg,#e8f8f0,#f0fff6);border-bottom:2px solid #d1f2e1">
                    <div class="d-flex align-items-center">
                        <div class="symbol symbol-40px me-3 bg-success rounded">
                            <span class="symbol-label">
                                <i class="ki-outline ki-check-circle fs-2 text-white"></i>
                            </span>
                        </div>
                        <div>
                            <h5 class="mb-0 fw-bold text-success">Riwayat Pembayaran</h5>
                            <div class="text-muted fs-8">{{ $paid_tagihans->count() }} pembayaran berhasil</div>
                        </div>
                        <div class="ms-auto text-end">
                            <div class="text-muted fs-8">Total Terbayar</div>
                            <div class="fw-bold text-success fs-6">Rp {{ number_format($paid_amount, 0, ',', '.') }}</div>
                        </div>
                    </div>
                </div>
                <div class="card-body py-5">
                    @foreach ($paid_tagihans as $loop_index => $pt)
                    <div class="payment-timeline-item">
                        <div class="timeline-line-col">
                            <div class="timeline-dot bg-success">
                                <i class="ki-outline ki-check fs-6 text-white"></i>
                            </div>
                            @if (!$loop->last)
                            <div class="timeline-connector"></div>
                            @endif
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="fw-bold text-gray-800 fs-7">{{ $pt->item_name }}</div>
                                    <div class="font-monospace text-muted fs-8">{{ $pt->order_id }}</div>
                                </div>
                                <div class="text-end ms-3">
                                    <div class="fw-bold text-success fs-6">Rp {{ number_format($pt->amount, 0, ',', '.') }}</div>
                                    <div class="text-muted fs-8">
                                        <i class="ki-outline ki-calendar fs-8 me-1"></i>
                                        {{ $pt->settlement_time ? $pt->settlement_time->format('d M Y') : $pt->updated_at->format('d M Y') }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- ============================================================
                 BLOK 2: RINCIAN BIAYA
            ============================================================ --}}
            <div class="card mb-4 shadow-sm">
                <div class="card-header py-4">
                    <div class="d-flex align-items-center">
                        <div class="symbol symbol-40px me-3 {{ $is_cicilan ? 'bg-warning' : 'bg-primary' }} rounded">
                            <span class="symbol-label">
                                <i class="ki-outline ki-bill fs-2 text-white"></i>
                            </span>
                        </div>
                        <div>
                            <h5 class="mb-0 fw-bold text-gray-800">
                                @if ($is_cicilan) Tagihan Cicilan Sisa @else Rincian Biaya Daftar Ulang @endif
                            </h5>
                            <div class="text-muted fs-8">
                                @if ($is_cicilan)
                                    <span class="badge badge-warning fs-8">Cicilan Aktif</span>
                                @elseif ($is_lunas)
                                    <span class="badge badge-success fs-8">Lunas</span>
                                @else
                                    <span class="badge badge-light-primary fs-8">Menunggu Pembayaran</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body py-4">

                    @if ($is_cicilan)
                    {{-- Konteks: rincian terms sebagai referensi (ditandai sudah dibayar) --}}
                    @if ($cost_breakdown['breakdown'] && count($cost_breakdown['breakdown']) > 0)
                        @foreach ($cost_breakdown['breakdown'] as $item)
                        <div class="rincian-row opacity-60">
                            <div class="rincian-icon bg-light-success">
                                <i class="ki-outline ki-check fs-6 text-success"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="fw-semibold text-gray-700 fs-7">{{ $item['name'] }}</div>
                                @if (isset($item['original_amount']) && $item['original_amount'] != $item['amount'])
                                <div class="text-muted fs-9">Nominal asli: Rp {{ number_format($item['original_amount'], 0, ',', '.') }}</div>
                                @endif
                            </div>
                            <div class="text-end">
                                <div class="fw-bold text-success fs-7">Rp {{ number_format($item['amount'], 0, ',', '.') }}</div>
                                <div class="badge badge-light-success fs-9">Sudah Dibayar</div>
                            </div>
                        </div>
                        @endforeach
                    @endif

                    {{-- Informasi Asal Cicilan --}}
                    @if ($is_cicilan && $cicilan_type === 'edit_nominal' && count($rincian_cicilan_items) > 0)
                    <div class="notice d-flex bg-light-info rounded border-info border border-dashed p-4 mb-4 mt-4">
                        <i class="ki-outline ki-information-5 fs-2tx text-info me-4"></i>
                        <div class="d-flex flex-column">
                            <h6 class="text-info fw-bold mb-1">Informasi Cicilan Sisa</h6>
                            <div class="text-gray-700 fs-8">
                                Tagihan ini muncul dari hasil penyesuaian nominal awal pembayaran daftar ulang:
                                <ul class="mb-0 mt-2 ps-4">
                                    @foreach ($rincian_cicilan_items as $c_item)
                                    <li class="mb-1"><strong>{{ $c_item['name'] }}</strong>
                                        <div class="text-muted fs-8">Total Asli: Rp {{ number_format($c_item['original_amount'] ?? 0, 0, ',', '.') }} | Pembayaran Awal: Rp {{ number_format($c_item['amount'] ?? 0, 0, ',', '.') }}</div>
                                        <div class="text-warning fw-semibold fs-8">Sisa Cicilan: Rp {{ number_format(($c_item['original_amount'] ?? 0) - ($c_item['amount'] ?? 0), 0, ',', '.') }}</div>
                                    </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                    @elseif ($is_cicilan && $cicilan_type === 'input_manual')
                    <div class="notice d-flex bg-light-info rounded border-info border border-dashed p-4 mb-4 mt-4">
                        <i class="ki-outline ki-information-5 fs-2tx text-info me-4"></i>
                        <div class="d-flex flex-column">
                            <h6 class="text-info fw-bold mb-1">Informasi Cicilan Sisa</h6>
                            <div class="text-gray-700 fs-8">
                                Tagihan ini merupakan nominal cicilan sisa atau tagihan tambahan yang diinput oleh bagian Administrasi Keuangan.
                            </div>
                        </div>
                    </div>
                    @endif

                    {{-- Baris cicilan aktif --}}
                    <div class="rincian-row" style="border-bottom:none">
                        <div class="rincian-icon bg-light-warning">
                            <i class="ki-outline ki-arrow-right fs-6 text-warning"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-bold text-warning">Sisa Cicilan Daftar Ulang</div>
                            <div class="text-muted fs-8">Order: <span class="font-monospace">{{ $pending_invoice->order_id }}</span></div>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold text-warning fs-5">Rp {{ number_format($amount_to_be_paid, 0, ',', '.') }}</div>
                            <div class="badge badge-light-warning fs-9">Belum Dibayar</div>
                        </div>
                    </div>

                    @elseif ($cost_breakdown['breakdown'] && count($cost_breakdown['breakdown']) > 0)
                    @foreach ($cost_breakdown['breakdown'] as $item)
                    @php
                        $isItemPaid = $is_lunas;
                    @endphp
                    <div class="rincian-row">
                        <div class="rincian-icon {{ $isItemPaid ? 'bg-light-success' : 'bg-light-primary' }}">
                            <i class="ki-outline {{ $isItemPaid ? 'ki-check' : 'ki-dollar' }} fs-6 {{ $isItemPaid ? 'text-success' : 'text-primary' }}"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-semibold text-gray-800">{{ $item['name'] }}</div>
                        </div>
                        <div class="text-end">
                            @php
                                // Jika charge_remaining null, berarti cicilan dari selisih nominal item ini sudah digenerate dan dilunasi
                                $isLunasCicilan = isset($item['original_amount']) 
                                    && (int)$item['original_amount'] !== (int)$item['amount'] 
                                    && array_key_exists('charge_remaining', $item) 
                                    && $item['charge_remaining'] === null
                                    && $isItemPaid;
                            @endphp

                            @if ($isLunasCicilan)
                                @php $sisa = $item['original_amount'] - $item['amount']; @endphp
                                <div class="fw-bold text-gray-900">
                                    Rp {{ number_format($item['amount'], 0, ',', '.') }} 
                                    <span class="text-muted fw-normal fs-8">+ Rp {{ number_format($sisa, 0, ',', '.') }}</span>
                                </div>
                            @else
                                <div class="fw-bold text-gray-900">Rp {{ number_format($item['amount'], 0, ',', '.') }}</div>
                            @endif
                        </div>
                    </div>
                    @endforeach
                    @else
                    <div class="text-center py-8">
                        <i class="ki-outline ki-information-5 fs-3x text-muted mb-3"></i>
                        <p class="text-muted mb-0">Belum ada rincian biaya</p>
                        <small class="text-muted">Silakan hubungi admin untuk informasi lebih lanjut</small>
                    </div>
                    @endif

                    {{-- Garis pemisah + Total --}}
                    <div class="separator my-4"></div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-gray-700 fs-6">
                            @if ($is_cicilan) Total Cicilan @else Total Biaya Daftar Ulang @endif
                        </span>
                        <span class="fw-bolder fs-4 {{ $is_cicilan ? 'text-warning' : 'text-primary' }}">
                            @php
                                $display_total = $is_cicilan ? $amount_to_be_paid : $grand_total;
                            @endphp
                            Rp {{ number_format($display_total, 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- ============================================================
                 BLOK 3: PAYMENT SUMMARY CARD + TOMBOL BAYAR
            ============================================================ --}}
            <div class="card shadow-sm">
                <div class="card-body p-0">

                    {{-- Header gelap --}}
                    <div class="payment-summary-card p-6 pb-7">
                        <div class="d-flex align-items-center mb-4">
                            <i class="ki-outline ki-credit-cart fs-2 text-white me-3"></i>
                            <div>
                                <div class="text-white fw-bold fs-5">Ringkasan Pembayaran</div>
                                <div class="text-white opacity-60 fs-8">
                                    @if ($is_cicilan) Cicilan Daftar Ulang @else Biaya Daftar Ulang @endif
                                </div>
                            </div>
                            <div class="ms-auto">
                                @if ($is_lunas)
                                    <span class="badge badge-success px-4 py-2">LUNAS</span>
                                @elseif($pending_invoice)
                                    <span class="badge badge-warning px-4 py-2">PENDING</span>
                                @else
                                    <span class="badge badge-light-warning px-4 py-2">BELUM BAYAR</span>
                                @endif
                            </div>
                        </div>

                        {{-- Nominal rows --}}

                        @if (!$is_lunas)
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-white opacity-70 fs-7">
                                    @if ($is_cicilan) Nominal Cicilan @else Nominal Biaya @endif
                                </span>
                                <span class="text-white fw-semibold">Rp {{ number_format($amount_to_be_paid, 0, ',', '.') }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-3">
                                <span class="text-white opacity-70 fs-7">Biaya Admin (estimasi)</span>
                                <span class="text-white fw-semibold">Rp {{ number_format($midtrans_admin_fee, 0, ',', '.') }}+</span>
                            </div>
                            <div class="separator separator-content border-white opacity-20 my-3">
                                <span class="text-white opacity-50 fs-9">estimasi yang harus dibayarkan</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-white opacity-80 fs-6 fw-bold">Total Tagihan Saat Ini</span>
                                <span class="text-white fw-bolder fs-3">
                                    Rp {{ number_format($amount_to_be_paid + $midtrans_admin_fee, 0, ',', '.') }}
                                </span>
                            </div>
                        @else
                            {{-- Jika sudah lunas, tampil rincian breakdown yang dilunasi --}}
                            @if ($grand_total > $amount_to_be_paid)
                                <div class="mt-4 pt-3 border-top border-white border-opacity-20">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-white opacity-80 fs-7">Total Biaya Daftar Ulang</span>
                                        <span class="text-white fw-semibold">Rp {{ number_format($amount_to_be_paid, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-3">
                                        <span class="text-white opacity-80 fs-7">Total Cicilan / Sisa</span>
                                        <span class="text-white fw-semibold">Rp {{ number_format($grand_total - $amount_to_be_paid, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top border-white border-opacity-20">
                                        <span class="text-white opacity-90 fs-6 fw-bold">Total Keseluruhan</span>
                                        <span class="text-success fw-bolder fs-3">Rp {{ number_format($grand_total, 0, ',', '.') }}</span>
                                    </div>
                                </div>
                            @else
                                <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top border-white border-opacity-20">
                                    <span class="text-white opacity-80 fs-6 fw-bold">Total Keseluruhan</span>
                                    <span class="text-success fw-bolder fs-3">Rp {{ number_format($amount_to_be_paid, 0, ',', '.') }}</span>
                                </div>
                            @endif
                        @endif

                        @if (!$is_lunas && $paid_amount > 0)
                        <div class="mt-4 border-top border-white border-opacity-20 pt-4">
                            <div class="d-flex justify-content-between mb-3">
                                <span class="text-white opacity-80 fs-8"><i class="ki-outline ki-check-circle fs-8 me-1 text-success"></i>Terbayar Sebelumnya</span>
                                <span class="text-success fw-bold fs-7">Rp {{ number_format($paid_amount, 0, ',', '.') }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center bg-white bg-opacity-10 p-2 px-3 rounded">
                                <span class="text-white opacity-90 fs-7"><i class="ki-outline ki-bill fs-8 me-2 text-info"></i>Total Keseluruhan</span>
                                <span class="text-white fw-bolder fs-5">Rp {{ number_format($grand_total, 0, ',', '.') }}</span>
                            </div>
                            <div class="text-white opacity-50 fs-9 mt-2 text-center">
                                *Total keseluruhan biaya daftar ulang (lunas + tagihan saat ini)
                            </div>
                        </div>
                        @endif
                    </div>

                    {{-- Order ID (jika ada) --}}
                    @if ($pending_invoice)
                    <div class="px-6 py-3 bg-light-warning border-top border-warning border-dashed">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="text-warning fw-bold fs-8"><i class="ki-outline ki-clock fs-8 me-1"></i>Tagihan Aktif</div>
                                <div class="font-monospace text-gray-700 fs-7">{{ $pending_invoice->order_id }}</div>
                            </div>
                            <span class="badge badge-warning">Pending</span>
                        </div>
                    </div>
                    @elseif ($term_invoice && !$pending_invoice)
                    <div class="px-6 py-3 bg-light border-top">
                        <div class="d-flex align-items-center text-muted">
                            <i class="ki-outline ki-tag fs-7 me-2"></i>
                            <span class="fs-8">Order ID: <span class="font-monospace">{{ $term_invoice->order_id }}</span></span>
                        </div>
                    </div>
                    @endif

                    {{-- Alert Lunas --}}
                    @if ($is_lunas)
                    <div class="p-6">
                        <div class="alert alert-success d-flex align-items-center mb-0">
                            <i class="ki-outline ki-check-circle fs-2hx text-success me-4"></i>
                            <div>
                                <div class="fw-bold fs-6">Pembayaran Lunas!</div>
                                <div class="text-muted fs-8">Seluruh tagihan Daftar Ulang Anda telah berhasil dibayar.</div>
                            </div>
                        </div>
                    </div>
                    @endif

                    {{-- Tombol Aksi --}}
                    <div class="p-6 pt-4">
                        @if ($is_lunas)
                            <button type="button" class="btn btn-success w-100 btn-lg disabled">
                                <i class="ki-outline ki-check-circle fs-3 me-2"></i>
                                Semua Tagihan Lunas
                            </button>
                        @else
                            <button type="button" id="initiate-term-payment"
                                class="btn btn-primary w-100 btn-lg btn-pay-pulse mb-3">
                                <i class="ki-outline ki-credit-cart fs-3 me-2"></i>
                                @if ($is_cicilan)
                                    Bayar Cicilan
                                    <span class="ms-1 badge bg-white text-primary">Rp {{ number_format($amount_to_be_paid, 0, ',', '.') }}</span>
                                @else
                                    Pilih Metode Pembayaran
                                @endif
                            </button>

                            {{-- Info metode yang tersedia --}}
                            <div class="d-flex justify-content-center gap-3 mb-3 flex-wrap">
                                @if (\App\Helpers\SettingsHelper::isBSIEnabled())
                                <span class="badge badge-light-primary px-3 py-2 fs-8">
                                    <i class="ki-outline ki-bank fs-8 me-1"></i>BSI
                                </span>
                                @endif
                                @if (\App\Helpers\SettingsHelper::isPaymentChannelEnabled('mandiri'))
                                <span class="badge badge-light-warning px-3 py-2 fs-8">
                                    <i class="ki-outline ki-wallet fs-8 me-1"></i>Mandiri
                                </span>
                                @endif
                                @if (\App\Helpers\SettingsHelper::isPaymentChannelEnabled('bni'))
                                <span class="badge badge-light-info px-3 py-2 fs-8">
                                    <i class="ki-outline ki-send fs-8 me-1"></i>BNI
                                </span>
                                @endif
                                @if (\App\Helpers\SettingsHelper::isPaymentChannelEnabled('bri'))
                                <span class="badge badge-light-primary px-3 py-2 fs-8">
                                    <i class="ki-outline ki-credit-cart fs-8 me-1"></i>BRI
                                </span>
                                @endif
                            </div>

                            @if ($pending_invoice)
                                <button type="button" class="btn btn-outline-warning w-100"
                                    data-bs-toggle="modal" data-bs-target="#changePaymentModal">
                                    <i class="ki-outline ki-arrow-two-way-h fs-5 me-2"></i>
                                    Ganti Metode Pembayaran
                                </button>
                            @endif

                            <div class="text-center mt-3">
                                <i class="ki-outline ki-shield-tick fs-7 text-muted me-1"></i>
                                <span class="text-muted fs-8">Pembayaran aman & terenkripsi</span>
                            </div>
                        @endif
                    </div>

                </div>
            </div>
        </div>
    </div>

    <!-- Payment Method Selection Modal (NEW) -->
    <div class="modal fade" id="paymentMethodModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="ki-outline ki-credit-cart fs-2 me-2"></i>
                        Pilih Metode Pembayaran
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- Payment Method Selection -->
                    <div class="mb-5">
                        <label class="form-label fw-bold text-gray-800 mb-5 d-block">Pilih Metode Pembayaran</label>

                        <div class="row g-5">
                            @if (\App\Helpers\SettingsHelper::isBSIEnabled())
                                <!-- BSI Option -->
                                <div class="col-lg-6">
                                    <label
                                        class="btn btn-outline btn-outline-dashed btn-active-light-primary d-flex align-items-center p-4"
                                        for="term_method_bsi">
                                        <span class="d-flex align-items-center me-2">
                                            <i class="ki-outline ki-bank fs-2x me-4 text-primary"></i>
                                            <span class="d-flex flex-column text-start">
                                                <span class="fw-bold fs-6">BSI</span>
                                                <span class="fs-7 text-muted">Bank Syariah Indonesia</span>
                                            </span>
                                        </span>
                                        <span class="form-check form-check-custom form-check-solid ms-auto">
                                            <input class="form-check-input" type="radio" name="term_payment_method"
                                                value="bsi" id="term_method_bsi" />
                                        </span>
                                    </label>
                                </div>
                            @endif

                            <!-- Mandiri Option -->
                            @if (\App\Helpers\SettingsHelper::isPaymentChannelEnabled('mandiri'))
                                <div class="col-lg-6">
                                    <label
                                        class="btn btn-outline btn-outline-dashed btn-active-light-warning d-flex align-items-center p-4"
                                        for="term_method_mandiri">
                                        <span class="d-flex align-items-center me-2">
                                            <i class="ki-outline ki-wallet fs-2x me-4 text-warning"></i>
                                            <span class="d-flex flex-column text-start">
                                                <span class="fw-bold fs-6">Mandiri</span>
                                                <span class="fs-7 text-muted">Virtual Account</span>
                                            </span>
                                        </span>
                                        <span class="form-check form-check-custom form-check-solid ms-auto">
                                            <input class="form-check-input" type="radio" name="term_payment_method"
                                                value="mandiri" id="term_method_mandiri" />
                                        </span>
                                    </label>
                                </div>
                            @endif

                            <!-- BNI Option -->
                            @if (\App\Helpers\SettingsHelper::isPaymentChannelEnabled('bni'))
                                <div class="col-lg-6">
                                    <label
                                        class="btn btn-outline btn-outline-dashed btn-active-light-info d-flex align-items-center p-4"
                                        for="term_method_bni">
                                        <span class="d-flex align-items-center me-2">
                                            <i class="ki-outline ki-send fs-2x me-4 text-info"></i>
                                            <span class="d-flex flex-column text-start">
                                                <span class="fw-bold fs-6">BNI</span>
                                                <span class="fs-7 text-muted">Virtual Account</span>
                                            </span>
                                        </span>
                                        <span class="form-check form-check-custom form-check-solid ms-auto">
                                            <input class="form-check-input" type="radio" name="term_payment_method"
                                                value="bni" id="term_method_bni" />
                                        </span>
                                    </label>
                                </div>
                            @endif

                            <!-- BRI Option -->
                            @if (\App\Helpers\SettingsHelper::isPaymentChannelEnabled('bri'))
                                <div class="col-lg-6">
                                    <label
                                        class="btn btn-outline btn-outline-dashed btn-active-light-primary d-flex align-items-center p-4"
                                        for="term_method_bri">
                                        <span class="d-flex align-items-center me-2">
                                            <i class="ki-outline ki-credit-cart fs-2x me-4 text-primary"></i>
                                            <span class="d-flex flex-column text-start">
                                                <span class="fw-bold fs-6">BRI</span>
                                                <span class="fs-7 text-muted">Virtual Account</span>
                                            </span>
                                        </span>
                                        <span class="form-check form-check-custom form-check-solid ms-auto">
                                            <input class="form-check-input" type="radio" name="term_payment_method"
                                                value="bri" id="term_method_bri" />
                                        </span>
                                    </label>
                                </div>
                            @endif

                            <!-- Permata Option -->
                            @if (\App\Helpers\SettingsHelper::isPaymentChannelEnabled('permata'))
                                <div class="col-lg-6">
                                    <label
                                        class="btn btn-outline btn-outline-dashed btn-active-light-success d-flex align-items-center p-4"
                                        for="term_method_permata">
                                        <span class="d-flex align-items-center me-2">
                                            <i class="ki-outline ki-bill fs-2x me-4 text-success"></i>
                                            <span class="d-flex flex-column text-start">
                                                <span class="fw-bold fs-6">Permata</span>
                                                <span class="fs-7 text-muted">Virtual Account</span>
                                            </span>
                                        </span>
                                        <span class="form-check form-check-custom form-check-solid ms-auto">
                                            <input class="form-check-input" type="radio" name="term_payment_method"
                                                value="permata" id="term_method_permata" />
                                        </span>
                                    </label>
                                </div>
                            @endif

                            <!-- Other Option -->
                            @if (\App\Helpers\SettingsHelper::isPaymentChannelEnabled('other'))
                                <div class="col-lg-6">
                                    <label
                                        class="btn btn-outline btn-outline-dashed btn-active-light-dark d-flex align-items-center p-4"
                                        for="term_method_other">
                                        <span class="d-flex align-items-center me-2">
                                            <i class="ki-outline ki-row-horizontal fs-2x me-4 text-dark"></i>
                                            <span class="d-flex flex-column text-start">
                                                <span class="fw-bold fs-6">Lainnya</span>
                                                <span class="fs-7 text-muted">Bank Lain</span>
                                            </span>
                                        </span>
                                        <span class="form-check form-check-custom form-check-solid ms-auto">
                                            <input class="form-check-input" type="radio" name="term_payment_method"
                                                value="other" id="term_method_other" />
                                        </span>
                                    </label>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- BSI Instructions - Hidden by default -->
                    <div id="term-bsi-instructions" class="d-none mb-5">
                        <div class="notice d-flex bg-light-info rounded border-info border border-dashed p-6">
                            <i class="ki-outline ki-information-5 fs-2tx text-info me-4"></i>
                            <div class="d-flex flex-stack flex-grow-1">
                                <div class="fw-semibold">
                                    <h4 class="text-gray-900 fw-bold">Informasi Pembayaran BSI</h4>
                                    <div class="fs-6 text-gray-700">Anda akan mendapatkan Nomor Virtual Account BSI
                                        (8000xxx) secara otomatis.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" id="process-term-payment" disabled>
                        Lanjutkan Pembayaran
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- VA Display Modal (NEW - Reused from Profile if possible, or duplicated) -->
    <div class="modal fade" tabindex="-1" id="vaDisplayModal" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success">
                    <h3 class="modal-title text-white">
                        <i class="ki-outline ki-check-circle fs-2 me-2"></i>
                        Tagihan Terbuat
                    </h3>
                </div>
                <div class="modal-body text-center">
                    <div class="mb-4">
                        <div class="fs-4 fw-bold text-gray-800 mb-1">Nomor Virtual Account BSI</div>
                        <div
                            class="d-flex justify-content-center align-items-center bg-light-success rounded p-4 border border-success border-dashed my-3">
                            <span class="fs-2x fw-bolder text-success" id="va_number_display">Loading...</span>
                            <button class="btn btn-icon btn-sm btn-active-light-success ms-3"
                                onclick="copyToClipboard('#va_number_display')" title="Salin">
                                <i class="ki-outline ki-copy fs-2"></i>
                            </button>
                        </div>
                        <div class="fs-6 text-gray-600">Total Pembayaran</div>
                        <div class="fs-2 fw-bold text-gray-900" id="va_amount_display">Rp 0</div>
                        <div class="text-danger fs-7 mt-1 fw-bold">Berlaku hingga: <span id="va_expiry_display">-</span>
                        </div>
                    </div>
                    
                    <div class="alert alert-warning text-start">
                        <small><i class="ki-outline ki-information-2 me-1"></i> Silakan transfer ke nomor VA di atas. Pembayaran akan terverifikasi otomatis (maks 10 menit).</small>
                    </div>

                    <div class="mt-4 text-start">
                        <h6 class="fw-bold text-gray-800">Cara Pembayaran (BSI Mobile / Aplikasi BYOND):</h6>
                        <ol class="fs-7 text-gray-600 ps-3">
                            <li>Buka aplikasi <strong>BYOND</strong> atau <strong>BSI Mobile</strong>, lalu login.</li>
                            <li>Pilih menu <strong>"Bayar"</strong> atau <strong>"Bayar & Beli"</strong>.</li>
                            <li>Pilih kategori <strong>"Institusi"</strong> atau <strong>"Akademik"</strong>.</li>
                            <li>Masukkan kode biller <strong>9596</strong> atau cari nama institusi.</li>
                            <li>Masukkan nomor <strong>Virtual Account (VA)</strong> pada kolom ID.</li>
                            <li>Masukkan PIN BSI, cek tagihan, dan konfirmasi.</li>
                        </ol>
                    </div>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-primary" onclick="location.reload()">
                        Selesai & Cek Status
                    </button>
                </div>
            </div>
        </div>
    </div>


    <!-- Upload Modal -->
    <div class="modal fade" id="uploadModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="ki-outline ki-file-up fs-2 me-2"></i>
                        Upload Surat Pernyataan
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="uploadForm" action="{{ route('santri.parent-readiness.upload') }}" method="POST"
                        enctype="multipart/form-data">
                        @csrf
                        <div class="fv-row mb-5">
                            <label class="d-block fw-semibold fs-6 mb-5">Upload File PDF/Gambar</label>

                            <!-- Dropzone style area -->
                            <div
                                class="dropzone-area border-2 border-dashed border-primary rounded p-5 text-center bg-light-primary mb-5 position-relative">
                                <input type="file" name="signed_pdf" id="signed_pdf"
                                    class="position-absolute top-0 start-0 w-100 h-100 opacity-0 cursor-pointer"
                                    accept=".pdf,image/*" required>
                                <i class="ki-outline ki-file-up fs-3x text-primary mb-3"></i>
                                <div class="ms-4">
                                    <h3 class="fs-5 fw-bold text-gray-900 mb-1">Klik atau tarik file ke sini</h3>
                                    <span class="fs-7 fw-semibold text-gray-400">Maksimal ukuran file 10MB</span>
                                </div>
                            </div>

                            <!-- File Preview -->
                            <div id="filePreview" class="border rounded p-3 bg-light mt-3" style="display: none;">
                                <div class="d-flex align-items-center">
                                    <div class="symbol symbol-50px me-3">
                                        <span class="symbol-label bg-white" id="imagePreview" style="display: none;">
                                            <img id="previewImage" src=""
                                                class="w-100 h-100 object-fit-cover rounded" alt="Preview">
                                        </span>
                                        <span class="symbol-label bg-light-danger" id="pdfPreview">
                                            <i class="ki-outline ki-file-pdf fs-2x text-danger"></i>
                                        </span>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="fw-bold text-gray-800" id="filePreviewTitle">File Terpilih</div>
                                        <div class="text-gray-600 fs-7" id="fileName">filename.pdf</div>
                                        <div class="text-gray-500 fs-8" id="fileSize">0 KB</div>
                                    </div>
                                    <button type="button" class="btn btn-icon btn-sm btn-active-light-danger"
                                        id="removeFile">
                                        <i class="ki-outline ki-trash fs-2"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Progress Bar -->
                            <div id="uploadProgress" class="mt-4" style="display: none;">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="fw-semibold text-gray-600">Mengupload...</span>
                                    <span class="fw-bold text-gray-800" id="progressText">0%</span>
                                </div>
                                <div class="progress h-6px w-100">
                                    <div class="progress-bar bg-primary" role="progressbar" style="width: 0%"></div>
                                </div>
                            </div>
                        </div>

                        <div class="d-grid">
                            <button type="submit" id="uploadBtn" class="btn btn-primary">
                                <i class="ki-outline ki-cloud-upload fs-2 me-2"></i>
                                Upload File
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Change Payment Modal -->
    <div class="modal fade" id="changePaymentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="ki-outline ki-arrow-two-way-h fs-2 me-2"></i>
                        Ubah Metode Pembayaran
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning d-flex align-items-center p-5 mb-5">
                        <i class="ki-outline ki-warning-2 fs-2hx text-warning me-4"></i>
                        <div class="d-flex flex-column">
                            <h4 class="mb-1 text-warning">Peringatan</h4>
                            <span>Mengubah metode pembayaran akan membatalkan transaksi sebelumnya (Order ID:
                                {{ $term_invoice->order_id ?? '-' }}).</span>
                        </div>
                    </div>

                    <div class="mb-5">
                        <label class="form-label fw-bold text-gray-800 mb-5 d-block">Pilih Metode Pembayaran Baru</label>

                        <div class="row g-5">
                            @if (\App\Helpers\SettingsHelper::isBSIEnabled())
                                <!-- BSI Option -->
                                <div class="col-lg-6">
                                    <label
                                        class="btn btn-outline btn-outline-dashed btn-active-light-primary d-flex align-items-center p-4"
                                        for="new_method_bsi">
                                        <span class="d-flex align-items-center me-2">
                                            <i class="ki-outline ki-bank fs-2x me-4 text-primary"></i>
                                            <span class="d-flex flex-column text-start">
                                                <span class="fw-bold fs-6">BSI</span>
                                                <span class="fs-7 text-muted">Bank Syariah Indonesia</span>
                                            </span>
                                        </span>
                                        <span class="form-check form-check-custom form-check-solid ms-auto">
                                            <input class="form-check-input" type="radio" name="newPaymentMethod"
                                                value="bsi" id="new_method_bsi" />
                                        </span>
                                    </label>
                                </div>
                            @endif

                            <!-- Mandiri Option -->
                            @if (\App\Helpers\SettingsHelper::isPaymentChannelEnabled('mandiri'))
                                <div class="col-lg-6">
                                    <label
                                        class="btn btn-outline btn-outline-dashed btn-active-light-warning d-flex align-items-center p-4"
                                        for="new_method_mandiri">
                                        <span class="d-flex align-items-center me-2">
                                            <i class="ki-outline ki-wallet fs-2x me-4 text-warning"></i>
                                            <span class="d-flex flex-column text-start">
                                                <span class="fw-bold fs-6">Mandiri</span>
                                                <span class="fs-7 text-muted">Virtual Account</span>
                                            </span>
                                        </span>
                                        <span class="form-check form-check-custom form-check-solid ms-auto">
                                            <input class="form-check-input" type="radio" name="newPaymentMethod"
                                                value="mandiri" id="new_method_mandiri" />
                                        </span>
                                    </label>
                                </div>
                            @endif

                            <!-- BNI Option -->
                            @if (\App\Helpers\SettingsHelper::isPaymentChannelEnabled('bni'))
                                <div class="col-lg-6">
                                    <label
                                        class="btn btn-outline btn-outline-dashed btn-active-light-info d-flex align-items-center p-4"
                                        for="new_method_bni">
                                        <span class="d-flex align-items-center me-2">
                                            <i class="ki-outline ki-send fs-2x me-4 text-info"></i>
                                            <span class="d-flex flex-column text-start">
                                                <span class="fw-bold fs-6">BNI</span>
                                                <span class="fs-7 text-muted">Virtual Account</span>
                                            </span>
                                        </span>
                                        <span class="form-check form-check-custom form-check-solid ms-auto">
                                            <input class="form-check-input" type="radio" name="newPaymentMethod"
                                                value="bni" id="new_method_bni" />
                                        </span>
                                    </label>
                                </div>
                            @endif

                            <!-- BRI Option -->
                            @if (\App\Helpers\SettingsHelper::isPaymentChannelEnabled('bri'))
                                <div class="col-lg-6">
                                    <label
                                        class="btn btn-outline btn-outline-dashed btn-active-light-primary d-flex align-items-center p-4"
                                        for="new_method_bri">
                                        <span class="d-flex align-items-center me-2">
                                            <i class="ki-outline ki-credit-cart fs-2x me-4 text-primary"></i>
                                            <span class="d-flex flex-column text-start">
                                                <span class="fw-bold fs-6">BRI</span>
                                                <span class="fs-7 text-muted">Virtual Account</span>
                                            </span>
                                        </span>
                                        <span class="form-check form-check-custom form-check-solid ms-auto">
                                            <input class="form-check-input" type="radio" name="newPaymentMethod"
                                                value="bri" id="new_method_bri" />
                                        </span>
                                    </label>
                                </div>
                            @endif

                            <!-- Permata Option -->
                            @if (\App\Helpers\SettingsHelper::isPaymentChannelEnabled('permata'))
                                <div class="col-lg-6">
                                    <label
                                        class="btn btn-outline btn-outline-dashed btn-active-light-success d-flex align-items-center p-4"
                                        for="new_method_permata">
                                        <span class="d-flex align-items-center me-2">
                                            <i class="ki-outline ki-bill fs-2x me-4 text-success"></i>
                                            <span class="d-flex flex-column text-start">
                                                <span class="fw-bold fs-6">Permata</span>
                                                <span class="fs-7 text-muted">Virtual Account</span>
                                            </span>
                                        </span>
                                        <span class="form-check form-check-custom form-check-solid ms-auto">
                                            <input class="form-check-input" type="radio" name="newPaymentMethod"
                                                value="permata" id="new_method_permata" />
                                        </span>
                                    </label>
                                </div>
                            @endif

                            <!-- Other Option -->
                            @if (\App\Helpers\SettingsHelper::isPaymentChannelEnabled('other'))
                                <div class="col-lg-6">
                                    <label
                                        class="btn btn-outline btn-outline-dashed btn-active-light-dark d-flex align-items-center p-4"
                                        for="new_method_other">
                                        <span class="d-flex align-items-center me-2">
                                            <i class="ki-outline ki-row-horizontal fs-2x me-4 text-dark"></i>
                                            <span class="d-flex flex-column text-start">
                                                <span class="fw-bold fs-6">Lainnya</span>
                                                <span class="fs-7 text-muted">Bank Lain</span>
                                            </span>
                                        </span>
                                        <span class="form-check form-check-custom form-check-solid ms-auto">
                                            <input class="form-check-input" type="radio" name="newPaymentMethod"
                                                value="other" id="new_method_other" />
                                        </span>
                                    </label>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" id="confirmChangePayment">
                        <i class="ki-outline ki-check fs-2 me-2"></i>
                        Ya, Ubah Metode
                    </button>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <!-- ... (Existing scripts setup) ... -->
    @php
        $midtransSettings = \App\Helpers\SettingsHelper::getMidtransSettings();
        $isMidtransEnabled = \App\Helpers\SettingsHelper::isMidtransEnabled();
        $midtransUrl = $midtransSettings['is_production']
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    @endphp

    @if ($isMidtransEnabled)
        <script src="{{ $midtransUrl }}" data-client-key="{{ $midtransSettings['client_key'] }}"
            onload="console.log('Midtrans Snap loaded successfully on term page');"
            onerror="console.error('Failed to load Midtrans Snap script from: {{ $midtransUrl }}');"></script>
    @else
        <script>
            console.warn('Midtrans is disabled in settings');
        </script>
    @endif

    <script>
        // Data dari controller — untuk JS
        var currentOrderId = '{{ $pending_invoice?->order_id ?? $term_invoice?->order_id ?? '' }}';
        var termPendingProvider = '{{ $pending_invoice?->provider ?? '' }}';
        var termPendingVaNumber = '{{ $pending_invoice?->va_number ?? '' }}';
        var termPendingAmount   = {{ $pending_invoice ? ($pending_invoice->amount + ($pending_invoice->admin_fee ?? 0)) : ($amount_to_be_paid + $bsi_admin_fee) }};
        var termPendingExpiry   = '{{ $pending_invoice && $pending_invoice->created_at ? $pending_invoice->created_at->addDays(1)->format('d M Y H:i') : '' }}';
        var termSnapToken       = '{{ ($pending_invoice?->snap_token && $pending_invoice?->snap_token !== "manual-verifycation") ? $pending_invoice->snap_token : "" }}';

        // Check if Snap is loaded after document is ready
        $(document).ready(function() {
            console.log('Checking Snap availability on term page:', typeof snap);

            if (typeof snap === 'undefined') {
                console.error('Snap is not loaded! Check if Midtrans script loaded correctly.');
            } else {
                console.log('Snap is available and ready to use');
            }
        });

        function copyToClipboard(elementId) {
            var text = $(elementId).text();
            
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text).then(function() {
                     Swal.fire({
                        icon: 'success',
                        title: 'Disalin!',
                        showConfirmButton: false,
                        timer: 1500
                    });
                }, function(err) {
                    console.error('Async: Could not copy text: ', err);
                });
            } else {
                var $temp = $("<textarea>");
                // Append to the modal if it's open, otherwise body
                if ($('#vaDisplayModal').hasClass('show')) {
                    $('#vaDisplayModal .modal-body').append($temp);
                } else {
                    $("body").append($temp);
                }
                
                $temp.val(text).select();
                try {
                    document.execCommand("copy");
                    Swal.fire({
                        icon: 'success',
                        title: 'Disalin!',
                        showConfirmButton: false,
                        timer: 1500
                    });
                } catch (err) {
                    console.error('Fallback: Oops, unable to copy', err);
                }
                $temp.remove();
            }
        }

        // Handle payment method selection change
        $('input[name="term_payment_method"]').on('change', function() {
            if (this.value) {
                $('#process-term-payment').removeAttr('disabled');
                if (this.value === 'bsi') {
                    $('#term-bsi-instructions').removeClass('d-none');
                } else {
                    $('#term-bsi-instructions').addClass('d-none');
                }
            } else {
                $('#process-term-payment').attr('disabled', true);
            }
        });

        // Handle initial payment button click
        $('#initiate-term-payment').click(function(e) {
            e.preventDefault();

            // Cek apakah ada pending transaksi BSI
            if (termPendingProvider === 'bsi' && termPendingVaNumber) {
                $('#va_number_display').text(termPendingVaNumber);
                $('#va_amount_display').text('Rp ' + new Intl.NumberFormat('id-ID').format(termPendingAmount));
                $('#va_expiry_display').text(termPendingExpiry);
                $('#vaDisplayModal').modal('show');
                return;
            }

            // Cek ada existing Midtrans snap token
            if (termSnapToken && termSnapToken !== 'manual-verifycation') {
                snapPay(termSnapToken);
                return;
            }

            // Jika tidak ada pending transaction, buka modal pilih metode
            $('#paymentMethodModal').modal('show');
        });

        // Helper function to create new transaction
        // cancelledOrderId (opsional): order_id tagihan yang BARU SAJA di-cancel via ganti metode.
        // Dikirim ke backend agar pay() bisa lookup konteks & nominal dari tagihan yang persis di-cancel,
        // bukan nebak dengan ->latest() yang bisa ambil cancel lama.
        function createNewTransaction(selectedBank, $button, originalText, cancelledOrderId = null) {
            let paymentMethod = 'midtrans'; // default
            let midtransPayments = [];

            if (selectedBank === 'bsi') {
                paymentMethod = 'bsi';
            } else {
                switch (selectedBank) {
                    case 'mandiri':
                        midtransPayments = ['echannel'];
                        break;
                    case 'bni':
                        midtransPayments = ['bni_va'];
                        break;
                    case 'bri':
                        midtransPayments = ['bri_va'];
                        break;
                    case 'permata':
                        midtransPayments = ['permata_va'];
                        break;
                    case 'bca':
                        midtransPayments = ['bca_va'];
                        break;
                    case 'other':
                        midtransPayments = ['other_va'];
                        break;
                }
            }

            // Disable button if provided
            if ($button) $button.prop('disabled', true).html('<i class="ki-outline ki-loading fs-4 me-2"></i>Memproses...');

            // Siapkan data POST — sertakan cancelled_order_id jika ada (skenario ganti metode)
            let postData = {
                payment_method: paymentMethod,
                payment_methods: midtransPayments
            };
            if (cancelledOrderId) {
                postData.cancelled_order_id = cancelledOrderId;
            }

            $.ajax({
                url: '{{ route('santri.term.pay') }}',
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                data: postData,
                success: function(response) {
                    if ($button) $button.prop('disabled', false).html(originalText);

                    if (response.status === 'error') {
                        let msg = response.msg;
                        if (Array.isArray(msg)) msg = msg.join('<br>');
                        Swal.fire('Gagal', msg || 'Error', 'error');
                        return;
                    }

                    // Update state variables agar ganti metode berikutnya tetap berfungsi tanpa reload
                    if (response.order_id) {
                        currentOrderId = response.order_id;
                    }
                    if (response.provider) {
                        termPendingProvider = response.provider;
                    }

                    // Handle BSI
                    if (response.provider === 'bsi') {
                        termPendingVaNumber = response.va_number || '';
                        termPendingExpiry   = response.expired_at || '';
                        $('#paymentMethodModal').modal('hide');
                        $('#changePaymentModal').modal('hide'); // Close this too if open
                        $('#va_number_display').text(response.va_number);
                        $('#va_amount_display').text('Rp ' + new Intl.NumberFormat('id-ID').format(response
                            .amount));
                        $('#va_expiry_display').text(response.expired_at);
                        $('#vaDisplayModal').modal('show');
                        return;
                    }

                    // Handle Midtrans (Check for snap_token regardless of provider field)
                    if (response.snap_token) {
                        termSnapToken = response.snap_token;
                        $('#paymentMethodModal').modal('hide');
                        $('#changePaymentModal').modal('hide'); // Close this too if open

                        console.log('Calling snapPay with new token:', response.snap_token);
                        snapPay(response.snap_token);
                        return;
                    }
                },
                error: function(xhr) {
                    if ($button) $button.prop('disabled', false).html(originalText);
                    let msg = 'Terjadi kesalahan sistem.';
                    if (xhr.responseJSON && xhr.responseJSON.msg) msg = xhr.responseJSON.msg;
                    Swal.fire('Error', msg, 'error');
                }
            });
        }

        // Handle process payment button click (inside modal)
        $('#process-term-payment').click(function(event) {
            event.preventDefault();
            const $button = $(this);
            const originalText = $button.html();

            // Scenario 1: Existing BSI Pending Transaction
            if (termPendingProvider === 'bsi' && termPendingVaNumber) {
                $('#paymentMethodModal').modal('hide');
                $('#va_number_display').text(termPendingVaNumber);
                $('#va_amount_display').text('Rp ' + new Intl.NumberFormat('id-ID').format(termPendingAmount));
                $('#va_expiry_display').text(termPendingExpiry);
                $('#vaDisplayModal').modal('show');
                return;
            }

            // Scenario 2: Existing Midtrans Pending Transaction
            if (termSnapToken && termSnapToken !== 'manual-verifycation') {
                $('#paymentMethodModal').modal('hide');
                snapPay(termSnapToken);
                return;
            }

            // Handle selected bank
            const selectedBank = $('input[name="term_payment_method"]:checked').val();

            if (!selectedBank) {
                Swal.fire('Pilih Bank', 'Silakan pilih bank terlebih dahulu.', 'warning');
                return;
            }

            // Use helper function
            createNewTransaction(selectedBank, $button, originalText);
        });

        function snapPay(token) {
            @if ($isMidtransEnabled)
                snap.pay(token, {
                    onSuccess: function(result) {
                        console.log('Payment success:', result);
                        location.reload();
                    },

                    onClose: function(params) {
                        console.log('Payment closed:', params);
                        location.reload();
                    },

                    onPending: function(result) {
                        console.log('Payment pending:', result);
                        location.reload();
                    },

                    onError: function(result) {
                        console.error('Payment error:', result);
                        Swal.fire({
                            title: 'Gagal!',
                            text: 'Terjadi kesalahan saat memproses pembayaran. Silakan coba lagi.',
                            icon: 'error',
                            confirmButtonText: 'OK'
                        }).then(() => {
                            location.reload();
                        });
                    }

                });
            @else
                Swal.fire({
                    title: 'Tidak Tersedia!',
                    text: 'Pembayaran Midtrans tidak tersedia. Silakan hubungi administrator.',
                    icon: 'warning',
                    confirmButtonText: 'OK'
                });
            @endif
        }

        // Handle new payment method selection in change payment modal
        $(document).on('change', 'input[name="newPaymentMethod"]', function() {
            // Only bank transfer is available now
            $('.content-bank-new').removeClass('d-none');
        });

        // Handle change payment method confirmation
        $('#confirmChangePayment').click(function(event) {
            event.preventDefault();

            const $button = $(this);
            const originalText = $button.html();
            const newPaymentMethod = $('input[name="newPaymentMethod"]:checked').val();

            if (!newPaymentMethod) {
                Swal.fire('Pilih Metode', 'Silakan pilih metode pembayaran baru.', 'warning');
                return;
            }

            // Show loading state
            $button.prop('disabled', true).html('<i class="ki-outline ki-loading fs-4 me-2"></i>Memproses...');

            @if (!$isMidtransEnabled)
                setTimeout(function() {
                    $button.prop('disabled', false).html(originalText);
                    alert('Pembayaran Midtrans tidak tersedia. Silakan hubungi administrator.');
                }, 1000);
                return;
            @endif

            // Cancel old transaction only
            $.post("{{ route('santri.term.change-payment-method') }}", {
                    _method: 'POST',
                    _token: '{{ csrf_token() }}',
                    old_order_id: currentOrderId
                },
                function(data, status) {
                    if (data.status === 'error') {
                        $button.prop('disabled', false).html(originalText);
                        Swal.fire({
                            title: 'Gagal!',
                            text: data.msg || 'Terjadi kesalahan saat membatalkan transaksi.',
                            icon: 'error',
                            confirmButtonText: 'OK'
                        });
                        return;
                    }

                    // On success, do NOT reload. Instead, immediately create new transaction.
                    // Teruskan cancelledOrderId agar pay() bisa lookup konteks nominal dengan tepat.
                    const cancelledOrderId = currentOrderId;
                    console.log('Cancellation success, creating new transaction for:', newPaymentMethod, '| cancelled:', cancelledOrderId);
                    createNewTransaction(newPaymentMethod, $button, originalText, cancelledOrderId);

                }).fail(function(xhr) {
                $button.prop('disabled', false).html(originalText);
                let msg = 'Terjadi kesalahan saat membatalkan transaksi.';
                if (xhr.responseJSON && xhr.responseJSON.msg) msg = xhr.responseJSON.msg;

                Swal.fire({
                    title: 'Gagal!',
                    text: msg,
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
            });
        });
    </script>
    <script>
        // File upload handler
        $(document).ready(function() {
            // File input change handler with image preview
            $('#signed_pdf').on('change', function() {
                const file = this.files[0];
                const filePreview = $('#filePreview');
                const fileName = $('#fileName');
                const fileSize = $('#fileSize');
                const filePreviewTitle = $('#filePreviewTitle');
                const imagePreview = $('#imagePreview');
                const previewImage = $('#previewImage');

                if (file) {
                    // Valid file types
                    const validTypes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png',
                        'image/gif', 'image/webp'
                    ];

                    // Validate file type
                    if (!validTypes.includes(file.type)) {
                        Swal.fire({
                            title: 'Format File Tidak Valid',
                            text: 'File harus berformat PDF, JPG, PNG, GIF, atau WEBP!',
                            icon: 'error',
                            confirmButtonText: 'OK'
                        });
                        $(this).val('');
                        filePreview.hide();
                        return;
                    }

                    // Validate file size (10MB = 10 * 1024 * 1024 bytes)
                    const maxSize = 10 * 1024 * 1024;
                    if (file.size > maxSize) {
                        Swal.fire({
                            title: 'Ukuran File Terlalu Besar',
                            text: 'Ukuran file maksimal 10MB!',
                            icon: 'error',
                            confirmButtonText: 'OK'
                        });
                        $(this).val('');
                        filePreview.hide();
                        return;
                    }

                    // Show file info
                    fileName.text(file.name);
                    fileSize.text(formatFileSize(file.size));

                    // Check if file is an image
                    if (file.type.startsWith('image/')) {
                        // Show image preview
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            previewImage.attr('src', e.target.result);
                        };
                        reader.readAsDataURL(file);
                        filePreviewTitle.html(
                            '<i class="fas fa-file-image text-info"></i> File yang akan diupload:');
                        imagePreview.show();
                    } else {
                        // Show PDF icon
                        filePreviewTitle.html(
                            '<i class="fas fa-file-pdf text-danger"></i> File yang akan diupload:');
                        imagePreview.hide();
                    }

                    filePreview.show();
                } else {
                    filePreview.hide();
                }
            });

            // Form submission handler
            $('#uploadForm').on('submit', function(e) {
                e.preventDefault();

                const formData = new FormData(this);
                const uploadBtn = $('#uploadBtn');
                const uploadProgress = $('#uploadProgress');
                const progressBar = $('.progress-bar');

                // Disable submit button and show progress
                uploadBtn.prop('disabled', true).html(
                    '<i class="fas fa-spinner fa-spin"></i> Uploading...');
                uploadProgress.show();
                progressBar.css('width', '0%');

                // AJAX upload
                $.ajax({
                    url: $(this).attr('action'),
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    xhr: function() {
                        const xhr = new window.XMLHttpRequest();
                        xhr.upload.addEventListener('progress', function(e) {
                            if (e.lengthComputable) {
                                const percentComplete = (e.loaded / e.total) * 100;
                                progressBar.css('width', percentComplete + '%');
                            }
                        });
                        return xhr;
                    },
                    success: function(response) {
                        uploadBtn.prop('disabled', false).html(
                            '<i class="fas fa-upload"></i> Upload');
                        uploadProgress.hide();

                        if (response.success) {
                            Swal.fire({
                                title: 'Berhasil!',
                                text: response.message || 'File berhasil diupload!',
                                icon: 'success',
                                confirmButtonText: 'OK'
                            }).then(() => {
                                $('#uploadModal').modal('hide');
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                title: 'Error',
                                text: response.message ||
                                    'Terjadi kesalahan saat mengupload file.',
                                icon: 'error',
                                confirmButtonText: 'OK'
                            });
                        }
                    },
                    error: function(xhr) {
                        uploadBtn.prop('disabled', false).html(
                            '<i class="fas fa-upload"></i> Upload');
                        uploadProgress.hide();

                        let errorMsg =
                            'Terjadi kesalahan saat mengupload file. Silakan coba lagi.';

                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMsg = xhr.responseJSON.message;
                        } else if (xhr.responseJSON && xhr.responseJSON.msg) {
                            errorMsg = xhr.responseJSON.msg;
                        }

                        Swal.fire({
                            title: 'Error',
                            text: errorMsg,
                            icon: 'error',
                            confirmButtonText: 'OK'
                        });
                    }
                });
            });

            // Format file size helper function
            function formatFileSize(bytes) {
                if (bytes === 0) return '0 Bytes';
                const k = 1024;
                const sizes = ['Bytes', 'KB', 'MB', 'GB'];
                const i = Math.floor(Math.log(bytes) / Math.log(k));
                return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
            }
        });
    </script>
@endpush
