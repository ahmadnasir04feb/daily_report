<?php
require_once 'config.php';

$message = '';

// 1. Proses Simpan Data saat Form di-Submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type']) && $_POST['action_type'] === 'add_report') {
    $tag_number       = $_POST['tag_number'];
    $report_date      = $_POST['report_date'];
    $item_type        = $_POST['item_type'];
    $no_work_order    = $_POST['no_work_order'];
    $work_description = $_POST['work_description'];
    $check_by         = $_POST['check_by'];
    $status           = $_POST['status'];
    $is_breakdown     = $_POST['is_breakdown'];
    $duration_hours   = $_POST['duration_hours'];

    $stmt = $conn->prepare("INSERT INTO daily_reports (tag_number, report_date, item_type, no_work_order, work_description, check_by, status, is_breakdown, duration_hours) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssssd", $tag_number, $report_date, $item_type, $no_work_order, $work_description, $check_by, $status, $is_breakdown, $duration_hours);

    if ($stmt->execute()) {
        header("Location: index.php?status=success");
        exit();
    } else {
        $message = "Gagal menyimpan data: " . $stmt->error;
    }
    $stmt->close();
}

// 2. Logika Pencarian & Filter
$filter_tag_number   = isset($_GET['f_tag_number']) ? trim($_GET['f_tag_number']) : '';
$filter_start_date   = isset($_GET['f_start_date']) ? trim($_GET['f_start_date']) : '';
$filter_end_date     = isset($_GET['f_end_date']) ? trim($_GET['f_end_date']) : '';
$filter_item_type    = isset($_GET['f_item_type']) ? trim($_GET['f_item_type']) : '';
$filter_no_wo        = isset($_GET['f_no_wo']) ? trim($_GET['f_no_wo']) : '';
$filter_description  = isset($_GET['f_description']) ? trim($_GET['f_description']) : '';
$filter_check_by     = isset($_GET['f_check_by']) ? trim($_GET['f_check_by']) : '';
$filter_status       = isset($_GET['f_status']) ? trim($_GET['f_status']) : '';
$filter_is_breakdown = isset($_GET['f_is_breakdown']) ? trim($_GET['f_is_breakdown']) : '';

// Menyusun Query dengan Kondisi Dynamic
$sql = "SELECT * FROM daily_reports WHERE 1=1";
$params = [];
$types  = "";

if ($filter_tag_number !== '') {
    $sql .= " AND tag_number LIKE ?";
    $params[] = "%" . $filter_tag_number . "%";
    $types .= "s";
}

if ($filter_start_date !== '') {
    $sql .= " AND report_date >= ?";
    $params[] = $filter_start_date;
    $types .= "s";
}

if ($filter_end_date !== '') {
    $sql .= " AND report_date <= ?";
    $params[] = $filter_end_date;
    $types .= "s";
}

if ($filter_item_type !== '') {
    $sql .= " AND item_type = ?";
    $params[] = $filter_item_type;
    $types .= "s";
}

if ($filter_no_wo !== '') {
    $sql .= " AND no_work_order LIKE ?";
    $params[] = "%" . $filter_no_wo . "%";
    $types .= "s";
}

if ($filter_description !== '') {
    $sql .= " AND work_description LIKE ?";
    $params[] = "%" . $filter_description . "%";
    $types .= "s";
}

if ($filter_check_by !== '') {
    $sql .= " AND check_by LIKE ?";
    $params[] = "%" . $filter_check_by . "%";
    $types .= "s";
}

if ($filter_status !== '') {
    $sql .= " AND status = ?";
    $params[] = $filter_status;
    $types .= "s";
}

if ($filter_is_breakdown !== '') {
    $sql .= " AND is_breakdown = ?";
    $params[] = $filter_is_breakdown;
    $types .= "s";
}

$sql .= " ORDER BY report_date DESC, created_at DESC";

