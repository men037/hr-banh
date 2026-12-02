<?php
// ป้องกัน MySQL 8 Strict Mode (NO_ZERO_DATE) กรณีตารางมีข้อมูล '0000-00-00' ค้างอยู่
@mysqli_query($conn, "SET SESSION sql_mode = (SELECT REPLACE(REPLACE(REPLACE(@@SESSION.sql_mode, 'NO_ZERO_DATE', ''), 'NO_ZERO_IN_DATE', ''), 'STRICT_TRANS_TABLES', ''))");

// 0. ตัวกรองบนหน้า Dashboard (กลุ่มงาน / ประเภทบุคลากร)
$f_group_id = isset($_GET['group_id']) ? (int)$_GET['group_id'] : 0;
$f_type_id  = isset($_GET['type_id']) ? (int)$_GET['type_id'] : 0;

$filter_sql = "";
if ($f_group_id > 0) {
    $filter_sql .= " AND s.group_id = $f_group_id";
}
if ($f_type_id > 0) {
    $filter_sql .= " AND s.type_id = $f_type_id";
}

// ดึงรายการตัวกรอง
$groups_opt = [];
$res_gopt = mysqli_query($conn, "SELECT id, s_name, name FROM ref_group ORDER BY name ASC");
if ($res_gopt) {
    while ($g = mysqli_fetch_assoc($res_gopt)) { $groups_opt[] = $g; }
}
$types_opt = [];
$res_topt = mysqli_query($conn, "SELECT id, name FROM ref_type ORDER BY name ASC");
if ($res_topt) {
    while ($t = mysqli_fetch_assoc($res_topt)) { $types_opt[] = $t; }
}

// 1. ฟังก์ชันดึงข้อมูลกราฟ
function getChartData($conn, $table, $join_field, $label_field = 'name', $filter_sql = '') {
    $labels = []; $data = [];
    $sql = "SELECT t.$label_field as label, COUNT(s.cid) as total 
            FROM $table t 
            LEFT JOIN staff_main s ON s.$join_field = t.id AND s.work_status = 'Y' $filter_sql
            GROUP BY t.id";
    $res = mysqli_query($conn, $sql);
    while($r = mysqli_fetch_assoc($res)) {
        $labels[] = ($r['label'] != "") ? $r['label'] : "ไม่ระบุ";
        $data[] = (int)$r['total'];
    }
    return ['labels' => $labels, 'data' => $data];
}

// 2. ดึงข้อมูลสถิติภาพรวม
$res_total = mysqli_query($conn, "SELECT COUNT(cid) as total FROM staff_main s WHERE s.work_status = 'Y' $filter_sql");
$total_staff = (int)(mysqli_fetch_assoc($res_total)['total'] ?? 0);

$genderData = [0, 0];
$res_gen = mysqli_query($conn, "SELECT gender_id, COUNT(*) as total FROM staff_main s WHERE s.work_status = 'Y' $filter_sql GROUP BY gender_id");
while($rg = mysqli_fetch_assoc($res_gen)) {
    if($rg['gender_id'] == 1) $genderData[0] = (int)$rg['total'];
    if($rg['gender_id'] == 2) $genderData[1] = (int)$rg['total'];
}

// 3. ข้อมูล 7 กล่องวิชาชีพ
$pso_list = [
    'A0003' => 'เภสัชกร',
    'A0002' => 'ทันตแพทย์',
    'A0001' => 'แพทย์',
    'A0004' => 'พยาบาลวิชาชีพ',
    'A0005' => 'นักเทคนิคการแพทย์',
    'A0016' => 'แพทย์แผนไทย',
    'A0008' => 'นักกายภาพบำบัด'
];
$pso_ids_str = "'".implode("','", array_keys($pso_list))."'";
$sql_pso = "SELECT provider_pos_id, COUNT(cid) as count FROM staff_main s WHERE s.work_status = 'Y' $filter_sql AND provider_pos_id IN ($pso_ids_str) GROUP BY provider_pos_id";
$res_pso_query = mysqli_query($conn, $sql_pso);
$pso_counts = [];
while($r = mysqli_fetch_assoc($res_pso_query)) { $pso_counts[$r['provider_pos_id']] = (int)$r['count']; }

$excluded_ids = ['A0001', 'A0002', 'A0003', 'A0004', 'A0005', 'A0008', 'A0016'];
$sum_main = 0;
foreach ($excluded_ids as $id) {
    $sum_main += $pso_counts[$id] ?? 0;
}
$total_others = max(0, $total_staff - $sum_main);

