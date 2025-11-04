/**
 * Bangweulu Awards Admin JavaScript
 */

jQuery(document).ready(function($) {
    'use strict';
    
    // Initialize admin functionality
    BangweuluAdmin.init();
});

var BangweuluAdmin = {
    
    init: function() {
        this.initMediaLibrary();
        this.initSortable();
        this.initToggleSwitches();
        this.initModals();
        this.initFormValidation();
        this.initNotifications();
    },
    
    // Media Library Integration
    initMediaLibrary: function() {
        var mediaUploader;
        
        $(document).on('click', '#upload_logo_button', function(e) {
            e.preventDefault();
            
            if (mediaUploader) {
                mediaUploader.open();
                return;
            }
            
            mediaUploader = wp.media.frames.file_frame = wp.media({
                title: 'Choose Logo',
                button: {
                    text: 'Choose Logo'
                },
                multiple: false,
                library: {
                    type: 'image'
                }
            });
            
            mediaUploader.on('select', function() {
                var attachment = mediaUploader.state().get('selection').first().toJSON();
                $('#logo_url').val(attachment.url);
                $('#logo_preview').html('<img src="' + attachment.url + '" alt="Logo Preview">');
            });
            
            mediaUploader.open();
        });
        
        // Logo URL input change handler
        $(document).on('change', '#logo_url', function() {
            var url = $(this).val();
            if (url) {
                $('#logo_preview').html('<img src="' + url + '" alt="Logo Preview">');
            } else {
                $('#logo_preview').empty();
            }
        });
    },
    
    // Drag and Drop Functionality
    initSortable: function() {
        if ($('#sponsors-sortable').length) {
            $('#sponsors-sortable').sortable({
                handle: '.drag-handle',
                placeholder: 'ui-sortable-placeholder',
                helper: function(e, tr) {
                    var $originals = tr.children();
                    var $helper = tr.clone();
                    $helper.children().each(function(index) {
                        $(this).width($originals.eq(index).width());
                    });
                    return $helper;
                },
                update: function(event, ui) {
                    BangweuluAdmin.updateSponsorOrder();
                }
            });
        }
    },
    
    // Update sponsor display order
    updateSponsorOrder: function() {
        var order = [];
        $('#sponsors-sortable tr').each(function(index) {
            var sponsorId = $(this).data('sponsor-id');
            if (sponsorId) {
                order.push(sponsorId);
                $(this).find('.display-order').text(index + 1);
            }
        });
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'bangweulu_update_sponsor_order',
                sponsor_order: order,
                nonce: bangweulu_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    BangweuluAdmin.showNotice('Display order updated successfully!', 'success');
                } else {
                    BangweuluAdmin.showNotice('Failed to update display order.', 'error');
                }
            },
            error: function() {
                BangweuluAdmin.showNotice('Error updating display order.', 'error');
            }
        });
    },
    
    // Toggle Switch Functionality
    initToggleSwitches: function() {
        $(document).on('change', '.sponsor-toggle', function() {
            var $toggle = $(this);
            var sponsorId = $toggle.data('sponsor-id');
            var $row = $toggle.closest('tr');
            
            $row.addClass('loading');
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'bangweulu_toggle_sponsor',
                    sponsor_id: sponsorId,
                    nonce: bangweulu_admin.nonce
                },
                success: function(response) {
                    $row.removeClass('loading');
                    if (response.success) {
                        BangweuluAdmin.showNotice('Sponsor status updated!', 'success');
                    } else {
                        // Revert toggle if failed
                        $toggle.prop('checked', !$toggle.prop('checked'));
                        BangweuluAdmin.showNotice('Failed to update sponsor status.', 'error');
                    }
                },
                error: function() {
                    $row.removeClass('loading');
                    $toggle.prop('checked', !$toggle.prop('checked'));
                    BangweuluAdmin.showNotice('Error updating sponsor status.', 'error');
                }
            });
        });
    },
    
    // Modal Functionality
    initModals: function() {
        // Inquiry Modal
        $(document).on('click', '.update-inquiry-btn', function() {
            var inquiryId = $(this).data('inquiry-id');
            var company = $(this).data('company');
            
            $('#modal-inquiry-id').val(inquiryId);
            BangweuluAdmin.showModal('#inquiry-modal');
        });
        
        // Close modal handlers
        $(document).on('click', '.modal-close, .modal-backdrop', function() {
            BangweuluAdmin.hideModal();
        });
        
        // Prevent modal close when clicking inside modal content
        $(document).on('click', '.modal-content', function(e) {
            e.stopPropagation();
        });
        
        // ESC key to close modal
        $(document).on('keyup', function(e) {
            if (e.keyCode === 27) { // ESC key
                BangweuluAdmin.hideModal();
            }
        });
    },
    
    // Show Modal
    showModal: function(modalSelector) {
        var $modal = $(modalSelector);
        if ($modal.length) {
            // Create backdrop if it doesn't exist
            if (!$('.modal-backdrop').length) {
                $('body').append('<div class="modal-backdrop"></div>');
            }
            
            $modal.show();
            $('body').addClass('modal-open');
        }
    },
    
    // Hide Modal
    hideModal: function() {
        $('.modal-backdrop').remove();
        $('[id$="-modal"]').hide();
        $('body').removeClass('modal-open');
    },
    
    // Form Validation
    initFormValidation: function() {
        // Real-time validation for sponsor form
        $(document).on('blur', '#sponsor_name', function() {
            var value = $(this).val().trim();
            if (value.length < 2) {
                BangweuluAdmin.showFieldError($(this), 'Sponsor name must be at least 2 characters long');
            } else {
                BangweuluAdmin.clearFieldError($(this));
            }
        });
        
        $(document).on('blur', '#logo_url', function() {
            var value = $(this).val().trim();
            if (value && !BangweuluAdmin.isValidUrl(value)) {
                BangweuluAdmin.showFieldError($(this), 'Please enter a valid URL');
            } else {
                BangweuluAdmin.clearFieldError($(this));
            }
        });
        
        $(document).on('blur', '#website_url', function() {
            var value = $(this).val().trim();
            if (value && !BangweuluAdmin.isValidUrl(value)) {
                BangweuluAdmin.showFieldError($(this), 'Please enter a valid URL');
            } else {
                BangweuluAdmin.clearFieldError($(this));
            }
        });
    },
    
    // URL Validation
    isValidUrl: function(string) {
        try {
            new URL(string);
            return true;
        } catch (_) {
            return false;
        }
    },
    
    // Show Field Error
    showFieldError: function($field, message) {
        BangweuluAdmin.clearFieldError($field);
        $field.addClass('error');
        $field.after('<span class="field-error" style="color: #dc3232; font-size: 12px; display: block; margin-top: 5px;">' + message + '</span>');
    },
    
    // Clear Field Error
    clearFieldError: function($field) {
        $field.removeClass('error');
        $field.siblings('.field-error').remove();
    },
    
    // Notification System
    initNotifications: function() {
        // Auto-hide notices after 5 seconds
        setTimeout(function() {
            $('.notice.is-dismissible').fadeOut();
        }, 5000);
    },
    
    // Show Notice
    showNotice: function(message, type) {
        type = type || 'info';
        var noticeClass = 'notice-' + type;
        var $notice = $('<div class="notice bangweulu-notice ' + noticeClass + ' is-dismissible"><p>' + message + '</p><button type="button" class="notice-dismiss"><span class="screen-reader-text">Dismiss this notice.</span></button></div>');
        
        // Remove existing notices
        $('.bangweulu-notice').remove();
        
        // Add new notice
        $('.wrap h1').after($notice);
        
        // Auto-hide after 3 seconds
        setTimeout(function() {
            $notice.fadeOut(function() {
                $(this).remove();
            });
        }, 3000);
        
        // Handle dismiss button
        $notice.find('.notice-dismiss').on('click', function() {
            $notice.fadeOut(function() {
                $(this).remove();
            });
        });
    },
    
    // Confirmation Dialogs
    confirmAction: function(message, callback) {
        if (confirm(message)) {
            if (typeof callback === 'function') {
                callback();
            }
            return true;
        }
        return false;
    },
    
    // Loading States
    showLoading: function($element) {
        $element.addClass('loading');
    },
    
    hideLoading: function($element) {
        $element.removeClass('loading');
    }
};

