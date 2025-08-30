jQuery(document).ready(function($) {
    
    // Initialize admin functionality
    initQueueManagement();
    initMemberManagement();
    initSettingsPage();
    
    function initQueueManagement() {
        // Approve/Reject member queue items
        $('.approve-member, .reject-member').on('click', function() {
            var button = $(this);
            var queueId = button.data('queue-id');
            var actionType = button.hasClass('approve-member') ? 'approve' : 'reject';
            
            var confirmMessage = actionType === 'approve' 
                ? 'Are you sure you want to approve this membership application? This will create a user account and grant club membership.'
                : 'Are you sure you want to reject this membership application? This action cannot be undone.';
            
            if (!confirm(confirmMessage)) {
                return;
            }
            
            button.prop('disabled', true);
            var originalText = button.text();
            button.text(actionType === 'approve' ? 'Approving...' : 'Rejecting...');
            
            $.post(club_admin_ajax.ajax_url, {
                action: 'process_member_queue',
                queue_id: queueId,
                action_type: actionType,
                nonce: club_admin_ajax.nonce
            }, function(response) {
                if (response.success) {
                    var row = $('#queue-row-' + queueId);
                    row.fadeOut(function() {
                        $(this).remove();
                        
                        // Check if any rows remain
                        if ($('tbody tr:visible').length === 0) {
                            $('.wp-list-table').after('<div class="notice notice-info"><p>All applications have been processed!</p></div>');
                            setTimeout(function() {
                                location.reload();
                            }, 2000);
                        }
                    });
                    
                    showAdminNotice('Member application ' + actionType + 'd successfully!', 'success');
                } else {
                    showAdminNotice('Error processing application: ' + (response.data || 'Unknown error'), 'error');
                    button.prop('disabled', false).text(originalText);
                }
            }).fail(function() {
                showAdminNotice('Network error. Please try again.', 'error');
                button.prop('disabled', false).text(originalText);
            });
        });
        
        // Bulk approve functionality
        if ($('.approve-member').length > 1) {
            $('.wp-list-table thead tr').prepend('<th><input type="checkbox" id="select-all-queue"></th>');
            $('.wp-list-table tbody tr').each(function() {
                var queueId = $(this).find('.approve-member').data('queue-id');
                $(this).prepend('<td><input type="checkbox" class="queue-checkbox" value="' + queueId + '"></td>');
            });
            
            $('.wp-list-table').after(
                '<div class="tablenav bottom">' +
                '<div class="alignleft actions">' +
                '<button class="button action bulk-approve" disabled>Bulk Approve Selected</button>' +
                '</div>' +
                '</div>'
            );
            
            // Handle select all
            $('#select-all-queue').on('change', function() {
                $('.queue-checkbox').prop('checked', $(this).is(':checked'));
                toggleBulkActions();
            });
            
            // Handle individual checkboxes
            $('.queue-checkbox').on('change', function() {
                toggleBulkActions();
                var allChecked = $('.queue-checkbox:checked').length === $('.queue-checkbox').length;
                $('#select-all-queue').prop('checked', allChecked);
            });
            
            // Bulk approve action
            $('.bulk-approve').on('click', function() {
                var selectedIds = $('.queue-checkbox:checked').map(function() {
                    return $(this).val();
                }).get();
                
                if (selectedIds.length === 0) {
                    alert('Please select applications to approve.');
                    return;
                }
                
                if (!confirm('Are you sure you want to approve ' + selectedIds.length + ' membership applications?')) {
                    return;
                }
                
                bulkProcessQueue(selectedIds, 'approve');
            });
        }
    }
    
    function toggleBulkActions() {
        var checkedCount = $('.queue-checkbox:checked').length;
        $('.bulk-approve').prop('disabled', checkedCount === 0);
    }
    
    function bulkProcessQueue(ids, action) {
        var processed = 0;
        var total = ids.length;
        var progressBar = $('<div class="bulk-progress"><div class="progress-bar"><div class="progress-fill"></div></div><div class="progress-text">Processing: 0/' + total + '</div></div>');
        $('.bulk-approve').after(progressBar);
        
        function processNext() {
            if (processed >= total) {
                progressBar.find('.progress-text').text('Complete!');
                setTimeout(function() {
                    location.reload();
                }, 1000);
                return;
            }
            
            var queueId = ids[processed];
            
            $.post(club_admin_ajax.ajax_url, {
                action: 'process_member_queue',
                queue_id: queueId,
                action_type: action,
                nonce: club_admin_ajax.nonce
            }, function(response) {
                processed++;
                var progress = (processed / total) * 100;
                progressBar.find('.progress-fill').css('width', progress + '%');
                progressBar.find('.progress-text').text('Processing: ' + processed + '/' + total);
                
                if (response.success) {
                    $('#queue-row-' + queueId).fadeOut();
                }
                
                processNext();
            }).fail(function() {
                processed++;
                processNext();
            });
        }
        
        processNext();
    }
    
    function initMemberManagement() {
        var modal = $('#points-edit-modal');
        
        // Edit points button
        $('.edit-points').on('click', function() {
            var userId = $(this).data('user-id');
            var currentPoints = $(this).prev('span').text().replace(/,/g, '');
            
            $('#edit-user-id').val(userId);
            $('#points-amount').val('');
            $('#points-reason').val('Admin adjustment');
            modal.show();
        });
        
        // Close modal
        $('.close-modal, .cancel-edit').on('click', function() {
            modal.hide();
            $('#points-edit-form')[0].reset();
        });
        
        // Submit points edit
        $('#points-edit-form').on('submit', function(e) {
            e.preventDefault();
            
            var submitBtn = $(this).find('button[type="submit"]');
            var originalText = submitBtn.text();
            submitBtn.prop('disabled', true).text('Updating...');
            
            var formData = {
                action: 'update_member_points',
                user_id: $('#edit-user-id').val(),
                action_type: $('#points-action').val(),
                points: parseInt($('#points-amount').val()),
                reason: $('#points-reason').val() || 'Admin adjustment',
                nonce: club_admin_ajax.nonce
            };
            
            $.post(club_admin_ajax.ajax_url, formData, function(response) {
                if (response.success) {
                    var userId = formData.user_id;
                    $('#points-display-' + userId).text(response.data.new_balance.toLocaleString());
                    modal.hide();
                    $('#points-edit-form')[0].reset();
                    
                    showAdminNotice('Points updated successfully!', 'success');
                } else {
                    showAdminNotice('Error updating points: ' + (response.data || 'Unknown error'), 'error');
                }
            }).fail(function() {
                showAdminNotice('Network error. Please try again.', 'error');
            }).always(function() {
                submitBtn.prop('disabled', false).text(originalText);
            });
        });
        
        // Member statistics refresh
        $('.refresh-stats').on('click', function() {
            location.reload();
        });
        
        // Export members functionality
        $('.export-members').on('click', function() {
            var exportUrl = ajaxurl + '?action=export_club_members&nonce=' + club_admin_ajax.nonce;
            window.open(exportUrl, '_blank');
        });
    }
    
    function initSettingsPage() {
        // Settings form validation
        $('form[action=""]').on('submit', function() {
            var valid = true;
            var errors = [];
            
            // Validate points to currency ratio
            var ratio = parseFloat($('#points_to_currency_ratio').val());
            if (isNaN(ratio) || ratio <= 0) {
                errors.push('Points to currency ratio must be a positive number.');
                valid = false;
            }
            
            // Validate birthday discount percentage
            var discount = parseInt($('#birthday_discount_percentage').val());
            if (isNaN(discount) || discount < 0 || discount > 100) {
                errors.push('Birthday discount must be between 0 and 100.');
                valid = false;
            }
            
            // Validate minimum order
            var minOrder = parseFloat($('#minimum_order_for_points').val());
            if (isNaN(minOrder) || minOrder < 0) {
                errors.push('Minimum order must be a non-negative number.');
                valid = false;
            }
            
            // Validate max points usage
            var maxUsage = parseInt($('#max_points_usage_percentage').val());
            if (isNaN(maxUsage) || maxUsage < 1 || maxUsage > 100) {
                errors.push('Maximum points usage must be between 1 and 100.');
                valid = false;
            }
            
            if (!valid) {
                alert('Please fix the following errors:\n\n' + errors.join('\n'));
                return false;
            }
        });
        
        // Settings preview functionality
        $('.preview-settings').on('click', function() {
            var settings = {
                ratio: $('#points_to_currency_ratio').val(),
                birthday: $('#birthday_discount_percentage').val(),
                minOrder: $('#minimum_order_for_points').val(),
                maxUsage: $('#max_points_usage_percentage').val(),
                welcome: $('#welcome_benefit_default').val()
            };
            
            showSettingsPreview(settings);
        });
        
        // Reset to defaults
        $('.reset-defaults').on('click', function() {
            if (confirm('Are you sure you want to reset all settings to default values?')) {
                $('#points_to_currency_ratio').val('2');
                $('#birthday_discount_percentage').val('10');
                $('#minimum_order_for_points').val('50');
                $('#max_points_usage_percentage').val('100');
                $('#welcome_benefit_default').val('0');
                $('#enable_email_notifications').val('yes');
                $('#popup_delay_seconds').val('3');
            }
        });
    }
    
    function showSettingsPreview(settings) {
        var preview = $('<div class="settings-preview-modal">' +
            '<div class="preview-content">' +
            '<span class="close-preview">&times;</span>' +
            '<h3>Settings Preview</h3>' +
            '<div class="preview-examples">' +
            '<h4>Example Scenarios:</h4>' +
            '<div class="scenario">' +
            '<strong>100 NIS Order:</strong><br>' +
            '• Points earned: ' + Math.floor(100 / parseFloat(settings.ratio)) + '<br>' +
            '• Max points usable: ' + Math.floor((100 * parseInt(settings.maxUsage) / 100) / parseFloat(settings.ratio)) + '<br>' +
            '• Birthday discount: ' + (100 * parseInt(settings.birthday) / 100).toFixed(2) + ' NIS' +
            '</div>' +
            '<div class="scenario">' +
            '<strong>200 NIS Order:</strong><br>' +
            '• Points earned: ' + Math.floor(200 / parseFloat(settings.ratio)) + '<br>' +
            '• Max points usable: ' + Math.floor((200 * parseInt(settings.maxUsage) / 100) / parseFloat(settings.ratio)) + '<br>' +
            '• Birthday discount: ' + (200 * parseInt(settings.birthday) / 100).toFixed(2) + ' NIS' +
            '</div>' +
            '</div>' +
            '<button class="button button-primary close-preview">Close</button>' +
            '</div>' +
            '</div>');
        
        $('body').append(preview);
        preview.fadeIn();
        
        preview.find('.close-preview').on('click', function() {
            preview.fadeOut(function() {
                $(this).remove();
            });
        });
    }
    
    function showAdminNotice(message, type) {
        var notice = $('<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>');
        $('.wrap h1').after(notice);
        
        notice.delay(4000).fadeOut(function() {
            $(this).remove();
        });
    }
    
    // Click outside modal to close
    $(document).on('click', '.club-modal, .settings-preview-modal', function(e) {
        if (e.target === this) {
            $(this).fadeOut();
        }
    });
    
    // Enhanced table interactions
    $('.wp-list-table tbody tr').hover(
        function() {
            $(this).addClass('hover');
        },
        function() {
            $(this).removeClass('hover');
        }
    );
});

