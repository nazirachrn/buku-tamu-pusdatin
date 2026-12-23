<?php
require_once __DIR__ . '/config/database.php';

$hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$bulan = [
    1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];
$tanggalIndo = $hari[(int)date('w')] . ', ' . date('j') . ' ' . $bulan[(int)date('n')] . ' ' . date('Y');

$lookupError = '';
$lookupTicket = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lookup_ticket'])) {
    $lookupTicket = strtoupper(trim((string)$_POST['lookup_ticket']));
    if ($lookupTicket === '') {
        $lookupError = 'Masukkan nomor tiket E-Pass Anda terlebih dahulu.';
    } else {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT `id` FROM `visits` WHERE `visit_number` = ? LIMIT 1");
        $stmt->execute([$lookupTicket]);
        $found = $stmt->fetch();
        if ($found) {
            header('Location: success.php?id=' . urlencode($found['id']));
            exit;
        }
        $lookupError = 'Nomor tiket "' . $lookupTicket . '" tidak ditemukan. Periksa kembali nomor tiket Anda.';
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="icon" type="image/png" href="assets/img/digiportasi-logo-only.png" />
  <title>Buku Tamu Digital - Pusat Data dan Teknologi Informasi Kemenhub RI</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="assets/css/style.css" />
</head>
<body>
  <div class="split-shell">
    <!-- Kiri: Foto & Sambutan Singkat -->
    <section class="hero-panel">
      <div class="hero-brand">
        <div class="hero-logo-box">
          <img src="assets/img/digiportasi-logo-only.png" alt="Logo DIGIPORTASI" />
        </div>
        <div>
          <div class="hero-brand-name">DIGIPORTASI</div>
          <div class="hero-brand-sub">Pusdatin &bull; Kemenhub RI</div>
        </div>
      </div>

      <div class="hero-center">
        <h1 class="hero-title">Selamat Datang</h1>
        <p class="hero-org">Pusat Data dan Teknologi Informasi Kementerian Perhubungan RI</p>
      </div>

      <div>
        <div class="clock-pill">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
          </svg>
          <span id="guestLiveClock"><?= e($tanggalIndo) ?> &bull; <?= date('H:i:s') ?> WIB</span>
        </div>
      </div>
    </section>

    <!-- Kanan: Kartu Pilihan Layanan -->
    <section class="action-panel">
      <div class="action-main">
        <div class="action-eyebrow">Buku Tamu Digital</div>
        <h2 class="action-title">Silakan Pilih Layanan</h2>
        <p class="action-sub">Pilih menu di bawah ini untuk memulai atau memeriksa kunjungan Anda.</p>

        <div class="service-cards">
          <a href="register.php" class="service-card primary">
            <div class="service-card-left">
              <span class="service-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                  <circle cx="9" cy="7" r="4"/>
                  <line x1="19" x2="19" y1="8" y2="14"/>
                  <line x1="22" x2="16" y1="11" y2="11"/>
                </svg>
              </span>
              <div>
                <div class="service-title">Daftar Kunjungan Baru</div>
                <div class="service-desc">Isi buku tamu &amp; buat E-Pass QR</div>
              </div>
            </div>
            <svg class="service-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <line x1="5" x2="19" y1="12" y2="12"/><polyline points="12 5 19 12 12 19"/>
            </svg>
          </a>

          <button type="button" id="openLookupBtn" class="service-card">
            <div class="service-card-left">
              <span class="service-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <rect x="3" y="3" width="7" height="7" rx="1"/>
                  <rect x="14" y="3" width="7" height="7" rx="1"/>
                  <rect x="3" y="14" width="7" height="7" rx="1"/>
                  <path d="M14 14h3v3h-3z"/><path d="M17 17h4v4h-4z"/>
                </svg>
              </span>
              <div>
                <div class="service-title">Lihat E-Pass Saya</div>
                <div class="service-desc">Cari ulang tiket yang sudah terdaftar</div>
              </div>
            </div>
            <svg class="service-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <line x1="5" x2="19" y1="12" y2="12"/><polyline points="12 5 19 12 12 19"/>
            </svg>
          </button>
        </div>
      </div>

      <footer class="action-footer">
        <span>Petugas / Admin?</span>
        <a href="admin/login.php" class="admin-pill-link">Portal Admin &rarr;</a>
      </footer>
    </section>
  </div>

  <!-- Modal Cek Ulang E-Pass -->
  <div id="lookupModal" class="modal-overlay <?= $lookupError !== '' ? '' : 'hidden' ?>" role="dialog" aria-modal="true" aria-labelledby="lookupModalTitle">
    <div class="modal-container" style="max-width:420px;">
      <div style="height:5px;background:linear-gradient(90deg,var(--black-900) 0%,var(--primary-600) 100%);"></div>
      <div class="modal-header">
        <h3 id="lookupModalTitle" style="font-size:1.02rem;font-weight:700;color:var(--black-900);">Cek Ulang E-Pass</h3>
        <button type="button" class="btn-close" id="closeLookupBtn" aria-label="Tutup">&times;</button>
      </div>
      <form method="POST">
        <div class="modal-body">
          <p class="text-sm text-muted mb-3">
            Masukkan nomor tiket kunjungan Anda untuk menampilkan kembali E-Pass QR.
          </p>
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label" for="lookup_ticket">Nomor Tiket E-Pass</label>
            <input
              id="lookup_ticket"
              name="lookup_ticket"
              type="text"
              class="form-control <?= $lookupError !== '' ? 'input-error' : '' ?>"
              value="<?= e($lookupTicket) ?>"
              placeholder="Contoh: PUS-20261223-123"
              required
            />
            <?php if ($lookupError !== ''): ?>
              <p class="field-error"><?= e($lookupError) ?></p>
            <?php endif; ?>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline btn-sm" id="cancelLookupBtn">Batal</button>
          <button type="submit" class="btn btn-primary btn-sm">Buka E-Pass</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    (function () {
      var el = document.getElementById('guestLiveClock');
      var hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
      var bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
      function tick() {
        if (!el) return;
        var now = new Date();
        var hh = String(now.getHours()).padStart(2, '0');
        var mm = String(now.getMinutes()).padStart(2, '0');
        var ss = String(now.getSeconds()).padStart(2, '0');
        el.textContent = hari[now.getDay()] + ', ' + now.getDate() + ' ' + bulan[now.getMonth()] + ' ' + now.getFullYear() + ' • ' + hh + ':' + mm + ':' + ss + ' WIB';
      }
      tick();
      setInterval(tick, 1000);

      var modal = document.getElementById('lookupModal');
      var openBtn = document.getElementById('openLookupBtn');
      var closeBtn = document.getElementById('closeLookupBtn');
      var cancelBtn = document.getElementById('cancelLookupBtn');
      var input = document.getElementById('lookup_ticket');
      function closeLookup() { if (modal) modal.classList.add('hidden'); }
      if (openBtn) {
        openBtn.addEventListener('click', function () {
          modal.classList.remove('hidden');
          if (input) input.focus();
        });
      }
      if (closeBtn) closeBtn.addEventListener('click', closeLookup);
      if (cancelBtn) cancelBtn.addEventListener('click', closeLookup);
      if (modal) {
        modal.addEventListener('click', function (e) {
          if (e.target === modal) closeLookup();
        });
      }
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeLookup();
      });
    })();
  </script>
</body>
</html>
