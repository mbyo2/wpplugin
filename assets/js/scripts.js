// Bangweulu Awards - Frontend Scripts

jQuery(document).ready(function($) {
    
    // Countdown Timer
    function initCountdown(elementId, targetDate) {
        const countdownEl = $('#' + elementId);
        if (!countdownEl.length) return;
        
        const target = new Date(targetDate).getTime();
        
        function updateCountdown() {
            const now = new Date().getTime();
            const distance = target - now;
            
            if (distance < 0) {
                countdownEl.html('<div class="countdown-expired">Event Started!</div>');
                return;
            }
            
            const days = Math.floor(distance / (1000 * 60 * 60 * 24));
            const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);
            
            countdownEl.html(`
                <div class="countdown-item">
                    <div class="countdown-number">${days}</div>
                    <div class="countdown-label">Days</div>
                </div>
                <div class="countdown-item">
                    <div class="countdown-number">${hours}</div>
                    <div class="countdown-label">Hours</div>
                </div>
                <div class="countdown-item">
                    <div class="countdown-number">${minutes}</div>
                    <div class="countdown-label">Minutes</div>
                </div>
                <div class="countdown-item">
                    <div class="countdown-number">${seconds}</div>
                    <div class="countdown-label">Seconds</div>
                </div>
            `);
        }
        
        updateCountdown();
        setInterval(updateCountdown, 1000);
    }
    
    // Initialize countdowns with correct dates
    initCountdown('countdown-timer', '2026-01-15T00:00:00'); // Event date
    initCountdown('countdown-timer-nominate', '2025-11-25T23:59:59'); // Nomination end
    initCountdown('countdown-timer-vote', '2026-01-03T23:59:59'); // Voting end
    
    // Nomination Form Handler
    $('#bangweulu-nominate-form').on('submit', function(e) {
        e.preventDefault();
        
        // Clear previous error messages
        $('.form-error').remove();
        
        // Validate required fields
        let hasErrors = false;
        const category = $('#category').val();
        const artistName = $('#artist_name').val().trim();
        
        if (!category) {
            showFieldError('#category', 'Please select a category');
            hasErrors = true;
        }
        
        if (!artistName) {
            showFieldError('#artist_name', 'Please enter an artist name');
            hasErrors = true;
        }
        
        if (hasErrors) {
            return;
        }
        
        const formData = {
            action: 'bangweulu_submit_nomination',
            nonce: bangweuluAjax.nonce,
            category: category,
            artist_name: artistName,
            nominator_email: $('#nominator_email').val()
        };
        
        // Show loading state
        const submitBtn = $(this).find('button[type="submit"]');
        const originalText = submitBtn.text();
        submitBtn.prop('disabled', true).html('<span class="loading-spinner"></span> Processing...');
        
        $.ajax({
            url: bangweuluAjax.ajaxurl,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    // Show success message
                    showSuccessMessage('Nomination submitted successfully! Redirecting to checkout...');
                    
                    // Redirect to checkout
                    if (response.data.redirect_url) {
                        setTimeout(function() {
                            window.location.href = response.data.redirect_url;
                        }, 1500);
                    } else {
                        $('#bangweulu-nominate-form')[0].reset();
                        submitBtn.prop('disabled', false).text(originalText);
                    }
                } else {
                    showErrorMessage(response.data.message || 'An error occurred. Please try again.');
                    submitBtn.prop('disabled', false).text(originalText);
                }
            },
            error: function() {
                showErrorMessage('Network error. Please check your connection and try again.');
                submitBtn.prop('disabled', false).text(originalText);
            }
        });
    });
    
    // Vote Form Handler
    $('#bangweulu-vote-form').on('submit', function(e) {
        e.preventDefault();
        
        const formData = {
            action: 'bangweulu_submit_vote',
            nonce: bangweuluAjax.nonce,
            category: $('#vote_category').val(),
            artist: $('#artist').val(),
            number_of_votes: $('#number_of_votes').val()
        };
        
        // Disable submit button to prevent double submission
        const submitBtn = $(this).find('button[type="submit"]');
        submitBtn.prop('disabled', true).text('Processing...');
        
        $.ajax({
            url: bangweuluAjax.ajaxurl,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    // Redirect to checkout
                    if (response.data.redirect_url) {
                        window.location.href = response.data.redirect_url;
                    } else {
                        alert(response.data.message);
                        $('#bangweulu-vote-form')[0].reset();
                        $('#artist').prop('disabled', true);
                        submitBtn.prop('disabled', false).text('Vote Now');
                    }
                } else {
                    alert('Error: ' + response.data.message);
                    submitBtn.prop('disabled', false).text('Vote Now');
                }
            },
            error: function() {
                alert('An error occurred. Please try again.');
                submitBtn.prop('disabled', false).text('Vote Now');
            }
        });
    });
    
    // Update vote total
    $('#number_of_votes').on('input', function() {
        const votes = parseInt($(this).val()) || 1;
        const total = votes * 5;
        $('#vote-total-amount').text(total);
    });
    
    // Enable artist select when category is chosen
    $('#vote_category').on('change', function() {
        const category = $(this).val();
        const $artistSelect = $('#artist');
        
        if (category) {
            // Show loading state
            $artistSelect.prop('disabled', true);
            $artistSelect.html('<option value="">Loading artists...</option>');
            
            // Fetch approved nominees for this category
            $.ajax({
                url: bangweuluAjax.ajaxurl,
                type: 'POST',
                data: {
                    action: 'bangweulu_get_approved_nominees',
                    category: category,
                    nonce: bangweuluAjax.nonce
                },
                success: function(response) {
                    if (response.success) {
                        let options = '<option value="">Select an artist</option>';
                        
                        if (response.data.nominees.length > 0) {
                            response.data.nominees.forEach(function(nominee) {
                                options += `<option value="${nominee.value}">${nominee.label}</option>`;
                            });
                            $artistSelect.prop('disabled', false);
                        } else {
                            options = '<option value="">No approved nominees in this category</option>';
                        }
                        
                        $artistSelect.html(options);
                    } else {
                        $artistSelect.html('<option value="">Error loading artists</option>');
                    }
                },
                error: function() {
                    $artistSelect.html('<option value="">Error loading artists</option>');
                }
            });
        } else {
            $artistSelect.prop('disabled', true);
            $artistSelect.html('<option value="">Select an artist</option>');
        }
    });
    
    // Helper functions for user feedback
    function showFieldError(fieldSelector, message) {
        const field = $(fieldSelector);
        field.addClass('error');
        field.after('<div class="form-error">' + message + '</div>');
    }
    
    function showSuccessMessage(message) {
        const messageHtml = '<div class="form-message form-success">' + message + '</div>';
        $('.nominate-form-card, .vote-form-card').prepend(messageHtml);
        setTimeout(function() {
            $('.form-success').fadeOut();
        }, 3000);
    }
    
    function showErrorMessage(message) {
        const messageHtml = '<div class="form-message form-error-message">' + message + '</div>';
        $('.nominate-form-card, .vote-form-card').prepend(messageHtml);
        setTimeout(function() {
            $('.form-error-message').fadeOut();
        }, 5000);
    }
    
});