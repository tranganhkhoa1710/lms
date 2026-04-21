// ============================================
// 1. KHỞI TẠO KHI DOM ĐÃ LOAD
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    console.log('Hệ thống đã sẵn sàng!');
    
    // Khởi tạo các module
    initDashboard();
    initForms();
    initTables();
    initNotifications();
    initModals();
});

// ============================================
// 2. CẤU HÌNH CHUNG
// ============================================
const CONFIG = {
    API_BASE_URL: '/api/',
    CSRF_TOKEN: document.querySelector('meta[name="csrf-token"]')?.content || '',
    SESSION_TIMEOUT: 3600,
    MAX_FILE_SIZE: 5 * 1024 * 1024, // 5MB
    ALLOWED_FILE_TYPES: ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'],
    PAGINATION: {
        PER_PAGE: 10,
        MAX_VISIBLE: 5
    }
};

// ============================================
// 3. HÀM TIỆN ÍCH (UTILS)
// ============================================
const Utils = {
    // Format ngày tháng
    formatDate: function(date) {
        return new Date(date).toLocaleDateString('vi-VN', {
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
    },

    // Format tiền tệ
    formatCurrency: function(amount) {
        return new Intl.NumberFormat('vi-VN', {
            style: 'currency',
            currency: 'VND'
        }).format(amount);
    },

    // Debounce (trì hoãn thực thi)
    debounce: function(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    },

    // Throttle (giới hạn tần suất)
    throttle: function(func, limit) {
        let inThrottle;
        return function(...args) {
            if (!inThrottle) {
                func.apply(this, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    },

    // Lấy dữ liệu từ localStorage
    getLocalStorage: function(key) {
        return localStorage.getItem(key);
    },

    // Lưu dữ liệu vào localStorage
    setLocalStorage: function(key, value) {
        localStorage.setItem(key, JSON.stringify(value));
    },

    // Xóa dữ liệu từ localStorage
    removeLocalStorage: function(key) {
        localStorage.removeItem(key);
    },

    // Kiểm tra email hợp lệ
    isValidEmail: function(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    },

    // Kiểm tra số điện thoại hợp lệ
    isValidPhone: function(phone) {
        const re = /^(0|\+84)[0-9]{9}$/;
        return re.test(phone);
    },

    // Tạo slug từ tên
    createSlug: function(text) {
        return text
            .toLowerCase()
            .trim()
            .replace(/[^\w\s-]/g, '')
            .replace(/[\s_-]+/g, '-')
            .replace(/^-+|-+$/g, '');
    },

    // Hiển thị loading
    showLoading: function(elementId) {
        const element = document.getElementById(elementId);
        if (element) {
            element.innerHTML = '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Đang tải...</span></div>';
        }
    },

    // Ẩn loading
    hideLoading: function(elementId) {
        const element = document.getElementById(elementId);
        if (element) {
            element.innerHTML = '';
        }
    }
};

// ============================================
// 4. XỬ LÝ AJAX
// ============================================
const Ajax = {
    // Gửi yêu cầu GET
    get: async function(url, params = {}) {
        try {
            const queryString = new URLSearchParams(params).toString();
            const response = await fetch(`${url}?${queryString}`, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CONFIG.CSRF_TOKEN
                }
            });
            return await response.json();
        } catch (error) {
            console.error('Lỗi GET:', error);
            return { success: false, message: 'Lỗi kết nối!' };
        }
    },

    // Gửi yêu cầu POST
    post: async function(url, data = {}) {
        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CONFIG.CSRF_TOKEN
                },
                body: JSON.stringify(data)
            });
            return await response.json();
        } catch (error) {
            console.error('Lỗi POST:', error);
            return { success: false, message: 'Lỗi kết nối!' };
        }
    },

    // Gửi yêu cầu PUT
    put: async function(url, data = {}) {
        try {
            const response = await fetch(url, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CONFIG.CSRF_TOKEN
                },
                body: JSON.stringify(data)
            });
            return await response.json();
        } catch (error) {
            console.error('Lỗi PUT:', error);
            return { success: false, message: 'Lỗi kết nối!' };
        }
    },

    // Gửi yêu cầu DELETE
    delete: async function(url) {
        try {
            const response = await fetch(url, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': CONFIG.CSRF_TOKEN
                }
            });
            return await response.json();
        } catch (error) {
            console.error('Lỗi DELETE:', error);
            return { success: false, message: 'Lỗi kết nối!' };
        }
    },

    // Gửi file (Upload)
    upload: async function(url, file) {
        try {
            const formData = new FormData();
            formData.append('file', file);
            formData.append('csrf_token', CONFIG.CSRF_TOKEN);

            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': CONFIG.CSRF_TOKEN
                },
                body: formData
            });
            return await response.json();
        } catch (error) {
            console.error('Lỗi Upload:', error);
            return { success: false, message: 'Lỗi kết nối!' };
        }
    }
};

