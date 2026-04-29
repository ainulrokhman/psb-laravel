"use strict";
var KTProfileConfigShow = (function () {
    var $ = KTProfileConfigHelpers.getJQuery();

    return {
        init: function () {
            if (!KTProfileConfigHelpers.isJQueryAvailable()) {
                return;
            }

            KTProfileConfigDraggable.init();

            // Initialize field type change handlers untuk add field modal
            // Gunakan event delegation karena modal bisa dibuka/ditutup
            $(document).on("change", 'select[name="field_type"]', function () {
                var form = $(this).closest("form");
                var stepId = form.data("step-id");
                // Jika tidak ada step-id di form, coba ambil dari id field_type
                if (!stepId) {
                    var fieldTypeId = $(this).attr("id");
                    if (fieldTypeId && fieldTypeId.startsWith("field_type_")) {
                        stepId = fieldTypeId.replace("field_type_", "");
                    }
                }
                var fieldType = $(this).val();
                if (stepId) {
                    KTProfileConfigFields.handleFieldTypeChange(
                        stepId,
                        fieldType,
                        form
                    );
                }
            });

            $("#edit_field_type").on("change", function () {
                var fieldType = $(this).val();
                KTProfileConfigFields.handleEditFieldTypeChange(fieldType);
            });

            // Initialize all modules
            KTProfileConfigSteps.init();
            KTProfileConfigFields.init();
        },
    };
})();
KTUtil.onDOMContentLoaded(function () {
    KTProfileConfigShow.init();
});


