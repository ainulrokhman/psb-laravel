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

{{-- Modal untuk Fields per Step --}}
@foreach ($steps as $step)
    @php
        $stepFields = $fieldConfigs->get($step->id, collect());
        // Sort stepFields berdasarkan field_order untuk memastikan urutan benar
        $stepFields = $stepFields->sortBy('field_order');

        $defaultFields = \App\Models\ProfileFieldConfig::where('step_id', $step->id)
            ->whereNull('jenjang_id')
            ->ordered()
            ->get();

        // Merge: field dinamis override field default jika field_name sama
        $allFields = collect();
        $processedFieldNames = [];

        // Pertama, tambahkan field dinamis (spesifik jenjang)
        foreach ($stepFields as $field) {
            if ($field->jenjang_id == $jenjang->id) {
                $allFields->push($field);
                $processedFieldNames[] = $field->field_name;
            }
        }

        // Kemudian, tambahkan field default yang belum ada di field dinamis
        foreach ($defaultFields as $field) {
            if (!in_array($field->field_name, $processedFieldNames)) {
                $allFields->push($field);
            }
        }

        // Sort semua field berdasarkan field_order setelah merge
        $allFields = $allFields->sortBy('field_order')->values();
    @endphp
    <div class="modal fade" tabindex="-1" id="modal-fields-{{ $step->id }}">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title">Fields untuk Step: {{ $step->step_name }}</h3>
                    <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal">
                        <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                    </div>
                </div>
                <div class="modal-body">
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered" id="fields-table-{{ $step->id }}">
                            <thead>
                                <tr>
                                    <th style="width: 40px;"></th>
                                    <th>Field Name</th>
                                    <th>Label</th>
                                    <th>Type</th>
                                    <th>Required</th>
                                    <th>Visible</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="draggable-zone" id="fields-tbody-{{ $step->id }}">
                                @foreach ($allFields as $field)
                                    @php
                                        // Field yang ditampilkan sudah merupakan field dinamis jika ada, atau default jika tidak ada
                                        // Jadi langsung gunakan nilai dari field ini
                                        $isRequired = $field->is_required;
                                        $isVisible = $field->is_visible;
                                        $fieldOrder = $field->field_order;
                                        $isDynamicField = $field->jenjang_id == $jenjang->id;
                                    @endphp
                                    <tr class="draggable" data-field-id="{{ $field->id }}"
                                        data-step-id="{{ $step->id }}" data-field-order="{{ $fieldOrder }}">
                                        <td class="text-center draggable-handle" style="cursor: move;">
                                            <i class="ki-outline ki-menu text-gray-500 fs-2"></i>
                                        </td>
                                        <td>{{ $field->field_name }}</td>
                                        <td>{{ $field->field_label }}</td>
                                        <td>
                                            <span
                                                class="badge badge-{{ $field->field_type === 'file' ? 'warning' : ($field->field_type === 'select' ? 'info' : ($field->field_type === 'divider' ? 'dark' : ($field->field_type === 'image' ? 'success' : 'secondary'))) }}">
                                                {{ $field->field_type }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input field-required-toggle" type="checkbox"
                                                    data-field-id="{{ $field->id }}"
                                                    {{ $isRequired ? 'checked' : '' }}>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input field-visible-toggle" type="checkbox"
                                                    data-field-id="{{ $field->id }}"
                                                    {{ $isVisible ? 'checked' : '' }}>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <button class="btn btn-sm btn-primary edit-field-btn"
                                                    data-field-id="{{ $field->id }}"
                                                    data-step-id="{{ $step->id }}"
                                                    data-field-name="{{ $field->field_name }}"
                                                    data-field-label="{{ $field->field_label }}"
                                                    data-field-type="{{ $field->field_type }}"
                                                    data-is-required="{{ $isRequired ? 1 : 0 }}"
                                                    data-is-visible="{{ $isVisible ? 1 : 0 }}"
                                                    data-field-order="{{ $fieldOrder }}"
                                                    data-placeholder="{{ $field->placeholder ?? '' }}"
                                                    data-tooltip="{{ $field->tooltip ?? '' }}"
                                                    data-validation-rules="{{ is_string($field->validation_rules) ? $field->validation_rules : json_encode($field->validation_rules ?? []) }}"
                                                    data-options="{{ is_string($field->options) ? $field->options : json_encode($field->options ?? []) }}">
                                                    <i class="ki-outline ki-pencil"></i> Edit
                                                </button>
                                                <button class="btn btn-sm btn-info duplicate-field-btn"
                                                    data-field-id="{{ $field->id }}"
                                                    data-step-id="{{ $step->id }}"
                                                    data-field-name="{{ $field->field_name }}"
                                                    data-field-label="{{ $field->field_label }}"
                                                    data-field-type="{{ $field->field_type }}"
                                                    data-is-required="{{ $isRequired ? 1 : 0 }}"
                                                    data-is-visible="{{ $isVisible ? 1 : 0 }}"
                                                    data-field-order="{{ $fieldOrder }}"
                                                    data-placeholder="{{ $field->placeholder ?? '' }}"
                                                    data-tooltip="{{ $field->tooltip ?? '' }}"
                                                    data-validation-rules="{{ is_string($field->validation_rules) ? $field->validation_rules : json_encode($field->validation_rules ?? []) }}"
                                                    data-options="{{ is_string($field->options) ? $field->options : json_encode($field->options ?? []) }}"
                                                    title="Duplicate Field">
                                                    <i class="ki-outline ki-copy"></i> Duplicate
                                                </button>
                                                <button class="btn btn-sm btn-danger delete-field-btn"
                                                    data-field-id="{{ $field->id }}"
                                                    data-field-name="{{ $field->field_name }}">
                                                    <i class="ki-outline ki-trash"></i> Hapus
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal"
                        data-bs-target="#modal-add-field-{{ $step->id }}" data-bs-dismiss="modal">
                        <i class="ki-outline ki-plus"></i> Tambah Field
                    </button>
                </div>
            </div>
        </div>
    </div>
@endforeach

{{-- Modal Tambah Step --}}
<div class="modal fade" tabindex="-1" id="modal-add-step">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Tambah Step Baru</h3>
                <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                </div>
            </div>
            <form id="form-add-step">
                @csrf
                <div class="modal-body">
                    <div class="mb-5">
                        <label class="form-label">Step Slug <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="step_slug" required
                            placeholder="santri6, wali4, dll">
                        <div class="form-text">Harus unik, gunakan format: santri6, wali4, custom_step</div>
                    </div>
                    <div class="mb-5">
                        <label class="form-label">Nama Step <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="step_name" required
                            placeholder="Data Tambahan">
                    </div>
                    <div class="mb-5">
                        <label class="form-label">Deskripsi</label>
                        <textarea class="form-control" name="step_description" rows="2" placeholder="Deskripsi step"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-5">
                            <label class="form-label">Urutan</label>
                            <input type="number" class="form-control" name="step_order" value="0"
                                min="0">
                        </div>
                        <div class="col-md-6 mb-5">
                            <div class="form-check form-switch mt-8">
                                <input class="form-check-input" type="checkbox" name="is_default" value="1"
                                    id="is_default">
                                <label class="form-check-label" for="is_default">Step Default (untuk semua
                                    jenjang)</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Edit Step --}}