// สถิติความคืบหน้า Provider ID และ eKYC
$res_auth_stat = mysqli_query($conn, "SELECT 
    SUM(CASE WHEN provider_status = 'Y' THEN 1 ELSE 0 END) as provider_yes,
    SUM(CASE WHEN ekyc_status = 'Y' THEN 1 ELSE 0 END) as ekyc_yes
    FROM staff_main s WHERE s.work_status = 'Y' $filter_sql");
$auth_stat = $res_auth_stat ? mysqli_fetch_assoc($res_auth_stat) : [];
$provider_yes = (int)($auth_stat['provider_yes'] ?? 0);
$ekyc_yes = (int)($auth_stat['ekyc_yes'] ?? 0);
$provider_pct = ($total_staff > 0) ? round(($provider_yes * 100) / $total_staff, 1) : 0;
$ekyc_pct = ($total_staff > 0) ? round(($ekyc_yes * 100) / $total_staff, 1) : 0;

// บุคลากรที่จะครบเกษียณอายุ 60 ปี ในปีงบประมาณปัจจุบัน (1 ต.ค. - 30 ก.ย.)
$fy_ad = (date('n') >= 10) ? ((int)date('Y') + 1) : (int)date('Y');
$fy_be = $fy_ad + 543;
$retire_start = ($fy_ad - 61) . '-10-01';
$retire_end   = ($fy_ad - 60) . '-09-30';
$sql_retire = "SELECT s.cid, s.staff_id, f.name as prefix, s.fname, s.lname, s.birthday,
                      pos.name as posname, g.s_name as gname
               FROM staff_main s
               LEFT JOIN ref_prefix f ON s.prefix_id = f.id
               LEFT JOIN ref_position pos ON s.position_id = pos.id
               LEFT JOIN ref_group g ON s.group_id = g.id
               WHERE s.work_status = 'Y' $filter_sql
                 AND s.birthday IS NOT NULL
                 AND CAST(s.birthday AS CHAR) >= '1900-01-01'
                 AND CAST(s.birthday AS CHAR) BETWEEN '$retire_start' AND '$retire_end'
               ORDER BY s.birthday ASC";
$res_retire = mysqli_query($conn, $sql_retire);
$retire_list = [];
if ($res_retire) {
    while ($rr = mysqli_fetch_assoc($res_retire)) {
        $retire_list[] = $rr;
    }
}

// สรุปกำลังคนไม่ตาม จ และความครบถ้วนของข้อมูล (Data Quality)
$sql_dq = "SELECT
    SUM(CASE WHEN s.status_s = 'N' THEN 1 ELSE 0 END) as non_j_count,
    SUM(CASE WHEN s.birthday IS NULL OR CAST(s.birthday AS CHAR) < '1900-01-01' THEN 1 ELSE 0 END) as missing_bd,
    SUM(CASE WHEN s.ed_id IS NULL OR CAST(s.ed_id AS CHAR) IN ('', '0') THEN 1 ELSE 0 END) as missing_ed,
    SUM(CASE WHEN s.provider_pos_id IN ($pso_ids_str) AND (s.license_no IS NULL OR TRIM(s.license_no) = '') THEN 1 ELSE 0 END) as missing_license
    FROM staff_main s WHERE s.work_status = 'Y' $filter_sql";
$res_dq = mysqli_query($conn, $sql_dq);
$dq = $res_dq ? mysqli_fetch_assoc($res_dq) : [];
$non_j_count     = (int)($dq['non_j_count'] ?? 0);
$missing_bd      = (int)($dq['missing_bd'] ?? 0);
$missing_ed      = (int)($dq['missing_ed'] ?? 0);
$missing_license = (int)($dq['missing_license'] ?? 0);

// ช่วงอายุบุคลากร (Age Distribution)
$ageBrackets = ['< 30 ปี' => 0, '30-39 ปี' => 0, '40-49 ปี' => 0, '50-59 ปี' => 0, '60+ ปี' => 0];
$sql_age = "SELECT
    CASE
        WHEN TIMESTAMPDIFF(YEAR, s.birthday, CURDATE()) < 30 THEN '< 30 ปี'
        WHEN TIMESTAMPDIFF(YEAR, s.birthday, CURDATE()) BETWEEN 30 AND 39 THEN '30-39 ปี'
        WHEN TIMESTAMPDIFF(YEAR, s.birthday, CURDATE()) BETWEEN 40 AND 49 THEN '40-49 ปี'
        WHEN TIMESTAMPDIFF(YEAR, s.birthday, CURDATE()) BETWEEN 50 AND 59 THEN '50-59 ปี'
        ELSE '60+ ปี'
    END as bracket, COUNT(s.cid) as total
    FROM staff_main s
    WHERE s.work_status = 'Y' $filter_sql AND s.birthday IS NOT NULL AND CAST(s.birthday AS CHAR) >= '1900-01-01'
    GROUP BY bracket";
$res_age = mysqli_query($conn, $sql_age);
if ($res_age) {
    while ($ra = mysqli_fetch_assoc($res_age)) {
        if (isset($ageBrackets[$ra['bracket']])) {
            $ageBrackets[$ra['bracket']] = (int)$ra['total'];
        }
    }
}

// ช่วงอายุงาน (Years of Service)
$serviceBrackets = ['< 1 ปี' => 0, '1-5 ปี' => 0, '6-10 ปี' => 0, '11-20 ปี' => 0, '> 20 ปี' => 0];
$sql_svc = "SELECT
    CASE
        WHEN TIMESTAMPDIFF(YEAR, s.start_date, CURDATE()) < 1 THEN '< 1 ปี'
        WHEN TIMESTAMPDIFF(YEAR, s.start_date, CURDATE()) BETWEEN 1 AND 5 THEN '1-5 ปี'
        WHEN TIMESTAMPDIFF(YEAR, s.start_date, CURDATE()) BETWEEN 6 AND 10 THEN '6-10 ปี'
        WHEN TIMESTAMPDIFF(YEAR, s.start_date, CURDATE()) BETWEEN 11 AND 20 THEN '11-20 ปี'
        ELSE '> 20 ปี'
    END as bracket, COUNT(s.cid) as total
    FROM staff_main s
    WHERE s.work_status = 'Y' $filter_sql AND s.start_date IS NOT NULL AND CAST(s.start_date AS CHAR) >= '1900-01-01'
    GROUP BY bracket";
$res_svc = mysqli_query($conn, $sql_svc);
if ($res_svc) {
    while ($rs = mysqli_fetch_assoc($res_svc)) {
        if (isset($serviceBrackets[$rs['bracket']])) {
            $serviceBrackets[$rs['bracket']] = (int)$rs['total'];
        }
    }
}

// ระดับการศึกษาสูงสุด
$eduLabels = []; $eduData = [];
$sql_edu = "SELECT COALESCE(NULLIF(ed.ed_name, ''), 'ไม่ระบุ') as label, COUNT(s.cid) as total
            FROM staff_main s
            LEFT JOIN ref_education ed ON s.ed_id = ed.ed_id
            WHERE s.work_status = 'Y' $filter_sql
            GROUP BY s.ed_id
            ORDER BY total DESC";
$res_edu = mysqli_query($conn, $sql_edu);
if ($res_edu) {
    while ($re = mysqli_fetch_assoc($res_edu)) {
        $eduLabels[] = $re['label'];
        $eduData[] = (int)$re['total'];
    }
}

// สถิติการพ้นสภาพ / ย้าย / ลาออก (work_status = 'N')
$turnLabels = []; $turnData = []; $total_inactive = 0;
$sql_turn = "SELECT COALESCE(NULLIF(lr.name, ''), 'ไม่ระบุสาเหตุ') as label, COUNT(s.cid) as total
             FROM staff_main s
             LEFT JOIN ref_leave_reason lr ON s.leave_reason_id = lr.id
             WHERE s.work_status = 'N' $filter_sql
             GROUP BY s.leave_reason_id
             ORDER BY total DESC";
$res_turn = mysqli_query($conn, $sql_turn);
if ($res_turn) {
    while ($rt = mysqli_fetch_assoc($res_turn)) {
        $turnLabels[] = $rt['label'];
        $turnData[] = (int)$rt['total'];
        $total_inactive += (int)$rt['total'];
    }
}

// 4. ข้อมูลกราฟกลุ่มงานและประเภท
$groupData = getChartData($conn, 'ref_group', 'group_id', 's_name', $filter_sql);
$typeData  = getChartData($conn, 'ref_type', 'type_id', 'name', $filter_sql);

// ดึงรายชื่อประเภทบุคลากร
$type_res = mysqli_query($conn, "SELECT id, name FROM ref_type");
$types = [];
while($t = mysqli_fetch_assoc($type_res)) { $types[$t['id']] = $t['name']; }

// ดึงข้อมูลจำนวนแยกตามกลุ่มงานและประเภท
$sql_stacked = "SELECT g.s_name as group_name, s.type_id, COUNT(s.cid) as total 
                FROM ref_group g 
                LEFT JOIN staff_main s ON s.group_id = g.id AND s.work_status = 'Y' $filter_sql
                GROUP BY g.id, s.type_id";
$res_stacked = mysqli_query($conn, $sql_stacked);

$stacked_data = []; 
while($r = mysqli_fetch_assoc($res_stacked)) {
    $stacked_data[$r['group_name']][$r['type_id']] = (int)$r['total'];
}
$group_labels = array_keys($stacked_data);

$color_idx = 0;
$typeColors = ['#4bc0c0', '#ffcd56', '#ff9f40', '#9966ff', '#ff6384', '#36a2eb', '#455a64', '#81c784', '#e57373'];
$datasets_json = [];

foreach($types as $type_id => $type_name) {
    $data_percents = [];
    $real_counts = [];
    foreach($group_labels as $g_name) {
        $total_in_group = array_sum($stacked_data[$g_name]);
        $count = isset($stacked_data[$g_name][$type_id]) ? $stacked_data[$g_name][$type_id] : 0;
        $val = ($total_in_group > 0) ? round(($count * 100) / $total_in_group, 1) : 0;
        $data_percents[] = $val;
        $real_counts[] = $count;
    }

    $datasets_json[] = [
        'label' => $type_name,
        'data' => $data_percents,
        'realCount' => $real_counts,
        'backgroundColor' => $typeColors[$color_idx % 9],
        'borderRadius' => 5
    ];
    $color_idx++;
}
?>

<style>
    .hero-stat-card {
        background: linear-gradient(135deg, var(--hr-primary) 0%, var(--hr-primary-light) 100%);
        color: #ffffff;
        border-radius: var(--hr-radius);
        padding: 22px 24px;
        box-shadow: 0 10px 28px rgba(232, 74, 118, 0.25);
        position: relative;
        overflow: hidden;
    }
    .hero-stat-card::after {
        content: "";
        position: absolute;
        right: -25px;
        top: -25px;
        width: 120px;
        height: 120px;
        background: rgba(255, 255, 255, 0.14);
        border-radius: 50%;
    }
    .kpi-mini-card {
        background: #ffffff;
        border: 1px solid var(--hr-border);
        border-radius: var(--hr-radius);
        padding: 22px 20px;
        box-shadow: var(--hr-shadow);
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .kpi-mini-icon {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
    }
    .stat-card {
        border: 1px solid var(--hr-border) !important;
        border-top: 4px solid var(--hr-primary) !important;
        border-radius: var(--hr-radius) !important;
        transition: all 0.25s ease;
        background: #fff;
        position: relative;
        padding: 22px 14px !important;
        cursor: pointer;
    }
    .stat-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--hr-shadow-hover) !important;
        border-color: var(--hr-primary-border) !important;
    }
    .stat-icon-number {
        width: 26px;
        height: 26px;
        background: var(--hr-primary-soft);
        border: 1px solid var(--hr-primary-border);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--hr-primary);
        font-weight: 700;
        font-size: 0.75rem;
        position: absolute;
        top: 12px;
        left: 12px;
    }
    .stat-img {
        width: 52px;
        height: 52px;
        object-fit: contain;
        margin-bottom: 10px;
    }
    .stat-count {
        font-size: 2rem;
        font-weight: 800;
        color: var(--hr-primary);
        line-height: 1.1;
    }
    .dq-card {
        border: 1px solid var(--hr-border);
        border-radius: 14px;
        background: #ffffff;
        padding: 16px 18px;
        box-shadow: var(--hr-shadow);
        height: 100%;
        display: flex;
        align-items: center;
        gap: 14px;
    }
    .dq-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        flex-shrink: 0;
    }
