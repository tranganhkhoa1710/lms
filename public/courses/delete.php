<?php
session_start();

require_once(__DIR__ . '/../auth/SessionHelper.php');
SessionHelper::requireAdmin();

require_once(__DIR__ . '/../../classes/Course.php');

$course = new Course();
$courseid = $_GET['id'] ?? 0;

if ($courseid > 0) {
    $course->deleteCourse($courseid);
    header('Location: index.php?message=deleted');
    exit();
}

header('Location: index.php');
exit();
?>
