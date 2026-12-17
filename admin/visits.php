<?php
$pageTitle = 'Data Kunjungan';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
requireAdmin();

$pdo = getDB();

// Handle POST Actions (Checkout, Delete, Auto Sweeper)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'checkout' && !empty($_POST['visit_id'])) {
        $visitId = trim((string)$_POST['visit_id']);
        $stmt = $pdo->prepare("SELECT * FROM `visits` WHERE `id` = ? LIMIT 1");
        $stmt->execute([$visitId]);
        $target = $stmt->fetch();
        if ($target && $target['status'] === 'Sedang Berkunjung') {
            $dur = max(0, (int)round((time() - strtotime($target['check_in_time'])) / 60));
            $upd = $pdo->prepare("UPDATE `visits` SET `status` = 'Selesai', `check_out_time` = NOW(), `duration` = ? WHERE `id` = ?");
            $upd->execute([$dur, $visitId]);
            logActivity('Check-out', 'Admin melakukan check-out untuk ' . $target['visit_number'], currentAdminName());
            setFlash('success', 'Check-out ' . $target['guest_name'] . ' berhasil.');
        }
    } elseif ($action === 'delete' && !empty($_POST['visit_id'])) {
        $visitId = trim((string)$_POST['visit_id']);
        $stmt = $pdo->prepare("SELECT `visit_number`, `guest_photo` FROM `visits` WHERE `id` = ? LIMIT 1");
        $stmt->execute([$visitId]);
        $target = $stmt->fetch();
        if ($target) {
            if (!empty($target['guest_photo'])) {
                $photoFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $target['guest_photo']);
                if (is_file($photoFile)) {
                    @unlink($photoFile);
                }
            }
            $del = $pdo->prepare("DELETE FROM `visits` WHERE `id` = ?");
            $del->execute([$visitId]);
            logActivity('Hapus Data', 'Admin menghapus data kunjungan ' . $target['visit_number'], currentAdminName());
            setFlash('success', 'Data kunjungan berhasil dihapus.');
        }
    } elseif ($action === 'sweeper') {
        $activeRows = $pdo->query("SELECT `id`, `check_in_time` FROM `visits` WHERE `status` = 'Sedang Berkunjung'")->fetchAll();
        $count = 0;
        $upd = $pdo->prepare("UPDATE `visits` SET `status` = 'Selesai', `check_out_time` = NOW(), `duration` = ?, `auto_checked_out` = 1, `check_out_note` = 'Otomatis oleh sistem (End-of-Day Sweeper)' WHERE `id` = ?");
        foreach ($activeRows as $row) {
            $diffMins = (int)round((time() - strtotime($row['check_in_time'])) / 60);
            $dur = $diffMins > 0 ? min($diffMins, 480) : 60;
            $upd->execute([$dur, $row['id']]);
            $count++;
        }
        logActivity('Auto Check-out', "Admin menjalankan End-of-Day Sweeper untuk $count kunjungan", currentAdminName());
        setFlash('success', "Berhasil menyelesaikan $count kunjungan aktif.");
    }

    header('Location: visits.php');
    exit;
}

$searchQuery = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$filterStatus = isset($_GET['status']) ? trim((string)$_GET['status']) : '';
$filterDate = isset($_GET['date']) ? trim((string)$_GET['date']) : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 10;

$where = [];
$params = [];

