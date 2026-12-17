<?php
$pageTitle = 'Laporan Kunjungan';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
requireAdmin();

$pdo = getDB();

$monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$currentYear = (int)date('Y');
$currentMonthIdx = (int)date('n') - 1;

$filterType = isset($_GET['period']) ? $_GET['period'] : 'month';
$selectedYear = isset($_GET['year']) ? (int)$_GET['year'] : $currentYear;
$selectedMonth = isset($_GET['month']) ? (int)$_GET['month'] : $currentMonthIdx;

$availableYears = [$currentYear, $currentYear - 1, $currentYear - 2, $currentYear - 3];
$yearRows = $pdo->query("SELECT DISTINCT YEAR(`check_in_time`) AS yr FROM `visits` ORDER BY yr DESC")->fetchAll();
foreach ($yearRows as $r) {
    $yr = (int)$r['yr'];
    if ($yr > 0 && !in_array($yr, $availableYears, true)) {
        $availableYears[] = $yr;
    }
}
rsort($availableYears);

if ($filterType === 'today') {
    $activePeriodLabel = 'Hari Ini';
    $filteredVisits = $pdo->query("SELECT * FROM `visits` WHERE DATE(`check_in_time`) = CURDATE() ORDER BY `check_in_time` DESC")->fetchAll();
} elseif ($filterType === 'week') {
    $activePeriodLabel = 'Minggu Ini';
    $filteredVisits = $pdo->query("SELECT * FROM `visits` WHERE YEARWEEK(`check_in_time`, 1) = YEARWEEK(CURDATE(), 1) ORDER BY `check_in_time` DESC")->fetchAll();
} elseif ($filterType === 'month') {
    $mName = isset($monthNames[$selectedMonth]) ? $monthNames[$selectedMonth] : $monthNames[0];
    $activePeriodLabel = $mName . ' ' . $selectedYear;
    $stmt = $pdo->prepare("SELECT * FROM `visits` WHERE YEAR(`check_in_time`) = ? AND MONTH(`check_in_time`) = ? ORDER BY `check_in_time` DESC");
    $stmt->execute([$selectedYear, $selectedMonth + 1]);
    $filteredVisits = $stmt->fetchAll();
} elseif ($filterType === 'year') {
    $activePeriodLabel = 'Tahun ' . $selectedYear;
    $stmt = $pdo->prepare("SELECT * FROM `visits` WHERE YEAR(`check_in_time`) = ? ORDER BY `check_in_time` DESC");
    $stmt->execute([$selectedYear]);
    $filteredVisits = $stmt->fetchAll();
} else {
    $activePeriodLabel = 'Semua Waktu';
    $filteredVisits = $pdo->query("SELECT * FROM `visits` ORDER BY `check_in_time` DESC")->fetchAll();
}

$totalCount = count($filteredVisits);
$completedCount = 0;
$activeCount = 0;
$durSum = 0;
$durCount = 0;

foreach ($filteredVisits as $v) {
    if ($v['status'] === 'Selesai') {
        $completedCount++;
        if ((int)$v['duration'] > 0) {
            $durSum += (int)$v['duration'];
            $durCount++;
        }
    } elseif ($v['status'] === 'Sedang Berkunjung') {
        $activeCount++;
    }
}

$completedRate = $totalCount > 0 ? round(($completedCount / $totalCount) * 100) : 0;
$avgDuration = $durCount > 0 ? round($durSum / $durCount) : 0;

$yearlyBreakdown = [];
if ($filterType === 'year') {
    foreach ($monthNames as $mIdx => $mName) {
        $mTotal = 0;
        $mComp = 0;
        $mAct = 0;
        $mDurSum = 0;
        $mDurCnt = 0;
        foreach ($filteredVisits as $v) {
            $m = (int)date('n', strtotime($v['check_in_time'])) - 1;
            if ($m === $mIdx) {
                $mTotal++;
                if ($v['status'] === 'Selesai') {
                    $mComp++;
                    if ((int)$v['duration'] > 0) {
                        $mDurSum += (int)$v['duration'];
                        $mDurCnt++;
                    }
                } elseif ($v['status'] === 'Sedang Berkunjung') {
                    $mAct++;
                }
            }
        }
        $yearlyBreakdown[] = [
            'name' => $mName,
            'total' => $mTotal,
            'completed' => $mComp,
            'active' => $mAct,
            'avgDuration' => $mDurCnt > 0 ? round($mDurSum / $mDurCnt) : 0,
        ];
    }
}

