$(document).ready(() => {
    initializeFormValidation();
    bindRegisterButton();
    bindTabButtons();
    bindTermsAndPrivacyLinks();
});

const initializeFormValidation = () => {
    $.validator.addMethod("philippineMobile", function(value, element) {
        const phoneRegex = /^(?:\+?63|0)9\d{2}[- ]?\d{3}[- ]?\d{4}$/;
        return this.optional(element) || phoneRegex.test(value);
    }, "Please enter a valid Philippine mobile number (e.g., 0917-123-4567, +639171234567, or 09171234567)");

    $('#registrationForm').validate({
        rules: {
            first_name: {
                required: true
            },
            last_name: {
                required: true
            },
            gender: {
                required: true
            },
            civil_status: {
                required: true
            },
            occupation: {
                required: true
            },
            city_municipality: {
                required: true
            },
            province: {
                required: true
            },
            cellphone: {
                required: true,
                philippineMobile: true
            },
            email: {
                required: true,
                email: true
            },
            agree_terms: {
                required: true
            }
        },
        messages: {
            first_name: {
                required: "First name is required"
            },
            last_name: {
                required: "Last name is required"
            },
            gender: {
                required: "Please select your gender"
            },
            civil_status: {
                required: "Please select your civil status"
            },
            occupation: {
                required: "Occupation is required"
            },
            city: {
                required: "Please select your city/municipality"
            },
            province: {
                required: "Please select your province"
            },
            cellphone: {
                required: "Cellphone number is required"
            },
            email: {
                required: "Email address is required",
                email: "Please enter a valid email address"
            },
            agree_terms: {
                required: "You must agree to the Terms and Conditions and Privacy Policy"
            }
        },
        errorPlacement: (error, element) => {
            const errorSpan = $(`#${element.attr('id')}_error`);
            errorSpan.html(error.text());
            element.addClass('is-invalid');
        },
        success: (label, element) => {
            const errorSpan = $(`#${$(element).attr('id')}_error`);
            errorSpan.html('');
            $(element).removeClass('is-invalid');
        },
        highlight: (element) => {
            $(element).addClass('is-invalid');
        },
        unhighlight: (element) => {
            $(element).removeClass('is-invalid');
        }
    });
};

const bindTermsAndPrivacyLinks = () => {
    // Show Terms and Conditions modal
    $('#termsLink').on('click', (e) => {
        e.preventDefault();
        $('#termsModal').modal('show');
    });

    // Show Privacy Policy modal
    $('#privacyLink').on('click', (e) => {
        e.preventDefault();
        $('#privacyModal').modal('show');
    });

    // Accept Terms button
    $('#acceptTermsBtn').on('click', () => {
        $('#agree_terms').prop('checked', true);
        $('#agree_terms').removeClass('is-invalid');
        $('#agree_terms_error').html('');
        $('#termsModal').modal('hide');
        
        // Show toast notification
        if (typeof toast !== 'undefined') {
            toast.success('You have accepted the Terms and Conditions', 3000);
        }
    });

    // Accept Privacy button
    $('#acceptPrivacyBtn').on('click', () => {
        $('#agree_terms').prop('checked', true);
        $('#agree_terms').removeClass('is-invalid');
        $('#agree_terms_error').html('');
        $('#privacyModal').modal('hide');
        
        // Show toast notification
        if (typeof toast !== 'undefined') {
            toast.success('You have accepted the Privacy Policy', 3000);
        }
    });

    // Handle checkbox change
    $('#agree_terms').on('change', function() {
        if ($(this).is(':checked')) {
            $(this).removeClass('is-invalid');
            $('#agree_terms_error').html('');
        }
    });
};

const bindRegisterButton = () => {
    $('#registerBtn').on('click', (e) => {
        e.preventDefault();
        
        // Validate agreement checkbox
        if (!$('#agree_terms').is(':checked')) {
            $('#agree_terms').addClass('is-invalid');
            $('#agree_terms_error').html('You must agree to the Terms and Conditions and Privacy Policy');
            
            if (typeof toast !== 'undefined') {
                toast.warning('Please accept the Terms and Conditions and Privacy Policy to continue', 5000);
            }
            return;
        }
        
        if ($('#registrationForm').valid()) {
            submitRegistration();
        }
    });
};

const submitRegistration = () => {
    const formData = new FormData($('#registrationForm')[0]);

    // Show loading state
    $('#registerBtn').prop('disabled', true).text('Registering...');

    $.ajax({
        url: '/api/parents/register',
        type: 'POST',
        data: formData,
        dataType: 'json',
        processData: false,
        contentType: false,
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || $('input[name="_token"]').val()
        },
        success: (response) => {
            handleSuccess(response);
        },
        error: (xhr) => {
            handleError(xhr);
        },
        complete: () => {
            $('#registerBtn').prop('disabled', false).text('Register');
        }
    });
};

const handleSuccess = (response) => {
    clearAllErrors();

    // Show success modal
    $('#successModal').modal('show');
    $('#successMessage').text('Registration successful. Check your email to verify your account and receive your login credentials.');

    // Handle continue button click
    $('#continueBtn').on('click', function() {
        window.location.href = '/login';
    });
};

const handleError = (xhr) => {
    if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
        displayValidationErrors(xhr.responseJSON.errors);
    } else {
        const message = xhr.responseJSON?.message || 'An error occurred during registration.';
        if (typeof toast !== 'undefined') {
            toast.error(message, 7000, 'Registration Failed');
        }
    }
};

const displayValidationErrors = (errors) => {
    clearAllErrors();

    Object.keys(errors).forEach(field => {
        const errorSpan = $(`#${field}_error`);
        if (errorSpan.length) {
            errorSpan.html(errors[field][0]);
            $(`#${field}`).addClass('is-invalid');
        }
    });
};

const clearAllErrors = () => {
    $('#registrationForm .invalid-feedback').html('');
    $('#registrationForm .form-control').removeClass('is-invalid');
    $('#registrationForm .custom-control-input').removeClass('is-invalid');
};

const resetForm = () => {
    $('#registrationForm')[0].reset();
    clearAllErrors();
    // Reset to first tab
    $('#personal-tab').addClass('active');
    $('#personal').addClass('show active');
    $('#contact-tab').removeClass('active');
    $('#contact').removeClass('show active');
};

const nextTab = () => {
    const personalFields = ['first_name', 'last_name', 'gender', 'civil_status', 'occupation'];
    let isValid = true;

    personalFields.forEach(field => {
        if (!$('#registrationForm').validate().element(`#${field}`)) {
            isValid = false;
        }
    });

    if (isValid) {
        $('#personal-tab').removeClass('active');
        $('#personal').removeClass('show active');
        $('#contact-tab').addClass('active');
        $('#contact').addClass('show active');
    } else {
        if (typeof toast !== 'undefined') {
            toast.warning('Please complete all required fields in the Personal tab', 5000);
        }
    }
};

const prevTab = () => {
    $('#contact-tab').removeClass('active');
    $('#contact').removeClass('show active');
    $('#personal-tab').addClass('active');
    $('#personal').addClass('show active');
};

const bindTabButtons = () => {
    $('#nextTabBtn').on('click', (e) => {
        e.preventDefault();
        nextTab();
    });

    $('#prevTabBtn').on('click', (e) => {
        e.preventDefault();
        prevTab();
    });
};

// Prevent modal backdrop stacking
$(document).on('hidden.bs.modal', '.modal', function () {
    if ($('.modal:visible').length) {
        $('body').addClass('modal-open');
    }
});