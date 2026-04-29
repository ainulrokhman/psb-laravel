"use strict";
var KTBiodataConfigFields = function() {
    var $ = KTBiodataConfigHelpers.getJQuery();
    
    // Refresh fields table
    var refreshFieldsTable = function(stepId) {
        var tbody = $("#fields-tbody-" + stepId);
        tbody.html('<tr><td colspan="7" class="text-center"><i class="fas fa-spinner fa-spin"></i> Memuat data...</td></tr>');
        KTBiodataConfigHelpers.ajaxRequest(
            biodataConfigRoutes.getFields.replace(":stepId", stepId),
            "GET",
            {},
            function(response) {
                if (response.success && response.fields) {
                    var html = "";
                    response.fields.forEach(function(field) {
                        var typeBadge = field.field_type === "file" ? "warning" :
                            field.field_type === "select" ? "info" :
                            field.field_type === "divider" ? "dark" :
                            field.field_type === "image" ? "success" : "secondary";
                        var validationRules = JSON.stringify(field.validation_rules || {}).replace(/"/g, "&quot;");
                        var options = JSON.stringify(field.options || []).replace(/"/g, "&quot;");
                        var fieldName = KTBiodataConfigHelpers.escapeHtml(field.field_name || "");
                        var fieldLabel = KTBiodataConfigHelpers.escapeHtml(field.field_label || "");
                        var placeholder = KTBiodataConfigHelpers.escapeHtml(field.placeholder || "");
                        var tooltip = KTBiodataConfigHelpers.escapeHtml(field.tooltip || "");
                        var deleteBtn = field.is_dynamic ? 
                            '<button class="btn btn-sm btn-danger delete-field-btn" data-field-id="' + field.id + '" data-field-name="' + fieldName + '"><i class="ki-outline ki-trash"></i> Hapus</button>' : "";
                        html += '<tr class="draggable" data-field-id="' + field.id + '" data-step-id="' + stepId + '" data-field-order="' + field.field_order + '">';
                        html += '<td class="text-center draggable-handle" style="cursor: move;"><i class="ki-outline ki-menu text-gray-500 fs-2"></i></td>';
                        html += "<td>" + field.field_name + "</td>";
                        html += "<td>" + field.field_label + "</td>";
                        html += '<td><span class="badge badge-' + typeBadge + '">' + field.field_type + "</span></td>";
                        html += '<td><div class="form-check form-switch"><input class="form-check-input field-required-toggle" type="checkbox" data-field-id="' + field.id + '"' + (field.is_required ? ' checked' : '') + '></div></td>';
                        html += '<td><div class="form-check form-switch"><input class="form-check-input field-visible-toggle" type="checkbox" data-field-id="' + field.id + '"' + (field.is_visible ? ' checked' : '') + '></div></td>';
                        html += '<td><div class="d-flex gap-2">';
                        html += '<button class="btn btn-sm btn-primary edit-field-btn" data-field-id="' + field.id + '" data-step-id="' + stepId + '" data-field-name="' + fieldName + '" data-field-label="' + fieldLabel + '" data-field-type="' + field.field_type + '" data-is-required="' + (field.is_required ? 1 : 0) + '" data-is-visible="' + (field.is_visible ? 1 : 0) + '" data-field-order="' + field.field_order + '" data-placeholder="' + placeholder + '" data-tooltip="' + tooltip + '" data-validation-rules="' + validationRules + '" data-options="' + options + '"><i class="ki-outline ki-pencil"></i> Edit</button>';
                        html += '<button class="btn btn-sm btn-info duplicate-field-btn" data-field-id="' + field.id + '" data-step-id="' + stepId + '" data-field-name="' + fieldName + '" data-field-label="' + fieldLabel + '" data-field-type="' + field.field_type + '" data-is-required="' + (field.is_required ? 1 : 0) + '" data-is-visible="' + (field.is_visible ? 1 : 0) + '" data-field-order="' + field.field_order + '" data-placeholder="' + placeholder + '" data-tooltip="' + tooltip + '" data-validation-rules="' + validationRules + '" data-options="' + options + '" title="Duplicate Field"><i class="ki-outline ki-copy"></i> Duplicate</button>';
                        html += deleteBtn;
                        html += "</div></td>";
                        html += "</tr>";
                    });
                    tbody.html(html);
                    // Initialize draggable untuk fields table setelah refresh
                    initFieldsDraggable(stepId);
                }
            },
            function() {
                tbody.html('<tr><td colspan="7" class="text-center text-danger">Gagal memuat data</td></tr>');
            }
        );
    };
    
    // Initialize draggable untuk fields
    var initFieldsDraggable = function(stepId) {
        var container = document.querySelector("#fields-tbody-" + stepId);
        if (!container || typeof Draggable === "undefined" || !Draggable.Sortable) {
            return;
        }
        
        try {
            // Hapus instance draggable sebelumnya jika ada
            if (container._draggableInstance) {
                container._draggableInstance.destroy();
            }
            
            // Pastikan hanya field dalam container ini yang bisa di-drag
            var draggableInstance = new Draggable.Sortable(container, {
                draggable: "tr.draggable",
                handle: ".draggable-handle",
                mirror: {
                    appendTo: "body",
                    constrainDimensions: true
                }
            });
            
            // Simpan instance untuk bisa di-destroy nanti
            container._draggableInstance = draggableInstance;
            
            // Listen to sortable:stop event (setelah drag benar-benar dilepas)
            draggableInstance.on("sortable:stop", function(evt) {
                // Gunakan requestAnimationFrame untuk memastikan DOM sudah ter-update dengan urutan baru
                requestAnimationFrame(function() {
                    // Ambil urutan SETELAH drag (dari posisi DOM yang sudah ter-update)
                    // Container sudah terbatas pada #fields-tbody-{stepId}, jadi semua field di sini pasti dari step yang sama
                    var items = $("#fields-tbody-" + stepId + " tr.draggable");
                    var updates = [];
                    
                    items.each(function(index) {
                        var fieldId = $(this).data("field-id");
                        var newOrder = index; // Urutan baru berdasarkan posisi di DOM setelah drag
                        
                        // Update data attribute untuk referensi
                        $(this).attr("data-field-order", newOrder);
                        updates.push({
                            field_id: fieldId,
                            field_order: newOrder
                        });
                    });
                    
                    // Simpan urutan ke server (urutan SETELAH drag)
                    updateFieldsOrder(stepId, updates);
                });
            });
        } catch (e) {
            KTBiodataConfigHelpers.showError("Error initializing fields draggable: " + e.message);
        }
    };
    
    // Update fields order to server (batch)
    // Struktur table biodata_field_configs: jenjang_id, step_id, field_name, field_order, is_required, is_visible, dll
    var updateFieldsOrder = function(stepId, updates) {
        if (updates.length === 0) return;
        
        // Format data untuk batch update sesuai struktur table biodata_field_configs
        var fields = updates.map(function(update) {
            return {
                field_id: update.field_id,
                field_order: update.field_order
            };
        });
        
        // Kirim sebagai JSON
        KTBiodataConfigHelpers.ajaxRequestJSON(
            biodataConfigRoutes.updateFieldsBatch,
            "POST",
            {
                step_id: stepId,
                fields: fields
            },
            function(response) {
                KTBiodataConfigHelpers.showSuccessToast(response.message || "Urutan field berhasil diupdate");
            },
            function(xhr) {
                KTBiodataConfigHelpers.showError("Terjadi kesalahan saat update urutan field");
            }
        );
    };
    
    // Update field config
    var updateFieldConfig = function(fieldId, isRequired, isVisible, fieldOrder, stepId) {
        KTBiodataConfigHelpers.ajaxRequest(
            biodataConfigRoutes.updateField,
            "PUT",
            {
                _token: biodataConfigData.csrfToken,
                field_id: fieldId,
                is_required: isRequired,
                is_visible: isVisible,
                field_order: fieldOrder
            },
            function() {
                KTBiodataConfigHelpers.showSuccessToast("Field berhasil diupdate");
                // Tidak perlu refresh table karena field order sudah di-update via drag & drop
            },
            function(xhr) {
                KTBiodataConfigHelpers.showError(xhr.responseJSON && xhr.responseJSON.message || "Terjadi kesalahan");
            }
        );
    };
    
    // Handle field type change
    var handleFieldTypeChange = function(stepId, fieldType, form) {
        if (fieldType === "select") {
            $("#options_field_" + stepId).show();
        } else {
            $("#options_field_" + stepId).hide();
        }
        if (fieldType === "image") {
            $("#image_upload_field_" + stepId).show();
            // Hide placeholder field karena akan diisi otomatis dari upload
            form.find('input[name="placeholder"]').closest(".mb-5").hide();
            // Field name dan label tidak wajib untuk image (seperti divider)
            $("#field_name_" + stepId).prop("required", false);
            $(".field_name_required_" + stepId).hide();
            $(".field_name_help_" + stepId).text("Field name tidak wajib untuk image (akan auto-generate)").show();
            $("#field_label_" + stepId).prop("required", false);
            $(".field_label_required_" + stepId).hide();
        } else {
            $("#image_upload_field_" + stepId).hide();
            // Show placeholder field untuk type lain
            if (fieldType !== "divider") {
                form.find('input[name="placeholder"]').closest(".mb-5").show();
            }
        }
        if (fieldType === "divider") {
            form.find('input[name="is_required"]').closest(".col-md-6").hide();
            form.find('input[name="placeholder"]').closest(".mb-5").hide();
            form.find('input[name="tooltip"]').closest(".mb-5").hide();
            form.find('textarea[name="validation_rules_json"]').closest(".mb-5").hide();
            form.find('textarea[name="options_json"]').closest(".mb-5").hide();
            $("#field_name_" + stepId).prop("required", false);
            $(".field_name_required_" + stepId).hide();
            $(".field_name_help_" + stepId).text("Field name tidak wajib untuk divider (akan auto-generate)").show();
            $("#field_label_" + stepId).prop("required", false);
            $(".field_label_required_" + stepId).hide();
        } else if (fieldType !== "image") {
            form.find('input[name="is_required"]').closest(".col-md-6").show();
            if (fieldType !== "image") {
                form.find('input[name="placeholder"]').closest(".mb-5").show();
            }
            form.find('input[name="tooltip"]').closest(".mb-5").show();
            form.find('textarea[name="validation_rules_json"]').closest(".mb-5").show();
            $("#field_name_" + stepId).prop("required", true);
            $(".field_name_required_" + stepId).show();
            $(".field_name_help_" + stepId).text("Nama field (harus unik per step)").show();
            $("#field_label_" + stepId).prop("required", true);
            $(".field_label_required_" + stepId).show();
        }
    };
    
    // Handle edit field type change
    var handleEditFieldTypeChange = function(fieldType) {
        if (fieldType === "select") {
            $("#edit_options_field").show();
        } else {
            $("#edit_options_field").hide();
        }
        if (fieldType === "image") {
            $("#edit_image_upload_field").show();
            // Hide placeholder field karena akan diisi otomatis dari upload
            $("#edit_placeholder").closest(".mb-5").hide();
            // Field name dan label tidak wajib untuk image (seperti divider)
            if ($("#edit_is_duplicate").val() === "1") {
                $("#edit_field_name").prop("required", false);
                $("#edit_field_name_required").hide();
                $("#edit_field_name_help").text("Field name tidak wajib untuk image (akan auto-generate)").show();
            }
            $("#edit_field_label").prop("required", false);
            $("#edit_field_label_required").hide();
        } else {
            $("#edit_image_upload_field").hide();
            // Show placeholder field untuk type lain
            if (fieldType !== "divider") {
                $("#edit_placeholder").closest(".mb-5").show();
            }
        }
        if (fieldType === "divider") {
            $("#edit_is_required").closest(".col-md-6").hide();
            $("#edit_placeholder").closest(".mb-5").hide();
            $("#edit_tooltip").closest(".mb-5").hide();
            $("#edit_validation_rules_json").closest(".mb-5").hide();
            $("#edit_options_field").hide();
            if ($("#edit_is_duplicate").val() === "1") {
                $("#edit_field_name").prop("required", false);
                $("#edit_field_name_required").hide();
                $("#edit_field_name_help").text("Field name tidak wajib untuk divider (akan auto-generate)").show();
            }
            $("#edit_field_label").prop("required", false);
            $("#edit_field_label_required").hide();
        } else if (fieldType !== "image") {
            $("#edit_is_required").closest(".col-md-6").show();
            if (fieldType !== "image") {
                $("#edit_placeholder").closest(".mb-5").show();
            }
            $("#edit_tooltip").closest(".mb-5").show();
            $("#edit_validation_rules_json").closest(".mb-5").show();
            if ($("#edit_is_duplicate").val() === "1") {
                $("#edit_field_name").prop("required", true);
                $("#edit_field_name_required").show();
                $("#edit_field_name_help").text("Nama field baru (harus unik per step)").show();
            }
            $("#edit_field_label").prop("required", true);
            $("#edit_field_label_required").show();
        }
    };
    
    // Handle add field form
    var handleAddField = function() {
        $(".form-add-field").on("submit", function(e) {
            e.preventDefault();
            var form = $(this);
            var stepId = form.data("step-id");
            var data = {};
            form.serializeArray().forEach(function(item) {
                if (item.name === "options_json" && item.value) {
                    try {
                        data.options = JSON.parse(item.value);
                    } catch (e) {
                        KTBiodataConfigHelpers.showError("Format JSON options tidak valid");
                        return false;
                    }
                } else if (item.name === "validation_rules_json" && item.value) {
                    try {
                        data.validation_rules = JSON.parse(item.value);
                    } catch (e) {
                        KTBiodataConfigHelpers.showError("Format JSON validation rules tidak valid");
                        return false;
                    }
                } else if (item.name !== "options_json" && item.name !== "validation_rules_json") {
                    data[item.name] = item.value;
                }
            });
            data._token = biodataConfigData.csrfToken;
            KTBiodataConfigHelpers.ajaxRequest(
                biodataConfigRoutes.storeField,
                "POST",
                data,
                function(response) {
                    Swal.fire({
                        icon: "success",
                        title: "Berhasil",
                        text: response.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(function() {
                        refreshFieldsTable(stepId);
                        $("#modal-add-field-" + stepId).modal("hide");
                    });
                },
                function(xhr) {
                    KTBiodataConfigHelpers.showError(xhr.responseJSON && xhr.responseJSON.message || "Terjadi kesalahan");
                }
            );
        });
    };
    
    // Handle edit field button
    var handleEditFieldBtn = function() {
        $(document).on("click", ".edit-field-btn", function() {
            var fieldId = $(this).data("field-id");
            var fieldName = $(this).data("field-name");
            var fieldLabel = $(this).data("field-label");
            var fieldType = $(this).data("field-type");
            var isRequired = $(this).data("is-required");
            var isVisible = $(this).data("is-visible");
            var fieldOrder = $(this).data("field-order");
            var stepId = $(this).data("step-id");
            var placeholder = $(this).data("placeholder") || "";
            var tooltip = $(this).data("tooltip") || "";
            var validationRules = $(this).data("validation-rules") || "{}";
            var options = $(this).data("options") || "[]";
            try {
                if (typeof validationRules === "string") {
                    validationRules = JSON.parse(validationRules);
                }
                if (typeof options === "string") {
                    options = JSON.parse(options);
                }
            } catch (e) {
                validationRules = {};
                options = [];
            }
            $("#edit_is_duplicate").val("0");
            $("#edit_modal_title").text("Edit Field");
            $("#edit_submit_btn").text("Simpan Perubahan");
            $("#edit_field_name").prop("readonly", true);
            $("#edit_field_name_required").hide();
            $("#edit_field_name_help").text("Field name tidak dapat diubah").show();
            $("#edit_field_id").val(fieldId);
            $("#edit_step_id").val(stepId);
            $("#edit_field_name").val(fieldName);
            $("#edit_field_label").val(fieldLabel);
            $("#edit_field_type").val(fieldType);
            $("#edit_is_required").prop("checked", isRequired == 1);
            $("#edit_is_visible").prop("checked", isVisible == 1);
            $("#edit_field_order").val(fieldOrder);
            $("#edit_placeholder").val(placeholder);
            $("#edit_tooltip").val(tooltip);
            $("#edit_validation_rules_json").val(JSON.stringify(validationRules, null, 2));
            $("#edit_options_json").val(JSON.stringify(options, null, 2));
            // Reset image upload input
            $("#edit_image_upload_input").val("");
            // Panggil handleEditFieldTypeChange untuk set tampilan yang benar
            handleEditFieldTypeChange(fieldType);
            $("#modal-edit-field").modal("show");
        });
    };
    
    // Handle edit field form submit
    var handleEditFieldForm = function() {
        $("#form-edit-field").on("submit", function(e) {
            e.preventDefault();
            var validationRules = {};
            var options = [];
            try {
                var validationRulesJson = $("#edit_validation_rules_json").val();
                if (validationRulesJson) {
                    validationRules = JSON.parse(validationRulesJson);
                }
            } catch (e) {
                KTBiodataConfigHelpers.showError("Validation Rules JSON tidak valid");
                return;
            }
            try {
                var optionsJson = $("#edit_options_json").val();
                if (optionsJson) {
                    options = JSON.parse(optionsJson);
                }
            } catch (e) {
                KTBiodataConfigHelpers.showError("Options JSON tidak valid");
                return;
            }
            var isDuplicate = $("#edit_is_duplicate").val() === "1";
            if (isDuplicate) {
                var fieldType = $("#edit_field_type").val();
                var newFieldName = $("#edit_field_name").val();
                if (fieldType !== "divider" && fieldType !== "image" && (!newFieldName || !/^[a-z0-9_]+$/.test(newFieldName))) {
                    KTBiodataConfigHelpers.showError(newFieldName ? "Field name hanya boleh mengandung huruf kecil, angka, dan underscore!" : "Field name tidak boleh kosong!");
                    return;
                }
                var formData = {
                    _token: biodataConfigData.csrfToken,
                    field_id: $("#edit_field_id").val(),
                    step_id: $("#edit_step_id").val(),
                    new_field_name: newFieldName,
                    new_field_label: $("#edit_field_label").val(),
                    field_type: fieldType,
                    is_required: $("#edit_is_required").is(":checked") ? 1 : 0,
                    is_visible: $("#edit_is_visible").is(":checked") ? 1 : 0,
                    field_order: $("#edit_field_order").val(),
                    placeholder: $("#edit_placeholder").val(),
                    tooltip: $("#edit_tooltip").val(),
                    validation_rules: validationRules,
                    options: options
                };
                KTBiodataConfigHelpers.ajaxRequest(
                    biodataConfigRoutes.duplicateField,
                    "POST",
                    formData,
                    function(response) {
                        Swal.fire({
                            icon: "success",
                            title: "Berhasil",
                            text: response.message,
                            timer: 1500,
                            showConfirmButton: false
                        }).then(function() {
                            if (formData.step_id) {
                                refreshFieldsTable(formData.step_id);
                            }
                            $("#modal-edit-field").modal("hide");
                        });
                    },
                    function(xhr) {
                        KTBiodataConfigHelpers.showError(xhr.responseJSON && xhr.responseJSON.message || "Terjadi kesalahan saat duplicate field");
                    }
                );
            } else {
                var formData = {
                    _token: biodataConfigData.csrfToken,
                    field_id: $("#edit_field_id").val(),
                    field_label: $("#edit_field_label").val(),
                    field_type: $("#edit_field_type").val(),
                    is_required: $("#edit_is_required").is(":checked") ? 1 : 0,
                    is_visible: $("#edit_is_visible").is(":checked") ? 1 : 0,
                    field_order: $("#edit_field_order").val(),
                    placeholder: $("#edit_placeholder").val(),
                    tooltip: $("#edit_tooltip").val(),
                    validation_rules: JSON.stringify(validationRules),
                    options: JSON.stringify(options)
                };
                KTBiodataConfigHelpers.ajaxRequest(
                    biodataConfigRoutes.updateField,
                    "PUT",
                    formData,
                    function(response) {
                        Swal.fire({
                            icon: "success",
                            title: "Berhasil",
                            text: response.message,
                            timer: 1500,
                            showConfirmButton: false
                        }).then(function() {
                            var stepId = $("#edit_step_id").val();
                            if (stepId) {
                                refreshFieldsTable(stepId);
                            }
                            $("#modal-edit-field").modal("hide");
                        });
                    },
                    function(xhr) {
                        KTBiodataConfigHelpers.showError(xhr.responseJSON && xhr.responseJSON.message || "Terjadi kesalahan");
                    }
                );
            }
        });
    };
    
    // Handle field required toggle
    var handleFieldRequiredToggle = function() {
        $(document).on("change", ".field-required-toggle", function() {
            var fieldId = $(this).data("field-id");
            var row = $(this).closest("tr");
            var isRequired = $(this).is(":checked") ? 1 : 0;
            var isVisible = row.find(".field-visible-toggle").is(":checked") ? 1 : 0;
            var fieldOrder = row.data("field-order") || 0;
            var stepId = row.find(".edit-field-btn").data("step-id");
            updateFieldConfig(fieldId, isRequired, isVisible, fieldOrder, stepId);
        });
    };
    
    // Handle field visible toggle
    var handleFieldVisibleToggle = function() {
        $(document).on("change", ".field-visible-toggle", function() {
            var fieldId = $(this).data("field-id");
            var row = $(this).closest("tr");
            var isRequired = row.find(".field-required-toggle").is(":checked") ? 1 : 0;
            var isVisible = $(this).is(":checked") ? 1 : 0;
            var fieldOrder = row.data("field-order") || 0;
            var stepId = row.find(".edit-field-btn").data("step-id");
            updateFieldConfig(fieldId, isRequired, isVisible, fieldOrder, stepId);
        });
    };
    
    // Handle duplicate field button
    var handleDuplicateFieldBtn = function() {
        $(document).on("click", ".duplicate-field-btn", function() {
            var fieldId = $(this).data("field-id");
            var stepId = $(this).data("step-id");
            var fieldName = $(this).data("field-name");
            var fieldLabel = $(this).data("field-label");
            var fieldType = $(this).data("field-type");
            var isRequired = $(this).data("is-required");
            var isVisible = $(this).data("is-visible");
            var fieldOrder = $(this).data("field-order");
            var placeholder = $(this).data("placeholder") || "";
            var tooltip = $(this).data("tooltip") || "";
            var validationRules = $(this).data("validation-rules") || "{}";
            var options = $(this).data("options") || "[]";
            try {
                if (typeof validationRules === "string") {
                    validationRules = JSON.parse(validationRules);
                }
                if (typeof options === "string") {
                    options = JSON.parse(options);
                }
            } catch (e) {
                validationRules = {};
                options = [];
            }
            $("#edit_is_duplicate").val("1");
            $("#edit_modal_title").text("Duplicate Field");
            $("#edit_submit_btn").text("Duplicate");
            $("#edit_field_name").prop("readonly", false);
            $("#edit_field_name").prop("required", true);
            $("#edit_field_name_required").show();
            $("#edit_field_name_help").text("Nama field baru (harus unik per step)").show();
            $("#edit_field_id").val(fieldId);
            $("#edit_step_id").val(stepId);
            $("#edit_field_name").val(fieldName + "_copy");
            $("#edit_field_label").val(fieldLabel + " (Copy)");
            $("#edit_field_type").val(fieldType);
            $("#edit_is_required").prop("checked", isRequired == 1);
            $("#edit_is_visible").prop("checked", isVisible == 1);
            $("#edit_field_order").val(fieldOrder + 1);
            $("#edit_placeholder").val(placeholder);
            $("#edit_tooltip").val(tooltip);
            $("#edit_validation_rules_json").val(JSON.stringify(validationRules, null, 2));
            $("#edit_options_json").val(JSON.stringify(options, null, 2));
            handleEditFieldTypeChange(fieldType);
            $("#modal-edit-field").modal("show");
        });
    };
    
    // Handle delete field button
    var handleDeleteFieldBtn = function() {
        $(document).on("click", ".delete-field-btn", function() {
            var fieldId = $(this).data("field-id");
            var fieldName = $(this).data("field-name");
            var row = $(this).closest("tr");
            var stepId = row.find(".edit-field-btn").data("step-id");
            Swal.fire({
                title: "Apakah Anda yakin?",
                text: 'Field "' + fieldName + '" akan dihapus dari konfigurasi jenjang ini.',
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#d33",
                cancelButtonColor: "#3085d6",
                confirmButtonText: "Ya, Hapus!",
                cancelButtonText: "Batal"
            }).then(function(result) {
                if (result.isConfirmed) {
                    KTBiodataConfigHelpers.ajaxRequest(
                        biodataConfigRoutes.deleteField,
                        "DELETE",
                        {
                            _token: biodataConfigData.csrfToken,
                            field_id: fieldId
                        },
                        function(response) {
                            Swal.fire({
                                icon: "success",
                                title: "Berhasil",
                                text: response.message,
                                timer: 1500,
                                showConfirmButton: false
                            }).then(function() {
                                if (stepId) {
                                    refreshFieldsTable(stepId);
                                }
                            });
                        },
                        function(xhr) {
                            KTBiodataConfigHelpers.showError(xhr.responseJSON && xhr.responseJSON.message || "Terjadi kesalahan");
                        }
                    );
                }
            });
        });
    };

    // Upload image helper
    var uploadGuideImage = function(file, onSuccess, onError) {
        var formData = new FormData();
        formData.append("image", file);
        formData.append("_token", biodataConfigData.csrfToken);

        $.ajax({
            url: biodataConfigRoutes.uploadImage,
            method: "POST",
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success && response.path) {
                    onSuccess && onSuccess(response.path);
                } else {
                    onError && onError(response.message || "Gagal upload gambar");
                }
            },
            error: function(xhr) {
                onError && onError(xhr.responseJSON && xhr.responseJSON.message || "Gagal upload gambar");
            }
        });
    };

    // Handle image upload for add modal
    var handleAddImageUpload = function() {
        $(document).on("change", ".image-upload-input", function() {
            var input = $(this);
            var stepId = input.data("step-id");
            var file = this.files && this.files[0];
            if (!file) return;

            uploadGuideImage(
                file,
                function(path) {
                    var form = input.closest("form");
                    var placeholderInput = form.find('input[name="placeholder"]');
                    if (placeholderInput && placeholderInput.length) {
                        placeholderInput.val(path);
                    }
                    KTBiodataConfigHelpers.showSuccessToast("Gambar berhasil diupload");
                },
                function(message) {
                    KTBiodataConfigHelpers.showError(message);
                }
            );
        });
    };

    // Handle image upload for edit modal
    var handleEditImageUpload = function() {
        $(document).on("change", "#edit_image_upload_input", function() {
            var file = this.files && this.files[0];
            if (!file) return;

            uploadGuideImage(file, function(path) {
                $("#edit_placeholder").val(path);
                KTBiodataConfigHelpers.showSuccessToast("Gambar berhasil diupload");
            }, function(message) {
                KTBiodataConfigHelpers.showError(message);
            });
        });
    };
    
    return {
        init: function() {
            handleAddField();
            handleEditFieldBtn();
            handleEditFieldForm();
            handleFieldRequiredToggle();
            handleFieldVisibleToggle();
            handleDuplicateFieldBtn();
            handleDeleteFieldBtn();
            handleAddImageUpload();
            handleEditImageUpload();
            
            // Initialize draggable untuk semua modal fields saat modal dibuka
            $('[id^="modal-fields-"]').on('shown.bs.modal', function() {
                var modalId = $(this).attr('id');
                var stepId = modalId.replace('modal-fields-', '');
                // Tunggu sedikit untuk memastikan DOM sudah ready
                setTimeout(function() {
                    initFieldsDraggable(stepId);
                }, 100);
            });
            
            // Initialize field type saat modal add field dibuka
            $('[id^="modal-add-field-"]').on('shown.bs.modal', function() {
                var modalId = $(this).attr('id');
                var stepId = modalId.replace('modal-add-field-', '');
                var fieldType = $("#field_type_" + stepId).val();
                if (fieldType) {
                    var form = $(this).find("form");
                    KTBiodataConfigFields.handleFieldTypeChange(stepId, fieldType, form);
                }
            });
        },
        refreshFieldsTable: refreshFieldsTable,
        updateFieldConfig: updateFieldConfig,
        handleFieldTypeChange: handleFieldTypeChange,
        handleEditFieldTypeChange: handleEditFieldTypeChange,
        initFieldsDraggable: initFieldsDraggable
    };
}();


