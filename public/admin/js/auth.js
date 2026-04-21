const Auth = {
    // ============================================
    // 1. KHỞI TẠO
    // ============================================
    init() {
        this.checkAuthStatus();
        this.bindEvents();
    },

    // ============================================
    // 2. CHECK AUTH STATUS
    // ============================================
    async checkAuthStatus() {
        try {
            const response = await fetch(`${CONFIG.API_BASE_URL}check_auth.php`);
            const data = await response.json();
            if (data.success) {
                this.setAuthData(data.data);
            } else {
                this.clearAuthData();
                this.redirectToLogin();
            }
        } catch (error) {
            console.error('Lỗi kiểm tra auth:', error);
            this.clearAuthData();
        }
    },

    // ============================================
    // 3. SET AUTH DATA
    // ============================================
    setAuthData(data) {
        localStorage.setItem('user_id', data.user_id);
        localStorage.setItem('user_name', data.user_name);
        localStorage.setItem('user_email', data.user_email);
        localStorage.setItem('user_role', data.user_role);
        localStorage.setItem('auth_token', data.token);
        localStorage.setItem('auth_time', Date.now());
    },

    // ============================================
    // 4. CLEAR AUTH DATA
    // ============================================
    clearAuthData() {
        ['user_id','user_name','user_email','user_role','auth_token','auth_time','remember_me']
            .forEach(key => localStorage.removeItem(key));
    },

    // ============================================
    // 5. GET CURRENT USER
    // ============================================
    getCurrentUser() {
        return {
            id: localStorage.getItem('user_id'),
            name: localStorage.getItem('user_name'),
            email: localStorage.getItem('user_email'),
            role: localStorage.getItem('user_role')
        };
    },

    // ============================================
    // 6. IS LOGGED IN / ROLE CHECKS
    // ============================================
    isLoggedIn() { return !!localStorage.getItem('auth_token'); },
    isAdmin() { return localStorage.getItem('user_role') === 'admin'; },
    isInstructor() { return localStorage.getItem('user_role') === 'instructor'; },
    isStudent() { return localStorage.getItem('user_role') === 'student'; },

    // ============================================
    // 7. LOGIN
    // ============================================
    async login(email, password, rememberMe = false) {
        try {
            const response = await fetch(`${CONFIG.API_BASE_URL}login.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json','X-CSRF-TOKEN': CONFIG.CSRF_TOKEN },
                body: JSON.stringify({ email, password })
            });
            const data = await response.json();
            if (data.success) {
                this.setAuthData(data.data);
                Notification.show('success','Đăng nhập thành công!');
                if (rememberMe) localStorage.setItem('remember_me','true');
                return true;
            } else {
                Notification.show('error', data.message);
                return false;
            }
        } catch (error) {
            console.error('Lỗi đăng nhập:', error);
            Notification.show('error','Lỗi kết nối! Vui lòng thử lại.');
            return false;
        }
    },

    // ============================================
    // 8. REGISTER
    // ============================================
    async register(userData) {
        try {
            const response = await fetch(`${CONFIG.API_BASE_URL}register.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json','X-CSRF-TOKEN': CONFIG.CSRF_TOKEN },
                body: JSON.stringify(userData)
            });
            const data = await response.json();
            if (data.success) {
                Notification.show('success','Đăng ký thành công! Vui lòng đăng nhập.');
                return true;
            } else {
                Notification.show('error', data.message);
                return false;
            }
        } catch (error) {
            console.error('Lỗi đăng ký:', error);
            Notification.show('error','Lỗi kết nối! Vui lòng thử lại.');
            return false;
        }
    },

    // ============================================
    // 9. LOGOUT
    // ============================================
    async logout() {
        try {
            await fetch(`${CONFIG.API_BASE_URL}logout.php`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': CONFIG.CSRF_TOKEN }
            });
        } catch (error) {
            console.error('Lỗi logout:', error);
        }
        this.clearAuthData();
        Notification.show('success','Đăng xuất thành công!');
        this.redirectToLogin();
    },

    // ============================================
    // 10. REDIRECT TO LOGIN
    // ============================================
    redirectToLogin() {
        window.location.href = 'login.php';
    },

    // ============================================
    // 11. BIND EVENTS
    // ============================================
    bindEvents() {
        const loginForm = document.querySelector('[data-login-form]');
        if (loginForm) {
            loginForm.addEventListener('submit', (e) => {
                e.preventDefault();
                const email = loginForm.querySelector('[name="email"]').value;
                const password = loginForm.querySelector('[name="password"]').value;
                const rememberMe = loginForm.querySelector('[name="remember_me"]')?.checked || false;
                this.login(email,password,rememberMe);
            });
        }
        const logoutButton = document.querySelector('[data-logout]');
        if (logoutButton) {
            logoutButton.addEventListener('click',(e)=>{
                e.preventDefault();
                if (confirm('Bạn có chắc muốn đăng xuất?')) this.logout();
            });
        }
        if (localStorage.getItem('remember_me') === 'true') this.checkAuthStatus();
    },

    // ============================================
    // 12. CHECK PERMISSION
    // ============================================
    checkPermission(permission) {
        const permissions = {
            admin: ['create','read','update','delete','manage_users','manage_courses'],
            instructor: ['create','read','update','delete_own_courses','manage_students'],
            student: ['read','enroll','review','view_progress']
        };
        const role = localStorage.getItem('user_role');
        return (permissions[role] || []).includes(permission);
    },

    // ============================================
    // 13. SHOW AUTH UI
    // ============================================
    showAuthUI() {
        const user = this.getCurrentUser();
        const container = document.getElementById('auth-container');
        if (!container) return;
        if (this.isLoggedIn()) {
            container.innerHTML = `
                <div class="user-info">
                    <span>Xin chào, ${user.name}</span>
                    <button data-logout>Đăng xuất</button>
                </div>`;
        } else {
            container.innerHTML = `<a href="login.php">Đăng nhập</a> <a href="register.php">Đăng ký</a>`;
        }
    },

    // ============================================
    // 14. RESET PASSWORD
    // ============================================
    async resetPassword(email) {
        try {
            const response = await fetch(`${CONFIG.API_BASE_URL}reset_password.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json','X-CSRF-TOKEN': CONFIG.CSRF_TOKEN },
                body: JSON.stringify({ email })
            });
            const data = await response.json();
            if (data.success) {
                Notification.show('success','Vui lòng kiểm tra email để đặt lại mật khẩu!');
                return true;
            } else {
                Notification.show('error', data.message);
                return false;
            }
        } catch (error) {
            console.error('Lỗi reset password:', error);
            Notification.show('error','Lỗi kết nối! Vui lòng thử lại.');
            return false;
        }
    },

    // ============================================
    // 15. VERIFY EMAIL
    // ============================================
    async verifyEmail(token) {
        try {
            const response = await fetch(`${CONFIG.API_BASE_URL}verify_email.php?token=${token}`);
            const data = await response.json();
            if (data.success) {
                Notification.show('success','Email đã được xác thực!');
                return true;
            } else {
                Notification.show('error', data.message);
                return false;
            }
        } catch (error) {
            console.error('Lỗi verify email:', error);
            Notification.show('error','Lỗi kết nối! Vui lòng thử lại.');
            return false;
        }
    },

        // ============================================
        // 16. UPDATE PROFILE
        // ============================================
        async updateProfile(data) {
            try {
                const response = await fetch(`${CONFIG.API_BASE_URL}update_profile.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json','X-CSRF-TOKEN': CONFIG.CSRF_TOKEN },
                    body: JSON.stringify(data)
                });
                const result = await response.json();
                if (result.success) {
                    this.setAuthData(result.data);
                    Notification.show('success','Cập nhật hồ sơ thành công!');
                    return true;
                } else {
                    Notification.show('error', result.message);
                    return false;
                }
            } catch (error) {
                console.error('Lỗi cập nhật hồ sơ:', error);
                Notification.show('error','Lỗi kết nối! Vui lòng thử lại.');
                return false;
            }
        }
    };