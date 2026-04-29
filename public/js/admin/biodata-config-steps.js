"use strict";
var KTBiodataConfigSteps = function() {
    var $ = KTBiodataConfigHelpers.getJQuery();
    
    // Handle add step form
    var handleAddStep = function() {
        $("#form-add-step").on("submit", function(e) {
            e.preventDefault();
            var formData = $(this).serialize();
            KTBiodataConfigHelpers.ajaxRequest(
                biodataConfigRoutes.storeStep,
                "POST",
                formData,
                function(response) {
                    Swal.fire({
                        icon: "success",
                        title: "Berhasil",
                        text: response.message
                    }).then(function() {
                        location.reload();
                    });
                },
                function(xhr) {
                    KTBiodataConfigHelpers.showError(xhr.responseJSON && xhr.responseJSON.message || "Terjadi kesalahan");
                }
            );
        });
    };
    
    // Handle copy config form
    var handleCopyConfig = function() {
        $("#copy-config-form").on("submit", function(e) {
            e.preventDefault();
            var formData = $(this).serialize();
            KTBiodataConfigHelpers.ajaxRequest(
                biodataConfigRoutes.copyConfig,
                "POST",
                formData,
                function(response) {
                    Swal.fire({
                        icon: "success",
                        title: "Berhasil",
                        text: response.message
                    }).then(function() {
                        location.reload();
                    });
                },
                function(xhr) {
                    KTBiodataConfigHelpers.showError(xhr.responseJSON && xhr.responseJSON.message || "Terjadi kesalahan");
                }
            );
        });
    };
    
    // Handle step active toggle
    var handleStepActiveToggle = function() {
        $(".step-active-toggle").on("change", function() {
            var stepId = $(this).data("step-id");
            var isActive = $(this).is(":checked") ? 1 : 0;
            KTBiodataConfigHelpers.ajaxRequest(
                biodataConfigRoutes.updateStep,
                "POST",
                {
                    _token: biodataConfigData.csrfToken,
                    step_id: stepId,
                    is_active: isActive
                },
                function(response) {
                    Swal.fire({
                        icon: "success",
                        title: "Berhasil",
                        text: response.message,
                        timer: 1500,
                        showConfirmButton: false
                    });
                },
                function(xhr) {
                    KTBiodataConfigHelpers.showError(xhr.responseJSON && xhr.responseJSON.message || "Terjadi kesalahan");
                }
            );
        });
    };
    
    return {
        init: function() {
            handleAddStep();
            handleCopyConfig();
            handleStepActiveToggle();
        }
    };
}();

