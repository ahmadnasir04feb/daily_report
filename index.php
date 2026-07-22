<?php
require_once 'config.php';

$message = '';
$alert_type = 'danger';

// Direktori Upload Gambar
$upload_dir = 'uploads/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// ----------------------------------------------------
// 1. PROSES POST: TAMBAH, EDIT, & HAPUS DATA
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type'])) {

    // A. PROSES SIMPAN (TAMBAH LAPORAN BARU)
    if ($_POST['action_type'] === 'add_report') {
        $tag_number       = $_POST['tag_number'];
        $report_date      = $_POST['report_date'];
        $item_type        = $_POST['item_type'];
        $no_work_order    = $_POST['no_work_order'];
        $work_description = $_POST['work_description'];
        $check_by         = $_POST['check_by'];
        $status           = $_POST['status'];
        $is_breakdown     = $_POST['is_breakdown'];
        $duration_hours   = $_POST['duration_hours'];
        $image_caption    = $_POST['image_caption'];

        // Handling Upload Gambar
        $image_path = NULL;
        if (isset($_FILES['report_image']) && $_FILES['report_image']['error'] === UPLOAD_ERR_OK) {
            $file_tmp   = $_FILES['report_image']['tmp_name'];
            $file_name  = $_FILES['report_image']['name'];
            $file_ext   = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $allowed    = ['jpg', 'jpeg', 'png', 'webp'];

            if (in_array($file_ext, $allowed)) {
                $new_filename = time() . '_' . uniqid() . '.' . $file_ext;
                $target_file  = $upload_dir . $new_filename;
                if (move_uploaded_file($file_tmp, $target_file)) {
                    $image_path = $target_file;
                }
            }
        }

        $stmt = $conn->prepare("INSERT INTO daily_reports (tag_number, report_date, item_type, no_work_order, work_description, check_by, status, is_breakdown, duration_hours, image_path, image_caption) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssssdss", $tag_number, $report_date, $item_type, $no_work_order, $work_description, $check_by, $status, $is_breakdown, $duration_hours, $image_path, $image_caption);

        if ($stmt->execute()) {
            header("Location: index.php?msg=added&tab=history");
            exit();
        } else {
            $message = "Gagal menyimpan data: " . $stmt->error;
        }
        $stmt->close();
    }

    // B. PROSES UPDATE (EDIT LAPORAN)
    if ($_POST['action_type'] === 'edit_report') {
        $id               = $_POST['id'];
        $tag_number       = $_POST['tag_number'];
        $report_date      = $_POST['report_date'];
        $item_type        = $_POST['item_type'];
        $no_work_order    = $_POST['no_work_order'];
        $work_description = $_POST['work_description'];
        $check_by         = $_POST['check_by'];
        $status           = $_POST['status'];
        $is_breakdown     = $_POST['is_breakdown'];
        $duration_hours   = $_POST['duration_hours'];
        $image_caption    = $_POST['image_caption'];
        $existing_image   = $_POST['existing_image'];

        $image_path = $existing_image;

        // Opsi Hapus Gambar Lama
        if (isset($_POST['remove_image']) && $_POST['remove_image'] == '1') {
            if ($existing_image && file_exists($existing_image)) {
                unlink($existing_image);
            }
            $image_path = NULL;
        }

        // Upload Gambar Baru
        if (isset($_FILES['report_image']) && $_FILES['report_image']['error'] === UPLOAD_ERR_OK) {
            $file_tmp   = $_FILES['report_image']['tmp_name'];
            $file_name  = $_FILES['report_image']['name'];
            $file_ext   = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $allowed    = ['jpg', 'jpeg', 'png', 'webp'];

            if (in_array($file_ext, $allowed)) {
                if ($existing_image && file_exists($existing_image)) {
                    unlink($existing_image);
                }
                $new_filename = time() . '_' . uniqid() . '.' . $file_ext;
                $target_file  = $upload_dir . $new_filename;
                if (move_uploaded_file($file_tmp, $target_file)) {
                    $image_path = $target_file;
                }
            }
        }

        $stmt = $conn->prepare("UPDATE daily_reports SET tag_number=?, report_date=?, item_type=?, no_work_order=?, work_description=?, check_by=?, status=?, is_breakdown=?, duration_hours=?, image_path=?, image_caption=? WHERE id=?");
        $stmt->bind_param("ssssssssdssi", $tag_number, $report_date, $item_type, $no_work_order, $work_description, $check_by, $status, $is_breakdown, $duration_hours, $image_path, $image_caption, $id);

        if ($stmt->execute()) {
            header("Location: index.php?msg=updated&tab=history");
            exit();
        } else {
            $message = "Gagal memperbarui data: " . $stmt->error;
        }
        $stmt->close();
    }

    // C. PROSES HAPUS (DELETE LAPORAN)
    if ($_POST['action_type'] === 'delete_report') {
        $id = $_POST['id'];

        $stmt_img = $conn->prepare("SELECT image_path FROM daily_reports WHERE id=?");
        $stmt_img->bind_param("i", $id);
        $stmt_img->execute();
        $res = $stmt_img->get_result()->fetch_assoc();
        if ($res && !empty($res['image_path']) && file_exists($res['image_path'])) {
            unlink($res['image_path']);
        }
        $stmt_img->close();

        $stmt = $conn->prepare("DELETE FROM daily_reports WHERE id=?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            header("Location: index.php?msg=deleted&tab=history");
            exit();
        } else {
            $message = "Gagal menghapus data: " . $stmt->error;
        }
        $stmt->close();
    }
}

