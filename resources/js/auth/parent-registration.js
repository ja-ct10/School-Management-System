$(document).ready(function() {
    // Initialize form validation
    initializeFormValidation();

    // Initialize tab navigation
    initializeTabNavigation();

    // Initialize input masks for phone numbers
    initializeInputMasks();

    // Initialize city/province dropdowns
    initializeLocationDropdowns();
});

function initializeFormValidation() {
    $('#registrationForm').validate({
        rules: {
            first_name: {
                required: true,
                minlength: 2,
                maxlength: 50
            },
            last_name: {
                required: true,
                minlength: 2,
                maxlength: 50
            },
            middle_initial: {
                maxlength: 10
            },
            gender: {
                required: true
            },
            civil_status: {
                required: true
            },
            occupation: {
                required: true,
                minlength: 2,
                maxlength: 100
            },
            house_no: {
                maxlength: 20
            },
            street_name: {
                maxlength: 100
            },
            barangay: {
                maxlength: 100
            },
            city: {
                required: true
            },
            province: {
                required: true
            },
            telephone: {
                pattern: /^\(\d{2,4}\)\s?\d{3,4}-\d{4}$/
            },
            cellphone: {
                required: true,
                pattern: /^09\d{2}-\d{3}-\d{4}$/
            },
            email: {
                required: true,
                email: true
            }
        },
        messages: {
            first_name: {
                required: "Please enter your first name",
                minlength: "First name must be at least 2 characters",
                maxlength: "First name cannot exceed 50 characters"
            },
            last_name: {
                required: "Please enter your last name",
                minlength: "Last name must be at least 2 characters",
                maxlength: "Last name cannot exceed 50 characters"
            },
            middle_initial: {
                maxlength: "Middle initial cannot exceed 10 characters"
            },
            gender: {
                required: "Please select your gender"
            },
            civil_status: {
                required: "Please select your civil status"
            },
            occupation: {
                required: "Please enter your occupation",
                minlength: "Occupation must be at least 2 characters",
                maxlength: "Occupation cannot exceed 100 characters"
            },
            city: {
                required: "Please select your city/municipality"
            },
            province: {
                required: "Please select your province"
            },
            telephone: {
                pattern: "Please enter a valid telephone number (e.g., (02) 8123-4567)"
            },
            cellphone: {
                required: "Please enter your cellphone number",
                pattern: "Please enter a valid cellphone number (e.g., 0917-123-4567)"
            },
            email: {
                required: "Please enter your email address",
                email: "Please enter a valid email address"
            }
        },
        errorElement: 'span',
        errorPlacement: function(error, element) {
            error.addClass('invalid-feedback');
            element.closest('.input-group').append(error);
        },
        highlight: function(element) {
            $(element).addClass('is-invalid');
        },
        unhighlight: function(element) {
            $(element).removeClass('is-invalid');
        }
    });
}

function initializeTabNavigation() {
    // Tab navigation functions
    window.nextTab = function() {
        if ($('#registrationForm').valid()) {
            $('#personal-tab').removeClass('active');
            $('#personal').removeClass('show active');
            $('#contact-tab').addClass('active');
            $('#contact').addClass('show active');
        }
    };

    window.prevTab = function() {
        $('#contact-tab').removeClass('active');
        $('#contact').removeClass('show active');
        $('#personal-tab').addClass('active');
        $('#personal').addClass('show active');
    };

    // Prevent form submission on tab navigation
    $('#personal-tab, #contact-tab').on('click', function(e) {
        e.preventDefault();
        var targetTab = $(this).attr('href');

        if ($(this).hasClass('active')) return;

        if (targetTab === '#contact' && !$('#registrationForm').valid()) {
            return;
        }

        $('.nav-link').removeClass('active');
        $('.tab-pane').removeClass('show active');

        $(this).addClass('active');
        $(targetTab).addClass('show active');
    });
}

function initializeInputMasks() {
    // Telephone mask
    $('#telephone').on('input', function() {
        var value = $(this).val().replace(/\D/g, '');
        if (value.length >= 2) {
            var areaCode = value.substring(0, Math.min(4, value.length));
            var remaining = value.substring(areaCode.length);
            if (remaining.length >= 4) {
                var firstPart = remaining.substring(0, 4);
                var secondPart = remaining.substring(4, 7);
                $(this).val('(' + areaCode + ') ' + firstPart + (secondPart ? '-' + secondPart : ''));
            } else {
                $(this).val('(' + areaCode + ') ' + remaining);
            }
        }
    });

    // Cellphone mask
    $('#cellphone').on('input', function() {
        var value = $(this).val().replace(/\D/g, '');
        if (value.length >= 4) {
            var prefix = value.substring(0, 4);
            var firstPart = value.substring(4, 7);
            var secondPart = value.substring(7, 11);
            $(this).val(prefix + (firstPart ? '-' + firstPart : '') + (secondPart ? '-' + secondPart : ''));
        }
    });
}

function initializeLocationDropdowns() {
    // Philippine cities and provinces data
    const philippineLocations = {
        'Metro Manila': [
            'Caloocan', 'Las Piñas', 'Makati', 'Malabon', 'Mandaluyong',
            'Manila', 'Marikina', 'Muntinlupa', 'Navotas', 'Parañaque',
            'Pasay', 'Pasig', 'Pateros', 'Quezon City', 'San Juan',
            'Taguig', 'Valenzuela'
        ],
        'Cebu': ['Cebu City', 'Lapu-Lapu City', 'Mandaue City', 'Talisay City'],
        'Davao': ['Davao City', 'Digos City', 'Tagum City'],
        'Baguio': ['Baguio City'],
        'Iloilo': ['Iloilo City'],
        'Zamboanga': ['Zamboanga City']
    };

    // Populate province dropdown
    const provinceSelect = $('#province');
    Object.keys(philippineLocations).forEach(function(province) {
        provinceSelect.append($('<option>', {
            value: province,
            text: province
        }));
    });

    // Handle province change
    provinceSelect.on('change', function() {
        const selectedProvince = $(this).val();
        const citySelect = $('#city');
        citySelect.empty().append($('<option>', {
            value: '',
            text: 'Select City/Municipality'
        }));

        if (selectedProvince && philippineLocations[selectedProvince]) {
            philippineLocations[selectedProvince].forEach(function(city) {
                citySelect.append($('<option>', {
                    value: city,
                    text: city
                }));
            });
        }
    });
}

// Form submission handler
$('#registrationForm').on('submit', function(e) {
    if (!$(this).valid()) {
        e.preventDefault();

        // Show first tab if validation fails
        $('#personal-tab').addClass('active');
        $('#personal').addClass('show active');
        $('#contact-tab').removeClass('active');
        $('#contact').removeClass('show active');

        // Scroll to first error
        var firstError = $('.is-invalid').first();
        if (firstError.length) {
            $('html, body').animate({
                scrollTop: firstError.offset().top - 100
            }, 500);
        }

        return false;
    }

    // Show loading state
    $('button[type="submit"]').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Submitting...');
});
