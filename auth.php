<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- 1. ตรวจสอบการ Login และ Session Timeout ---

// ใช้ชื่อ user_id ให้เหมือนกันทั้งระบบ
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// กำหนดเวลา Timeout (30 นาที)
$timeout_duration = 1800; 

if (isset($_SESSION['last_activity'])) {
    $elapsed_time = time() - $_SESSION['last_activity'];
    
    if ($elapsed_time > $timeout_duration) {
        session_unset();
        session_destroy();
        header("Location: login.php?error=timeout");
        exit();
    }
}
$_SESSION['last_activity'] = time();


// --- 2. ฟังก์ชันแจ้งเตือน SweetAlert2, XSS/CSRF Helpers และตรวจสอบสิทธิ์ ---

if (!function_exists('e')) {
    function e($val) {
        return htmlspecialchars((string)($val ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field() {
        return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('verify_csrf')) {
    function verify_csrf($redirectUrl = 'index.php') {
        $token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';
        if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string)$token)) {
            renderSwalRedirect('error', 'คำขอไม่ถูกต้อง (CSRF)', 'เซสชันฟอร์มหมดอายุหรือไม่ถูกต้อง กรุณาลองใหม่อีกครั้ง', $redirectUrl);
        }
    }
}

if (!function_exists('renderSwalRedirect')) {
    function renderSwalRedirect($icon, $title, $text, $redirectUrl = 'index.php') {
        $iconJs = json_encode($icon);
        $titleJs = json_encode($title);
        $textJs = json_encode($text);
        $urlJs = json_encode($redirectUrl);
        echo "<!DOCTYPE html><html lang='th'><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <link href='https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap' rel='stylesheet'>
        <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
        <style>body{font-family:\"Sarabun\",sans-serif;background:#f7f5f7;margin:0;}</style></head><body>
        <script>
            Swal.fire({icon:$iconJs,title:$titleJs,text:$textJs,confirmButtonColor:'#e84a76',confirmButtonText:'ตกลง'}).then(()=>{window.location.href=$urlJs;});
        </script></body></html>";
        exit();
    }
}

if (!function_exists('checkAdmin')) {
    function checkAdmin() {
        // เช็คชื่อบทบาทให้ตรงกับ Database (admin / super_admin)
        if (!isset($_SESSION['role']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'super_admin')) {
            renderSwalRedirect('warning', 'ไม่มีสิทธิ์เข้าถึง', 'คุณไม่มีสิทธิ์เข้าถึงส่วนนี้', 'index.php');
        }
    }
}

if (!function_exists('checkSuperAdmin')) {
    function checkSuperAdmin() {
        // เช็คชื่อบทบาทให้ตรงกับ Database (super_admin)
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'super_admin') {
            renderSwalRedirect('error', 'เฉพาะ Super Admin เท่านั้น', 'สิทธิ์การใช้งานของคุณไม่เพียงพอสำหรับหน้านี้', 'index.php');
        }
    }
}

// --- 3. ฟังก์ชันบันทึก Log ระบบ ---

if (!function_exists('write_log')) {
    function write_log($conn, $action, $table, $id = null, $details = null) {
        $user_id = $_SESSION['user_id'] ?? 0;
        
        $sql = "INSERT INTO sys_logs (user_id, action, target_table, target_id, details) 
                VALUES (?, ?, ?, ?, ?)";
        
        $stmt = mysqli_prepare($conn, $sql);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "issss", $user_id, $action, $table, $id, $details);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
}
?>