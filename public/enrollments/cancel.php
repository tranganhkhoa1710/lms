<?php
session_name('student_session');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../auth/login.php');
    exit();
}

require_once(__DIR__ . '/../../classes/Enrollment.php');

$user_id = $_SESSION['user_id'];

$enrollment = new Enrollment();
$enrollmentid = $_GET['id'] ?? 0;

if ($enrollmentid > 0) {
    $enrollment->cancelEnrollment($enrollmentid);
    header('Location: index.php?message=cancelled');
    exit();
}

header('Location: index.php');
exit();
?>
