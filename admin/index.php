<?php
$pageTitle = 'Dashboard';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
requireAdmin();

$pdo = getDB();

// Handle quick checkout from Dashboard
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout_id'])) {
    $visitId = trim((string)$_POST['checkout_id']);
    $stmt = $pdo->prepare("SELECT * FROM `visits` WHERE `id` = ? LIMIT 1");
    $stmt->execute([$visitId]);
    $target = $stmt->fetch();

    if ($target && $target['status'] === 'Sedang Berkunjung') {
        $checkInTs = strtotime($target['check_in_time']);
        $durationMins = max(0, (int)round((time() - $checkInTs) / 60));
        $upd = $pdo->prepare("UPDATE `visits` SET `status` = 'Selesai', `check_out_time` = NOW(), `duration` = ? WHERE `id` = ?");
        $upd->execute([$durationMins, $visitId]);

        logActivity('Check-out', 'Admin (Dashboard) melakukan check-out untuk ' . $target['visit_number'], currentAdminName());
        setFlash('success', 'Check-out ' . $target['guest_name'] . ' berhasil.');
    }
    header('Location: index.php');
    exit;
}

$currentYear = (int)date('Y');
$selectedYear = isset($_GET['year']) ? (int)$_GET['year'] : $currentYear;
$selectedMonth = isset($_GET['month']) ? $_GET['month'] : 'all';

$availableYears = [$currentYear, $currentYear - 1, $currentYear - 2];
$yearRows = $pdo->query("SELECT DISTINCT YEAR(`check_in_time`) AS yr FROM `visits` ORDER BY yr DESC")->fetchAll();
foreach ($yearRows as $r) {
    $yr = (int)$r['yr'];
    if ($yr > 0 && !in_array($yr, $availableYears, true)) {
        $availableYears[] = $yr;
    }
}
rsort($availableYears);

$months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

// Global stats
$statsToday = (int)$pdo->query("SELECT COUNT(*) FROM `visits` WHERE DATE(`check_in_time`) = CURDATE()")->fetchColumn();
$statsMonth = (int)$pdo->query("SELECT COUNT(*) FROM `visits` WHERE YEAR(`check_in_time`) = YEAR(CURDATE()) AND MONTH(`check_in_time`) = MONTH(CURDATE())")->fetchColumn();
$statsActive = (int)$pdo->query("SELECT COUNT(*) FROM `visits` WHERE `status` = 'Sedang Berkunjung'")->fetchColumn();
$statsTotal = (int)$pdo->query("SELECT COUNT(*) FROM `visits`")->fetchColumn();

// Filtered visits for charts
if ($selectedMonth === 'all') {
    $stmt = $pdo->prepare("SELECT * FROM `visits` WHERE YEAR(`check_in_time`) = ? ORDER BY `check_in_time` DESC");
    $stmt->execute([$selectedYear]);
} else {
    $mNum = (int)$selectedMonth + 1;
    $stmt = $pdo->prepare("SELECT * FROM `visits` WHERE YEAR(`check_in_time`) = ? AND MONTH(`check_in_time`) = ? ORDER BY `check_in_time` DESC");
    $stmt->execute([$selectedYear, $mNum]);
}
$filteredVisits = $stmt->fetchAll();

// Time chart data
if ($selectedMonth === 'all') {
    $timeLabels = array_map(function ($m) { return substr($m, 0, 3); }, $months);
    $timeValues = array_fill(0, 12, 0);
    foreach ($filteredVisits as $v) {
        $mIdx = (int)date('n', strtotime($v['check_in_time'])) - 1;
        if (isset($timeValues[$mIdx])) {
            $timeValues[$mIdx]++;
        }
    }
} else {
    $mNum = (int)$selectedMonth + 1;
    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $mNum, $selectedYear);
    $timeLabels = [];
    for ($d = 1; $d <= $daysInMonth; $d++) {
        $timeLabels[] = (string)$d;
    }
    $timeValues = array_fill(0, $daysInMonth, 0);
    foreach ($filteredVisits as $v) {
        $dIdx = (int)date('j', strtotime($v['check_in_time'])) - 1;
        if (isset($timeValues[$dIdx])) {
            $timeValues[$dIdx]++;
        }
    }
}

// Unit distribution seeded with active units
$unitRows = $pdo->query("SELECT `name` FROM `units` WHERE `is_active` = 1 ORDER BY `id` ASC")->fetchAll();
$unitCounts = [];
foreach ($unitRows as $u) {
    $unitCounts[$u['name']] = 0;
}
foreach ($filteredVisits as $v) {
    $unitName = !empty($v['target_unit']) ? $v['target_unit'] : 'Lainnya';
    if (!isset($unitCounts[$unitName])) {
        $unitCounts[$unitName] = 0;
    }
    $unitCounts[$unitName]++;
}
$hasAnyUnitVisit = array_sum($unitCounts) > 0;