// Eksekusi Prepared Statement
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$reports = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Daily Report</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container my-5">
    <h2 class="mb-4 text-center">Sistem Daily Report Pekerjaan</h2>

    <?php if (isset($_GET['status']) && $_GET['status'] == 'success'): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            Data laporan berhasil disimpan!
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($message)): ?>
        <div class="alert alert-danger" role="alert"><?= $message; ?></div>
    <?php endif; ?>

    <!-- Form Input Daily Report -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="card-title mb-0">Input Laporan Baru</h5>
        </div>
        <div class="card-body">
            <form action="index.php" method="POST">
                <input type="hidden" name="action_type" value="add_report">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Tanggal Pekerjaan</label>
                        <input type="date" name="report_date" class="form-control" value="<?= date('Y-m-d'); ?>" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold">Tag Number</label>
                        <input type="text" name="tag_number" class="form-control" placeholder="Contoh: P-101A" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold">Tipe Pekerjaan</label>
                        <select name="item_type" class="form-select" required>
                            <option value="Planning">Planning</option>
                            <option value="Unplanning">Unplanning</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold">No Work Order</label>
                        <input type="text" name="no_work_order" class="form-control" placeholder="Contoh: WO-2026-001" required>
                    </div>

                    <div class="col-md-12">
                        <label class="form-label fw-bold">Work Description</label>
                        <textarea name="work_description" class="form-control" rows="2" placeholder="Jelaskan rincian pengerjaan..." required></textarea>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold">Checkby (Nama Tim)</label>
                        <input type="text" name="check_by" class="form-control" placeholder="Contoh: Tim Mekanik A" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold">Status</label>
                        <select name="status" class="form-select" required>
                            <option value="Pending">Pending</option>
                            <option value="Progress">Progress</option>
                            <option value="Finish">Finish</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold">Kondisi Equipment</label>
                        <select name="is_breakdown" class="form-select" required>
                            <option value="Tidak">Tidak Breakdown</option>
                            <option value="Breakdown">Breakdown</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-bold">Durasi (Jam)</label>
                        <input type="number" step="0.1" min="0" name="duration_hours" class="form-control" placeholder="e.g. 2.5" required>
                    </div>
                </div>

                <div class="mt-4 text-end">
                    <button type="submit" class="btn btn-success px-4">Simpan Report</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Panel Filter & Pencarian -->
    <div class="card shadow-sm mb-4 border-secondary">
        <div class="card-header bg-secondary text-white">
            <h6 class="card-title mb-0">Filter & Cari History Data</h6>
        </div>
        <div class="card-body bg-body-tertiary">
            <form action="index.php" method="GET">
                <div class="row g-2">
                    <div class="col-md-3">
                        <label class="form-label small mb-1 fw-bold">Dari Tanggal</label>
                        <input type="date" name="f_start_date" class="form-control form-control-sm" value="<?= htmlspecialchars($filter_start_date); ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1 fw-bold">Sampai Tanggal</label>
                        <input type="date" name="f_end_date" class="form-control form-control-sm" value="<?= htmlspecialchars($filter_end_date); ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1 fw-bold">Tag Number</label>
                        <input type="text" name="f_tag_number" class="form-control form-control-sm" placeholder="Cari Tag Number..." value="<?= htmlspecialchars($filter_tag_number); ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1 fw-bold">Tipe Pekerjaan</label>
                        <select name="f_item_type" class="form-select form-select-sm">
                            <option value="">-- Semua Tipe --</option>
                            <option value="Planning" <?= $filter_item_type === 'Planning' ? 'selected' : ''; ?>>Planning</option>
                            <option value="Unplanning" <?= $filter_item_type === 'Unplanning' ? 'selected' : ''; ?>>Unplanning</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1 fw-bold">No Work Order</label>
                        <input type="text" name="f_no_wo" class="form-control form-control-sm" placeholder="Cari No WO..." value="<?= htmlspecialchars($filter_no_wo); ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1 fw-bold">Checkby (Nama Tim)</label>
                        <input type="text" name="f_check_by" class="form-control form-control-sm" placeholder="Cari Nama Tim..." value="<?= htmlspecialchars($filter_check_by); ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1 fw-bold">Status</label>
                        <select name="f_status" class="form-select form-select-sm">
                            <option value="">-- Semua --</option>
                            <option value="Pending" <?= $filter_status === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="Progress" <?= $filter_status === 'Progress' ? 'selected' : ''; ?>>Progress</option>
                            <option value="Finish" <?= $filter_status === 'Finish' ? 'selected' : ''; ?>>Finish</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1 fw-bold">Kondisi Equipment</label>
                        <select name="f_is_breakdown" class="form-select form-select-sm">
                            <option value="">-- Semua --</option>
                            <option value="Tidak" <?= $filter_is_breakdown === 'Tidak' ? 'selected' : ''; ?>>Tidak Breakdown</option>
                            <option value="Breakdown" <?= $filter_is_breakdown === 'Breakdown' ? 'selected' : ''; ?>>Breakdown</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1 fw-bold">Deskripsi Keyword</label>
                        <input type="text" name="f_description" class="form-control form-control-sm" placeholder="Kata kunci..." value="<?= htmlspecialchars($filter_description); ?>">
                    </div>
                    <div class="col-md-12 text-end mt-3">
                        <button type="submit" class="btn btn-primary btn-sm px-4">Filter Data</button>
                        <a href="index.php" class="btn btn-outline-secondary btn-sm px-3">Reset Filter</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Tampilan Data Report -->
    <div class="card shadow-sm">
        <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Riwayat Daily Report</h5>
            <small class="text-light">Menampilkan <?= $reports->num_rows; ?> data</small>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-hover table-striped align-middle">
                <thead class="table-secondary">
                    <tr>
                        <th>#</th>
                        <th>Tanggal</th>
                        <th>Tag Number</th>
                        <th>Tipe</th>
                        <th>No WO</th>
                        <th>Deskripsi</th>
                        <th>Checkby</th>
                        <th>Status</th>
                        <th>Breakdown?</th>
                        <th>Lama (Jam)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($reports && $reports->num_rows > 0): ?>
                        <?php $no = 1; while ($row = $reports->fetch_assoc()): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= date('d/m/Y', strtotime($row['report_date'])); ?></td>
                                <td><strong><?= htmlspecialchars($row['tag_number']); ?></strong></td>
                                <td>
                                    <?php if ($row['item_type'] === 'Planning'): ?>
                                        <span class="badge bg-primary"><?= htmlspecialchars($row['item_type']); ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark"><?= htmlspecialchars($row['item_type']); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($row['no_work_order']); ?></td>
                                <td><?= nl2br(htmlspecialchars($row['work_description'])); ?></td>
                                <td><?= htmlspecialchars($row['check_by']); ?></td>
                                <td>
                                    <?php if ($row['status'] === 'Finish'): ?>
                                        <span class="badge bg-success">Finish</span>
                                    <?php elseif ($row['status'] === 'Progress'): ?>
                                        <span class="badge bg-warning text-dark">Progress</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($row['is_breakdown'] === 'Breakdown'): ?>
                                        <span class="badge bg-danger">Breakdown</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-dark border">Tidak</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($row['duration_hours']); ?> Jam</td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">Data tidak ditemukan atau belum ada laporan.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>