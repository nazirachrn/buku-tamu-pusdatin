<?php
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';

if (isAdminLoggedIn()) {
    header('Location: index.php');
    exit;
}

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
    body {
      min-height: 100vh;
      background-color: var(--black-950);
      background-image:
        linear-gradient(135deg, rgba(7, 11, 18, 0.58) 0%, rgba(23, 37, 84, 0.48) 55%, rgba(29, 78, 216, 0.38) 100%),
        url('../assets/img/foto-hd.jpg');
      background-size: cover;
      background-position: center;
      background-repeat: no-repeat;
      background-attachment: fixed;
    }
    .admin-login { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.5rem; }
    .login-card {
      width: 100%; max-width: 430px; padding: 0;
      border-radius: var(--radius-xl);
      background: rgba(255, 255, 255, 0.96);
      backdrop-filter: blur(8px);
      border: 1px solid rgba(255, 255, 255, 0.25);
      box-shadow: 0 24px 50px rgba(7, 11, 18, 0.45);
      overflow: hidden;
    }
    .login-accent-bar { height: 6px; background: linear-gradient(90deg, var(--black-900) 0%, var(--primary-600) 55%, var(--primary-500) 100%); }
    .login-body { padding: 2.15rem 2rem 1.85rem; }
    .login-header { text-align: center; margin-bottom: 1.65rem; }
    .logo-wrap {
      display: inline-flex; align-items: center; justify-content: center;
      padding: 0.6rem 0.85rem; border-radius: var(--radius-md);
      background: var(--slate-50); border: 1px solid var(--border-color); margin-bottom: 0.85rem;
    }
    .logo-image { height: 46px; width: auto; max-width: 100%; object-fit: contain; }
    .login-badge {
      display: inline-block;
      font-size: 0.68rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.07em;
      color: var(--primary-700);
      background: var(--primary-50);
      border: 1px solid var(--primary-200);
      padding: 0.24rem 0.85rem;
      border-radius: var(--radius-full);
      margin-bottom: 0.75rem;
    }
    .login-title {
      font-size: 1.65rem;
      font-weight: 800;
      color: var(--black-900);
      letter-spacing: -0.02em;
      line-height: 1.2;
      margin-bottom: 0.45rem;
    }
    .login-subtitle {
      font-size: 0.82rem;
      color: var(--text-muted);
      line-height: 1.6;
      max-width: 32ch;
      margin: 0 auto;
    }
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
    .guest-return { margin-top: 1.5rem; padding-top: 1.15rem; border-top: 1px solid var(--border-subtle); text-align: center; }
    .return-link { font-size: 0.82rem; font-weight: 500; color: var(--black-900); }
    .return-link:hover { color: var(--primary-600); }
  </style>
</head>
<body>
  <div class="admin-login">
    <div class="card login-card">
      <div class="login-accent-bar"></div>
      <div class="login-body">
      <div class="login-header">
        <div class="logo-wrap">
          <img src="../assets/img/digiportasi-logo-only.png" alt="Logo DIGIPORTASI" class="logo-image" />
        </div>
        <div><span class="login-badge">Portal Admin &bull; Pusdatin Kemenhub</span></div>
        <h1 class="login-title">Selamat Datang, Admin</h1>
        <p class="login-subtitle">Masuk untuk mengelola kunjungan tamu dan verifikasi E-Pass.</p>
      </div>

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

        <button type="submit" class="btn btn-primary btn-lg w-full mt-2">Masuk</button>
      </form>

      <div class="guest-return">
        <a href="../index.php" class="return-link">&larr; Kembali ke Halaman Tamu</a>
      </div>
      </div>
    </div>
  </div>

  <script>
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
  </script>
</body>
</html>
