@extends('layouts.main')

@section('content')
    <div class="d-flex flex-column flex-column-fluid">
        {{-- Toolbar --}}
        <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
            <div id="kt_app_toolbar_container" class="app-container container-fluid d-flex flex-stack">
                <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                    <h1 class="page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">
                        Wawancara - {{ $user->full_name }}
                    </h1>
                    <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                        <li class="breadcrumb-item text-muted">
                            <a href="{{ route('admin.dashboard') }}" class="text-muted text-hover-primary">Home</a>
                        </li>
                        <li class="breadcrumb-item">
                            <span class="bullet bg-gray-500 w-5px h-2px"></span>
                        </li>
                        <li class="breadcrumb-item text-muted">
                            <a href="{{ route('admin.interview-answers.index') }}"
                                class="text-muted text-hover-primary">Wawancara Siswa</a>
                        </li>
                        <li class="breadcrumb-item">
                            <span class="bullet bg-gray-500 w-5px h-2px"></span>
                        </li>
                        <li class="breadcrumb-item text-muted">{{ $user->full_name }}</li>
                    </ul>
                </div>
                <div class="d-flex align-items-center gap-2 gap-lg-3">
                    <a href="{{ route('admin.interview-answers.index') }}" class="btn btn-sm btn-light-primary">
                        <i class="ki-outline ki-arrow-left fs-3"></i>
                        Kembali
                    </a>
                </div>
            </div>
        </div>

        {{-- Content --}}
        <div id="kt_app_content" class="app-content flex-column-fluid">
            <div id="kt_app_content_container" class="app-container container-fluid">
                {{-- User Info Card --}}
                <div class="card mb-5">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="symbol symbol-65px me-5">
                                <div class="symbol-label bg-light-primary">
                                    <i class="ki-outline ki-user fs-2x text-primary"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <a href="#" class="text-gray-900 fw-bold text-hover-primary fs-4">
                                            {{ $user->full_name }}
                                        </a>
                                        <div class="text-muted fw-semibold fs-6 mt-1">
                                            <span class="badge badge-light-primary me-2">
                                                <i class="ki-outline ki-home-2 fs-6 me-1"></i>
                                                {{ $user->jenjang->jenjang ?? '-' }}
                                            </span>
                                            @if ($user->nomorPendaftaran)
                                                <span class="badge badge-light-info me-2">
                                                    <i class="ki-outline ki-barcode fs-6 me-1"></i>
                                                    {{ $user->nomorPendaftaran->nomor_pendaftaran }}
                                                </span>
                                            @endif
                                            <span class="badge badge-light-success">
                                                <i class="ki-outline ki-phone fs-6 me-1"></i>
                                                {{ $user->phone }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Questions Card --}}
                <div class="card">
                    <div class="card-header border-0 pt-6">
                        <div class="card-title">
                            <div class="d-flex align-items-center">
                                <i class="ki-outline ki-questionnaire-tablet fs-2x text-primary me-3"></i>
                                <div>
                                    <h3 class="fw-bold m-0">Form Wawancara</h3>
                                    <span class="text-muted fs-7">Isi jawaban dan catatan untuk setiap soal</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        @if ($questions->count() === 0)
                            <div class="text-center py-20">
                                <i class="ki-outline ki-information-5 fs-5x text-muted mb-5"></i>
                                <h3 class="text-gray-800 fw-semibold mb-2">Belum Ada Soal</h3>
                                <p class="text-muted">Belum ada soal wawancara untuk jenjang ini</p>
                            </div>
                        @else
                            <form id="interviewForm">
                                @foreach ($questions as $index => $question)
                                    @php
                                        $answers = $question->answers->where('user_id', $user->id);
                                        $answer = $answers->first();
                                        // Untuk checkbox, ambil semua selected option IDs
                                        $selectedOptionIds = $question->isCheckbox()
                                            ? $answers->pluck('selected_option_id')->toArray()
                                            : ($answer
                                                ? [$answer->selected_option_id]
                                                : []);
                                    @endphp
                                    <div class="mb-7 {{ $loop->last ? '' : 'border-bottom pb-7' }}">
                                        <div class="d-flex flex-column">
                                            {{-- Question Header --}}
                                            <div class="d-flex align-items-start mb-5">
                                                <div class="symbol symbol-50px me-4">
                                                    <div class="symbol-label bg-light-primary">
                                                        <span class="text-primary fw-bold fs-2">{{ $index + 1 }}</span>
                                                    </div>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <div class="mb-2">
                                                        <span class="badge {{ $question->getTypeBadgeClass() }}">
                                                            <i
                                                                class="ki-outline {{ $question->getTypeIcon() }} fs-6 me-1"></i>
                                                            {{ $question->getTypeLabel() }}
                                                        </span>
                                                    </div>
                                                    <div class="text-gray-800 fs-5 fw-semibold">
                                                        {{ $question->question_text }}
                                                    </div>
                                                </div>
                                            </div>

                                            @if ($question->isText())
                                                {{-- Text Input --}}
                                                <div class="mb-5 bg-light-primary rounded p-5">
                                                    <label class="form-label fw-bold text-gray-700 mb-3">Jawaban:</label>
                                                    <input type="text" class="form-control form-control-lg answer-input"
                                                        data-question-id="{{ $question->id }}" data-answer-type="text"
                                                        placeholder="Ketik jawaban di sini..."
                                                        value="{{ $answer->answer_text ?? '' }}">
                                                    @if ($answer && $answer->filled_by === 'student')
                                                        <div class="mt-2">
                                                            <span class="badge badge-light-warning">
                                                                <i class="ki-outline ki-user fs-6"></i>
                                                                Diisi oleh siswa
                                                            </span>
                                                        </div>
                                                    @endif
                                                </div>
                                            @elseif ($question->isTextarea())
                                                {{-- Textarea --}}
                                                <div class="mb-5 bg-light-primary rounded p-5">
                                                    <label class="form-label fw-bold text-gray-700 mb-3">Jawaban:</label>
                                                    <textarea class="form-control form-control-lg answer-input" data-question-id="{{ $question->id }}"
                                                        data-answer-type="textarea" rows="5" placeholder="Ketik jawaban di sini...">{{ $answer->answer_text ?? '' }}</textarea>
                                                    @if ($answer && $answer->filled_by === 'student')
                                                        <div class="mt-2">
                                                            <span class="badge badge-light-warning">
                                                                <i class="ki-outline ki-user fs-6"></i>
                                                                Diisi oleh siswa
                                                            </span>
                                                        </div>
                                                    @endif
                                                </div>
                                            @elseif ($question->isRadio())
                                                {{-- Radio Options --}}
                                                <div class="mb-5 bg-light-success rounded p-5">
                                                    <label class="form-label fw-bold text-gray-700 mb-4">Pilihan
                                                        Jawaban:</label>
                                                    <div class="d-flex flex-column gap-3">
                                                        @foreach ($question->options as $option)
                                                            <div class="form-check form-check-custom form-check-solid">
                                                                <input class="form-check-input answer-input" type="radio"
                                                                    name="question_{{ $question->id }}"
                                                                    value="{{ $option->id }}"
                                                                    id="option_{{ $option->id }}"
                                                                    data-question-id="{{ $question->id }}"
                                                                    data-answer-type="radio"
                                                                    {{ $answer && $answer->selected_option_id == $option->id ? 'checked' : '' }}>
                                                                <label
                                                                    class="form-check-label fs-6 fw-semibold text-gray-700"
                                                                    for="option_{{ $option->id }}">
                                                                    {{ $option->option_text }}
                                                                </label>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                    @if ($answer && $answer->filled_by === 'student')
                                                        <div class="mt-3">
                                                            <span class="badge badge-light-warning">
                                                                <i class="ki-outline ki-user fs-6"></i>
                                                                Diisi oleh siswa
                                                            </span>
                                                        </div>
                                                    @endif
                                                </div>
                                            @elseif ($question->isCheckbox())
                                                {{-- Checkbox Options --}}
                                                <div class="mb-5 bg-light-warning rounded p-5">
                                                    <label class="form-label fw-bold text-gray-700 mb-4">Pilihan Jawaban
                                                        (bisa pilih lebih dari satu)
                                                        :</label>
                                                    <div class="d-flex flex-column gap-3">
                                                        @foreach ($question->options as $option)
                                                            <div class="form-check form-check-custom form-check-solid">
                                                                <input class="form-check-input answer-input-checkbox"
                                                                    type="checkbox" name="question_{{ $question->id }}[]"
                                                                    value="{{ $option->id }}"
                                                                    id="option_cb_{{ $option->id }}"
                                                                    data-question-id="{{ $question->id }}"
                                                                    data-answer-type="checkbox"
                                                                    {{ in_array($option->id, $selectedOptionIds) ? 'checked' : '' }}>
                                                                <label
                                                                    class="form-check-label fs-6 fw-semibold text-gray-700"
                                                                    for="option_cb_{{ $option->id }}">
                                                                    {{ $option->option_text }}
                                                                </label>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                    @if ($answer && $answer->filled_by === 'student')
                                                        <div class="mt-3">
                                                            <span class="badge badge-light-warning">
                                                                <i class="ki-outline ki-user fs-6"></i>
                                                                Diisi oleh siswa
                                                            </span>
                                                        </div>
                                                    @endif
                                                </div>
                                            @endif

                                            {{-- Notes Section --}}
                                            <div class="separator separator-dashed my-5"></div>
                                            <div class="mb-5">
                                                <label class="form-label fw-bold text-gray-700 mb-3">
                                                    <i class="ki-outline ki-note-2 fs-5 text-warning me-1"></i>
                                                    Catatan Admin:
                                                </label>
                                                <textarea class="form-control notes-input" data-question-id="{{ $question->id }}"
                                                    data-answer-id="{{ $answer->id ?? '' }}" rows="3" placeholder="Tambahkan catatan untuk jawaban ini...">{{ $answer->notes ?? '' }}</textarea>
                                                @if ($question->isCheckbox() && $answers->count() > 0)
                                                    <small class="text-muted mt-2 d-block">
                                                        <i class="ki-outline ki-information-5 fs-6"></i>
                                                        Catatan ini akan diterapkan untuk semua pilihan yang dipilih
                                                    </small>
                                                @endif
                                            </div>

                                            {{-- Save Button --}}
                                            <div class="d-flex justify-content-end">
                                                <button type="button" class="btn btn-primary save-answer-btn"
                                                    data-question-id="{{ $question->id }}"
                                                    data-answer-type="{{ $question->question_type }}">
                                                    <i class="ki-outline ki-check fs-3"></i>
                                                    Simpan Jawaban & Catatan
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            // Save answer button click
            $('.save-answer-btn').on('click', function() {
                const questionId = $(this).data('question-id');
                const answerType = $(this).data('answer-type');
                saveAnswer(questionId, answerType);
            });
        });

        function saveAnswer(questionId, answerType) {
            let answerData = {
                user_id: {{ $user->id }},
                interview_question_id: questionId,
                notes: $(`.notes-input[data-question-id="${questionId}"]`).val()
            };

            if (answerType === 'text' || answerType === 'textarea') {
                // Handle text and textarea
                answerData.answer_text = $(`.answer-input[data-question-id="${questionId}"]`).val();

                if (!answerData.answer_text || answerData.answer_text.trim() === '') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Perhatian',
                        text: 'Jawaban tidak boleh kosong'
                    });
                    return;
                }
            } else if (answerType === 'radio') {
                // Handle radio
                const selectedOption = $(`input[name="question_${questionId}"]:checked`).val();

                if (!selectedOption) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Perhatian',
                        text: 'Pilih salah satu jawaban'
                    });
                    return;
                }

                answerData.selected_option_id = selectedOption;
            } else if (answerType === 'checkbox') {
                // Handle checkbox - get all checked options
                const selectedOptions = $(`.answer-input-checkbox[data-question-id="${questionId}"]:checked`)
                    .map(function() {
                        return $(this).val();
                    })
                    .get();

                if (selectedOptions.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Perhatian',
                        text: 'Pilih minimal satu jawaban'
                    });
                    return;
                }

                answerData.selected_option_ids = selectedOptions;
            }

            // Show loading
            Swal.fire({
                title: 'Menyimpan...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            $.ajax({
                url: '/admin/interview-answers',
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                data: answerData,
                success: function(response) {
                    if (response.success) {
                        // Update answer ID for notes (gunakan answer pertama untuk checkbox)
                        const answerId = response.answer ? response.answer.id : (response.answers && response
                            .answers[0] ? response.answers[0].id : '');
                        if (answerId) {
                            $(`.notes-input[data-question-id="${questionId}"]`).attr('data-answer-id',
                            answerId);
                        }

                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: response.message,
                            timer: 2000,
                            showConfirmButton: false
                        });
                    }
                },
                error: function(xhr) {
                    const message = xhr.responseJSON?.message || 'Gagal menyimpan jawaban';
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: message
                    });
                }
            });
        }
    </script>
@endpush
