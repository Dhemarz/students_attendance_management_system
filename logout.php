<?php
// logout.php (simple session destroy)
session_start();
session_destroy();
header('Location: login.php');
exit;
?>