// Global functions for backward compatibility
function closeInquiryModal() {
    BangweuluAdmin.hideModal();
}

// Additional utility functions
jQuery(document).ready(function($) {
    
    // Bulk actions for nominations
    $(document).on('change', 'select[name="bulk_action"]', function() {
        if ($(this).val() === 'reject') {
            $('input[name="rejection_reason"]').show();
        } else {
            $('input[name="rejection_reason"]').hide();
        }
    });
    
    // Select all checkbox functionality
    $(document).on('change', '#cb-select-all-1', function() {
        $('input[name="nomination_ids[]"]').prop('checked', this.checked);
    });
    
    // Edit sponsor functionality (placeholder)
    $(document).on('click', '.edit-sponsor-btn', function() {
        var sponsorId = $(this).data('sponsor-id');
        BangweuluAdmin.showNotice('Edit functionality coming soon!', 'info');
    });
    
    // Enhanced delete confirmation
    $(document).on('click', '.button-link-delete', function(e) {
        if (!confirm('Are you sure you want to delete this item? This action cannot be undone.')) {
            e.preventDefault();
            return false;
        }
    });
    
    // Quick approve functionality
    $(document).on('click', '.quick-approve-btn', function() {
        var inquiryId = $(this).data('inquiry-id');
        var $row = $(this).closest('tr');
        var companyName = $row.find('td:first strong').text();
        
        $('#sponsor-quick-details').html('<p><strong>Company:</strong> ' + companyName + '</p>');
        $('#confirm-quick-approve').data('inquiry-id', inquiryId);
        BangweuluAdmin.showModal('#quick-approve-modal');
    });
    
    // Confirm quick approve
    $(document).on('click', '#confirm-quick-approve', function() {
        var inquiryId = $(this).data('inquiry-id');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'bangweulu_quick_approve_inquiry',
                inquiry_id: inquiryId,
                nonce: bangweulu_admin.nonce
            },
            success: function(response) {
                BangweuluAdmin.hideModal();
                if (response.success) {
                    BangweuluAdmin.showNotice('Sponsor inquiry approved successfully!', 'success');
                    setTimeout(function() {
                        window.location.reload();
                    }, 1500);
                } else {
                    BangweuluAdmin.showNotice('Failed to approve inquiry: ' + response.data.message, 'error');
                }
            },
            error: function() {
                BangweuluAdmin.hideModal();
                BangweuluAdmin.showNotice('Error approving inquiry.', 'error');
            }
        });
    });
    
    // Table row highlighting
    $(document).on('mouseenter', '.wp-list-table tbody tr', function() {
        $(this).addClass('hover');
    }).on('mouseleave', '.wp-list-table tbody tr', function() {
        $(this).removeClass('hover');
    });
    
    // Auto-save form data to localStorage (for recovery)
    var formSelector = '.bangweulu-sponsor-form';
    if ($(formSelector).length) {
        // Load saved data
        BangweuluAdmin.loadFormData(formSelector);
        
        // Save data on input
        $(formSelector + ' input, ' + formSelector + ' select, ' + formSelector + ' textarea').on('input change', function() {
            BangweuluAdmin.saveFormData(formSelector);
        });
        
        // Clear saved data on successful submit
        $(formSelector).on('submit', function() {
            setTimeout(function() {
                BangweuluAdmin.clearFormData(formSelector);
            }, 1000);
        });
    }
});

