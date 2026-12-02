<?php
// ฟังก์ชันสำหรับเช็คหน้าปัจจุบันเพื่อใส่คลาส active
if (!function_exists('isActive')) {
    function isActive($filenames) {
        $current_file = basename($_SERVER['PHP_SELF']);
        if (is_array($filenames)) {
            return in_array($current_file, $filenames) ? 'active' : '';
        }
        return ($current_file == $filenames) ? 'active' : '';
    }
}

$display_name = $_SESSION['full_name'] ?? 'ผู้ใช้งานระบบ';
$display_role = $_SESSION['role'] ?? 'user';
$role_label = ($display_role === 'super_admin') ? 'Super Admin' : (($display_role === 'admin') ? 'Admin' : 'Staff');
?>

<!-- Mobile Topbar -->
<div class="mobile-topbar">
    <button type="button" class="btn btn-soft-pink btn-sm d-inline-flex align-items-center gap-2" id="sidebarToggleBtn" aria-label="เปิดเมนู">
        <i class="fa-solid fa-bars"></i>
        <span>เมนู</span>
    </button>
    <a href="index.php" class="d-flex align-items-center gap-2 text-decoration-none">
        <img src="img/logo.png" alt="Logo" style="width: 30px; height: 30px; object-fit: contain;">
        <span class="fw-bold" style="color: var(--hr-text); font-size: 0.95rem;">Staff System</span>
    </a>
    <a href="logout.php" class="btn btn-sm text-secondary" onclick="return confirm('ออกจากระบบ?')" title="ออกจากระบบ">
        <i class="fa-solid fa-right-from-bracket"></i>
    </a>
</div>

<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<aside class="sidebar" id="appSidebar">
    <a href="index.php" class="sidebar-brand text-decoration-none">
        <img src="img/logo.png" alt="Logo">
        <div class="brand-text">
            <b>Staff System</b>
            <small>โรงพยาบาลบ้านนา</small>
        </div>
    </a>

    <div class="menu-label">เมนูระบบ</div>
    <nav class="nav flex-column">
        <a href="index.php" class="nav-link <?php echo isActive('index.php'); ?>">
            <i class="fa-solid fa-chart-pie"></i> <span>ภาพรวมระบบ</span>
        </a>
    </nav>

    <div class="menu-label">ข้อมูลบุคลากร</div>
    <nav class="nav flex-column">
        <a href="add_staff.php" class="nav-link <?php echo isActive('add_staff.php'); ?>">
            <i class="fa-solid fa-user-plus"></i> <span>เพิ่มข้อมูลใหม่</span>
        </a>
        <a href="staff_list.php" class="nav-link <?php echo isActive(['staff_list.php', 'edit.php', 'view.php']); ?>">
            <i class="fa-solid fa-address-book"></i> <span>รายชื่อเจ้าหน้าที่</span>
        </a>
        <a href="staff_list2.php" class="nav-link <?php echo isActive('staff_list2.php'); ?>">
            <i class="fa-solid fa-file-invoice"></i> <span>รายชื่อเจ้าหน้าที่ (จ)</span>
        </a>
    </nav>

    <div class="menu-label">Provider</div>
    <nav class="nav flex-column">
        <a href="moph_api_sync.php" class="nav-link <?php echo isActive('moph_api_sync.php'); ?>">
            <i class="fa-solid fa-cloud-arrow-up"></i> <span>MOPH API Sync</span>
        </a>
        <a href="view_moph_retrieve.php" class="nav-link <?php echo isActive('view_moph_retrieve.php'); ?>">
            <i class="fa-solid fa-database"></i> <span>MOPH (Retrieve)</span>
        </a>
    </nav>

    <div class="menu-label">ตั้งค่า</div>
    <nav class="nav flex-column">
        <a href="profile.php" class="nav-link <?php echo isActive('profile.php'); ?>">
            <i class="fa-solid fa-user-pen"></i> <span>โปรไฟล์ / รหัสผ่าน</span>
        </a>
        <a href="user_manage.php" class="nav-link <?php echo isActive(['user_manage.php', 'edit_user.php']); ?>">
            <i class="fa-solid fa-users-gear"></i> <span>จัดการผู้ใช้งาน</span>
        </a>
        <a href="view_logs.php" class="nav-link <?php echo isActive('view_logs.php'); ?>">
            <i class="fa-solid fa-clock-rotate-left"></i> <span>ประวัติการใช้งาน</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="user-avatar">
            <i class="fa-solid fa-user-shield"></i>
        </div>
        <div class="flex-grow-1 overflow-hidden">
            <div class="text-truncate fw-bold" style="font-size: 0.85rem; color: var(--hr-text);">
                <?php echo htmlspecialchars($display_name); ?>
            </div>
            <div class="text-truncate" style="font-size: 0.72rem; color: var(--hr-primary); font-weight: 600;">
                <?php echo htmlspecialchars($role_label); ?>
            </div>
        </div>
        <a href="logout.php" class="btn btn-sm btn-light text-secondary rounded-3" onclick="return confirm('ออกจากระบบ?')" title="ออกจากระบบ">
            <i class="fa-solid fa-right-from-bracket"></i>
        </a>
    </div>
</aside>

<script>
(function() {
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    const sidebar = document.getElementById('appSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    if (toggleBtn && sidebar && backdrop) {
        const closeSidebar = () => {
            sidebar.classList.remove('show');
            backdrop.classList.remove('show');
        };
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('show');
            backdrop.classList.toggle('show');
        });
        backdrop.addEventListener('click', closeSidebar);
    }
})();
</script>
