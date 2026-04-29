@extends('layouts.main')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <div class="card">
                    <div class="card-header border-0 pt-6">
                        <div class="card-title">
                            <div>
                                <h3 class="fw-bold m-0">Formulir Wawancara</h3>
                                <p class="text-muted mb-0 mt-2">
                                    Mohon isi semua pertanyaan wawancara berikut dengan jujur dan lengkap
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        @if ($questions->count() === 0)
                            <div class="text-center text-muted py-10">
                                <i class="ki-outline ki-information-5 fs-5x mb-5"></i>
                                <p>Belum ada formulir wawancara yang tersedia</p>
                            </div>
                        @else
                            <div class="alert alert-info d-flex align-items-center mb-5">
                                <i class="ki-outline ki-information-5 fs-2hx text-info me-4"></i>
                                <div>
                                    <h5 class="mb-1">Informasi Penting</h5>
                                    <span>Jawaban Anda dapat disimpan secara otomatis. Pastikan Anda mengisi dengan benar
                                        dan lengkap.</span>
                                </div>
                            </div>

                            <form id="interviewForm">
                                @foreach ($questions as $index => $question)
                                    @php
                                        $answer = $question->answers->first();
                                        $isFilledByAdmin = $answer && $answer->filled_by === 'admin';
                                    @endphp
                                    <div class="card mb-5 {{ $isFilledByAdmin ? 'border-warning' : '' }}">
                                        <div class="card-body">
                                            <div class="mb-5">
                                                <h5 class="mb-3">
                                                    <span class="badge badge-light-primary me-2">{{ $index + 1 }}</span>
                                                    @if ($question->question_type === 'essay')
                                                        <span class="badge badge-light-info">Essay</span>
                                                    @else
                                                        <span class="badge badge-light-success">Pilihan Ganda</span>
                                                    @endif
                                                    @if ($isFilledByAdmin)
                                                        <span class="badge badge-warning ms-2">
                                                            <i class="ki-outline ki-shield-tick fs-5"></i>
                                                            Diisi oleh Admin
                                                        </span>
                                                    @endif
                                                </h5>
                                                <p class="mb-0 fw-semibold">{{ $question->question_text }}</p>
                                            </div>

                                            @if ($question->question_type === 'essay')
                                                <div class="mb-3">
                                                    <label class="form-label">Jawaban Anda:</label>
                                                    <textarea class="form-control answer-input {{ $isFilledByAdmin ? 'bg-light-warning' : '' }}"
                                                        data-question-id="{{ $question->id }}" data-answer-type="essay" rows="5"
                                                        placeholder="Ketik jawaban Anda di sini..." {{ $isFilledByAdmin ? 'readonly' : '' }}>{{ $answer->answer_text ?? '' }}</textarea>
                                                    @if ($isFilledByAdmin)
                                                        <small class="text-warning mt-2 d-block">
                                                            <i class="ki-outline ki-information-5"></i>
                                                            Jawaban ini telah diisi oleh admin dan tidak dapat diubah
                                                        </small>
                                                    @endif
                                                </div>
                                            @else
                                                <div class="mb-3">
                                                    <label class="form-label">Pilih Jawaban:</label>
                                                    @foreach ($question->options as $option)
                                                        <div class="form-check mb-2">
                                                            <input class="form-check-input answer-input" type="radio"
                                                                name="question_{{ $question->id }}"
                                                                id="option_{{ $option->id }}" value="{{ $option->id }}"
                                                                data-question-id="{{ $question->id }}"
                                                                data-answer-type="multiple_choice"
                                                                {{ $answer && $answer->selected_option_id == $option->id ? 'checked' : '' }}
                                                                {{ $isFilledByAdmin ? 'disabled' : '' }}>
                                                            <label class="form-check-label"
                                                                for="option_{{ $option->id }}">
                                                                {{ $option->option_text }}
                                                            </label>
                                                        </div>
                                                    @endforeach
                                                    @if ($isFilledByAdmin)
                                                        <small class="text-warning mt-2 d-block">
                                                            <i class="ki-outline ki-information-5"></i>
                                                            Jawaban ini telah diisi oleh admin dan tidak dapat diubah
                                                        </small>
                                                    @endif
                                                </div>
                                            @endif

                                            @if ($answer && $answer->notes)
                                                <div class="alert alert-light-primary d-flex align-items-start">
                                                    <i class="ki-outline ki-note-2 fs-2x text-primary me-3"></i>
                                                    <div>
                                                        <strong>Catatan dari Admin:</strong>
                                                        <p class="mb-0 mt-1">{{ $answer->notes }}</p>
                                                    </div>
                                                </div>
                                            @endif

                                            @if (!$isFilledByAdmin)
                                                <div class="d-flex justify-content-end">
                                                    <button type="button" class="btn btn-sm btn-primary save-answer-btn"
                                                        data-question-id="{{ $question->id }}"
                                                        data-answer-type="{{ $question->question_type }}">
                                                        <i class="ki-outline ki-check fs-4"></i>
                                                        Simpan Jawaban
                                                    </button>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach

                                <div class="text-center mt-10">
                                    <button type="button" class="btn btn-lg btn-success" id="saveAllBtn">
                                        <i class="ki-outline ki-check-circle fs-2"></i>
                                        Simpan Semua Jawaban
                                    </button>
                                </div>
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
            // Save individual answer button
            $('.save-answer-btn').on('click', function() {
                const questionId = $(this).data('question-id');
                const answerType = $(this).data('answer-type');
                saveAnswer(questionId, answerType);
            });

            // Save all answers button
            $('#saveAllBtn').on('click', function() {
                saveAllAnswers();
            });
        });

        function saveAnswer(questionId, answerType) {
            let answerData = {
                interview_question_id: questionId
            };

            if (answerType === 'essay') {
                answerData.answer_text = $(`.answer-input[data-question-id="${questionId}"]`).val();

                if (!answerData.answer_text || answerData.answer_text.trim() === '') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Perhatian',
                        text: 'Jawaban tidak boleh kosong'
                    });
                    return;
                }
            } else {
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
            }

            $.ajax({
                url: '/interview/answer',
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                data: answerData,
                success: function(response) {
                    if (response.success) {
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

        function saveAllAnswers() {
            const questions = $('.answer-input[data-question-id]').map(function() {
                return $(this).data('question-id');
            }).get();

            // Remove duplicates
            const uniqueQuestions = [...new Set(questions)];

            // Filter out readonly (admin filled) questions
            const editableQuestions = uniqueQuestions.filter(qId => {
                const input = $(`.answer-input[data-question-id="${qId}"]`).first();
                return !input.prop('readonly') && !input.prop('disabled');
            });

            if (editableQuestions.length === 0) {
                Swal.fire({
                    icon: 'info',
                    title: 'Informasi',
                    text: 'Semua jawaban sudah diisi oleh admin'
                });
                return;
            }

            let allValid = true;
            let savedCount = 0;
            const totalQuestions = editableQuestions.length;

            // Show progress
            Swal.fire({
                title: 'Menyimpan jawaban...',
                html: `<div class="progress">
                <div class="progress-bar" role="progressbar" style="width: 0%">0%</div>
            </div>`,
                allowOutsideClick: false,
                showConfirmButton: false
            });

            const savePromises = editableQuestions.map(questionId => {
                const input = $(`.answer-input[data-question-id="${questionId}"]`).first();
                const answerType = input.data('answer-type');

                let answerData = {
                    interview_question_id: questionId
                };

                if (answerType === 'essay') {
                    answerData.answer_text = input.val();
                    if (!answerData.answer_text || answerData.answer_text.trim() === '') {
                        allValid = false;
                        return Promise.resolve(false);
                    }
                } else {
                    const selectedOption = $(`input[name="question_${questionId}"]:checked`).val();
                    if (!selectedOption) {
                        allValid = false;
                        return Promise.resolve(false);
                    }
                    answerData.selected_option_id = selectedOption;
                }

                return $.ajax({
                    url: '/interview/answer',
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    data: answerData
                }).then(() => {
                    savedCount++;
                    const progress = Math.round((savedCount / totalQuestions) * 100);
                    $('.progress-bar').css('width', progress + '%').text(progress + '%');
                    return true;
                }).catch(() => {
                    allValid = false;
                    return false;
                });
            });

            Promise.all(savePromises).then(results => {
                if (!allValid) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Perhatian',
                        text: 'Beberapa jawaban belum terisi atau gagal disimpan'
                    });
                } else {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: 'Semua jawaban berhasil disimpan!',
                        timer: 3000,
                        showConfirmButton: false
                    });
                }
            });
        }
    </script>
@endpush
