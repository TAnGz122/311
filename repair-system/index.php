<?php require 'includes/auth_check.php'; ?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ระบบแจ้งซ่อมออนไลน์</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
    <link rel="stylesheet" href="assets/custom.css">
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark navbar-theme shadow-sm">
      <div class="container">
        <a class="navbar-brand fw-bold" href="#">🚀 ระบบแจ้งซ่อม</a>
        <div class="ms-auto text-white d-flex align-items-center">
          <span class="me-3 d-none d-sm-inline">ผู้ใช้งาน: <?php echo htmlspecialchars($_SESSION['fullname']); ?></span>
          <?php if ($_SESSION['role'] === 'admin'): ?>
            <a href="admin/" class="btn btn-warning btn-sm ms-2">จัดการหลังบ้าน</a>
          <?php endif; ?>
          <a href="logout.php" class="btn btn-outline-light btn-sm ms-2">ออกจากระบบ</a>
        </div>
      </div>
    </nav>

    <div id="map"></div>

    <div class="modal fade" id="repairModal" tabindex="-1">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">กรอกรายละเอียดการแจ้งซ่อม</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <form id="repairForm">
  <input type="hidden" id="latitude" name="latitude">
  <input type="hidden" id="longitude" name="longitude">
  <div class="mb-3">
    <label for="title" class="form-label">หัวข้อปัญหา</label>
    <input type="text" class="form-control" id="title" name="title" required>
  </div>
  <div class="mb-3">
    <label for="category" class="form-label">หมวดหมู่</label>
    <select class="form-select" id="category" name="category" required>
      <option value="อาคารสถานที่">อาคารสถานที่</option>
      <option value="คอมพิวเตอร์">คอมพิวเตอร์</option>
      <option value="รถยนต์">รถยนต์</option>
      <option value="อื่นๆ">อื่นๆ</option>
    </select>
  </div>
  
  <div class="mb-3">
    <label for="description" class="form-label">รายละเอียด</label>
    <textarea class="form-control" id="description" name="description" rows="3" required></textarea>
  </div>

  <div class="mb-3">
    <label for="image" class="form-label">แนบรูปภาพ (ถ้ามี)</label>
    <input class="form-control" type="file" id="image" name="image" accept="image/png, image/jpeg">
  </div>
  
  <button type="submit" class="btn btn-theme w-100">ส่งเรื่อง</button>
</form>
          </div>
        </div>
      </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <script src="https://unpkg.com/@mapbox/leaflet-pip@latest/leaflet-pip.js"></script>
    <script src="assets/thailand-boundary.geojson.js"></script>
    
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        // 1. Initialize Map
        // เปิดใช้งาน dragging เพื่อให้ลากเมาส์ซ้ายเพื่อเลื่อนแผนที่ได้
        const map = L.map('map', {
          dragging: true, // <--- ต้องมีเครื่องหมายจุลภาค (,) คั่น
          minZoom: 6
        }).setView([13.7563, 100.5018], 13);
        
        // 2. Add Tile Layer
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        // 3. Prepare Modal
        const repairModal = new bootstrap.Modal(document.getElementById('repairModal'));
        const repairForm = document.getElementById('repairForm');
        
        // 4. Handle Right-Click (contextmenu) Event for Reporting
       // ในไฟล์ index.php ส่วนของ <script>

// 1. โหลดข้อมูล GeoJSON ของประเทศไทยมาสร้างเป็น Layer
// Layer นี้จะมองไม่เห็น แต่เราจะใช้สำหรับตรวจสอบ
const thailandLayer = L.geoJson(thailandBoundary);

// 2. แก้ไข Event Handler ของการคลิกขวา
map.on('contextmenu', function(e) {
    // 3. ใช้ leafletPip.pointInLayer เพื่อตรวจสอบ
    //    ผลลัพธ์ที่ได้จะเป็น Array ของ Layer ที่จุดนั้นอยู่ข้างใน
    const results = leafletPip.pointInLayer(e.latlng, thailandLayer, true);

    // 4. ถ้า Array มีสมาชิกมากกว่า 0 แปลว่าคลิก "ใน" ประเทศไทย
    if (results.length > 0) {
        // ถ้าใช่ (อยู่ในขอบเขต) -> ทำงานตามปกติ
        e.originalEvent.preventDefault();
        
        const { lat, lng } = e.latlng;
        document.getElementById('latitude').value = lat;
        document.getElementById('longitude').value = lng;
        
        repairModal.show();
    } else {
    // ถ้าไม่ใช่ (อยู่นอกขอบเขต) -> แจ้งเตือนผู้ใช้ด้วย SweetAlert2
    Swal.fire({
        icon: 'warning',
        title: 'นอกขอบเขต',
        text: 'กรุณาเลือกตำแหน่งภายในประเทศไทยเท่านั้น',
        confirmButtonColor: '#D32F2F' // <-- ปุ่มสีแดงตามธีม
    });
}
});

        // 5. Handle Form Submission
         repairForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(repairForm);
        fetch('api/submit_request.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                repairModal.hide();
                repairForm.reset();
                loadMarkers();
                Swal.fire({
                    icon: 'success',
                    title: 'สำเร็จ!',
                    text: 'แจ้งซ่อมเรียบร้อยแล้ว',
                    confirmButtonColor: '#D32F2F'
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาด',
                    text: data.message,
                    confirmButtonColor: '#D32F2F'
                });
            }
        }).catch(error => {
            console.error('Fetch Error:', error);
            Swal.fire({
                icon: 'error',
                title: 'เชื่อมต่อล้มเหลว',
                text: 'ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้',
                confirmButtonColor: '#D32F2F'
            });
        });
    });

        // 6. Function to Load Existing Markers
        const markerLayer = L.layerGroup().addTo(map);
        function loadMarkers() {
          markerLayer.clearLayers(); // ล้างหมุดเก่าออกก่อน
          fetch('api/get_requests.php')
          .then(res => res.json())
          .then(data => {
            data.forEach(req => {
              // กำหนดสีของหมุดตามสถานะ
              const statusColor = { pending: '#ffc107', in_progress: '#0dcaf0' };
              // สร้าง HTML สำหรับไอคอนหมุด
              const markerHtml = `<div style="background-color:${statusColor[req.status]}; width: 24px; height: 24px; border-radius: 50%; border: 2px solid white; box-shadow: 0 0 5px rgba(0,0,0,0.5);"></div>`;
              const customIcon = L.divIcon({ html: markerHtml, className: 'custom-marker', iconSize: [24, 24], iconAnchor: [12, 12] });
              
              L.marker([req.latitude, req.longitude], { icon: customIcon })
              .addTo(markerLayer)
              .bindPopup(`<b>${req.title}</b><br>สถานะ: ${req.status === 'pending' ? 'รอซ่อม' : 'กำลังดำเนินการ'}`);
            });
          }).catch(error => console.error('Load Markers Error:', error));
        }

        // Load markers when the page loads
        loadMarkers();
      });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
</body>
</html>