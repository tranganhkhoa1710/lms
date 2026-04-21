<?php
session_start();

require_once(__DIR__ . '/../auth/SessionHelper.php');
SessionHelper::requireAdmin();

require_once(__DIR__ . '/../../classes/Enrollment.php');

$enrollment = new Enrollment();
$enrollmentid = $_GET['id'] ?? 0;

if ($enrollmentid > 0) {
    $enrollment->cancelEnrollment($enrollmentid);
    header('Location: index.php?message=deleted');
    exit();
}

header('Location: index.php');
exit();
?>
