// Parent Registration JavaScript
// Handles API calls for parent registration

document.addEventListener('DOMContentLoaded', function() {
    // Get the register button
    const registerBtn = document.getElementById('registerBtn');

    // Add event listener to register button
    registerBtn.addEventListener('click', function(e) {
        e.preventDefault();
        handleRegistration();
    });
});

/**
 * Handles the parent registration process
 */
function handleRegistration() {
    // Clear previous errors
    clearErrors();

    // Collect form data
    const formData = {
        first_name: document.getElementById('first_name').value,
        middle_name: document.getElementById('middle_name').value,
        last_name: document.getElementById('last_name').value,
        suffix: document.getElementById('suffix').value,
        birthdate: document.getElementById('birthdate').value,
        gender: document.getElementById('gender').value,
        civil_status: document.getElementById('civil_status').value,
        house_no: document.getElementById('house_no').value,
        street_name: document.getElementById('street_name').value,
        barangay: document.getElementById('barangay').value,
        city: document.getElementById('city').value,
        province: document.getElementById('province').value,
        telephone: document.getElementById('telephone').value,
        cellphone: document.getElementById('cellphone').value,
        email: document.getElementById('email').value,
        role: 'parent'
    };

    // Basic client-side validation
    if (!validateForm(formData)) {
        return;
    }

    // Disable button during request
    const registerBtn = document.getElementById('registerBtn');
    registerBtn.disabled = true;
    registerBtn.textContent = 'Registering...';

    // Send API request
    axios.post('/api/parents/register', formData, {
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
        }
    })
    .then(function(response) {
        console.log('Registration successful:', response.data);

        // Show success message
        alert('Registration successful! Welcome to the system.');

        // Clear form
        clearForm();

        // Optionally redirect or perform other actions
        // window.location.href = '/login';
    })
    .catch(function(error) {
        console.error('Registration error:', error);

        if (error.response && error.response.status === 422) {
            // Validation errors
            displayValidationErrors(error.response.data.errors);
        } else {
            // General error
            alert('An error occurred during registration. Please try again.');
        }
    })
    .finally(function() {
        // Re-enable button
        registerBtn.disabled = false;
        registerBtn.textContent = 'Register';
    });
}

/**
 * Basic client-side validation
 */
function validateForm(data) {
    let isValid = true;

    // Check required fields
    const requiredFields = ['first_name', 'last_name', 'birthdate', 'gender', 'civil_status', 'city', 'province', 'cellphone', 'email'];
    requiredFields.forEach(field => {
        if (!data[field] || data[field].trim() === '') {
            showError(field, 'This field is required.');
            isValid = false;
        }
    });

    // Basic email validation
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (data.email && !emailRegex.test(data.email)) {
        showError('email', 'Please enter a valid email address.');
        isValid = false;
    }

    return isValid;
}

/**
 * Display validation errors from API response
 */
function displayValidationErrors(errors) {
    for (const field in errors) {
        if (errors.hasOwnProperty(field)) {
            showError(field, errors[field][0]);
        }
    }
}

/**
 * Show error message for a specific field
 */
function showError(field, message) {
    const errorElement = document.getElementById(field + '_error');
    if (errorElement) {
        errorElement.textContent = message;
        errorElement.style.display = 'block';

        // Add error class to input
        const inputElement = document.getElementById(field);
        if (inputElement) {
            inputElement.classList.add('is-invalid');
        }
    }
}

/**
 * Clear all error messages
 */
function clearErrors() {
    const errorElements = document.querySelectorAll('.invalid-feedback');
    errorElements.forEach(element => {
        element.textContent = '';
        element.style.display = 'none';
    });

    // Remove error classes
    const inputs = document.querySelectorAll('.form-control');
    inputs.forEach(input => {
        input.classList.remove('is-invalid');
    });
}

/**
 * Clear the registration form
 */
function clearForm() {
    const form = document.getElementById('registrationForm');
    form.reset();
    clearErrors();
}
