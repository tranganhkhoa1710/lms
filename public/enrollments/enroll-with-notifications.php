<?php
/**
 * Practical Example: Course Enrollment with Notifications
 * 
 * File: public/enrollments/enroll-with-notifications.php
 * 
 * Ứng dụng thực tế của Decorator Pattern
 */

session_name('student_session');
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

require_once __DIR__ . '/../../classes/EnrollmentWithNotification.php';
require_once __DIR__ . '/../../classes/Course.php';

$user_id = $_SESSION['user_id'];
$message = '';
$message_type = '';

// Get course_id from URL parameter if provided
$selected_course_id = null;
if (isset($_GET['course_id'])) {
    $selected_course_id = intval($_GET['course_id']);
}

// Xử lý đăng ký khóa học
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['course_id'])) {
    $course_id = intval($_POST['course_id']);
    
    // Lấy notification channels từ form
    $channels = [];
    if (!empty($_POST['notify_email'])) $channels[] = 'email';
    if (!empty($_POST['notify_sms'])) $channels[] = 'sms';
    if (!empty($_POST['notify_push'])) $channels[] = 'push';
    
    // Nếu không chọn channel nào, mặc định dùng email
    if (empty($channels)) $channels = ['email'];

    // Thực hiện đăng ký với notifications
    $enrollment = new EnrollmentWithNotification();
    $result = $enrollment->enrollWithNotification($user_id, $course_id, $channels);

    if ($result['success']) {
        $message = "✅ Đăng ký thành công! Thông báo đã được gửi qua: " . implode(', ', $channels);
        $message_type = 'success';
    } else {
        $message = "❌ " . $result['message'];
        $message_type = 'error';
    }
}

// Lấy danh sách khóa học
$course = new Course();
$courses = $course->getAllCourses();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký Khóa học - LMS</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f5f5;
            padding: 20px;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 8px;
            margin-bottom: 30px;
            text-align: center;
        }

        .header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }

        .message {
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            border-left: 4px solid;
        }

        .message.success {
            background-color: #d4edda;
            color: #155724;
            border-color: #28a745;
        }

        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border-color: #dc3545;
        }

        .courses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .course-card {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .course-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 16px rgba(0,0,0,0.15);
        }

        .course-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
        }

        .course-header h3 {
            font-size: 18px;
            margin-bottom: 5px;
        }

        .course-body {
            padding: 20px;
        }

        .course-description {
            font-size: 14px;
            color: #555;
            margin-bottom: 15px;
            line-height: 1.5;
        }

        .notification-options {
            background-color: #f0f0f0;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 15px;
        }

        .notification-options label {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
            cursor: pointer;
            font-size: 14px;
        }

        .notification-options input[type="checkbox"] {
            margin-right: 8px;
            cursor: pointer;
        }

        .notification-options label:last-child {
            margin-bottom: 0;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: background-color 0.3s;
            width: 100%;
            text-align: center;
        }

        .btn-enroll {
            background-color: #28a745;
            color: white;
        }

        .btn-enroll:hover {
            background-color: #218838;
        }

        .btn-enroll:disabled {
            background-color: #ccc;
            cursor: not-allowed;
        }

        .info-box {
            background-color: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            color: #0066cc;
            font-size: 14px;
        }

        .channels-summary {
            font-size: 13px;
            color: #666;
            margin-top: 10px;
            font-style: italic;
        }

        .notification-icon {
            font-size: 16px;
            margin-right: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🎓 Đăng ký Khóa học</h1>
            <p>Chọn khóa học và cách thức nhận thông báo</p>
        </div>

        <?php if (!empty($message)): ?>
        <div class="message <?php echo $message_type; ?>">
            <?php echo $message; ?>
        </div>
        <?php endif; ?>

        <div class="info-box">
            <strong>ℹ️ Thông tin:</strong> Bạn có thể chọn nhận thông báo qua Email, SMS, hoặc cả hai. 
            Hệ thống sẽ gửi thông báo đến tất cả các channel bạn chọn.
        </div>

        <div class="courses-grid">
            <?php 
            // If a specific course was selected via URL, show only that course
            if ($selected_course_id !== null) {
                $course_obj = new Course();
                $selected_course = $course_obj->getCourseById($selected_course_id);
                
                if ($selected_course) {
                    $courses_to_display = [$selected_course];
                } else {
                    $courses_to_display = [];
                    $message = "❌ Không tìm thấy khóa học được chỉ định";
                    $message_type = 'error';
                }
            } else {
                $courses_to_display = $courses;
            }
            
            foreach ($courses_to_display as $course): 
            ?>
            <div class="course-card">
                <div class="course-header">
                    <h3><?php echo htmlspecialchars($course['ten_khoa_hoc']); ?></h3>
                </div>
                <div class="course-body">
                    <p class="course-description">
                        <?php echo htmlspecialchars(substr($course['mo_ta'] ?? '', 0, 100)); ?>...
                    </p>

                    <form method="POST" class="enrollment-form">
                        <input type="hidden" name="course_id" value="<?php echo $course['ma_khoa_hoc']; ?>">

                        <div class="notification-options">
                            <strong style="font-size: 12px; text-transform: uppercase; color: #666;">
                                Chọn cách nhận thông báo:
                            </strong>
                            
                            <label>
                                <input type="checkbox" name="notify_email" checked>
                                <span class="notification-icon">📧</span> Email
                            </label>
                            
                            <label>
                                <input type="checkbox" name="notify_sms">
                                <span class="notification-icon">📱</span> SMS
                            </label>
                            
                            <label>
                                <input type="checkbox" name="notify_push">
                                <span class="notification-icon">🔔</span> Push Notification
                            </label>

                            <div class="channels-summary">
                                (Chọn ít nhất 1 channel)
                            </div>
                        </div>

                        <button type="submit" class="btn btn-enroll" onclick="return validateChannels(this.form)">
                            ✓ Đăng ký
                        </button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
    function validateChannels(form) {
        const email = form.notify_email.checked;
        const sms = form.notify_sms.checked;
        const push = form.notify_push.checked;

        if (!email && !sms && !push) {
            alert('Vui lòng chọn ít nhất một cách nhận thông báo!');
            return false;
        }

        const channels = [];
        if (email) channels.push('Email');
        if (sms) channels.push('SMS');
        if (push) channels.push('Push');

        return confirm('Bạn sẽ nhận thông báo qua: ' + channels.join(', ') + '\n\nTiếp tục?');
    }
    </script>
</body>
</html>
