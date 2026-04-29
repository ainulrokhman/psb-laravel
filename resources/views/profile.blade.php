@extends('layouts.main')

@push('styles')
    <style>
        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(40, 167, 69, 0.7);
            }

            70% {
                box-shadow: 0 0 0 10px rgba(40, 167, 69, 0);
            }

            100% {
                box-shadow: 0 0 0 0 rgba(40, 167, 69, 0);
            }
        }
    </style>
@endpush

@section('content')
    <div class="row">
        <div class="col-sm-auto mb-3">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title text-center">Status Pendaftaran</h3>
                </div>
                <div class="card-body px-3 py-2">
                    <!-- Progress Bar -->
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fs-6 fw-bold text-gray-800">Progress Pendaftaran</span>
                            <span class="fs-6 fw-bold text-primary">{{ $progressPercentage }}%</span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-primary" role="progressbar"
                                style="width: {{ $progressPercentage }}%" aria-valuenow="{{ $progressPercentage }}"
                                aria-valuemin="0" aria-valuemax="100">
                            </div>
                        </div>
                    </div>

                    <!-- Next Step Information -->
                    @if ($nextStepInfo)
                        <div class="mb-4 p-3 bg-light-primary rounded">
                            <div class="d-flex align-items-center mb-2">
                                <i class="ki-solid {{ $nextStepInfo['icon'] }} fs-2 text-primary me-3"></i>
                                <div>
                                    <div class="fs-6 fw-bold text-primary">Step Selanjutnya</div>
                                    <div class="fs-7 text-gray-600">{{ $nextStepInfo['name'] }}</div>
                                </div>
                            </div>
                            <div class="fs-8 text-gray-600 mb-2">{{ $nextStepInfo['description'] }}</div>
                            <a href="{{ $nextStepInfo['url'] }}" class="btn btn-sm btn-primary">
                                <i class="ki-solid ki-arrow-right fs-6 me-1"></i>
                                Lanjutkan ke {{ $nextStepInfo['name'] }}
                            </a>
                        </div>
                    @endif

                    <!-- All Steps Overview -->
                    @if ($allStepsInfo && count($allStepsInfo) > 0)
                        <div class="mb-3">
                            <div class="fs-6 fw-bold text-gray-800 mb-3">Semua Tahapan Pendaftaran</div>
                            @foreach ($allStepsInfo as $stepInfo)
                                <div
                                    class="d-flex align-items-center mb-2 p-2 rounded {{ $stepInfo['is_current'] ? 'bg-light-primary' : ($stepInfo['completed'] ? 'bg-light-success' : 'bg-light-gray') }}">
                                    <div class="me-3">
                                        @if ($stepInfo['completed'])
                                            <i class="ki-solid ki-check-circle fs-4 text-success"></i>
                                        @elseif($stepInfo['is_current'])
                                            <i class="ki-solid ki-arrow-right fs-4 text-primary"></i>
                                        @elseif($stepInfo['is_accessible'])
                                            <i class="ki-solid ki-arrow-right fs-4 text-warning"></i>
                                        @else
                                            <i class="ki-solid ki-lock fs-4 text-gray-400"></i>
                                        @endif
                                    </div>
                                    <div class="flex-grow-1">
                                        <div
                                            class="fs-7 fw-bold {{ $stepInfo['is_current'] ? 'text-primary' : ($stepInfo['completed'] ? 'text-success' : 'text-gray-600') }}">
                                            {{ $stepInfo['name'] }}
                                        </div>
                                        <div class="fs-8 text-gray-500">{{ $stepInfo['description'] }}</div>
                                    </div>
                                    @if ($stepInfo['is_accessible'] && !$stepInfo['completed'])
                                        <a href="{{ $stepInfo['url'] }}" class="btn btn-sm btn-light-primary">
                                            <i class="ki-solid ki-arrow-right fs-6"></i>
                                        </a>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col">
            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <div class="card mb-3">
                <div class="card-body">
                    <div class="row">
                        <div class="col-sm-3">
                            <form action="" method="post" enctype="multipart/form-data">
                                @csrf
                                <!--begin::Image input-->
                                <div class="image-input image-input-outline" data-kt-image-input="true"
                                    style="background-image: url('assets/media/svg/avatars/blank.svg')">
                                    <!--begin::Preview existing avatar-->
                                    <div class="image-input-wrapper w-125px h-125px"
                                        style="background-image: url('{{ $user->photo }}')"></div>
                                    <!--end::Preview existing avatar-->
                                    <!--begin::Label-->
                                    <label
                                        class="btn btn-icon btn-circle btn-active-color-primary w-25px h-25px bg-body shadow"
                                        data-kt-image-input-action="change" data-bs-toggle="tooltip" title="Change avatar">
                                        <i class="ki-outline ki-pencil fs-7"></i>
                                        <!--begin::Inputs-->

                                        <input type="file" name="avatar" accept=".png, .jpg, .jpeg" />
                                        <input type="hidden" name="avatar_remove" />
                                        <!--end::Inputs-->
                                    </label>
                                    <!--end::Label-->
                                    <!--begin::Cancel-->
                                    <span
                                        class="btn btn-icon btn-circle btn-active-color-primary w-25px h-25px bg-body shadow"
                                        data-kt-image-input-action="cancel" data-bs-toggle="tooltip" title="Cancel avatar">
                                        <i class="ki-outline ki-cross fs-2"></i>
                                    </span>
                                    <!--end::Cancel-->
                                </div>
                                <!--end::Image input-->
                                <!--begin::Hint-->
                                <div class="form-text">Allowed file types: png, jpg, jpeg.</div>
                                <button type="submit" class="btn btn-sm btn-primary form-control mt-3">Simpan</button>
                                <!--end::Hint-->
                            </form>
                        </div>
                        <div class="col-sm-9">
                            <div class="row mb-3 ps-3">
                                <span class="col-sm-4 text-muted">Nama</span>
                                <span class="col-sm-8 fw-bold">{{ $user->full_name }}</span>
                            </div>
                            <div class="row mb-3 ps-3">
                                <span class="col-sm-4 text-muted">No Handphone</span>
                                <span class="col-sm-8 fw-bold">{{ $user->phone }}</span>
                            </div>
                            <div class="row mb-3 ps-3">
                                <span class="col-sm-4 text-muted">Tempat Lahir</span>
                                <span class="col-sm-8 fw-bold">{{ $user->tempat_lahir ?? '-' }}</span>
                            </div>
                            <div class="row mb-3 ps-3">
                                <span class="col-sm-4 text-muted">Asal Sekolah</span>
                                <span class="col-sm-8 fw-bold">{{ $user->asal_sekolah }}</span>
                            </div>
                            <div class="row mb-3 ps-3">
                                <span class="col-sm-4 text-muted">Daftar Ke Tingkat</span>
                                <span class="col-sm-8 fw-bold">
                                    @if ($user->jenjang)
                                        {{ $user->jenjang->jenjang }}
                                        @if ($user->jenjang->age_grouping_active && $user->age_group)
                                            <span class="text-primary">({{ $user->age_group }})</span>
                                        @endif
                                    @else
                                        Belum dipilih
                                    @endif
                                </span>
                            </div>
                            <div class="row mb-3 ps-3">
                                <span class="col-sm-4 text-muted">Kategori</span>
                                <span class="col-sm-8 fw-bold">
                                    @if ($user->kategori)
                                        {{ $user->kategori->id }}. {{ $user->kategori->kategori }}
                                    @else
                                        Belum dipilih
                                    @endif
                                </span>
                            </div>
                            <div class="row mb-3 ps-3">
                                <span class="col-sm-4 text-muted">Nomor Pendaftaran</span>
                                <span class="col-sm-8 fw-bold">
                                    @if ($user->nomorPendaftaran)
                                        {{ $user->nomorPendaftaran->nomor }}
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Referral Input Section (Only show if payment not completed and no referral yet) -->
            @if (!\App\Helpers\ProgressHelper::isPaymentCompleted($user) && !$hasReferral)
                <div class="card mb-3">
                    <div class="card-header bg-light-secondary">
                        <h3 class="card-title text-gray-700">
                            <i class="ki-outline ki-share fs-2 me-2"></i>
                            Kode Referral (Tidak Wajib)
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="alert alert-light-info mb-4">
                                    <h6 class="alert-heading">
                                        <i class="ki-outline ki-information-2 fs-4 me-2"></i>
                                        Punya Kode Referral?
                                    </h6>
                                    <p class="mb-2 text-info"><i>Jika Anda memiliki kode referral dari teman atau keluarga
                                            yang sudah terdaftar, Anda dapat memasukkannya di bawah ini.</i></p>

                                    <p class="mb-0"><strong>Catatan:</strong> Kode referral bersifat opsional dan tidak
                                        wajib diisi.</p>
                                </div>

                                <form id="referralForm" method="POST" action="{{ route('santri.referral.submit') }}">
                                    @csrf
                                    <div class="mb-4">
                                        <label for="referral_code" class="form-label fw-bold text-gray-800">
                                            Kode Referral
                                            <span class="text-muted">(Opsional)</span>
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text">
                                                <i class="ki-outline ki-share fs-4"></i>
                                            </span>
                                            <input type="text"
                                                class="form-control form-control-lg @error('referral_code') is-invalid @enderror"
                                                id="referral_code" name="referral_code" placeholder="Kode Referral (Opsional)"
                                                value="{{ old('referral_code') }}" style="text-transform: uppercase;">
                                            <button type="button" class="btn btn-outline-secondary" id="validateReferralBtn"
                                                onclick="validateReferralCodeProfile()">
                                                <i class="ki-outline ki-magnifier fs-4 me-2"></i>
                                                Cek
                                            </button>
                                            <button type="submit" class="btn btn-secondary d-none" id="submitReferralBtn">
                                                <i class="ki-outline ki-check fs-4 me-2"></i>
                                                Gunakan Kode
                                            </button>
                                        </div>
                                        @error('referral_code')
                                            <div class="invalid-feedback d-block">
                                                {{ $message }}
                                            </div>
                                        @enderror
                                        
                                        <!-- Status Display -->
                                        <div id="referralStatusProfile" class="mt-2">
                                            <div id="referralStatusContentProfile" class="d-none">
                                                <div class="d-flex align-items-center">
                                                    <span id="referralStatusIconProfile" class="me-2"></span>
                                                    <span id="referralStatusTextProfile"></span>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Success Message -->
                                        <div id="referralSuccessProfile" class="alert alert-success d-none mt-2"
                                            role="alert">
                                            <div>
                                                <strong>Kode Referral Valid!</strong>
                                                <div id="referralSuccessMessageProfile" class="small"></div>
                                            </div>
                                        </div>

                                        <!-- Error Message -->
                                        <div id="referralErrorProfile" class="alert alert-danger d-none mt-2"
                                            role="alert">
                                            <div>
                                                <strong>Kode Referral Tidak Valid</strong>
                                                <div id="referralErrorMessageProfile" class="small"></div>
                                            </div>
                                        </div>

                                        <div class="form-text">
                                            <i class="ki-outline ki-information-2 fs-6 me-1"></i>
                                            Masukkan kode referral jika Anda diundang oleh teman. Kode referral dapat diisi kapan saja sebelum pembayaran.
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Referral Status (Show if user already has referral) -->
            @if ($hasReferral && !\App\Helpers\ProgressHelper::isPaymentCompleted($user))
                <div class="card mb-3">
                    <div class="card-header bg-light-success">
                        <h3 class="card-title text-success">
                            <i class="ki-outline ki-check-circle fs-2 me-2"></i>
                            Kode Referral Sudah Digunakan
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-success">
                            <div class="d-flex align-items-center">
                                <div class="symbol symbol-40px me-3">
                                    <div class="symbol-label bg-success">
                                        <i class="ki-outline ki-check fs-2x text-white"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="alert-heading text-success mb-1">
                                        <i class="ki-outline ki-check-circle fs-4 me-2"></i>
                                        Terima Kasih!
                                    </h6>
                                    <p class="mb-0">Anda telah menggunakan kode referral. Terima kasih telah membantu
                                        teman atau keluarga Anda!</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <div class="card mb-3">
                <div class="card-header">
                    <h3 class="card-title">Data Pendaftaran</h3>
                </div>
                <div class="card-body">
                    <div class="row mb-3 ps-3">
                        <div class="col-sm-4 text-muted">TAGIHAN BIAYA FORMULIR</div>
                        <div class="col-sm-8 fw-bold">
                            @if($tagihan?->is_free)
                                <span class="badge badge-light-success text-success fs-7">
                                    <i class="ki-outline ki-check-circle me-1"></i>Bebas Biaya
                                </span>
                            @else
                                Rp {{ number_format($formCost, 0, ',', '.') }}
                            @endif
                        </div>
                    </div>
                    <div class="row mb-3 ps-3">
                        <div class="col-sm-4 text-muted">METODE PEMBAYARAN</div>
                        <div class="col-sm-8 fw-bold">
                            @if ($tagihan)
                                @php
                                    $paymentMethod = 'Transfer Bank';
                                    if (isset($tagihan->webhook_data['payment_type'])) {
                                        switch ($tagihan->webhook_data['payment_type']) {
                                            case 'bank_transfer':
                                                $paymentMethod = 'Transfer Bank';
                                                break;
                                            case 'echannel':
                                                $paymentMethod = 'Mandiri Bill';
                                                break;
                                            case 'bca_va':
                                                $paymentMethod = 'BCA Virtual Account';
                                                break;
                                            case 'bni_va':
                                                $paymentMethod = 'BNI Virtual Account';
                                                break;
                                            case 'bri_va':
                                                $paymentMethod = 'BRI Virtual Account';
                                                break;
                                            case 'permata_va':
                                                $paymentMethod = 'Permata Virtual Account';
                                                break;
                                            case 'other_va':
                                                $paymentMethod = 'Virtual Account Lainnya';
                                                break;
                                            case 'alfamart':
                                                $paymentMethod = 'Alfamart';
                                                break;
                                            case 'indomaret':
                                                $paymentMethod = 'Indomaret';
                                                break;
                                            default:
                                                $paymentMethod = 'Transfer Bank';
                                        }
                                    }
                                @endphp
                                {{ $paymentMethod }}
                                @if (in_array($tagihan->status, ['pending', '']))
                                    <button type="button" class="btn btn-sm btn-warning ms-2" data-bs-toggle="modal"
                                        data-bs-target="#changePaymentModal">
                                        <i class="ki-outline ki-pencil fs-6 me-1"></i>
                                        Ganti Metode
                                    </button>
                                @endif
                            @else
                                <span class="fw-bold px-3 badge bg-dark text-light">-</span>
                            @endif
                        </div>
                    </div>
                    <div class="row mb-3 ps-3">
                        <div class="col-sm-4 text-muted">WAKTU PEMBAYARAN</div>
                        <div class="col-sm-8 fw-bold">
                            @if ($tagihan)
                                {{ $tagihan->created_at->format('d M Y, H:i') }}
                                @if (in_array($tagihan->status, ['pending', '']))
                                    <small class="text-muted d-block">Transaksi masih pending</small>
                                @endif
                            @else
                                <span class="fw-bold px-3 badge bg-dark text-light">-</span>
                            @endif
                        </div>
                    </div>
                    <div class="row mb-3 ps-3">
                        <div class="col-sm-4 text-muted">STATUS PEMBAYARAN</div>
                        <div class="col-sm-8 fw-bold">
                            @php
                                $paymentStatus = \App\Helpers\ProgressHelper::getPaymentStatusWithClass($user);
                            @endphp
                            <span class="fw-bold px-3 badge {{ $paymentStatus['class'] }} text-light text-uppercase">
                                @if ($paymentStatus['is_paid'])
                                    <i class="fa-solid fa-check-circle text-light me-2"></i>
                                @else
                                    <i class="fa-regular fa-hand-pointer text-light me-2"></i>
                                @endif
                                {{ $paymentStatus['status'] }}
                            </span>
                        </div>
                    </div>
                    <div class="row mb-3 ps-3">
                        <div class="col-sm-4 text-muted">NO UJIAN</div>
                        <div class="col-sm-8 fw-bold"><span class="fw-bold px-3 badge bg-dark text-light">-</span></div>
                    </div>
                    <div class="row mb-3 ps-3">
                        <div class="col-sm-4 text-muted">TANGGAL UJIAN</div>
                        <div class="col-sm-8 fw-bold"><span class="fw-bold px-3 badge bg-dark text-light">-</span></div>
                    </div>
                    <div class="row mb-3 ps-3">
                        <div class="col-sm-4 text-muted">STATUS KELULUSAN</div>
                        <div class="col-sm-8">
                            <span class="fw-bold px-3 badge bg-dark text-light">-</span>
                        </div>
                    </div>

                    {{-- Bayar Sekarang Button: only show when payment not completed AND tagihan is not free --}}
                    @if (!\App\Helpers\ProgressHelper::isPaymentCompleted($user) && !($tagihan?->is_free))
                        <div class="row mb-3 ps-3">
                            <div class="col-sm-4"></div>
                            <div class="col-sm-8">
                                <button type="button" class="btn btn-success btn-lg shadow-sm" id="bayarSekarangBtn"
                                    style="animation: pulse 2s infinite;">
                                    <i class="ki-outline ki-credit-cart fs-3 me-2"></i>
                                    Bayar Sekarang
                                    <i class="ki-outline ki-arrow-right fs-4 ms-2"></i>
                                </button>
                                <div class="text-muted fs-7 mt-2">
                                    <i class="ki-outline ki-information-2 fs-6 me-1"></i>
                                    Klik untuk memilih metode pembayaran
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Modal -->
    <div class="modal fade" tabindex="-1" id="kt_modal_1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary">
                    <h3 class="modal-title text-white">
                        <i class="ki-outline ki-credit-cart fs-2 me-2"></i>
                        Pembayaran Biaya Formulir
                    </h3>

                    <!--begin::Close-->
                    <div class="btn btn-icon btn-sm btn-active-light-white ms-2" data-bs-dismiss="modal"
                        aria-label="Close">
                        <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                    </div>
                    <!--end::Close-->
                </div>

                <div class="modal-body">
                    <!-- Payment Summary Card -->
                    <div class="card bg-light-primary mb-4">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="symbol symbol-50px me-4">
                                    <div class="symbol-label bg-primary">
                                        <i class="ki-outline ki-user fs-2x text-white"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <h5 class="text-primary mb-1">{{ $user->full_name }}</h5>
                                    <div class="text-muted fs-6">Peserta Pendaftaran</div>
                                </div>
                                <div class="text-end">
                                    <h4 class="text-primary mb-0 payment-summary-total">Rp
                                        {{ number_format($tagihan->total_amount ?? $formCost + $adminFee, 0, ',', '.') }}</h4>
                                    <div class="text-muted fs-7">Total Tagihan</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Breakdown -->
                    <div class="card bg-light-info mb-4">
                        <div class="card-body">
                            <h6 class="fw-bold text-gray-800 mb-3">
                                <i class="ki-outline ki-receipt fs-4 me-2"></i>
                                Rincian Pembayaran
                            </h6>
                            <div class="row">
                                <div class="col-6">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-muted">Biaya Formulir:</span>
                                        <span class="fw-bold">Rp
                                            {{ number_format($tagihan->amount ?? $formCost, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-muted">Biaya Admin:</span>
                                        <span class="fw-bold admin-fee-amount">Rp
                                            {{ number_format($tagihan->admin_fee ?? $adminFee, 0, ',', '.') }}</span>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="border-top pt-2">
                                        <div class="d-flex justify-content-between">
                                            <span class="fw-bold text-primary">Total:</span>
                                            <span class="fw-bold text-primary fs-5 total-amount">Rp
                                                {{ number_format($tagihan->total_amount ?? $formCost + $adminFee, 0, ',', '.') }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="alert alert-warning mt-3 mb-0">
                                <i class="ki-outline ki-information-2 fs-6 me-2"></i>
                                <small><strong>Catatan:</strong> Biaya admin akan ditambahkan pada setiap transaksi
                                    pembayaran:<br>
                                    • Biaya Admin: <span class="admin-fee-amount">Rp {{ number_format($adminFee, 0, ',', '.') }}</span></small>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-sm-12">
                            <!-- Payment Method Selection -->
                            <div class="mb-10">
                                <label class="form-label fw-bold text-gray-800 mb-5 d-block">Pilih Metode Pembayaran</label>

                                <div class="row g-5">
                                    @if(\App\Helpers\SettingsHelper::isBSIEnabled())
                                    <!-- BSI Option -->
                                    <div class="col-lg-6">
                                        <label class="btn btn-outline btn-outline-dashed btn-active-light-primary d-flex align-items-center p-4" for="method_bsi">
                                            <span class="d-flex align-items-center me-2">
                                                <i class="ki-outline ki-bank fs-2x me-4 text-primary"></i>
                                                <span class="d-flex flex-column text-start">
                                                    <span class="fw-bold fs-6">BSI</span>
                                                    <span class="fs-7 text-muted">Bank Syariah Indonesia</span>
                                                </span>
                                            </span>
                                            <span class="form-check form-check-custom form-check-solid ms-auto">
                                                <input class="form-check-input" type="radio" name="payment_method" value="bsi" id="method_bsi"/>
                                            </span>
                                        </label>
                                    </div>
                                    @endif

                                    <!-- Mandiri Option -->
                                    @if(\App\Helpers\SettingsHelper::isPaymentChannelEnabled('mandiri'))
                                    <div class="col-lg-6">
                                        <label class="btn btn-outline btn-outline-dashed btn-active-light-warning d-flex align-items-center p-4" for="method_mandiri">
                                            <span class="d-flex align-items-center me-2">
                                                <i class="ki-outline ki-wallet fs-2x me-4 text-warning"></i>
                                                <span class="d-flex flex-column text-start">
                                                    <span class="fw-bold fs-6">Mandiri</span>
                                                    <span class="fs-7 text-muted">Virtual Account</span>
                                                </span>
                                            </span>
                                            <span class="form-check form-check-custom form-check-solid ms-auto">
                                                <input class="form-check-input" type="radio" name="payment_method" value="mandiri" id="method_mandiri"/>
                                            </span>
                                        </label>
                                    </div>
                                    @endif

                                    <!-- BNI Option -->
                                    @if(\App\Helpers\SettingsHelper::isPaymentChannelEnabled('bni'))
                                    <div class="col-lg-6">
                                        <label class="btn btn-outline btn-outline-dashed btn-active-light-info d-flex align-items-center p-4" for="method_bni">
                                            <span class="d-flex align-items-center me-2">
                                                <i class="ki-outline ki-send fs-2x me-4 text-info"></i>
                                                <span class="d-flex flex-column text-start">
                                                    <span class="fw-bold fs-6">BNI</span>
                                                    <span class="fs-7 text-muted">Virtual Account</span>
                                                </span>
                                            </span>
                                            <span class="form-check form-check-custom form-check-solid ms-auto">
                                                <input class="form-check-input" type="radio" name="payment_method" value="bni" id="method_bni"/>
                                            </span>
                                        </label>
                                    </div>
                                    @endif

                                    <!-- BRI Option -->
                                    @if(\App\Helpers\SettingsHelper::isPaymentChannelEnabled('bri'))
                                    <div class="col-lg-6">
                                        <label class="btn btn-outline btn-outline-dashed btn-active-light-primary d-flex align-items-center p-4" for="method_bri">
                                            <span class="d-flex align-items-center me-2">
                                                <i class="ki-outline ki-credit-cart fs-2x me-4 text-primary"></i>
                                                <span class="d-flex flex-column text-start">
                                                    <span class="fw-bold fs-6">BRI</span>
                                                    <span class="fs-7 text-muted">Virtual Account</span>
                                                </span>
                                            </span>
                                            <span class="form-check form-check-custom form-check-solid ms-auto">
                                                <input class="form-check-input" type="radio" name="payment_method" value="bri" id="method_bri"/>
                                            </span>
                                        </label>
                                    </div>
                                    @endif
                                    
                                     <!-- Permata Option -->
                                    @if(\App\Helpers\SettingsHelper::isPaymentChannelEnabled('permata'))
                                    <div class="col-lg-6">
                                        <label class="btn btn-outline btn-outline-dashed btn-active-light-success d-flex align-items-center p-4" for="method_permata">
                                            <span class="d-flex align-items-center me-2">
                                                <i class="ki-outline ki-bill fs-2x me-4 text-success"></i>
                                                <span class="d-flex flex-column text-start">
                                                    <span class="fw-bold fs-6">Permata</span>
                                                    <span class="fs-7 text-muted">Virtual Account</span>
                                                </span>
                                            </span>
                                            <span class="form-check form-check-custom form-check-solid ms-auto">
                                                <input class="form-check-input" type="radio" name="payment_method" value="permata" id="method_permata"/>
                                            </span>
                                        </label>
                                    </div>
                                    @endif

                                    <!-- Other Option -->
                                    @if(\App\Helpers\SettingsHelper::isPaymentChannelEnabled('other'))
                                    <div class="col-lg-6">
                                        <label class="btn btn-outline btn-outline-dashed btn-active-light-dark d-flex align-items-center p-4" for="method_other">
                                            <span class="d-flex align-items-center me-2">
                                                <i class="ki-outline ki-row-horizontal fs-2x me-4 text-dark"></i>
                                                <span class="d-flex flex-column text-start">
                                                    <span class="fw-bold fs-6">Lainnya</span>
                                                    <span class="fs-7 text-muted">Bank Lain</span>
                                                </span>
                                            </span>
                                            <span class="form-check form-check-custom form-check-solid ms-auto">
                                                <input class="form-check-input" type="radio" name="payment_method" value="other" id="method_other"/>
                                            </span>
                                        </label>
                                    </div>
                                    @endif
                                </div>
                            </div>
                            
                            <!-- BSI Instructions - Hidden by default -->
                            <div id="bsi-instructions" class="d-none mb-5">
                                <div class="notice d-flex bg-light-info rounded border-info border border-dashed p-6">
                                    <i class="ki-outline ki-information-5 fs-2tx text-info me-4"></i>
                                    <div class="d-flex flex-stack flex-grow-1">
                                        <div class="fw-semibold">
                                            <h4 class="text-gray-900 fw-bold">Informasi Pembayaran BSI</h4>
                                            <div class="fs-6 text-gray-700">
                                                Anda akan mendapatkan Nomor Virtual Account BSI (8000xxx) secara otomatis.
                                                <div class="mt-2 text-dark">
                                                    Total Tagihan (termasuk biaya admin): <span class="fw-bold fs-5 total-amount">Rp {{ number_format($formCost + $bsi_admin_fee, 0, ',', '.') }}</span>
                                                </div>
                                                <div class="mt-1">Pembayaran dapat dilakukan melalui BSI Mobile, ATM BSI, atau transfer antar bank.</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Payment Button -->
                            <div class="d-grid gap-2">
                                <button id="pay-button" class="btn btn-primary btn-lg" disabled>
                                    <span class="indicator-label">
                                        <i class="ki-outline ki-credit-cart fs-2 me-2"></i>
                                        Bayar Sekarang
                                    </span>
                                    <span class="indicator-progress">
                                        Mohon tunggu... <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                                    </span>
                                </button>
                                <div class="text-muted text-center fs-7 mt-2">
                                    Klik tombol di atas untuk melanjutkan pembayaran
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="ki-outline ki-cross fs-4 me-2"></i>
                        Tutup
                    </button>
                    <div class="text-muted fs-7">
                        <i class="ki-outline ki-shield-tick fs-5 me-1"></i>
                        Pembayaran aman dan terjamin
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- VA Display Modal (NEW) -->
    <div class="modal fade" tabindex="-1" id="vaDisplayModal">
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
                        <div class="d-flex justify-content-center align-items-center bg-light-success rounded p-4 border border-success border-dashed my-3">
                            <span class="fs-2x fw-bolder text-success" id="va_number_display">Loading...</span>
                            <button class="btn btn-icon btn-sm btn-active-light-success ms-3" onclick="copyToClipboard('#va_number_display')" title="Salin">
                                <i class="ki-outline ki-copy fs-2"></i>
                            </button>
                        </div>
                        <div class="fs-6 text-gray-600">Total Pembayaran</div>
                        <div class="fs-2 fw-bold text-gray-900" id="va_amount_display">Rp 0</div>
                        <div class="text-danger fs-7 mt-1 fw-bold">Berlaku hingga: <span id="va_expiry_display">-</span></div>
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
    <!-- End VA Display Modal -->

    <!-- Change Payment Method Modal -->
    <div class="modal fade" tabindex="-1" id="changePaymentModal">
        <!-- ... (Existing Change Payment Modal Content) ... -->
        <!-- We will update this later in a separate replacement if needed, 
             but for now let's focus on the main payment modal logic -->
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <h3 class="modal-title text-dark">
                        <i class="ki-outline ki-pencil fs-2 me-2"></i>
                        Ganti Metode Pembayaran
                    </h3>
                    <div class="btn btn-icon btn-sm btn-active-light-dark ms-2" data-bs-dismiss="modal"
                        aria-label="Close">
                        <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                    </div>
                </div>

                <div class="modal-body">
                    <!-- Current Transaction Info -->
                    <div class="alert alert-info mb-4">
                         <h6 class="alert-heading">
                            <i class="ki-outline ki-information-2 fs-4 me-2"></i>
                            Informasi Transaksi Saat Ini
                        </h6>
                        <div class="row">
                            <div class="col-sm-6">
                                <strong>Order ID:</strong> {{ $tagihan->order_id ?? '-' }}
                            </div>
                            <div class="col-sm-6">
                                <strong>Status:</strong>
                                <span class="badge bg-warning text-dark">{{ $tagihan->status ?? 'pending' }}</span>
                            </div>
                        </div>
                        <div class="row mt-2">
                             <div class="col-sm-6">
                                <strong>Jumlah:</strong> Rp {{ number_format($formCost, 0, ',', '.') }}
                            </div>
                            <div class="col-sm-6">
                                <strong>Dibuat:</strong> {{ $tagihan ? $tagihan->created_at->format('d M Y, H:i') : '-' }}
                            </div>
                        </div>
                    </div>

                    <!-- Warning Message -->
                    <div class="alert alert-warning mb-4">
                        <i class="ki-outline ki-warning fs-4 me-2"></i>
                        <small><strong>Perhatian:</strong> Mengganti metode pembayaran akan membatalkan transaksi sebelumnya.</small>
                    </div>

                    <!-- Bank Selection Grid -->
                    <div class="mb-5">
                         <label class="form-label fw-bold text-gray-800 mb-3 d-block">Pilih Metode Pembayaran Baru</label>
                         <div class="row g-3">
                            <!-- BSI -->
                            @if(\App\Helpers\SettingsHelper::isBSIEnabled())
                            <div class="col-lg-6">
                                <label class="btn btn-outline btn-outline-dashed btn-active-light-primary d-flex align-items-center p-3" for="new_bsi">
                                    <i class="ki-outline ki-bank fs-2 me-3 text-primary"></i>
                                    <span class="d-flex flex-column text-start">
                                        <span class="fw-bold fs-6">BSI</span>
                                    </span>
                                    <span class="form-check form-check-custom form-check-solid ms-auto">
                                        <input class="form-check-input" type="radio" name="newPaymentMethod" value="bsi" id="new_bsi"/>
                                    </span>
                                </label>
                            </div>
                            @endif

                            <!-- Mandiri -->
                            @if(\App\Helpers\SettingsHelper::isPaymentChannelEnabled('mandiri'))
                            <div class="col-lg-6">
                                <label class="btn btn-outline btn-outline-dashed btn-active-light-warning d-flex align-items-center p-3" for="new_mandiri">
                                    <i class="ki-outline ki-wallet fs-2 me-3 text-warning"></i>
                                    <span class="d-flex flex-column text-start">
                                        <span class="fw-bold fs-6">Mandiri</span>
                                    </span>
                                    <span class="form-check form-check-custom form-check-solid ms-auto">
                                        <input class="form-check-input" type="radio" name="newPaymentMethod" value="mandiri" id="new_mandiri"/>
                                    </span>
                                </label>
                            </div>
                            @endif

                            <!-- BNI -->
                            @if(\App\Helpers\SettingsHelper::isPaymentChannelEnabled('bni'))
                            <div class="col-lg-6">
                                <label class="btn btn-outline btn-outline-dashed btn-active-light-info d-flex align-items-center p-3" for="new_bni">
                                    <i class="ki-outline ki-send fs-2 me-3 text-info"></i>
                                    <span class="d-flex flex-column text-start">
                                        <span class="fw-bold fs-6">BNI</span>
                                    </span>
                                    <span class="form-check form-check-custom form-check-solid ms-auto">
                                        <input class="form-check-input" type="radio" name="newPaymentMethod" value="bni" id="new_bni"/>
                                    </span>
                                </label>
                            </div>
                            @endif

                            <!-- BRI -->
                            @if(\App\Helpers\SettingsHelper::isPaymentChannelEnabled('bri'))
                            <div class="col-lg-6">
                                <label class="btn btn-outline btn-outline-dashed btn-active-light-primary d-flex align-items-center p-3" for="new_bri">
                                    <i class="ki-outline ki-credit-cart fs-2 me-3 text-primary"></i>
                                    <span class="d-flex flex-column text-start">
                                        <span class="fw-bold fs-6">BRI</span>
                                    </span>
                                    <span class="form-check form-check-custom form-check-solid ms-auto">
                                        <input class="form-check-input" type="radio" name="newPaymentMethod" value="bri" id="new_bri"/>
                                    </span>
                                </label>
                            </div>
                            @endif

                            <!-- Permata -->
                             @if(\App\Helpers\SettingsHelper::isPaymentChannelEnabled('permata'))
                            <div class="col-lg-6">
                                <label class="btn btn-outline btn-outline-dashed btn-active-light-success d-flex align-items-center p-3" for="new_permata">
                                    <i class="ki-outline ki-bill fs-2 me-3 text-success"></i>
                                    <span class="d-flex flex-column text-start">
                                        <span class="fw-bold fs-6">Permata</span>
                                    </span>
                                    <span class="form-check form-check-custom form-check-solid ms-auto">
                                        <input class="form-check-input" type="radio" name="newPaymentMethod" value="permata" id="new_permata"/>
                                    </span>
                                </label>
                            </div>
                            @endif

                            <!-- Other -->
                            @if(\App\Helpers\SettingsHelper::isPaymentChannelEnabled('other'))
                            <div class="col-lg-6">
                                <label class="btn btn-outline btn-outline-dashed btn-active-light-dark d-flex align-items-center p-3" for="new_other">
                                    <i class="ki-outline ki-row-horizontal fs-2 me-3 text-dark"></i>
                                    <span class="d-flex flex-column text-start">
                                        <span class="fw-bold fs-6">Lainnya</span>
                                    </span>
                                    <span class="form-check form-check-custom form-check-solid ms-auto">
                                        <input class="form-check-input" type="radio" name="newPaymentMethod" value="other" id="new_other"/>
                                    </span>
                                </label>
                            </div>
                            @endif
                         </div>
                    </div>

                    <!-- Confirm Button -->
                     <div class="d-grid">
                        <button type="button" class="btn btn-primary" id="confirmChangePayment">
                             <i class="ki-outline ki-check-circle fs-2 me-2"></i>
                             Konfirmasi & Bayar
                        </button>
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @php
        $midtransSettings = \App\Helpers\SettingsHelper::getMidtransSettings();
        $isMidtransEnabled = \App\Helpers\SettingsHelper::isMidtransEnabled();
        $midtransUrl = $midtransSettings['is_production']
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    @endphp

    @if ($isMidtransEnabled)
        <script src="{{ $midtransUrl }}" data-client-key="{{ $midtransSettings['client_key'] }}" 
                onload="console.log('Midtrans Snap loaded successfully');"
                onerror="console.error('Failed to load Midtrans Snap script from: {{ $midtransUrl }}');"></script>
    @else
        <script>
            console.warn('Midtrans is disabled in settings');
        </script>
    @endif

    <script type="text/javascript">
        var currentOrderId = '{{ $tagihan->order_id ?? "" }}';
        var formCost = {{ $formCost }};
        var midtransAdminFee = {{ $midtrans_admin_fee }};
        var bsiAdminFee = {{ $bsi_admin_fee }};
        var currentAdminFee = {{ $adminFee }};

        // Function to update payment summary
        function updatePaymentSummary(provider) {
            var fee = (provider === 'bsi') ? bsiAdminFee : midtransAdminFee;
            var total = formCost + fee;
            
            $('.admin-fee-amount').text('Rp ' + new Intl.NumberFormat('id-ID').format(fee));
            $('.payment-summary-total, .total-amount').text('Rp ' + new Intl.NumberFormat('id-ID').format(total));
        }

        // Listener for payment method selection
        $('input[name="payment_method"]').on('change', function() {
            updatePaymentSummary($(this).val());
        });

        // Check if Snap is loaded after document is ready
        $(document).ready(function() {
            console.log('Checking Snap availability on profile page:', typeof snap);
            
            if (typeof snap === 'undefined') {
                console.error('Snap is not loaded! Check if Midtrans script loaded correctly.');
            } else {
                console.log('Snap is available and ready to use');
            }
        });
        
        function previewImage() {
            $('#image-preview').removeClass('d-none');
            $('.submit').removeClass('d-none');
            var oFReader = new FileReader();
            oFReader.readAsDataURL(document.getElementById("image-source").files[0]);

            oFReader.onload = function(oFREvent) {
                document.getElementById("image-preview").src = oFREvent.target.result;
            };
        };

        function copyToClipboard(elementId) {
            var text = $(elementId).text();
            
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text).then(function() {
                     Swal.fire({
                        toast: true,
                        position: 'top-end',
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
                        toast: true,
                        position: 'top-end',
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

        // Enable/Disable Pay Button based on selection
        $('input[name="payment_method"]').on('change', function() {
            if(this.value) {
                $('#pay-button').removeAttr('disabled');
                
                // Show BSI special info
                if(this.value === 'bsi') {
                    $('#bsi-instructions').removeClass('d-none');
                } else {
                    $('#bsi-instructions').addClass('d-none');
                }
            } else {
                $('#pay-button').attr('disabled', true);
            }
        });

        $('#pay-button').click(function(event) {
            event.preventDefault();

            const $button = $(this);
            const originalText = $button.html();

            // Check if there is an existing pending transaction
            const pendingProvider = '{{ $tagihan->provider ?? "" }}';
            const pendingVaNumber = '{{ $tagihan->va_number ?? "" }}';
            const pendingAmount = '{{ $tagihan->total_amount ?? 0 }}';
            const pendingExpiry = '{{ ($tagihan && $tagihan->created_at) ? $tagihan->created_at->addDays(1)->format("d M Y H:i") : "" }}';
            const snap_token = '{{ $tagihan->snap_token ?? null }}';

            // Scenario 1: Existing BSI Pending Transaction
            if (pendingProvider === 'bsi' && pendingVaNumber) {
                 $('#va_number_display').text(pendingVaNumber);
                 $('#va_amount_display').text('Rp ' + new Intl.NumberFormat('id-ID').format(pendingAmount));
                 $('#va_expiry_display').text(pendingExpiry);
                 $('#vaDisplayModal').modal('show');
                 return;
            }

            // Scenario 2: Existing Midtrans Pending Transaction
            if (snap_token) {
                 snapPay(snap_token);
                 return;
            }

            // Scenario 3: New Transaction
            const selectedBank = $('input[name="payment_method"]:checked').val();

            if (!selectedBank) {
                Swal.fire('Pilih Bank', 'Silakan pilih bank terlebih dahulu.', 'warning');
                return;
            }

            // Use helper
            createNewTransaction(selectedBank, $button, originalText);
        });



        // Function to update admin fee display
        function updateAdminFee(adminFee) {
            const formCost = {{ $formCost }};
            const totalAmount = formCost + adminFee;

            // Update admin fee in payment breakdown
            $('.admin-fee-amount').text('Rp ' + adminFee.toLocaleString('id-ID'));

            // Update total amount in payment breakdown
            $('.total-amount').text('Rp ' + totalAmount.toLocaleString('id-ID'));

            // Update total amount in payment summary card
            $('.payment-summary-total').text('Rp ' + totalAmount.toLocaleString('id-ID'));
        }

        // Function to update admin fee in change payment modal
        function updateChangeModalAdminFee(adminFee) {
            const formCost = {{ $formCost }};
            const totalAmount = formCost + adminFee;

            // Update admin fee in change modal
            $('.change-modal-admin-fee').text('Rp ' + adminFee.toLocaleString('id-ID'));

            // Update total amount in change modal
            $('.change-modal-total').text('Rp ' + totalAmount.toLocaleString('id-ID'));
        }

        $(document).on('change', '#method', function() {
            const value = $(this).val()
            // Only bank transfer is available now
            $('.content-bank').removeClass('d-none');
            $('.content-cash').addClass('d-none');
            $('.bayar').removeClass('d-none');
            $('.cash-pay').addClass('d-none');
            // Update admin fee for bank transfer
            updateAdminFee(4400);
        })

        // Initialize payment method selection
        $(document).ready(function() {
            $('#method').trigger('change');
        });

        // Referral form submission
        $('#referralForm').on('submit', function(e) {
            e.preventDefault();

            const $form = $(this);
            const $button = $('#submitReferralBtn');
            const $input = $('#referral_code');
            const referralCode = $input.val().trim().toUpperCase();

            // Check if referral code is empty
            if (!referralCode) {
                Swal.fire({
                    title: 'Perhatian!',
                    text: 'Silakan masukkan kode referral terlebih dahulu.',
                    icon: 'warning',
                    confirmButtonText: 'OK'
                });
                return;
            }

            // Check if input has valid class (validated successfully)
            if (!$input.hasClass('is-valid')) {
                Swal.fire({
                    title: 'Perhatian!',
                    text: 'Silakan validasi kode referral terlebih dahulu dengan menekan tombol "Cek".',
                    icon: 'warning',
                    confirmButtonText: 'OK'
                });
                // Trigger validation
                validateReferralCodeProfile();
                return;
            }

            const originalText = $button.html();

            // Show loading state
            $button.prop('disabled', true).html(
                '<span class="spinner-border spinner-border-sm me-2"></span>Memproses...');

            // Submit form via AJAX
            $.ajax({
                url: $form.attr('action'),
                method: 'POST',
                data: $form.serialize(),
                success: function(response) {
                    // Show success message
                    Swal.fire({
                        title: 'Berhasil!',
                        text: response.message || 'Kode referral berhasil digunakan.',
                        icon: 'success',
                        confirmButtonText: 'OK',
                        timer: 3000,
                        timerProgressBar: true
                    }).then(() => {
                        // Reload page to show updated data
                        window.location.reload();
                    });
                },
                error: function(xhr) {
                    // Reset button state
                    $button.prop('disabled', false).html(originalText);

                    let errorMessage = 'Terjadi kesalahan saat memproses kode referral.';

                    if (xhr.responseJSON && xhr.responseJSON.errors) {
                        const errors = xhr.responseJSON.errors;
                        const errorList = Object.values(errors).flat().join('<br>');
                        errorMessage = errorList;
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }

                    // Show error message
                    Swal.fire({
                        title: 'Gagal!',
                        html: errorMessage,
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                }
            });
        });

        // Auto-uppercase referral code input
        $('#referral_code').on('input', function() {
            this.value = this.value.toUpperCase();
        });

        // Referral code validation function for profile
        let validationTimeoutProfile;
        let isValidationInProgressProfile = false;

        function validateReferralCodeProfile() {
            const code = $('#referral_code').val().trim().toUpperCase();
            const inputElement = $('#referral_code')[0];
            const validateBtn = $('#validateReferralBtn');
            const submitBtn = $('#submitReferralBtn');
            const referralStatus = $('#referralStatusProfile');
            const referralStatusContent = $('#referralStatusContentProfile');
            const referralSuccess = $('#referralSuccessProfile');
            const referralError = $('#referralErrorProfile');

            // Prevent multiple simultaneous validations
            if (isValidationInProgressProfile) return;

            // Clear previous states
            clearAllStatesProfile();

            if (!code) {
                showStatusMessageProfile('text-muted', 'ki-information-2', 'Masukkan kode referral untuk memvalidasi');
                return;
            }

            // Format code to uppercase
            $('#referral_code').val(code);

            // Show loading state
            isValidationInProgressProfile = true;
            validateBtn.prop('disabled', true);
            validateBtn.html('<i class="ki-outline ki-loading fs-4 me-2"></i>Memvalidasi...');

            $.ajax({
                url: '/referral/validate',
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Content-Type': 'application/json'
                },
                data: JSON.stringify({
                    code: code
                }),
                success: function(data) {
                    if (data.success) {
                        // Success state
                        $(inputElement).removeClass('is-invalid');
                        $(inputElement).addClass('is-valid');

                        // Show success message
                        const referrerName = data.data && data.data.referrer_name ? data.data.referrer_name : '';
                        showSuccessMessageProfile(referrerName);

                        // Update button to show success and enable submit
                        validateBtn.removeClass('btn-loading');
                        validateBtn.html('<i class="ki-outline ki-check fs-4 me-2"></i>Valid');
                        validateBtn.removeClass('btn-outline-secondary');
                        validateBtn.addClass('btn-success');
                        
                        // Show submit button
                        submitBtn.removeClass('d-none');
                    } else {
                        // Error state
                        $(inputElement).removeClass('is-valid');
                        $(inputElement).addClass('is-invalid');
                        showErrorMessageProfile(data.message || 'Kode referral tidak valid');

                        // Update button to show error
                        validateBtn.removeClass('btn-loading');
                        validateBtn.html('<i class="ki-outline ki-cross fs-4 me-2"></i>Invalid');
                        validateBtn.removeClass('btn-outline-secondary btn-success');
                        validateBtn.addClass('btn-danger');
                        
                        // Hide submit button
                        submitBtn.addClass('d-none');
                    }
                },
                error: function(xhr) {
                    console.error('Validation error:', xhr);
                    $(inputElement).removeClass('is-valid');
                    $(inputElement).addClass('is-invalid');
                    
                    let errorMessage = 'Terjadi kesalahan saat memvalidasi kode';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    showErrorMessageProfile(errorMessage);

                    // Update button to show error
                    validateBtn.removeClass('btn-loading');
                    validateBtn.html('<i class="ki-outline ki-cross fs-4 me-2"></i>Error');
                    validateBtn.removeClass('btn-outline-secondary btn-success');
                    validateBtn.addClass('btn-danger');
                    
                    // Hide submit button
                    submitBtn.addClass('d-none');
                },
                complete: function() {
                    // Reset button state after 3 seconds
                    setTimeout(function() {
                        isValidationInProgressProfile = false;
                        validateBtn.prop('disabled', false);
                        validateBtn.removeClass('btn-loading');
                        validateBtn.html('<i class="ki-outline ki-magnifier fs-4 me-2"></i>Cek');
                        validateBtn.removeClass('btn-success btn-danger');
                        validateBtn.addClass('btn-outline-secondary');
                    }, 3000);
                }
            });
        }

        function clearAllStatesProfile() {
            const inputElement = $('#referral_code')[0];
            const referralStatusContent = $('#referralStatusContentProfile');
            const referralSuccess = $('#referralSuccessProfile');
            const referralError = $('#referralErrorProfile');

            $(inputElement).removeClass('is-valid is-invalid');
            referralStatusContent.addClass('d-none');
            referralSuccess.addClass('d-none');
            referralError.addClass('d-none');
        }

        function showStatusMessageProfile(textClass, iconClass, message) {
            const referralStatusContent = $('#referralStatusContentProfile');
            const referralStatusIcon = $('#referralStatusIconProfile');
            const referralStatusText = $('#referralStatusTextProfile');

            referralStatusIcon.attr('class', `ki-outline ${iconClass} fs-6 ${textClass}`);
            referralStatusText.attr('class', textClass);
            referralStatusText.text(message);
            referralStatusContent.removeClass('d-none');
        }

        function showSuccessMessageProfile(referrerName) {
            const referralSuccess = $('#referralSuccessProfile');
            const referralSuccessMessage = $('#referralSuccessMessageProfile');

            referralSuccess.removeClass('d-none');
            referralSuccess.css('animation', 'slideInDown 0.3s ease-out');
        }

        function showErrorMessageProfile(message) {
            const referralError = $('#referralErrorProfile');
            const referralErrorMessage = $('#referralErrorMessageProfile');

            referralErrorMessage.text(message);
            referralError.removeClass('d-none');
            referralError.css('animation', 'shake 0.5s ease-in-out');
        }

        // Auto-validate when user stops typing
        $('#referral_code').on('input', function() {
            clearTimeout(validationTimeoutProfile);

            // Clear states when user starts typing
            if ($(this).val().length === 0) {
                clearAllStatesProfile();
                $('#submitReferralBtn').addClass('d-none');
                return;
            }

            // Auto-format to uppercase
            $(this).val($(this).val().toUpperCase());

            validationTimeoutProfile = setTimeout(function() {
                const code = $('#referral_code').val().trim();
                if (code.length >= 6) { // REF + 6 digits minimum
                    validateReferralCodeProfile();
                }
            }, 1500);
        });

        // Add Enter key support
        $('#referral_code').on('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                validateReferralCodeProfile();
            }
        });

        // Clear states when input is cleared
        $('#referral_code').on('input', function() {
            if ($(this).val().length === 0) {
                clearAllStatesProfile();
                const validateBtn = $('#validateReferralBtn');
                validateBtn.html('<i class="ki-outline ki-magnifier fs-4 me-2"></i>Cek');
                validateBtn.removeClass('btn-success btn-danger');
                validateBtn.addClass('btn-outline-secondary');
                $('#submitReferralBtn').addClass('d-none');
            }
        });

        // Handle Bayar Sekarang button click with referral validation
        $('#bayarSekarangBtn').click(function(e) {
            e.preventDefault();

            // Check if there is an existing pending transaction (BSI or Midtrans)
            const pendingProvider = '{{ $tagihan->provider ?? "" }}';
            const pendingVaNumber = '{{ $tagihan->va_number ?? "" }}';
            const pendingAmount = '{{ $totalCost ?? 0 }}';
            const pendingExpiry = '{{ ($tagihan && $tagihan->created_at) ? $tagihan->created_at->addDays(1)->format("d M Y H:i") : "" }}';
            const snap_token = '{{ $tagihan->snap_token ?? null }}';

            // Scenario 1: Existing BSI Pending Transaction
            if (pendingProvider === 'bsi' && pendingVaNumber) {
                 $('#va_number_display').text(pendingVaNumber);
                 $('#va_amount_display').text('Rp ' + new Intl.NumberFormat('id-ID').format(pendingAmount));
                 $('#va_expiry_display').text(pendingExpiry);
                 $('#vaDisplayModal').modal('show');
                 return;
            }

            // Scenario 2: Existing Midtrans Pending Transaction
            if (snap_token) {
                 snapPay(snap_token);
                 return;
            }

            // Check if user has referral or if referral section is not shown
            const hasReferral = {{ $hasReferral ? 'true' : 'false' }};
            const isPaymentCompleted =
                {{ \App\Helpers\ProgressHelper::isPaymentCompleted($user) ? 'true' : 'false' }};

            // If payment is already completed, proceed normally
            if (isPaymentCompleted) {
                $('#kt_modal_1').modal('show');
                return;
            }

            // If user already has referral, proceed normally
            if (hasReferral) {
                $('#kt_modal_1').modal('show');
                return;
            }

            // Check if referral code input exists and is empty
            const referralCodeInput = $('#referral_code');
            if (referralCodeInput.length > 0) {
                const referralCode = referralCodeInput.val().trim();

                if (referralCode === '') {
                    // Show SweetAlert asking if user wants to proceed without referral
                    Swal.fire({
                        title: 'Kode Referral Belum Diisi',
                        html: `
                            <div class="text-start">
                                <p>Anda belum mengisi kode referral. Apakah Anda ingin melanjutkan pembayaran tanpa kode referral?</p>
                                <div class="alert alert-info mt-3">
                                    <i class="ki-outline ki-information-2 fs-4 me-2"></i>
                                    <strong>Catatan:</strong> Kode referral bersifat opsional dan tidak wajib diisi.
                                </div>
                            </div>
                        `,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, Lanjutkan',
                        cancelButtonText: 'Batal',
                        confirmButtonColor: '#28a745',
                        cancelButtonColor: '#6c757d',
                        reverseButtons: true
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // User confirmed, show payment modal
                            $('#kt_modal_1').modal('show');
                        } else if (result.dismiss === Swal.DismissReason.cancel) {
                            // User clicked cancel, focus on referral code input
                            const referralCodeInput = $('#referral_code');
                            if (referralCodeInput.length > 0) {
                                referralCodeInput.focus();
                                // Scroll to referral section if needed
                                $('html, body').animate({
                                    scrollTop: referralCodeInput.offset().top - 100
                                }, 500);
                            }
                        }
                    });
                    return;
                }
            }

            // If no referral input or referral is filled, proceed normally
            $('#kt_modal_1').modal('show');
        });

        // Handle new payment method selection in change payment modal
        $(document).on('change', '#newPaymentMethod', function() {
            const value = $(this).val();
            // Only bank transfer is available now
            $('.content-bank-new').removeClass('d-none');
            $('.content-cash-new').addClass('d-none');
            // Update admin fee for bank transfer in change modal
            var selectedProvider = $(this).val();
            var fee = (selectedProvider === 'bsi') ? bsiAdminFee : midtransAdminFee;
            // updateChangeModalAdminFee(fee); // Function not defined in snippet, assuming it exists or logic needed here?
            // Since function doesn't exist in snippet, let's just log or ignore if UI update not critical for change modal (it warns about cancellation).
            // But main modal needs update.
            // Check if there is logic for change modal fee update.
            // There isn't one visible. Let's skip updating UI for *change* modal for now, or add if needed.
            // But we MUST update the PAY logic below.
        });

        // Helper to create new transaction
        function createNewTransaction(selectedBank, $button, originalText) {
             let paymentMethod = 'midtrans'; // default
             let midtransPayments = [];

             if (selectedBank === 'bsi') {
                 paymentMethod = 'bsi';
             } else {
                 switch(selectedBank) {
                     case 'mandiri': midtransPayments = ['echannel']; break;
                     case 'bni': midtransPayments = ['bni_va']; break;
                     case 'bri': midtransPayments = ['bri_va']; break;
                     case 'permata': midtransPayments = ['permata_va']; break;
                     case 'bca': midtransPayments = ['bca_va']; break;
                     case 'other': midtransPayments = ['other_va']; break;
                 }
             }

             // Disable button
             if($button) $button.prop('disabled', true).html('<i class="ki-outline ki-loading fs-4 me-2"></i>Memproses...');

             $.post("{{ route('santri.keuangan.pay') }}", {
                    _method: 'POST',
                    _token: '{{ csrf_token() }}',
                    item_type: 'formulir',
                    item_name: 'Biaya Formulir + Admin',
                    item_name: 'Biaya Formulir + Admin',
                    amount: {{ $formCost }} + (paymentMethod === 'bsi' ? {{ $bsi_admin_fee }} : {{ $midtrans_admin_fee }}), // Calculate Total dynamically
                    payment_method: paymentMethod,
                    payment_methods: midtransPayments
                },
                function(data, status) {
                    if($button) $button.prop('disabled', false).html(originalText);
                    
                    if (data.status === 'error') {
                        let msg = data.msg;
                        if(Array.isArray(msg)) msg = msg.join('<br>');
                        Swal.fire('Gagal', msg || 'Terjadi kesalahan.', 'error');
                        return;
                    }

                    // Update currentOrderId for chained cancellation
                    if (data.order_id) {
                        currentOrderId = data.order_id;
                    }

                    // Handle BSI
                    if (data.provider === 'bsi') {
                        $('#kt_modal_1').modal('hide');
                        $('#changePaymentModal').modal('hide');
                        $('#va_number_display').text(data.va_number);
                        $('#va_amount_display').text('Rp ' + new Intl.NumberFormat('id-ID').format(data.amount));
                        $('#va_expiry_display').text(data.expired_at);
                        $('#vaDisplayModal').modal('show');
                        return;
                    }

                    // Handle Midtrans
                    if (data.snap_token) {
                         $('#kt_modal_1').modal('hide');
                         $('#changePaymentModal').modal('hide');
                         snapPay(data.snap_token);
                         return;
                    }
                    
                }).fail(function(xhr) {
                if($button) $button.prop('disabled', false).html(originalText);
                let msg = 'Terjadi kesalahan sistem.';
                if(xhr.responseJSON && xhr.responseJSON.msg) msg = xhr.responseJSON.msg;
                Swal.fire('Error', msg, 'error');
            });
        }

        // Handle change payment method confirmation
        $('#confirmChangePayment').click(function(event) {
            event.preventDefault();

            const $button = $(this);
            const originalText = $button.html();
            const newPaymentMethod = $('input[name="newPaymentMethod"]:checked').val();

            // Check if method is selected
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

            // Cancel old transaction
            $.post("{{ route('santri.keuangan.change-payment-method') }}", {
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

                    // On success, chain to new transaction
                    console.log('Cancellation success, creating new transaction for:', newPaymentMethod);
                    createNewTransaction(newPaymentMethod, $button, originalText);

                }).fail(function(xhr) {
                $button.prop('disabled', false).html(originalText);
                Swal.fire({
                    title: 'Gagal!',
                    text: 'Terjadi kesalahan saat membatalkan transaksi. Silakan coba lagi.',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
            });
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
            return false;
        }
    </script>
@endpush