if ($searchQuery !== '') {
    $where[] = "(`guest_name` LIKE ? OR `guest_institution` LIKE ? OR `visit_number` LIKE ? OR `target_unit` LIKE ?)";
    $like = '%' . $searchQuery . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($filterStatus !== '') {
    $where[] = "`status` = ?";
    $params[] = $filterStatus;
}
if ($filterDate !== '') {
    $where[] = "DATE(`check_in_time`) = ?";
    $params[] = $filterDate;
}

$whereSql = !empty($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM `visits` $whereSql");
$countStmt->execute($params);
$totalFound = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalFound / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$dataStmt = $pdo->prepare("SELECT * FROM `visits` $whereSql ORDER BY `check_in_time` DESC LIMIT $perPage OFFSET $offset");
$dataStmt->execute($params);
$visits = $dataStmt->fetchAll();

$activeCount = (int)$pdo->query("SELECT COUNT(*) FROM `visits` WHERE `status` = 'Sedang Berkunjung'")->fetchColumn();

$extraHeadHtml = '
<style>
  .toolbar {
    display: flex; justify-content: space-between; align-items: center;
    padding: 1.15rem 1.25rem; background: #ffffff;
    border-bottom: 1px solid var(--border-color); flex-wrap: wrap; gap: 0.85rem;
  }
  .search-box { flex: 1; min-width: 220px; max-width: 380px; }
  .filter-select { width: auto; min-width: 165px; }
  .date-input { width: auto; min-width: 155px; }
  .actions-cell { display: flex; justify-content: flex-end; gap: 0.35rem; }
  .pagination {
    display: flex; align-items: center; justify-content: space-between;
    padding: 0.9rem 1.25rem; background: var(--slate-50); border-top: 1px solid var(--border-color);
  }
  .detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.9rem; }
  .detail-row { display: flex; flex-direction: column; }
  .lbl { font-size: 0.7rem; font-weight: 700; color: var(--slate-400); text-transform: uppercase; margin-bottom: 2px; }
  .val { font-size: 0.875rem; color: var(--slate-700); }
  .purpose-box { background: var(--slate-50); padding: 0.9rem; border-radius: var(--radius-md); border: 1px solid var(--border-color); }
  .detail-photo-wrap {
    display: flex; flex-direction: column; align-items: center;
    background: var(--slate-50); border: 1px solid var(--border-color);
    border-radius: var(--radius-md); padding: 0.85rem; margin-bottom: 1rem;
  }
  .detail-photo-img {
    width: 100%; max-width: 240px; aspect-ratio: 4 / 3;
    object-fit: cover; border-radius: var(--radius-md); border: 1px solid var(--border-color);
  }
</style>
';

include dirname(__DIR__) . '/includes/admin_header.php';
?>

<div class="flex justify-between items-center mb-6 flex-wrap gap-4">
  <div>
    <h2 class="page-title">Data Kunjungan</h2>
    <p class="text-muted text-sm">Daftar dan riwayat kunjungan tamu (<?= $totalFound ?> data).</p>
  </div>

  <?php if ($activeCount > 0): ?>
    <form method="POST" id="sweeperForm">
      <input type="hidden" name="action" value="sweeper" />
      <button type="submit" class="btn btn-outline btn-sm">Auto Check-out (<?= $activeCount ?> Aktif)</button>
    </form>
  <?php endif; ?>
</div>

<div class="card p-0 overflow-hidden">
  <form method="GET" class="toolbar">
    <div class="search-box flex gap-2">
      <input type="text" name="q" value="<?= e($searchQuery) ?>" class="form-control" placeholder="Cari nama, instansi, atau no tiket..." />
      <button type="submit" class="btn btn-primary btn-sm">Cari</button>
    </div>

    <div class="flex gap-2 flex-wrap items-center">
      <select name="status" class="form-control filter-select" onchange="this.form.submit()">
        <option value="">Semua Status</option>
        <option value="Sedang Berkunjung" <?= $filterStatus === 'Sedang Berkunjung' ? 'selected' : '' ?>>Sedang Berkunjung</option>
        <option value="Selesai" <?= $filterStatus === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
      </select>
      <input type="date" name="date" value="<?= e($filterDate) ?>" class="form-control date-input" onchange="this.form.submit()" />
      <?php if ($searchQuery !== '' || $filterStatus !== '' || $filterDate !== ''): ?>
        <a href="visits.php" class="btn btn-outline btn-sm">Reset</a>
      <?php endif; ?>
    </div>
  </form>

  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>Pengunjung</th>
          <th>Unit Tujuan</th>
          <th>Waktu</th>
          <th>Status</th>
          <th>Rating</th>
          <th class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($visits as $v): ?>
          <tr>
            <td>
              <div class="guest-cell">
                <?php if (!empty($v['guest_photo'])): ?>
                  <img
                    src="../<?= e($v['guest_photo']) ?>"
                    alt="Foto Tamu"
                    class="guest-thumb"
                    style="cursor:pointer;"
                    onclick='openVisitDetail(<?= json_encode($v, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                  />
                <?php else: ?>
                  <div class="guest-thumb-fallback"><?= e(strtoupper(substr($v['guest_name'], 0, 1))) ?></div>
                <?php endif; ?>
                <div>
                  <div class="font-semibold" style="color:var(--slate-900);"><?= e($v['guest_name']) ?></div>
                  <div class="text-xs text-muted"><?= e($v['guest_institution']) ?></div>
                  <span class="ticket-code mt-1"><?= e($v['visit_number']) ?></span>
                </div>
              </div>
            </td>
            <td class="text-sm"><?= e($v['target_unit']) ?></td>
            <td class="text-xs">
              <div>Masuk: <span class="font-medium"><?= e(formatTimeWib($v['check_in_time'])) ?></span></div>
              <div class="text-muted">Keluar: <?= e(formatTimeWib($v['check_out_time'])) ?></div>
            </td>
            <td>
              <span class="badge <?= $v['status'] === 'Selesai' ? 'badge-success' : 'badge-warning' ?>">
                <?= e($v['status']) ?>
              </span>
              <?php if (!empty($v['auto_checked_out'])): ?>
                <div class="text-xs text-muted mt-1" style="font-size:0.68rem;">(Otomatis)</div>
              <?php endif; ?>
            </td>
            <td>
              <?php if (!empty($v['rating'])): ?>
                <span style="color:var(--primary-500);font-weight:700;font-size:0.82rem;letter-spacing:1px;"><?= str_repeat('★', (int)$v['rating']) ?></span>
                <span class="text-xs text-muted">(<?= (int)$v['rating'] ?>/5)</span>
              <?php else: ?>
                <span class="text-muted text-xs">-</span>
              <?php endif; ?>
            </td>
            <td class="text-right">
              <div class="actions-cell">
                <button
                  type="button"
                  class="btn btn-outline btn-xs"
                  onclick='openVisitDetail(<?= json_encode($v, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                >Detail</button>
                <?php if ($v['status'] === 'Sedang Berkunjung'): ?>
                  <form method="POST" class="checkout-form" data-guest="<?= e($v['guest_name']) ?>">
                    <input type="hidden" name="action" value="checkout" />
                    <input type="hidden" name="visit_id" value="<?= e($v['id']) ?>" />
                    <button type="submit" class="btn btn-primary btn-xs">Check-out</button>
                  </form>
                <?php endif; ?>
                <form method="POST" class="delete-form" data-ticket="<?= e($v['visit_number']) ?>" data-guest="<?= e($v['guest_name']) ?>">
                  <input type="hidden" name="action" value="delete" />
                  <input type="hidden" name="visit_id" value="<?= e($v['id']) ?>" />
                  <button type="submit" class="btn btn-outline btn-xs text-danger">Hapus</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($visits)): ?>
          <tr>
            <td colspan="6" class="text-center text-muted py-10">
              <p class="font-medium">Tidak ada data kunjungan yang cocok.</p>
              <span class="text-xs">Coba ubah kata kunci atau tanggal pencarian.</span>
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($totalPages > 1): ?>
    <?php
    $baseQuery = ['q' => $searchQuery, 'status' => $filterStatus, 'date' => $filterDate];
    $prevUrl = '?' . http_build_query(array_merge($baseQuery, ['page' => max(1, $page - 1)]));
    $nextUrl = '?' . http_build_query(array_merge($baseQuery, ['page' => min($totalPages, $page + 1)]));
    ?>
    <div class="pagination">
      <a href="<?= e($prevUrl) ?>" class="btn btn-outline btn-sm <?= $page <= 1 ? 'hidden' : '' ?>">&larr; Sebelumnya</a>
      <span class="text-xs text-muted">Halaman <?= $page ?> dari <?= $totalPages ?></span>
      <a href="<?= e($nextUrl) ?>" class="btn btn-outline btn-sm <?= $page >= $totalPages ? 'hidden' : '' ?>">Selanjutnya &rarr;</a>
    </div>
  <?php endif; ?>
