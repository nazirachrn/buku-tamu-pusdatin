<?php
require_once __DIR__ . '/config/database.php';

$pdo = getDB();
$units = $pdo->query("SELECT id, name FROM `units` WHERE `is_active` = 1 ORDER BY `id` ASC")->fetchAll();

$errors = [];
$form = [
    'guest_name' => '',
    'guest_phone' => '',
    'guest_email' => '',
    'guest_institution' => '',
    'guest_position' => '',
    'target_unit' => '',
    'target_person' => '',
    'visit_type' => '',
    'visit_type_other' => '',
    'visit_purpose' => '',
    'guest_photo_data' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($form as $key => $val) {
        $form[$key] = isset($_POST[$key]) ? trim((string)$_POST[$key]) : '';
    }

    if ($form['guest_name'] === '') {
        $errors['guest_name'] = 'Nama lengkap wajib diisi.';
    }

    $cleanPhone = preg_replace('/[\s-]/', '', $form['guest_phone']);
    if ($cleanPhone === '') {
        $errors['guest_phone'] = 'Nomor HP / WhatsApp wajib diisi.';
    } elseif (!preg_match('/^(\+62|62|0)[0-9]{8,14}$/', $cleanPhone)) {
        $errors['guest_phone'] = 'Masukkan nomor HP yang valid (contoh: 081234567890).';
    }

    if ($form['guest_institution'] === '') {
        $errors['guest_institution'] = 'Asal instansi atau perusahaan wajib diisi.';
    }

    if ($form['target_unit'] === '') {
        $errors['target_unit'] = 'Pilih unit / bidang yang dituju.';
    }

    if ($form['visit_type'] === '') {
        $errors['visit_type'] = 'Pilih jenis kunjungan.';
    }

    if ($form['visit_type'] === 'Lainnya' && $form['visit_type_other'] === '') {
        $errors['visit_type_other'] = 'Mohon sebutkan jenis kunjungan lainnya.';
    }

    if ($form['visit_purpose'] === '') {
        $errors['visit_purpose'] = 'Keperluan kunjungan wajib diisi.';
    }

    if ($form['guest_email'] !== '' && !filter_var($form['guest_email'], FILTER_VALIDATE_EMAIL)) {
        $errors['guest_email'] = 'Format email tidak valid.';
    }

    if ($form['guest_photo_data'] === '') {
        $errors['guest_photo'] = 'Foto kehadiran tamu wajib diambil sebelum check-in.';
    }

    if (empty($errors)) {
        $visitId = generateUuidV4();
        $visitNumber = generateVisitNumber();
        $photoPath = saveGuestPhotoDataUrl($form['guest_photo_data'], $visitId);

        if ($photoPath === '') {
            $errors['guest_photo'] = 'Gagal memproses foto. Silakan ambil ulang foto Anda.';
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO `visits` (
                    `id`, `visit_number`, `guest_name`, `guest_phone`, `guest_email`,
                    `guest_institution`, `guest_position`, `target_unit`, `target_person`,
                    `visit_type`, `visit_type_other`, `visit_purpose`, `guest_photo`, `status`
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Sedang Berkunjung')
            ");
            $stmt->execute([
                $visitId,
                $visitNumber,
                $form['guest_name'],
                $form['guest_phone'],
                $form['guest_email'],
                $form['guest_institution'],
                $form['guest_position'],
                $form['target_unit'],
                $form['target_person'],
                $form['visit_type'],
                $form['visit_type_other'],
                $form['visit_purpose'],
                $photoPath,
            ]);

            header('Location: success.php?id=' . urlencode($visitId));
            exit;
        }
    }
}

$showOptionalByDefault = ($form['guest_email'] !== '' || $form['guest_position'] !== '' || $form['target_person'] !== '' || isset($errors['guest_email']));
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="icon" type="image/png" href="assets/img/digiportasi-logo-only.png" />
  <title>Registrasi Kunjungan - Buku Tamu Digital Pusdatin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="assets/css/style.css" />
  <style>
    body {
      background:
        radial-gradient(circle at 10% 10%, rgba(37, 99, 235, 0.1) 0%, transparent 40%),
        #f4f7fb;
    }
    .guest-register { min-height: 100vh; padding: 1.75rem 1.25rem 3rem; }
    .register-wrapper { width: 100%; max-width: 640px; margin: 0 auto; }
    .back-link {
      display: inline-flex; align-items: center; gap: 0.45rem;
      color: var(--black-900); font-size: 0.84rem; font-weight: 500;
      margin-bottom: 1rem; padding: 0.4rem 0.75rem; border-radius: var(--radius-md);
      background: #ffffff; border: 1px solid var(--border-color);
    }
    .back-link:hover { background: var(--primary-50); border-color: var(--primary-200); color: var(--primary-700); }
    .form-card { padding: 0; border-radius: var(--radius-xl); box-shadow: var(--shadow-md); overflow: hidden; }
    .form-hero {
      background-color: var(--black-900);
      background-image:
        linear-gradient(135deg, rgba(7, 11, 18, 0.84) 0%, rgba(23, 37, 84, 0.78) 55%, rgba(29, 78, 216, 0.7) 100%),
        url('assets/img/foto-hd.jpg');
      background-size: cover;
      background-position: center;
      color: #ffffff;
      padding: 1.65rem 2rem;
    }
    .form-title { font-size: 1.4rem; font-weight: 700; color: #ffffff; margin-bottom: 0.25rem; }
    .form-subtitle { font-size: 0.84rem; color: #cbd5e1; }
    .form-body { padding: 1.75rem 2rem 2rem; }
    .section-head { display: flex; align-items: center; gap: 0.6rem; margin-bottom: 1rem; }
    .section-num {
      display: inline-flex; align-items: center; justify-content: center;
      width: 26px; height: 26px; border-radius: 8px;
      background: var(--primary-50); color: var(--primary-700);
      border: 1px solid var(--primary-200); font-size: 0.75rem; font-weight: 700;
    }
    .section-title { font-size: 0.94rem; font-weight: 600; color: var(--black-900); margin: 0; }
    .section-divider { margin-top: 1.6rem; padding-top: 1.5rem; border-top: 1px solid var(--border-color); }

    .camera-capture {
      border: 1.5px dashed var(--primary-200);
      border-radius: var(--radius-lg);
      background: var(--slate-50);
      padding: 1.35rem;
      text-align: center;
    }
    .camera-capture.has-error { border-color: var(--danger-color); background: #fef2f2; }
    .idle-icon {
      width: 48px; height: 48px; border-radius: 50%;
      background: var(--primary-500); color: #ffffff;
      display: inline-flex; align-items: center; justify-content: center;
      margin-bottom: 0.7rem; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
    }
    .idle-title { font-size: 0.92rem; font-weight: 600; color: var(--black-900); margin-bottom: 0.2rem; }
    .idle-desc { font-size: 0.78rem; color: var(--text-muted); max-width: 380px; margin: 0 auto 1rem; }
    .cam-error {
      font-size: 0.78rem; color: var(--danger-dark); background: var(--danger-light);
      border: 1px solid #fecaca; border-radius: var(--radius-md);
      padding: 0.55rem 0.8rem; margin-bottom: 0.85rem;
    }
    .cam-actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 0.55rem; }
    .video-frame {
      width: 100%; max-width: 360px; aspect-ratio: 4 / 3;
      margin: 0 auto 0.85rem; border-radius: var(--radius-md);
      overflow: hidden; background: var(--black-900); border: 2px solid var(--primary-200);
    }
    .video-preview { width: 100%; height: 100%; object-fit: cover; display: block; }
    .video-preview.mirrored { transform: scaleX(-1); }
    .captured-img {
      width: 100%; max-width: 260px; aspect-ratio: 4 / 3;
      object-fit: cover; border-radius: var(--radius-md);
      border: 2px solid var(--primary-500); background: #ffffff;
      margin-bottom: 0.85rem;
    }

    .optional-section {
      margin-top: 1.4rem; border: 1px solid var(--border-color);
      border-radius: var(--radius-md); background: var(--slate-50); overflow: hidden;
    }
    .optional-toggle {
      width: 100%; display: flex; align-items: center; justify-content: space-between;
      gap: 0.75rem; padding: 0.8rem 1rem; background: transparent; border: none;
      font-family: inherit; font-size: 0.825rem; font-weight: 500;
      color: var(--black-900); cursor: pointer; text-align: left;
    }
    .optional-toggle:hover { background: var(--primary-50); color: var(--primary-700); }
    .optional-fields { padding: 1rem; border-top: 1px solid var(--border-color); background: #ffffff; }
    .form-actions { margin-top: 1.65rem; }
    .form-note { text-align: center; font-size: 0.75rem; color: var(--slate-500); margin-top: 0.85rem; }
    @media (max-width: 600px) {
      .form-hero { padding: 1.35rem 1.25rem; }
      .form-body { padding: 1.35rem 1.25rem 1.5rem; }
    }
  </style>
</head>
<body>
  <div class="guest-register">
    <div class="register-wrapper">
      <a href="index.php" class="back-link">&larr; Kembali ke Beranda</a>

      <div class="card form-card">
        <div class="form-hero">
          <h1 class="form-title">Registrasi Kunjungan</h1>
          <p class="form-subtitle">Lengkapi data wajib dan foto kehadiran untuk mendapatkan E-Pass.</p>
        </div>

        <div class="form-body">
          <form method="POST" id="registerForm" novalidate>
            <!-- Bagian 1: Data Diri -->
            <div class="form-section">
              <div class="section-head">
                <span class="section-num">01</span>
                <h2 class="section-title">Data Diri Pengunjung</h2>
              </div>

            <div class="form-group">
              <label class="form-label" for="guest_name">Nama Lengkap <span class="required">*</span></label>
              <input
                id="guest_name"
                name="guest_name"
                type="text"
                class="form-control <?= isset($errors['guest_name']) ? 'input-error' : '' ?>"
                value="<?= e($form['guest_name']) ?>"
                placeholder="Nama lengkap sesuai identitas"
              />
              <?php if (isset($errors['guest_name'])): ?>
                <p class="field-error"><?= e($errors['guest_name']) ?></p>
              <?php endif; ?>
            </div>

            <div class="grid-2">
              <div class="form-group">
                <label class="form-label" for="guest_phone">Nomor HP / WhatsApp <span class="required">*</span></label>
                <input
                  id="guest_phone"
                  name="guest_phone"
                  type="tel"
                  inputmode="tel"
                  class="form-control <?= isset($errors['guest_phone']) ? 'input-error' : '' ?>"
                  value="<?= e($form['guest_phone']) ?>"
                  placeholder="081234567890"
                />
                <?php if (isset($errors['guest_phone'])): ?>
                  <p class="field-error"><?= e($errors['guest_phone']) ?></p>
                <?php endif; ?>
              </div>

              <div class="form-group">
                <label class="form-label" for="guest_institution">Instansi / Perusahaan <span class="required">*</span></label>
                <input
                  id="guest_institution"
                  name="guest_institution"
                  type="text"
                  class="form-control <?= isset($errors['guest_institution']) ? 'input-error' : '' ?>"
                  value="<?= e($form['guest_institution']) ?>"
                  placeholder="Nama instansi / perusahaan"
                />
                <?php if (isset($errors['guest_institution'])): ?>
                  <p class="field-error"><?= e($errors['guest_institution']) ?></p>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <!-- Bagian 2: Tujuan Kunjungan -->
          <div class="form-section section-divider">
            <div class="section-head">
              <span class="section-num">02</span>
              <h2 class="section-title">Tujuan Kunjungan</h2>
            </div>

            <div class="grid-2">
              <div class="form-group">
                <label class="form-label" for="target_unit">Unit / Bidang Dituju <span class="required">*</span></label>
                <select
                  id="target_unit"
                  name="target_unit"
                  class="form-control <?= isset($errors['target_unit']) ? 'input-error' : '' ?>"
                >
                  <option value="" disabled <?= $form['target_unit'] === '' ? 'selected' : '' ?>>Pilih bidang tujuan</option>
                  <?php foreach ($units as $u): ?>
                    <option value="<?= e($u['name']) ?>" <?= $form['target_unit'] === $u['name'] ? 'selected' : '' ?>>
                      <?= e($u['name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <?php if (isset($errors['target_unit'])): ?>
                  <p class="field-error"><?= e($errors['target_unit']) ?></p>
                <?php endif; ?>
              </div>

              <div class="form-group">
                <label class="form-label" for="visit_type">Jenis Kunjungan <span class="required">*</span></label>
                <select
                  id="visit_type"
                  name="visit_type"
                  class="form-control <?= isset($errors['visit_type']) ? 'input-error' : '' ?>"
                >
                  <option value="" disabled <?= $form['visit_type'] === '' ? 'selected' : '' ?>>Pilih kategori</option>
                  <?php
                  $types = [
                      'Dinas' => 'Kedinasan / Rapat Koordinasi',
                      'Konsultasi' => 'Konsultasi / Audiensi TIK',
                      'Kunjungan kerja' => 'Kunjungan Kerja (Kunker)',
                      'Pengantaran dokumen' => 'Pengantaran Dokumen / Surat',
                      'Vendor / Rekanan' => 'Vendor / Rekanan / Maintenance',
                      'Lainnya' => 'Lainnya',
                  ];
                  foreach ($types as $val => $label):
                  ?>
                    <option value="<?= e($val) ?>" <?= $form['visit_type'] === $val ? 'selected' : '' ?>>
                      <?= e($label) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <?php if (isset($errors['visit_type'])): ?>
                  <p class="field-error"><?= e($errors['visit_type']) ?></p>
                <?php endif; ?>
              </div>
            </div>

            <div id="visitTypeOtherWrap" class="form-group <?= $form['visit_type'] === 'Lainnya' ? '' : 'hidden' ?>">
              <label class="form-label" for="visit_type_other">Sebutkan Jenis Kunjungan Lainnya <span class="required">*</span></label>
              <input
                id="visit_type_other"
                name="visit_type_other"
                type="text"
                class="form-control <?= isset($errors['visit_type_other']) ? 'input-error' : '' ?>"
                value="<?= e($form['visit_type_other']) ?>"
                placeholder="Tuliskan kategori kunjungan Anda"
              />
              <?php if (isset($errors['visit_type_other'])): ?>
                <p class="field-error"><?= e($errors['visit_type_other']) ?></p>
              <?php endif; ?>
            </div>

            <div class="form-group">
              <label class="form-label" for="visit_purpose">Maksud / Keperluan <span class="required">*</span></label>
              <textarea
                id="visit_purpose"
                name="visit_purpose"
                rows="3"
                class="form-control <?= isset($errors['visit_purpose']) ? 'input-error' : '' ?>"
                placeholder="Tuliskan ringkas tujuan kedatangan Anda"
              ><?= e($form['visit_purpose']) ?></textarea>
              <?php if (isset($errors['visit_purpose'])): ?>
                <p class="field-error"><?= e($errors['visit_purpose']) ?></p>
              <?php endif; ?>
            </div>
          </div>

          <!-- Bagian 3: Foto Kehadiran Tamu -->
          <div class="form-section section-divider">
            <div class="section-head">
              <span class="section-num">03</span>
              <h2 class="section-title">Foto Kehadiran Tamu <span class="required">*</span></h2>
            </div>
            <input type="hidden" name="guest_photo_data" id="guest_photo_data" value="<?= e($form['guest_photo_data']) ?>" />

            <div id="cameraWidget" class="camera-capture <?= isset($errors['guest_photo']) ? 'has-error' : '' ?>">
              <div data-state="idle">
                <div class="idle-icon">
                  <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/>
                    <circle cx="12" cy="13" r="3"/>
                  </svg>
                </div>
                <p class="idle-title">Ambil Foto Kehadiran Tamu</p>
                <p class="idle-desc">Seperti absen foto, wajah tamu akan tercatat saat check-in sebagai bukti kunjungan.</p>
                <p class="cam-error hidden" data-cam-error></p>
                <div class="cam-actions">
                  <button type="button" class="btn btn-primary btn-sm" data-btn-open>Buka Kamera</button>
                  <button type="button" class="btn btn-outline btn-sm" data-btn-upload>Unggah / Kamera HP</button>
                </div>
              </div>

              <div data-state="live" class="hidden">
                <div class="video-frame">
                  <video autoplay playsinline muted class="video-preview mirrored"></video>
                </div>
                <div class="cam-actions">
                  <button type="button" class="btn btn-primary btn-sm" data-btn-snap>Ambil Foto</button>
                  <button type="button" class="btn btn-outline btn-sm" data-btn-switch>Putar Kamera</button>
                  <button type="button" class="btn btn-outline btn-sm" data-btn-cancel>Batal</button>
                </div>
              </div>

              <div data-state="preview" class="hidden">
                <img src="" alt="Foto Tamu" class="captured-img" data-preview-img />
                <div class="cam-actions">
                  <button type="button" class="btn btn-outline btn-sm" data-btn-retake>Ambil Ulang</button>
                  <button type="button" class="btn btn-outline btn-sm text-danger" data-btn-clear>Hapus</button>
                </div>
              </div>

              <input type="file" accept="image/*" capture="user" class="hidden" data-file-input />
            </div>

            <?php if (isset($errors['guest_photo'])): ?>
              <p class="field-error"><?= e($errors['guest_photo']) ?></p>
            <?php endif; ?>
          </div>

          <!-- Bagian 4: Detail Opsional -->
          <div class="optional-section">
            <button type="button" class="optional-toggle" id="toggleOptionalBtn">
              <span id="toggleOptionalText">
                <?= $showOptionalByDefault ? 'Sembunyikan' : 'Tambahkan' ?> detail opsional (Email, Jabatan, Pejabat ditemui)
              </span>
              <span id="toggleOptionalArrow"><?= $showOptionalByDefault ? '&#9650;' : '&#9660;' ?></span>
            </button>

            <div id="optionalFields" class="optional-fields <?= $showOptionalByDefault ? '' : 'hidden' ?>">
              <div class="grid-2">
                <div class="form-group">
                  <label class="form-label" for="guest_email">Email <span class="optional-tag">(Opsional)</span></label>
                  <input
                    id="guest_email"
                    name="guest_email"
                    type="email"
                    class="form-control <?= isset($errors['guest_email']) ? 'input-error' : '' ?>"
                    value="<?= e($form['guest_email']) ?>"
                    placeholder="nama@instansi.go.id"
                  />
                  <?php if (isset($errors['guest_email'])): ?>
                    <p class="field-error"><?= e($errors['guest_email']) ?></p>
                  <?php endif; ?>
                </div>

                <div class="form-group">
                  <label class="form-label" for="guest_position">Jabatan <span class="optional-tag">(Opsional)</span></label>
                  <input
                    id="guest_position"
                    name="guest_position"
                    type="text"
                    class="form-control"
                    value="<?= e($form['guest_position']) ?>"
                    placeholder="Contoh: Staf / Pranata Komputer"
                  />
                </div>
              </div>

              <div class="form-group" style="margin-bottom:0;">
                <label class="form-label" for="target_person">Pejabat / Pegawai yang Ditemui <span class="optional-tag">(Opsional)</span></label>
                <input
                  id="target_person"
                  name="target_person"
                  type="text"
                  class="form-control"
                  value="<?= e($form['target_person']) ?>"
                  placeholder="Contoh: Bpk. Bambang / Ibu Rina"
                />
              </div>
            </div>
          </div>

          <div class="form-actions">
            <button type="submit" class="btn btn-primary btn-lg w-full" id="submitBtn">
              Konfirmasi &amp; Check-in
            </button>
            <p class="form-note">
              Data kunjungan dicatat secara resmi oleh Pusat Data dan Teknologi Informasi Kementerian Perhubungan RI.
            </p>
          </div>
        </form>
        </div>
      </div>
    </div>
  </div>

  <script src="assets/js/ui.js"></script>
  <script src="assets/js/camera.js"></script>
  <script>
    initGuestCamera({
      rootId: 'cameraWidget',
      inputId: 'guest_photo_data'
    });

    var registerForm = document.getElementById('registerForm');
    var submitBtn = document.getElementById('submitBtn');
    registerForm.addEventListener('submit', function () {
      submitBtn.disabled = true;
      submitBtn.textContent = 'Memproses Check-in...';
    });

    var visitTypeSelect = document.getElementById('visit_type');
    var otherWrap = document.getElementById('visitTypeOtherWrap');
    visitTypeSelect.addEventListener('change', function () {
      otherWrap.classList.toggle('hidden', visitTypeSelect.value !== 'Lainnya');
    });

    var toggleBtn = document.getElementById('toggleOptionalBtn');
    var optionalFields = document.getElementById('optionalFields');
    var toggleText = document.getElementById('toggleOptionalText');
    var toggleArrow = document.getElementById('toggleOptionalArrow');
    toggleBtn.addEventListener('click', function () {
      var isHidden = optionalFields.classList.toggle('hidden');
      toggleText.textContent = (isHidden ? 'Tambahkan' : 'Sembunyikan') + ' detail opsional (Email, Jabatan, Pejabat ditemui)';
      toggleArrow.innerHTML = isHidden ? '&#9660;' : '&#9650;';
    });

    <?php if (!empty($errors)): ?>
      showToast('Mohon lengkapi kolom yang masih kosong atau belum valid.', 'error');
    <?php endif; ?>
  </script>
</body>
</html>
