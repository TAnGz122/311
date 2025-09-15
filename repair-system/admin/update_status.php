<?php
require '../includes/auth_check.php';
if ($_SESSION['role'] !== 'admin') {
    die("คุณไม่มีสิทธิ์เข้าถึงหน้านี้");
}
require '../includes/db.php';

$id = $_GET['id'] ?? 0;
$status = $_GET['status'] ?? '';
$allowed_statuses = ['in_progress', 'completed'];

if ($id > 0 && in_array($status, $allowed_statuses)) {
    $sql = "UPDATE repair_requests SET status = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$status, $id]);
}

header("Location: index.php");
exit();
?>