</div>

<!-- Detail Modal -->
<div id="visitDetailModal" class="modal-overlay hidden">
  <div class="modal-container">
    <div class="modal-header">
      <div class="flex items-center gap-2">
        <span id="modalTicketBadge" class="badge badge-info"></span>
        <h3 style="font-size:1rem;font-weight:700;">Detail Kunjungan</h3>
      </div>
      <button type="button" class="btn-close" id="closeDetailBtn">&times;</button>
    </div>

    <div class="modal-body">
      <div id="modalPhotoWrap" class="detail-photo-wrap hidden">
        <img id="modalPhotoImg" src="" alt="Foto Kehadiran Tamu" class="detail-photo-img" />
        <span class="text-xs text-muted mt-1">Foto Kehadiran Check-in</span>
      </div>

      <div class="detail-grid">
        <div class="detail-row"><span class="lbl">Nama Lengkap</span><span id="mName" class="val font-semibold"></span></div>
        <div class="detail-row"><span class="lbl">Kontak HP / WA</span><span id="mPhone" class="val"></span></div>
        <div class="detail-row"><span class="lbl">Instansi Asal</span><span id="mInst" class="val"></span></div>
        <div class="detail-row"><span class="lbl">Jabatan</span><span id="mPos" class="val"></span></div>
        <div class="detail-row"><span class="lbl">Unit Tujuan</span><span id="mUnit" class="val text-primary font-medium"></span></div>
        <div class="detail-row"><span class="lbl">Pegawai Ditemui</span><span id="mPerson" class="val"></span></div>
        <div class="detail-row"><span class="lbl">Kategori</span><span id="mType" class="val"></span></div>
        <div class="detail-row"><span class="lbl">Durasi</span><span id="mDur" class="val"></span></div>
      </div>

      <div class="purpose-box mt-4">
        <span class="lbl">Keperluan / Maksud Kedatangan:</span>
        <p id="mPurpose" class="text-sm mt-1"></p>
      </div>

      <div id="mIkmBox" class="purpose-box mt-3 hidden" style="background:var(--primary-50);border-color:var(--primary-200);">
        <span class="lbl" style="color:var(--primary-800);">Survei Kepuasan (IKM):</span>
        <div id="mIkmRating" class="mt-1 font-semibold text-sm"></div>
        <p id="mIkmFeedback" class="text-xs text-muted mt-1"></p>
      </div>
    </div>

    <div class="modal-footer">
      <button type="button" class="btn btn-outline btn-sm" id="closeDetailBtn2">Tutup</button>
    </div>
  </div>