$exportRows = [];
foreach ($filteredVisits as $v) {
    $note = $v['feedback'] ?: ($v['check_out_note'] ?: '-');
    $exportRows[] = [
        'Nomor Kunjungan' => $v['visit_number'],
        'Nama Lengkap' => $v['guest_name'],
        'Instansi' => $v['guest_institution'],
        'Jabatan' => $v['guest_position'] ?: '-',
        'Unit Kerja Tujuan' => $v['target_unit'],
        'Pejabat Ditemui' => $v['target_person'] ?: '-',
        'Jenis Kunjungan' => $v['visit_type'],
        'Keperluan' => $v['visit_purpose'],
        'Status' => $v['status'],
        'Waktu Masuk' => $v['check_in_time'] ?: '-',
        'Waktu Keluar' => $v['check_out_time'] ?: '-',
        'Durasi (Menit)' => (int)$v['duration'],
        'Foto Kehadiran' => !empty($v['guest_photo']) ? 'Ada' : '-',
        'Rating IKM (1-5)' => $v['rating'] ?: '-',
        'Ulasan / Catatan' => $note,
    ];
}

$extraHeadHtml = '
<style>
  .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
  .stat-kpi-card {
    display: flex; flex-direction: column; gap: 0.4rem; padding: 1.25rem 1.35rem;
    border-top: 3px solid var(--black-900);
  }
  .stat-kpi-card.kpi-blue { border-top-color: var(--primary-500); }
  .kpi-lbl { font-size: 0.8rem; font-weight: 500; color: var(--text-muted); }
  .kpi-val { font-size: 1.75rem; font-weight: 700; color: var(--black-900); line-height: 1.15; }
  .select-filter { min-width: 150px; width: auto; font-weight: 500; }
  .select-sub { min-width: 120px; width: auto; }
</style>
';

include dirname(__DIR__) . '/includes/admin_header.php';
?>

<div class="flex justify-between items-center mb-6 flex-wrap gap-4">
  <div>
    <h2 class="page-title">Laporan Kunjungan</h2>
    <p class="text-muted text-sm">Rekapitulasi data kunjungan per periode dan ekspor ke Excel.</p>
  </div>

  <button type="button" id="exportExcelBtn" class="btn btn-primary btn-sm" <?= $totalCount === 0 ? 'disabled' : '' ?>>
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
    <span>Ekspor Excel (.xlsx)</span>
  </button>
</div>

<div class="card mb-6">
  <form method="GET" class="flex items-center justify-between flex-wrap gap-4">
    <div class="flex items-center gap-3 flex-wrap">
      <span class="font-medium text-sm" style="color:var(--slate-700);">Periode:</span>

      <select name="period" class="form-control select-filter" onchange="this.form.submit()">
        <option value="today" <?= $filterType === 'today' ? 'selected' : '' ?>>Hari Ini</option>
        <option value="week" <?= $filterType === 'week' ? 'selected' : '' ?>>Minggu Ini</option>
        <option value="month" <?= $filterType === 'month' ? 'selected' : '' ?>>Per Bulan</option>
        <option value="year" <?= $filterType === 'year' ? 'selected' : '' ?>>Per Tahun</option>
        <option value="all" <?= $filterType === 'all' ? 'selected' : '' ?>>Semua Waktu</option>
      </select>

      <?php if ($filterType === 'month'): ?>
        <select name="month" class="form-control select-sub" onchange="this.form.submit()">
          <?php foreach ($monthNames as $i => $m): ?>
            <option value="<?= $i ?>" <?= $selectedMonth === $i ? 'selected' : '' ?>><?= e($m) ?></option>
          <?php endforeach; ?>
        </select>
        <select name="year" class="form-control select-sub" onchange="this.form.submit()">
          <?php foreach ($availableYears as $y): ?>
            <option value="<?= (int)$y ?>" <?= $selectedYear === (int)$y ? 'selected' : '' ?>><?= (int)$y ?></option>
          <?php endforeach; ?>
        </select>
      <?php elseif ($filterType === 'year'): ?>
        <select name="year" class="form-control select-sub" onchange="this.form.submit()">
          <?php foreach ($availableYears as $y): ?>
            <option value="<?= (int)$y ?>" <?= $selectedYear === (int)$y ? 'selected' : '' ?>><?= (int)$y ?></option>
          <?php endforeach; ?>
        </select>
      <?php endif; ?>
    </div>

    <span class="text-xs text-muted"><?= e($activePeriodLabel) ?></span>
  </form>
</div>

<div class="stats-grid">
  <div class="card stat-kpi-card kpi-blue">
    <span class="kpi-lbl">Total Kunjungan</span>
    <span class="kpi-val"><?= $totalCount ?></span>
    <span class="text-xs text-muted"><?= e($activePeriodLabel) ?></span>
  </div>
  <div class="card stat-kpi-card">
    <span class="kpi-lbl">Selesai</span>
    <span class="kpi-val"><?= $completedCount ?></span>
    <span class="text-xs text-muted"><?= $completedRate ?>% dari total</span>
  </div>
  <div class="card stat-kpi-card kpi-blue">
    <span class="kpi-lbl">Sedang Berkunjung</span>
    <span class="kpi-val text-primary"><?= $activeCount ?></span>
    <span class="text-xs text-muted">Belum check-out</span>
  </div>
  <div class="card stat-kpi-card">
    <span class="kpi-lbl">Rata-rata Durasi</span>
    <span class="kpi-val"><?= $avgDuration ?> <span class="text-xs font-normal text-muted">menit</span></span>
    <span class="text-xs text-muted">Per tamu selesai</span>
  </div>