// ----------------------------------------------------
// 2. LOGIKA PENCARIAN & FILTER (LAZY LOAD)
// ----------------------------------------------------
$filter_tag_number   = isset($_GET['f_tag_number']) ? trim($_GET['f_tag_number']) : '';
$filter_start_date   = isset($_GET['f_start_date']) ? trim($_GET['f_start_date']) : '';
$filter_end_date     = isset($_GET['f_end_date']) ? trim($_GET['f_end_date']) : '';
$filter_item_type    = isset($_GET['f_item_type']) ? trim($_GET['f_item_type']) : '';
$filter_no_wo        = isset($_GET['f_no_wo']) ? trim($_GET['f_no_wo']) : '';
$filter_description  = isset($_GET['f_description']) ? trim($_GET['f_description']) : '';
$filter_check_by     = isset($_GET['f_check_by']) ? trim($_GET['f_check_by']) : '';
$filter_status       = isset($_GET['f_status']) ? trim($_GET['f_status']) : '';
$filter_is_breakdown = isset($_GET['f_is_breakdown']) ? trim($_GET['f_is_breakdown']) : '';

// Pengecekan apakah ada minimal 1 filter yang diisi oleh pengguna
$is_filtered = ($filter_tag_number !== '' || $filter_start_date !== '' || $filter_end_date !== '' || 
                $filter_item_type !== '' || $filter_no_wo !== '' || $filter_description !== '' || 
                $filter_check_by !== '' || $filter_status !== '' || $filter_is_breakdown !== '');

$reports = false;

// Query HANYA dieksekusi jika filter sedang AKTIF
if ($is_filtered) {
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

    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $reports = $stmt->get_result();
}

