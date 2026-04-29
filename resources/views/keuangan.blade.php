@extends('layouts.main')

@section('content')
    <div class="d-flex align-items-center collapsible py-3 toggle mb-0 active" data-bs-toggle="collapse" data-bs-target="#sp"
        aria-expanded="true">
        <div class="btn btn-sm btn-icon mw-20px btn-active-color-primary me-5">
            <i class="ki-outline ki-down-square toggle-on text-primary fs-1"></i>
            <i class="ki-outline ki-right-square toggle-off fs-1"></i>
        </div>
        <h3 class="text-gray-700 fw-bold cursor-pointer mb-0">
            SURAT PERNYATAAN
        </h3>
    </div>
    <div id="sp" class="fs-6 ms-1 collapse show">
        <div class="mb-4 text-gray-600 fw-semibold fs-6 ps-10">
            <ol>
                @foreach ($surat_pernyataan as $item)
                    <li class="mb-3 fs-5 fw-bold">{{ $item->name }}</li>
                @endforeach
            </ol>
        </div>
    </div>
    <div class="separator"></div>

    <div class="row my-12">
        <div class="col-md-12 pe-md-10 mb-10 mb-md-0">
            <h3 class="text-gray-800 fw-bold mb-4">
                TANYA JAWAB SEPUTAR SURAT PERNYATAAN
            </h3>
            {{-- @dd($qna) --}}

            @foreach ($qna as $item)
                <div class="m-0">
                    <div class="d-flex align-items-center collapsible py-3 toggle mb-0 collapsed" data-bs-toggle="collapse"
                        data-bs-target="#answer_{{ $item->id }}" aria-expanded="false">
                        <div class="btn btn-sm btn-icon mw-20px btn-active-color-primary me-5">
                            <i class="ki-outline ki-minus-square toggle-on text-primary fs-1"></i>
                            <i class="ki-outline ki-plus-square toggle-off fs-1"></i>
                        </div>
                        <h4 class="text-gray-700 fw-bold cursor-pointer mb-0">
                            {{ $item->question }}
                        </h4>
                    </div>
                    <div id="answer_{{ $item->id }}" class="fs-6 ms-1 collapse">
                        <div class="mb-4 text-gray-600 fw-semibold fs-6 ps-10">
                            {{ $item->answer }}
                        </div>
                    </div>
                    <div class="separator separator-dashed"></div>
                </div>
            @endforeach
        </div>
    </div>

    <!--begin::Card-->
    <div class="card shadow-sm">
        <!--begin::Card header-->
        <div class="card-header border-0">
            <div class="card-title">
                <h3 class="fw-bold text-gray-900 mb-0">Biaya Pendidikan</h3>
            </div>
        </div>
        <!--end::Card header-->
        
        <!--begin::Card body-->
        <div class="card-body">
            <!--begin::Form-->
            <form action="{{ route('santri.keuangan.index') }}" method="post">
                @csrf
                <input type="hidden" name="plan" value="{{ $user->jenis_kelamin }}">
                
                <div class="row">
                    <div class="col-lg-8">
                        <!--begin::SPP Selection-->
                        @if ($spp_options)
                            <div class="mb-6">
                                <label class="form-label fw-bold text-gray-900 mb-4">Sumbangan Pengembangan Institusi (Pilih Salah Satu)</label>
                                <div class="row g-3">
                                    
                                    @foreach ($spp_options as $index => $item)
                                        <div class="col-md-6">
                                            <div class="form-check form-check-custom form-check-solid">
                                                <input class="form-check-input" type="radio" name="spp"
                                                    id="spp_{{ $item->id }}" value="{{ $item->nominal }}"
                                                    {{ isset($keuangan) && $keuangan->spp_amount == $item->nominal ? 'checked' : (old('spp') == $item->nominal ? 'checked' : ($index == 0 ? 'checked' : '')) }} />
                                                <label class="form-check-label w-100" for="spp_{{ $item->id }}">
                                                    <div class="border border-gray-300 rounded p-4 text-center">
                                                        <div class="fw-bold fs-4 text-gray-900">
                                                            {{ 'Rp ' . number_format($item->nominal, 0, ',', '.') }}
                                                        </div>
                                                    </div>
                                                </label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                        <!--end::SPP Selection-->

                        <!--begin::Cost Breakdown-->
                        <div class="card">
                            <div class="card-header">
                                <h4 class="card-title fw-bold text-gray-900 mb-0">Rincian Biaya Daftar Ulang</h4>
                            </div>
                            <div class="card-body p-2">
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th class="text-center">No</th>
                                                <th>Uraian</th>
                                                <th class="text-end">Nominal</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($du_items as $row => $i)
                                                <tr>
                                                    <td class="text-center">{{ $row + 1 }}</td>
                                                    <td>{{ $i->biayaItem->name }}</td>
                                                    <td class="text-end">Rp {{ number_format($i->nominal, 0, ',', '.') }}</td>
                                                </tr>       
                                            @endforeach
                                            <tr class="border-top">
                                                <td colspan="2" class="fw-bold">TOTAL</td>
                                                <td class="text-end fw-bold">Rp {{ number_format($du_total, 0, ',', '.') }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>                                
                                @if($user->jenjang && $user->jenjang->jenjangKategori && str_contains($user->jenjang->jenjangKategori->kategori, 'SMP BOARDING'))
                                    <p>
                                        Uang makan 1 semester dibayarkan setiap tanggal 1 Juli dan 1 Januari Rp.4.698.000,-
                                    </p>
                                @endif
                            </div>
                        </div>
                        <!--end::Cost Breakdown-->
                    </div>

                    <div class="col-lg-4">
                        <!--begin::Infaq Section-->
                        <div class="mb-6">
                            <label class="form-label fw-bold text-gray-900 mb-4">Infaq</label>
                            <div class="alert alert-light-info mb-4">
                                <div class="fs-6 text-gray-700">
                                    Kami mengajak Bapak/Ibu Orang Tua/Wali untuk bersama-sama berkontribusi dalam membangun Yayasan Istiqomah Sambas melalui infaq sebagian rezeki yang dimiliki, sebagai upaya menghadirkan rasa aman, nyaman, serta mutu pendidikan yang unggul. Infaq ini juga diharapkan menjadi amal jariyah bagi Bapak/Ibu apabila putra/putri-nya diterima sebagai bagian dari keluarga besar Yayasan Istiqomah Sambas.
                                </div>
                            </div>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" class="form-control" 
                                       placeholder="10.000" name="infaq"
                                       value="{{ old('infaq', isset($keuangan) ? $keuangan->infaq_amount : '') }}" />
                            </div>
                        </div>
                        <!--end::Infaq Section-->

                        <!--begin::Agreement Section-->
                        <div class="mb-6">
                            <div class="form-check">
                                <input class="form-check-input" name="check" type="checkbox" id="flexCheckDefault"
                                    {{ old('check', isset($keuangan) && $keuangan->is_agreed) ? 'checked' : '' }} />
                                <label class="form-check-label text-gray-800 fs-6" for="flexCheckDefault">
                                    Dengan ini saya telah membaca dan memahami semua ketentuan di atas dan siap menerima
                                    konsekuensi yang ditetapkan di dalamnya.
                                </label>
                            </div>
                        </div>
                        <!--end::Agreement Section-->
                    </div>
                </div>

                <!--begin::Actions-->
                <div class="d-flex justify-content-end pt-6">
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <i class="ki-outline ki-check fs-2 me-2"></i>
                        Simpan Data Keuangan
                    </button>
                </div>
                <!--end::Actions-->
            </form>
            <!--end::Form-->
        </div>
        <!--end::Card body-->
    </div>
    <!--end::Card-->
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Handle form submission with SweetAlert
    $('#submitBtn').on('click', function(e) {
        e.preventDefault();
        
        // Get form data
        const form = $(this).closest('form');
        const formData = new FormData(form[0]);
        
        // Show loading state
        $(this).prop('disabled', true);
        $(this).html('<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...');
        
        // Submit form via AJAX
        $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                // Show success message
                Swal.fire({
                    title: 'Berhasil!',
                    text: 'Data keuangan berhasil disimpan.',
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
                $('#submitBtn').prop('disabled', false);
                $('#submitBtn').html('<i class="ki-outline ki-check fs-2 me-2"></i>Simpan Data Keuangan');
                
                let errorMessage = 'Terjadi kesalahan saat menyimpan data.';
                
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
    
    // Handle validation errors on page load
    @if ($errors->any())
        Swal.fire({
            title: 'Validasi Gagal!',
            html: `
                <ul class="text-start">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            `,
            icon: 'error',
            confirmButtonText: 'OK'
        });
    @endif
    
    // Show success message if session success exists
    @if (session('success'))
        Swal.fire({
            title: 'Berhasil!',
            text: '{{ session('success') }}',
            icon: 'success',
            confirmButtonText: 'OK',
            timer: 3000,
            timerProgressBar: true
        });
    @endif
    
    // Show error message if session error exists
    @if (session('error'))
        Swal.fire({
            title: 'Gagal!',
            text: '{{ session('error') }}',
            icon: 'error',
            confirmButtonText: 'OK'
        });
    @endif
});
</script>
@endpush

