<?php 
include('auth.php'); 
include('config.php');
checkAdmin(); 

if (isset($_GET['id'])) {
    $cid_to_view = $_GET['id'];
    // Join ข้อมูลเพื่อให้แสดงเป็นชื่อข้อความ (ไม่ใช่ ID)
    $sql = "SELECT s.*, 
            p.name as pos_name, g.name as group_name, d.name as dept_name, 
            t.name as type_name, pre.name as prefix_name, 
            pa.name as prefix_academic, pv.name as provider_pos,
            ed.ed_name, gs.g_name as group_s_name, ds.d_name as dept_s_name,
            lr.name as leave_reason
            FROM staff_main s
            LEFT JOIN ref_position p ON s.position_id = p.id
            LEFT JOIN ref_group g ON s.group_id = g.id
            LEFT JOIN ref_dept d ON s.dept_id = d.id
            LEFT JOIN ref_type t ON s.type_id = t.id
            LEFT JOIN ref_prefix pre ON s.prefix_id = pre.id
            LEFT JOIN ref_prefix_academic pa ON s.prefix_academic_id = pa.id
            LEFT JOIN ref_provider_pos pv ON s.provider_pos_id = pv.id
            LEFT JOIN ref_education ed ON s.ed_id = ed.ed_id
            LEFT JOIN ref_group_s gs ON s.s_group_id = gs.g_id
            LEFT JOIN ref_dept_s ds ON s.s_dept_id = ds.d_id
            LEFT JOIN ref_leave_reason lr ON s.leave_reason_id = lr.id
            WHERE s.cid = ?";
            
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $cid_to_view);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    if (!$row) {
        renderSwalRedirect('warning', 'ไม่พบข้อมูล', 'ไม่พบข้อมูลเจ้าหน้าที่ในระบบ', 'staff_list.php');
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ข้อมูลเจ้าหน้าที่ - <?php echo e($row['fname']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/hr-theme.css">
    <style>
        label { font-weight: 600; color: #64748b; font-size: 0.82rem; margin-bottom: 4px; }
        .view-box {
            background-color: #fafbfc;
            border: 1px solid var(--hr-border);
            border-radius: 10px;
            padding: 8px 12px;
            color: var(--hr-text);
            min-height: 40px;
            display: flex;
            align-items: center;
            transition: all 0.2s;
            font-size: 0.92rem;
        }
        .view-box:hover { background-color: var(--hr-primary-soft); border-color: var(--hr-primary-border); }
        .status-badge { padding: 5px 14px; border-radius: 50px; font-size: 0.8rem; font-weight: 700; display: inline-flex; align-items: center; }
        .bg-yes { background-color: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
        .bg-no { background-color: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
        .btn-back { border-radius: 50px; padding: 8px 30px; font-size: 0.9rem; }
    </style>
</head>
<body>

<?php include('sidebar.php'); ?>

<div class="main-content">
    <div class="container-fluid px-0 content-body">
        <div class="page-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="page-header-title">
                <i class="fa-solid fa-id-badge"></i>
                <div>
                    <div>ข้อมูลเจ้าหน้าที่: <?php echo htmlspecialchars($row['fname']." ".$row['lname']); ?></div>
                    <div class="text-muted fw-normal" style="font-size: 0.8rem;">รายละเอียดประวัติส่วนตัว ตำแหน่ง และสถานะระบบ</div>
                </div>
            </div>
            <a href="staff_list2.php" class="btn btn-soft-pink btn-sm px-3">
                <i class="fa-solid fa-chevron-left me-1"></i> กลับหน้ารายชื่อ
            </a>
        </div>

        <div class="card">
            <div class="card-body p-4">
            
            <div class="section-title"><i class="fas fa-id-card"></i> ข้อมูลส่วนตัวและรหัสพนักงาน</div>
            <div class="row g-2 mb-3">
                <div class="col-md-2">
                    <label>รหัสเจ้าหน้าที่</label>
                    <div class="view-box"><?php echo e($row['staff_id']); ?></div>
                </div>
                <div class="col-md-2">
                    <label>เลขบัตรประชาชน</label>
                    <div class="view-box"><?php echo e($row['cid']); ?></div>
                </div>
                <div class="col-md-2">
                    <label>เพศ</label>
                    <div class="view-box"><?php echo ($row['gender_id'] == 1) ? 'ชาย' : 'หญิง'; ?></div>
                </div>
                <div class="col-md-2">
                    <label>วันเดือนปีเกิด</label>
                    <div class="view-box">
                        <?php 
                            echo (!empty($row['birthday']) && $row['birthday'] != '0000-00-00') 
                                ? date('d/m/Y', strtotime($row['birthday'])) 
                                : '-'; 
                        ?>
                    </div>
                </div>
                <div class="col-md-2">
                    <label>เลขที่ตำแหน่ง</label>
                    <div class="view-box"><?php echo e($row['position_no'] ?: '-'); ?></div>
                </div>
                <div class="col-md-2">
                    <label>เลขใบประกอบวิชาชีพ</label>
                    <div class="view-box"><?php echo e($row['license_no'] ?: '-'); ?></div>
                </div>
                
                <div class="col-md-2">
                    <label>คำนำหน้า</label>
                    <div class="view-box"><?php echo e($row['prefix_name']); ?></div>
                </div>
                <div class="col-md-2">
                    <label>คำนำหน้านาม</label>
                    <div class="view-box"><?php echo e($row['prefix_academic'] ?: '-'); ?></div>
                </div>
                <div class="col-md-4">
                    <label>ชื่อ-นามสกุล</label>
                    <div class="view-box"><?php echo e($row['fname']." ".$row['lname']); ?></div>
                </div>
                <div class="col-md-4">
                    <label>การศึกษาสูงสุด</label>
                    <div class="view-box"><?php echo e($row['ed_name'] ?: '-'); ?></div>
                </div>
            </div>

            <div class="section-title"><i class="fas fa-hospital-user"></i> สังกัดและตำแหน่งงาน</div>
            <div class="row g-2 mb-3">
                <div class="col-md-4">
                    <label>ตำแหน่งหลัก</label>
                    <div class="view-box"><?php echo e($row['pos_name']); ?></div>
                </div>
                <div class="col-md-4">
                    <label>ประเภทบุคลากร</label>
                    <div class="view-box"><?php echo e($row['type_name']); ?></div>
                </div>
                <div class="col-md-4">
                    <label>ตำแหน่ง Provider</label>
                    <div class="view-box"><?php echo e($row['provider_pos'] ?: '-'); ?></div>
                </div>
                <div class="col-md-6">
                    <label>กลุ่มงาน</label>
                    <div class="view-box"><?php echo e($row['group_name']); ?></div>
                </div>
                <div class="col-md-6">
                    <label>หน่วยงาน</label>
                    <div class="view-box"><?php echo e($row['dept_name']); ?></div>
                </div>
                
                <div class="col-md-2">
                    <label>สถานะตาม จ</label>
                    <div class="mt-2">
                        <?php if(($row['status_s'] ?? 'Y') == 'Y'): ?>
                            <span class="status-badge bg-yes"><i class="fas fa-link me-1"></i> ตาม จ</span>
                        <?php else: ?>
                            <span class="status-badge bg-no"><i class="fas fa-link-slash me-1"></i> ไม่ตาม จ</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-md-3">
                    <label>กลุ่มงาน (ตาม จ)</label>
                    <div class="view-box text-muted"><?php echo e($row['group_s_name'] ?: '-'); ?></div>
                </div>
                <div class="col-md-3">
                    <label>หน่วยงาน (ตาม จ)</label>
                    <div class="view-box text-muted"><?php echo e($row['dept_s_name'] ?: '-'); ?></div>
                </div>
                <div class="col-md-4">
                    <label>สถานที่ปฏิบัติ (ตาม จ)</label>
                    <div class="view-box text-muted"><?php echo e($row['workplace_s'] ?: '-'); ?></div>
                </div>
            </div>

            <div class="section-title"><i class="fas fa-check-circle"></i> สถานะการทำงาน</div>
            <div class="row g-2 mb-3 align-items-center">
                <div class="col-md-3">
                    <label>วันเริ่มปฏิบัติงาน</label>
                    <div class="view-box">
                        <?php 
                            echo (!empty($row['start_date']) && $row['start_date'] != '0000-00-00') 
                                ? date('d/m/Y', strtotime($row['start_date'])) 
                                : '-'; 
                        ?>
                    </div>
                </div>
                <div class="col-md-3">
                    <label>สถานะปัจจุบัน</label>
                    <div>
                        <?php if($row['work_status']=='Y'): ?>
                            <span class="status-badge bg-yes"><i class="fas fa-check me-1"></i> ปฏิบัติงาน</span>
                        <?php else: ?>
                            <span class="status-badge bg-no"><i class="fas fa-times me-1"></i> ไม่ปฏิบัติงาน</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if($row['work_status']=='N'): ?>
                <div class="col-md-3">
                    <label>วันที่สิ้นสุด</label>
                    <div class="view-box bg-light"><?php echo date('d/m/Y', strtotime($row['end_date'])); ?></div>
                </div>
                <div class="col-md-3">
                    <label>เหตุผล</label>
                    <div class="view-box bg-light"><?php echo $row['leave_reason']; ?></div>
                </div>
                <?php endif; ?>
            </div>

            <div class="row g-2">
                <div class="col-md-3">
                    <label>สถานะ Provider</label>
                    <div>
                        <span class="status-badge <?php echo ($row['provider_status']=='Y')?'bg-yes':'bg-no'; ?>">
                            <?php echo ($row['provider_status']=='Y')?'ยืนยันแล้ว':'ยังไม่ยืนยัน'; ?>
                        </span>
                    </div>
                </div>
                <div class="col-md-3">
                    <label>สถานะ eKYC</label>
                    <div>
                        <span class="status-badge <?php echo ($row['ekyc_status']=='Y')?'bg-yes':'bg-no'; ?>">
                            <?php echo ($row['ekyc_status']=='Y')?'ยืนยันแล้ว':'ยังไม่ยืนยัน'; ?>
                        </span>
                    </div>
                </div>
            </div>

            <div class="text-center mt-4 pt-3 border-top">
                <a href="staff_list2.php" class="btn btn-secondary btn-back shadow-sm">
                    <i class="fas fa-chevron-left me-2"></i> กลับหน้ารายชื่อ
                </a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php include('footer.php'); ?>
</div>

</body>
</html>