<?php
require '../includes/auth_check.php';
if ($_SESSION['role'] !== 'admin') {
    die("คุณไม่มีสิทธิ์เข้าถึงหน้านี้");
}
require '../includes/db.php';
$view = $_GET['view'] ?? 'active'; 
$sql_condition = "WHERE r.status IN ('pending', 'in_progress')";
if ($view === 'completed') {
    $sql_condition = "WHERE r.status = 'completed'";
}
$stmt = $pdo->query("SELECT r.*, u.fullname FROM repair_requests r JOIN users u ON r.user_id = u.id $sql_condition ORDER BY r.created_at DESC");
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <title>Admin - จัดการระบบแจ้งซ่อม</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark navbar-theme shadow-sm">
  <div class="container">
    <a class="navbar-brand fw-bold" href="#">🚀 Admin Panel</a>
    <div class="ms-auto">
        <a href="../index.php" class="btn btn-outline-light btn-sm">กลับหน้าแผนที่</a>
    </div>
  </div>
</nav>

<div class="container mt-4">
    <h3 class="mb-3">จัดการรายการแจ้งซ่อม</h3>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white border-0">
            <ul class="nav nav-tabs card-header-tabs">
                <li class="nav-item">
                    <a class="nav-link <?php if($view === 'active') echo 'active'; ?>" href="index.php?view=active">งานที่ต้องทำ (Active)</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php if($view === 'completed') echo 'active'; ?>" href="index.php?view=completed">งานที่เสร็จแล้ว (Completed)</a>
                </li>
            </ul>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                   <thead class="thead-dark">
    <tr>
        <th>ID</th>
        <th>หัวข้อ</th>
        <th>หมวดหมู่</th>
        <th>รูปภาพ</th> <th>สถานะ</th>
        <th>ผู้แจ้ง</th>
        <th>วันที่แจ้ง</th>
        <?php if ($view === 'active'): ?><th>จัดการ</th><?php endif; ?>
    </tr>
</thead>
<tbody>
    <?php if (empty($requests)): ?>
        <tr><td colspan="8" class="text-center text-muted p-4">ไม่พบข้อมูล</td></tr>
    <?php else: ?>
        <?php foreach ($requests as $req): ?>
        <tr>
            <td><?php echo $req['id']; ?></td>
            <td><?php echo htmlspecialchars($req['title']); ?></td>
            <td><?php echo htmlspecialchars($req['category']); ?></td>

            <td>
                <?php if (!empty($req['image_path'])): ?>
                    <a href="../uploads/<?php echo htmlspecialchars($req['image_path']); ?>" target="_blank">
                        <img src="../uploads/<?php echo htmlspecialchars($req['image_path']); ?>" alt="รูปแจ้งซ่อม" class="admin-img-thumbnail">
                    </a>
                <?php else: ?>
                    <span class="text-muted">ไม่มีรูป</span>
                <?php endif; ?>
            </td>

            <td>
                <?php
                    $status_map = [
                        'pending' => ['text' => 'รอซ่อม', 'class' => 'badge bg-warning text-dark'],
                        'in_progress' => ['text' => 'กำลังดำเนินการ', 'class' => 'badge bg-info text-dark'],
                        'completed' => ['text' => 'ซ่อมเสร็จแล้ว', 'class' => 'badge bg-success']
                    ];
                    $current_status = $req['status'] ?? 'unknown';
                    $status_display = $status_map[$current_status] ?? ['text' => 'ไม่ระบุ', 'class' => 'badge bg-secondary'];
                ?>
                <span class="<?php echo $status_display['class']; ?>">
                    <?php echo htmlspecialchars($status_display['text']); ?>
                </span>
            </td>
            <td><?php echo htmlspecialchars($req['fullname']); ?></td>
            <td><?php echo date('d M Y, H:i', strtotime($req['created_at'])); ?></td>
            
            <?php if ($view === 'active'): ?>
            <td>
                <div class="btn-group">
                    <a href="update_status.php?id=<?php echo $req['id']; ?>&status=in_progress" class="btn btn-info btn-sm">เริ่มซ่อม</a>
                    <a href="update_status.php?id=<?php echo $req['id']; ?>&status=completed" class="btn btn-success btn-sm">ซ่อมเสร็จ</a>
                </div>
            </td>
            <?php endif; ?>
        </tr>
        <?php endforeach; ?>
    <?php endif; ?>
</tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>