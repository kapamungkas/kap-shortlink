/**
 * Admin JavaScript for Kap Shortlink
 */

jQuery(document).ready(function($) {
    // Check slug availability
    $('#slug').on('input', function() {
        var slug = $(this).val();
        
        if (slug.length > 0) {
            // Show loading indicator
            $('#slug-availability').html('Checking availability...');
            
            $.post(ajaxurl, {
                action: 'check_slug',
                slug: slug,
                nonce: kapShortlink.nonce
            }, function(response) {
                if (response.available) {
                    $('#slug-availability').removeClass('unavailable').addClass('available').html('Slug is available');
                } else {
                    $('#slug-availability').removeClass('available').addClass('unavailable').html('Slug is not available');
                }
            });
        } else {
            $('#slug-availability').html('');
        }
    });
    
    // Auto-generate slug checkbox
    $('#auto-generate').on('change', function() {
        if ($(this).is(':checked')) {
            $('#slug').prop('readonly', true).val('');
        } else {
            $('#slug').prop('readonly', false);
        }
    });
    
    // Health check functionality
    $('#health-check-btn').on('click', function(e) {
        e.preventDefault();
        
        var btn = $(this);
        btn.prop('disabled', true).text('Checking...');
        
        $.post(ajaxurl, {
            action: 'health_check',
            nonce: kapShortlink.nonce
        }, function(response) {
            // Display results
            var resultsHtml = '<div class="health-check-results"><h3>Health Check Results</h3><ul>';
            
            var brokenLinks = 0;
            $.each(response, function(index, item) {
                var status = item.accessible ? 'Good' : 'Broken';
                var statusClass = item.accessible ? 'health-good' : 'health-bad';
                
                if (!item.accessible) {
                    brokenLinks++;
                }
                
                resultsHtml += '<li class="' + statusClass + '">';
                resultsHtml += '<strong>' + item.url + '</strong> - ' + status;
                resultsHtml += '</li>';
            });
            
            resultsHtml += '</ul>';
            resultsHtml += '<p>Total broken links: ' + brokenLinks + '</p></div>';
            
            $('#health-check-results').html(resultsHtml);
            btn.prop('disabled', false).text('Run Health Check');
        });
    });
    
    // Toggle advanced options
    $('#toggle-advanced').on('click', function(e) {
        e.preventDefault();
        $('#advanced-options').slideToggle();
        $(this).text($(this).text() === 'Show Advanced Options' ? 'Hide Advanced Options' : 'Show Advanced Options');
    });
});
