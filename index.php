<?php
// استدعاء ملف الاتصال بقاعدة البيانات dss_university
require_once 'db.php';

$success_msg = '';
$error_msg = '';

// تحديد الطالب المختار حالياً (من GET أو POST أو الافتراضي 1)
$selected_student_id = isset($_REQUEST['student_id']) ? (int)$_REQUEST['student_id'] : 1;
if ($selected_student_id <= 0) {
    $selected_student_id = 1;
}

try {
    // =========================================================================
    // 1. معالجة عمليات الإضافة والتعديل والحذف (CRUD Operations)
    // =========================================================================
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';

        // أ. إضافة طالب جديد
        if ($action === 'add_student') {
            $student_name = trim($_POST['student_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            if ($student_name !== '') {
                $stmt = $pdo->prepare("INSERT INTO students (name, email) VALUES (:name, :email)");
                $stmt->execute([
                    ':name'  => $student_name,
                    ':email' => ($email !== '' ? $email : null)
                ]);
                $selected_student_id = (int)$pdo->lastInsertId();
                $success_msg = "Student added successfully.";
            }
        }

        // ب. حذف طالب
        elseif ($action === 'delete_student') {
            $del_id = (int)($_POST['del_student_id'] ?? 0);
            if ($del_id > 0) {
                $pdo->prepare("DELETE FROM evaluations WHERE student_id = ?")->execute([$del_id]);
                $pdo->prepare("DELETE FROM students WHERE id = ?")->execute([$del_id]);
                if ($selected_student_id === $del_id) {
                    $selected_student_id = 1;
                }
                $success_msg = "Student and their evaluations deleted successfully.";
            }
        }

        // ج. إضافة تخصص جديد
        elseif ($action === 'add_specialization') {
            $code = trim($_POST['code'] ?? '');
            $name = trim($_POST['name'] ?? '');
            if ($code !== '' && $name !== '') {
                $stmt = $pdo->prepare("INSERT INTO specializations (code, name) VALUES (:code, :name)");
                $stmt->execute([':code' => $code, ':name' => $name]);
                $success_msg = "Specialization ($code) added successfully.";
            }
        }

        // د. حذف تخصص
        elseif ($action === 'delete_specialization') {
            $del_id = (int)($_POST['del_spec_id'] ?? 0);
            if ($del_id > 0) {
                $pdo->prepare("DELETE FROM evaluations WHERE specialization_id = ?")->execute([$del_id]);
                $pdo->prepare("DELETE FROM specializations WHERE id = ?")->execute([$del_id]);
                $success_msg = "Specialization deleted successfully.";
            }
        }

        // هـ. إضافة معيار جديد
        elseif ($action === 'add_criterion') {
            $name = trim($_POST['crit_name'] ?? '');
            $type = ($_POST['crit_type'] ?? 'max') === 'min' ? 'min' : 'max';
            $weight = (float)($_POST['crit_weight'] ?? 0);
            if ($name !== '' && $weight > 0) {
                $stmt = $pdo->prepare("INSERT INTO criteria (name, type, weight) VALUES (:name, :type, :weight)");
                $stmt->execute([':name' => $name, ':type' => $type, ':weight' => $weight]);
                $success_msg = "Criterion ($name) added successfully.";
            }
        }

        // و. تعديل أوزان وأنواع المعايير دفعة واحدة
        elseif ($action === 'update_criteria') {
            if (!empty($_POST['criteria']) && is_array($_POST['criteria'])) {
                $upd = $pdo->prepare("UPDATE criteria SET name = :name, type = :type, weight = :weight WHERE id = :id");
                foreach ($_POST['criteria'] as $cid => $cdata) {
                    $upd->execute([
                        ':name'   => trim($cdata['name']),
                        ':type'   => ($cdata['type'] === 'min') ? 'min' : 'max',
                        ':weight' => (float)$cdata['weight'],
                        ':id'     => (int)$cid
                    ]);
                }
                $success_msg = "Criteria and weights updated successfully.";
            }
        }

        // ز. حذف معيار
        elseif ($action === 'delete_criterion') {
            $del_id = (int)($_POST['del_crit_id'] ?? 0);
            if ($del_id > 0) {
                $pdo->prepare("DELETE FROM evaluations WHERE criteria_id = ?")->execute([$del_id]);
                $pdo->prepare("DELETE FROM criteria WHERE id = ?")->execute([$del_id]);
                $success_msg = "Criterion deleted successfully.";
            }
        }

        // ح. حفظ وتحديث علامات التقييم (Evaluations Matrix)
        elseif ($action === 'save_evaluations') {
            $pdo->beginTransaction();
            $checkStmt = $pdo->prepare("SELECT id FROM evaluations WHERE student_id = ? AND specialization_id = ? AND criteria_id = ? LIMIT 1");
            $updateStmt = $pdo->prepare("UPDATE evaluations SET score = ? WHERE id = ?");
            $insertStmt = $pdo->prepare("INSERT INTO evaluations (student_id, specialization_id, criteria_id, score) VALUES (?, ?, ?, ?)");

            if (!empty($_POST['scores']) && is_array($_POST['scores'])) {
                foreach ($_POST['scores'] as $spec_id => $crit_scores) {
                    foreach ($crit_scores as $crit_id => $val) {
                        $score = ($val === '' || $val === null) ? 0.0 : (float)$val;
                        $checkStmt->execute([$selected_student_id, (int)$spec_id, (int)$crit_id]);
                        $row = $checkStmt->fetch(PDO::FETCH_ASSOC);

                        if ($row) {
                            $updateStmt->execute([$score, $row['id']]);
                        } else {
                            $insertStmt->execute([$selected_student_id, (int)$spec_id, (int)$crit_id, $score]);
                        }
                    }
                }
            }
            $pdo->commit();
            $success_msg = "Student evaluations saved and final WSM ranking calculated successfully.";
        }
    }

    // =========================================================================
    // 2. جلب البيانات الحالية من قاعدة البيانات
    // =========================================================================
    $students = $pdo->query("SELECT * FROM students ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($students)) {
        $valid_ids = array_column($students, 'id');
        if (!in_array($selected_student_id, $valid_ids)) {
            $selected_student_id = (int)$students[0]['id'];
        }
    }

    $criteria = $pdo->query("SELECT * FROM criteria ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    $specializations = $pdo->query("SELECT * FROM specializations ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

    $evalStmt = $pdo->prepare("SELECT * FROM evaluations WHERE student_id = ?");
    $evalStmt->execute([$selected_student_id]);
    $raw_evals = $evalStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $error_msg = "Database Error: " . htmlspecialchars($e->getMessage());
    $students = $students ?? [];
    $criteria = $criteria ?? [];
    $specializations = $specializations ?? [];
    $raw_evals = [];
}

// =========================================================================
// 3. خوارزمية نموذج المجموع الموزون (Weighted Sum Model - WSM)
// =========================================================================
$matrix = [];            // مصفوفة القيم الخام X[spec_id][crit_id]
$normalized_matrix = []; // مصفوفة القيم المطبّعة R[spec_id][crit_id]
$ref_values = [];        // القيم المرجعية (Max للتعظيم و Min للتصغير)
$total_weights = array_sum(array_column($criteria, 'weight'));

foreach ($criteria as $c) {
    $cid = (int)$c['id'];
    $scores = [];
    foreach ($raw_evals as $ev) {
        if ((int)$ev['criteria_id'] === $cid) {
            $sid = (int)$ev['specialization_id'];
            $sc = (float)$ev['score'];
            $matrix[$sid][$cid] = $sc;
            if ($sc > 0) {
                $scores[] = $sc;
            }
        }
    }
    if ($c['type'] === 'max') {
        $ref_values[$cid] = !empty($scores) ? max($scores) : 1;
    } else {
        $ref_values[$cid] = !empty($scores) ? min($scores) : 1;
    }
}

$final_scores = [];
foreach ($specializations as $spec) {
    $sid = (int)$spec['id'];
    $total_score = 0.0;

    foreach ($criteria as $c) {
        $cid = (int)$c['id'];
        $norm_weight = ($total_weights > 0) ? ((float)$c['weight'] / $total_weights) : 0.0;
        $val = $matrix[$sid][$cid] ?? 0.0;

        // التطبيع الخطي حسب نوع المعيار
        if ($c['type'] === 'max') {
            $norm_val = ($ref_values[$cid] > 0) ? ($val / $ref_values[$cid]) : 0.0;
        } else {
            $norm_val = ($val > 0) ? ($ref_values[$cid] / $val) : 0.0;
        }

        $normalized_matrix[$sid][$cid] = round($norm_val, 4);
        $total_score += ($norm_val * $norm_weight);
    }

    $final_scores[$sid] = [
        'id'    => $sid,
        'code'  => $spec['code'],
        'name'  => $spec['name'],
        'score' => round($total_score, 4)
    ];
}

// ترتيب تنازلي حسب النتيجة النهائية
uasort($final_scores, fn($a, $b) => $b['score'] <=> $a['score']);

// كشف التخصص الأعلى وكشف حالات التعادل
$highest_score = !empty($final_scores) ? reset($final_scores)['score'] : 0;
$recommended = [];
foreach ($final_scores as $item) {
    if ($item['score'] === $highest_score && $highest_score > 0) {
        $recommended[] = $item['code'] . ' - ' . $item['name'];
    }
}
$is_tie = count($recommended) > 1;
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>University Specialization Decision Support System - WSM</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #f1f5f9;
            color: #1e293b;
        }
        .header-banner {
            background: linear-gradient(120deg, #0f172a, #1e40af);
            color: #fff;
            border-radius: 16px;
            padding: 1.8rem;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.12);
        }
        .card-custom {
            border: none;
            border-radius: 14px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
        }
        .score-input {
            width: 85px;
            text-align: center;
            font-weight: 700;
        }
        .top-rank {
            background-color: #ecfdf5 !important;
        }
    </style>
