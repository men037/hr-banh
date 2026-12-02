<?php
include('auth.php'); 
include('config.php'); 
checkSuperAdmin(); // ตรวจสอบสิทธิ์ Super Admin
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ประวัติการใช้งานระบบ - รพ.บ้านนา</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/hr-theme.css">
    <style>
        .custom-toolbar { display: flex; align-items: flex-end; gap: 10px; flex-wrap: wrap; margin-bottom: 20px; padding-bottom: 20px; border-bottom: 1px solid var(--hr-border); }
        .show-item { width: auto; min-width: 100px; }
        .search-item { flex: 1; min-width: 200px; }
        .dataTables_wrapper .row:first-child { display: none; }
        .table-responsive { width: 100%; overflow-x: auto; }
        .bg-add { background-color: #10b981; color: white; }
        .bg-edit { background-color: #f59e0b; color: white; }
        .bg-delete { background-color: #ef4444; color: white; }
    </style>
</head>
<body>

<div class="wrapper">
    <?php include('sidebar.php'); ?>

    <div id="content">
        <div class="container-fluid px-0">
            <div class="page-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="page-header-title">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                    <div>
                        <div>ประวัติการใช้งานระบบ (Logs)</div>
                        <div class="text-muted fw-normal" style="font-size: 0.8rem;">ตรวจสอบบันทึกการเข้าสู่ระบบและการแก้ไขข้อมูล</div>
                    </div>
                </div>
                <button onclick="location.reload()" class="btn btn-soft-pink btn-sm px-3">
                    <i class="fa-solid fa-rotate me-1"></i> รีเฟรชข้อมูล
                </button>
            </div>

            <div class="card p-4 shadow-sm">
                <div class="custom-toolbar">
                    <div class="show-item">
                        <label class="small text-muted mb-1">แสดง</label>
                        <select id="customLength" class="form-select form-select-sm">
                            <option value="10">10 แถว</option>
                            <option value="25">25 แถว</option>
                            <option value="50">50 แถว</option>
                            <option value="100">100 แถว</option>
                        </select>
                    </div>
                    <div class="search-item text-end">
                        <label class="small text-muted mb-1">ค้นหาประวัติ</label>
                        <input type="text" id="customSearch" class="form-control form-control-sm w-25 ms-auto" placeholder="ค้นหาชื่อผู้ใช้, กิจกรรม, หรือรายละเอียด...">
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="logTable" class="table table-hover align-middle w-100">
                        <thead class="table-pink">
                            <tr>
                                <th width="15%">วัน-เวลา</th>
                                <th width="15%">ผู้ใช้งาน</th>
                                <th width="10%" class="text-center">กิจกรรม</th>
                                <th width="15%">ตารางที่แก้ไข</th>
                                <th width="35%">รายละเอียด</th>
                                <th width="10%" class="text-center">ID เป้าหมาย</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="mt-4">
            <?php include('footer.php'); ?>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>

<script>
$(document).ready(function() {
    var table = $('#logTable').DataTable({
        "processing": true,
        "serverSide": true,
        "ajax": "logs_api.php",
        "language": { "url": "//cdn.datatables.net/plug-ins/1.13.4/i18n/th.json" },
        "dom": 'rtip',
        "pageLength": 10,
        "order": [[0, "desc"]],
        "columnDefs": [
            { "targets": [2, 5], "className": "text-center" }
        ]
    });

    // เชื่อมต่อ Custom Search (Debounce เล็กน้อยลดการยิง API ถี่)
    var searchTimer = null;
    $('#customSearch').on('keyup', function() {
        var val = this.value;
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function() {
            table.search(val).draw();
        }, 250);
    });

    // เชื่อมต่อ Custom Length
    $('#customLength').on('change', function() {
        table.page.len(this.value).draw();
    });
});
</script>

</body>
</html>