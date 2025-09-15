<?php
require '../includes/auth_check.php'; 
require '../includes/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

// --- ส่วนจัดการการอัปโหลดไฟล์ ---
$image_filename = null; // ตั้งค่าเริ่มต้นเป็น null

if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = '../uploads/';
    $allowed_types = ['image/jpeg', 'image/png'];
    $max_size = 5 * 1024 * 1024; // 5 MB

    $file_type = $_FILES['image']['type'];
    $file_size = $_FILES['image']['size'];

    // ตรวจสอบชนิดไฟล์
    if (!in_array($file_type, $allowed_types)) {
        echo json_encode(['success' => false, 'message' => 'อนุญาตเฉพาะไฟล์ JPG และ PNG เท่านั้น']);
        exit();
    }

    // ตรวจสอบขนาดไฟล์
    if ($file_size > $max_size) {
        echo json_encode(['success' => false, 'message' => 'ขนาดไฟล์ต้องไม่เกิน 5 MB']);
        exit();
    }

    // สร้างชื่อไฟล์ใหม่เพื่อป้องกันชื่อซ้ำ
    $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
    $image_filename = uniqid('img_', true) . '.' . $file_extension;
    $target_path = $upload_dir . $image_filename;

    // ย้ายไฟล์ไปยังโฟลเดอร์ uploads
    if (!move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
        echo json_encode(['success' => false, 'message' => 'ไม่สามารถอัปโหลดไฟล์ได้']);
        exit();
    }
}
// --- สิ้นสุดส่วนจัดการไฟล์ ---

try {
    $data = [
        'user_id' => $_SESSION['user_id'],
        'title' => $_POST['title'],
        'category' => $_POST['category'],
        'description' => $_POST['description'],
        'image_path' => $image_filename, // <-- เพิ่มชื่อไฟล์รูปลงฐานข้อมูล
        'latitude' => $_POST['latitude'],
        'longitude' => $_POST['longitude']
    ];

    $sql = "INSERT INTO repair_requests (user_id, title, category, description, image_path, latitude, longitude) VALUES (:user_id, :title, :category, :description, :image_path, :latitude, :longitude)";

    $stmt = $pdo->prepare($sql);

    if ($stmt->execute($data)) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'ไม่สามารถบันทึกข้อมูลได้']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database Error: ' . $e->getMessage()]);
}
?>