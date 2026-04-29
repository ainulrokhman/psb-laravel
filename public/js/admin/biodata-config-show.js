"use strict";
var KTBiodataConfigShow = (function () {
    var $ = KTBiodataConfigHelpers.getJQuery();

    return {
        init: function () {
            if (!KTBiodataConfigHelpers.isJQueryAvailable()) {
                    return;
            }

            KTBiodataConfigDraggable.init();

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
                    KTBiodataConfigFields.handleFieldTypeChange(
                        stepId,
                        fieldType,
                        form
                    );
                }
            });

            $("#edit_field_type").on("change", function () {
                var fieldType = $(this).val();
                KTBiodataConfigFields.handleEditFieldTypeChange(fieldType);
            });

            // Initialize all modules
            KTBiodataConfigSteps.init();
            KTBiodataConfigFields.init();
        },
    };
})();
KTUtil.onDOMContentLoaded(function () {
    KTBiodataConfigShow.init();
});
