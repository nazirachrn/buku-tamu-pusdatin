<?php
$pageTitle = 'Unit Kerja';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
requireAdmin();

$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'add' && !empty($_POST['unit_name'])) {
        $name = trim((string)$_POST['unit_name']);
        if ($name !== '') {
            $stmt = $pdo->prepare("INSERT INTO `units` (`name`, `is_active`) VALUES (?, 1)");
            $stmt->execute([$name]);
            logActivity('Tambah Unit', "Admin menambahkan unit: $name", currentAdminName());
            setFlash('success', "Unit \"$name\" berhasil ditambahkan.");
        }
    } elseif ($action === 'toggle' && !empty($_POST['unit_id'])) {
        $id = (int)$_POST['unit_id'];
        $stmt = $pdo->prepare("SELECT * FROM `units` WHERE `id` = ? LIMIT 1");
        $stmt->execute([$id]);
        $unit = $stmt->fetch();
        if ($unit) {
            $nextState = ((int)$unit['is_active'] === 1) ? 0 : 1;
            $upd = $pdo->prepare("UPDATE `units` SET `is_active` = ? WHERE `id` = ?");
            $upd->execute([$nextState, $id]);
            logActivity('Ubah Status Unit', 'Admin mengubah status unit ' . $unit['name'] . ' menjadi ' . ($nextState ? 'Aktif' : 'Nonaktif'), currentAdminName());
            setFlash('success', 'Status unit "' . $unit['name'] . '" diperbarui.');
        }
    } elseif ($action === 'delete' && !empty($_POST['unit_id'])) {
        $id = (int)$_POST['unit_id'];
        $stmt = $pdo->prepare("SELECT `name` FROM `units` WHERE `id` = ? LIMIT 1");
        $stmt->execute([$id]);
        $unit = $stmt->fetch();
        if ($unit) {
            $del = $pdo->prepare("DELETE FROM `units` WHERE `id` = ?");
            $del->execute([$id]);
            logActivity('Hapus Unit', 'Admin menghapus unit: ' . $unit['name'], currentAdminName());
            setFlash('success', 'Unit "' . $unit['name'] . '" berhasil dihapus.');
        }
    }

    header('Location: units.php');
    exit;
}

$units = $pdo->query("SELECT * FROM `units` ORDER BY `id` ASC")->fetchAll();

include dirname(__DIR__) . '/includes/admin_header.php';
?>

<div class="flex justify-between items-center mb-6 flex-wrap gap-4">
  <div>
    <h2 class="page-title">Unit Kerja</h2>
    <p class="text-muted text-sm">Daftar bidang / unit kerja tujuan di Pusat Data dan Teknologi Informasi Kemenhub RI.</p>
  </div>
  <button type="button" id="openAddUnitBtn" class="btn btn-primary btn-sm">+ Tambah Unit</button>
</div>

<div class="card p-0 overflow-hidden">
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th style="width:60px;">No</th>
          <th>Nama Unit / Bagian Pusdatin</th>
          <th>Status Operasional</th>
          <th class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($units as $idx => $u): ?>
          <tr>
            <td class="text-xs text-muted"><?= $idx + 1 ?></td>
            <td><div class="font-semibold" style="color:var(--slate-900);"><?= e($u['name']) ?></div></td>
            <td>
              <span class="badge <?= (int)$u['is_active'] === 1 ? 'badge-success' : 'badge-warning' ?>">
                <?= (int)$u['is_active'] === 1 ? 'Aktif (Tersedia)' : 'Nonaktif' ?>
              </span>
            </td>
            <td class="text-right">
              <div class="flex justify-end gap-2">
                <form method="POST">
                  <input type="hidden" name="action" value="toggle" />
                  <input type="hidden" name="unit_id" value="<?= (int)$u['id'] ?>" />
                  <button type="submit" class="btn btn-outline btn-xs">
                    <?= (int)$u['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                  </button>
                </form>
                <form method="POST" class="delete-unit-form" data-name="<?= e($u['name']) ?>">
                  <input type="hidden" name="action" value="delete" />
                  <input type="hidden" name="unit_id" value="<?= (int)$u['id'] ?>" />
                  <button type="submit" class="btn btn-outline btn-xs text-danger">Hapus</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($units)): ?>
          <tr>
            <td colspan="4" class="text-center text-muted py-10">Belum ada unit kerja yang terdaftar.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Tambah Unit -->
<div id="addUnitModal" class="modal-overlay hidden">
  <div class="modal-container">
    <div class="modal-header">
      <h3 style="font-size:1rem;font-weight:700;">Tambah Unit Kerja Baru</h3>
      <button type="button" class="btn-close" id="closeAddUnitBtn">&times;</button>
    </div>

    <form method="POST">
      <input type="hidden" name="action" value="add" />
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label" for="unit_name">Nama Unit / Bagian Pusdatin <span class="required">*</span></label>
          <input
            id="unit_name"
            name="unit_name"
            type="text"
            class="form-control"
            required
            placeholder="Contoh: Bidang Layanan dan Sistem Informasi"
          />
        </div>
        <p class="text-xs text-muted">
          Unit kerja yang didaftarkan akan langsung muncul di pilihan dropdown formulir registrasi tamu.
        </p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline btn-sm" id="cancelAddUnitBtn">Batal</button>
        <button type="submit" class="btn btn-primary btn-sm">Simpan Unit Kerja</button>
      </div>
    </form>
  </div>
</div>

<?php
$extraFooterHtml = '<script>
  var modal = document.getElementById("addUnitModal");
  document.getElementById("openAddUnitBtn").addEventListener("click", function () {
    modal.classList.remove("hidden");
    document.getElementById("unit_name").focus();
  });
  function closeModal() { modal.classList.add("hidden"); }
  document.getElementById("closeAddUnitBtn").addEventListener("click", closeModal);
  document.getElementById("cancelAddUnitBtn").addEventListener("click", closeModal);
  modal.addEventListener("click", function (e) { if (e.target === modal) closeModal(); });
  document.addEventListener("keydown", function (e) { if (e.key === "Escape") closeModal(); });

  document.querySelectorAll(".delete-unit-form").forEach(function (f) {
    f.addEventListener("submit", function (e) {
      e.preventDefault();
      var name = f.getAttribute("data-name");
      openConfirmModal({
        title: "Hapus Unit Kerja",
        message: "Hapus unit kerja \"" + name + "\" dari daftar?",
        confirmText: "Hapus",
        variant: "danger",
        onConfirm: function () { f.submit(); }
      });
    });
  });
</script>';
include dirname(__DIR__) . '/includes/admin_footer.php';
?>