</div>

<?php
$extraFooterHtml = '<script>
  var modal = document.getElementById("visitDetailModal");
  function closeDetailModal() { modal.classList.add("hidden"); }
  document.getElementById("closeDetailBtn").addEventListener("click", closeDetailModal);
  document.getElementById("closeDetailBtn2").addEventListener("click", closeDetailModal);
  modal.addEventListener("click", function (e) { if (e.target === modal) closeDetailModal(); });
  document.addEventListener("keydown", function (e) { if (e.key === "Escape") closeDetailModal(); });

  window.openVisitDetail = function (v) {
    document.getElementById("modalTicketBadge").textContent = v.visit_number || "-";
    document.getElementById("mName").textContent = v.guest_name || "-";
    document.getElementById("mPhone").textContent = v.guest_phone || "-";
    document.getElementById("mInst").textContent = v.guest_institution || "-";
    document.getElementById("mPos").textContent = v.guest_position || "-";
    document.getElementById("mUnit").textContent = v.target_unit || "-";
    document.getElementById("mPerson").textContent = v.target_person || "-";
    document.getElementById("mType").textContent = v.visit_type || "-";
    document.getElementById("mDur").textContent = v.duration ? (v.duration + " Menit") : "-";
    document.getElementById("mPurpose").textContent = v.visit_purpose || "-";

    var photoWrap = document.getElementById("modalPhotoWrap");
    if (v.guest_photo) {
      document.getElementById("modalPhotoImg").src = "../" + v.guest_photo;
      photoWrap.classList.remove("hidden");
    } else {
      photoWrap.classList.add("hidden");
    }

    var ikmBox = document.getElementById("mIkmBox");
    if (v.rating) {
      document.getElementById("mIkmRating").textContent = "★".repeat(Number(v.rating)) + " (" + v.rating + "/5)";
      document.getElementById("mIkmFeedback").textContent = v.feedback ? ("\"" + v.feedback + "\"") : "";
      ikmBox.classList.remove("hidden");
    } else {
      ikmBox.classList.add("hidden");
    }

    modal.classList.remove("hidden");
  };

  var sweeperForm = document.getElementById("sweeperForm");
  if (sweeperForm) {
    sweeperForm.addEventListener("submit", function (e) {
      e.preventDefault();
      openConfirmModal({
        title: "Auto Check-out",
        message: "Selesaikan otomatis seluruh kunjungan yang masih aktif saat ini?",
        confirmText: "Ya, Selesaikan Semua",
        variant: "warning",
        onConfirm: function () { sweeperForm.submit(); }
      });
    });
  }

  document.querySelectorAll(".checkout-form").forEach(function (f) {
    f.addEventListener("submit", function (e) {
      e.preventDefault();
      var g = f.getAttribute("data-guest");
      openConfirmModal({
        title: "Konfirmasi Check-out",
        message: "Lakukan check-out untuk tamu " + g + "?",
        confirmText: "Ya, Check-out",
        variant: "warning",
        onConfirm: function () { f.submit(); }
      });
    });
  });

  document.querySelectorAll(".delete-form").forEach(function (f) {
    f.addEventListener("submit", function (e) {
      e.preventDefault();
      var t = f.getAttribute("data-ticket");
      var g = f.getAttribute("data-guest");
      openConfirmModal({
        title: "Hapus Data Kunjungan",
        message: "Data kunjungan " + t + " (" + g + ") akan dihapus permanen. Lanjutkan?",
        confirmText: "Hapus",
        variant: "danger",
        onConfirm: function () { f.submit(); }
      });
    });
  });
</script>';
include dirname(__DIR__) . '/includes/admin_footer.php';
?>
