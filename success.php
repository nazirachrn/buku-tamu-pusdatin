<?php
require_once __DIR__ . '/config/database.php';

$visitId = isset($_GET['id']) ? trim((string)$_GET['id']) : '';
$visit = null;

if ($visitId !== '') {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM `visits` WHERE `id` = ? OR `visit_number` = ? LIMIT 1");
    $stmt->execute([$visitId, $visitId]);
    $visit = $stmt->fetch();
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="icon" type="image/png" href="assets/img/digiportasi-logo-only.png" />
  <title>E-Pass Kunjungan - Buku Tamu Digital Pusdatin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="assets/css/style.css" />
  <style>
    body {
      background:
        radial-gradient(circle at 15% 15%, rgba(37, 99, 235, 0.1) 0%, transparent 42%),
        #f4f7fb;
    }
    .guest-success {
      min-height: 100vh; display: flex; align-items: center; justify-content: center;
      padding: 2rem 1.25rem;
    }
    .success-card {
      width: 100%; max-width: 470px; padding: 2rem;
      border-radius: var(--radius-xl); box-shadow: var(--shadow-md); text-align: center;
    }
    .success-header { margin-bottom: 1.4rem; }
    .success-icon {
      width: 50px; height: 50px; border-radius: 50%;
      background: var(--primary-500); color: #ffffff;
      display: flex; align-items: center; justify-content: center;
      margin: 0 auto 0.85rem; font-size: 1.4rem; font-weight: 700;
      box-shadow: 0 6px 16px rgba(37, 99, 235, 0.28);
    }
    .success-title { font-size: 1.35rem; font-weight: 700; color: var(--black-900); margin-bottom: 0.3rem; }
    .success-subtitle { font-size: 0.84rem; color: var(--text-muted); }

    .pass-container {
      background: #ffffff; border: 1.5px solid var(--border-color);
      border-radius: var(--radius-lg); overflow: hidden; text-align: left;
    }
    .pass-header {
      display: flex; align-items: center; justify-content: space-between;
      padding: 0.85rem 1.15rem;
      background: linear-gradient(135deg, var(--black-900) 0%, var(--primary-800) 100%);
      color: #ffffff;
    }
    .pass-logo { height: 22px; width: 22px; object-fit: contain; background: #ffffff; padding: 2px; border-radius: 5px; }
    .pass-org { font-size: 0.72rem; font-weight: 700; color: #ffffff; letter-spacing: 0.04em; }
    .visit-number {
      font-size: 0.76rem; font-weight: 600; color: #ffffff;
      background: rgba(255, 255, 255, 0.16); padding: 0.22rem 0.6rem;
      border-radius: var(--radius-sm); font-family: 'Poppins', monospace;
    }
    .pass-body { padding: 1.15rem; }
    .pass-guest-badge {
      display: flex; align-items: center; gap: 0.85rem;
      padding: 0.75rem 0.9rem; background: var(--slate-50);
      border: 1px solid var(--border-color); border-radius: var(--radius-md);
      margin-bottom: 0.9rem;
    }
    .pass-guest-photo {
      width: 54px; height: 54px; border-radius: var(--radius-md);
      object-fit: cover; border: 2px solid var(--primary-200); flex-shrink: 0;
    }
    .pass-guest-meta { display: flex; flex-direction: column; min-width: 0; }
    .pass-guest-name { font-size: 0.92rem; font-weight: 600; color: var(--black-900); line-height: 1.25; }
    .pass-guest-inst { font-size: 0.76rem; color: var(--text-muted); }

    .qr-box { display: flex; flex-direction: column; align-items: center; padding: 0.5rem 0 1rem; }
    .qr-inner {
      padding: 12px; background: #ffffff; border: 1.5px solid var(--primary-100);
      border-radius: var(--radius-md); margin-bottom: 0.55rem;
      display: flex; align-items: center; justify-content: center;
    }
    .qr-hint { font-size: 0.74rem; color: var(--text-muted); }

    .ticket-details { border-top: 1px solid var(--border-color); padding-top: 0.5rem; }
    .ticket-row {
      display: flex; justify-content: space-between; padding: 0.55rem 0;
      border-bottom: 1px solid var(--border-subtle); gap: 1rem;
    }
    .ticket-row.border-none { border-bottom: none; padding-bottom: 0; }
    .ticket-col { display: flex; flex-direction: column; }
    .ticket-label { font-size: 0.7rem; font-weight: 500; color: var(--slate-400); margin-bottom: 1px; }
    .ticket-val { font-size: 0.84rem; color: var(--black-900); }

    .pass-thankyou {
      margin-top: 0.95rem; padding-top: 0.8rem;
      border-top: 1px dashed var(--border-color);
      text-align: center; font-size: 0.74rem; color: var(--text-muted);
    }
    .action-buttons { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-top: 1.25rem; }
    .home-action { margin-top: 1rem; }
    .btn-text {
      background: none; border: none; color: var(--black-900);
      font-family: inherit; font-size: 0.84rem; font-weight: 500;
      cursor: pointer; padding: 0.45rem 0.85rem; border-radius: var(--radius-md);
      display: inline-block;
    }
    .btn-text:hover { color: var(--primary-700); background: var(--primary-50); }

    @media (max-width: 480px) {
      .success-card { padding: 1.5rem 1.25rem; }
      .action-buttons { grid-template-columns: 1fr; }
    }
    @media print {
      .guest-success { background: #ffffff; padding: 0; }
      .action-buttons, .home-action, #thankYouModal { display: none !important; }
      .success-card { box-shadow: none; border: none; max-width: 100%; }
    }
    .popup-hero-icon {
      width: 58px; height: 58px; border-radius: 50%;
      background: linear-gradient(135deg, var(--primary-500), var(--primary-700));
      color: #ffffff; display: inline-flex; align-items: center; justify-content: center;
      margin: 0 auto 0.9rem; box-shadow: 0 8px 20px rgba(37, 99, 235, 0.28);
    }
    .popup-ticket-pill {
      display: inline-block; margin-top: 0.75rem;
      font-size: 0.8rem; font-weight: 600; color: var(--primary-700);
      background: var(--primary-50); border: 1px solid var(--primary-200);
      padding: 0.3rem 0.85rem; border-radius: var(--radius-full);
    }
  </style>
</head>
<body>
  <div class="guest-success">
    <div class="card success-card">
      <div class="success-header">
        <div class="success-icon">&#10003;</div>
        <h1 class="success-title">Terima Kasih Telah Berkunjung</h1>
        <p class="success-subtitle">
          Selamat datang di Pusat Data dan Teknologi Informasi Kementerian Perhubungan RI. Registrasi Anda berhasil — silakan simpan atau tunjukkan E-Pass ini kepada petugas.
        </p>
      </div>

      <?php if ($visit): ?>
        <div id="pass-ticket-card" class="pass-container">
          <div class="pass-header">
            <div class="flex items-center gap-2">
              <img src="assets/img/digiportasi-logo-only.png" alt="Logo DIGIPORTASI" class="pass-logo" />
              <span class="pass-org">PUSDATIN KEMENHUB RI</span>
            </div>
            <span class="visit-number"><?= e($visit['visit_number']) ?></span>
          </div>

          <div class="pass-body">
          <?php if (!empty($visit['guest_photo'])): ?>
            <div class="pass-guest-badge">
              <img src="<?= e($visit['guest_photo']) ?>" alt="Foto Tamu" class="pass-guest-photo" />
              <div class="pass-guest-meta">
                <span class="pass-guest-name"><?= e($visit['guest_name']) ?></span>
                <span class="pass-guest-inst"><?= e($visit['guest_institution']) ?></span>
              </div>
            </div>
          <?php endif; ?>

          <div class="qr-box">
            <div class="qr-inner">
              <div id="qrcodeCanvas"></div>
            </div>
            <span class="qr-hint">Scan QR Code saat verifikasi &amp; check-out</span>
          </div>

          <div class="ticket-details">
            <div class="ticket-row">
              <div class="ticket-col">
                <span class="ticket-label">Nama Pengunjung</span>
                <span class="ticket-val font-semibold"><?= e($visit['guest_name']) ?></span>
              </div>
              <div class="ticket-col text-right">
                <span class="ticket-label">Jam Masuk</span>
                <span class="ticket-val font-semibold text-primary"><?= e(formatTimeWib($visit['check_in_time'])) ?> WIB</span>
              </div>
            </div>

            <div class="ticket-row">
              <div class="ticket-col">
                <span class="ticket-label">Instansi</span>
                <span class="ticket-val"><?= e($visit['guest_institution']) ?></span>
              </div>
              <div class="ticket-col text-right">
                <span class="ticket-label">Kategori</span>
                <span class="ticket-val"><?= e($visit['visit_type']) ?></span>
              </div>
            </div>

            <div class="ticket-row">
              <div class="ticket-col">
                <span class="ticket-label">Unit Tujuan</span>
                <span class="ticket-val font-medium"><?= e($visit['target_unit']) ?></span>
              </div>
              <?php if (!empty($visit['target_person'])): ?>
                <div class="ticket-col text-right">
                  <span class="ticket-label">Pegawai Ditemui</span>
                  <span class="ticket-val"><?= e($visit['target_person']) ?></span>
                </div>
              <?php endif; ?>
            </div>

            <?php if (!empty($visit['visit_purpose'])): ?>
              <div class="ticket-row border-none">
                <div class="ticket-col" style="width:100%;">
                  <span class="ticket-label">Keperluan</span>
                  <span class="ticket-val text-muted"><?= e($visit['visit_purpose']) ?></span>
                </div>
              </div>
            <?php endif; ?>
          </div>

          <p class="pass-thankyou">
            Terima kasih atas kunjungan Anda. Semoga pelayanan kami bermanfaat.
          </p>
          </div>
        </div>

        <div class="action-buttons">
          <button type="button" class="btn btn-primary w-full" id="downloadPngBtn">Simpan (PNG)</button>
          <button type="button" class="btn btn-outline w-full" onclick="window.print()">Cetak / PDF</button>
        </div>

        <div class="home-action">
          <a href="index.php" class="btn-text">Selesai &amp; Kembali ke Beranda</a>
        </div>
      <?php else: ?>
        <div class="py-8 text-center text-danger text-sm">
          Data kunjungan tidak ditemukan atau telah kedaluwarsa.
        </div>
        <div class="home-action">
          <a href="index.php" class="btn btn-outline btn-sm">Kembali ke Beranda</a>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($visit): ?>
    <div id="thankYouModal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="thankYouModalTitle">
      <div class="modal-container" style="max-width:440px;">
        <div style="height:6px;background:linear-gradient(90deg, var(--black-900) 0%, var(--primary-600) 55%, var(--primary-500) 100%);"></div>
        <div class="modal-header" style="border-bottom:none;padding:0.9rem 1.15rem 0;">
          <span class="badge badge-warning">Check-in Berhasil</span>
          <button type="button" class="btn-close" id="closeThankYouBtn" aria-label="Tutup">&times;</button>
        </div>
        <div class="modal-body text-center" style="padding:0.4rem 1.5rem 1.35rem;">
          <div class="popup-hero-icon">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <polyline points="20 6 9 17 4 12"/>
            </svg>
          </div>
          <h2 id="thankYouModalTitle" style="font-size:1.3rem;font-weight:700;color:var(--black-900);margin-bottom:0.35rem;">
            Terima Kasih Telah Berkunjung!
          </h2>
          <p class="text-sm text-muted" style="line-height:1.55;">
            Data kunjungan Anda sudah tercatat di <strong style="color:var(--primary-700);">Pusdatin Kemenhub RI</strong>.
          </p>

          <div class="popup-summary-card">
            <div class="popup-summary-row">
              <span class="popup-summary-lbl">Nama Tamu</span>
              <span class="popup-summary-val"><?= e($visit['guest_name']) ?></span>
            </div>
            <div class="popup-summary-row">
              <span class="popup-summary-lbl">No. Tiket E-Pass</span>
              <span class="popup-summary-val text-primary"><?= e($visit['visit_number']) ?></span>
            </div>
            <div class="popup-summary-row">
              <span class="popup-summary-lbl">Unit Tujuan</span>
              <span class="popup-summary-val"><?= e($visit['target_unit']) ?></span>
            </div>
            <div class="popup-summary-row">
              <span class="popup-summary-lbl">Waktu Masuk</span>
              <span class="popup-summary-val"><?= e(formatTimeWib($visit['check_in_time'])) ?> WIB</span>
            </div>
          </div>

          <p class="text-xs text-muted mt-3">
            Simpan E-Pass Anda dan tunjukkan QR Code saat verifikasi atau check-out.
          </p>
        </div>
        <div class="modal-footer" style="flex-direction:column;gap:0.55rem;padding:1rem 1.5rem 1.35rem;background:#ffffff;border-top:1px solid var(--border-subtle);">
          <button type="button" class="btn btn-primary btn-lg w-full" id="acceptThankYouBtn">Lihat E-Pass QR Saya</button>
          <button type="button" class="btn btn-outline w-full" id="popupDownloadBtn">Unduh E-Pass (PNG)</button>
        </div>
      </div>
    </div>

    <script src="assets/vendor/qrcode.min.js"></script>
    <script src="assets/vendor/html2canvas.min.js"></script>
    <script src="assets/js/ui.js"></script>
    <script>
      (function () {
        var thankYouModal = document.getElementById('thankYouModal');
        function closeThankYouModal() {
          if (thankYouModal) thankYouModal.classList.add('hidden');
        }
        var closeBtn = document.getElementById('closeThankYouBtn');
        var acceptBtn = document.getElementById('acceptThankYouBtn');
        var popupDownloadBtn = document.getElementById('popupDownloadBtn');
        if (closeBtn) closeBtn.addEventListener('click', closeThankYouModal);
        if (acceptBtn) {
          acceptBtn.addEventListener('click', closeThankYouModal);
          acceptBtn.focus();
        }
        if (popupDownloadBtn) {
          popupDownloadBtn.addEventListener('click', function () {
            closeThankYouModal();
            var mainDl = document.getElementById('downloadPngBtn');
            if (mainDl) mainDl.click();
          });
        }
        if (thankYouModal) {
          thankYouModal.addEventListener('click', function (e) {
            if (e.target === thankYouModal) closeThankYouModal();
          });
        }
        document.addEventListener('keydown', function (e) {
          if (e.key === 'Escape') closeThankYouModal();
        });
      })();

      new QRCode(document.getElementById('qrcodeCanvas'), {
        text: <?= json_encode($visit['id']) ?>,
        width: 176,
        height: 176,
        colorDark: '#0b1120',
        colorLight: '#ffffff',
        correctLevel: QRCode.CorrectLevel.H
      });

      document.getElementById('downloadPngBtn').addEventListener('click', function () {
        var btn = this;
        var card = document.getElementById('pass-ticket-card');
        btn.disabled = true;
        btn.textContent = 'Menyimpan...';

        html2canvas(card, {
          scale: 3,
          backgroundColor: '#ffffff',
          useCORS: true
        }).then(function (canvas) {
          var link = document.createElement('a');
          link.href = canvas.toDataURL('image/png');
          link.download = 'E-Pass_<?= e($visit['visit_number']) ?>.png';
          link.click();
          showToast('E-Pass berhasil disimpan ke perangkat Anda.', 'success');
        }).catch(function () {
          showToast('Gagal mengunduh gambar. Gunakan tombol Cetak / PDF.', 'error');
        }).finally(function () {
          btn.disabled = false;
          btn.textContent = 'Simpan (PNG)';
        });
      });
    </script>
  <?php endif; ?>
</body>
</html>
