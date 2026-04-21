const Dashboard = {
    // ============================================
    // 1. KHỞI TẠO
    // ============================================
    init() {
        this.loadOverview();
        this.loadCharts();
        this.loadRecentActivity();
        this.loadNotifications();
    },

    // ============================================
    // 2. LOAD OVERVIEW
    // ============================================
    async loadOverview() {
        try {
            const response = await fetch(`${CONFIG.API_BASE_URL}dashboard_overview.php`);
            const data = await response.json();
            
            if (data.success) {
                this.updateStatsCards(data.data);
            }
        } catch (error) {
            console.error('Lỗi load overview:', error);
        }
    },

    // ============================================
    // 3. UPDATE STATS CARDS
    // ============================================
    updateStatsCards(data) {
        const cards = {
            'total-students': data.total_students,
            'total-instructors': data.total_instructors,
            'total-courses': data.total_courses,
            'total-classes': data.total_classes,
            'active-enrollments': data.active_enrollments,
            'total-revenue': this.formatCurrency(data.total_revenue)
        };
        
        Object.keys(cards).forEach(key => {
            const element = document.getElementById(key);
            if (element) {
                element.textContent = cards[key];
            }
        });
    },

    // ============================================
    // 4. LOAD CHARTS
    // ============================================
    async loadCharts() {
        await Promise.all([
            this.loadRevenueChart(),
            this.loadEnrollmentChart(),
            this.loadCourseStatsChart(),
            this.loadStudentDemographicsChart()
        ]);
    },

    // ============================================
    // 5. LOAD REVENUE CHART
    // ============================================
    async loadRevenueChart() {
        try {
            const response = await fetch(`${CONFIG.API_BASE_URL}dashboard_revenue.php`);
            const data = await response.json();
            
            if (data.success) {
                this.renderRevenueChart(data.data);
            }
        } catch (error) {
            console.error('Lỗi load revenue chart:', error);
        }
    },

    renderRevenueChart(data) {
        const ctx = document.getElementById('revenueChart');
        if (!ctx) return;
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: data.map(item => item.date),
                datasets: [{
                    label: 'Doanh thu',
                    data: data.map(item => item.revenue),
                    borderColor: '#4CAF50',
                    backgroundColor: 'rgba(76, 175, 80, 0.1)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    title: {
                        display: true,
                        text: 'Doanh thu theo ngày'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    },

    // ============================================
    // 6. LOAD ENROLLMENT CHART
    // ============================================
    async loadEnrollmentChart() {
        try {
            const response = await fetch(`${CONFIG.API_BASE_URL}dashboard_enrollment.php`);
            const data = await response.json();
            
            if (data.success) {
                this.renderEnrollmentChart(data.data);
            }
        } catch (error) {
            console.error('Lỗi load enrollment chart:', error);
        }
    },

    renderEnrollmentChart(data) {
        const ctx = document.getElementById('enrollmentChart');
        if (!ctx) return;
        
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: data.map(item => item.month),
                datasets: [{
                    label: 'Đăng ký',
                    data: data.map(item => item.enrollments),
                    backgroundColor: '#2196F3'
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    title: {
                        display: true,
                        text: 'Đăng ký theo tháng'
                    }
                }
            }
        });
    },

    // ============================================
    // 7. LOAD COURSE STATS CHART
    // ============================================
    async loadCourseStatsChart() {
        try {
            const response = await fetch(`${CONFIG.API_BASE_URL}dashboard_course_stats.php`);
            const data = await response.json();
            
            if (data.success) {
                this.renderCourseStatsChart(data.data);
            }
        } catch (error) {
            console.error('Lỗi load course stats chart:', error);
        }
    },

    renderCourseStatsChart(data) {
        const ctx = document.getElementById('courseStatsChart');
        if (!ctx) return;
        
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: data.map(item => item.name),
                datasets: [{
                    data: data.map(item => item.enrolled_count),
                    backgroundColor: [
                        '#FF6384',
                        '#36A2EB',
                        '#FFCE56',
                        '#4BC0C0',
                        '#9966FF'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    title: {
                        display: true,
                        text: 'Khóa học phổ biến nhất'
                    }
                }
            }
        });
    },

    // ============================================
    // 8. LOAD STUDENT DEMOGRAPHICS CHART
    // ============================================
    async loadStudentDemographicsChart() {
        try {
            const response = await fetch(`${CONFIG.API_BASE_URL}dashboard_student_demographics.php`);
            const data = await response.json();
            
            if (data.success) {
                this.renderStudentDemographicsChart(data.data);
            }
        } catch (error) {
            console.error('Lỗi load student demographics chart:', error);
        }
    },

    renderStudentDemographicsChart(data) {
        const ctx = document.getElementById('studentDemographicsChart');
        if (!ctx) return;
        
        new Chart(ctx, {
            type: 'pie',
            data: {
                labels: data.map(item => item.gender),
                datasets: [{
                    data: data.map(item => item.count),
                    backgroundColor: ['#FF6384', '#36A2EB']
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    title: {
                        display: true,
                        text: 'Phân bố giới tính'
                    }
                }
            }
        });
    },

    // ============================================
    // 9. LOAD RECENT ACTIVITY
    // ============================================
    async loadRecentActivity() {
        try {
            const response = await fetch(`${CONFIG.API_BASE_URL}dashboard_recent_activity.php`);
            const data = await response.json();
            
            if (data.success) {
                this.renderRecentActivity(data.data);
            }
        } catch (error) {
            console.error('Lỗi load recent activity:', error);
        }
    },

    renderRecentActivity(data) {
        const container = document.getElementById('recentActivity');
        if (!container) return;
        
        container.innerHTML = '';
        
        data.forEach(activity => {
            const div = document.createElement('div');
            div.className = 'activity-item';
            div.innerHTML = `
                <div class="activity-icon">${activity.icon}</div>
                <div class="activity-content">
                    <p>${activity.message}</p>
                    <small>${activity.time}</small>
                </div>
            `;
            container.appendChild(div);
        });
    },

    // ============================================
    // 10. LOAD NOTIFICATIONS
    // ============================================
    async loadNotifications() {
        try {
            const response = await fetch(`${CONFIG.API_BASE_URL}dashboard_notifications.php`);
            const data = await response.json();
            
            if (data.success) {
                this.renderNotifications(data.data);
            }
        } catch (error) {
            console.error('Lỗi load notifications:', error);
        }
    },

    renderNotifications(data) {
        const container = document.getElementById('notifications');
        if (!container) return;
        
        container.innerHTML = '';
        
        data.forEach(notification => {
            const div = document.createElement('div');
            div.className = `notification-item ${notification.is_read ? '' : 'unread'}`;
            div.innerHTML = `
                <div class="notification-icon">${notification.icon}</div>
                <div class="notification-content">
                    <p>${notification.message}</p>
                    <small>${notification.time}</small>
                </div>
                <button class="mark-read" data-id="${notification.id}">✓</button>
            `;
            container.appendChild(div);
        });
        
        // Bind mark as read
        this.bindMarkAsRead();
    },

    bindMarkAsRead() {
        document.querySelectorAll('.mark-read').forEach(button => {
            button.addEventListener('click', async function() {
                const notificationId = this.dataset.id;
                
                try {
                    const response = await fetch(`${CONFIG.API_BASE_URL}mark_notification_read.php`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': CONFIG.CSRF_TOKEN
                        },
                        body: JSON.stringify({ id: notificationId })
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        this.closest('.notification-item').classList.remove('unread');
                        showNotification('Đã đánh dấu đã đọc!', 'success');
                    }
                } catch (error) {
                    console.error('Lỗi đánh dấu đã đọc:', error);
                }
            });
        });
    },

    // ============================================
    // 11. FORMAT CURRENCY
    // ============================================
    formatCurrency(amount) {
        return new Intl.NumberFormat('vi-VN', {
            style: 'currency',
            currency: 'VND'
        }).format(amount);
    },

        // ============================================
        // 12. REFRESH DATA
        // ============================================
        async refresh() {
            await this.loadOverview();
            await this.loadCharts();
            await this.loadRecentActivity();
            await this.loadNotifications();
        }
    };