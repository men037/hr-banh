<?php
include('auth.php');
include('config.php');
checkSuperAdmin();

header('Content-Type: application/json; charset=utf-8');

$draw   = isset($_GET['draw']) ? (int)$_GET['draw'] : 1;
$start  = isset($_GET['start']) ? max(0, (int)$_GET['start']) : 0;
$length = isset($_GET['length']) ? (int)$_GET['length'] : 10;
if ($length <= 0 || $length > 500) {
    $length = 10;
}
$search = trim($_GET['search']['value'] ?? '');

$columns = [
    0 => 'l.log_time',
    1 => 'u.full_name',
    2 => 'l.action',
    3 => 'l.target_table',
    4 => 'l.details',
    5 => 'l.target_id'
];
$orderColIdx = isset($_GET['order'][0]['column']) ? (int)$_GET['order'][0]['column'] : 0;
$orderCol = $columns[$orderColIdx] ?? 'l.id';
$orderDir = (isset($_GET['order'][0]['dir']) && strtolower($_GET['order'][0]['dir']) === 'asc') ? 'ASC' : 'DESC';
if ($orderColIdx === 0 && !isset($_GET['order'][0]['column'])) {
    $orderCol = 'l.id';
}

// นับจำนวนทั้งหมด
$resTotal = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM sys_logs");
$recordsTotal = (int)(mysqli_fetch_assoc($resTotal)['cnt'] ?? 0);

$whereSql = "";
$params = [];
$types = "";

if ($search !== '') {
    $whereSql = " WHERE (u.full_name LIKE ? OR l.action LIKE ? OR l.target_table LIKE ? OR l.details LIKE ? OR l.target_id LIKE ? OR l.log_time LIKE ?)";
    $like = "%{$search}%";
    $params = [$like, $like, $like, $like, $like, $like];
    $types = "ssssss";
}

// นับจำนวนหลังกรอง
$sqlFiltered = "SELECT COUNT(*) AS cnt FROM sys_logs l LEFT JOIN sys_users u ON l.user_id = u.id" . $whereSql;
$stmtF = mysqli_prepare($conn, $sqlFiltered);
if ($types !== "") {
    mysqli_stmt_bind_param($stmtF, $types, ...$params);
}
mysqli_stmt_execute($stmtF);
$resF = mysqli_stmt_get_result($stmtF);
$recordsFiltered = (int)(mysqli_fetch_assoc($resF)['cnt'] ?? 0);
mysqli_stmt_close($stmtF);

// ดึงข้อมูลตามหน้า
$sqlData = "SELECT l.*, u.full_name 
            FROM sys_logs l 
            LEFT JOIN sys_users u ON l.user_id = u.id"
         . $whereSql
         . " ORDER BY {$orderCol} {$orderDir}, l.id DESC LIMIT ?, ?";

$stmtD = mysqli_prepare($conn, $sqlData);
$typesD = $types . "ii";
$paramsD = array_merge($params, [$start, $length]);
mysqli_stmt_bind_param($stmtD, $typesD, ...$paramsD);
mysqli_stmt_execute($stmtD);
$resD = mysqli_stmt_get_result($stmtD);

$data = [];
while ($row = mysqli_fetch_assoc($resD)) {
    $action = $row['action'] ?? '';
    $st_class = 'bg-secondary';
    if ($action === 'ADD') $st_class = 'bg-add';
    elseif ($action === 'EDIT') $st_class = 'bg-edit';
    elseif ($action === 'DELETE') $st_class = 'bg-delete';

    $ts = strtotime($row['log_time']);
    $colTime = '<small class="text-muted d-block">' . date('d/m/Y', $ts) . '</small><strong>' . date('H:i:s', $ts) . '</strong>';
    $colUser = '<small><i class="fa fa-user-circle text-pink me-1"></i>' . htmlspecialchars($row['full_name'] ?? 'System', ENT_QUOTES, 'UTF-8') . '</small>';
    $colAction = '<span class="badge ' . $st_class . '">' . htmlspecialchars($action, ENT_QUOTES, 'UTF-8') . '</span>';
    $colTable = '<small class="text-muted">' . htmlspecialchars($row['target_table'] ?? '-', ENT_QUOTES, 'UTF-8') . '</small>';
    $colDetails = '<small class="text-muted">' . htmlspecialchars($row['details'] ?? '-', ENT_QUOTES, 'UTF-8') . '</small>';
    $colTargetId = '<small class="fw-bold">' . htmlspecialchars($row['target_id'] ?? '-', ENT_QUOTES, 'UTF-8') . '</small>';

    $data[] = [$colTime, $colUser, $colAction, $colTable, $colDetails, $colTargetId];
}
mysqli_stmt_close($stmtD);

echo json_encode([
    'draw' => $draw,
    'recordsTotal' => $recordsTotal,
    'recordsFiltered' => $recordsFiltered,
    'data' => $data
], JSON_UNESCAPED_UNICODE);