// Visit type distribution
$typeCounts = [];
foreach ($filteredVisits as $v) {
    $tName = !empty($v['visit_type']) ? $v['visit_type'] : 'Lainnya';
    if (!isset($typeCounts[$tName])) {
        $typeCounts[$tName] = 0;
    }
    $typeCounts[$tName]++;
}

$activeVisits = $pdo->query("SELECT * FROM `visits` WHERE `status` = 'Sedang Berkunjung' ORDER BY `check_in_time` DESC")->fetchAll();
$recentVisits = $pdo->query("SELECT * FROM `visits` ORDER BY `check_in_time` DESC LIMIT 6")->fetchAll();

$extraHeadHtml = '
<style>
  .select-compact { width: auto; min-height: 38px; padding: 0.4rem 0.85rem; font-size: 0.825rem; font-weight: 500; }
  .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
  .stat-card {
    display: flex; flex-direction: column; gap: 0.55rem; padding: 1.25rem 1.35rem;
    border-top: 3px solid var(--black-900); transition: transform 0.16s ease, box-shadow 0.16s ease;
  }
  .stat-card.stat-blue { border-top-color: var(--primary-500); }
  .stat-card:hover { transform: translateY(-2px); box-shadow: var(--shadow-sm); }
  .stat-label { font-size: 0.8rem; font-weight: 500; color: var(--text-muted); }
  .stat-value-row { display: flex; align-items: baseline; gap: 0.4rem; }
  .stat-number { font-size: 1.85rem; font-weight: 700; color: var(--black-900); line-height: 1.1; }
  .stat-unit { font-size: 0.78rem; color: var(--slate-400); }

  .charts-grid { display: grid; grid-template-columns: 1fr; gap: 1rem; margin-bottom: 1.5rem; }
  @media (min-width: 1080px) {
    .charts-grid { grid-template-columns: repeat(4, 1fr); }
    .col-span-2 { grid-column: span 2; }
  }
  .chart-card { padding: 1.25rem; }
  .chart-title { font-size: 0.95rem; font-weight: 600; color: var(--slate-900); }
  .chart-container { height: 270px; position: relative; }

  .tables-grid { display: grid; grid-template-columns: 1fr; gap: 1rem; }
  @media (min-width: 1024px) { .tables-grid { grid-template-columns: 1fr 1fr; } }
  .table-card { padding: 1.25rem; }
  .card-title { font-size: 0.95rem; font-weight: 600; color: var(--slate-900); }
</style>
';

include dirname(__DIR__) . '/includes/admin_header.php';
?>

<div class="flex justify-between items-center mb-6 flex-wrap gap-4">
  <div>
    <h2 class="page-title">Dashboard</h2>
    <p class="text-muted text-sm">Ringkasan aktivitas dan statistik kunjungan Pusat Data dan Teknologi Informasi Kemenhub.</p>
  </div>

  <form method="GET" class="flex gap-2 items-center">
    <select name="year" class="form-control select-compact" onchange="this.form.submit()">
      <?php foreach ($availableYears as $y): ?>
        <option value="<?= (int)$y ?>" <?= $selectedYear === (int)$y ? 'selected' : '' ?>><?= (int)$y ?></option>
      <?php endforeach; ?>
    </select>
    <select name="month" class="form-control select-compact" onchange="this.form.submit()">
      <option value="all" <?= $selectedMonth === 'all' ? 'selected' : '' ?>>Semua Bulan</option>
      <?php foreach ($months as $i => $mName): ?>
        <option value="<?= $i ?>" <?= ($selectedMonth !== 'all' && (int)$selectedMonth === $i) ? 'selected' : '' ?>><?= e($mName) ?></option>
      <?php endforeach; ?>
    </select>
  </form>
</div>

<!-- Quick Actions -->
<div class="quick-actions">
  <a href="scanner.php" class="quick-action-btn primary">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><rect x="7" y="7" width="10" height="10" rx="1"/></svg>
    <span>Scan QR Tamu</span>
  </a>
  <a href="visits.php" class="quick-action-btn">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
    <span>Kelola Kunjungan</span>
  </a>
  <a href="reports.php" class="quick-action-btn">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
    <span>Laporan &amp; Excel</span>
  </a>
  <a href="../register.php" target="_blank" rel="noopener" class="quick-action-btn">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" x2="21" y1="14" y2="3"/></svg>
    <span>Buka Form Tamu</span>
  </a>
</div>

