<?php
require '../includes/auth_check.php';
require '../includes/db.php';
header('Content-Type: application/json');

$stmt = $pdo->query("SELECT r.title, r.category, r.status, r.latitude, r.longitude, u.fullname FROM repair_requests r JOIN users u ON r.user_id = u.id");
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($requests);
?>