// ============================================
// 5. XỬ LÝ FORM
// ============================================
const FormHandler = {
    // Validate form
    validate: function(formId) {
        const form = document.getElementById(formId);
        if (!form) return false;

        const inputs = form.querySelectorAll('[required]');
        let isValid = true;

        inputs.forEach(input => {
            if (!input.value.trim()) {
                this.showError(input, 'Trường này không được để trống!');
                isValid = false;
            } else {
                this.clearError(input);
            }
        });

        return isValid;
    },

    // Hiển thị lỗi
    showError: function(input, message) {
        const errorDiv = document.createElement('div');
        errorDiv.className = 'invalid-feedback';
        errorDiv.textContent = message;
        
        if (!input.nextElementSibling || !input.nextElementSibling.classList.contains('invalid-feedback')) {
            input.parentNode.appendChild(errorDiv);
        }
        
        input.classList.add('is-invalid');
    },

    // Xóa lỗi
    clearError: function(input) {
        input.classList.remove('is-invalid');
        const errorDiv = input.nextElementSibling;
        if (errorDiv && errorDiv.classList.contains('invalid-feedback')) {
            errorDiv.remove();
        }
    },

    // Submit form
    submit: function(formId, url) {
        const form = document.getElementById(formId);
        if (!form) return;

        form.addEventListener('submit', async function(e) {
            e.preventDefault();

            if (!FormHandler.validate(formId)) return;

            const formData = new FormData(form);
            const data = Object.fromEntries(formData);

            const result = await Ajax.post(url, data);
            
            if (result.success) {
                Notification.show('success', result.message || 'Thành công!');
                setTimeout(() => window.location.reload(), 1500);
            } else {
                Notification.show('error', result.message || 'Có lỗi xảy ra!');
            }
        });
    }
};

// ============================================
// 6. XỬ LÝ BẢNG DỮ LIỆU
// ============================================
const TableHandler = {
    // Load dữ liệu bảng
    load: async function(tableId, url, params = {}) {
        const tbody = document.querySelector(`#${tableId} tbody`);
        if (!tbody) return;

        Utils.showLoading(tableId);

        const result = await Ajax.get(url, params);
        Utils.hideLoading(tableId);

        if (result.success && result.data) {
            this.render(tbody, result.data);
        } else {
            tbody.innerHTML = '<tr><td colspan="100%" class="text-center text-danger">Không có dữ liệu!</td></tr>';
        }
    },

    // Render bảng
    render: function(tbody, data) {
        tbody.innerHTML = '';

        if (data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="100%" class="text-center">Không có dữ liệu!</td></tr>';
            return;
        }

        data.forEach(item => {
            const tr = document.createElement('tr');
            tr.innerHTML = this.createRow(item);
            tbody.appendChild(tr);
        });
    },

    // Tạo row (cần override trong từng file)
    createRow: function(item) {
        return '<td colspan="100%">Chưa định nghĩa</td>';
    },

    // Xóa row
    deleteRow: function(tableId, rowId) {
        const tbody = document.querySelector(`#${tableId} tbody`);
        if (!tbody) return;

        const row = tbody.querySelector(`tr[data-id="${rowId}"]`);
        if (row) {
            row.remove();
        }
    }
};

