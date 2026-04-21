<?php
session_name('teacher_session');
session_start();
session_destroy();
header('Location: login.php');
exit();
?>
