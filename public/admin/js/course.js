const CourseManager = {
    // ============================================
    // 1. KHỞI TẠO
    // ============================================
    init() {
        this.loadCourses();
        this.bindEvents();
        this.initFilters();
    },

    // ============================================
    // 2. LOAD COURSES
    // ============================================
    async loadCourses(page = 1, filters = {}) {
        try {
            const params = new URLSearchParams({
                page: page,
                ...filters
            });

            const response = await fetch(`${CONFIG.API_BASE_URL}get_course.php?${params}`);
            const data = await response.json();

            if (data.success) {
                this.renderCourses(data.data);
                this.renderPagination(data.pagination);
                this.updateStats(data.stats);
            }
        } catch (error) {
            console.error('Lỗi load courses:', error);
            showNotification('Lỗi tải danh sách khóa học!', 'error');
        }
    },

    // ============================================
    // 3. RENDER COURSES
    // ============================================
    renderCourses(courses) {
        const container = document.getElementById('courses-list');
        if (!container) return;

        if (courses.length === 0) {
            container.innerHTML = '<p class="no-data">Không có khóa học nào!</p>';
            return;
        }

        container.innerHTML = courses.map(course => `
            <div class="course-card">
                <div class="course-thumbnail">
                    <img src="${course.thumbnail || '/assets/images/default-course.jpg'}" alt="${course.name}">
                    <span class="course-status ${course.status}">${this.getStatusLabel(course.status)}</span>
                </div>
                <div class="course-content">
                    <h3>${course.name}</h3>
                    <p class="course-instructor">Giảng viên: ${course.instructor_name || 'Chưa chỉ định'}</p>
                    <p class="course-price">${this.formatCurrency(course.price)}</p>
                    <div class="course-meta">
                        <span class="course-level">
                            <i class="icon-level"></i> ${this.getLevelLabel(course.level)}
                        </span>
                        <span class="course-enrolled">
                            <i class="icon-student"></i> ${course.enrolled_count || 0} học viên
                        </span>
                        <span class="course-rating">
                            <i class="icon-star"></i> ${course.average_rating || 0}/5
                        </span>
                    </div>
                    <div class="course-actions">
                        <button class="btn btn-sm btn-info" onclick="CourseManager.editCourse(${course.id})">Sửa</button>
                        <button class="btn btn-sm btn-danger" onclick="CourseManager.deleteCourse(${course.id})">Xóa</button>
                        <button class="btn btn-sm btn-primary" onclick="CourseManager.viewCourse(${course.id})">Xem chi tiết</button>
                    </div>
                </div>
            </div>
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
                        <a class="page-link" href="#" onclick="CourseManager.loadCourses(${pagination.current_page - 1})">Trước</a>
                    </li>
                    ${this.generatePageLinks(pagination.current_page, pagination.total_pages)}
                    <li class="page-item ${pagination.current_page === pagination.total_pages ? 'disabled' : ''}">
                        <a class="page-link" href="#" onclick="CourseManager.loadCourses(${pagination.current_page + 1})">Sau</a>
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
                        <a class="page-link" href="#" onclick="CourseManager.loadCourses(${i})">${i}</a>
                    </li>
                `;
            } else if (i === current - 3 || i === current + 3) {
                html += '<li class="page-item disabled"><span class="page-link">...</span></li>';
            }
        }
        return html;
    },

    // ============================================
    // 6. UPDATE STATS
    // ============================================
    updateStats(stats) {
        const statsContainer = document.getElementById('course-stats');
        if (!statsContainer) return;

        statsContainer.innerHTML = `
            <div class="stat-item">
                <span class="stat-value">${stats.total || 0}</span>
                <span class="stat-label">Tổng khóa học</span>
            </div>
            <div class="stat-item">
                <span class="stat-value">${stats.published || 0}</span>
                <span class="stat-label">Đã công bố</span>
            </div>
            <div class="stat-item">
                <span class="stat-value">${stats.draft || 0}</span>
                <span class="stat-label">Nháp</span>
            </div>
            <div class="stat-item">
                <span class="stat-value">${stats.total_enrollments || 0}</span>
                <span class="stat-label">Tổng học viên</span>
            </div>
        `;
    },

    // ============================================
    // 7. ADD COURSE
    // ============================================
    async addCourse(data) {
        try {
            const formData = new FormData();
            for (const key in data) {
                formData.append(key, data[key]);
            }

            const response = await fetch(`${CONFIG.API_BASE_URL}add_course.php`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': CONFIG.CSRF_TOKEN
                },
                body: formData
            });

            const result = await response.json();

            if (result.success) {
                showNotification('Thêm khóa học thành công!', 'success');
                this.loadCourses();
                return true;
            } else {
                showNotification(result.message, 'error');
                return false;
            }
        } catch (error) {
            console.error('Lỗi add course:', error);
            showNotification('Lỗi kết nối! Vui lòng thử lại.', 'error');
            return false;
        }
    },

    // ============================================
    // 8. EDIT COURSE
    // ============================================
    async editCourse(id) {
        try {
            const response = await fetch(`${CONFIG.API_BASE_URL}get_course.php?id=${id}`);
            const data = await response.json();

            if (data.success) {
                this.openEditModal(data.data);
            }
        } catch (error) {
            console.error('Lỗi edit course:', error);
            showNotification('Lỗi tải thông tin khóa học!', 'error');
        }
    },

    // ============================================
    // 9. OPEN EDIT MODAL
    // ============================================
    openEditModal(course) {
        const modal = document.getElementById('edit-course-modal');
        if (!modal) return;

        modal.querySelector('[name="id"]').value = course.id;
        modal.querySelector('[name="name"]').value = course.name;
        modal.querySelector('[name="instructor_id"]').value = course.instructor_id || '';
        modal.querySelector('[name="price"]').value = course.price || 0;
        modal.querySelector('[name="description"]').value = course.description || '';
        modal.querySelector('[name="thumbnail"]').value = course.thumbnail || '';
        modal.querySelector('[name="duration"]').value = course.duration || 0;
        modal.querySelector('[name="level"]').value = course.level || 'beginner';
        modal.querySelector('[name="category"]').value = course.category || '';
        modal.querySelector('[name="status"]').value = course.status || 'draft';

        CourseManager.openModal('edit-course-modal');
    },

    // ============================================
    // 10. UPDATE COURSE
    // ============================================
    async updateCourse(id, data) {
        try {
            const formData = new FormData();
            for (const key in data) {
                formData.append(key, data[key]);
            }

            const response = await fetch(`${CONFIG.API_BASE_URL}edit_course.php?id=${id}`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': CONFIG.CSRF_TOKEN
                },
                body: formData
            });

            const result = await response.json();

            if (result.success) {
                showNotification('Cập nhật khóa học thành công!', 'success');
                this.loadCourses();
                CourseManager.closeModal('edit-course-modal');
                return true;
            } else {
                showNotification(result.message, 'error');
                return false;
            }
        } catch (error) {
            console.error('Lỗi update course:', error);
            showNotification('Lỗi kết nối! Vui lòng thử lại.', 'error');
            return false;
        }
    },

    // ============================================
    // 11. DELETE COURSE
    // ============================================
    async deleteCourse(id) {
        const confirmed = await Utils.showConfirm('Bạn có chắc muốn xóa khóa học này?');
        if (!confirmed) return;

        try {
            const response = await fetch(`${CONFIG.API_BASE_URL}delete_course.php?id=${id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': CONFIG.CSRF_TOKEN
                }
            });

            const result = await response.json();

            if (result.success) {
                showNotification('Xóa khóa học thành công!', 'success');
                this.loadCourses();
            } else {
                showNotification(result.message, 'error');
            }
        } catch (error) {
            console.error('Lỗi delete course:', error);
            showNotification('Lỗi kết nối! Vui lòng thử lại.', 'error');
        }
    },

    // ============================================
    // 12. VIEW COURSE
    // ============================================
    async viewCourse(id) {
        try {
            const response = await fetch(`${CONFIG.API_BASE_URL}get_course.php?id=${id}`);
            const data = await response.json();

            if (data.success) {
                this.renderCourseDetail(data.data);
            }
        } catch (error) {
            console.error('Lỗi view course:', error);
            showNotification('Lỗi tải thông tin khóa học!', 'error');
        }
    },

    // ============================================
    // 13. RENDER COURSE DETAIL
    // ============================================
    renderCourseDetail(course) {
        const modal = document.getElementById('course-detail-modal');
        if (!modal) return;

        modal.querySelector('.course-detail-name').textContent = course.name;
        modal.querySelector('.course-detail-instructor').textContent = course.instructor_name || 'Chưa chỉ định';
        modal.querySelector('.course-detail-price').textContent = this.formatCurrency(course.price);
        modal.querySelector('.course-detail-description').textContent = course.description || 'Không có mô tả';
        modal.querySelector('.course-detail-level').textContent = this.getLevelLabel(course.level);
        modal.querySelector('.course-detail-enrolled').textContent = `${course.enrolled_count || 0} học viên`;
        modal.querySelector('.course-detail-rating').textContent = `${course.average_rating || 0}/5`;

        CourseManager.openModal('course-detail-modal');
    },

    // ============================================
    // 14. SEARCH COURSES
    // ============================================
    async searchCourses(keyword) {
        try {
            const response = await fetch(`${CONFIG.API_BASE_URL}search_course.php?keyword=${encodeURIComponent(keyword)}`);
            const data = await response.json();

            if (data.success) {
                this.renderCourses(data.data);
            }
        } catch (error) {
            console.error('Lỗi search courses:', error);
            showNotification('Lỗi tìm kiếm!', 'error');
        }
    },

    // ============================================
    // 15. FILTER COURSES
    // ============================================
    async filterCourses(filters) {
        await this.loadCourses(1, filters);
    },

        // ============================================
        // 16. INIT FILTERS
        // ============================================
        initFilters() {
            const filterForm = document.querySelector('[data-filter-form]');
            if (!filterForm) return;
    
            // Add event listeners to filter elements
            filterForm.addEventListener('change', (e) => {
                const filters = new FormData(filterForm);
                const filterObj = Object.fromEntries(filters);
                this.filterCourses(filterObj);
            });
        },
    
        // ============================================
        // 17. UTILITY FUNCTIONS
        // ============================================
        getStatusLabel(status) {
            const labels = {
                'published': 'Đã công bố',
                'draft': 'Nháp',
                'archived': 'Lưu trữ'
            };
            return labels[status] || status;
        },
    
        getLevelLabel(level) {
            const labels = {
                'beginner': 'Sơ cấp',
                'intermediate': 'Trung cấp',
                'advanced': 'Nâng cao'
            };
            return labels[level] || level;
        },
    
        formatCurrency(value) {
            return new Intl.NumberFormat('vi-VN', {
                style: 'currency',
                currency: 'VND'
            }).format(value || 0);
        },
    
        // ============================================
        // 18. BIND EVENTS
        // ============================================
        bindEvents() {
            const addBtn = document.querySelector('[data-add-course-btn]');
            if (addBtn) {
                addBtn.addEventListener('click', () => CourseManager.openModal('add-course-modal'));
            }
    
            const searchInput = document.querySelector('[data-search-course]');
            if (searchInput) {
                searchInput.addEventListener('input', (e) => {
                    if (e.target.value.length > 2) {
                        this.searchCourses(e.target.value);
                    } else if (e.target.value.length === 0) {
                        this.loadCourses();
                    }
                });
            }
        },
    
        openModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'block';
            }
        },
    
        closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'none';
            }
        }
    };
    
    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => CourseManager.init());
    } else {
        CourseManager.init();
    }