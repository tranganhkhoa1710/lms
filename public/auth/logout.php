<?php
session_name('student_session');
session_start();
session_destroy();
header('Location: login.php');
exit();
?>
