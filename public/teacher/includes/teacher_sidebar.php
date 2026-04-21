<?php
// public/teacher/includes/teacher_sidebar.php
?>
<div class="sidebar">
    <div class="sidebar-header">
        <h2>👨‍🏫 LMS Teacher</h2>
    </div>
    
    <nav class="sidebar-nav">
        <a href="index.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>">
            📊 Dashboard
        </a>
        
        <!-- Sửa link thành courses.php (danh sách khóa học) -->
        <a href="courses.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'courses.php' ? 'active' : '' ?>">
            📚 Lớp học 
        </a>
        
        <a href="profile.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : '' ?>">
            👤 Hồ sơ cá nhân
        </a>
        
        <hr style="margin: 15px 20px; border-color: rgba(255,255,255,0.1);">
        
        <a href="logout.php" class="nav-link logout" style="color: #ff6b6b;">
            🚪 Đăng xuất
        </a>
    </nav>
</div>

<style>
.sidebar {
    width: 260px;
    background: linear-gradient(180deg, #1e3a8a, #2563eb);
    color: white;
    min-height: 100vh;
    padding-top: 20px;
    box-shadow: 2px 0 10px rgba(0,0,0,0.1);
}

.sidebar-header {
    padding: 0 24px 20px 24px;
    text-align: center;
    border-bottom: 1px solid rgba(255,255,255,0.2);
    margin-bottom: 20px;
}

.sidebar-header h2 {
    margin: 0;
    font-size: 22px;
    font-weight: 700;
}

.sidebar-nav {
    display: flex;
    flex-direction: column;
}

.nav-link {
    padding: 14px 24px;
    color: rgba(255,255,255,0.85);
    text-decoration: none;
    font-size: 15px;
    transition: all 0.3s;
}

.nav-link:hover,
.nav-link.active {
    background: rgba(255,255,255,0.15);
    color: white;
    padding-left: 30px;
}

.logout {
    margin-top: auto;
    padding-bottom: 30px;
}
</style>