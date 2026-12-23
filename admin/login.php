<?php
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';

if (isAdminLoggedIn()) {
    header('Location: index.php');
    exit;
}

$hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$bulan = [
    1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];
$tanggalIndo = $hari[(int)date('w')] . ', ' . date('j') . ' ' . $bulan[(int)date('n')] . ' ' . date('Y');

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = isset($_POST['email']) ? trim((string)$_POST['email']) : '';
    $password = isset($_POST['password']) ? (string)$_POST['password'] : '';

    if ($email === '' || $password === '') {
        $error = 'Email dan kata sandi wajib diisi.';
    } else {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT * FROM `admins` WHERE `email` = ? LIMIT 1");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['is_admin'] = true;
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_email'] = $admin['email'];
            $_SESSION['admin_name'] = $admin['name'];

            logActivity('Login', 'Admin ' . $admin['email'] . ' login ke sistem', $admin['name']);
            header('Location: index.php');
            exit;
        } else {
            $error = 'Email atau kata sandi salah. Silakan periksa kembali.';
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="icon" type="image/png" href="../assets/img/digiportasi-logo-only.png" />
  <title>Masuk Admin - Buku Tamu Digital Pusdatin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../assets/css/style.css" />
  <style>
    .password-field { position: relative; display: flex; align-items: center; }
    .password-input { padding-right: 2.75rem; }
    .toggle-pwd-btn {
      position: absolute; right: 8px; background: none; border: none;
      color: var(--slate-500); display: inline-flex; align-items: center; justify-content: center;
      cursor: pointer; padding: 6px; border-radius: 6px; line-height: 0;
    }
    .toggle-pwd-btn:hover { color: var(--black-900); background-color: var(--primary-50); }
    .toggle-pwd-btn svg { width: 18px; height: 18px; }
    .error-msg {
      color: var(--danger-dark); font-size: 0.8rem;
      background-color: var(--danger-light); border: 1px solid #fecaca;
      padding: 0.65rem 0.85rem; border-radius: var(--radius-md); margin-bottom: 1rem;
    }
  </style>
</head>
<body>
  <div class="split-shell">
    <!-- Kiri: Foto & Identitas Portal Admin -->
    <section class="hero-panel">
      <div class="hero-brand">
        <div class="hero-logo-box">
          <img src="../assets/img/digiportasi-logo-only.png" alt="Logo DIGIPORTASI" />
        </div>
        <div>
          <div class="hero-brand-name">DIGIPORTASI</div>
          <div class="hero-brand-sub">Pusdatin &bull; Kemenhub RI</div>
        </div>
      </div>

      <div class="hero-center">
        <h1 class="hero-title">Selamat Datang, Admin</h1>
        <p class="hero-org">Portal Manajemen Buku Tamu Digital Pusdatin Kemenhub RI</p>
      </div>

      <div>
        <div class="clock-pill">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
          </svg>
          <span id="adminLoginClock"><?= e($tanggalIndo) ?> &bull; <?= date('H:i:s') ?> WIB</span>
        </div>
      </div>
    </section>

    <!-- Kanan: Form Masuk Admin -->
    <section class="action-panel">
      <div class="action-main">
        <div class="action-eyebrow">Portal Petugas</div>
        <h2 class="action-title">Masuk Admin</h2>
        <p class="action-sub">Masuk untuk mengelola kunjungan tamu dan verifikasi E-Pass.</p>

        <form method="POST">
          <div class="form-group">
            <label class="form-label" for="email">Email</label>
            <input
              id="email"
              name="email"
              type="email"
              class="form-control"
              value="<?= e($email) ?>"
              required
              placeholder="admin@pusdatin.go.id"
            />
          </div>

          <div class="form-group">
            <label class="form-label" for="password">Kata Sandi</label>
            <div class="password-field">
              <input
                id="password"
                name="password"
                type="password"
                class="form-control password-input"
                required
                placeholder="Masukkan kata sandi"
              />
              <button type="button" id="togglePwdBtn" class="toggle-pwd-btn" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi">
                <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                  <circle cx="12" cy="12" r="3"/>
                </svg>
                <svg id="eyeOffIcon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display:none;">
                  <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/>
                  <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/>
                  <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/>
                  <line x1="2" x2="22" y1="2" y2="22"/>
                </svg>
              </button>
            </div>
          </div>

          <?php if ($error !== ''): ?>
            <div class="error-msg"><?= e($error) ?></div>
          <?php endif; ?>

          <button type="submit" class="btn btn-primary btn-lg w-full mt-2">Masuk &rarr;</button>
        </form>
      </div>

      <footer class="action-footer">
        <span>Halaman Pengunjung</span>
        <a href="../index.php" class="admin-pill-link">&larr; Kembali ke Beranda</a>
      </footer>
    </section>
  </div>

  <script>
    (function () {
      var el = document.getElementById('adminLoginClock');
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

      var pwdInput = document.getElementById('password');
      var toggleBtn = document.getElementById('togglePwdBtn');
      var eyeIcon = document.getElementById('eyeIcon');
      var eyeOffIcon = document.getElementById('eyeOffIcon');
      toggleBtn.addEventListener('click', function () {
        var isPwd = pwdInput.type === 'password';
        pwdInput.type = isPwd ? 'text' : 'password';
        eyeIcon.style.display = isPwd ? 'none' : 'block';
        eyeOffIcon.style.display = isPwd ? 'block' : 'none';
        var label = isPwd ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi';
        toggleBtn.setAttribute('aria-label', label);
        toggleBtn.setAttribute('title', label);
      });
    })();
  </script>
</body>
</html>
