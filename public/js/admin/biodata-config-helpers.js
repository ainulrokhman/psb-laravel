"use strict";
var KTBiodataConfigHelpers = function() {
    var $ = window.jQuery || window.$;
    
    return {
        // Get jQuery instance
        getJQuery: function() {
            return $;
        },
        
        // Check if jQuery is available
        isJQueryAvailable: function() {
            return typeof $ !== "undefined" && $ !== null;
        },
        
        // Show success toast
        showSuccessToast: function(message) {
            if (typeof Swal !== "undefined") {
                Swal.mixin({
                    toast: true,
                    position: "top-end",
                    showConfirmButton: false,
                    timer: 2000,
                    timerProgressBar: true
                }).fire({
                    icon: "success",
                    title: message
                });
            }
        },
        
        // Show error alert
        showError: function(message) {
            if (typeof Swal !== "undefined") {
                Swal.fire({
                    icon: "error",
                    title: "Error",
                    text: message || "Terjadi kesalahan"
                });
            }
        },
        
        // AJAX request wrapper
        ajaxRequest: function(url, method, data, successCallback, errorCallback) {
            if (!$) {
                return;
            }
            $.ajax({
                url: url,
                method: method,
                data: data,
                success: function(response) {
                    if (response.success) {
                        successCallback && successCallback(response);
                    } else {
                        errorCallback && errorCallback({ responseJSON: { message: response.message || "Terjadi kesalahan" } });
                    }
                },
                error: function(xhr) {
                    errorCallback && errorCallback(xhr);
                }
            });
        },
        
        // AJAX request dengan JSON (untuk batch update)
        ajaxRequestJSON: function(url, method, data, successCallback, errorCallback) {
            if (!$) {
                return;
            }
            $.ajax({
                url: url,
                method: method,
                contentType: 'application/json',
                data: JSON.stringify(data),
                headers: {
                    'X-CSRF-TOKEN': biodataConfigData.csrfToken
                },
                success: function(response) {
                    if (response.success) {
                        successCallback && successCallback(response);
                    } else {
                        errorCallback && errorCallback({ responseJSON: { message: response.message || "Terjadi kesalahan" } });
                    }
                },
                error: function(xhr) {
                    errorCallback && errorCallback(xhr);
                }
            });
        },
        
        // Escape HTML
        escapeHtml: function(text) {
            if (!text) return "";
            return String(text).replace(/"/g, "&quot;").replace(/'/g, "&#39;");
        }
    };
}();

