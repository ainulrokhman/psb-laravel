"use strict";
var KTProfileConfigSteps = (function () {
    var $ = KTProfileConfigHelpers.getJQuery();

    // Handle add step form
    var handleAddStep = function () {
        $("#form-add-step").on("submit", function (e) {
            e.preventDefault();
            var formData = $(this).serialize();
            KTProfileConfigHelpers.ajaxRequest(
                profileConfigRoutes.storeStep,
                "POST",
                formData,
                function (response) {
                    Swal.fire({
                        icon: "success",
                        title: "Berhasil",
                        text: response.message,
                    }).then(function () {
                        location.reload();
                    });
                },
                function (xhr) {
                    KTProfileConfigHelpers.showError(
                        (xhr.responseJSON && xhr.responseJSON.message) ||
                            "Terjadi kesalahan"
                    );
                }
            );
        });
    };

    // Handle copy config form
    var handleCopyConfig = function () {
        $("#copy-config-form").on("submit", function (e) {
            e.preventDefault();
            var formData = $(this).serialize();
            KTProfileConfigHelpers.ajaxRequest(
                profileConfigRoutes.copyConfig,
                "POST",
                formData,
                function (response) {
                    Swal.fire({
                        icon: "success",
                        title: "Berhasil",
                        text: response.message,
                    }).then(function () {
                        location.reload();
                    });
                },
                function (xhr) {
                    KTProfileConfigHelpers.showError(
                        (xhr.responseJSON && xhr.responseJSON.message) ||
                            "Terjadi kesalahan"
                    );
                }
            );
        });
    };

    // Handle step active toggle
    var handleStepActiveToggle = function () {
        $(".step-active-toggle").on("change", function () {
            var stepId = $(this).data("step-id");
            var isActive = $(this).is(":checked") ? 1 : 0;
            KTProfileConfigHelpers.ajaxRequest(
                profileConfigRoutes.updateStep,
                "POST",
                {
                    _token: profileConfigData.csrfToken,
                    step_id: stepId,
                    is_active: isActive,
                },
                function (response) {
                    Swal.fire({
                        icon: "success",
                        title: "Berhasil",
                        text: response.message,
                        timer: 1500,
                        showConfirmButton: false,
                    });
                },
                function (xhr) {
                    KTProfileConfigHelpers.showError(
                        (xhr.responseJSON && xhr.responseJSON.message) ||
                            "Terjadi kesalahan"
                    );
                }
            );
        });
    };

    // Handle edit step button
    var handleEditStep = function () {
        $(document).on("click", ".edit-step-btn", function (e) {
            e.preventDefault();
            e.stopPropagation();

            var $btn = $(this);
            var stepId = $btn.data("step-id");
            var stepSlug = $btn.data("step-slug");
            var stepName = $btn.data("step-name");
            var stepDescription = $btn.data("step-description") || "";
            var stepOrder = $btn.data("step-order");
            var isDefault = $btn.data("is-default");
            var isActive = $btn.data("is-active");

            // Set form values
            $("#edit_step_id").val(stepId);
            $("#edit_step_slug").val(stepSlug);
            $("#edit_step_name").val(stepName);
            $("#edit_step_description").val(stepDescription);
            $("#edit_step_order").val(stepOrder);
            $("#edit_is_default").prop("checked", isDefault == 1);
            $("#edit_is_active").prop("checked", isActive == 1);

            // Show modal (compatible dengan Bootstrap 4 dan 5)
            var modalElement = document.getElementById("modal-edit-step");
            if (!modalElement) {
                console.error("Modal edit-step tidak ditemukan");
                return;
            }

            if (typeof bootstrap !== "undefined" && bootstrap.Modal) {
                // Bootstrap 5
                var modal =
                    bootstrap.Modal.getOrCreateInstance(modalElement) ||
                    new bootstrap.Modal(modalElement);
                modal.show();
            } else {
                // Bootstrap 4
                $(modalElement).modal("show");
            }
        });

        $("#form-edit-step").on("submit", function (e) {
            e.preventDefault();
            var formData = $(this).serialize();

            // Tambahkan _method untuk PUT
            if (formData.indexOf("_method=") === -1) {
                formData += "&_method=PUT";
            }

            KTProfileConfigHelpers.ajaxRequest(
                profileConfigRoutes.updateStepGlobal,
                "POST",
                formData,
                function (response) {
                    Swal.fire({
                        icon: "success",
                        title: "Berhasil",
                        text: response.message,
                    }).then(function () {
                        location.reload();
                    });
                },
                function (xhr) {
                    KTProfileConfigHelpers.showError(
                        (xhr.responseJSON && xhr.responseJSON.message) ||
                            "Terjadi kesalahan"
                    );
                }
            );
        });
    };

    // Handle delete step button
    var handleDeleteStep = function () {
        $(document).on("click", ".delete-step-btn", function (e) {
            e.preventDefault();
            e.stopPropagation();

            var $btn = $(this);
            var stepId = $btn.data("step-id");
            var stepName = $btn.data("step-name");

            Swal.fire({
                title: "Hapus Step?",
                text:
                    'Apakah Anda yakin ingin menghapus step "' +
                    stepName +
                    '"?',
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Ya, Hapus",
                cancelButtonText: "Batal",
                confirmButtonColor: "#d33",
            }).then(function (result) {
                if (result.isConfirmed) {
                    var deleteUrl = profileConfigRoutes.deleteStep.replace(
                        ":stepId",
                        stepId
                    );

                    // Untuk DELETE, gunakan POST dengan _method
                    var deleteData = {
                        _token: profileConfigData.csrfToken,
                        _method: "DELETE",
                    };

                    KTProfileConfigHelpers.ajaxRequest(
                        deleteUrl,
                        "POST",
                        deleteData,
                        function (response) {
                            Swal.fire({
                                icon: "success",
                                title: "Berhasil",
                                text: response.message,
                            }).then(function () {
                                location.reload();
                            });
                        },
                        function (xhr) {
                            KTProfileConfigHelpers.showError(
                                (xhr.responseJSON &&
                                    xhr.responseJSON.message) ||
                                    "Terjadi kesalahan"
                            );
                        }
                    );
                }
            });
        });
    };

    return {
        init: function () {
            handleAddStep();
            handleCopyConfig();
            handleStepActiveToggle();
            handleEditStep();
            handleDeleteStep();
        },
    };
})();