// Form data persistence functions
BangweuluAdmin.saveFormData = function(formSelector) {
    var formData = {};
    $(formSelector + ' input, ' + formSelector + ' select, ' + formSelector + ' textarea').each(function() {
        var $field = $(this);
        var name = $field.attr('name');
        if (name) {
            formData[name] = $field.val();
        }
    });
    localStorage.setItem('bangweulu_form_data', JSON.stringify(formData));
};

BangweuluAdmin.loadFormData = function(formSelector) {
    var savedData = localStorage.getItem('bangweulu_form_data');
    if (savedData) {
        try {
            var formData = JSON.parse(savedData);
            for (var name in formData) {
                var $field = $(formSelector + ' [name="' + name + '"]');
                if ($field.length && formData[name]) {
                    $field.val(formData[name]);
                    if (name === 'logo_url' && formData[name]) {
                        $('#logo_preview').html('<img src="' + formData[name] + '" alt="Logo Preview">');
                    }
                }
            }
        } catch (e) {
            // Invalid JSON, clear it
            localStorage.removeItem('bangweulu_form_data');
        }
    }
};

BangweuluAdmin.clearFormData = function(formSelector) {
    localStorage.removeItem('bangweulu_form_data');
};

// Enhanced Confirmation Dialog System
BangweuluAdmin.showConfirmDialog = function(options) {
    var defaults = {
        title: 'Confirm Action',
        message: 'Are you sure you want to proceed?',
        confirmText: 'Confirm',
        cancelText: 'Cancel',
        type: 'warning', // warning, danger, info
        onConfirm: function() {},
        onCancel: function() {}
    };
    
    var settings = $.extend({}, defaults, options);
    
    // Remove existing dialog
    $('.bangweulu-confirm-dialog').remove();
    $('.modal-backdrop').remove();
    
    // Create dialog HTML
    var dialogHtml = `
        <div class="modal-backdrop"></div>
        <div class="bangweulu-confirm-dialog">
            <h3>${settings.title}</h3>
            <p>${settings.message}</p>
            <div class="dialog-actions">
                <button type="button" class="button button-secondary dialog-cancel">${settings.cancelText}</button>
                <button type="button" class="button button-primary dialog-confirm">${settings.confirmText}</button>
            </div>
        </div>
    `;
    
    $('body').append(dialogHtml);
    $('body').addClass('modal-open');
    
    // Handle actions
    $('.dialog-confirm').on('click', function() {
        BangweuluAdmin.hideConfirmDialog();
        settings.onConfirm();
    });
    
    $('.dialog-cancel, .modal-backdrop').on('click', function() {
        BangweuluAdmin.hideConfirmDialog();
        settings.onCancel();
    });
    
    // ESC key handler
    $(document).on('keyup.confirmDialog', function(e) {
        if (e.keyCode === 27) {
            BangweuluAdmin.hideConfirmDialog();
            settings.onCancel();
        }
    });
};

