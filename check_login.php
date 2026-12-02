<?php
// 1. เปิดแจ้งเตือน Error เพื่อดูว่าติดตรงไหน
ini_set('display_errors', 1);
error_reporting(E_ALL);

// 2. เริ่ม Session (ถ้ายังไม่มี)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include('config.php');

// ฟังก์ชัน Log แบบสร้างขึ้นมาเฉพาะในหน้านี้ เพื่อลดการ Include ไฟล์ซ้ำซ้อน
function write_login_log($conn, $user_id, $details) {
    $sql = "INSERT INTO sys_logs (user_id, action, target_table, target_id, details) 
            VALUES (?, 'LOGIN', 'sys_users', ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "iss", $user_id, $user_id, $details);
    mysqli_stmt_execute($stmt);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    // ค้นหา User
    $sql = "SELECT * FROM sys_users WHERE username = ? AND status = 'Y'";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if ($user && password_verify($password, $user['password'])) {
        // --- Login สำเร็จ ---
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];

        // อัปเดต Last Login
        mysqli_query($conn, "UPDATE sys_users SET last_login = NOW() WHERE id = " . $user['id']);

        // ✅ บันทึก Log โดยใช้ฟังก์ชันที่เราสร้างไว้ด้านบน
        $user_ip = $_SERVER['REMOTE_ADDR'];
        $details = "เข้าสู่ระบบสำเร็จ (IP: $user_ip)";
        write_login_log($conn, $user['id'], $details);

        // ส่งไปหน้าแรก
        header("Location: index.php");
        exit(); 

    } else {
        // Login ไม่สำเร็จ
        echo "<!DOCTYPE html><html lang='th'><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <link href='https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap' rel='stylesheet'>
        <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
        <style>body{font-family:\"Sarabun\",sans-serif;background:#f7f5f7;margin:0;}</style></head><body>
        <script>
            Swal.fire({icon:'error',title:'เข้าสู่ระบบไม่สำเร็จ',text:'ชื่อผู้ใช้งานหรือรหัสผ่านไม่ถูกต้อง',confirmButtonColor:'#e84a76',confirmButtonText:'ลองใหม่อีกครั้ง'}).then(()=>{window.location.href='login.php';});
        </script></body></html>";
        exit();
    }
}
?>