<div class="modal fade" tabindex="-1" id="modal-edit-step">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Edit Step</h3>
                <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                </div>
            </div>
            <form id="form-edit-step">
                @csrf
                <input type="hidden" name="step_id" id="edit_step_id">
                <div class="modal-body">
                    <div class="mb-5">
                        <label class="form-label">Step Slug</label>
                        <input type="text" class="form-control" id="edit_step_slug" readonly>
                        <div class="form-text">Step slug tidak dapat diubah</div>
                    </div>
                    <div class="mb-5">
                        <label class="form-label">Nama Step <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="step_name" id="edit_step_name" required
                            placeholder="Data Tambahan">
                    </div>
                    <div class="mb-5">
                        <label class="form-label">Deskripsi</label>
                        <textarea class="form-control" name="step_description" id="edit_step_description" rows="2"
                            placeholder="Deskripsi step"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-5">
                            <label class="form-label">Urutan</label>
                            <input type="number" class="form-control" name="step_order" id="edit_step_order"
                                min="0">
                        </div>
                        <div class="col-md-6 mb-5">
                            <div class="form-check form-switch mt-8">
                                <input class="form-check-input" type="checkbox" name="is_default" value="1"
                                    id="edit_is_default">
                                <label class="form-check-label" for="edit_is_default">Step Default (untuk semua
                                    jenjang)</label>
                            </div>
                            <div class="form-check form-switch mt-3">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1"
                                    id="edit_is_active">
                                <label class="form-check-label" for="edit_is_active">Aktif</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Edit Field --}}
