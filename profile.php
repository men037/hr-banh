<?php
include('auth.php');
include('config.php');

$user_id = (int)$_SESSION['user_id'];
$swal_script = '';

// ดึงข้อมูลผู้ใช้ปัจจุบัน
$stmt = mysqli_prepare($conn, "SELECT id, username, full_name, role, password, last_login FROM sys_users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$user) {
    header("Location: logout.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('profile.php');
    $full_name = trim($_POST['full_name'] ?? '');
    $current_pw = $_POST['current_password'] ?? '';
    $new_pw = $_POST['new_password'] ?? '';
    $confirm_pw = $_POST['confirm_password'] ?? '';

    if ($full_name === '') {
        $swal_script = "Swal.fire({icon:'error', title:'ข้อมูลไม่ครบถ้วน', text:'กรุณาระบุชื่อ-นามสกุลจริง', confirmButtonColor:'#e84a76'});";
    } elseif ($new_pw !== '' || $confirm_pw !== '' || $current_pw !== '') {
        // กรณีต้องการเปลี่ยนรหัสผ่าน
        if (!password_verify($current_pw, $user['password'])) {
            $swal_script = "Swal.fire({icon:'error', title:'รหัสผ่านเดิมไม่ถูกต้อง', text:'กรุณาตรวจสอบรหัสผ่านปัจจุบันอีกครั้ง', confirmButtonColor:'#e84a76'});";
        } elseif (strlen($new_pw) < 6) {
            $swal_script = "Swal.fire({icon:'warning', title:'รหัสผ่านสั้นเกินไป', text:'รหัสผ่านใหม่ต้องมีอย่างน้อย 6 ตัวอักษร', confirmButtonColor:'#e84a76'});";
        } elseif ($new_pw !== $confirm_pw) {
            $swal_script = "Swal.fire({icon:'error', title:'รหัสผ่านไม่ตรงกัน', text:'รหัสผ่านใหม่และยืนยันรหัสผ่านไม่ตรงกัน', confirmButtonColor:'#e84a76'});";
        } else {
            $hashed = password_hash($new_pw, PASSWORD_DEFAULT);
            $up = mysqli_prepare($conn, "UPDATE sys_users SET full_name = ?, password = ? WHERE id = ?");
            mysqli_stmt_bind_param($up, "ssi", $full_name, $hashed, $user_id);
            if (mysqli_stmt_execute($up)) {
                $_SESSION['full_name'] = $full_name;
                $user['full_name'] = $full_name;
                write_log($conn, 'EDIT', 'sys_users', (string)$user_id, 'อัปเดตโปรไฟล์และเปลี่ยนรหัสผ่านด้วยตนเอง');
                $swal_script = "Swal.fire({icon:'success', title:'บันทึกสำเร็จ', text:'อัปเดตข้อมูลโปรไฟล์และรหัสผ่านเรียบร้อยแล้ว', confirmButtonColor:'#e84a76'});";
            } else {
                $swal_script = "Swal.fire({icon:'error', title:'เกิดข้อผิดพลาด', text:'ไม่สามารถบันทึกข้อมูลได้', confirmButtonColor:'#e84a76'});";
            }
            mysqli_stmt_close($up);
        }
    } else {
        // อัปเดตเฉพาะชื่อ-นามสกุล
        $up = mysqli_prepare($conn, "UPDATE sys_users SET full_name = ? WHERE id = ?");
        mysqli_stmt_bind_param($up, "si", $full_name, $user_id);
        if (mysqli_stmt_execute($up)) {
            $_SESSION['full_name'] = $full_name;
            $user['full_name'] = $full_name;
            write_log($conn, 'EDIT', 'sys_users', (string)$user_id, 'อัปเดตชื่อโปรไฟล์ด้วยตนเอง');
            $swal_script = "Swal.fire({icon:'success', title:'บันทึกสำเร็จ', text:'อัปเดตข้อมูลโปรไฟล์เรียบร้อยแล้ว', confirmButtonColor:'#e84a76'});";
        } else {
            $swal_script = "Swal.fire({icon:'error', title:'เกิดข้อผิดพลาด', text:'ไม่สามารถบันทึกข้อมูลได้', confirmButtonColor:'#e84a76'});";
        }
        mysqli_stmt_close($up);
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>โปรไฟล์ของฉัน - รพ.บ้านนา</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/hr-theme.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>

<?php include('sidebar.php'); ?>

<div class="main-content">
    <div class="container-fluid px-0 content-body">
        <div class="page-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="page-header-title">
                <i class="fa-solid fa-user-pen"></i>
                <div>
                    <div>โปรไฟล์และเปลี่ยนรหัสผ่าน</div>
                    <div class="text-muted fw-normal" style="font-size: 0.8rem;">จัดการข้อมูลบัญชีผู้ใช้งานส่วนตัวของคุณ</div>
                </div>
            </div>
            <a href="index.php" class="btn btn-soft-pink btn-sm px-3">
                <i class="fa-solid fa-arrow-left me-1"></i> กลับหน้าหลัก
            </a>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-7 col-md-9">
                <div class="card p-4">
                    <div class="d-flex align-items-center gap-3 pb-3 mb-4 border-bottom">
                        <div class="user-avatar" style="width: 56px; height: 56px; font-size: 1.5rem; border-radius: 16px;">
                            <i class="fa-solid fa-user-shield"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0"><?php echo htmlspecialchars($user['full_name']); ?></h5>
                            <div class="small text-muted">
                                Username: <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                &bull; สิทธิ์: <span class="badge bg-light text-pink border"><?php echo htmlspecialchars($user['role']); ?></span>
                            </div>
                        </div>
                    </div>

                    <form method="POST">
                        <?php echo csrf_field(); ?>
                        <div class="section-title mt-0"><i class="fa-solid fa-id-card"></i> ข้อมูลบัญชี</div>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Username</label>
                                <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($user['username']); ?>" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">ชื่อ-นามสกุลจริง <span class="text-danger">*</span></label>
                                <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                            </div>
                        </div>

                        <div class="section-title"><i class="fa-solid fa-key"></i> เปลี่ยนรหัสผ่าน (เว้นว่างไว้หากไม่ต้องการเปลี่ยน)</div>
                        <div class="row g-3 mb-4">
                            <div class="col-12">
                                <label class="form-label small fw-bold text-muted">รหัสผ่านปัจจุบัน</label>
                                <input type="password" name="current_password" class="form-control" placeholder="กรอกรหัสผ่านปัจจุบันเพื่อยืนยัน">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">รหัสผ่านใหม่ (อย่างน้อย 6 ตัวอักษร)</label>
                                <input type="password" name="new_password" class="form-control" placeholder="รหัสผ่านใหม่">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">ยืนยันรหัสผ่านใหม่</label>
                                <input type="password" name="confirm_password" class="form-control" placeholder="กรอกรหัสผ่านใหม่อีกครั้ง">
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="index.php" class="btn btn-outline-secondary px-4">ยกเลิก</a>
                            <button type="submit" class="btn btn-hr px-4">
                                <i class="fa-solid fa-floppy-disk me-1"></i> บันทึกการเปลี่ยนแปลง
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php include('footer.php'); ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php if ($swal_script !== ''): ?>
<script><?php echo $swal_script; ?></script>
<?php endif; ?>
</body>
</html>