$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'input';
if ($is_filtered) {
    $active_tab = 'history';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Daily Report Pekerjaan</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- SheetJS untuk Export Excel -->
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
    
    <!-- html2pdf.js untuk Export PDF -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

    <!-- CSS khusus untuk Mode Print Cetak -->
    <style>
        @media print {
            body { background-color: #fff !important; }
            .no-print, .nav, .card-header, .btn, form, .modal { display: none !important; }
            .card { border: none !important; shadow: none !important; }
            .table { width: 100% !important; font-size: 11px !important; }
            .table-action-col { display: none !important; }
            .print-header { display: block !important; text-align: center; margin-bottom: 20px; }
        }
        .print-header { display: none; }
    </style>
</head>
<body class="bg-light">

<div class="container my-5">
    <h2 class="mb-4 text-center fw-bold no-print">Sistem Daily Report Pekerjaan</h2>

    <!-- Alert Notifikasi -->
    <?php if (isset($_GET['msg'])): ?>
        <?php if ($_GET['msg'] == 'added'): ?>
            <div class="alert alert-success alert-dismissible fade show no-print" role="alert">
                Data laporan baru berhasil disimpan!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif ($_GET['msg'] == 'updated'): ?>
            <div class="alert alert-info alert-dismissible fade show no-print" role="alert">
                Data laporan berhasil diperbarui!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif ($_GET['msg'] == 'deleted'): ?>
            <div class="alert alert-warning alert-dismissible fade show no-print" role="alert">
                Data laporan berhasil dihapus!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (!empty($message)): ?>
        <div class="alert alert-danger no-print" role="alert"><?= $message; ?></div>
    <?php endif; ?>

    <!-- Navigasi Utama -->
    <ul class="nav nav-pills nav-justified mb-4 shadow-sm bg-white p-2 rounded no-print" id="reportTab" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= $active_tab === 'input' ? 'active' : ''; ?> fw-bold py-2" id="input-tab" data-bs-toggle="tab" data-bs-target="#input-pane" type="button" role="tab">
                ➕ Input Laporan Baru
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= $active_tab === 'history' ? 'active' : ''; ?> fw-bold py-2" id="history-tab" data-bs-toggle="tab" data-bs-target="#history-pane" type="button" role="tab">
                📋 Filter & Riwayat Laporan <?= $is_filtered ? '<span class="badge bg-warning text-dark">Filtered</span>' : ''; ?>
            </button>
        </li>
    </ul>

    <!-- Isi Tab Content -->
    <div class="tab-content" id="reportTabContent">
        
        <!-- ==================================================== -->
        <!-- MENU 1: INPUT LAPORAN BARU                           -->
        <!-- ==================================================== -->
        <div class="tab-pane fade <?= $active_tab === 'input' ? 'show active' : ''; ?>" id="input-pane" role="tabpanel">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">Form Input Laporan Pekerjaan</h5>
                </div>
                <div class="card-body">
                    <form action="index.php" method="POST" enctype="multipart/form-data">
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
                                <textarea name="work_description" class="form-control" rows="3" placeholder="Jelaskan rincian pengerjaan..." required></textarea>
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

                            <!-- Upload Gambar & Keterangan -->
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Upload Foto Laporan (Opsional)</label>
                                <input type="file" name="report_image" class="form-control" accept="image/jpeg, image/png, image/webp">
                                <small class="text-muted">Format: JPG, JPEG, PNG, WEBP</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Keterangan Gambar (Opsional)</label>
                                <input type="text" name="image_caption" class="form-control" placeholder="Contoh: Kondisi sebelum perbaikan">
                            </div>
                        </div>
                        <div class="mt-4 text-end">
                            <button type="submit" class="btn btn-success px-4">Simpan Laporan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- ==================================================== -->
        <!-- MENU 2: FILTER & RIWAYAT LAPORAN                     -->
        <!-- ==================================================== -->
        <div class="tab-pane fade <?= $active_tab === 'history' ? 'show active' : ''; ?>" id="history-pane" role="tabpanel">
            
            <!-- SECTION 1: FILTER & PENCARIAN -->
            <div class="card shadow-sm border-0 mb-4 no-print">
                <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">🔍 Filter Data Laporan</h5>
                    <?php if ($is_filtered): ?>
                        <a href="index.php?tab=history" class="btn btn-sm btn-light text-dark">Reset Filter</a>
                    <?php endif; ?>
                </div>
                <div class="card-body bg-white">
                    <form action="index.php" method="GET">
                        <input type="hidden" name="tab" value="history">
                        <div class="row g-2">
                            <div class="col-md-2">
                                <label class="form-label fw-bold small mb-1">Dari Tanggal</label>
                                <input type="date" name="f_start_date" class="form-control form-control-sm" value="<?= htmlspecialchars($filter_start_date); ?>">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-bold small mb-1">Sampai Tanggal</label>
                                <input type="date" name="f_end_date" class="form-control form-control-sm" value="<?= htmlspecialchars($filter_end_date); ?>">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-bold small mb-1">Tag Number</label>
                                <input type="text" name="f_tag_number" class="form-control form-control-sm" placeholder="Tag Number..." value="<?= htmlspecialchars($filter_tag_number); ?>">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-bold small mb-1">Tipe</label>
                                <select name="f_item_type" class="form-select form-select-sm">
                                    <option value="">Semua Tipe</option>
                                    <option value="Planning" <?= $filter_item_type === 'Planning' ? 'selected' : ''; ?>>Planning</option>
                                    <option value="Unplanning" <?= $filter_item_type === 'Unplanning' ? 'selected' : ''; ?>>Unplanning</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-bold small mb-1">No WO</label>
                                <input type="text" name="f_no_wo" class="form-control form-control-sm" placeholder="No WO..." value="<?= htmlspecialchars($filter_no_wo); ?>">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-bold small mb-1">Checkby</label>
                                <input type="text" name="f_check_by" class="form-control form-control-sm" placeholder="Tim..." value="<?= htmlspecialchars($filter_check_by); ?>">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-bold small mb-1">Status</label>
                                <select name="f_status" class="form-select form-select-sm">
                                    <option value="">Semua Status</option>
                                    <option value="Pending" <?= $filter_status === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="Progress" <?= $filter_status === 'Progress' ? 'selected' : ''; ?>>Progress</option>
                                    <option value="Finish" <?= $filter_status === 'Finish' ? 'selected' : ''; ?>>Finish</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-bold small mb-1">Equipment</label>
                                <select name="f_is_breakdown" class="form-select form-select-sm">
                                    <option value="">Semua</option>
                                    <option value="Tidak" <?= $filter_is_breakdown === 'Tidak' ? 'selected' : ''; ?>>Tidak Breakdown</option>
                                    <option value="Breakdown" <?= $filter_is_breakdown === 'Breakdown' ? 'selected' : ''; ?>>Breakdown</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold small mb-1">Kata Kunci Deskripsi</label>
                                <input type="text" name="f_description" class="form-control form-control-sm" placeholder="Cari dalam deskripsi..." value="<?= htmlspecialchars($filter_description); ?>">
                            </div>
                            <div class="col-md-4 d-flex align-items-end gap-2">
                                <button type="submit" class="btn btn-primary btn-sm flex-fill fw-bold">🔍 Terapkan Filter</button>
                                <a href="index.php?tab=history" class="btn btn-outline-secondary btn-sm">Reset</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Header Khusus Cetakan/Print -->
            <div class="print-header">
                <h3>LAPORAN HARIAN PEKERJAAN (DAILY REPORT)</h3>
                <p>Tanggal Cetak: <?= date('d/m/Y H:i'); ?></p>
                <hr>
            </div>

            <!-- SECTION 2: TABEL RIWAYAT LAPORAN -->
            <div class="card shadow-sm border-0" id="pdfArea">
                <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="card-title mb-0">📋 Riwayat Daily Report</h5>
                    
                    <!-- Tombol Export & Print (Hanya aktif jika data ditampilkan) -->
                    <?php if ($is_filtered && $reports && $reports->num_rows > 0): ?>
                        <div class="d-flex gap-2 no-print">
                            <button onclick="exportToExcel()" class="btn btn-success btn-sm fw-bold">
                                📊 Export Excel
                            </button>
                            <button onclick="exportToPDF()" class="btn btn-danger btn-sm fw-bold">
                                📄 Export PDF
                            </button>
                            <button onclick="window.print()" class="btn btn-light btn-sm fw-bold">
                                🖨️ Print
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover table-striped align-middle mb-0" id="reportTable">
                        <thead class="table-secondary">
                            <tr>
                                <th>#</th>
                                <th class="no-print">Foto</th>
                                <th>Tanggal</th>
                                <th>Tag Number</th>
                                <th>Tipe</th>
                                <th>No WO</th>
                                <th>Deskripsi</th>
                                <th>Checkby</th>
                                <th>Status</th>
                                <th>Breakdown</th>
                                <th>Lama</th>
                                <th class="text-center table-action-col no-print">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$is_filtered): ?>
                                <!-- PESAN SAAT FILTER BELUM DIAKTIFKAN -->
                                <tr>
                                    <td colspan="12" class="text-center text-muted py-5">
                                        <div class="fs-1 mb-2">🔍</div>
                                        <h6 class="fw-bold text-secondary">Silakan gunakan form filter di atas untuk menampilkan data laporan.</h6>
                                        <p class="small text-muted mb-0">Fitur ini diaktifkan agar aplikasi tetap cepat dan ringan.</p>
                                    </td>
                                </tr>
                            <?php elseif ($reports && $reports->num_rows > 0): ?>
                                <!-- MENAMPILKAN DATA HASIL FILTER -->
                                <?php $no = 1; while ($row = $reports->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= $no++; ?></td>
                                        <!-- Thumbnail Gambar -->
                                        <td class="no-print">
                                            <?php if (!empty($row['image_path']) && file_exists($row['image_path'])): ?>
                                                <button type="button" class="btn btn-link p-0" data-bs-toggle="modal" data-bs-target="#imgModal<?= $row['id']; ?>">
                                                    <img src="<?= htmlspecialchars($row['image_path']); ?>" alt="Foto" class="rounded border" style="width: 45px; height: 45px; object-fit: cover;">
                                                </button>

                                                <!-- Modal Preview Gambar -->
                                                <div class="modal fade" id="imgModal<?= $row['id']; ?>" tabindex="-1" aria-hidden="true">
                                                    <div class="modal-dialog modal-dialog-centered">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h6 class="modal-title fw-bold">Foto Laporan - <?= htmlspecialchars($row['tag_number']); ?></h6>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <div class="modal-body text-center">
                                                                <img src="<?= htmlspecialchars($row['image_path']); ?>" class="img-fluid rounded mb-2" style="max-height: 400px;">
                                                                <?php if (!empty($row['image_caption'])): ?>
                                                                    <p class="text-muted small mb-0"><em>"<?= htmlspecialchars($row['image_caption']); ?>"</em></p>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted small">-</span>
                                            <?php endif; ?>
                                        </td>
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
                                        <td>
                                            <?= nl2br(htmlspecialchars($row['work_description'])); ?>
                                            <?php if (!empty($row['image_caption'])): ?>
                                                <div class="text-muted small mt-1">📌 <em><?= htmlspecialchars($row['image_caption']); ?></em></div>
                                            <?php endif; ?>
                                        </td>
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
                                        <td class="text-center table-action-col no-print">
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id']; ?>">
                                                    Edit
                                                </button>
                                                <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?= $row['id']; ?>">
                                                    Hapus
                                                </button>
                                            </div>
                                        </td>
                                    </tr>

                                    <!-- MODAL EDIT LAPORAN -->
                                    <div class="modal fade no-print" id="editModal<?= $row['id']; ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <form action="index.php" method="POST" enctype="multipart/form-data">
                                                    <input type="hidden" name="action_type" value="edit_report">
                                                    <input type="hidden" name="id" value="<?= $row['id']; ?>">
                                                    <input type="hidden" name="existing_image" value="<?= htmlspecialchars($row['image_path']); ?>">
                                                    
                                                    <div class="modal-header bg-warning text-dark">
                                                        <h5 class="modal-title fw-bold">Edit Daily Report (#<?= $row['id']; ?>)</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <div class="row g-3">
                                                            <div class="col-md-4">
                                                                <label class="form-label fw-bold">Tanggal Pekerjaan</label>
                                                                <input type="date" name="report_date" class="form-control" value="<?= $row['report_date']; ?>" required>
                                                            </div>
                                                            <div class="col-md-4">
                                                                <label class="form-label fw-bold">Tag Number</label>
                                                                <input type="text" name="tag_number" class="form-control" value="<?= htmlspecialchars($row['tag_number']); ?>" required>
                                                            </div>
                                                            <div class="col-md-4">
                                                                <label class="form-label fw-bold">Tipe Pekerjaan</label>
                                                                <select name="item_type" class="form-select" required>
                                                                    <option value="Planning" <?= $row['item_type'] === 'Planning' ? 'selected' : ''; ?>>Planning</option>
                                                                    <option value="Unplanning" <?= $row['item_type'] === 'Unplanning' ? 'selected' : ''; ?>>Unplanning</option>
                                                                </select>
                                                            </div>
                                                            <div class="col-md-4">
                                                                <label class="form-label fw-bold">No Work Order</label>
                                                                <input type="text" name="no_work_order" class="form-control" value="<?= htmlspecialchars($row['no_work_order']); ?>" required>
                                                            </div>
                                                            <div class="col-md-8">
                                                                <label class="form-label fw-bold">Checkby (Nama Tim)</label>
                                                                <input type="text" name="check_by" class="form-control" value="<?= htmlspecialchars($row['check_by']); ?>" required>
                                                            </div>
                                                            <div class="col-md-12">
                                                                <label class="form-label fw-bold">Work Description</label>
                                                                <textarea name="work_description" class="form-control" rows="3" required><?= htmlspecialchars($row['work_description']); ?></textarea>
                                                            </div>
                                                            <div class="col-md-4">
                                                                <label class="form-label fw-bold">Status</label>
                                                                <select name="status" class="form-select" required>
                                                                    <option value="Pending" <?= $row['status'] === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                                                    <option value="Progress" <?= $row['status'] === 'Progress' ? 'selected' : ''; ?>>Progress</option>
                                                                    <option value="Finish" <?= $row['status'] === 'Finish' ? 'selected' : ''; ?>>Finish</option>
                                                                </select>
                                                            </div>
                                                            <div class="col-md-4">
                                                                <label class="form-label fw-bold">Kondisi Equipment</label>
                                                                <select name="is_breakdown" class="form-select" required>
                                                                    <option value="Tidak" <?= $row['is_breakdown'] === 'Tidak' ? 'selected' : ''; ?>>Tidak Breakdown</option>
                                                                    <option value="Breakdown" <?= $row['is_breakdown'] === 'Breakdown' ? 'selected' : ''; ?>>Breakdown</option>
                                                                </select>
                                                            </div>
                                                            <div class="col-md-4">
                                                                <label class="form-label fw-bold">Durasi (Jam)</label>
                                                                <input type="number" step="0.1" min="0" name="duration_hours" class="form-control" value="<?= $row['duration_hours']; ?>" required>
                                                            </div>

                                                            <div class="col-md-6">
                                                                <label class="form-label fw-bold">Ganti Foto Laporan</label>
                                                                <input type="file" name="report_image" class="form-control" accept="image/jpeg, image/png, image/webp">
                                                                <?php if (!empty($row['image_path']) && file_exists($row['image_path'])): ?>
                                                                    <div class="form-check mt-2">
                                                                        <input class="form-check-input" type="checkbox" name="remove_image" value="1" id="rmImg<?= $row['id']; ?>">
                                                                        <label class="form-check-label text-danger small" for="rmImg<?= $row['id']; ?>">Hapus gambar saat ini</label>
                                                                    </div>
                                                                <?php endif; ?>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <label class="form-label fw-bold">Keterangan Gambar</label>
                                                                <input type="text" name="image_caption" class="form-control" value="<?= htmlspecialchars($row['image_caption']); ?>">
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                        <button type="submit" class="btn btn-warning fw-bold">Simpan Perubahan</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- MODAL HAPUS LAPORAN -->
                                    <div class="modal fade no-print" id="deleteModal<?= $row['id']; ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <form action="index.php" method="POST">
                                                    <input type="hidden" name="action_type" value="delete_report">
                                                    <input type="hidden" name="id" value="<?= $row['id']; ?>">
                                                    
                                                    <div class="modal-header bg-danger text-white">
                                                        <h5 class="modal-title fw-bold">Konfirmasi Hapus Data</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        Apakah Anda yakin ingin menghapus data laporan untuk Tag Number <strong><?= htmlspecialchars($row['tag_number']); ?></strong> (No WO: <?= htmlspecialchars($row['no_work_order']); ?>)?
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                        <button type="submit" class="btn btn-danger fw-bold">Ya, Hapus Data</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                <?php endwhile; ?>
                            <?php else: ?>
                                <!-- PESAN JIKA FILTER DIISI TAPI DATA TIDAK DITEMUKAN -->
                                <tr>
                                    <td colspan="12" class="text-center text-muted py-4">Data tidak ditemukan dengan kriteria filter tersebut.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

    </div>
</div>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- Script Fungsi Export Excel & PDF -->
<script>
function exportToExcel() {
    let originalTable = document.getElementById('reportTable');
    let cloneTable = originalTable.cloneNode(true);

    let rows = cloneTable.rows;
    for (let i = 0; i < rows.length; i++) {
        rows[i].deleteCell(11); // Hapus Kolom Aksi
        rows[i].deleteCell(1);  // Hapus Kolom Foto
    }

    let wb = XLSX.utils.table_to_book(cloneTable, {sheet: "Daily Report"});
    let filename = 'Daily_Report_' + new Date().toISOString().slice(0,10) + '.xlsx';
    XLSX.writeFile(wb, filename);
}

function exportToPDF() {
    let element = document.getElementById('pdfArea');
    let opt = {
        margin:       0.3,
        filename:     'Daily_Report_' + new Date().toISOString().slice(0,10) + '.pdf',
        image:        { type: 'jpeg', quality: 0.98 },
        html2canvas:  { scale: 2 },
        jsPDF:        { unit: 'in', format: 'a4', orientation: 'landscape' }
    };

    html2pdf().set(opt).from(element).save();
}
</script>

</body>
</html>