<div class="modal fade" tabindex="-1" id="modal-edit-field">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="edit_modal_title">Edit Field</h3>
                <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                </div>
            </div>
            <form id="form-edit-field">
                @csrf
                <input type="hidden" name="field_id" id="edit_field_id">
                <input type="hidden" name="is_duplicate" id="edit_is_duplicate" value="0">
                <input type="hidden" name="step_id" id="edit_step_id">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-5">
                            <label class="form-label">Field Name <span class="text-danger"
                                    id="edit_field_name_required" style="display: none;">*</span></label>
                            <input type="text" class="form-control" name="field_name" id="edit_field_name"
                                readonly>
                            <div class="form-text" id="edit_field_name_help">Field name tidak dapat diubah</div>
                        </div>
                        <div class="col-md-6 mb-5">
                            <label class="form-label">Field Label <span class="text-danger"
                                    id="edit_field_label_required">*</span></label>
                            <input type="text" class="form-control" name="field_label" id="edit_field_label"
                                required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-5">
                            <label class="form-label">Field Type <span class="text-danger">*</span></label>
                            <select class="form-select" name="field_type" id="edit_field_type" required>
                                <option value="text">Text</option>
                                <option value="number">Number</option>
                                <option value="email">Email</option>
                                <option value="date">Date</option>
                                <option value="textarea">Textarea</option>
                                <option value="select">Select</option>
                                <option value="file">File</option>
                                <option value="image">Image (Panduan)</option>
                                <option value="divider">Divider (Garis)</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-5">
                            <label class="form-label">Urutan</label>
                            <input type="number" class="form-control" name="field_order" id="edit_field_order"
                                min="0">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-5">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_required" value="1"
                                    id="edit_is_required">
                                <label class="form-check-label" for="edit_is_required">Required</label>
                            </div>
                        </div>
                        <div class="col-md-6 mb-5">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_visible" value="1"
                                    id="edit_is_visible">
                                <label class="form-check-label" for="edit_is_visible">Visible</label>
                            </div>
                        </div>
                    </div>
                    <div class="mb-5" id="edit_options_field" style="display: none;">
                        <label class="form-label">Options (untuk Select)</label>
                        <textarea class="form-control" name="options_json" id="edit_options_json" rows="4"
                            placeholder='[{"value": "option1", "label": "Option 1"}, {"value": "option2", "label": "Option 2"}]'></textarea>
                        <div class="form-text">Format JSON array: [{"value": "val", "label": "Label"}]</div>
                    </div>
                    <div class="mb-5">
                        <label class="form-label">Placeholder</label>
                        <input type="text" class="form-control" name="placeholder" id="edit_placeholder"
                            placeholder="Masukkan...">
                    </div>
                    <div class="mb-5" id="edit_image_upload_field" style="display: none;">
                        <label class="form-label">Upload Gambar Panduan</label>
                        <input type="file" class="form-control" id="edit_image_upload_input" accept="image/*">
                        <div class="form-text">Setelah upload, path otomatis diisi ke Placeholder.</div>
                    </div>
                    <div class="mb-5">
                        <label class="form-label">Tooltip</label>
                        <input type="text" class="form-control" name="tooltip" id="edit_tooltip"
                            placeholder="Informasi tambahan">
                    </div>
                    <div class="mb-5">
                        <label class="form-label">Validation Rules (JSON)</label>
                        <textarea class="form-control" name="validation_rules_json" id="edit_validation_rules_json" rows="3"
                            placeholder='{"min": 10, "max": 255, "pattern": "numeric"}'></textarea>
                        <div class="form-text">Format JSON: {"min": 10, "max": 255, "pattern": "numeric", "mimes":
                            "pdf,jpg", "max_size": 5120}</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="edit_submit_btn">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Tambah Field per Step --}}