BangweuluAdmin.hideConfirmDialog = function() {
    $('.bangweulu-confirm-dialog').remove();
    $('.modal-backdrop').remove();
    $('body').removeClass('modal-open');
    $(document).off('keyup.confirmDialog');
};

// Progress Bar System
BangweuluAdmin.createProgressBar = function(container, options) {
    var defaults = {
        progress: 0,
        showPercentage: true,
        animated: true
    };
    
    var settings = $.extend({}, defaults, options);
    
    var progressHtml = `
        <div class="bangweulu-progress-bar">
            <div class="progress-fill" style="width: ${settings.progress}%"></div>
        </div>
    `;
    
    if (settings.showPercentage) {
        progressHtml += `<div class="progress-text">${settings.progress}%</div>`;
    }
    
    $(container).html(progressHtml);
    
    return {
        update: function(progress) {
            $(container).find('.progress-fill').css('width', progress + '%');
            if (settings.showPercentage) {
                $(container).find('.progress-text').text(progress + '%');
            }
        }
    };
};

// Tooltip System
BangweuluAdmin.initTooltips = function() {
    $(document).on('mouseenter', '.bangweulu-tooltip', function() {
        var $tooltip = $(this);
        var content = $tooltip.data('tooltip') || $tooltip.attr('title');
        
        if (content && !$tooltip.find('.tooltip-content').length) {
            $tooltip.append(`<span class="tooltip-content">${content}</span>`);
            $tooltip.attr('title', ''); // Remove default title
        }
    });
};

// Enhanced Sortable System
BangweuluAdmin.initEnhancedSortable = function(selector, options) {
    var defaults = {
        handle: '.drag-handle',
        placeholder: 'ui-sortable-placeholder',
        tolerance: 'pointer',
        cursor: 'move',
        opacity: 0.8,
        revert: 150,
        onUpdate: function(order) {}
    };
    
    var settings = $.extend({}, defaults, options);
    
    $(selector).sortable({
        handle: settings.handle,
        placeholder: settings.placeholder,
        tolerance: settings.tolerance,
        cursor: settings.cursor,
        opacity: settings.opacity,
        revert: settings.revert,
        helper: function(e, item) {
            // Create a better helper
            var helper = item.clone();
            helper.addClass('ui-sortable-helper');
            return helper;
        },
        start: function(e, ui) {
            ui.placeholder.height(ui.item.height());
            ui.item.addClass('bangweulu-dragging');
        },
        stop: function(e, ui) {
            ui.item.removeClass('bangweulu-dragging');
            
            // Get new order
            var order = [];
            $(selector).children().each(function(index) {
                var id = $(this).data('id') || $(this).data('sponsor-id') || $(this).data('item-id');
                if (id) {
                    order.push(id);
                }
            });
            
            settings.onUpdate(order);
        }
    });
};

