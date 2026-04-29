"use strict";
var KTProfileConfigHelpers = (function () {
    var $ = window.jQuery || window.$;

    return {
        // Get jQuery instance
        getJQuery: function () {
            return $;
        },

        // Check if jQuery is available
        isJQueryAvailable: function () {
            return typeof $ !== "undefined" && $ !== null;
        },

        // Show success toast
        showSuccessToast: function (message) {
            if (typeof Swal !== "undefined") {
                Swal.mixin({
                    toast: true,
                    position: "top-end",
                    showConfirmButton: false,
                    timer: 2000,
                    timerProgressBar: true,
                }).fire({
                    icon: "success",
                    title: message,
                });
            }
        },

        // Show error alert
        showError: function (message) {
            if (typeof Swal !== "undefined") {
                Swal.fire({
                    icon: "error",
                    title: "Error",
                    text: message || "Terjadi kesalahan",
                });
            }
        },

        // AJAX request wrapper
        ajaxRequest: function (
            url,
            method,
            data,
            successCallback,
            errorCallback
        ) {
            if (!$) {
                return;
            }

            // Handle method override untuk PUT dan DELETE
            var actualMethod = method;
            var actualData = data || {};

            // Untuk PUT dan DELETE, Laravel memerlukan _method
            if (method === "PUT" || method === "DELETE") {
                actualMethod = "POST";
                if (
                    typeof actualData === "object" &&
                    !Array.isArray(actualData)
                ) {
                    actualData._method = method;
                } else if (typeof actualData === "string") {
                    // Jika data adalah string (serialized), tambahkan _method
                    actualData += "&_method=" + method;
                }
            }

            // Pastikan CSRF token ada
            if (typeof actualData === "object" && !Array.isArray(actualData)) {
                if (
                    !actualData._token &&
                    typeof profileConfigData !== "undefined" &&
                    profileConfigData.csrfToken
                ) {
                    actualData._token = profileConfigData.csrfToken;
                }
            } else if (typeof actualData === "string") {
                if (
                    actualData.indexOf("_token=") === -1 &&
                    typeof profileConfigData !== "undefined" &&
                    profileConfigData.csrfToken
                ) {
                    actualData += "&_token=" + profileConfigData.csrfToken;
                }
            }

            $.ajax({
                url: url,
                method: actualMethod,
                data: actualData,
                success: function (response) {
                    if (response.success) {
                        successCallback && successCallback(response);
                    } else {
                        errorCallback &&
                            errorCallback({
                                responseJSON: {
                                    message:
                                        response.message || "Terjadi kesalahan",
                                },
                            });
                    }
                },
                error: function (xhr) {
                    errorCallback && errorCallback(xhr);
                },
            });
        },

        // AJAX request dengan JSON (untuk batch update)
        ajaxRequestJSON: function (
            url,
            method,
            data,
            successCallback,
            errorCallback
        ) {
            if (!$) {
                return;
            }
            $.ajax({
                url: url,
                method: method,
                contentType: "application/json",
                data: JSON.stringify(data),
                headers: {
                    "X-CSRF-TOKEN": profileConfigData.csrfToken,
                },
                success: function (response) {
                    if (response.success) {
                        successCallback && successCallback(response);
                    } else {
                        errorCallback &&
                            errorCallback({
                                responseJSON: {
                                    message:
                                        response.message || "Terjadi kesalahan",
                                },
                            });
                    }
                },
                error: function (xhr) {
                    errorCallback && errorCallback(xhr);
                },
            });
        },

        // Escape HTML
        escapeHtml: function (text) {
            if (!text) return "";
            return String(text).replace(/"/g, "&quot;").replace(/'/g, "&#39;");
        },
    };
})();
