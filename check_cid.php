<?php
include('config.php');

$cid = isset($_GET['cid']) ? trim($_GET['cid']) : '';
$response = ['exists' => false, 'name' => ''];

if ($cid !== '') {
    $stmt = mysqli_prepare($conn, "SELECT fname, lname FROM staff_main WHERE cid = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $cid);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        $response['exists'] = true;
        $response['name'] = $row['fname'] . " " . $row['lname'];
    }
    mysqli_stmt_close($stmt);
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>