<!-- Stats Cards -->
<div class="stats-grid">
  <div class="card stat-card stat-blue">
    <div class="stat-top">
      <span class="stat-label">Kunjungan Hari Ini</span>
      <span class="stat-icon blue">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
      </span>
    </div>
    <div class="stat-value-row">
      <span class="stat-number"><?= $statsToday ?></span>
      <span class="stat-unit">orang</span>
    </div>
  </div>
  <div class="card stat-card">
    <div class="stat-top">
      <span class="stat-label">Bulan Ini</span>
      <span class="stat-icon dark">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>
      </span>
    </div>
    <div class="stat-value-row">
      <span class="stat-number"><?= $statsMonth ?></span>
      <span class="stat-unit">kunjungan</span>
    </div>
  </div>
  <div class="card stat-card stat-blue">
    <div class="stat-top">
      <span class="stat-label">Sedang di Lokasi</span>
      <span class="stat-icon blue">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
      </span>
    </div>
    <div class="stat-value-row">
      <span class="stat-number text-primary"><?= $statsActive ?></span>
      <span class="stat-unit">aktif</span>
    </div>
  </div>
  <div class="card stat-card">
    <div class="stat-top">
      <span class="stat-label">Total Kunjungan</span>
      <span class="stat-icon dark">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      </span>
    </div>
    <div class="stat-value-row">
      <span class="stat-number"><?= $statsTotal ?></span>
      <span class="stat-unit">arsip</span>
    </div>
  </div>
</div>

<!-- Charts -->
<div class="charts-grid">
  <div class="card chart-card col-span-2">
    <div class="mb-4">
      <h3 class="chart-title"><?= $selectedMonth === 'all' ? 'Kunjungan per Bulan' : 'Tren Kunjungan Harian' ?></h3>
      <span class="text-xs text-muted">
        <?= $selectedMonth === 'all' ? 'Tahun ' . $selectedYear : e($months[(int)$selectedMonth]) . ' ' . $selectedYear ?>
      </span>
    </div>
    <?php if (count($filteredVisits) > 0): ?>
      <div class="chart-container"><canvas id="timeChart"></canvas></div>
    <?php else: ?>
      <div class="text-center text-muted py-10 text-sm">Belum ada data kunjungan pada periode yang dipilih.</div>
    <?php endif; ?>
  </div>

  <div class="card chart-card">
    <div class="mb-4">
      <h3 class="chart-title">Distribusi per Unit</h3>
      <span class="text-xs text-muted">Bagian / Bidang</span>
    </div>
    <?php if ($hasAnyUnitVisit): ?>
      <div class="chart-container"><canvas id="unitChart"></canvas></div>
    <?php else: ?>
      <div class="text-center text-muted py-8 text-sm">Belum ada data unit.</div>
    <?php endif; ?>
  </div>

  <div class="card chart-card">
    <div class="mb-4">
      <h3 class="chart-title">Kategori Kunjungan</h3>
      <span class="text-xs text-muted">Berdasarkan keperluan</span>
    </div>
    <?php if (count($typeCounts) > 0): ?>
      <div class="chart-container"><canvas id="typeChart"></canvas></div>
    <?php else: ?>
      <div class="text-center text-muted py-8 text-sm">Belum ada data kategori.</div>
    <?php endif; ?>
  </div>
</div>

<!-- Live Tables -->
<div class="tables-grid">
  <div class="card table-card">
    <div class="flex justify-between items-center mb-3">
      <h3 class="card-title">Tamu Sedang di Lokasi</h3>
      <span class="badge badge-warning"><?= count($activeVisits) ?> Orang</span>
    </div>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Tamu</th>
            <th>Unit Dituju</th>
            <th>Masuk</th>
            <th class="text-right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($activeVisits as $v): ?>
            <tr>
              <td>
                <div class="guest-cell">
                  <?php if (!empty($v['guest_photo'])): ?>
                    <img src="../<?= e($v['guest_photo']) ?>" alt="Foto Tamu" class="guest-thumb" />
                  <?php else: ?>
                    <div class="guest-thumb-fallback"><?= e(strtoupper(substr($v['guest_name'], 0, 1))) ?></div>
                  <?php endif; ?>
                  <div>
                    <div class="font-medium" style="color:var(--slate-800);"><?= e($v['guest_name']) ?></div>
                    <div class="text-xs text-muted"><?= e($v['guest_institution']) ?></div>
                  </div>
                </div>
              </td>
              <td class="text-xs"><?= e($v['target_unit']) ?></td>
              <td class="text-xs text-muted"><?= e(formatTimeWib($v['check_in_time'])) ?> WIB</td>
              <td class="text-right">
                <form method="POST" class="inline-checkout-form" data-guest="<?= e($v['guest_name']) ?>">
                  <input type="hidden" name="checkout_id" value="<?= e($v['id']) ?>" />
                  <button type="submit" class="btn btn-primary btn-xs">Check-out</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($activeVisits)): ?>
            <tr>
              <td colspan="4" class="text-center text-muted py-6 text-sm">Tidak ada tamu yang sedang berkunjung saat ini.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card table-card">
    <div class="flex justify-between items-center mb-3">
      <h3 class="card-title">Kunjungan Terbaru</h3>
      <a href="visits.php" class="btn btn-outline btn-xs">Lihat Semua &rarr;</a>
    </div>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Nama &amp; Instansi</th>
            <th>Tujuan</th>
            <th>Waktu</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentVisits as $v): ?>
            <tr>
              <td>
                <div class="guest-cell">
                  <?php if (!empty($v['guest_photo'])): ?>
                    <img src="../<?= e($v['guest_photo']) ?>" alt="Foto Tamu" class="guest-thumb" />
                  <?php else: ?>
                    <div class="guest-thumb-fallback"><?= e(strtoupper(substr($v['guest_name'], 0, 1))) ?></div>
                  <?php endif; ?>
                  <div>
                    <div class="font-medium" style="color:var(--slate-800);"><?= e($v['guest_name']) ?></div>
                    <div class="text-xs text-muted"><?= e($v['guest_institution']) ?></div>
                  </div>
                </div>
              </td>
              <td class="text-xs"><?= e($v['target_unit']) ?></td>
              <td class="text-xs text-muted"><?= e(formatTimeWib($v['check_in_time'])) ?></td>
              <td>
                <span class="badge <?= $v['status'] === 'Selesai' ? 'badge-success' : 'badge-warning' ?>">
                  <?= e($v['status']) ?>
                </span>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($recentVisits)): ?>
            <tr>
              <td colspan="4" class="text-center text-muted py-6 text-sm">Belum ada aktivitas kunjungan terbaru.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php