// Form Enhancement System
BangweuluAdmin.enhanceForm = function(formSelector) {
    var $form = $(formSelector);
    
    // Add enhanced styling
    $form.addClass('bangweulu-enhanced-form');
    
    // Group form fields
    $form.find('.form-table tr').each(function() {
        var $row = $(this);
        var $th = $row.find('th');
        var $td = $row.find('td');
        
        if ($th.length && $td.length) {
            var fieldHtml = `
                <div class="form-field">
                    <label>${$th.html()}</label>
                    <div class="field-input">${$td.html()}</div>
                </div>
            `;
            $row.replaceWith(fieldHtml);
        }
    });
    
    // Add real-time validation
    $form.find('input[required], select[required], textarea[required]').on('blur', function() {
        BangweuluAdmin.validateField($(this));
    });
    
    // Add form submission handler
    $form.on('submit', function(e) {
        var isValid = BangweuluAdmin.validateForm($form);
        if (!isValid) {
            e.preventDefault();
            BangweuluAdmin.showNotice('Please fix the errors below before submitting.', 'error');
        }
    });
};

// Field Validation
BangweuluAdmin.validateField = function($field) {
    var value = $field.val().trim();
    var fieldType = $field.attr('type');
    var isRequired = $field.attr('required');
    var $fieldContainer = $field.closest('.form-field');
    
    // Clear previous errors
    $fieldContainer.removeClass('error');
    $fieldContainer.find('.error-message').remove();
    
    var errors = [];
    
    // Required validation
    if (isRequired && !value) {
        errors.push('This field is required.');
    }
    
    // Type-specific validation
    if (value) {
        switch (fieldType) {
            case 'email':
                if (!BangweuluAdmin.isValidEmail(value)) {
                    errors.push('Please enter a valid email address.');
                }
                break;
            case 'url':
                if (!BangweuluAdmin.isValidUrl(value)) {
                    errors.push('Please enter a valid URL.');
                }
                break;
            case 'number':
                if (isNaN(value)) {
                    errors.push('Please enter a valid number.');
                }
                break;
        }
    }
    
    // Show errors
    if (errors.length > 0) {
        $fieldContainer.addClass('error');
        $fieldContainer.find('.field-input').append(`<div class="error-message">${errors[0]}</div>`);
        return false;
    }
    
    return true;
};

// Form Validation
BangweuluAdmin.validateForm = function($form) {
    var isValid = true;
    
    $form.find('input, select, textarea').each(function() {
        if (!BangweuluAdmin.validateField($(this))) {
            isValid = false;
        }
    });
    
    return isValid;
};

// Email Validation
BangweuluAdmin.isValidEmail = function(email) {
    var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
};

// Auto-save System
BangweuluAdmin.initAutoSave = function(formSelector, options) {
    var defaults = {
        interval: 30000, // 30 seconds
        storageKey: 'bangweulu_autosave',
        onSave: function() {},
        onRestore: function() {}
    };
    
    var settings = $.extend({}, defaults, options);
    var $form = $(formSelector);
    
    // Load saved data on init
    BangweuluAdmin.restoreFormData($form, settings.storageKey);
    
    // Auto-save on input
    $form.find('input, select, textarea').on('input change', function() {
        clearTimeout(BangweuluAdmin.autoSaveTimeout);
        BangweuluAdmin.autoSaveTimeout = setTimeout(function() {
            BangweuluAdmin.saveFormData($form, settings.storageKey);
            settings.onSave();
        }, 1000);
    });
    
    // Periodic save
    setInterval(function() {
        if ($form.find('input, select, textarea').filter(function() {
            return $(this).val() !== '';
        }).length > 0) {
            BangweuluAdmin.saveFormData($form, settings.storageKey);
        }
    }, settings.interval);
    
    // Clear on successful submit
    $form.on('submit', function() {
        setTimeout(function() {
            localStorage.removeItem(settings.storageKey);
        }, 1000);
    });
};

