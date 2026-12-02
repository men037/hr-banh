<?php
include('auth.php'); 
checkAdmin(); // ล็อคให้เฉพาะ Admin ขึ้นไปเข้าได้
include('config.php'); 

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt_sel = mysqli_prepare($conn, "SELECT * FROM sys_users WHERE id = ?");
mysqli_stmt_bind_param($stmt_sel, "i", $id);
mysqli_stmt_execute($stmt_sel);
$result = mysqli_stmt_get_result($stmt_sel);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt_sel);

if (!$user) {
    renderSwalRedirect('warning', 'ไม่พบข้อมูล', 'ไม่พบข้อมูลผู้ใช้งานที่ต้องการแก้ไข', 'user_manage.php');
}

// จัดการการบันทึกข้อมูล
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    verify_csrf('user_manage.php');
    $full_name = trim($_POST['full_name'] ?? '');
    $role = ($_SESSION['role'] === 'super_admin') ? trim($_POST['role'] ?? $user['role']) : $user['role'];
    $new_password = $_POST['new_password'] ?? '';
    $log_pass_msg = ""; // ข้อความเสริมสำหรับ Log

    if (!empty($new_password)) {
        // ถ้ามีการกรอกรหัสผ่านใหม่
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $update_sql = "UPDATE sys_users SET full_name = ?, role = ?, password = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param($stmt, "sssi", $full_name, $role, $hashed_password, $id);
        $log_pass_msg = " และรีเซ็ตรหัสผ่านใหม่";
    } else {
        // ถ้าไม่กรอกรหัสผ่าน
        $update_sql = "UPDATE sys_users SET full_name = ?, role = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param($stmt, "ssi", $full_name, $role, $id);
    }

    if (mysqli_stmt_execute($stmt)) {
        
        // ✅ --- บันทึก LOG เมื่อแก้ไขผู้ใช้งานสำเร็จ ---
        $details = "แก้ไขข้อมูลผู้ใช้งาน: " . $user['username'] . " (ชื่อ: $full_name, สิทธิ์: $role)" . $log_pass_msg;
        write_log($conn, 'EDIT', 'sys_users', $id, $details);
        // ------------------------------------------

        echo "<script>alert('แก้ไขข้อมูลสำเร็จ'); window.location.href='user_manage.php';</script>";
    } else {
        echo "เกิดข้อผิดพลาด: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แก้ไขผู้ใช้งาน - STAFF SYSTEM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/hr-theme.css">
</head>
<body>

<?php include('sidebar.php'); ?>

<div class="main-content">
    <div class="page-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="page-header-title">
            <i class="fa-solid fa-user-gear"></i>
            <div>
                <div>แก้ไขข้อมูลผู้ใช้งาน</div>
                <div class="text-muted fw-normal" style="font-size: 0.8rem;">ปรับปรุงชื่อ สิทธิ์การใช้งาน และรหัสผ่าน</div>
            </div>
        </div>
        <a href="user_manage.php" class="btn btn-soft-pink btn-sm px-3">
            <i class="fa-solid fa-arrow-left me-1"></i> ย้อนกลับ
        </a>
    </div>

    <div class="container-fluid px-0 content-body">
        <div class="row justify-content-center">
            <div class="col-lg-6 col-md-8">
                <div class="card p-4">
                <h5 class="fw-bold mb-4 text-pink text-center">⚙️ แก้ไขข้อมูลผู้ใช้งาน</h5>
                <form method="POST">
                    <?php echo csrf_field(); ?>
                    <div class="mb-3">
                        <label class="form-label">Username (ไม่สามารถแก้ไขได้)</label>
                        <input type="text" class="form-control bg-light" value="<?php echo e($user['username']); ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">ชื่อ-นามสกุลจริง</label>
                        <input type="text" name="full_name" class="form-control" value="<?php echo e($user['full_name']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">ระดับสิทธิ์ (Role)</label>
                        <select name="role" class="form-select" <?php echo ($_SESSION['role'] !== 'super_admin') ? 'disabled' : ''; ?>>
                            <option value="user" <?php echo ($user['role'] == 'user') ? 'selected' : ''; ?>>User (ทั่วไป)</option>
                            <option value="admin" <?php echo ($user['role'] == 'admin') ? 'selected' : ''; ?>>Admin (ผู้ดูแลระบบ)</option>
                            <option value="super_admin" <?php echo ($user['role'] == 'super_admin') ? 'selected' : ''; ?>>Super Admin (สิทธิ์สูงสุด)</option>
                        </select>
                        <?php if($_SESSION['role'] !== 'super_admin'): ?>
                            <input type="hidden" name="role" value="<?php echo $user['role']; ?>">
                        <?php endif; ?>
                    </div>
                    
                    <hr>
                    <div class="mb-3">
                        <label class="form-label text-danger">เปลี่ยนรหัสผ่านใหม่ (ปล่อยว่างหากไม่ต้องการเปลี่ยน)</label>
                        <input type="password" name="new_password" class="form-control" placeholder="ระบุรหัสผ่านใหม่ที่นี่">
                    </div>
                    
                    <div class="d-grid gap-2 mt-4">
                        <button type="submit" class="btn btn-hr fw-bold shadow-sm">
                            <i class="fa-solid fa-floppy-disk me-1"></i> บันทึกการแก้ไข
                        </button>
                        <a href="user_manage.php" class="btn btn-outline-secondary">ยกเลิก</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    </div>
    <?php include('footer.php'); ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>