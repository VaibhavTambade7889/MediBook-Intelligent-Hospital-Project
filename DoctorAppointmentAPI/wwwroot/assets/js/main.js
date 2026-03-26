// assets/js/main.js
document.addEventListener('DOMContentLoaded', function() {
    // Form validation
    const forms = document.querySelectorAll('.needs-validation');
    forms.forEach(form => {
        form.addEventListener('submit', e => {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    // Password strength indicator
    const passwordInput = document.getElementById('password');
    if (passwordInput) {
        passwordInput.addEventListener('input', function() {
            const strength = checkPasswordStrength(this.value);
            const indicator = document.getElementById('password-strength');
            if (indicator) {
                indicator.textContent = strength.message;
                indicator.className = 'strength-' + strength.level;
            }
        });
    }
});

function checkPasswordStrength(password) {
    let level = 'weak';
    let message = 'Weak password';
    if (password.length >= 8) {
        const hasUpper = /[A-Z]/.test(password);
        const hasLower = /[a-z]/.test(password);
        const hasNumber = /[0-9]/.test(password);
        const hasSpecial = /[!@#$%^&*]/.test(password);
        const score = [hasUpper, hasLower, hasNumber, hasSpecial].filter(Boolean).length;
        if (score >= 3 && password.length >= 10) {
            level = 'strong';
            message = 'Strong password';
        } else if (score >= 2) {
            level = 'medium';
            message = 'Medium password';
        }
    }
    return { level, message };
}

function confirmCancel(appointmentId) {
    if (confirm('Are you sure you want to cancel this appointment?')) {
        window.location.href = `cancel-appointment.php?id=${appointmentId}`;
    }
}