</style>

<div class="page-header d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div class="page-header-title">
        <i class="fa-solid fa-chart-pie"></i>
        <div>
            <div>ระบบวิเคราะห์ข้อมูลบุคลากร</div>
            <div class="text-muted fw-normal" style="font-size: 0.8rem;">ภาพรวมกำลังคนและสถิติรายวิชาชีพ โรงพยาบาลบ้านนา</div>
        </div>
    </div>
    <div class="d-flex gap-2">
        <a href="staff_list.php" class="btn btn-soft-pink btn-sm px-3">
            <i class="fa-solid fa-address-book me-1"></i> ดูรายชื่อทั้งหมด
        </a>
        <a href="add_staff.php" class="btn btn-hr btn-sm px-3">
            <i class="fa-solid fa-user-plus me-1"></i> เพิ่มบุคลากร
        </a>
    </div>
</div>

<!-- Dashboard Interactive Filter Bar -->
<div class="card p-3 mb-4">
    <form method="GET" action="index.php" class="row g-2 align-items-end">
        <div class="col-md-4 col-sm-6">
            <label class="form-label small fw-bold text-muted mb-1"><i class="fa-solid fa-building me-1 text-pink"></i> กรองตามกลุ่มงาน</label>
            <select name="group_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="0">-- ทุกกลุ่มงาน --</option>
                <?php foreach ($groups_opt as $g): ?>
                    <option value="<?php echo (int)$g['id']; ?>" <?php echo ($f_group_id === (int)$g['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($g['name'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4 col-sm-6">
            <label class="form-label small fw-bold text-muted mb-1"><i class="fa-solid fa-user-tag me-1 text-pink"></i> กรองตามประเภทบุคลากร</label>
            <select name="type_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="0">-- ทุกประเภทบุคลากร --</option>
                <?php foreach ($types_opt as $t): ?>
                    <option value="<?php echo (int)$t['id']; ?>" <?php echo ($f_type_id === (int)$t['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($t['name'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2 align-items-center">
            <?php if ($f_group_id > 0 || $f_type_id > 0): ?>
                <a href="index.php" class="btn btn-outline-secondary btn-sm px-3">
                    <i class="fa-solid fa-rotate-left me-1"></i> ล้างตัวกรอง
                </a>
                <span class="badge bg-light text-pink border">กำลังแสดงผลแบบกรอง</span>
            <?php else: ?>
                <span class="small text-muted"><i class="fa-solid fa-circle-info me-1"></i> เลือกกลุ่มงานหรือประเภทเพื่อดูสถิติเฉพาะส่วน</span>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Top KPI Row -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="hero-stat-card h-100 d-flex align-items-center justify-content-between">
            <div>
                <div class="opacity-75 fw-semibold" style="font-size: 0.9rem;">จำนวนบุคลากรทั้งหมด (ปกติ)</div>
                <div class="display-5 fw-bold my-1"><?php echo number_format($total_staff); ?></div>
                <div class="small opacity-75">คน ที่ปฏิบัติงานอยู่ในระบบ</div>
            </div>
            <div style="font-size: 2.6rem; opacity: 0.85;">
                <i class="fa-solid fa-users"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-sm-6">
        <div class="kpi-mini-card">
            <div>
                <div class="text-muted fw-semibold" style="font-size: 0.88rem;">บุคลากรชาย</div>
                <div class="fs-2 fw-bold text-primary my-1"><?php echo number_format($genderData[0]); ?></div>
                <div class="small text-muted">
                    <?php echo ($total_staff > 0) ? round(($genderData[0] * 100) / $total_staff, 1) : 0; ?>% ของทั้งหมด
                </div>
            </div>
            <div class="kpi-mini-icon bg-primary bg-opacity-10 text-primary">
                <i class="fa-solid fa-mars"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-sm-6">
        <div class="kpi-mini-card">
            <div>
                <div class="text-muted fw-semibold" style="font-size: 0.88rem;">บุคลากรหญิง</div>
                <div class="fs-2 fw-bold text-pink my-1"><?php echo number_format($genderData[1]); ?></div>
                <div class="small text-muted">
                    <?php echo ($total_staff > 0) ? round(($genderData[1] * 100) / $total_staff, 1) : 0; ?>% ของทั้งหมด
                </div>
            </div>
            <div class="kpi-mini-icon" style="background: var(--hr-primary-soft); color: var(--hr-primary);">
                <i class="fa-solid fa-venus"></i>
            </div>
        </div>
    </div>
</div>

<!-- Non-J & Data Quality Check Strip -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <a href="staff_list2.php" class="text-decoration-none">
            <div class="dq-card">
                <div class="dq-icon bg-warning bg-opacity-10 text-warning">
                    <i class="fa-solid fa-code-branch"></i>
                </div>
                <div>
                    <div class="small text-muted fw-semibold">ปฏิบัติงานไม่ตาม จ</div>
                    <div class="fs-5 fw-bold text-dark"><?php echo number_format($non_j_count); ?> <span class="small fw-normal text-muted">คน</span></div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="dq-card">
            <div class="dq-icon bg-danger bg-opacity-10 text-danger">
                <i class="fa-solid fa-cake-candles"></i>
            </div>
            <div>
                <div class="small text-muted fw-semibold">ยังไม่ระบุวันเกิด</div>
                <div class="fs-5 fw-bold text-dark"><?php echo number_format($missing_bd); ?> <span class="small fw-normal text-muted">คน</span></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="dq-card">
            <div class="dq-icon bg-info bg-opacity-10 text-info">
                <i class="fa-solid fa-graduation-cap"></i>
            </div>
            <div>
                <div class="small text-muted fw-semibold">ยังไม่ระบุการศึกษา</div>
                <div class="fs-5 fw-bold text-dark"><?php echo number_format($missing_ed); ?> <span class="small fw-normal text-muted">คน</span></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="dq-card">
            <div class="dq-icon" style="background: var(--hr-primary-soft); color: var(--hr-primary);">
                <i class="fa-solid fa-file-medical"></i>
            </div>
            <div>
                <div class="small text-muted fw-semibold">วิชาชีพขาดเลขใบประกอบฯ</div>
                <div class="fs-5 fw-bold text-dark"><?php echo number_format($missing_license); ?> <span class="small fw-normal text-muted">คน</span></div>
            </div>
        </div>
    </div>
</div>

<!-- Provider ID & eKYC Progress + Retiring Staff Alert -->
<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h6 class="fw-bold mb-0 text-secondary">
                    <i class="fa-solid fa-shield-halved me-2 text-pink"></i>ความคืบหน้ายืนยันตัวตน (MOPH)
                </h6>
                <a href="moph_api_sync.php" class="btn btn-soft-pink btn-sm py-1 px-2" style="font-size: 0.78rem;">
                    จัดการ Sync
                </a>
            </div>

            <div class="mb-4">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="fw-semibold" style="font-size: 0.9rem;">
                        <i class="fa-solid fa-id-card-clip me-1 text-primary"></i> Provider ID
                    </span>
                    <span class="small fw-bold text-primary">
                        <?php echo number_format($provider_yes); ?> / <?php echo number_format($total_staff); ?> คน (<?php echo $provider_pct; ?>%)
                    </span>
                </div>
                <div class="progress" style="height: 10px; border-radius: 99px; background-color: #eef2ff;">
                    <div class="progress-bar bg-primary" role="progressbar" style="width: <?php echo $provider_pct; ?>%; border-radius: 99px;" aria-valuenow="<?php echo $provider_pct; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>

            <div>
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="fw-semibold" style="font-size: 0.9rem;">
                        <i class="fa-solid fa-fingerprint me-1 text-success"></i> การยืนยัน eKYC
                    </span>
                    <span class="small fw-bold text-success">
                        <?php echo number_format($ekyc_yes); ?> / <?php echo number_format($total_staff); ?> คน (<?php echo $ekyc_pct; ?>%)
                    </span>
                </div>
                <div class="progress" style="height: 10px; border-radius: 99px; background-color: #ecfdf5;">
                    <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $ekyc_pct; ?>%; border-radius: 99px;" aria-valuenow="<?php echo $ekyc_pct; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card p-4 h-100">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <h6 class="fw-bold mb-0 text-secondary">
                    <i class="fa-solid fa-hourglass-half me-2 text-pink"></i>แจ้งเตือนบุคลากรครบเกษียณอายุ 60 ปี (ปีงบ <?php echo $fy_be; ?>)
                </h6>
                <span class="badge <?php echo count($retire_list) > 0 ? 'bg-warning text-dark' : 'bg-light text-muted border'; ?>">
                    จำนวน <?php echo count($retire_list); ?> คน
                </span>
            </div>

            <?php if (count($retire_list) > 0): ?>
                <div class="table-responsive" style="max-height: 170px; overflow-y: auto;">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-pink">
                            <tr>
                                <th>ชื่อ-นามสกุล</th>
                                <th>ตำแหน่ง</th>
                                <th>กลุ่มงาน</th>
                                <th class="text-center">วันเกิด</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($retire_list as $rt):
                                $bd_ts = strtotime($rt['birthday']);
                                $bd_be = date('d/m/', $bd_ts) . ((int)date('Y', $bd_ts) + 543);
                            ?>
                            <tr>
                                <td class="fw-semibold">
                                    <a href="view.php?id=<?php echo urlencode($rt['cid']); ?>" class="text-decoration-none text-dark">
                                        <?php echo htmlspecialchars(($rt['prefix'] ?? '') . $rt['fname'] . ' ' . $rt['lname']); ?>
                                    </a>
                                </td>
                                <td class="small text-muted"><?php echo htmlspecialchars($rt['posname'] ?? '-'); ?></td>
                                <td class="small text-muted"><?php echo htmlspecialchars($rt['gname'] ?? '-'); ?></td>
                                <td class="text-center small"><?php echo $bd_be; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="d-flex align-items-center justify-content-center text-muted py-4" style="font-size: 0.9rem;">
                    <i class="fa-regular fa-calendar-check me-2 text-success fs-5"></i>
                    ไม่มีบุคลากรที่ครบกำหนดเกษียณอายุในปีงบประมาณ <?php echo $fy_be; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Doughnut Charts -->
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card p-4 h-100">
            <h6 class="fw-bold mb-3 text-secondary">
                <i class="fa-solid fa-venus-mars me-2 text-pink"></i>สัดส่วนเพศ (ชาย / หญิง)
            </h6>
            <div style="height: 290px;"><canvas id="chartGender"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card p-4 h-100">
            <h6 class="fw-bold mb-3 text-secondary">
                <i class="fa-solid fa-user-tag me-2 text-pink"></i>ประเภทบุคลากร
            </h6>
            <div style="height: 290px;"><canvas id="chartType"></canvas></div>
        </div>
    </div>
</div>

<!-- Age & Years of Service -->
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card p-4 h-100">
            <h6 class="fw-bold mb-3 text-secondary">
                <i class="fa-solid fa-users-between-lines me-2 text-pink"></i>โครงสร้างช่วงอายุบุคลากร
            </h6>
            <div style="height: 280px;"><canvas id="chartAge"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card p-4 h-100">
            <h6 class="fw-bold mb-3 text-secondary">
                <i class="fa-solid fa-briefcase-clock me-2 text-pink"></i>ช่วงอายุงาน (นับจากวันเริ่มงาน)
            </h6>
            <div style="height: 280px;"><canvas id="chartService"></canvas></div>
        </div>
    </div>
</div>

<!-- Education & Turnover -->
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card p-4 h-100">
            <h6 class="fw-bold mb-3 text-secondary">
                <i class="fa-solid fa-graduation-cap me-2 text-pink"></i>ระดับการศึกษาสูงสุด
            </h6>
            <div style="height: 280px;"><canvas id="chartEducation"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0 text-secondary">
                    <i class="fa-solid fa-user-minus me-2 text-pink"></i>สถิติการพ้นสภาพ / ย้าย / ลาออก
                </h6>
                <a href="staff_list.php?show_all=1" class="badge bg-light text-dark border text-decoration-none">
                    รวม <?php echo number_format($total_inactive); ?> คน
                </a>
            </div>
            <div style="height: 280px;"><canvas id="chartTurnover"></canvas></div>
        </div>
    </div>
</div>

<!-- Profession Cards (Clickable Drill-down) -->
<div class="mb-4">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0" style="color: var(--hr-text);">
            <i class="fa-solid fa-id-card-alt me-2 text-pink"></i>จำนวนบุคลากรรายวิชาชีพ
        </h5>
        <span class="small text-muted"><i class="fa-solid fa-hand-pointer me-1"></i> คลิกที่การ์ดเพื่อดูรายชื่อ</span>
    </div>
    <?php 
    $icons = [
        'A0001' => 'https://cdn-icons-png.flaticon.com/512/3952/3952988.png', 
        'A0002' => 'https://cdn-icons-png.flaticon.com/512/14694/14694150.png', 
        'A0003' => 'https://cdn-icons-png.flaticon.com/512/13892/13892841.png', 
        'A0004' => 'https://cdn-icons-png.flaticon.com/512/5278/5278073.png', 
        'A0005' => 'https://cdn-icons-png.flaticon.com/512/3461/3461651.png', 
        'A0016' => 'https://cdn-icons-png.flaticon.com/512/2382/2382579.png',   
        'A0008' => 'https://cdn-icons-png.flaticon.com/512/3208/3208998.png' 
    ];
    $order = ['A0001', 'A0002', 'A0003', 'A0004', 'A0005', 'A0008', 'A0016'];
    ?>

    <div class="row g-3">
        <?php for($i=0; $i<7; $i++): $id = $order[$i]; $val = $pso_counts[$id] ?? 0; ?>
        <div class="col-6 col-md-4 col-xl-3">
            <a href="staff_list.php?search=<?php echo urlencode($pso_list[$id]); ?>" class="text-decoration-none d-block h-100">
                <div class="card stat-card text-center h-100">
                    <div class="stat-icon-number"><?php echo $i+1; ?></div>
                    <img src="<?php echo $icons[$id]; ?>" class="stat-img mx-auto mt-2" alt="<?php echo htmlspecialchars($pso_list[$id]); ?>">
                    <h6 class="fw-bold text-secondary mb-1" style="font-size: 0.92rem;"><?php echo $pso_list[$id]; ?></h6>
                    <div class="stat-count"><?php echo number_format($val); ?></div>
                    <p class="text-muted small mb-0">ราย</p>
                </div>
            </a>
        </div>
        <?php endfor; ?>

        <div class="col-6 col-md-4 col-xl-3">
            <a href="staff_list.php" class="text-decoration-none d-block h-100">
                <div class="card stat-card text-center h-100">
                    <div class="stat-icon-number">8</div>
                    <img src="https://cdn-icons-png.flaticon.com/512/9733/9733449.png" class="stat-img mx-auto mt-2" alt="สายสนับสนุนและอื่นๆ">
                    <h6 class="fw-bold text-secondary mb-1" style="font-size: 0.92rem;">สายสนับสนุนและอื่นๆ</h6>
                    <div class="stat-count"><?php echo number_format($total_others); ?></div>
                    <p class="text-muted small mb-0">ราย</p>
                </div>
            </a>
        </div>
    </div>
</div>

<!-- Group Charts -->
<div class="row g-4">
    <div class="col-12">
        <div class="card p-4">
            <h6 class="fw-bold mb-3 text-secondary">
                <i class="fa-solid fa-building me-2 text-pink"></i>สถิติจำนวนบุคลากรแยกตามกลุ่มงาน
            </h6>
            <div style="height: 360px;">
                <canvas id="barChartGroup"></canvas>
            </div>
        </div>
    </div>
    <div class="col-12">
        <div class="card p-4">
            <h6 class="fw-bold mb-3 text-secondary">
                <i class="fa-solid fa-layer-group me-2 text-pink"></i>สัดส่วนประเภทบุคลากร แยกตามกลุ่มงาน
            </h6>
            <div style="height: 390px;">
                <canvas id="stackedBarChart"></canvas>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0"></script>
<script>
Chart.register(ChartDataLabels);

function createPie(elementId, labels, data, colors) {
    const filteredLabels = [];
    const filteredData = [];
    const filteredColors = [];

    data.forEach((value, index) => {
        if (value > 0) { 
            filteredLabels.push(labels[index]);
            filteredData.push(value);
            filteredColors.push(colors[index % colors.length]);
        }
    });

    new Chart(document.getElementById(elementId), {
        type: 'doughnut',
        data: {
            labels: filteredLabels,
            datasets: [{
                data: filteredData,
                backgroundColor: filteredColors,
                borderWidth: 2, 
                borderColor: '#fff'
            }]
        },
        options: {
            maintainAspectRatio: false,
            cutout: '62%',
            plugins: {
                legend: { position: 'bottom', labels: { padding: 15, usePointStyle: true } },
                datalabels: { display: false },
                tooltip: {
                    callbacks: {
                        label: (context) => ` ${context.label || ''}: ${context.raw} คน`
                    }
                }
            }
        }
    });
}

function createSimpleBar(elementId, labels, data, bgColor, borderColor) {
    new Chart(document.getElementById(elementId), {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'จำนวนบุคลากร',
                data: data,
                backgroundColor: bgColor,
                borderColor: borderColor,
                borderWidth: 1,
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 } },
                x: { grid: { display: false } }
            },
            plugins: {
                legend: { display: false },
                datalabels: {
                    anchor: 'end',
                    align: 'top',
                    color: borderColor,
                    font: { weight: 'bold' },
                    formatter: (value) => value > 0 ? value : ""
                },
                tooltip: {
                    callbacks: {
                        label: (context) => ` ${context.label}: ${context.parsed.y} คน`
                    }
                }
            }
        }
    });
}

