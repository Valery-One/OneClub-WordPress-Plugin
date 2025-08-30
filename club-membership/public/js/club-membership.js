jQuery(document).ready(function($) {
    
    // Form validation patterns
    const validation = {
        phone: /^0\d{9}$/,
        email: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
        required_fields: ['first_name', 'last_name', 'phone_mobile', 'email', 'birthday']
    };
    
    // Initialize checkout functionality if on checkout page
    if (club_membership.is_checkout) {
        initCheckoutFunctionality();
    }
    
    // Initialize join form functionality
    initJoinFormFunctionality();
    
    // Initialize popups with delay
    setTimeout(function() {
        initPopupFunctionality();
    }, club_membership.popup_delay);
    
    function initCheckoutFunctionality() {
        // Points usage functionality
        $('#use-points-btn').on('click', function(e) {
            e.preventDefault();
            showPointsModal();
        });
        
        // Welcome benefit usage
        $('#use-welcome-btn').on('click', function(e) {
            e.preventDefault();
            useWelcomeBenefit();
        });
        
        // Points slider functionality
        $('#points-slider').on('input', function() {
            updatePointsPreview();
        });
        
        // Apply points
        $('#apply-points').on('click', function() {
            applySelectedPoints();
        });
        
        // Close modal functionality
        $('.close-modal').on('click', function() {
            closeModal();
        });
        
        // Pre-payment notification check
        $('body').on('click', '.woocommerce-checkout-payment button[type="submit"]', function(e) {
            if (hasUnusedBenefits()) {
                e.preventDefault();
                showUnusedBenefitsPopup();
            }
        });
    }
    
    function initJoinFormFunctionality() {
        // Join form submission
        $('#club-join-form').on('submit', function(e) {
            e.preventDefault();
            
            if (validateJoinForm()) {
                submitJoinForm();
            }
        });
        
        // Real-time validation
        $('#club-join-form input').on('blur', function() {
            validateField($(this));
        });
        
        // Phone format validation
        $('#club_phone_mobile').on('input', function() {
            var phone = $(this).val().replace(/\D/g, '');
            if (phone.length <= 10) {
                $(this).val(phone);
            }
        });
    }
    
    function initPopupFunctionality() {
        // Show membership check popup for non-logged users on checkout
        if (club_membership.is_checkout && club_membership.user_id === 0) {
            showMembershipCheckPopup();
        }
        
        // Club login link functionality
        $('#club-login-link').on('click', function(e) {
            e.preventDefault();
            showLoginPopup();
        });
        
        // Club join link functionality
        $('#club-join-link').on('click', function(e) {
            e.preventDefault();
            showJoinPopup();
        });
        
        // Close popup functionality
        $('.club-popup-close').on('click', function() {
            $(this).closest('.club-popup').fadeOut();
        });
    }
    
    function showPointsModal() {
        var availablePoints = parseInt($('#user-points').text());
        var cartTotal = getCartTotal();
        var maxUsablePoints = Math.min(availablePoints, Math.floor(cartTotal / club_membership.points_ratio));
        
        $('#modal-available-points').text(availablePoints);
        $('#points-slider').attr('max', maxUsablePoints).val(0);
        $('#points-to-use').text('0');
        $('#discount-preview').text(formatCurrency(0));
        
        $('#points-selection-modal').show();
    }
    
    function updatePointsPreview() {
        var pointsToUse = parseInt($('#points-slider').val());
        var discountAmount = pointsToUse * club_membership.points_ratio;
        
        $('#points-to-use').text(pointsToUse);
        $('#discount-preview').text(formatCurrency(discountAmount));
    }
    
    function applySelectedPoints() {
        var pointsToUse = parseInt($('#points-slider').val());
        var cartTotal = getCartTotal();
        
        if (pointsToUse === 0) {
            alert('Please select points to use.');
            return;
        }
        
        $.post(club_membership.ajax_url, {
            action: 'use_club_points',
            user_id: club_membership.user_id,
            points: pointsToUse,
            order_total: cartTotal,
            nonce: club_membership.nonce
        }, function(response) {
            if (response.success) {
                updateBenefitsSummary('points', {
                    points: response.data.points_used,
                    discount: response.data.discount_formatted
                });
                closeModal();
                $('body').trigger('update_checkout');
            } else {
                alert('Error applying points: ' + response.data);
            }
        }).fail(function() {
            alert('Error applying points. Please try again.');
        });
    }
    
    function useWelcomeBenefit() {
        if (!confirm('Are you sure you want to use your welcome benefit for this order?')) {
            return;
        }
        
        $.post(club_membership.ajax_url, {
            action: 'use_welcome_benefit',
            user_id: club_membership.user_id,
            nonce: club_membership.nonce
        }, function(response) {
            if (response.success) {
                updateBenefitsSummary('welcome', {
                    amount: response.data.benefit_formatted
                });
                $('#use-welcome-btn').prop('disabled', true).text('Applied');
                $('body').trigger('update_checkout');
            } else {
                alert('Error applying welcome benefit: ' + response.data);
            }
        }).fail(function() {
            alert('Error applying welcome benefit. Please try again.');
        });
    }
    
    function updateBenefitsSummary(type, data) {
        var summary = $('#benefits-summary');
        var list = $('#applied-benefits-list');
        
        if (type === 'points') {
            list.append('<li>Points Used: ' + data.points + ' (' + data.discount + ')</li>');
        } else if (type === 'welcome') {
            list.append('<li>Welcome Benefit: ' + data.amount + '</li>');
        }
        
        summary.show();
        updateTotalSavings();
    }
    
    function updateTotalSavings() {
        var totalSavings = 0;
        $('#applied-benefits-list li').each(function() {
            var text = $(this).text();
            var match = text.match(/[\d,]+\.?\d*/g);
            if (match) {
                totalSavings += parseFloat(match[match.length - 1].replace(',', ''));
            }
        });
        
        $('#total-savings').text(formatCurrency(totalSavings));
    }
    
    function hasUnusedBenefits() {
        var hasPoints = parseInt($('#user-points').text()) > 0;
        var hasWelcome = $('#use-welcome-btn:not(:disabled)').length > 0;
        return hasPoints || hasWelcome;
    }
    
    function showUnusedBenefitsPopup() {
        var popup = $('<div class="club-popup unused-benefits-popup">' +
            '<div class="club-popup-content">' +
            '<h3>🎖️ Don\'t forget your benefits!</h3>' +
            '<p>You have unused club benefits available for this order:</p>' +
            '<ul id="unused-benefits-list"></ul>' +
            '<p><strong>Do you want to continue without using these benefits?</strong></p>' +
            '<button class="button button-primary use-benefits-btn">Use Benefits</button>' +
            '<button class="button continue-anyway-btn">Continue Anyway</button>' +
            '<span class="club-popup-close">&times;</span>' +
            '</div>' +
            '</div>');
        
        var unusedList = popup.find('#unused-benefits-list');
        
        if (parseInt($('#user-points').text()) > 0) {
            unusedList.append('<li>Available Points: ' + $('#user-points').text() + '</li>');
        }
        
        if ($('#use-welcome-btn:not(:disabled)').length > 0) {
            unusedList.append('<li>Welcome Benefit: ' + $('#welcome-amount').text() + '</li>');
        }
        
        $('body').append(popup);
        popup.fadeIn();
        
        popup.find('.use-benefits-btn').on('click', function() {
            popup.remove();
        });
        
        popup.find('.continue-anyway-btn').on('click', function() {
            popup.remove();
            $('#place_order').trigger('click');
        });
        
        popup.find('.club-popup-close').on('click', function() {
            popup.remove();
        });
    }
    
    function validateJoinForm() {
        var isValid = true;
        
        validation.required_fields.forEach(function(field) {
            var input = $('#club_' + field);
            if (!validateField(input)) {
                isValid = false;
            }
        });
        
        return isValid;
    }
    
    function validateField(input) {
        var field = input.attr('name').replace('club_', '');
        var value = input.val().trim();
        var errorMsg = '';
        
        // Remove existing error
        input.removeClass('error');
        input.next('.error-message').remove();
        
        if (!value) {
            errorMsg = 'This field is required.';
        } else if (field === 'phone_mobile' && !validation.phone.test(value)) {
            errorMsg = 'Phone must be 10 digits starting with 0.';
        } else if (field === 'email' && !validation.email.test(value)) {
            errorMsg = 'Please enter a valid email address.';
        } else if (field === 'birthday') {
            var date = new Date(value);
            var today = new Date();
            if (date >= today) {
                errorMsg = 'Please enter a valid birthday.';
            }
        }
        
        if (errorMsg) {
            input.addClass('error');
            input.after('<div class="error-message">' + errorMsg + '</div>');
            return false;
        }
        
        return true;
    }
    
    function submitJoinForm() {
        var submitBtn = $('#club-join-form button[type="submit"]');
        var originalText = submitBtn.text();
        
        submitBtn.prop('disabled', true).text('Submitting...');
        
        var formData = {
            action: 'club_join_form_submit',
            nonce: club_membership.nonce
        };
        
        validation.required_fields.forEach(function(field) {
            formData[field] = $('#club_' + field).val().trim();
        });
        
        $.post(club_membership.ajax_url, formData, function(response) {
            if (response.success) {
                showSuccessMessage(response.data);
                $('#club-join-form')[0].reset();
            } else {
                showErrorMessage(response.data);
            }
        }).fail(function() {
            showErrorMessage('There was an error submitting your application. Please try again.');
        }).always(function() {
            submitBtn.prop('disabled', false).text(originalText);
        });
    }
    
    function showSuccessMessage(message) {
        var successDiv = $('<div class="club-message success">' + message + '</div>');
        $('#club-join-form').prepend(successDiv);
        successDiv.delay(5000).fadeOut();
    }
    
    function showErrorMessage(message) {
        var errorDiv = $('<div class="club-message error">' + message + '</div>');
        $('#club-join-form').prepend(errorDiv);
        errorDiv.delay(5000).fadeOut();
    }
    
    function showMembershipCheckPopup() {
        if ($('#membership-check-popup').length > 0) {
            return;
        }
        
        var popup = $('<div id="membership-check-popup" class="club-popup">' +
            '<div class="club-popup-content">' +
            '<h3>🎖️ Are you already a club member?</h3>' +
            '<p>Check your membership status to unlock exclusive benefits!</p>' +
            '<input type="email" id="membership-check-email" placeholder="Enter your email address">' +
            '<button id="check-membership-btn" class="button button-primary">Check Membership</button>' +
            '<p><a href="#" id="not-member-link">I\'m not a member - Join now!</a></p>' +
            '<span class="club-popup-close">&times;</span>' +
            '</div>' +
            '</div>');
        
        $('body').append(popup);
        popup.fadeIn();
        
        popup.find('#check-membership-btn').on('click', function() {
            checkMembershipStatus();
        });
        
        popup.find('#not-member-link').on('click', function(e) {
            e.preventDefault();
            popup.fadeOut();
            showJoinPopup();
        });
    }
    
    function checkMembershipStatus() {
        var email = $('#membership-check-email').val();
        
        if (!validation.email.test(email)) {
            alert('Please enter a valid email address.');
            return;
        }
        
        $.post(club_membership.ajax_url, {
            action: 'check_club_membership',
            email: email,
            nonce: club_membership.nonce
        }, function(response) {
            if (response.success) {
                if (response.data.is_member) {
                    showMemberFoundPopup(response.data);
                } else {
                    showNonMemberPopup(response.data.has_account);
                }
            } else {
                showNonMemberPopup(false);
            }
        });
    }
    
    function showMemberFoundPopup(memberData) {
        $('#membership-check-popup').fadeOut(function() {
            var popup = $('<div class="club-popup member-found-popup">' +
                '<div class="club-popup-content">' +
                '<h3>🎉 Welcome back, club member!</h3>' +
                '<p><strong>Your Benefits:</strong></p>' +
                '<ul>' +
                '<li>Points Available: ' + memberData.points + '</li>' +
                '<li>Welcome Benefit: ' + formatCurrency(memberData.welcome_benefit) + '</li>' +
                '</ul>' +
                '<p><a href="' + memberData.login_url + '" class="button button-primary">Login to Use Benefits</a></p>' +
                '<span class="club-popup-close">&times;</span>' +
                '</div>' +
                '</div>');
            
            $('body').append(popup);
            popup.fadeIn();
        });
    }
    
    function showNonMemberPopup(hasAccount) {
        $('#membership-check-popup').fadeOut(function() {
            var message = hasAccount 
                ? 'You have an account but are not a club member yet.' 
                : 'No account found with this email.';
            
            var popup = $('<div class="club-popup non-member-popup">' +
                '<div class="club-popup-content">' +
                '<h3>Join Our Club Today!</h3>' +
                '<p>' + message + '</p>' +
                '<p>Join our club to enjoy exclusive benefits and earn points with every purchase!</p>' +
                '<button class="button button-primary join-now-btn">Join Now</button>' +
                '<span class="club-popup-close">&times;</span>' +
                '</div>' +
                '</div>');
            
            $('body').append(popup);
            popup.fadeIn();
            
            popup.find('.join-now-btn').on('click', function() {
                popup.fadeOut();
                showJoinPopup();
            });
        });
    }
    
    function showJoinPopup() {
        if ($('#join-popup').length > 0) {
            $('#join-popup').fadeIn();
            return;
        }
        
        var popup = $('<div id="join-popup" class="club-popup">' +
            '<div class="club-popup-content">' +
            '<span class="club-popup-close">&times;</span>' +
            '<div id="join-popup-content"></div>' +
            '</div>' +
            '</div>');
        
        // Load join form via shortcode (simplified version)
        popup.find('#join-popup-content').html(
            '<h3>Join Our Club</h3>' +
            '<form id="club-join-form-popup">' +
            '<p><input type="text" name="club_first_name" id="club_first_name_popup" placeholder="First Name" required></p>' +
            '<p><input type="text" name="club_last_name" id="club_last_name_popup" placeholder="Last Name" required></p>' +
            '<p><input type="tel" name="club_phone_mobile" id="club_phone_mobile_popup" placeholder="Phone (10 digits)" required></p>' +
            '<p><input type="email" name="club_email" id="club_email_popup" placeholder="Email Address" required></p>' +
            '<p><input type="date" name="club_birthday" id="club_birthday_popup" required></p>' +
            '<p><button type="submit" class="button button-primary">Join Club</button></p>' +
            '</form>'
        );
        
        $('body').append(popup);
        popup.fadeIn();
        
        // Reattach form functionality for popup form
        popup.find('#club-join-form-popup').on('submit', function(e) {
            e.preventDefault();
            submitPopupJoinForm();
        });
    }
    
    function submitPopupJoinForm() {
        var formData = {
            action: 'club_join_form_submit',
            first_name: $('#club_first_name_popup').val(),
            last_name: $('#club_last_name_popup').val(),
            phone_mobile: $('#club_phone_mobile_popup').val(),
            email: $('#club_email_popup').val(),
            birthday: $('#club_birthday_popup').val(),
            nonce: club_membership.nonce
        };
        
        $.post(club_membership.ajax_url, formData, function(response) {
            if (response.success) {
                $('#join-popup .club-popup-content').html(
                    '<h3>✅ Application Submitted!</h3>' +
                    '<p>' + response.data + '</p>' +
                    '<button class="button" onclick="$(\'#join-popup\').fadeOut();">Close</button>'
                );
            } else {
                alert('Error: ' + response.data);
            }
        });
    }
    
    // Utility functions
    function closeModal() {
        $('.club-modal').hide();
    }
    
    function getCartTotal() {
        // Try to get from WooCommerce checkout data
        if (typeof wc_checkout_params !== 'undefined') {
            return parseFloat($('.order-total .amount').text().replace(/[^\d.-]/g, ''));
        }
        return 0;
    }
    
    function formatCurrency(amount) {
        return club_membership.currency_symbol + amount.toFixed(2);
    }
});