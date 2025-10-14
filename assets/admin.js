jQuery(document).ready(function($) {
    // Initialize the plugin
    initKapShortlink();
    
    function initKapShortlink() {
        // Check slug availability
        if ($('#slug').length) {
            $('#slug').on('input', function() {
                var slug = $(this).val();
                
                if (slug.length >= 3) {
                    $.post(kapShortlink.ajax_url, {
                        action: 'check_slug',
                        slug: slug,
                        nonce: kapShortlink.nonce
                    }, function(response) {
                        var availabilityDiv = $('#slug-availability');
                        
                        if (response.success && response.data.available) {
                            availabilityDiv.html('<span style="color: green;">✓ Slug is available</span>');
                        } else {
                            availabilityDiv.html('<span style="color: red;">✗ Slug is not available</span>');
                        }
                    });
                }
            });
        }
        
        // Auto-generate slug checkbox
        $('#auto-generate').change(function() {
            if ($(this).is(':checked')) {
                $('#slug').val('').attr('readonly', true);
            } else {
                $('#slug').removeAttr('readonly');
            }
        });
        
        // Health check
        if ($('#health-check-btn').length) {
            $('#health-check-btn').click(function() {
                var btn = $(this);
                btn.val('Checking...').attr('disabled', true);
                
                $.post(kapShortlink.ajax_url, {
                    action: 'health_check',
                    nonce: kapShortlink.nonce
                }, function(response) {
                    if (response.success) {
                        var results = response.data;
                        var html = '<ul>';
                        
                        $.each(results, function(index, result) {
                            var status = result.accessible ? '✓' : '✗';
                            var color = result.accessible ? 'green' : 'red';
                            html += '<li style="color: ' + color + ';">' + status + ' ' + result.url + '</li>';
                        });
                        
                        html += '</ul>';
                        $('#health-check-results').html(html);
                    }
                }).always(function() {
                    btn.val('Run Health Check').attr('disabled', false);
                });
            });
        }
    }
});

// Load Google Charts
function loadGoogleCharts(callback) {
    if (typeof google === 'undefined') {
        // Load Google Charts library if not already loaded
        var script = document.createElement('script');
        script.type = 'text/javascript';
        script.src = 'https://www.gstatic.com/charts/loader.js';
        script.onload = function() {
            google.charts.load('current', {'packages':['corechart', 'geochart']}, callback);
        };
        document.head.appendChild(script);
    } else {
        google.charts.load('current', {'packages':['corechart', 'geochart']}, callback);
    }
}

// Call this function when needed
// loadGoogleCharts();
