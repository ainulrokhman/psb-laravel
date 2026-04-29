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
                        <h3 class="card-title">Konfigurasi Profile - {{ $jenjang->jenjang }}</h3>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal"
                                data-bs-target="#modal-add-step">
                                <i class="ki-outline ki-plus"></i> Tambah Step
                            </button>
                            <a href="{{ route('admin.profile-config.index') }}" class="btn btn-sm btn-secondary">
                                <i class="ki-outline ki-arrow-left"></i> Kembali
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        {{-- Copy Config Section --}}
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

                                            // Sort semua steps berdasarkan display_order
                                            $allSteps = $stepsWithOrder->sortBy('display_order')->values();
                                        @endphp
                                        @forelse ($allSteps as $index => $step)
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
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input step-active-toggle" type="checkbox"
                                                            data-step-id="{{ $step->id }}"
                                                            {{ $isActive ? 'checked' : '' }}>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="d-flex gap-2">
                                                        <button type="button" class="btn btn-sm btn-info"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#modal-fields-{{ $step->id }}">
                                                            <i class="ki-outline ki-eye"></i> Fields
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-primary edit-step-btn"
                                                            data-step-id="{{ $step->id }}"
                                                            data-step-slug="{{ $step->step_slug }}"
                                                            data-step-name="{{ $step->step_name }}"
                                                            data-step-description="{{ $step->step_description ?? '' }}"
                                                            data-step-order="{{ $stepOrder }}"
                                                            data-is-default="{{ $step->is_default ? 1 : 0 }}"
                                                            data-is-active="{{ $step->is_active ? 1 : 0 }}">
                                                            <i class="ki-outline ki-pencil"></i> Edit
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-danger delete-step-btn"
                                                            data-step-id="{{ $step->id }}"
                                                            data-step-name="{{ $step->step_name }}">
                                                            <i class="ki-outline ki-trash"></i> Hapus
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center text-muted">
                                                    <i class="ki-outline ki-information-5 fs-2x"></i>
                                                    <p class="mt-3">Belum ada step yang dibuat. Klik tombol "Tambah Step"
                                                        untuk membuat step baru.</p>
                                                </td>
                                            </tr>
                                        @endforelse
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
    @include('admin.profile-config._modals')
@endsection

@push('scripts')
    <script>
        // Pass data dari Blade ke JavaScript
        const profileConfigData = {
            csrfToken: '{{ csrf_token() }}',
            jenjangId: {{ $jenjang->id }}
        };

        const profileConfigRoutes = {
            storeStep: '{{ route('admin.profile-config.store-step') }}',
            updateStepGlobal: '{{ route('admin.profile-config.update-step-global') }}',
            updateStep: '{{ route('admin.profile-config.update-step', $jenjang->id) }}',
            deleteStep: '{{ route('admin.profile-config.delete-step', ':stepId') }}',
            updateStepsBatch: '{{ route('admin.profile-config.update-steps-batch', $jenjang->id) }}',
            storeField: '{{ route('admin.profile-config.store-field', $jenjang->id) }}',
            updateField: '{{ route('admin.profile-config.update-field', $jenjang->id) }}',
            duplicateField: '{{ route('admin.profile-config.duplicate-field', $jenjang->id) }}',
            deleteField: '{{ route('admin.profile-config.delete-field', $jenjang->id) }}',
            updateFieldsBatch: '{{ route('admin.profile-config.update-fields-batch', $jenjang->id) }}',
            copyConfig: '{{ route('admin.profile-config.copy-config', $jenjang->id) }}',
            getFields: '{{ route('admin.profile-config.get-fields', [$jenjang->id, ':stepId']) }}',
            uploadImage: '{{ route('admin.profile-config.upload-guide-image') }}'
        };
    </script>
    <script src="assets/plugins/custom/draggable/draggable.bundle.js"></script>
    <script src="{{ asset('js/admin/profile-config-helpers.js') }}"></script>
    <script src="{{ asset('js/admin/profile-config-draggable.js') }}"></script>
    <script src="{{ asset('js/admin/profile-config-steps.js') }}"></script>
    <script src="{{ asset('js/admin/profile-config-fields.js') }}"></script>
    <script src="{{ asset('js/admin/profile-config-show.js') }}"></script>
@endpush
