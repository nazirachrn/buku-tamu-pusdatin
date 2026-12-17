<?php
$pageTitle = 'Riwayat Log';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
requireAdmin();

$pdo = getDB();
$filterAction = isset($_GET['action']) ? trim((string)$_GET['action']) : 'all';
$searchQuery = isset($_GET['q']) ? trim((string)$_GET['q']) : '';

$where = [];
$params = [];

if ($filterAction !== '' && $filterAction !== 'all') {
    $where[] = "`action` LIKE ?";
    $params[] = '%' . $filterAction . '%';
}
if ($searchQuery !== '') {
    $where[] = "(`details` LIKE ? OR `user_name` LIKE ? OR `action` LIKE ?)";
    $like = '%' . $searchQuery . '%';
    array_push($params, $like, $like, $like);
}

$whereSql = !empty($where) ? ('WHERE ' . implode(' AND ', $where)) : '';
$stmt = $pdo->prepare("SELECT * FROM `activity_logs` $whereSql ORDER BY `created_at` DESC LIMIT 100");
$stmt->execute($params);
$logs = $stmt->fetchAll();

function getLogBadgeClass($actionName)
{
    $a = strtolower((string)$actionName);
    if (strpos($a, 'login') !== false) return 'badge-info';
    if (strpos($a, 'check-out') !== false || strpos($a, 'selesai') !== false) return 'badge-success';
    if (strpos($a, 'hapus') !== false || strpos($a, 'delete') !== false) return 'badge-danger';
    if (strpos($a, 'auto') !== false) return 'badge-warning';
    return 'badge-info';
}

include dirname(__DIR__) . '/includes/admin_header.php';
?>

<div class="flex justify-between items-center mb-6 flex-wrap gap-4">
  <div>
    <h2 class="page-title">Riwayat Log</h2>
    <p class="text-muted text-sm">Catatan aktivitas petugas, proses login, dan check-out (<?= count($logs) ?> catatan).</p>
  </div>
  <a href="logs.php" class="btn btn-outline btn-sm">Muat Ulang</a>
</div>

<div class="card mb-6">
  <form method="GET" class="flex items-center gap-3 flex-wrap">
    <select name="action" class="form-control" style="width:auto;min-width:170px;" onchange="this.form.submit()">
      <option value="all" <?= $filterAction === 'all' ? 'selected' : '' ?>>Semua Aksi</option>
      <option value="Login" <?= $filterAction === 'Login' ? 'selected' : '' ?>>Login Petugas</option>
      <option value="Check-out" <?= $filterAction === 'Check-out' ? 'selected' : '' ?>>Check-out (QR &amp; Manual)</option>
      <option value="Auto Check-out" <?= $filterAction === 'Auto Check-out' ? 'selected' : '' ?>>Auto Check-out</option>
      <option value="Unit" <?= $filterAction === 'Unit' ? 'selected' : '' ?>>Pengaturan Unit</option>
    </select>
    <input
      name="q"
      type="text"
      value="<?= e($searchQuery) ?>"
      placeholder="Cari rincian aksi atau petugas..."
      class="form-control"
      style="flex:1;min-width:220px;max-width:360px;"
    />
    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    <?php if ($filterAction !== 'all' || $searchQuery !== ''): ?>
      <a href="logs.php" class="btn btn-outline btn-sm">Reset</a>
    <?php endif; ?>
  </form>
</div>

<div class="card p-0 overflow-hidden">
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th style="width:50px;">No</th>
          <th>Waktu Kejadian</th>
          <th>Kategori Aksi</th>
          <th>Rincian Aktivitas</th>
          <th>Pelaksana</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($logs as $idx => $log): ?>
          <tr>
            <td class="text-xs text-muted"><?= $idx + 1 ?></td>
            <td class="text-xs font-medium text-muted"><?= e(formatDateIndo($log['created_at'])) ?> WIB</td>
            <td><span class="badge <?= e(getLogBadgeClass($log['action'])) ?>"><?= e($log['action']) ?></span></td>
            <td class="text-sm font-medium" style="color:var(--slate-900);"><?= e($log['details']) ?></td>
            <td><span class="badge badge-info"><?= e($log['user_name']) ?></span></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($logs)): ?>
          <tr>
            <td colspan="5" class="text-center py-10 text-muted">Belum ada catatan aktivitas yang sesuai filter.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include dirname(__DIR__) . '/includes/admin_footer.php'; ?>
