@extends('layouts.main')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-12">
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title mb-4">Generate Nomor Pendaftaran</h4>
                        <p class="text-muted mb-4">
                            Fitur ini digunakan untuk generate nomor pendaftaran untuk siswa yang sudah membayar biaya
                            pendaftaran
                            tetapi belum memiliki nomor pendaftaran. Nomor akan diurutkan berdasarkan tanggal pembayaran.
                        </p>
                        <p class="text-info mb-4">
                            <strong>Format Nomor Pendaftaran:</strong> KKTTUUU<br>
                            KK = Kode Jenjang (2 digit)<br>
                            TT = Tahun Pendaftaran (2 digit terakhir)<br>
                            UUU = Urutan (3 digit)
                        </p>

                        <form action="{{ route('admin.nomor-pendaftaran.generate') }}" method="post" id="form-generate">
                            @csrf
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">
                                        Filter Jenjang (Opsional)
                                    </label>
                                    <select class="form-select" id="jenjang_id" name="jenjang_id">
                                        <option value="">Semua Jenjang</option>
                                        @foreach ($jenjangs as $jenjang)
                                            <option value="{{ $jenjang->id }}">
                                                {{ $jenjang->jenjangKategori->kategori ?? '' }} - {{ $jenjang->jenjang }}
                                                @if ($jenjang->kode)
                                                    ({{ $jenjang->kode }})
                                                @endif
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="form-text">Kosongkan untuk generate semua jenjang</div>
                                </div>
                            </div>

                            <div class="alert alert-warning">
                                <i class="ki-outline ki-information-2 fs-6 me-2"></i>
                                <strong>Perhatian:</strong> Pastikan semua data sudah benar sebelum melakukan generate.
                                Proses ini akan mengurutkan nomor pendaftaran berdasarkan tanggal pembayaran untuk setiap
                                jenjang dan tahun.
                            </div>

                            <button type="submit" class="btn btn-primary" id="btn-generate">
                                <i class="ki-outline ki-file-up me-2"></i>Generate Nomor Pendaftaran
                            </button>
                        </form>

                        <hr class="my-5">

                        <h4 class="card-title mb-4">Regenerate Nomor Pendaftaran</h4>
                        <p class="text-muted mb-4">
                            Fitur ini digunakan untuk regenerate nomor pendaftaran yang sudah ada.
                            Berguna setelah update kode jenjang. Nomor lama akan dihapus dan digenerate ulang dengan kode
                            jenjang yang baru.
                        </p>

                        <form action="{{ route('admin.nomor-pendaftaran.regenerate') }}" method="post"
                            id="form-regenerate">
                            @csrf
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">
                                        Filter Jenjang (Opsional)
                                    </label>
                                    <select class="form-select" id="jenjang_id_regenerate" name="jenjang_id">
                                        <option value="">Semua Jenjang</option>
                                        @foreach ($jenjangs as $jenjang)
                                            <option value="{{ $jenjang->id }}">
                                                {{ $jenjang->jenjangKategori->kategori ?? '' }} - {{ $jenjang->jenjang }}
                                                @if ($jenjang->kode)
                                                    ({{ $jenjang->kode }})
                                                @endif
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="form-text">Kosongkan untuk regenerate semua jenjang</div>
                                </div>
                            </div>

                            <div class="alert alert-danger">
                                <i class="ki-outline ki-information-2 fs-6 me-2"></i>
                                <strong>Peringatan:</strong> Proses ini akan menghapus nomor pendaftaran lama dan membuat
                                nomor baru.
                                Pastikan kode jenjang sudah benar sebelum melakukan regenerate.
                            </div>

                            <button type="submit" class="btn btn-warning" id="btn-regenerate">
                                <i class="ki-outline ki-arrows-circle me-2"></i>Regenerate Nomor Pendaftaran
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script type="text/javascript">
        $(document).ready(function() {
            $('#form-generate').on('submit', function(e) {
                const btn = $('#btn-generate');
                const originalText = btn.html();

                btn.prop('disabled', true);
                btn.html('<span class="spinner-border spinner-border-sm me-2"></span>Memproses...');

                // Re-enable button after 5 seconds as fallback
                setTimeout(function() {
                    btn.prop('disabled', false);
                    btn.html(originalText);
                }, 5000);
            });

            $('#form-regenerate').on('submit', function(e) {
                if (!confirm(
                        'Apakah Anda yakin ingin regenerate nomor pendaftaran? Nomor lama akan dihapus dan digenerate ulang.'
                        )) {
                    e.preventDefault();
                    return false;
                }

                const btn = $('#btn-regenerate');
                const originalText = btn.html();

                btn.prop('disabled', true);
                btn.html('<span class="spinner-border spinner-border-sm me-2"></span>Memproses...');

                // Re-enable button after 5 seconds as fallback
                setTimeout(function() {
                    btn.prop('disabled', false);
                    btn.html(originalText);
                }, 5000);
            });
        });
    </script>
@endpush