createPie('chartGender', ['ชาย', 'หญิง'], <?php echo json_encode($genderData); ?>, ['#3b82f6', '#e84a76']);
createPie('chartType', 
    <?php echo json_encode($typeData['labels']); ?>, 
    <?php echo json_encode($typeData['data']); ?>, 
    ['#4bc0c0', '#ffcd56', '#ff9f40', '#9966ff', '#e84a76', '#36a2eb', '#455a64', '#81c784', '#e57373']
);

createSimpleBar('chartAge', <?php echo json_encode(array_keys($ageBrackets)); ?>, <?php echo json_encode(array_values($ageBrackets)); ?>, 'rgba(232, 74, 118, 0.78)', '#e84a76');
createSimpleBar('chartService', <?php echo json_encode(array_keys($serviceBrackets)); ?>, <?php echo json_encode(array_values($serviceBrackets)); ?>, 'rgba(59, 130, 246, 0.78)', '#2563eb');
createPie('chartEducation', <?php echo json_encode($eduLabels); ?>, <?php echo json_encode($eduData); ?>, ['#6366f1', '#e84a76', '#10b981', '#f59e0b', '#06b6d4', '#8b5cf6', '#64748b']);
createPie('chartTurnover', <?php echo json_encode($turnLabels); ?>, <?php echo json_encode($turnData); ?>, ['#ef4444', '#f59e0b', '#64748b', '#8b5cf6', '#ec4899', '#14b8a6']);

