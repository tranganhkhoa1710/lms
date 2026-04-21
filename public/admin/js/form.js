const FormHandler = {
    // ============================================
    // 1. KHỞI TẠO
    // ============================================
    init() {
        this.bindEvents();
    },

    // ============================================
    // 2. BIND EVENTS
    // ============================================
    bindEvents() {
        const forms = document.querySelectorAll('[data-validate]');
        forms.forEach(form => this.initForm(form));
    },

    // ============================================
    // 3. KHỞI TẠO FORM
    // ============================================
    initForm(form) {
        const inputs = form.querySelectorAll('[required]');
        
        inputs.forEach(input => {
            // Validation khi blur
            input.addEventListener('blur', () => this.validateField(input));
            
            // Validation khi input
            input.addEventListener('input', () => {
                if (input.classList.contains('error')) {
                    this.validateField(input);
                }
            });
        });

        // Validation khi submit
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            if (this.validateForm(form)) {
                this.submitForm(form);
            }
        });
    },

    // ============================================
    // 4. VALIDATE FIELD
    // ============================================
    validateField(input) {
        const value = input.value.trim();
        const rules = input.dataset.rules || '';

        // Reset error
        this.clearError(input);

        // Kiểm tra required
        if (input.required && !value) {
            this.showError(input, 'Trường này không được để trống!');
            return false;
        }

        // Kiểm tra email
        if (rules.includes('email') && value) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(value)) {
                this.showError(input, 'Email không hợp lệ!');
                return false;
            }
        }

        // Kiểm tra số
        if (rules.includes('number') && value) {
            if (isNaN(value)) {
                this.showError(input, 'Vui lòng nhập số!');
                return false;
            }
        }

        // Kiểm tra độ dài
        if (input.minLength && value.length < input.minLength) {
            this.showError(input, `Ít nhất ${input.minLength} ký tự!`);
            return false;
        }

        // Kiểm tra password match
        if (input.dataset.match) {
            const matchInput = document.querySelector(`[name="${input.dataset.match}"]`);
            if (matchInput && value !== matchInput.value) {
                this.showError(input, 'Mật khẩu không khớp!');
                return false;
            }
        }

        // Kiểm tra regex
        if (rules.includes('regex') && input.dataset.regex) {
            const regex = new RegExp(input.dataset.regex);
            if (!regex.test(value)) {
                this.showError(input, 'Định dạng không hợp lệ!');
                return false;
            }
        }

        // Nếu tất cả OK
        input.classList.add('valid');
        return true;
    },

    // ============================================
    // 5. VALIDATE FORM
    // ============================================
    validateForm(form) {
        const inputs = form.querySelectorAll('[required]');
        let isValid = true;

        inputs.forEach(input => {
            if (!this.validateField(input)) {
                isValid = false;
            }
        });

        return isValid;
    },

    // ============================================
    // 6. SUBMIT FORM
    // ============================================
    async submitForm(form) {
        const formData = new FormData(form);
        const data = Object.fromEntries(formData);

        try {
            const result = await Ajax.post(form.action, data);
            if (result.success) {
                Notification.show('success', result.message || 'Thành công!');
                form.reset();
            } else {
                Notification.show('error', result.message || 'Có lỗi xảy ra!');
            }
        } catch (error) {
            Notification.show('error', 'Lỗi kết nối!');
        }
    },

    // ============================================
    // 7. SHOW ERROR
    // ============================================
    showError(input, message) {
        input.classList.add('error');
        input.classList.remove('valid');

        let errorElement = input.parentElement.querySelector('.error-message');
        if (!errorElement) {
            errorElement = document.createElement('span');
            errorElement.className = 'error-message';
            input.parentElement.appendChild(errorElement);
        }

        errorElement.textContent = message;
    },

    // ============================================
    // 8. CLEAR ERROR
    // ============================================
    clearError(input) {
        input.classList.remove('error', 'valid');
        const errorElement = input.parentElement.querySelector('.error-message');
        if (errorElement) {
            errorElement.textContent = '';
        }
    },

    // ============================================
    // 9. VALIDATE PASSWORD STRENGTH
    // ============================================
    validatePasswordStrength(password) {
        const strength = { score: 0, message: '', color: '' };

        if (password.length >= 8) strength.score++;
        if (password.match(/[a-z]/)) strength.score++;
        if (password.match(/[A-Z]/)) strength.score++;
        if (password.match(/[0-9]/)) strength.score++;
        if (password.match(/[^a-zA-Z0-9]/)) strength.score++;

        if (strength.score <= 2) {
            strength.message = 'Yếu';
            strength.color = 'red';
        } else if (strength.score <= 4) {
            strength.message = 'Trung bình';
            strength.color = 'orange';
        } else {
            strength.message = 'Mạnh';
            strength.color = 'green';
        }

        return strength;
    },

    // ============================================
    // 10. VALIDATE PHONE NUMBER
    // ============================================
    validatePhoneNumber(phone) {
        const phoneRegex = /^(0|\+84)[0-9]{9}$/;
        return phoneRegex.test(phone);
    },

    // ============================================
    // 11. VALIDATE DATE
    // ============================================
    validateDate(date, minDate = null, maxDate = null) {
        const dateRegex = /^\d{4}-\d{2}-\d{2}$/;
        if (!dateRegex.test(date)) return false;

        const selectedDate = new Date(date);

        if (minDate && selectedDate < new Date(minDate)) return false;
        if (maxDate && selectedDate > new Date(maxDate)) return false;

        return true;
    }
};

// ============================================
// 12. INIT
// ============================================
document.addEventListener('DOMContentLoaded', () => {
    FormHandler.init();
});

// ============================================
// 13. EXPORT
// ============================================
window.FormHandler = FormHandler;
