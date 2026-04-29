"use strict";
var KTProfileConfigDraggable = (function () {
    var draggableInstance, checkInterval;
    var $ = KTProfileConfigHelpers.getJQuery();

    // Update steps order to server (batch)
    // Struktur table profile_jenjang_steps: jenjang_id, step_id, step_order, is_active
    var updateStepsOrder = function (updates) {
        if (updates.length === 0) return;

        // Format data untuk batch update sesuai struktur table profile_jenjang_steps
        var steps = updates.map(function (update) {
            return {
                step_id: update.step_id,
                step_order: update.step_order,
            };
        });

        // Kirim sebagai JSON
        KTProfileConfigHelpers.ajaxRequestJSON(
            profileConfigRoutes.updateStepsBatch,
            "POST",
            {
                steps: steps,
            },
            function (response) {
                KTProfileConfigHelpers.showSuccessToast(
                    response.message || "Urutan step berhasil diupdate"
                );
            },
            function (xhr) {
                KTProfileConfigHelpers.showError(
                    "Terjadi kesalahan saat update urutan step"
                );
            }
        );
    };

    // Initialize Draggable (hanya untuk steps, bukan fields)
    var initDraggable = function () {
        // Hanya ambil container steps, bukan field containers
        var container = document.querySelector("#steps-sortable-container");
        if (
            container &&
            typeof Draggable !== "undefined" &&
            Draggable.Sortable
        ) {
            try {
                draggableInstance = new Draggable.Sortable(container, {
                    draggable: ".draggable",
                    handle: ".draggable .draggable-handle",
                    mirror: {
                        appendTo: "body",
                        constrainDimensions: true,
                    },
                });

                // Listen to sortable:stop event (setelah drag benar-benar dilepas)
                draggableInstance.on("sortable:stop", function (evt) {
                    // Gunakan requestAnimationFrame untuk memastikan DOM sudah ter-update dengan urutan baru
                    requestAnimationFrame(function () {
                        // Ambil urutan SETELAH drag (dari posisi DOM yang sudah ter-update)
                        var items = $("#steps-sortable-container tr.draggable");
                        var updates = [];
                        var seenStepIds = {}; // Track step_id yang sudah diproses

                        items.each(function (index) {
                            var stepId = $(this).data("step-id");
                            var newOrder = index; // Urutan baru berdasarkan posisi di DOM setelah drag

                            // Skip jika step_id sudah ada (duplikat)
                            if (seenStepIds[stepId] !== undefined) {
                                return;
                            }

                            seenStepIds[stepId] = true;

                            // Update data attribute untuk referensi
                            $(this).attr("data-step-order", newOrder);
                            updates.push({
                                step_id: stepId,
                                step_order: newOrder,
                            });
                        });

                        // Simpan urutan ke server (urutan SETELAH drag)
                        if (updates.length > 0) {
                            updateStepsOrder(updates);
                        }
                    });
                });
            } catch (e) {
                KTProfileConfigHelpers.showError(
                    "Error initializing draggable: " + e.message
                );
            }
        }
    };

    return {
        init: function () {
            var container = document.querySelector("#steps-sortable-container");
            if (!container) return;

            if (typeof Draggable !== "undefined" && Draggable.Sortable) {
                initDraggable();
            } else {
                // Retry if Draggable not loaded yet
                checkInterval = setInterval(function () {
                    if (
                        typeof Draggable !== "undefined" &&
                        Draggable.Sortable
                    ) {
                        clearInterval(checkInterval);
                        initDraggable();
                    }
                }, 100);
                setTimeout(function () {
                    clearInterval(checkInterval);
                }, 5000);
            }
        },
    };
})();