</div>

<?php if ($filterType === 'year'): ?>
  <div class="card p-0 overflow-hidden mb-6">
    <div class="p-3 px-4 border-b">
      <h3 class="font-semibold text-sm">Rekapitulasi 12 Bulan (<?= $selectedYear ?>)</h3>
    </div>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th style="width:50px;">No</th>
            <th>Bulan</th>
            <th class="text-center">Total Tamu</th>
            <th class="text-center">Selesai</th>
            <th class="text-center">Sedang Aktif</th>
            <th class="text-center">Rata-rata Durasi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($yearlyBreakdown as $mIdx => $row): ?>
            <tr>
              <td class="text-xs text-muted"><?= $mIdx + 1 ?></td>
              <td class="font-semibold"><?= e($row['name']) ?></td>
              <td class="text-center font-bold"><?= (int)$row['total'] ?></td>
              <td class="text-center font-semibold" style="color:var(--black-900);"><?= (int)$row['completed'] ?></td>
              <td class="text-center font-semibold text-primary"><?= (int)$row['active'] ?></td>
              <td class="text-center text-xs"><?= (int)$row['avgDuration'] ?> mnt</td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<div class="card p-0 overflow-hidden">
  <div class="p-3 px-4 border-b flex justify-between items-center">
    <span class="font-semibold text-sm">Rincian Kunjungan (<?= $totalCount ?> data)</span>
    <span class="text-xs text-muted"><?= e($activePeriodLabel) ?></span>
  </div>

  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th style="width:45px;">No</th>
          <th>Waktu Masuk</th>
          <th>No. Tiket</th>
          <th>Nama Tamu</th>
          <th>Instansi</th>
          <th>Unit Kerja</th>
          <th>Jenis Kunjungan</th>
          <th>Durasi</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($filteredVisits as $idx => $v): ?>
          <tr>
            <td class="text-xs text-muted"><?= $idx + 1 ?></td>
            <td class="text-xs font-medium"><?= e(formatDateIndo($v['check_in_time'])) ?></td>
            <td><span class="ticket-code"><?= e($v['visit_number']) ?></span></td>
            <td><div class="font-semibold" style="color:var(--slate-900);"><?= e($v['guest_name']) ?></div></td>
            <td class="text-xs text-muted"><?= e($v['guest_institution']) ?></td>
            <td><span class="badge badge-info text-xs"><?= e($v['target_unit']) ?></span></td>
            <td class="text-xs"><?= e($v['visit_type']) ?></td>
            <td class="text-xs"><?= (int)$v['duration'] > 0 ? (int)$v['duration'] . ' mnt' : '-' ?></td>
            <td>
              <span class="badge <?= $v['status'] === 'Selesai' ? 'badge-success' : 'badge-warning' ?>">
                <?= e($v['status']) ?>
              </span>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($filteredVisits)): ?>
          <tr>
            <td colspan="9" class="text-center py-10 text-muted">
              Tidak ditemukan rekaman kunjungan pada periode <?= e($activePeriodLabel) ?>.
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$extraFooterHtml = '<script src="../assets/vendor/xlsx.full.min.js"></script><script>
  var exportRows = ' . json_encode($exportRows) . ';
  var yearlyRows = ' . json_encode($yearlyBreakdown) . ';
  var filterType = ' . json_encode($filterType) . ';
  var periodLabel = ' . json_encode($activePeriodLabel) . ';

  document.getElementById("exportExcelBtn").addEventListener("click", function () {
    if (!exportRows.length) return;
    var wb = XLSX.utils.book_new();
    var ws = XLSX.utils.json_to_sheet(exportRows);
    XLSX.utils.book_append_sheet(wb, ws, "Data Kunjungan");

    if (filterType === "year" && yearlyRows.length) {
      var summary = yearlyRows.map(function (m) {
        return {
          "Bulan": m.name,
          "Total Tamu": m.total,
          "Kunjungan Selesai": m.completed,
          "Sedang Berkunjung": m.active,
          "Rata-rata Durasi (Menit)": m.avgDuration
        };
      });
      XLSX.utils.book_append_sheet(wb, XLSX.utils.json_to_sheet(summary), "Rekap 12 Bulan");
    }

    var cleanLabel = periodLabel.replace(/\s+/g, "_");
    XLSX.writeFile(wb, "Laporan_Kunjungan_" + cleanLabel + ".xlsx");
  });
</script>';
include dirname(__DIR__) . '/includes/admin_footer.php';
?>
