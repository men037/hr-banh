<?php
include('auth.php');
include('config.php');
checkAdmin();

header('Content-Type: application/json; charset=utf-8');

$draw       = isset($_GET['draw']) ? (int)$_GET['draw'] : 1;
$start      = isset($_GET['start']) ? max(0, (int)$_GET['start']) : 0;
$length     = isset($_GET['length']) ? (int)$_GET['length'] : 10;
if ($length <= 0 || $length > 500) {
    $length = 10;
}
$search     = trim($_GET['search']['value'] ?? '');
$show_all   = isset($_GET['show_all']) && $_GET['show_all'] == '1';
$group_name = trim($_GET['group_name'] ?? '');
$dept_name  = trim($_GET['dept_name'] ?? '');

$columns = [
    0 => 's.work_status',
    1 => 'g.name',
    2 => 's.fname',
    3 => 'pos.name',
    4 => 't.name',
    5 => 's.ekyc_status',
    6 => 's.provider_status',
    7 => 's.staff_id'
];

$orderSql = "s.group_id ASC, s.dept_id ASC, s.staff_id ASC";
if (isset($_GET['order'][0]['column'])) {
    $colIdx = (int)$_GET['order'][0]['column'];
    $dir = (isset($_GET['order'][0]['dir']) && strtolower($_GET['order'][0]['dir']) === 'desc') ? 'DESC' : 'ASC';
    if (isset($columns[$colIdx])) {
        $orderSql = $columns[$colIdx] . " " . $dir;
    }
}

$baseFrom = " FROM staff_main s
              LEFT JOIN ref_group g ON s.group_id = g.id
              LEFT JOIN ref_dept d ON s.dept_id = d.id
              LEFT JOIN ref_position pos ON s.position_id = pos.id
              LEFT JOIN ref_type t ON s.type_id = t.id
              LEFT JOIN ref_prefix f ON s.prefix_id = f.id";

// จำนวนทั้งหมดตามโหมด show_all
$totalWhere = $show_all ? "" : " WHERE s.work_status = 'Y'";
$resTotal = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM staff_main s" . $totalWhere);
$recordsTotal = (int)(mysqli_fetch_assoc($resTotal)['cnt'] ?? 0);

// เงื่อนไขกรอง
$conds = [];
$params = [];
$types = "";

if (!$show_all) {
    $conds[] = "s.work_status = 'Y'";
}
if ($group_name !== '') {
    $conds[] = "g.name = ?";
    $params[] = $group_name;
    $types .= "s";
}
if ($dept_name !== '') {
    $conds[] = "d.name = ?";
    $params[] = $dept_name;
    $types .= "s";
}
if ($search !== '') {
    $conds[] = "(CONCAT(COALESCE(f.name,''), s.fname, ' ', s.lname) LIKE ? OR g.name LIKE ? OR d.name LIKE ? OR pos.name LIKE ? OR t.name LIKE ? OR s.cid LIKE ? OR s.license_no LIKE ? OR s.staff_id LIKE ?)";
    $like = "%{$search}%";
    for ($i = 0; $i < 8; $i++) {
        $params[] = $like;
        $types .= "s";
    }
}

$whereSql = count($conds) > 0 ? (" WHERE " . implode(" AND ", $conds)) : "";

// นับจำนวนหลังกรอง
$stmtF = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt" . $baseFrom . $whereSql);
if ($types !== "") {
    mysqli_stmt_bind_param($stmtF, $types, ...$params);
}
mysqli_stmt_execute($stmtF);
$resF = mysqli_stmt_get_result($stmtF);
$recordsFiltered = (int)(mysqli_fetch_assoc($resF)['cnt'] ?? 0);
mysqli_stmt_close($stmtF);

// ดึงข้อมูล
$sqlData = "SELECT s.cid, s.staff_id, s.fname, s.lname, s.work_status, s.ekyc_status, s.provider_status, s.license_no,
                   g.name AS gname, d.name AS dname, pos.name AS posname, t.name AS tname, f.name AS prefix"
         . $baseFrom
         . $whereSql
         . " ORDER BY {$orderSql} LIMIT ?, ?";

$stmtD = mysqli_prepare($conn, $sqlData);
$typesD = $types . "ii";
$paramsD = array_merge($params, [$start, $length]);
mysqli_stmt_bind_param($stmtD, $typesD, ...$paramsD);
mysqli_stmt_execute($stmtD);
$resD = mysqli_stmt_get_result($stmtD);

$data = [];
while ($row = mysqli_fetch_assoc($resD)) {
    $st_class = ($row['work_status'] === 'Y') ? 'bg-success' : 'bg-danger';
    $st_text  = ($row['work_status'] === 'Y') ? 'ใช้งาน' : 'ไม่ใช้งาน';

    $colStatus = '<span class="badge ' . $st_class . '">' . $st_text . '</span>';
    $colDept = '<div class="d-flex flex-column">'
             . '<div class="mb-1"><i class="fa-solid fa-layer-group me-1 text-secondary" style="font-size: 0.8rem;"></i>'
             . '<span class="gname-text text-secondary" style="font-size: 0.85rem;">' . htmlspecialchars($row['gname'] ?? '-', ENT_QUOTES, 'UTF-8') . '</span></div>'
             . '<div><i class="fa-solid fa-house-medical me-1 text-info" style="font-size: 0.8rem;"></i>'
             . '<strong class="dname-text text-dark" style="font-size: 0.9rem;">' . htmlspecialchars($row['dname'] ?? '-', ENT_QUOTES, 'UTF-8') . '</strong></div>'
             . '</div>';

    $fullName = htmlspecialchars(($row['prefix'] ?? '') . $row['fname'] . ' ' . $row['lname'], ENT_QUOTES, 'UTF-8');
    $colName = '<small class="fw-bold">' . $fullName . '</small>';
    $colPos  = '<small>' . htmlspecialchars($row['posname'] ?? '-', ENT_QUOTES, 'UTF-8') . '</small>';
    $colType = '<small>' . htmlspecialchars($row['tname'] ?? '-', ENT_QUOTES, 'UTF-8') . '</small>';

    $colEkyc = ($row['ekyc_status'] === 'Y')
        ? '<i class="fa-solid fa-circle-check text-success"></i>'
        : '<i class="fa-solid fa-circle-xmark text-danger"></i>';

    $colProvider = ($row['provider_status'] === 'Y')
        ? '<i class="fa-solid fa-circle-check text-success"></i>'
        : '<i class="fa-solid fa-circle-xmark text-danger"></i>';

    $colEdit = '<a href="edit.php?id=' . urlencode($row['cid']) . '" class="btn btn-sm btn-light text-secondary border shadow-sm rounded-circle" style="width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;" title="แก้ไข"><i class="fa-solid fa-pen-to-square"></i></a>';

    $data[] = [$colStatus, $colDept, $colName, $colPos, $colType, $colEkyc, $colProvider, $colEdit];
}
mysqli_stmt_close($stmtD);

echo json_encode([
    'draw' => $draw,
    'recordsTotal' => $recordsTotal,
    'recordsFiltered' => $recordsFiltered,
    'data' => $data
], JSON_UNESCAPED_UNICODE);