new Chart(document.getElementById('barChartGroup'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($groupData['labels']); ?>,
        datasets: [{
            label: 'จำนวนเจ้าหน้าที่',
            data: <?php echo json_encode($groupData['data']); ?>,
            backgroundColor: 'rgba(232, 74, 118, 0.78)',
            borderColor: '#e84a76',
            borderWidth: 1,
            borderRadius: 8
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: { beginAtZero: true, ticks: { stepSize: 10 } },
            x: { grid: { display: false } }
        },
        plugins: {
            legend: { display: false },
            datalabels: {
                anchor: 'end',
                align: 'top',
                color: '#d13562',
                font: { weight: 'bold' },
                formatter: (value) => value > 0 ? value : ""
            },
            tooltip: {
                callbacks: {
                    label: (context) => ` ${context.dataset.label || ''}: ${context.parsed.y} คน`
                }
            }
        }
    }
});

const ctxStacked = document.getElementById('stackedBarChart').getContext('2d');
new Chart(ctxStacked, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($group_labels); ?>,
        datasets: <?php echo json_encode($datasets_json); ?> 
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            x: { stacked: true, grid: { display: false } },
            y: { 
                stacked: true, 
                beginAtZero: true,
                max: 100,
                ticks: { callback: (value) => value + "%" }
            }
        },
        plugins: {
            legend: { 
                position: 'bottom',
                labels: {
                    usePointStyle: true,
                    pointStyle: 'circle',
                    padding: 20,
                    font: { size: 13 },
                    filter: function(legendItem, chartData) {
                        const datasetIndex = legendItem.datasetIndex;
                        const data = chartData.datasets[datasetIndex].data;
                        return data.reduce((a, b) => a + b, 0) > 0;
                    }
                }
            },
            datalabels: {
                color: '#fff',
                font: { weight: 'bold', size: 11 },
                formatter: (value) => value > 0 ? value + "%" : ""
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        const label = context.dataset.label || '';
                        const percent = context.parsed.y;
                        const count = context.dataset.realCount ? context.dataset.realCount[context.dataIndex] : 0;
                        if (percent === 0) return null;
                        return ` ${label}: ${count} คน (${percent}%)`;
                    }
                }
            }
        }
    }
});
</script>
