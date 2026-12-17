<?php
require_once __DIR__ . '/config/database.php';

$hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$bulan = [
    1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];
$tanggalIndo = $hari[(int)date('w')] . ', ' . date('j') . ' ' . $bulan[(int)date('n')] . ' ' . date('Y');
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
  <style>
    body {
      min-height: 100vh;
      background-color: var(--black-950);
      background-image:
        linear-gradient(135deg, rgba(7, 11, 18, 0.58) 0%, rgba(23, 37, 84, 0.48) 55%, rgba(29, 78, 216, 0.38) 100%),
        url('assets/img/foto-hd.jpg');
      background-size: cover;
      background-position: center;
      background-repeat: no-repeat;
      background-attachment: fixed;
    }
    .guest-home {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 1.5rem;
    }
    .home-card {
      width: 100%;
      max-width: 510px;
      background: rgba(255, 255, 255, 0.97);
      backdrop-filter: blur(8px);
      border: 1px solid rgba(255, 255, 255, 0.28);
      border-radius: var(--radius-xl);
      box-shadow: 0 24px 50px rgba(7, 11, 18, 0.45);
      overflow: hidden;
      text-align: center;
    }
    .home-accent-bar {
      height: 6px;
      background: linear-gradient(90deg, var(--black-900) 0%, var(--primary-600) 55%, var(--primary-500) 100%);
    }
    .home-card-body {
      padding: 2.25rem 2.25rem 1.85rem;
    }
    .logo-wrap {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 0.65rem 0.9rem;
      border-radius: var(--radius-lg);
      background: var(--slate-50);
      border: 1px solid var(--border-color);
      margin-bottom: 1.15rem;
    }
    .logo-image {
      height: 50px;
      width: auto;
      max-width: 100%;
      object-fit: contain;
    }
    .agency-pill {
      display: inline-block;
      font-size: 0.68rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      color: var(--primary-700);
      background: var(--primary-50);
      border: 1px solid var(--primary-200);
      padding: 0.26rem 0.9rem;
      border-radius: var(--radius-full);
      margin-bottom: 0.85rem;
    }
    .main-title {
      font-size: 1.9rem;
      font-weight: 800;
      color: var(--black-900);
      letter-spacing: -0.02em;
      line-height: 1.15;
      margin-bottom: 0.35rem;
    }
    .sub-org {
      font-size: 0.94rem;
      font-weight: 600;
      color: var(--primary-600);
      line-height: 1.4;
      margin-bottom: 0.9rem;
    }
    .desc {
      font-size: 0.85rem;
      font-weight: 400;
      color: var(--text-muted);
      line-height: 1.65;
      max-width: 38ch;
      margin: 0 auto 1.6rem;
    }
    .steps-strip {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 0.55rem;
      margin-bottom: 1.65rem;
    }
    .step-pill {
      background: var(--slate-50);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-md);
      padding: 0.65rem 0.5rem;
      text-align: center;
    }
    .step-num {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 22px;
      height: 22px;
      border-radius: 50%;
      background: var(--black-900);
      color: #ffffff;
      font-size: 0.7rem;
      font-weight: 600;
      margin-bottom: 0.3rem;
    }
    .step-text {
      display: block;
      font-size: 0.73rem;
      font-weight: 500;
      color: var(--black-900);
      line-height: 1.25;
    }
    .cta-hint {
      margin-top: 0.85rem;
      font-size: 0.76rem;
      color: var(--slate-500);
    }
    .footer-section {
      margin-top: 1.75rem;
      padding-top: 1.15rem;
      border-top: 1px solid var(--border-subtle);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.75rem;
      font-size: 0.78rem;
    }
    .footer-date { color: var(--slate-500); }
    .admin-link {
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
      color: var(--black-900);
      font-weight: 600;
      padding: 0.3rem 0.65rem;
      border-radius: var(--radius-sm);
      background: var(--slate-100);
    }
    .admin-link:hover { background: var(--primary-50); color: var(--primary-700); }
    @media (max-width: 480px) {
      .home-card-body { padding: 1.85rem 1.35rem 1.5rem; }
      .steps-strip { grid-template-columns: 1fr; }
      .step-pill { display: flex; align-items: center; gap: 0.6rem; text-align: left; padding: 0.55rem 0.75rem; }
      .step-num { margin-bottom: 0; flex-shrink: 0; }
      .footer-section { flex-direction: column; gap: 0.55rem; }
    }
  </style>
</head>
<body>
  <div class="guest-home">
    <div class="home-card">
      <div class="home-accent-bar"></div>
      <div class="home-card-body">
        <div class="logo-wrap">
          <img src="assets/img/digiportasi-logo-only.png" alt="Logo DIGIPORTASI" class="logo-image" />
        </div>

        <div><span class="agency-pill">Buku Tamu Digital</span></div>
        <h1 class="main-title">Selamat Datang</h1>
        <p class="sub-org">Pusat Data dan Teknologi Informasi &bull; Kemenhub RI</p>
        <p class="desc">
          Silakan isi buku tamu dan ambil foto kehadiran untuk mendapatkan E-Pass kunjungan Anda.
        </p>

        <div class="steps-strip">
          <div class="step-pill">
            <span class="step-num">1</span>
            <span class="step-text">Isi Data Diri</span>
          </div>
          <div class="step-pill">
            <span class="step-num">2</span>
            <span class="step-text">Foto Kehadiran</span>
          </div>
          <div class="step-pill">
            <span class="step-num">3</span>
            <span class="step-text">Dapat E-Pass QR</span>
          </div>
        </div>

        <a href="register.php" class="btn btn-primary btn-lg w-full">
          Isi Buku Tamu Sekarang &rarr;
        </a>

        <p class="cta-hint">Proses cepat &bull; Estimasi &plusmn; 1 menit</p>

        <footer class="footer-section">
          <span id="guestLiveClock" class="footer-date"><?= e($tanggalIndo) ?> &bull; <?= date('H:i:s') ?> WIB</span>
          <a href="admin/login.php" class="admin-link">Portal Admin &rarr;</a>
        </footer>
      </div>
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
    })();
  </script>
</body>
</html>