// ============================================
// 7. XỬ LÝ THÔNG BÁO (NOTIFICATION)
// ============================================
const Notification = {
    // Hiển thị thông báo
    show: function(type, message, duration = 3000) {
        const container = document.getElementById('notification-container');
        if (!container) {
            this.createContainer();
        }

        const notification = document.createElement('div');
        notification.className = `alert alert-${type} alert-dismissible fade show`;
        notification.innerHTML = `
            <strong>${type === 'success' ? 'Thành công!' : type === 'error' ? 'Lỗi!' : 'Thông báo'}</strong>
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;

        document.getElementById('notification-container').appendChild(notification);

        setTimeout(() => {
            notification.remove();
        }, duration);
    },

    // Tạo container
    createContainer: function() {
        const container = document.createElement('div');
        container.id = 'notification-container';
        container.className = 'position-fixed top-0 end-0 p-3';
        container.style.zIndex = '9999';
        document.body.appendChild(container);
    }
};

// ============================================
// 8. XỬ LÝ MODAL
// ============================================
const ModalHandler = {
    // Mở modal
    open: function(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            const bsModal = new bootstrap.Modal(modal);
            bsModal.show();
        }
    },

    // Đóng modal
    close: function(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            const bsModal = bootstrap.Modal.getInstance(modal);
            if (bsModal) {
                bsModal.hide();
            }
        }
    },

    // Reset form trong modal
    resetForm: function(formId) {
        const form = document.getElementById(formId);
        if (form) {
            form.reset();
            const invalidFeedbacks = form.querySelectorAll('.invalid-feedback');
            invalidFeedbacks.forEach(feedback => feedback.remove());
            const inputs = form.querySelectorAll('.is-invalid');
            inputs.forEach(input => input.classList.remove('is-invalid'));
        }
    }
};

// ============================================
// 9. XỬ LÝ TÌM KIẾM & LỌC
// ============================================
const SearchHandler = {
    // Tìm kiếm
    search: function(inputId, url, tableId, debounceTime = 300) {
        const input = document.getElementById(inputId);
        if (!input) return;

        const search = Utils.debounce(async function(keyword) {
            await TableHandler.load(tableId, url, { search: keyword });
        }, debounceTime);

        input.addEventListener('input', function(e) {
            search(e.target.value);
        });
    },

    // Lọc
    filter: function(selectId, url, tableId) {
        const select = document.getElementById(selectId);
        if (!select) return;

        select.addEventListener('change', function(e) {
            TableHandler.load(tableId, url, { filter: e.target.value });
        });
    }
};

// ============================================
// 10. XỬ LÝ PHÂN TRANG
// ============================================
const PaginationHandler = {
    // Render phân trang
    render: function(containerId, currentPage, totalPages, url) {
        const container = document.getElementById(containerId);
        if (!container) return;

        let html = '<nav><ul class="pagination justify-content-center">';
        
        // Previous
        html += `<li class="page-item ${currentPage === 1 ? 'disabled' : ''}">
                    <a class="page-link" href="${url}?page=${currentPage - 1}">Trước</a>
                 </li>`;

        // Page numbers
        for (let i = 1; i <= totalPages; i++) {
            html += `<li class="page-item ${i === currentPage ? 'active' : ''}">
                        <a class="page-link" href="${url}?page=${i}">${i}</a>
                     </li>`;
        }

        // Next
        html += `<li class="page-item ${currentPage === totalPages ? 'disabled' : ''}">
                    <a class="page-link" href="${url}?page=${currentPage + 1}">Sau</a>
                 </li>`;

        html += '</ul></nav>';
        container.innerHTML = html;
    }
};

// ============================================
// 11. KHỞI TẠO CÁC MODULE
// ============================================
function initDashboard() {
    console.log('Dashboard module đã khởi tạo');
    // Code khởi tạo dashboard ở đây
}

function initForms() {
    console.log('Forms module đã khởi tạo');
    // Code khởi tạo forms ở đây
}

function initTables() {
    console.log('Tables module đã khởi tạo');
    // Code khởi tạo tables ở đây
}

function initNotifications() {
    console.log('Notifications module đã khởi tạo');
    // Code khởi tạo notifications ở đây
}

function initModals() {
    console.log('Modals module đã khởi tạo');
    // Code khởi tạo modals ở đây
}

// ============================================
// 12. XỬ LÝ LOGOUT
// ============================================
function logout() {
    if (confirm('Bạn có chắc muốn đăng xuất?')) {
        Ajax.post('/api/logout.php').then(result => {
            if (result.success) {
                window.location.href = '/login.php';
            } else {
                Notification.show('error', result.message || 'Đăng xuất thất bại!');
            }
        });
    }
}