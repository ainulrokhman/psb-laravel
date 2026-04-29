@extends('layouts.main')

@push('styles')
    <style>
        .draggable-zone .question-card.draggable {
            cursor: default;
            transition: opacity 0.2s;
        }

        .draggable-zone .question-card.draggable .draggable-handle {
            cursor: move;
        }

        .draggable-zone .question-card.draggable.draggable-source--is-dragging {
            opacity: 0.5;
            background-color: #f0f0f0;
        }

        .draggable-zone .question-card.draggable.draggable-source--placed {
            opacity: 1;
        }
    </style>
@endpush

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
                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <div class="card">
                    <div class="card-header border-0 pt-6">
                        <div class="card-title">
                            <div class="d-flex align-items-center position-relative my-1">
                                <i class="ki-outline ki-magnifier fs-3 position-absolute ms-5"></i>
                                @if (isset($adminJenjangId) && $adminJenjangId)
                                    <select class="form-select form-select-solid w-250px ps-13" id="jenjang-filter"
                                        disabled>
                                        @foreach ($jenjangs as $jenjang)
                                            <option value="{{ $jenjang->id }}" selected>{{ $jenjang->jenjang }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <select class="form-select form-select-solid w-250px ps-13" id="jenjang-filter">
                                        <option value="">Pilih Jenjang</option>
                                        @foreach ($jenjangs as $jenjang)
                                            <option value="{{ $jenjang->id }}">{{ $jenjang->jenjang }}</option>
                                        @endforeach
                                    </select>
                                @endif
                            </div>
                        </div>
                        <div class="card-toolbar">
                            <div class="d-flex justify-content-end gap-2">
                                <a href="{{ route('admin.interview-questions.bulk-create') }}"
                                    class="btn btn-light-primary">
                                    <i class="ki-outline ki-file-up fs-2"></i>
                                    Bulk Insert Soal
                                </a>
                                <button type="button" class="btn btn-primary" data-bs-toggle="modal"
                                    data-bs-target="#addQuestionModal">
                                    <i class="ki-outline ki-plus fs-2"></i>
                                    Tambah Soal
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body py-4">
                        <div id="questions-container">
                            <div class="text-center text-muted py-10">
                                <i class="ki-outline ki-information-3 fs-5x mb-5"></i>
                                <p>Pilih jenjang untuk melihat soal wawancara</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add/Edit Question Modal -->
    <div class="modal fade" id="addQuestionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Tambah Soal Wawancara</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="questionForm">
                        <input type="hidden" id="question_id" name="question_id">

                        <div class="mb-5">
                            <label for="jenjang_id" class="form-label required">Jenjang</label>
                            @if (isset($adminJenjangId) && $adminJenjangId)
                                <select class="form-select" id="jenjang_id" name="jenjang_id" required disabled>
                                    @foreach ($jenjangs as $jenjang)
                                        <option value="{{ $jenjang->id }}" selected>{{ $jenjang->jenjang }}</option>
                                    @endforeach
                                </select>
                                <input type="hidden" name="jenjang_id" value="{{ $adminJenjangId }}">
                            @else
                                <select class="form-select" id="jenjang_id" name="jenjang_id" required>
                                    <option value="">Pilih Jenjang</option>
                                    @foreach ($jenjangs as $jenjang)
                                        <option value="{{ $jenjang->id }}">{{ $jenjang->jenjang }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>

                        <div class="mb-5">
                            <label for="question_type" class="form-label required">Tipe Soal</label>
                            <select class="form-select" id="question_type" name="question_type" required>
                                <option value="text">Isian Singkat</option>
                                <option value="textarea">Uraian</option>
                                <option value="radio">Pilih Satu</option>
                                <option value="checkbox">Pilih Banyak</option>
                            </select>
                        </div>

                        <div class="mb-5">
                            <label for="question_text" class="form-label required">Pertanyaan</label>
                            <textarea class="form-control" id="question_text" name="question_text" rows="3" required></textarea>
                        </div>

                        <div id="options-container" style="display: none;">
                            <label class="form-label required">Pilihan Jawaban</label>
                            <div id="options-list">
                                <!-- Options will be added dynamically -->
                            </div>
                            <button type="button" class="btn btn-sm btn-light-primary mt-2" id="add-option">
                                <i class="ki-outline ki-plus fs-3"></i> Tambah Pilihan
                            </button>
                        </div>

                        <div class="form-check form-switch mb-5 mt-5">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" checked>
                            <label class="form-check-label" for="is_active">Aktif</label>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" id="saveQuestion">Simpan</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        let currentJenjangId = null;
        let editMode = false;
        let optionCounter = 0;

        $(document).ready(function() {
            // Auto-load questions for admin jenjang
            @if (isset($adminJenjangId) && $adminJenjangId)
                const adminJenjangId = {{ $adminJenjangId }};
                currentJenjangId = adminJenjangId;
                $('#jenjang-filter').val(adminJenjangId);
                loadQuestions(adminJenjangId);
            @endif

            // Load questions when jenjang is selected
            $('#jenjang-filter').on('change', function() {
                currentJenjangId = $(this).val();
                if (currentJenjangId) {
                    loadQuestions(currentJenjangId);
                } else {
                    showEmptyState();
                }
            });

            // Question type change handler
            $('#question_type').on('change', function() {
                const questionType = $(this).val();
                if (questionType === 'radio' || questionType === 'checkbox') {
                    $('#options-container').show();
                    if ($('#options-list').children().length === 0) {
                        addOption();
                        addOption();
                    }

                    // Update checkbox label based on type
                    if (questionType === 'radio') {
                        $('.option-correct').attr('type', 'radio').attr('name', 'correct_option');
                    } else {
                        $('.option-correct').attr('type', 'checkbox').removeAttr('name');
                    }
                } else {
                    $('#options-container').hide();
                }
            });

            // Add option button
            $('#add-option').on('click', function() {
                addOption();
            });

            // Save question button
            $('#saveQuestion').on('click', function() {
                saveQuestion();
            });

            // Reset form when modal is closed
            $('#addQuestionModal').on('hidden.bs.modal', function() {
                resetForm();
            });

            // Set jenjang_id when modal is opened (for admin jenjang)
            $('#addQuestionModal').on('show.bs.modal', function() {
                @if (isset($adminJenjangId) && $adminJenjangId)
                    if (!$('#question_id').val()) { // Only if not in edit mode
                        $('#jenjang_id').val({{ $adminJenjangId }}).prop('disabled', true);
                        if ($('input[name="jenjang_id"][type="hidden"]').length === 0) {
                            $('#jenjang_id').after(
                                '<input type="hidden" name="jenjang_id" value="{{ $adminJenjangId }}">'
                            );
                        }
                    }
                @endif
            });
        });

        function loadQuestions(jenjangId) {
            $.ajax({
                url: `/admin/interview-questions/${jenjangId}/questions`,
                method: 'GET',
                success: function(response) {
                    if (response.success) {
                        displayQuestions(response.questions);
                    }
                },
                error: function(xhr) {
                    console.error('Error loading questions:', xhr);
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: 'Gagal memuat soal wawancara',
                        confirmButtonColor: '#009ef7'
                    });
                }
            });
        }

        function displayQuestions(questions) {
            const container = $('#questions-container');
            container.empty();

            if (questions.length === 0) {
                container.html(`
                <div class="text-center text-muted py-10">
                    <i class="ki-outline ki-folder-down fs-5x mb-5"></i>
                    <p>Belum ada soal untuk jenjang ini</p>
                </div>
            `);
                return;
            }

            // Add container with draggable-zone class
            container.html('<div id="questions-sortable-container" class="draggable-zone"></div>');
            const sortableContainer = $('#questions-sortable-container');

            questions.forEach((question, index) => {
                // Get type badge
                let typeBadge = '';
                switch (question.question_type) {
                    case 'text':
                        typeBadge =
                            '<span class="badge badge-light-primary"><i class="ki-outline ki-text fs-6 me-1"></i>Isian Singkat</span>';
                        break;
                    case 'textarea':
                        typeBadge =
                            '<span class="badge badge-light-info"><i class="ki-outline ki-pencil fs-6 me-1"></i>Uraian</span>';
                        break;
                    case 'radio':
                        typeBadge =
                            '<span class="badge badge-light-success"><i class="ki-outline ki-questionnaire-tablet fs-6 me-1"></i>Pilih Satu</span>';
                        break;
                    case 'checkbox':
                        typeBadge =
                            '<span class="badge badge-light-warning"><i class="ki-outline ki-row-horizontal fs-6 me-1"></i>Pilih Banyak</span>';
                        break;
                    default:
                        typeBadge = '<span class="badge badge-light-secondary">Unknown</span>';
                }

                const hasOptions = question.question_type === 'radio' || question.question_type === 'checkbox';

                const questionCard = `
                <div class="card mb-3 question-card draggable" data-question-id="${question.id}" data-order="${question.order}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="text-center draggable-handle me-3" style="cursor: move; min-width: 40px;">
                                <i class="ki-outline ki-arrow-two-diagonals text-gray-500 fs-1"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h5 class="mb-2">
                                    <span class="badge badge-light-primary me-2">${index + 1}</span>
                                    ${typeBadge}
                                </h5>
                                <p class="mb-2">${question.question_text}</p>
                                ${hasOptions ? renderOptions(question.options) : ''}
                                <small class="text-muted">
                                    Status: ${question.is_active ? '<span class="badge badge-success">Aktif</span>' : '<span class="badge badge-danger">Nonaktif</span>'}
                                </small>
                            </div>
                            <div class="d-flex gap-2">
                                <button class="btn btn-sm btn-light-primary" onclick="editQuestion(${question.id})">
                                    <i class="ki-outline ki-pencil fs-4"></i>
                                </button>
                                <button class="btn btn-sm btn-light-danger" onclick="deleteQuestion(${question.id})">
                                    <i class="ki-outline ki-trash fs-4"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
                sortableContainer.append(questionCard);
            });

            // Initialize drag and drop
            initDraggable();
        }

        function renderOptions(options) {
            if (!options || options.length === 0) return '';

            let html = '<div class="ms-5 mt-2">';
            options.forEach((option, index) => {
                const letter = String.fromCharCode(65 + index);
                html += `
                <div class="d-flex align-items-center mb-1">
                    <span class="badge badge-light me-2">${letter}</span>
                    <span>${option.option_text}</span>
                    ${option.is_correct ? '<i class="ki-outline ki-check-circle text-success ms-2"></i>' : ''}
                </div>
            `;
            });
            html += '</div>';
            return html;
        }

        function addOption() {
            optionCounter++;
            const questionType = $('#question_type').val();
            const inputType = questionType === 'radio' ? 'radio' : 'checkbox';
            const inputName = questionType === 'radio' ? 'name="correct_option"' : '';

            const optionHtml = `
            <div class="input-group mb-2 option-item" data-option-id="${optionCounter}">
                <input type="text" class="form-control option-text" placeholder="Teks pilihan" required>
                <div class="input-group-text">
                    <input class="form-check-input mt-0 option-correct" type="${inputType}" ${inputName}>
                    <label class="form-check-label ms-2">Benar</label>
                </div>
                <button class="btn btn-light-danger" type="button" onclick="removeOption(${optionCounter})">
                    <i class="ki-outline ki-cross fs-2"></i>
                </button>
            </div>
        `;
            $('#options-list').append(optionHtml);
        }

        function removeOption(id) {
            $(`.option-item[data-option-id="${id}"]`).remove();
        }

        function saveQuestion() {
            const questionType = $('#question_type').val();
            // Get jenjang_id from hidden input if exists, otherwise from select
            const jenjangId = $('input[name="jenjang_id"][type="hidden"]').val() || $('#jenjang_id').val();

            // Ensure boolean values are properly converted
            const multipleAnswers = questionType === 'checkbox';
            const isActive = $('#is_active').is(':checked');

            const formData = {
                jenjang_id: jenjangId,
                question_text: $('#question_text').val(),
                question_type: questionType,
                multiple_answers: multipleAnswers ? 1 : 0, // Convert to 1/0 for Laravel boolean validation
                is_active: isActive ? 1 : 0 // Convert to 1/0 for Laravel boolean validation
            };

            // Collect options if radio or checkbox
            if (questionType === 'radio' || questionType === 'checkbox') {
                formData.options = [];
                $('.option-item').each(function() {
                    const optionText = $(this).find('.option-text').val();
                    const isCorrect = $(this).find('.option-correct').is(':checked');
                    if (optionText) {
                        formData.options.push({
                            option_text: optionText,
                            is_correct: isCorrect ? 1 : 0 // Convert to 0/1 for Laravel boolean validation
                        });
                    }
                });

                if (formData.options.length < 2) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Perhatian',
                        text: (questionType === 'radio' ? 'Pilih Satu' : 'Pilih Banyak') +
                            ' harus memiliki minimal 2 pilihan',
                        confirmButtonColor: '#009ef7'
                    });
                    return;
                }
            }

            const questionId = $('#question_id').val();
            const url = editMode ? `/admin/interview-questions/${questionId}` : '/admin/interview-questions';
            const method = editMode ? 'PUT' : 'POST';

            $.ajax({
                url: url,
                method: method,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                data: formData,
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: response.message,
                            timer: 2000,
                            showConfirmButton: false
                        });
                        $('#addQuestionModal').modal('hide');
                        if (currentJenjangId) {
                            loadQuestions(currentJenjangId);
                        }
                    }
                },
                error: function(xhr) {
                    const message = xhr.responseJSON?.message || 'Gagal menyimpan soal';
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: message,
                        confirmButtonColor: '#009ef7'
                    });
                }
            });
        }

        function editQuestion(id) {
            // Find question from loaded data
            $.ajax({
                url: `/admin/interview-questions/${currentJenjangId}/questions`,
                method: 'GET',
                success: function(response) {
                    const question = response.questions.find(q => q.id === id);
                    if (question) {
                        editMode = true;
                        $('#modalTitle').text('Edit Soal Wawancara');
                        $('#question_id').val(question.id);
                        $('#jenjang_id').val(question.jenjang_id);
                        @if (isset($adminJenjangId) && $adminJenjangId)
                            $('#jenjang_id').prop('disabled', true);
                            // Ensure hidden input exists for admin jenjang
                            if ($('input[name="jenjang_id"][type="hidden"]').length === 0) {
                                $('#jenjang_id').after('<input type="hidden" name="jenjang_id" value="' +
                                    question.jenjang_id + '">');
                            } else {
                                $('input[name="jenjang_id"][type="hidden"]').val(question.jenjang_id);
                            }
                        @else
                            $('#jenjang_id').prop('disabled', true);
                        @endif
                        $('#question_type').val(question.question_type).trigger('change');
                        $('#question_text').val(question.question_text);
                        $('#is_active').prop('checked', question.is_active);

                        if ((question.question_type === 'radio' || question.question_type === 'checkbox') &&
                            question.options) {
                            $('#options-list').empty();
                            const inputType = question.question_type === 'radio' ? 'radio' : 'checkbox';
                            const inputName = question.question_type === 'radio' ? 'name="correct_option"' : '';

                            question.options.forEach(option => {
                                optionCounter++;
                                const optionHtml = `
                                <div class="input-group mb-2 option-item" data-option-id="${optionCounter}">
                                    <input type="text" class="form-control option-text" value="${option.option_text}" required>
                                    <div class="input-group-text">
                                        <input class="form-check-input mt-0 option-correct" type="${inputType}" ${inputName} ${option.is_correct ? 'checked' : ''}>
                                        <label class="form-check-label ms-2">Benar</label>
                                    </div>
                                    <button class="btn btn-light-danger" type="button" onclick="removeOption(${optionCounter})">
                                        <i class="ki-outline ki-cross fs-2"></i>
                                    </button>
                                </div>
                            `;
                                $('#options-list').append(optionHtml);
                            });
                        }

                        $('#addQuestionModal').modal('show');
                    }
                }
            });
        }

        function deleteQuestion(id) {
            Swal.fire({
                title: 'Hapus Soal?',
                text: "Soal dan semua jawaban terkait akan dihapus!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#f1416c',
                cancelButtonColor: '#e4e6ef',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `/admin/interview-questions/${id}`,
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function(response) {
                            if (response.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Terhapus',
                                    text: response.message,
                                    timer: 2000,
                                    showConfirmButton: false
                                });
                                loadQuestions(currentJenjangId);
                            }
                        },
                        error: function(xhr) {
                            const message = xhr.responseJSON?.message || 'Gagal menghapus soal';
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: message,
                                confirmButtonColor: '#009ef7'
                            });
                        }
                    });
                }
            });
        }

        function resetForm() {
            editMode = false;
            optionCounter = 0;
            $('#modalTitle').text('Tambah Soal Wawancara');
            $('#questionForm')[0].reset();
            $('#question_id').val('');
            @if (isset($adminJenjangId) && $adminJenjangId)
                // Keep jenjang_id disabled for admin jenjang
                $('#jenjang_id').val({{ $adminJenjangId }}).prop('disabled', true);
                if ($('input[name="jenjang_id"][type="hidden"]').length === 0) {
                    $('#jenjang_id').after('<input type="hidden" name="jenjang_id" value="{{ $adminJenjangId }}">');
                }
            @else
                $('#jenjang_id').prop('disabled', false);
            @endif
            $('#options-list').empty();
            $('#options-container').hide();
        }

        function showEmptyState() {
            $('#questions-container').html(`
            <div class="text-center text-muted py-10">
                <i class="ki-outline ki-information-3 fs-5x mb-5"></i>
                <p>Pilih jenjang untuk melihat soal wawancara</p>
            </div>
        `);
        }

        // Drag and Drop functionality
        let draggableInstance;

        function initDraggable() {
            const container = document.querySelector("#questions-sortable-container");
            if (!container) return;

            if (typeof Draggable !== "undefined" && Draggable.Sortable) {
                try {
                    draggableInstance = new Draggable.Sortable(container, {
                        draggable: ".draggable",
                        handle: ".draggable .draggable-handle",
                        mirror: {
                            appendTo: "body",
                            constrainDimensions: true
                        }
                    });

                    draggableInstance.on("sortable:stop", function(evt) {
                        requestAnimationFrame(function() {
                            updateQuestionsOrder();
                        });
                    });
                } catch (e) {
                    console.error("Error initializing draggable:", e);
                }
            }
        }

        function updateQuestionsOrder() {
            const items = $("#questions-sortable-container .question-card.draggable");
            const updates = [];

            items.each(function(index) {
                const questionId = $(this).data("question-id");
                const newOrder = index;

                $(this).attr("data-order", newOrder);
                // Update badge number
                $(this).find('.badge-light-primary').text(index + 1);

                updates.push({
                    question_id: questionId,
                    order: newOrder
                });
            });

            if (updates.length > 0 && currentJenjangId) {
                $.ajax({
                    url: `/admin/interview-questions/${currentJenjangId}/update-order`,
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    data: {
                        questions: updates
                    },
                    success: function(response) {
                        if (response.success) {
                            // Show success toast quietly
                            const Toast = Swal.mixin({
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false,
                                timer: 2000,
                                timerProgressBar: true
                            });
                            Toast.fire({
                                icon: 'success',
                                title: response.message
                            });
                        }
                    },
                    error: function(xhr) {
                        console.error('Error updating order:', xhr);
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: 'Gagal mengupdate urutan soal',
                            confirmButtonColor: '#009ef7'
                        });
                    }
                });
            }
        }
    </script>
    <script src="{{ asset('assets/plugins/custom/draggable/draggable.bundle.js') }}"></script>
@endpush