$palette = ['#2563eb', '#0b1120', '#1d4ed8', '#3b82f6', '#334155', '#60a5fa', '#1e40af', '#93c5fd'];
$extraFooterHtml = '<script src="../assets/vendor/chart.umd.min.js"></script><script>
  if (window.Chart) {
    Chart.defaults.font.family = "\'Poppins\', -apple-system, BlinkMacSystemFont, \'Segoe UI\', sans-serif";
    Chart.defaults.color = "#475569";
  }
  var palette = ' . json_encode($palette) . ';
  var timeCanvas = document.getElementById("timeChart");
  if (timeCanvas) {
    new Chart(timeCanvas, {
      type: ' . ($selectedMonth === 'all' ? '"bar"' : '"line"') . ',
      data: {
        labels: ' . json_encode($timeLabels) . ',
        datasets: [{
          label: "Kunjungan",
          data: ' . json_encode($timeValues) . ',
          backgroundColor: ' . ($selectedMonth === 'all' ? '"#2563eb"' : '"rgba(37, 99, 235, 0.14)"') . ',
          borderColor: "#2563eb",
          borderRadius: 6,
          fill: true,
          tension: 0.35
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          x: { grid: { display: false } },
          y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: "#f1f5f9" } }
        }
      }
    });
  }

  var unitCanvas = document.getElementById("unitChart");
  if (unitCanvas) {
    var unitLabels = ' . json_encode(array_keys($unitCounts)) . ';
    var unitVals = ' . json_encode(array_values($unitCounts)) . ';
    new Chart(unitCanvas, {
      type: "doughnut",
      data: {
        labels: unitLabels,
        datasets: [{
          data: unitVals,
          backgroundColor: palette.slice(0, unitLabels.length),
          borderWidth: 2,
          borderColor: "#ffffff"
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: "65%",
        plugins: { legend: { position: "bottom", labels: { boxWidth: 10, font: { size: 10 }, padding: 10 } } }
      }
    });
  }

  var typeCanvas = document.getElementById("typeChart");
  if (typeCanvas) {
    var typeLabels = ' . json_encode(array_keys($typeCounts)) . ';
    var typeVals = ' . json_encode(array_values($typeCounts)) . ';
    new Chart(typeCanvas, {
      type: "pie",
      data: {
        labels: typeLabels,
        datasets: [{
          data: typeVals,
          backgroundColor: palette.slice().reverse().slice(0, typeLabels.length),
          borderWidth: 2,
          borderColor: "#ffffff"
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: "bottom", labels: { boxWidth: 10, font: { size: 10 }, padding: 10 } } }
      }
    });
  }

  document.querySelectorAll(".inline-checkout-form").forEach(function (form) {
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      var guest = form.getAttribute("data-guest");
      openConfirmModal({
        title: "Konfirmasi Check-out",
        message: "Lakukan check-out untuk tamu " + guest + "?",
        confirmText: "Ya, Check-out",
        variant: "warning",
        onConfirm: function () { form.submit(); }
      });
    });
  });
</script>';
include dirname(__DIR__) . '/includes/admin_footer.php';
?>
