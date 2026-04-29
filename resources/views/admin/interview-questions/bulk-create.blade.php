@extends('layouts.main')

@section('content')
    <div class="d-flex flex-column flex-column-fluid">
        <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
            <div id="kt_app_toolbar_container" class="app-container container-fluid d-flex flex-stack">
                <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                    <h1 class="page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">
                        Tambah Soal Wawancara
                    </h1>
                    <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                        <li class="breadcrumb-item text-muted">
                            <a href="{{ route('admin.dashboard') }}" class="text-muted text-hover-primary">Home</a>
                        </li>
                        <li class="breadcrumb-item">
                            <span class="bullet bg-gray-500 w-5px h-2px"></span>
                        </li>
                        <li class="breadcrumb-item text-muted">
                            <a href="{{ route('admin.interview-questions.index') }}"
                                class="text-muted text-hover-primary">Soal Wawancara</a>
                        </li>
                        <li class="breadcrumb-item">
                            <span class="bullet bg-gray-500 w-5px h-2px"></span>
                        </li>
                        <li class="breadcrumb-item text-muted">Tambah Soal</li>
                    </ul>
                </div>
                <div class="d-flex align-items-center gap-2 gap-lg-3">
                    <a href="{{ route('admin.interview-questions.index') }}" class="btn btn-sm btn-light-primary">
                        <i class="ki-outline ki-arrow-left fs-3"></i>
                        Kembali
                    </a>
                </div>
            </div>
        </div>

        <div id="kt_app_content" class="app-content flex-column-fluid">
            <div id="kt_app_content_container" class="app-container container-fluid">
                <div class="card">
                    <div class="card-header border-0 pt-6">
                        <div class="card-title">
                            <div class="d-flex align-items-center">
                                <i class="ki-outline ki-questionnaire-tablet fs-2x text-primary me-3"></i>
                                <div>
                                    <h3 class="fw-bold m-0">Form Input Soal</h3>
                                    <span class="text-muted fs-7">Tambah soal wawancara dengan mudah</span>
                                </div>
                            </div>
                        </div>
                        <div class="card-toolbar">
                            <span class="badge badge-light-primary fs-5" id="question-counter">0 Soal</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <form id="bulkInsertForm">
                            <div class="mb-10">
                                <label class="form-label required fs-5 fw-bold text-gray-700 mb-3">Pilih Jenjang</label>
                                <select class="form-select form-select-lg form-select-solid" id="jenjang_id"
                                    name="jenjang_id" required>
                                    <option value="">-- Pilih Jenjang --</option>
                                    @foreach ($jenjangs as $jenjang)
                                        <option value="{{ $jenjang->id }}">{{ $jenjang->jenjang }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="separator separator-dashed my-10"></div>

                            <div class="notice d-flex bg-light-info rounded border-info border border-dashed p-6 mb-8">
                                <i class="ki-outline ki-information-5 fs-2tx text-info me-4"></i>
                                <div class="d-flex flex-stack flex-grow-1">
                                    <div class="fw-semibold">
                                        <h4 class="text-gray-900 fw-bold mb-3">Jenis Tipe Soal</h4>
                                        <div class="row g-4">
                                            <div class="col-md-6">
                                                <div class="d-flex align-items-start mb-3">
                                                    <span class="badge badge-circle badge-light-primary me-3">
                                                        <i class="ki-outline ki-text fs-5"></i>
                                                    </span>
                                                    <div>
                                                        <h6 class="text-gray-900 fw-bold mb-1">Isian Singkat</h6>
                                                        <span class="text-gray-700 fs-7">Jawaban berupa teks pendek (1
                                                            baris), seperti nama, nomor, atau kata singkat.</span>
                                                    </div>
                                                </div>
                                                <div class="d-flex align-items-start">
                                                    <span class="badge badge-circle badge-light-info me-3">
                                                        <i class="ki-outline ki-pencil fs-5"></i>
                                                    </span>
                                                    <div>
                                                        <h6 class="text-gray-900 fw-bold mb-1">Uraian</h6>
                                                        <span class="text-gray-700 fs-7">Jawaban berupa teks panjang
                                                            (multi-baris), seperti cerita, pendapat, atau essay.</span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="d-flex align-items-start mb-3">
                                                    <span class="badge badge-circle badge-light-success me-3">
                                                        <i class="ki-outline ki-questionnaire-tablet fs-5"></i>
                                                    </span>
                                                    <div>
                                                        <h6 class="text-gray-900 fw-bold mb-1">Pilih Satu</h6>
                                                        <span class="text-gray-700 fs-7">Pilihan ganda dengan 1 jawaban
                                                            benar (radio button). User hanya bisa memilih 1 opsi.</span>
                                                    </div>
                                                </div>
                                                <div class="d-flex align-items-start">
                                                    <span class="badge badge-circle badge-light-warning me-3">
                                                        <i class="ki-outline ki-row-horizontal fs-5"></i>
                                                    </span>
                                                    <div>
                                                        <h6 class="text-gray-900 fw-bold mb-1">Pilih Banyak</h6>
                                                        <span class="text-gray-700 fs-7">Pilihan ganda dengan bisa lebih
                                                            dari 1 jawaban benar (checkbox). User bisa memilih banyak
                                                            opsi.</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex align-items-center justify-content-between mb-5">
                                <div>
                                    <h4 class="fw-bold text-gray-800 mb-1">Daftar Soal</h4>
                                    <span class="text-muted fs-7">Klik tombol di bawah untuk menambah soal. Menandai jawaban
                                        benar bersifat opsional.</span>
                                </div>
                                <div>
                                    <button type="button" class="btn btn-light-primary btn-sm me-2" id="addTextBtn">
                                        <i class="ki-outline ki-text fs-4"></i>
                                        Isian Singkat
                                    </button>
                                    <button type="button" class="btn btn-light-info btn-sm me-2" id="addTextareaBtn">
                                        <i class="ki-outline ki-pencil fs-4"></i>
                                        Uraian
                                    </button>
                                    <button type="button" class="btn btn-light-success btn-sm me-2" id="addRadioBtn">
                                        <i class="ki-outline ki-questionnaire-tablet fs-4"></i>
                                        Pilih Satu
                                    </button>
                                    <button type="button" class="btn btn-light-warning btn-sm" id="addCheckboxBtn">
                                        <i class="ki-outline ki-row-horizontal fs-4"></i>
                                        Pilih Banyak
                                    </button>
                                </div>
                            </div>

                            <div id="questions-container" class="mb-10"></div>

                            <div id="empty-state" class="text-center py-15">
                                <i class="ki-outline ki-questionnaire-tablet fs-5x text-gray-400 mb-5"></i>
                                <h3 class="text-gray-600 fw-semibold mb-2">Belum Ada Soal</h3>
                                <p class="text-muted fs-6">Klik tombol di atas untuk mulai menambahkan soal wawancara</p>
                            </div>

                            <div id="bottom-add-buttons" class="text-center mb-10" style="display: none;">
                                <button type="button" class="btn btn-light-primary me-2" id="addTextBtnBottom">
                                    <i class="ki-outline ki-text fs-4"></i>
                                    Isian Singkat
                                </button>
                                <button type="button" class="btn btn-light-info me-2" id="addTextareaBtnBottom">
                                    <i class="ki-outline ki-pencil fs-4"></i>
                                    Uraian
                                </button>
                                <button type="button" class="btn btn-light-success me-2" id="addRadioBtnBottom">
                                    <i class="ki-outline ki-questionnaire-tablet fs-4"></i>
                                    Pilih Satu
                                </button>
                                <button type="button" class="btn btn-light-warning" id="addCheckboxBtnBottom">
                                    <i class="ki-outline ki-row-horizontal fs-4"></i>
                                    Pilih Banyak
                                </button>
                            </div>

                            <div class="separator separator-dashed my-10"></div>

                            <div class="d-flex justify-content-end">
                                <button type="submit" class="btn btn-primary btn-lg" id="submitBtn" disabled>
                                    <i class="ki-outline ki-check fs-2"></i>
                                    Simpan Semua Soal
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        let questionIndex = 0;
        let questions = [];
        let draggableInstance;

        $(document).ready(function() {
            // Add Text Question (Top)
            $('#addTextBtn').on('click', function() {
                addQuestion('text');
            });

            // Add Textarea Question (Top)
            $('#addTextareaBtn').on('click', function() {
                addQuestion('textarea');
            });

            // Add Radio Question (Top)
            $('#addRadioBtn').on('click', function() {
                addQuestion('radio');
            });

            // Add Checkbox Question (Top)
            $('#addCheckboxBtn').on('click', function() {
                addQuestion('checkbox');
            });

            // Add Text Question (Bottom)
            $('#addTextBtnBottom').on('click', function() {
                addQuestion('text');
            });

            // Add Textarea Question (Bottom)
            $('#addTextareaBtnBottom').on('click', function() {
                addQuestion('textarea');
            });

            // Add Radio Question (Bottom)
            $('#addRadioBtnBottom').on('click', function() {
                addQuestion('radio');
            });

            // Add Checkbox Question (Bottom)
            $('#addCheckboxBtnBottom').on('click', function() {
                addQuestion('checkbox');
            });

            // Submit form
            $('#bulkInsertForm').on('submit', function(e) {
                e.preventDefault();
                bulkInsertQuestions();
            });

            // Initialize Sortable with delay to ensure Draggable is loaded
            setTimeout(function() {
                initSortable();
            }, 100);
        });

        function addQuestion(type) {
            questionIndex++;
            const hasOptions = (type === 'radio' || type === 'checkbox');
            const question = {
                id: questionIndex,
                type: type,
                text: '',
                multiple_answers: type === 'checkbox', // true for checkbox, false for others
                options: hasOptions ? [{
                        text: '',
                        is_correct: false // Explicitly false
                    },
                    {
                        text: '',
                        is_correct: false // Explicitly false
                    }
                ] : []
            };

            questions.push(question);
            renderQuestion(question);
            updateUI();

            // Reinit sortable after adding new question
            reinitSortable();

            // Auto scroll to new question with smooth animation
            setTimeout(function() {
                const newQuestionElement = $(`.question-item[data-question-id="${question.id}"]`);
                if (newQuestionElement.length) {
                    $('html, body').animate({
                        scrollTop: newQuestionElement.offset().top - 100
                    }, 500);

                    // Add highlight animation
                    newQuestionElement.addClass('highlight-new');
                    setTimeout(function() {
                        newQuestionElement.removeClass('highlight-new');
                    }, 2000);
                }
            }, 100);
        }

        function renderQuestion(question) {
            const hasOptions = (question.type === 'radio' || question.type === 'checkbox');

            let badgeClass, icon, typeLabel;
            switch (question.type) {
                case 'text':
                    badgeClass = 'badge-light-primary';
                    icon = 'ki-text';
                    typeLabel = 'Isian Singkat';
                    break;
                case 'textarea':
                    badgeClass = 'badge-light-info';
                    icon = 'ki-pencil';
                    typeLabel = 'Uraian';
                    break;
                case 'radio':
                    badgeClass = 'badge-light-success';
                    icon = 'ki-questionnaire-tablet';
                    typeLabel = 'Pilih Satu';
                    break;
                case 'checkbox':
                    badgeClass = 'badge-light-warning';
                    icon = 'ki-row-horizontal';
                    typeLabel = 'Pilih Banyak';
                    break;
                default:
                    badgeClass = 'badge-light-secondary';
                    icon = 'ki-question';
                    typeLabel = 'Unknown';
            }

            const questionHtml = `
            <div class="card border border-dashed border-gray-300 mb-5 question-item" data-question-id="${question.id}">
                <div class="card-body p-6">
                    <div class="d-flex align-items-center justify-content-between mb-5">
                        <div class="d-flex align-items-center">
                            <div class="btn btn-icon btn-light-primary btn-sm me-3 drag-handle" style="cursor: move;">
                                <i class="ki-outline ki-menu fs-3"></i>
                            </div>
                            <div>
                                <span class="badge ${badgeClass} fs-7 fw-semibold">
                                    <i class="ki-outline ${icon} fs-6 me-1"></i>${typeLabel}
                                </span>
                            </div>
                        </div>
                        <div>
                            <button type="button" class="btn btn-icon btn-light-danger btn-sm delete-question" data-question-id="${question.id}">
                                <i class="ki-outline ki-trash fs-3"></i>
                            </button>
                        </div>
                    </div>

                    <div class="mb-5">
                        <label class="form-label required fw-bold text-gray-700">Pertanyaan</label>
                        <textarea class="form-control form-control-solid question-text" data-question-id="${question.id}" rows="3" required placeholder="Masukkan pertanyaan...">${question.text}</textarea>
                    </div>

                    ${hasOptions ? renderOptionsForm(question) : ''}
                </div>
            </div>
            `;

            $('#questions-container').append(questionHtml);

            // Bind events
            $(`.question-text[data-question-id="${question.id}"]`).on('input', function() {
                updateQuestionText(question.id, $(this).val());
            });

            $(`.delete-question[data-question-id="${question.id}"]`).on('click', function() {
                deleteQuestion(question.id);
            });

            if (hasOptions) {
                bindOptionEvents(question.id);
            }
        }

        function renderOptionsForm(question) {
            const isRadio = question.type === 'radio';
            const inputType = isRadio ? 'radio' : 'checkbox';
            const inputName = isRadio ? `correct_${question.id}` : '';

            let html = '<div class="options-container" data-question-id="' + question.id + '">';
            html += '<div class="d-flex align-items-center justify-content-between mb-3">';
            html += '<label class="form-label required fw-bold text-gray-700 mb-0">Pilihan Jawaban</label>';
            html += '<span class="badge badge-light-info fs-8">Jawaban benar opsional</span>';
            html += '</div>';

            question.options.forEach((option, index) => {
                const letter = String.fromCharCode(65 + index);
                html += `
                <div class="d-flex align-items-center mb-3 option-item" data-option-index="${index}">
                    <span class="badge badge-light-primary me-3 fs-6 fw-bold">${letter}</span>
                    <input type="text" class="form-control form-control-solid option-text flex-grow-1 me-3" 
                        data-question-id="${question.id}" 
                        data-option-index="${index}" 
                        value="${option.text}" 
                        placeholder="Masukkan pilihan jawaban..." 
                        required>
                    <div class="form-check form-check-custom form-check-solid me-3">
                        <input class="form-check-input option-correct" type="${inputType}" 
                            ${isRadio ? `name="${inputName}"` : ''}
                            data-question-id="${question.id}" 
                            data-option-index="${index}"
                            ${option.is_correct ? 'checked' : ''}>
                        <label class="form-check-label text-gray-700 fs-7">
                            Benar
                        </label>
                    </div>
                    ${question.options.length > 2 ? `
                                                                        <button type="button" class="btn btn-icon btn-light-danger btn-sm delete-option" 
                                                                            data-question-id="${question.id}" 
                                                                            data-option-index="${index}">
                                                                            <i class="ki-outline ki-trash fs-4"></i>
                                                                        </button>
                                                                        ` : '<div style="width: 36px;"></div>'}
                </div>
                `;
            });

            html += `
            <div class="mt-3">
                <button type="button" class="btn btn-sm btn-light-primary add-option" data-question-id="${question.id}">
                    <i class="ki-outline ki-plus fs-3"></i>
                    Tambah Pilihan
                </button>
            </div>
            `;

            html += '</div>';
            return html;
        }

        function bindOptionEvents(questionId) {
            // Option text change
            $(`.option-text[data-question-id="${questionId}"]`).on('input', function() {
                const optionIndex = $(this).data('option-index');
                updateOptionText(questionId, optionIndex, $(this).val());
            });

            // Option correct change
            $(`.option-correct[data-question-id="${questionId}"]`).on('change', function() {
                const optionIndex = $(this).data('option-index');
                const isChecked = $(this).is(':checked');
                updateOptionCorrect(questionId, optionIndex, isChecked);
            });

            // Add option
            $(`.add-option[data-question-id="${questionId}"]`).on('click', function() {
                addOption(questionId);
            });

            // Delete option
            $(`.delete-option[data-question-id="${questionId}"]`).on('click', function() {
                const optionIndex = $(this).data('option-index');
                deleteOption(questionId, optionIndex);
            });
        }

        function updateQuestionText(questionId, text) {
            const question = questions.find(q => q.id === questionId);
            if (question) {
                question.text = text;
            }
        }

        function updateOptionText(questionId, optionIndex, text) {
            const question = questions.find(q => q.id === questionId);
            if (question && question.options[optionIndex]) {
                question.options[optionIndex].text = text;
                // Ensure is_correct is always a boolean
                if (typeof question.options[optionIndex].is_correct === 'undefined') {
                    question.options[optionIndex].is_correct = false;
                }
            }
        }

        function updateOptionCorrect(questionId, optionIndex, isChecked) {
            const question = questions.find(q => q.id === questionId);
            if (question && question.options) {
                if (question.type === 'radio') {
                    // For radio: only one can be selected
                    question.options.forEach((opt, idx) => {
                        opt.is_correct = (idx === optionIndex) ? true : false;
                    });
                } else if (question.type === 'checkbox') {
                    // For checkbox: multiple can be selected
                    if (question.options[optionIndex]) {
                        question.options[optionIndex].is_correct = isChecked;
                    }
                }
            }
        }

        function addOption(questionId) {
            const question = questions.find(q => q.id === questionId);
            if (question) {
                question.options.push({
                    text: '',
                    is_correct: false // Explicitly set to false
                });
                refreshQuestion(questionId);
            }
        }

        function deleteOption(questionId, optionIndex) {
            const question = questions.find(q => q.id === questionId);
            if (question && question.options.length > 2) {
                question.options.splice(optionIndex, 1);
                // Ensure all remaining options have valid is_correct boolean
                question.options.forEach(opt => {
                    if (typeof opt.is_correct === 'undefined') {
                        opt.is_correct = false;
                    }
                });
                refreshQuestion(questionId);
            }
        }

        function deleteQuestion(questionId) {
            Swal.fire({
                title: 'Hapus Soal?',
                text: 'Soal akan dihapus dari daftar',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#f1416c',
                cancelButtonColor: '#e4e6ef',
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    questions = questions.filter(q => q.id !== questionId);
                    $(`.question-item[data-question-id="${questionId}"]`).fadeOut(300, function() {
                        $(this).remove();
                        updateUI();
                        reinitSortable();
                    });
                }
            });
        }

        function reinitSortable() {
            // Destroy existing draggable instance
            if (draggableInstance) {
                draggableInstance.destroy();
            }

            // Reinitialize
            setTimeout(function() {
                initSortable();
            }, 100);
        }

        function refreshQuestion(questionId) {
            const question = questions.find(q => q.id === questionId);
            if (question) {
                const hasOptions = (question.type === 'radio' || question.type === 'checkbox');

                $(`.question-item[data-question-id="${questionId}"]`).replaceWith(function() {
                    let badgeClass, icon, typeLabel;
                    switch (question.type) {
                        case 'text':
                            badgeClass = 'badge-light-primary';
                            icon = 'ki-text';
                            typeLabel = 'Isian Singkat';
                            break;
                        case 'textarea':
                            badgeClass = 'badge-light-info';
                            icon = 'ki-pencil';
                            typeLabel = 'Uraian';
                            break;
                        case 'radio':
                            badgeClass = 'badge-light-success';
                            icon = 'ki-questionnaire-tablet';
                            typeLabel = 'Pilih Satu';
                            break;
                        case 'checkbox':
                            badgeClass = 'badge-light-warning';
                            icon = 'ki-row-horizontal';
                            typeLabel = 'Pilih Banyak';
                            break;
                        default:
                            badgeClass = 'badge-light-secondary';
                            icon = 'ki-question';
                            typeLabel = 'Unknown';
                    }

                    const questionHtml = `
                    <div class="card border border-dashed border-gray-300 mb-5 question-item" data-question-id="${question.id}">
                        <div class="card-body p-6">
                            <div class="d-flex align-items-center justify-content-between mb-5">
                                <div class="d-flex align-items-center">
                                    <div class="btn btn-icon btn-light-primary btn-sm me-3 drag-handle" style="cursor: move;">
                                        <i class="ki-outline ki-menu fs-3"></i>
                                    </div>
                                    <div>
                                        <span class="badge ${badgeClass} fs-7 fw-semibold">
                                            <i class="ki-outline ${icon} fs-6 me-1"></i>${typeLabel}
                                        </span>
                                    </div>
                                </div>
                                <div>
                                    <button type="button" class="btn btn-icon btn-light-danger btn-sm delete-question" data-question-id="${question.id}">
                                        <i class="ki-outline ki-trash fs-3"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="mb-5">
                                <label class="form-label required fw-bold text-gray-700">Pertanyaan</label>
                                <textarea class="form-control form-control-solid question-text" data-question-id="${question.id}" rows="3" required placeholder="Masukkan pertanyaan...">${question.text}</textarea>
                            </div>

                            ${hasOptions ? renderOptionsForm(question) : ''}
                        </div>
                    </div>
                    `;
                    return questionHtml;
                });

                // Re-bind events
                $(`.question-text[data-question-id="${question.id}"]`).on('input', function() {
                    updateQuestionText(question.id, $(this).val());
                });

                $(`.delete-question[data-question-id="${question.id}"]`).on('click', function() {
                    deleteQuestion(question.id);
                });

                if (hasOptions) {
                    bindOptionEvents(question.id);
                }

                // Reinit sortable after refresh
                reinitSortable();
            }
        }

        function updateUI() {
            const count = questions.length;
            $('#question-counter').text(`${count} Soal`);

            if (count > 0) {
                $('#empty-state').hide();
                $('#bottom-add-buttons').show();
                $('#submitBtn').prop('disabled', false);
            } else {
                $('#empty-state').show();
                $('#bottom-add-buttons').hide();
                $('#submitBtn').prop('disabled', true);
            }
        }

        function initSortable() {
            const container = document.getElementById('questions-container');

            if (!container) {
                return;
            }

            // Check if Draggable library is loaded
            if (typeof Draggable === 'undefined' || !Draggable.Sortable) {
                console.warn('Draggable library not loaded, drag & drop disabled');
                $('.drag-handle').hide();
                return;
            }

            try {
                draggableInstance = new Draggable.Sortable(container, {
                    draggable: '.question-item',
                    handle: '.drag-handle',
                    mirror: {
                        appendTo: 'body',
                        constrainDimensions: true
                    }
                });

                // Listen to sortable:stop event
                draggableInstance.on('sortable:stop', function(evt) {
                    // Use requestAnimationFrame to ensure DOM is updated
                    requestAnimationFrame(function() {
                        // Update questions array based on new DOM order
                        const newQuestions = [];
                        $('.question-item').each(function() {
                            const questionId = parseInt($(this).data('question-id'));
                            const question = questions.find(q => q.id === questionId);
                            if (question) {
                                newQuestions.push(question);
                            }
                        });
                        questions = newQuestions;
                    });
                });
            } catch (e) {
                console.error('Error initializing draggable:', e.message);
                $('.drag-handle').hide();
            }
        }

        function validateQuestions() {
            for (let i = 0; i < questions.length; i++) {
                const q = questions[i];
                const num = i + 1;

                if (!q.text || q.text.trim() === '') {
                    return {
                        valid: false,
                        message: `Soal ke-${num}: Pertanyaan tidak boleh kosong`
                    };
                }

                if (q.type === 'radio' || q.type === 'checkbox') {
                    if (q.options.length < 2) {
                        return {
                            valid: false,
                            message: `Soal ke-${num}: ${q.type === 'radio' ? 'Pilih Satu' : 'Pilih Banyak'} harus memiliki minimal 2 opsi`
                        };
                    }

                    for (let j = 0; j < q.options.length; j++) {
                        if (!q.options[j].text || q.options[j].text.trim() === '') {
                            const letter = String.fromCharCode(65 + j);
                            return {
                                valid: false,
                                message: `Soal ke-${num}, Opsi ${letter}: Pilihan tidak boleh kosong`
                            };
                        }
                    }
                }
            }

            return {
                valid: true
            };
        }

        function bulkInsertQuestions() {
            const jenjangId = $('#jenjang_id').val();

            if (!jenjangId) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Perhatian',
                    text: 'Pilih jenjang terlebih dahulu',
                    confirmButtonColor: '#009ef7'
                });
                return;
            }

            if (questions.length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Perhatian',
                    text: 'Tambahkan minimal satu soal',
                    confirmButtonColor: '#009ef7'
                });
                return;
            }

            // Validate questions
            const validation = validateQuestions();
            if (!validation.valid) {
                Swal.fire({
                    icon: 'error',
                    title: 'Validasi Gagal',
                    text: validation.message,
                    confirmButtonColor: '#009ef7'
                });
                return;
            }

            // Prepare data
            const questionsData = questions.map(q => {
                const data = {
                    question_text: q.text.trim(),
                    question_type: q.type,
                    multiple_answers: q.type === 'checkbox' ? true : false
                };

                if (q.type === 'radio' || q.type === 'checkbox') {
                    data.options = q.options.map(opt => {
                        // Ensure is_correct is strictly boolean true or false
                        let isCorrect = false;
                        if (opt.is_correct === true || opt.is_correct === 'true' || opt.is_correct === 1) {
                            isCorrect = true;
                        }

                        return {
                            option_text: opt.text.trim(),
                            is_correct: isCorrect
                        };
                    });
                }

                return data;
            });

            // Debug: Log data before sending
            console.log('Sending questions data:', JSON.stringify(questionsData, null, 2));

            // Disable submit button
            const submitBtn = $('#submitBtn');
            submitBtn.prop('disabled', true);
            const originalHtml = submitBtn.html();
            submitBtn.html('<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...');

            // Show loading
            Swal.fire({
                title: 'Menyimpan Data',
                html: '<div class="text-gray-600">Mohon tunggu, sedang memproses ' + questions.length +
                    ' soal...</div>',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            $.ajax({
                url: '/admin/interview-questions/bulk',
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                contentType: 'application/json',
                data: JSON.stringify({
                    jenjang_id: parseInt(jenjangId),
                    questions: questionsData
                }),
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            html: `<div class="text-gray-600">${response.message}</div>`,
                            confirmButtonText: '<i class="ki-outline ki-eye fs-3 me-1"></i>Lihat Soal',
                            confirmButtonColor: '#009ef7'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.location.href =
                                    '{{ route('admin.interview-questions.index') }}';
                            }
                        });
                    }
                },
                error: function(xhr) {
                    const message = xhr.responseJSON?.message || 'Gagal menyimpan soal';
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        html: `<div class="text-gray-600">${message}</div>`,
                        confirmButtonColor: '#009ef7'
                    });

                    // Re-enable submit button
                    submitBtn.prop('disabled', false);
                    submitBtn.html(originalHtml);
                }
            });
        }
    </script>

    <script src="{{ asset('assets/plugins/custom/draggable/draggable.bundle.js') }}"></script>
@endpush

@push('styles')
    <style>
        .question-item {
            transition: opacity 0.2s, box-shadow 0.3s;
        }

        .question-item.draggable-source--is-dragging {
            opacity: 0.5;
            background-color: #f0f0f0;
        }

        .question-item.draggable-source--placed {
            opacity: 1;
        }

        .question-item.highlight-new {
            box-shadow: 0 0 0 3px rgba(0, 158, 247, 0.3);
            animation: pulse-highlight 1s ease-in-out;
        }

        @keyframes pulse-highlight {
            0% {
                box-shadow: 0 0 0 0 rgba(0, 158, 247, 0.5);
            }

            50% {
                box-shadow: 0 0 0 8px rgba(0, 158, 247, 0.1);
            }

            100% {
                box-shadow: 0 0 0 3px rgba(0, 158, 247, 0.3);
            }
        }

        .drag-handle {
            cursor: move !important;
        }

        .drag-handle:hover {
            background-color: #e8f4ff !important;
        }
    </style>
@endpush
