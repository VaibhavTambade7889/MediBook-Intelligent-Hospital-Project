document.addEventListener('DOMContentLoaded', function() {
    const forms = document.querySelectorAll('form');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(event) {
            let isValid = true;
            
            // Check required fields
            const requiredInputs = form.querySelectorAll('input[required], textarea[required]');
            requiredInputs.forEach(input => {
                if (!input.value.trim()) {
                    isValid = false;
                    input.classList.add('is-invalid');
                    // Create error text if not exists
                    let errorEl = input.nextElementSibling;
                    if (!errorEl || !errorEl.classList.contains('error-text')) {
                        errorEl = document.createElement('div');
                        errorEl.className = 'error-text';
                        errorEl.style.color = '#dc3545';
                        errorEl.style.fontSize = '0.85rem';
                        errorEl.style.marginTop = '0.25rem';
                        errorEl.innerText = 'This field is required';
                        input.parentNode.insertBefore(errorEl, input.nextSibling);
                    }
                } else {
                    input.classList.remove('is-invalid');
                    let errorEl = input.nextElementSibling;
                    if (errorEl && errorEl.classList.contains('error-text')) {
                        errorEl.remove();
                    }
                }
            });

            // Specific Email Validation
            const emailInputs = form.querySelectorAll('input[type="email"]');
            emailInputs.forEach(input => {
                const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (input.value.trim() && !emailPattern.test(input.value.trim())) {
                    isValid = false;
                    input.classList.add('is-invalid');
                    let errorEl = input.nextElementSibling;
                    if (!errorEl || !errorEl.classList.contains('error-text')) {
                        errorEl = document.createElement('div');
                        errorEl.className = 'error-text';
                        errorEl.style.color = '#dc3545';
                        errorEl.style.fontSize = '0.85rem';
                        errorEl.style.marginTop = '0.25rem';
                        errorEl.innerText = 'Please enter a valid email address';
                        input.parentNode.insertBefore(errorEl, input.nextSibling);
                    } else {
                        errorEl.innerText = 'Please enter a valid email address';
                    }
                }
            });

            // Specific Password match
            const password = form.querySelector('input[name="password"]');
            const confirm = form.querySelector('input[name="confirm_password"]');
            if (password && confirm && password.value !== confirm.value) {
                isValid = false;
                confirm.classList.add('is-invalid');
                let errorEl = confirm.nextElementSibling;
                if (!errorEl || !errorEl.classList.contains('error-text')) {
                    errorEl = document.createElement('div');
                    errorEl.className = 'error-text';
                    errorEl.style.color = '#dc3545';
                    errorEl.style.fontSize = '0.85rem';
                    errorEl.style.marginTop = '0.25rem';
                    errorEl.innerText = 'Passwords do not match';
                    confirm.parentNode.insertBefore(errorEl, confirm.nextSibling);
                } else {
                    errorEl.innerText = 'Passwords do not match';
                }
            }

            if (!isValid) {
                event.preventDefault();
            }
        });

        // Clear errors on input
        const allInputs = form.querySelectorAll('input, textarea');
        allInputs.forEach(input => {
            input.addEventListener('input', function() {
                this.classList.remove('is-invalid');
                let errorEl = this.nextElementSibling;
                if (errorEl && errorEl.classList.contains('error-text')) {
                    errorEl.remove();
                }
            });
        });
    });
});
