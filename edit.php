<?php 
include('auth.php'); 
checkAdmin(); 
include('config.php'); 

// --- [จุดที่ 1] รับค่าหน้าที่จะให้กลับไป ---
$return_to = isset($_GET['return_to']) ? $_GET['return_to'] : 'staff_list.php';

if (isset($_GET['id'])) {
    $cid_to_edit = $_GET['id'];
    $stmt = mysqli_prepare($conn, "SELECT * FROM staff_main WHERE cid = ?");
    mysqli_stmt_bind_param($stmt, "s", $cid_to_edit);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    if (!$row) {
        renderSwalRedirect('warning', 'ไม่พบข้อมูล', 'ไม่พบข้อมูลเจ้าหน้าที่ที่ต้องการแก้ไข', 'index.php');
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แก้ไขข้อมูลเจ้าหน้าที่ - รพ.บ้านนา</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/hr-theme.css">
    <style>
        label {
            font-weight: 600;
            color: #475569;
            margin-bottom: 4px !important;
            font-size: 0.85rem;
        }
        .status-toggle label {
            padding: 6px 15px;
            margin: 2px;
            border-radius: 10px;
            font-size: 0.85rem;
            min-width: 100px;
        }
        .btn-save {
            background: linear-gradient(135deg, var(--hr-primary) 0%, var(--hr-primary-light) 100%);
            color: #ffffff !important;
            border-radius: 50px;
            padding: 10px 40px;
            font-size: 1rem;
            font-weight: 700;
            transition: all 0.25s ease;
            border: none;
            box-shadow: 0 6px 18px rgba(232, 74, 118, 0.28);
        }
        .btn-save:hover {
            background: linear-gradient(135deg, var(--hr-primary-dark) 0%, var(--hr-primary) 100%) !important;
            color: #ffffff !important;
            transform: translateY(-2px);
            box-shadow: 0 8px 22px rgba(232, 74, 118, 0.36);
        }
        .status-toggle input[type="radio"]:checked + label.lab-yes {
            background-color: #d1e7dd !important;
            border-color: #a3cfbb !important;
            color: #0f5132 !important;
            font-weight: bold;
        }
        .status-toggle input[type="radio"]:checked + label.lab-no {
            background-color: #f8d7da !important;
            border-color: #f1aeb5 !important;
            color: #842029 !important;
            font-weight: bold;
        }
        .status-toggle input[type="radio"] {
            display: none !important;
        }
        .bg-readonly { background-color: #f1f5f9 !important; color: #64748b; }
        .bg-readonly:focus { box-shadow: none !important; border-color: #dce1ea !important; }
    </style>
</head>
<body>

<?php include('sidebar.php'); ?>

<div class="main-content">
    <div class="container-fluid px-0 content-body">
        <div class="page-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="page-header-title">
                <i class="fa-solid fa-user-pen"></i>
                <div>
                    <div>แก้ไขข้อมูลเจ้าหน้าที่: <?php echo htmlspecialchars($row['fname'] . " " . $row['lname']); ?></div>
                    <div class="text-muted fw-normal" style="font-size: 0.8rem;">ปรับปรุงรายละเอียดและสถานะการทำงานของบุคลากร</div>
                </div>
            </div>
            <a href="<?php echo htmlspecialchars($return_to); ?>" class="btn btn-soft-pink btn-sm px-3">
                <i class="fa-solid fa-arrow-left me-1"></i> กลับหน้ารายชื่อ
            </a>
        </div>

        <div class="card">
            <div class="card-body p-4">
            <form action="update_staff.php" method="POST">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="return_to" value="<?php echo $return_to; ?>">
                <input type="hidden" name="old_cid" value="<?php echo $row['cid']; ?>">

                <div class="section-title"><i class="fas fa-id-card"></i> ข้อมูลส่วนตัวและรหัสพนักงาน</div>
                <div class="row g-2">
                <div class="col-md-2">
                        <label>รหัสเจ้าหน้าที่</label>
                        <input type="text" name="staff_id" class="form-control bg-readonly" value="<?php echo $row['staff_id']; ?>" readonly>
                    </div>
                    <div class="col-md-2">
                        <label>เลขบัตรประชาชน</label>
                        <input type="text" name="cid" class="form-control" value="<?php echo $row['cid']; ?>" required maxlength="13">
                    </div>
                    <div class="col-md-2">
                        <label>เพศ</label>
                        <select name="gender_id" class="form-select">
                            <?php 
                            $res_gender = mysqli_query($conn, "SELECT * FROM ref_gender");
                            while($g = mysqli_fetch_assoc($res_gender)) {
                                $sel = ($g['id'] == $row['gender_id']) ? "selected" : "";
                                echo "<option value='{$g['id']}' $sel>{$g['name']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    
                    <div class="col-md-2">
                        <label>วันเดือนปีเกิด</label>
                        <input type="date" name="birthday" class="form-control" value="<?php echo $row['birthday']; ?>">
                    </div>
                    <div class="col-md-2">
                        <label>เลขที่ตำแหน่ง</label>
                        <input type="text" name="position_no" class="form-control" value="<?php echo $row['position_no']; ?>" placeholder="ระบุเลขที่ตำแหน่ง">
                    </div>
                    <div class="col-md-2">
                        <label>เลขใบประกอบวิชาชีพ</label>
                        <input type="text" name="license_no" class="form-control" value="<?php echo $row['license_no']; ?>" placeholder="ถ้ามี">
                    </div>
                    <div class="col-md-1">
                        <label>คำนำหน้า</label>
                        <select name="prefix_id" class="form-select" required>
                            <?php 
                            $res_p = mysqli_query($conn, "SELECT * FROM ref_prefix");
                            while($p = mysqli_fetch_assoc($res_p)) {
                                $sel = ($p['id'] == $row['prefix_id']) ? "selected" : "";
                                echo "<option value='{$p['id']}' $sel>{$p['name']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                        <div class="col-md-1">
                        <label>คำนำหน้านาม</label>
                        <select name="prefix_academic_id" class="form-select">
                            <option value="">-- ไม่มี --</option>
                            <?php 
                            $res_pa = mysqli_query($conn, "SELECT * FROM ref_prefix_academic");
                            while($pa = mysqli_fetch_assoc($res_pa)) {
                                $sel = ($pa['id'] == $row['prefix_academic_id']) ? "selected" : "";
                                echo "<option value='{$pa['id']}' $sel>{$pa['name']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label>ชื่อ (ไม่ต้องมีคำนำหน้า)</label>
                        <input type="text" name="fname" class="form-control" value="<?php echo $row['fname']; ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label>นามสกุล</label>
                        <input type="text" name="lname" class="form-control" value="<?php echo $row['lname']; ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label>การศึกษาสูงสุด</label>
                        <select name="ed_id" class="form-select">
                            <option value="">-- เลือกการศึกษา --</option>
                            <?php 
                            $res_ed = mysqli_query($conn, "SELECT * FROM ref_education ORDER BY ed_id ASC");
                            while($ed = mysqli_fetch_assoc($res_ed)) {
                                $sel = ($ed['ed_id'] == $row['ed_id']) ? "selected" : "";
                                echo "<option value='{$ed['ed_id']}' $sel>{$ed['ed_name']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                  

                   
                </div>

                <div class="section-title"><i class="fas fa-hospital-user"></i> สังกัดและตำแหน่งงาน</div>
<div class="row g-2 align-items-end"> <div class="col-md-4">
        <label>ประเภทบุคลากร</label>
        <select name="type_id" class="form-select">
            <?php 
            $res_type = mysqli_query($conn, "SELECT * FROM ref_type");
            while($t = mysqli_fetch_assoc($res_type)) {
                $sel = ($t['id'] == $row['type_id']) ? "selected" : "";
                echo "<option value='{$t['id']}' $sel>{$t['name']}</option>";
            }
            ?>
        </select>
    </div>
    <div class="col-md-4">
        <label>ตำแหน่งหลัก</label>
        <select name="position_id" class="form-select">
            <?php 
            $res_pos = mysqli_query($conn, "SELECT * FROM ref_position");
            while($pos = mysqli_fetch_assoc($res_pos)) {
                $sel = ($pos['id'] == $row['position_id']) ? "selected" : "";
                echo "<option value='{$pos['id']}' $sel>{$pos['name']}</option>";
            }
            ?>
        </select>
    </div>
    <div class="col-md-4">
        <label>ตำแหน่ง Provider</label>
        <select name="provider_pos_id" class="form-select">
            <option value="">-- เลือกตำแหน่ง --</option>
            <?php 
            $res_pv = mysqli_query($conn, "SELECT * FROM ref_provider_pos");
            while($pv = mysqli_fetch_assoc($res_pv)) {
                $sel = ($pv['id'] == $row['provider_pos_id']) ? "selected" : "";
                echo "<option value='{$pv['id']}' $sel>{$pv['name']}</option>";
            }
            ?>
        </select>
    </div>
    <div class="col-md-6">
        <label>กลุ่มงาน</label>
        <select name="group_id" class="form-select">
            <?php 
            $res_g = mysqli_query($conn, "SELECT * FROM ref_group");
            while($g = mysqli_fetch_assoc($res_g)) {
                $sel = ($g['id'] == $row['group_id']) ? "selected" : "";
                echo "<option value='{$g['id']}' $sel>{$g['name']}</option>";
            }
            ?>
        </select>
    </div>
    <div class="col-md-6">
        <label>หน่วยงาน</label>
        <select name="dept_id" class="form-select">
            <?php 
            $res_d = mysqli_query($conn, "SELECT * FROM ref_dept");
            while($d = mysqli_fetch_assoc($res_d)) {
                $sel = ($d['id'] == $row['dept_id']) ? "selected" : "";
                echo "<option value='{$d['id']}' $sel>{$d['name']}</option>";
            }
            ?>
        </select>
    </div>

    <div class="col-md-2 mt-2">
        <label class="d-block">สถานะ จ <span class="text-danger">*</span></label>
        <div class="status-toggle d-flex">
            <input type="radio" name="status_s" id="sts_y" value="Y" <?php echo ($row['status_s'] == 'Y' || empty($row['status_s'])) ? 'checked' : ''; ?> required onclick="toggleStatusS()">
            <label for="sts_y" class="lab-yes" style="min-width: 70px;"><i class="fas fa-check-circle"></i> ตาม</label>
            
            <input type="radio" name="status_s" id="sts_n" value="N" <?php echo ($row['status_s'] == 'N') ? 'checked' : ''; ?> onclick="toggleStatusS()">
            <label for="sts_n" class="lab-no" style="min-width: 70px;"><i class="fas fa-times-circle"></i> ไม่ตาม</label>
        </div>
    </div>
    
    <div class="col-md-3 mt-2">
        <label>กลุ่มงานจริง (ตาม จ)</label>
        <select name="s_group_id" id="s_group_id" class="form-select">
            <option value="">-- เลือก --</option>
            <?php 
            $res_gs = mysqli_query($conn, "SELECT * FROM ref_group_s ORDER BY g_id ASC");
            while($gs = mysqli_fetch_assoc($res_gs)) {
                $sel = ($gs['g_id'] == $row['s_group_id']) ? "selected" : "";
                echo "<option value='{$gs['g_id']}' $sel>{$gs['g_name']}</option>";
            }
            ?>
        </select>
    </div>
    <div class="col-md-3 mt-2">
        <label>หน่วยงาน (ตาม จ)</label>
        <select name="s_dept_id" id="s_dept_id" class="form-select">
            <option value="">-- เลือก --</option>
            <?php 
            $res_ds = mysqli_query($conn, "SELECT * FROM ref_dept_s ORDER BY d_id ASC");
            while($ds = mysqli_fetch_assoc($res_ds)) {
                $sel = ($ds['d_id'] == $row['s_dept_id']) ? "selected" : "";
                echo "<option value='{$ds['d_id']}' $sel>{$ds['d_name']}</option>";
            }
            ?>
        </select>
    </div>
    <div class="col-md-4 mt-2">
        <label>สถานที่ปฏิบัติงาน (ตาม จ)</label>
        <input type="text" name="workplace_s" id="workplace_s" class="form-control" value="<?php echo $row['workplace_s']; ?>" placeholder="ระบุ">
    </div>
</div>

                <div class="section-title mt-4"><i class="fas fa-cog"></i> สถานะและวันที่ปฏิบัติงาน</div>
                <div class="row g-2">
                    <div class="col-md-3">
                    <label>วันเริ่มปฏิบัติงาน</label>
                        <input type="date" name="start_date" class="form-control" value="<?php echo $row['start_date']; ?>">
                    </div>
                    
                    <div class="col-md-4 text-center border-end border-start">
                    <label>สถานะการทำงาน</label>
                        <div class="status-toggle">
                            <input type="radio" name="work_status" id="work_y" value="Y" <?php echo ($row['work_status']=='Y')?'checked':''; ?> onclick="toggleWorkStatus()">
                            <label for="work_y" class="lab-yes"><i class="fas fa-check-square me-2"></i>ปฏิบัติงาน</label>
                            
                            <input type="radio" name="work_status" id="work_n" value="N" <?php echo ($row['work_status']=='N')?'checked':''; ?> onclick="toggleWorkStatus()">
                            <label for="work_n" class="lab-no"><i class="fas fa-times-circle me-2"></i>ไม่ปฏิบัติงาน</label>
                        </div>
                    </div>

                    <div class="col-md-5">
                        <div id="reason_area" class="p-2 rounded-3 border">
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label id="end_date_label">วันที่สิ้นสุด</label>
                                    <input type="date" name="end_date" id="end_date" class="form-control" value="<?php echo $row['end_date']; ?>">
                                </div>
                                <div class="col-md-6">
                                    <label id="reason_label">เหตุผล</label>
                                    <select name="leave_reason_id" id="leave_reason_id" class="form-select">
                                        <option value="">-- เลือกเหตุผล --</option>
                                        <?php 
                                        $res_re = mysqli_query($conn, "SELECT * FROM ref_leave_reason");
                                        while($re = mysqli_fetch_assoc($res_re)) {
                                            $sel = ($row['leave_reason_id'] == $re['id']) ? "selected" : "";
                                            echo "<option value='{$re['id']}' $sel>{$re['name']}</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-2">
                    <div class="col-md-3">
                    <label>สถานะ Provider</label>
                        <div class="status-toggle">
                            <input type="radio" name="provider_status" id="pro_y" value="Y" <?php echo ($row['provider_status']=='Y')?'checked':''; ?>>
                            <label for="pro_y" class="lab-yes"><i class="fas fa-id-badge me-2"></i>ยืนยันแล้ว</label>
                            
                            <input type="radio" name="provider_status" id="pro_n" value="N" <?php echo ($row['provider_status']=='N')?'checked':''; ?>>
                            <label for="pro_n" class="lab-no"><i class="fas fa-exclamation-triangle me-2"></i>ยังไม่ยืนยัน</label>
                        </div>
                    </div>
                    <div class="col-md-3">
                    <label>สถานะ eKYC</label>
                        <div class="status-toggle">
                            <input type="radio" name="ekyc_status" id="ekyc_y" value="Y" <?php echo ($row['ekyc_status']=='Y')?'checked':''; ?>>
                            <label for="ekyc_y" class="lab-yes"><i class="fas fa-fingerprint me-2"></i>ยืนยันแล้ว</label>
                            
                            <input type="radio" name="ekyc_status" id="ekyc_n" value="N" <?php echo ($row['ekyc_status']=='N')?'checked':''; ?>>
                            <label for="ekyc_n" class="lab-no"><i class="fas fa-exclamation-triangle me-2"></i>ยังไม่ยืนยัน</label>
                        </div>
                    </div>
                </div>

                <div class="text-center mt-3">
                    <button type="submit" class="btn btn-save shadow-sm me-3">
                        <i class="fas fa-save me-2"></i>บันทึกการแก้ไข
                    </button>
                    <a href="<?php echo $return_to; ?>" class="btn btn-outline-secondary px-5" style="border-radius: 30px;">ยกเลิก</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleWorkStatus() {
    const isWorking = document.getElementById('work_y').checked;
    const reasonArea = document.getElementById('reason_area');
    const endDateInput = document.getElementById('end_date');
    const reasonSelect = document.getElementById('leave_reason_id');
    const endDateLabel = document.getElementById('end_date_label');
    const reasonLabel = document.getElementById('reason_label');

    if (isWorking) {
        endDateInput.disabled = true;
        reasonSelect.disabled = true;
        reasonArea.style.opacity = "0.4";
        reasonArea.style.backgroundColor = "#f8f9fa";
        endDateLabel.style.color = "#bbb";
        reasonLabel.style.color = "#bbb";
    } else {
        endDateInput.disabled = false;
        reasonSelect.disabled = false;
        reasonArea.style.opacity = "1";
        reasonArea.style.backgroundColor = "#fff";
        endDateLabel.style.color = "#d81b60";
        reasonLabel.style.color = "#d81b60";
    }
}
document.addEventListener('DOMContentLoaded', toggleWorkStatus);
function toggleStatusS() {
    // ถ้าติ๊ก "ตาม" (sts_y) ให้ปิดช่องกรอกข้อมูล
    const isFollow = document.getElementById('sts_y').checked;
    const fields = ['s_group_id', 's_dept_id', 'workplace_s'];
    
    fields.forEach(id => {
        const field = document.getElementById(id);
        if (isFollow) {
            field.disabled = true;
            field.classList.add('bg-readonly'); // เพิ่มสีเทา
        } else {
            field.disabled = false;
            field.classList.remove('bg-readonly'); // คืนค่าสีขาว
        }
    });
}

// เรียกใช้งานตอนโหลดหน้าครั้งแรกเพื่อให้สถานะเริ่มต้นถูกต้อง
document.addEventListener('DOMContentLoaded', function() {
    toggleStatusS();
    toggleWorkStatus(); // เรียกของเดิมด้วย
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php include('footer.php'); ?>
</div>
</body>
</html>