// Enhanced Form Data Management
BangweuluAdmin.saveFormData = function($form, storageKey) {
    var formData = {};
    
    $form.find('input, select, textarea').each(function() {
        var $field = $(this);
        var name = $field.attr('name');
        var type = $field.attr('type');
        
        if (name) {
            if (type === 'checkbox' || type === 'radio') {
                formData[name] = $field.is(':checked');
            } else {
                formData[name] = $field.val();
            }
        }
    });
    
    localStorage.setItem(storageKey, JSON.stringify(formData));
};

BangweuluAdmin.restoreFormData = function($form, storageKey) {
    var savedData = localStorage.getItem(storageKey);
    
    if (savedData) {
        try {
            var formData = JSON.parse(savedData);
            
            for (var name in formData) {
                var $field = $form.find('[name="' + name + '"]');
                var type = $field.attr('type');
                
                if ($field.length) {
                    if (type === 'checkbox' || type === 'radio') {
                        $field.prop('checked', formData[name]);
                    } else {
                        $field.val(formData[name]);
                    }
                    
                    // Trigger change event for any dependent functionality
                    $field.trigger('change');
                }
            }
        } catch (e) {
            localStorage.removeItem(storageKey);
        }
    }
};

// Keyboard Shortcuts
BangweuluAdmin.initKeyboardShortcuts = function() {
    $(document).on('keydown', function(e) {
        // Ctrl/Cmd + S to save forms
        if ((e.ctrlKey || e.metaKey) && e.keyCode === 83) {
            e.preventDefault();
            var $submitBtn = $('.button-primary[type="submit"]:visible').first();
            if ($submitBtn.length) {
                $submitBtn.click();
                BangweuluAdmin.showNotice('Form saved via keyboard shortcut!', 'success');
            }
        }
        
        // Ctrl/Cmd + K for quick search (if implemented)
        if ((e.ctrlKey || e.metaKey) && e.keyCode === 75) {
            e.preventDefault();
            var $searchField = $('input[type="search"]:visible').first();
            if ($searchField.length) {
                $searchField.focus();
            }
        }
    });
};

// Initialize all enhanced features
$(document).ready(function() {
    // Initialize tooltips
    BangweuluAdmin.initTooltips();
    
    // Initialize keyboard shortcuts
    BangweuluAdmin.initKeyboardShortcuts();
    
    // Enhance existing forms
    $('.bangweulu-sponsor-form').each(function() {
        BangweuluAdmin.enhanceForm(this);
        BangweuluAdmin.initAutoSave(this, {
            storageKey: 'bangweulu_sponsor_form'
        });
    });
    
    // Add smooth animations to new elements
    $('.bangweulu-admin-section').addClass('bangweulu-animate-in');
    
    // Enhanced delete confirmations
    $(document).on('click', '.button-link-delete', function(e) {
        e.preventDefault();
        var $link = $(this);
        var itemName = $link.closest('tr').find('td:first').text().trim() || 'this item';
        
        BangweuluAdmin.showConfirmDialog({
            title: 'Delete Confirmation',
            message: `Are you sure you want to delete "${itemName}"? This action cannot be undone.`,
            confirmText: 'Delete',
            cancelText: 'Cancel',
            type: 'danger',
            onConfirm: function() {
                window.location.href = $link.attr('href');
            }
        });
    });
    
    // Enhanced bulk actions
    $(document).on('change', 'select[name="bulk_action"]', function() {
        var action = $(this).val();
        var $form = $(this).closest('form');
        
        if (action === 'reject') {
            $form.find('input[name="rejection_reason"]').show().focus();
        } else {
            $form.find('input[name="rejection_reason"]').hide();
        }
    });
    
    // Smart table enhancements
    $('.wp-list-table').each(function() {
        var $table = $(this);
        
        // Add enhanced styling
        $table.closest('.tablenav').addClass('bangweulu-enhanced-table');
        
        // Add row selection feedback
        $table.find('tbody tr').on('click', 'input[type="checkbox"]', function() {
            var $row = $(this).closest('tr');
            if ($(this).is(':checked')) {
                $row.addClass('selected');
            } else {
                $row.removeClass('selected');
            }
        });
    });
});