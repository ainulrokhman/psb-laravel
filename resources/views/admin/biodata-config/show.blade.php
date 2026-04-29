@extends('layouts.main')

@push('styles')
    <style>
        .draggable-zone tr.draggable {
            cursor: default;
            transition: opacity 0.2s;
        }

        .draggable-zone tr.draggable .draggable-handle {
            cursor: move;
        }

        .draggable-zone tr.draggable.draggable-source--is-dragging {
            opacity: 0.5;
            background-color: #f0f0f0;
        }

        .draggable-zone tr.draggable.draggable-source--placed {
            opacity: 1;
        }
    </style>
@endpush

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
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title">Konfigurasi Biodata - {{ $jenjang->jenjang }}</h3>
                        <div class="d-flex gap-2">
                            @if (!isset($adminJenjangId) || !$adminJenjangId)
                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal"
                                data-bs-target="#modal-add-step">
                                <i class="ki-outline ki-plus"></i> Tambah Step
                            </button>
                            @endif
                            <a href="{{ route('admin.biodata-config.index') }}" class="btn btn-sm btn-secondary">
                                <i class="ki-outline ki-arrow-left"></i> Kembali
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        {{-- Copy Config Section --}}
                        @if (!isset($adminJenjangId) || !$adminJenjangId)
                        <div class="mb-5">
                            <h5>Salin Konfigurasi dari Jenjang Lain</h5>
                            <form id="copy-config-form" class="d-flex gap-2">
                                @csrf
                                <select name="source_jenjang_id" class="form-select" required>
                                    <option value="">Pilih Jenjang Sumber</option>
                                    @foreach (\App\Models\Jenjang::where('id', '!=', $jenjang->id)->orderBy('jenjang')->get() as $sourceJenjang)
                                        <option value="{{ $sourceJenjang->id }}">{{ $sourceJenjang->jenjang }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-primary">
                                    <i class="ki-outline ki-copy"></i> Salin Konfigurasi
                                </button>
                            </form>
                        </div>
                        @endif

                        {{-- Steps Configuration --}}
                        <div class="mb-5">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5>Konfigurasi Step</h5>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered">
                                    <thead>
                                        <tr>
                                            <th style="width: 40px;"></th>
                                            <th>Step Slug</th>
                                            <th>Nama Step</th>
                                            <th>Kategori</th>
                                            <th>Status</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="draggable-zone" id="steps-sortable-container">
                                        @php
                                            // Group steps by category and sort by step_order (use jenjang step_order if exists)
                                            $stepsWithOrder = $steps->map(function ($step) use ($jenjangSteps) {
                                                $jenjangStep = $jenjangSteps->where('step_id', $step->id)->first();
                                                $step->display_order = $jenjangStep
                                                    ? $jenjangStep->step_order
                                                    : $step->step_order;
                                                return $step;
                                            });

                                            $santriSteps = $stepsWithOrder
                                                ->where('step_category', 'santri')
                                                ->sortBy('display_order')
                                                ->values();
                                            $waliSteps = $stepsWithOrder
                                                ->where('step_category', 'wali')
                                                ->sortBy('display_order')
                                                ->values();
                                            
                                            // Merge dan hapus duplikat berdasarkan step_id, lalu sort ulang
                                            $allSteps = $santriSteps->merge($waliSteps)
                                                ->unique('id')
                                                ->sortBy('display_order')
                                                ->values();
                                        @endphp
                                        @foreach ($allSteps as $index => $step)
                                            @php
                                                $jenjangStep = $jenjangSteps->where('step_id', $step->id)->first();
                                                $isActive = $jenjangStep
                                                    ? $jenjangStep->is_active
                                                    : ($step->is_default
                                                        ? true
                                                        : false);
                                                $stepOrder = $jenjangStep
                                                    ? $jenjangStep->step_order
                                                    : $step->step_order;
                                            @endphp
                                            <tr class="draggable" data-step-id="{{ $step->id }}"
                                                data-step-order="{{ $stepOrder }}">
                                                <td class="text-center draggable-handle" style="cursor: move;">
                                                    <i class="ki-outline ki-arrow-two-diagonals text-gray-500 fs-1"></i>
                                                </td>
                                                <td>{{ $step->step_slug }}</td>
                                                <td>{{ $step->step_name }}</td>
                                                <td>
                                                    <span
                                                        class="badge badge-{{ $step->step_category === 'santri' ? 'primary' : 'info' }}">
                                                        {{ ucfirst($step->step_category) }}
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input step-active-toggle" type="checkbox"
                                                            data-step-id="{{ $step->id }}"
                                                            {{ $isActive ? 'checked' : '' }}>
                                                    </div>
                                                </td>
                                                <td>
                                                    <button type="button" class="btn btn-sm btn-info"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#modal-fields-{{ $step->id }}">
                                                        <i class="ki-outline ki-eye"></i> Lihat Fields
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Include Modals --}}
    @include('admin.biodata-config._modals')
@endsection

@push('scripts')
    <script>
        // Pass data dari Blade ke JavaScript
        const biodataConfigData = {
            csrfToken: '{{ csrf_token() }}',
            jenjangId: {{ $jenjang->id }}
        };

        const biodataConfigRoutes = {
            storeStep: '{{ route('admin.biodata-config.store-step') }}',
            updateStep: '{{ route('admin.biodata-config.update-step', $jenjang->id) }}',
            updateStepsBatch: '{{ route('admin.biodata-config.update-steps-batch', $jenjang->id) }}',
            storeField: '{{ route('admin.biodata-config.store-field', $jenjang->id) }}',
            updateFieldsBatch: '{{ route('admin.biodata-config.update-fields-batch', $jenjang->id) }}',
            updateField: '{{ route('admin.biodata-config.update-field', $jenjang->id) }}',
            duplicateField: '{{ route('admin.biodata-config.duplicate-field', $jenjang->id) }}',
            copyConfig: '{{ route('admin.biodata-config.copy-config', $jenjang->id) }}',
            deleteField: '{{ route('admin.biodata-config.delete-field', $jenjang->id) }}',
            getFields: '{{ route('admin.biodata-config.get-fields', [$jenjang->id, ':stepId']) }}',
            uploadImage: '{{ route('admin.biodata-config.upload-image') }}'
        };
    </script>
    <script src="assets/plugins/custom/draggable/draggable.bundle.js"></script>
    <script src="{{ asset('js/admin/biodata-config-helpers.js') }}"></script>
    <script src="{{ asset('js/admin/biodata-config-draggable.js') }}"></script>
    <script src="{{ asset('js/admin/biodata-config-steps.js') }}"></script>
    <script src="{{ asset('js/admin/biodata-config-fields.js') }}"></script>
    <script src="{{ asset('js/admin/biodata-config-show.js') }}"></script>
@endpush