// Additional CSS for admin enhancements
jQuery(document).ready(function($) {
    $('<style>')
        .prop('type', 'text/css')
        .html(`
            .club-stat-box {
                background: #fff;
                border: 1px solid #ddd;
                border-radius: 8px;
                padding: 20px;
                text-align: center;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                transition: transform 0.2s ease;
            }
            
            .club-stat-box:hover {
                transform: translateY(-2px);
                box-shadow: 0 4px 8px rgba(0,0,0,0.15);
            }
            
            .bulk-progress {
                margin: 10px 0;
                padding: 10px;
                border: 1px solid #ddd;
                border-radius: 4px;
                background: #f9f9f9;
            }
            
            .progress-bar {
                width: 100%;
                height: 20px;
                background: #e0e0e0;
                border-radius: 10px;
                overflow: hidden;
                margin-bottom: 8px;
            }
            
            .progress-fill {
                height: 100%;
                background: linear-gradient(90deg, #4CAF50, #45a049);
                width: 0%;
                transition: width 0.3s ease;
            }
            
            .progress-text {
                text-align: center;
                font-weight: bold;
                color: #333;
            }
            
            .settings-preview-modal {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.7);
                z-index: 9999;
                display: none;
            }
            
            .preview-content {
                background: #fff;
                margin: 5% auto;
                padding: 30px;
                border-radius: 8px;
                width: 90%;
                max-width: 600px;
                position: relative;
            }
            
            .close-preview {
                position: absolute;
                top: 10px;
                right: 15px;
                background: none;
                border: none;
                font-size: 24px;
                cursor: pointer;
                color: #666;
            }
            
            .scenario {
                background: #f9f9f9;
                padding: 15px;
                margin: 10px 0;
                border-left: 4px solid #0073aa;
                border-radius: 4px;
            }
            
            .wp-list-table tbody tr.hover {
                background: #f0f8ff;
            }
        `)
        .appendTo('head');
});