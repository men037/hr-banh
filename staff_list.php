<?php
include('auth.php'); 
checkAdmin(); // ใครไม่ใช่ Admin/Super Admin จะโดนเด้งกลับ index.php
include('config.php'); 
// ตรวจสอบสถานะการแสดงผล (Toggle Show All)
$show_all = isset($_GET['show_all']) && $_GET['show_all'] == '1';
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายชื่อเจ้าหน้าที่ - รพ.บ้านนา</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/hr-theme.css">
    <style>
        .status-icon { font-size: 1.15rem; }
        .dataTables_wrapper .row:first-child {
            padding: 8px 0 14px 0;
            margin-bottom: 14px;
            border-bottom: 1px solid var(--hr-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .dataTables_filter {
            display: flex !important;
            align-items: center !important;
            gap: 10px !important;
            margin-top: 0 !important;
            flex-wrap: wrap !important;
        }
        .dataTables_filter label {
            display: flex;
            align-items: center;
            margin-bottom: 0;
            white-space: nowrap;
        }
        .dataTables_filter input {
            width: 180px !important;
            margin-left: 6px !important;
        }
    </style>
</head>
<body>

<?php include('sidebar.php'); ?>

<div class="main-content">

    <div class="page-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="page-header-title">
            <i class="fa-solid fa-address-book"></i>
            <div>
                <div>รายชื่อเจ้าหน้าที่</div>
                <div class="text-muted fw-normal" style="font-size: 0.8rem;">ค้นหา ตรวจสอบ และจัดการข้อมูลบุคลากร</div>
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="export_excel2.php" id="btnExport" class="btn btn-outline-success btn-sm px-3">
                <i class="fa-solid fa-file-excel me-1"></i> ส่งออก Excel
            </a>

            <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'super_admin') { ?>
                <a href="export_excel.php" class="btn btn-outline-success btn-sm px-3">
                    <i class="fa-solid fa-file-excel me-1"></i> ส่งออก Excel(P)
                </a>
            <?php } ?>

            <?php if (isset($show_all) && $show_all) { ?>
                <a href="staff_list.php" class="btn btn-danger btn-sm px-3">
                    <i class="fa-solid fa-filter me-1"></i> แสดงเฉพาะที่ใช้งาน
                </a>
            <?php } else { ?>
                <a href="staff_list.php?show_all=1" class="btn btn-soft-pink btn-sm px-3">
                    <i class="fa-solid fa-users-viewfinder me-1"></i> แสดงรายชื่อทั้งหมด
                </a>
            <?php } ?>

            <a href="add_staff.php" class="btn btn-hr btn-sm px-3">
                <i class="fa-solid fa-user-plus me-1"></i> เพิ่มข้อมูลใหม่
            </a>
        </div>
    </div>

<?php
$group_opts = [];
$res_g = mysqli_query($conn, "SELECT DISTINCT name FROM ref_group WHERE name IS NOT NULL AND name != '' ORDER BY name ASC");
if ($res_g) {
    while ($rg = mysqli_fetch_assoc($res_g)) { $group_opts[] = $rg['name']; }
}
$dept_opts = [];
$res_d = mysqli_query($conn, "SELECT DISTINCT name FROM ref_dept WHERE name IS NOT NULL AND name != '' ORDER BY name ASC");
if ($res_d) {
    while ($rd = mysqli_fetch_assoc($res_d)) { $dept_opts[] = $rd['name']; }
}
?>
        <div class="card p-4 shadow-sm">
            <div id="filter_container" style="display:none;">
                <div class="d-flex gap-2 align-items-center me-2">
                    <select id="filter_gname" class="form-select form-select-sm" style="width: 180px;">
                        <option value="">ทุกกลุ่มงาน</option>
                        <?php foreach ($group_opts as $gn): ?>
                            <option value="<?php echo htmlspecialchars($gn, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($gn, ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select id="filter_dname" class="form-select form-select-sm" style="width: 180px;">
                        <option value="">ทุกหน่วยงาน</option>
                        <?php foreach ($dept_opts as $dn): ?>
                            <option value="<?php echo htmlspecialchars($dn, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($dn, ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" id="btn_refresh_filter" class="btn btn-sm btn-outline-secondary">
                        <i class="fa-solid fa-rotate"></i> รีเฟรช
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table id="staffTable" class="table table-hover align-middle w-100">
                    <thead class="table-pink">
                        <tr>
                            <th width="7%">สถานะ</th>
                            <th width="20%">กลุ่มงาน/หน่วยงาน</th>
                            <th width="15%">ชื่อ-นามสกุล</th>
                            <th width="20%">ตำแหน่ง</th>
                            <th width="15%">ประเภท</th>
                            <th width="7%" class="text-center">eKYC</th>
                            <th width="7%" class="text-center">Provider</th>
                            <th width="5%" class="text-center">แก้ไข</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
        <?php include('footer.php'); ?> 
    </div>

</div> <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>

<script>
$(document).ready(function() {
    const setStored = (id, val) => localStorage.setItem('staff_filter_cache_' + id, val);
    const getStored = (id) => localStorage.getItem('staff_filter_cache_' + id) || "";

    const urlParams = new URLSearchParams(window.location.search);
    const urlSearch = urlParams.get('search') || '';
    const urlGroup = urlParams.get('group_name') || '';

    if (urlSearch || urlGroup) {
        $('#filter_gname').val(urlGroup);
        $('#filter_dname').val('');
    } else {
        $('#filter_gname').val(getStored('gname'));
        $('#filter_dname').val(getStored('dname'));
    }

    var table = $('#staffTable').DataTable({
        "processing": true,
        "serverSide": true,
        "search": { "search": urlSearch },
        "ajax": {
            "url": "staff_list_api.php",
            "data": function(d) {
                d.show_all = <?php echo $show_all ? '1' : '0'; ?>;
                d.group_name = $('#filter_gname').val() || '';
                d.dept_name = $('#filter_dname').val() || '';
            }
        },
        "stateSave": true,
        "language": { "url": "//cdn.datatables.net/plug-ins/1.13.4/i18n/th.json" },
        "pageLength": 10,
        "order": [],
        "columnDefs": [
            { "targets": [5, 6], "className": "text-center status-icon" },
            { "targets": 7, "className": "text-center", "orderable": false }
        ],
        "stateLoadParams": function (settings, data) {
            data.order = []; 
        },
        initComplete: function () {
            var searchWrapper = $('#staffTable_filter');
            if (searchWrapper.length) {
                $('#filter_container').prependTo(searchWrapper).show();
                searchWrapper.addClass('d-flex align-items-center justify-content-end gap-2 flex-wrap');
            }
            updateExportLink();
        }
    });

    $('#filter_gname, #filter_dname').on('change', function() {
        var id = $(this).attr('id').replace('filter_', '');
        setStored(id, $(this).val());
        table.draw();
        updateExportLink();
    });

    $(document).on('keyup', '.dataTables_filter input', function() {
        updateExportLink();
    });

    $(document).on('click', '#btn_refresh_filter', function() {
        $('#filter_gname, #filter_dname').val('');
        setStored('gname', '');
        setStored('dname', '');
        table.search('').columns().search('').draw();
        updateExportLink();
    });

    function updateExportLink() {
        var gname = $('#filter_gname').val() || '';
        var dname = $('#filter_dname').val() || '';
        var search_val = $('.dataTables_filter input').val() || ''; 
        var params = $.param({ group_name: gname, dept_name: dname, search_name: search_val });
        $('#btnExport').attr('href', 'export_excel2.php?' + params);
    }
});
</script>
</body>
</html>