</head>
<body class="py-4">
<div class="container">

    <!-- ترويسة المشروع ومعلومات الجامعة والمقياس -->
    <div class="header-banner text-center mb-4">
        <h1 class="h3 fw-bold mb-1">University Specialization Decision Support System (WSM)</h1>
        <p class="mb-0 opacity-75">University of 8 May 1945 – Guelma — 3rd Year Licence (ISIL) — Decision Support Systems Module</p>
    </div>

    <?php if ($success_msg): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-3">
            <?= htmlspecialchars($success_msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
        <div class="alert alert-danger rounded-3"><?= $error_msg ?></div>
    <?php endif; ?>

    <!-- شريط التبويبات للتنقل السلس بين التقييم والنتائج وإدارة البيانات -->
    <ul class="nav nav-pills mb-4 bg-white p-2 rounded-3 shadow-sm" id="dssTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active fw-bold" data-bs-toggle="pill" data-bs-target="#tab-eval" type="button">
                1. Evaluation &amp; WSM Results
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-bold" data-bs-toggle="pill" data-bs-target="#tab-charts" type="button">
                2. Normalized Matrix &amp; Visual Charts
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-bold" data-bs-toggle="pill" data-bs-target="#tab-manage" type="button">
                3. Data Management (Students, Specializations, Criteria)
            </button>
        </li>
    </ul>

    <div class="tab-content">
        <!-- =================================================================== -->
        <!-- التبويب الأول: إدخال التقييمات وعرض الترتيب والتوصية               -->
        <!-- =================================================================== -->
        <div class="tab-pane fade show active" id="tab-eval">
            <div class="card card-custom p-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                    <h2 class="h5 fw-bold text-primary mb-0">Specialization Evaluation Matrix (Scale: 1 to 10)</h2>
                    <!-- اختيار الطالب -->
                    <form method="GET" class="d-flex align-items-center gap-2">
                        <label class="fw-semibold text-nowrap">Student:</label>
                        <?php if (!empty($students)): ?>
                            <select name="student_id" class="form-select form-select-sm" onchange="this.form.submit()">
                                <?php foreach ($students as $st): ?>
                                    <option value="<?= (int)$st['id'] ?>" <?= ((int)$st['id'] === $selected_student_id) ? 'selected' : '' ?>>
                                        #<?= (int)$st['id'] ?> - <?= htmlspecialchars($st['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <input type="number" name="student_id" value="<?= $selected_student_id ?>" min="1" class="form-control form-control-sm" style="width:90px;">
                            <button type="submit" class="btn btn-sm btn-outline-primary">Load</button>
                        <?php endif; ?>
                    </form>
                </div>

                <form method="POST">
                    <input type="hidden" name="action" value="save_evaluations">
                    <input type="hidden" name="student_id" value="<?= $selected_student_id ?>">
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle text-center">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-start">Specialization</th>
                                    <?php foreach ($criteria as $c): ?>
                                        <th>
                                            <div><?= htmlspecialchars($c['name']) ?></div>
                                            <span class="badge <?= $c['type'] === 'max' ? 'bg-info text-dark' : 'bg-warning text-dark' ?>">
                                                <?= $c['type'] === 'max' ? 'Maximize' : 'Minimize' ?> | Weight: <?= $c['weight'] ?>
                                            </span>
                                        </th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($specializations as $spec): $sid = (int)$spec['id']; ?>
                                    <tr>
                                        <td class="text-start fw-bold">
                                            <span class="badge bg-secondary me-1"><?= htmlspecialchars($spec['code']) ?></span>
                                            <?= htmlspecialchars($spec['name']) ?>
                                        </td>
                                        <?php foreach ($criteria as $c): $cid = (int)$c['id']; ?>
                                            <td>
                                                <input type="number" step="0.01" min="0" max="10"
                                                       name="scores[<?= $sid ?>][<?= $cid ?>]"
                                                       value="<?= htmlspecialchars((string)($matrix[$sid][$cid] ?? '')) ?>"
                                                       class="form-control score-input mx-auto" placeholder="1-10">
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-end mt-3">
                        <button type="submit" class="btn btn-primary fw-bold px-4">Save Scores &amp; Calculate WSM</button>
                    </div>
                </form>
            </div>

            <!-- جدول النتائج النهائية والتوصية -->
            <div class="card card-custom p-4">
                <h2 class="h5 fw-bold text-dark mb-3">Final WSM Ranking &amp; Recommendation</h2>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover text-center align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>Rank</th>
                                <th>Code</th>
                                <th>Specialization Name</th>
                                <th>Final WSM Score</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $rank = 1; foreach ($final_scores as $item):
                                $is_top = ($item['score'] === $highest_score && $highest_score > 0);
                            ?>
                                <tr class="<?= $is_top ? 'top-rank' : '' ?>">
                                    <td><span class="badge <?= $is_top ? 'bg-success' : 'bg-secondary' ?> fs-6"><?= $rank++ ?></span></td>
                                    <td><strong><?= htmlspecialchars($item['code']) ?></strong></td>
                                    <td class="text-start fw-semibold">
                                        <?= htmlspecialchars($item['name']) ?>
                                        <?php if ($is_top): ?>
                                            <span class="badge bg-success ms-2">Best Choice</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fw-bold fs-5 <?= $is_top ? 'text-success' : '' ?>">
                                        <?= number_format($item['score'], 4) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if (!empty($recommended)): ?>
                    <div class="alert <?= $is_tie ? 'alert-warning' : 'alert-success' ?> mt-3 mb-0">
                        <h5 class="fw-bold mb-1">
                            <?= $is_tie ? 'Notice: Tie Detected Among Top Specializations!' : 'Final Recommendation:' ?>
                        </h5>
                        <p class="mb-0">
                            Based on the criteria and assigned weights, the optimal specialization is:
                            <strong><?= htmlspecialchars(implode(' and ', $recommended)) ?></strong>
                            (Score: <strong><?= number_format($highest_score, 4) ?></strong>)
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- =================================================================== -->
        <!-- التبويب الثاني: مصفوفة التطبيع والتمثيل البياني (Charts)           -->
        <!-- =================================================================== -->
        <div class="tab-pane fade" id="tab-charts">
            <div class="card card-custom p-4 mb-4">
                <h2 class="h5 fw-bold mb-3">Normalized Decision Matrix (Linear Scale Transformation)</h2>
                <div class="table-responsive">
                    <table class="table table-bordered text-center align-middle">
                        <thead class="table-secondary">
                            <tr>
                                <th class="text-start">Specialization</th>
                                <?php foreach ($criteria as $c): ?>
                                    <th><?= htmlspecialchars($c['name']) ?> (<?= $c['type'] ?>)</th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($specializations as $spec): $sid = (int)$spec['id']; ?>
                                <tr>
                                    <td class="text-start fw-bold"><?= htmlspecialchars($spec['code']) ?> - <?= htmlspecialchars($spec['name']) ?></td>
                                    <?php foreach ($criteria as $c): $cid = (int)$c['id']; ?>
                                        <td><?= number_format($normalized_matrix[$sid][$cid] ?? 0, 4) ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-md-6">
                    <div class="card card-custom p-4 h-100">
                        <h3 class="h6 fw-bold text-center mb-3">Final WSM Score Comparison (Bar Chart)</h3>
                        <canvas id="barChart"></canvas>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card card-custom p-4 h-100">
                        <h3 class="h6 fw-bold text-center mb-3">Multi-Criteria Normalized Performance (Radar Chart)</h3>
                        <canvas id="radarChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- =================================================================== -->
        <!-- التبويب الثالث: إدارة البيانات (Students, Specializations, Criteria) -->
        <!-- =================================================================== -->
        <div class="tab-pane fade" id="tab-manage">
            <div class="row g-4">
                <!-- إدارة الطلاب -->
                <div class="col-md-6">
                    <div class="card card-custom p-4 h-100">
                        <h3 class="h6 fw-bold text-primary mb-3">Manage Students</h3>
                        <form method="POST" class="row g-2 mb-3">
                            <input type="hidden" name="action" value="add_student">
                            <div class="col-6">
                                <input type="text" name="student_name" class="form-control form-control-sm" placeholder="Student Full Name" required>
                            </div>
                            <div class="col-4">
                                <input type="email" name="email" class="form-control form-control-sm" placeholder="Email Address">
                            </div>
                            <div class="col-2">
                                <button type="submit" class="btn btn-sm btn-success w-100">Add</button>
                            </div>
                        </form>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($students as $st): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <span>#<?= (int)$st['id'] ?> — <?= htmlspecialchars($st['name']) ?></span>
                                    <form method="POST" class="m-0">
                                        <input type="hidden" name="action" value="delete_student">
                                        <input type="hidden" name="del_student_id" value="<?= (int)$st['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>

                <!-- إدارة التخصصات -->
                <div class="col-md-6">
                    <div class="card card-custom p-4 h-100">
                        <h3 class="h6 fw-bold text-primary mb-3">Manage Specializations</h3>
                        <form method="POST" class="row g-2 mb-3">
                            <input type="hidden" name="action" value="add_specialization">
                            <div class="col-3">
                                <input type="text" name="code" class="form-control form-control-sm" placeholder="Code (P5)" required>
                            </div>
                            <div class="col-7">
                                <input type="text" name="name" class="form-control form-control-sm" placeholder="Specialization Name" required>
                            </div>
                            <div class="col-2">
                                <button type="submit" class="btn btn-sm btn-success w-100">Add</button>
                            </div>
                        </form>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($specializations as $sp): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <span><strong><?= htmlspecialchars($sp['code']) ?>:</strong> <?= htmlspecialchars($sp['name']) ?></span>
                                    <form method="POST" class="m-0">
                                        <input type="hidden" name="action" value="delete_specialization">
                                        <input type="hidden" name="del_spec_id" value="<?= (int)$sp['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>

                <!-- إدارة المعايير والأوزان -->
                <div class="col-12">
                    <div class="card card-custom p-4">
                        <h3 class="h6 fw-bold text-primary mb-3">Manage Criteria &amp; Weights</h3>
                        <form method="POST" class="row g-2 mb-4">
                            <input type="hidden" name="action" value="add_criterion">
                            <div class="col-md-5">
                                <input type="text" name="crit_name" class="form-control form-control-sm" placeholder="New Criterion Name" required>
                            </div>
                            <div class="col-md-3">
                                <select name="crit_type" class="form-select form-select-sm">
                                    <option value="max">Maximize (Benefit)</option>
                                    <option value="min">Minimize (Cost)</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <input type="number" step="0.01" min="0.01" name="crit_weight" class="form-control form-control-sm" placeholder="Weight (0.20)" required>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-sm btn-success w-100">Add Criterion</button>
                            </div>
                        </form>

                        <form method="POST">
                            <input type="hidden" name="action" value="update_criteria">
                            <input type="hidden" name="del_crit_id" value="0">
                            <table class="table table-sm table-bordered align-middle text-center">
                                <thead class="table-light">
                                    <tr>
                                        <th>Criterion Name</th>
                                        <th>Optimization Type</th>
                                        <th>Weight (Current Sum: <?= number_format($total_weights, 2) ?>)</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($criteria as $c): $cid = (int)$c['id']; ?>
                                        <tr>
                                            <td><input type="text" name="criteria[<?= $cid ?>][name]" value="<?= htmlspecialchars($c['name']) ?>" class="form-control form-control-sm"></td>
                                            <td>
                                                <select name="criteria[<?= $cid ?>][type]" class="form-select form-select-sm">
                                                    <option value="max" <?= $c['type'] === 'max' ? 'selected' : '' ?>>Maximize</option>
                                                    <option value="min" <?= $c['type'] === 'min' ? 'selected' : '' ?>>Minimize</option>
                                                </select>
                                            </td>
                                            <td><input type="number" step="0.01" min="0" name="criteria[<?= $cid ?>][weight]" value="<?= $c['weight'] ?>" class="form-control form-control-sm text-center"></td>
                                            <td>
                                                <button type="submit" name="action" value="delete_criterion" onclick="this.form.del_crit_id.value=<?= $cid ?>" class="btn btn-sm btn-outline-danger">Delete</button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <button type="submit" class="btn btn-sm btn-primary fw-bold">Save Criteria Changes</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const specLabels = <?= json_encode(array_column($final_scores, 'code')) ?>;
    const specScores = <?= json_encode(array_column($final_scores, 'score')) ?>;
    const critLabels = <?= json_encode(array_column($criteria, 'name')) ?>;

    new Chart(document.getElementById('barChart'), {
        type: 'bar',
        data: {
            labels: specLabels,
            datasets: [{
                label: 'Final WSM Score',
                data: specScores,
                backgroundColor: ['#10b981', '#2563eb', '#6366f1', '#f59e0b', '#ec4899'],
                borderRadius: 8
            }]
        },
        options: { scales: { y: { beginAtZero: true, max: 1 } } }
    });

    const radarDatasets = [
        <?php
        $colors = ['rgba(16,185,129,0.25)', 'rgba(37,99,235,0.25)', 'rgba(245,158,11,0.25)', 'rgba(239,68,68,0.25)'];
        $borders = ['#10b981', '#2563eb', '#f59e0b', '#ef4444'];
        $idx = 0;
        foreach ($specializations as $sp):
            $sid = (int)$sp['id'];
            $vals = [];
            foreach ($criteria as $c) {
                $vals[] = $normalized_matrix[$sid][(int)$c['id']] ?? 0;
            }
        ?>
        {
            label: <?= json_encode($sp['code']) ?>,
            data: <?= json_encode($vals) ?>,
            backgroundColor: <?= json_encode($colors[$idx % 4]) ?>,
            borderColor: <?= json_encode($borders[$idx % 4]) ?>,
            borderWidth: 2
        },
        <?php $idx++; endforeach; ?>
    ];

    new Chart(document.getElementById('radarChart'), {
        type: 'radar',
        data: { labels: critLabels, datasets: radarDatasets },
        options: { scales: { r: { beginAtZero: true, max: 1 } } }
    });
</script>
</body>
</html>