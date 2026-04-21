const StudentManager = {
    // ============================================
    // 1. KHỞI TẠO
    // ============================================
    init() {
        this.loadStudents();
        this.bindEvents();
    },

    // ============================================
    // 2. LOAD STUDENTS
    // ============================================
    async loadStudents(page = 1, search = '') {
        try {
            const response = await fetch(`${CONFIG.API_BASE_URL}get_student.php?page=${page}&search=${encodeURIComponent(search)}`);
            const data = await response.json();

            if (data.success) {
                this.renderStudents(data.data);
                this.renderPagination(data.pagination);
            }
        } catch (error) {
            console.error('Lỗi load students:', error);
            showNotification('Lỗi tải danh sách học viên!', 'error');
        }
    },

    // ============================================
    // 3. RENDER STUDENTS
    // ============================================
    renderStudents(students) {
        const container = document.getElementById('students-list');
        if (!container) return;

        if (students.length === 0) {
            container.innerHTML = '<p class="no-data">Không có học viên nào!</p>';
            return;
        }

        container.innerHTML = students.map(student => `
            <tr>
                <td>${student.id}</td>
                <td>${student.name}</td>
                <td>${student.email}</td>
                <td>${student.phone || '-'}</td>
                <td>${student.courses || 'Chưa đăng ký'}</td>
                <td>${student.enrolled_courses || 0}</td>
                <td>
                    <button class="btn btn-sm btn-info" onclick="StudentManager.editStudent(${student.id})">Sửa</button>
                    <button class="btn btn-sm btn-danger" onclick="StudentManager.deleteStudent(${student.id})">Xóa</button>
                </td>
            </tr>
        `).join('');
    },

    // ============================================
    // 4. RENDER PAGINATION
    // ============================================
    renderPagination(pagination) {
        const container = document.getElementById('pagination');
        if (!container) return;

        container.innerHTML = `
            <nav>
                <ul class="pagination">
                    <li class="page-item ${pagination.current_page === 1 ? 'disabled' : ''}">
                        <a class="page-link" href="#" onclick="StudentManager.loadStudents(${pagination.current_page - 1})">Trước</a>
                    </li>
                    ${this.generatePageLinks(pagination.current_page, pagination.total_pages)}
                    <li class="page-item ${pagination.current_page === pagination.total_pages ? 'disabled' : ''}">
                        <a class="page-link" href="#" onclick="StudentManager.loadStudents(${pagination.current_page + 1})">Sau</a>
                    </li>
                </ul>
            </nav>
        `;
    },

    // ============================================
    // 5. GENERATE PAGE LINKS
    // ============================================
    generatePageLinks(current, total) {
        let html = '';
        for (let i = 1; i <= total; i++) {
            if (i === 1 || i === total || (i >= current - 2 && i <= current + 2)) {
                html += `
                    <li class="page-item ${i === current ? 'active' : ''}">
                        <a class="page-link" href="#" onclick="StudentManager.loadStudents(${i})">${i}</a>
                    </li>
                `;
            } else if (i === current - 3 || i === current + 3) {
                html += '<li class="page-item disabled"><span class="page-link">...</span></li>';
            }
        }
        return html;
    },

    // ============================================
    // 6. ADD STUDENT
    // ============================================
    async addStudent(data) {
        try {
            const response = await fetch(`${CONFIG.API_BASE_URL}add_student.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CONFIG.CSRF_TOKEN
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (result.success) {
                showNotification('Thêm học viên thành công!', 'success');
                this.loadStudents();
                return true;
            } else {
                showNotification(result.message, 'error');
                return false;
            }
        } catch (error) {
            console.error('Lỗi add student:', error);
            showNotification('Lỗi kết nối! Vui lòng thử lại.', 'error');
            return false;
        }
    },

    // ============================================
    // 7. EDIT STUDENT
    // ============================================
    async editStudent(id) {
        try {
            const response = await fetch(`${CONFIG.API_BASE_URL}get_student.php?id=${id}`);
            const data = await response.json();

            if (data.success) {
                this.openEditModal(data.data);
            }
        } catch (error) {
            console.error('Lỗi edit student:', error);
            showNotification('Lỗi tải thông tin học viên!', 'error');
        }
    },

    // ============================================
    // 8. OPEN EDIT MODAL
    // ============================================
        openEditModal(student) {
            const modal = document.getElementById('edit-student-modal');
            if (!modal) return;
    
            modal.querySelector('[name="id"]').value = student.id;
            modal.querySelector('[name="name"]').value = student.name;
            modal.querySelector('[name="email"]').value = student.email;
            modal.querySelector('[name="phone"]').value = student.phone || '';
        }
    };
    
    StudentManager.init();