@foreach ($steps as $step)
    <div class="modal fade" tabindex="-1" id="modal-add-field-{{ $step->id }}">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title">Tambah Field Baru - {{ $step->step_name }}</h3>
                    <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal">
                        <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span
                                class="path2"></span></i>
                    </div>
                </div>
                <form class="form-add-field" data-step-id="{{ $step->id }}">
                    @csrf
                    <input type="hidden" name="step_id" value="{{ $step->id }}">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-5">
                                <label class="form-label">Field Name <span
                                        class="text-danger field_name_required_{{ $step->id }}">*</span></label>
                                <input type="text" class="form-control" name="field_name"
                                    id="field_name_{{ $step->id }}" required
                                    placeholder="hobi, nomor_kamar, dll">
                                <div class="form-text field_name_help_{{ $step->id }}">Nama field (harus unik per
                                    step)</div>
                            </div>
                            <div class="col-md-6 mb-5">
                                <label class="form-label">Field Label <span
                                        class="text-danger field_label_required_{{ $step->id }}">*</span></label>
                                <input type="text" class="form-control" name="field_label"
                                    id="field_label_{{ $step->id }}" required placeholder="Hobi">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-5">
                                <label class="form-label">Field Type <span class="text-danger">*</span></label>
                                <select class="form-select" name="field_type" required
                                    id="field_type_{{ $step->id }}">
                                    <option value="text">Text</option>
                                    <option value="number">Number</option>
                                    <option value="email">Email</option>
                                    <option value="date">Date</option>
                                    <option value="textarea">Textarea</option>
                                    <option value="select">Select</option>
                                    <option value="file">File</option>
                                    <option value="image">Image (Panduan)</option>
                                    <option value="divider">Divider (Garis)</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-5">
                                <label class="form-label">Urutan</label>
                                <input type="number" class="form-control" name="field_order" value="0"
                                    min="0">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-5">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_required"
                                        value="1" id="is_required_{{ $step->id }}">
                                    <label class="form-check-label"
                                        for="is_required_{{ $step->id }}">Required</label>
                                </div>
                            </div>
                            <div class="col-md-6 mb-5">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_visible" value="1"
                                        id="is_visible_{{ $step->id }}" checked>
                                    <label class="form-check-label"
                                        for="is_visible_{{ $step->id }}">Visible</label>
                                </div>
                            </div>
                        </div>
                        <div class="mb-5" id="options_field_{{ $step->id }}" style="display: none;">
                            <label class="form-label">Options (untuk Select)</label>
                            <textarea class="form-control" name="options_json" rows="4"
                                placeholder='[{"value": "option1", "label": "Option 1"}, {"value": "option2", "label": "Option 2"}]'></textarea>
                            <div class="form-text">Format JSON array: [{"value": "val", "label": "Label"}]</div>
                        </div>
                        <div class="mb-5">
                            <label class="form-label">Placeholder</label>
                            <input type="text" class="form-control" name="placeholder" placeholder="Masukkan...">
                        </div>
                        <div class="mb-5" id="image_upload_field_{{ $step->id }}" style="display: none;">
                            <label class="form-label">Upload Gambar Panduan</label>
                            <input type="file" class="form-control image-upload-input"
                                data-step-id="{{ $step->id }}" accept="image/*">
                            <div class="form-text">Setelah upload, path otomatis diisi ke Placeholder.</div>
                        </div>
                        <div class="mb-5">
                            <label class="form-label">Tooltip</label>
                            <input type="text" class="form-control" name="tooltip"
                                placeholder="Informasi tambahan">
                        </div>
                        <div class="mb-5">
                            <label class="form-label">Validation Rules (JSON)</label>
                            <textarea class="form-control" name="validation_rules_json" rows="3"
                                placeholder='{"min": 10, "max": 255, "pattern": "numeric"}'></textarea>
                            <div class="form-text">Format JSON: {"min": 10, "max": 255, "pattern": "numeric", "mimes":
                                "pdf,jpg", "max_size": 5120}</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach
