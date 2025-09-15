<?php
// logout.php
session_start();

// ล้างค่าทั้งหมดใน session
$_SESSION = array();

// ทำลาย session
session_destroy();

// ส่งกลับไปหน้า login
header("location: login.php");
exit;
?>