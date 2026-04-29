@extends('layouts.main')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-12">
            <div class="card mb-5">
                <div class="card-header border-0 pt-5">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bold fs-3 mb-1">Pengaturan Poin Seleksi</span>
                        <span class="text-muted mt-1 fw-semibold fs-7">Pilih jenjang untuk mengatur parameter poin seleksi pendaftar</span>
                    </h3>
                </div>
                <div class="card-body py-3">
                    <div class="row">
                        @foreach($jenjangs as $jenjang)
                            <div class="col-md-4 mb-5">
                                <a href="{{ route('admin.seleksi-point.show', $jenjang->id) }}" class="card bg-light-primary hoverable h-100">
                                    <div class="card-body text-center d-flex flex-column justify-content-center">
                                        <i class="ki-outline ki-abstract-26 fs-3x text-primary mb-3"></i>
                                        <div class="fs-4 fw-bold text-gray-900 mb-2">Jenjang {{ $jenjang->jenjang }}</div>
                                        <span class="text-gray-500">Klik untuk mengatur poin</span>
                                    </div>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
