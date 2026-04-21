<?php
session_name('teacher_session');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: auth/login.php');
    exit();
}

// Trang này đã bị ẩn - redirect về courses.php
header('Location: courses.php');
exit();
?>