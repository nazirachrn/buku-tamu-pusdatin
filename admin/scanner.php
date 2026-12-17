<?php
$pageTitle = 'Scanner QR';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
requireAdmin();

$extraHeadHtml = '
<style>
  .scanner-grid { display: grid; grid-template-columns: 1fr; gap: 1.25rem; }
  @media (min-width: 820px) { .scanner-grid { grid-template-columns: 1fr 1fr; } }
  .qr-reader-box { width: 100%; min-height: 280px; background: var(--slate-50); }
  .status-banner {
    display: flex; justify-content: space-between; align-items: center;
    padding: 0.75rem 1rem; border-radius: 10px; margin-bottom: 1rem;
  }
  .banner-active { background: var(--primary-50); border: 1px solid var(--primary-200); color: var(--primary-800); }
  .banner-completed { background: var(--black-900); border: 1px solid var(--black-900); color: #ffffff; }
  .ticket-pill { font-family: monospace; font-size: 0.78rem; font-weight: 700; background: #ffffff; color: var(--black-900); padding: 0.22rem 0.6rem; border-radius: 6px; }
  .verified-photo-box {
    display: flex; align-items: center; gap: 0.85rem; padding: 0.75rem;
    background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; margin-bottom: 1rem;
  }
  .verified-photo-img {
    width: 72px; height: 72px; border-radius: 8px; object-fit: cover;
    border: 1px solid #cbd5e1; flex-shrink: 0;
  }
  .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 1rem; }
  .info-box {
    background: #f8fafc; padding: 0.75rem 0.9rem; border-radius: 10px;
    border: 1px solid #e2e8f0; display: flex; flex-direction: column;
  }
  .info-box.full { grid-column: 1 / -1; }
  .info-label { font-size: 0.68rem; font-weight: 700; color: #64748b; text-transform: uppercase; margin-bottom: 2px; }
  .info-value { font-size: 0.88rem; color: var(--slate-800); }

  .star-row { display: flex; justify-content: center; gap: 0.35rem; margin-bottom: 0.35rem; }
  .star-btn {
    background: none; border: none; font-size: 2.35rem; cursor: pointer;
    color: var(--slate-200); line-height: 1; padding: 4px 6px; transition: color 0.15s ease, transform 0.12s ease;
  }
  .star-btn:hover { transform: scale(1.08); }
  .star-btn.filled { color: var(--primary-500); }
</style>
';

include dirname(__DIR__) . '/includes/admin_header.php';
?>

<div class="mb-6">
  <h2 class="page-title">Scanner QR</h2>
  <p class="text-muted text-sm">Arahkan kamera ke QR Code pada E-Pass tamu atau cari nomor tiket secara manual.</p>
</div>

<div class="scanner-grid">
  <!-- Kamera & Cari Manual -->
  <div class="card p-0 overflow-hidden">
    <div class="p-4 border-b flex justify-between items-center">
      <h3 style="font-size:0.95rem;font-weight:600;">Kamera Scanner</h3>
      <button type="button" id="restartCamBtn" class="btn btn-outline btn-xs">Mulai Ulang Kamera</button>
    </div>

    <div id="qrReader" class="qr-reader-box"></div>
    <div id="camErrorBox" class="p-4 text-center text-danger text-xs hidden"></div>

    <div class="p-4" style="border-top:1px solid var(--border-color);">
      <div class="text-xs font-semibold text-muted mb-2">Cari Manual (Nomor Tiket / ID)</div>
      <form id="manualSearchForm" class="flex gap-2">
        <input id="manualCodeInput" type="text" class="form-control" placeholder="Contoh: PUS-20261209-xxx atau ID..." />
        <button type="submit" class="btn btn-primary btn-sm" style="flex-shrink:0;">Cari Tamu</button>
      </form>
    </div>
  </div>

  <!-- Hasil Verifikasi -->
  <div class="card p-0 overflow-hidden flex flex-col">
    <div class="p-4 border-b flex justify-between items-center">
      <h3 style="font-size:0.95rem;font-weight:600;">Hasil Scan &amp; Verifikasi</h3>
      <span id="verifiedBadge" class="badge badge-success hidden">Terverifikasi</span>
    </div>

    <div class="p-4" style="flex:1;display:flex;flex-direction:column;justify-content:center;">
      <div id="emptyState" class="text-center py-8">
        <div style="width:52px;height:52px;border-radius:50%;background:var(--primary-50);color:var(--primary-600);border:1px solid var(--primary-200);display:inline-flex;align-items:center;justify-content:center;margin-bottom:0.75rem;">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><rect x="7" y="7" width="10" height="10" rx="1"/></svg>
        </div>
        <h4 class="font-semibold mb-1">Siap Membaca QR Code</h4>
        <p class="text-sm text-muted">Arahkan kamera ke E-Pass tamu atau gunakan kolom cari manual.</p>
      </div>

      <div id="loadingState" class="text-center py-8 hidden">
        <p class="text-muted text-sm">Mencari data kunjungan...</p>
      </div>

      <div id="errorState" class="text-center py-8 hidden">
        <div class="p-4 mb-3" style="background:#fef2f2;border:1px solid #fecaca;border-radius:10px;">
          <p id="errorText" class="text-danger font-semibold text-sm"></p>
        </div>
        <button type="button" class="btn btn-outline btn-sm" id="resetErrBtn">Coba Lagi</button>
      </div>

      <div id="resultState" class="hidden">
        <div id="statusBanner" class="status-banner">
          <strong id="rStatus" class="text-sm"></strong>
          <span id="rTicket" class="ticket-pill"></span>
        </div>

        <div id="rPhotoWrap" class="verified-photo-box hidden">
          <img id="rPhotoImg" src="" alt="Foto Verifikasi Tamu" class="verified-photo-img" />
          <div style="display:flex;flex-direction:column;">
            <span class="info-label">Foto Kehadiran Tamu</span>
            <span id="rPhotoName" class="font-semibold text-sm"></span>
            <span id="rPhotoInst" class="text-xs text-muted"></span>
          </div>
        </div>

        <div class="info-grid">
          <div class="info-box"><span class="info-label">Nama Pengunjung</span><span id="rName" class="info-value font-semibold"></span></div>
          <div class="info-box"><span class="info-label">Instansi / Lembaga</span><span id="rInst" class="info-value"></span></div>
          <div class="info-box"><span class="info-label">Unit Kerja Dituju</span><span id="rUnit" class="info-value text-primary font-semibold"></span></div>
          <div class="info-box"><span class="info-label">Waktu Masuk</span><span id="rTime" class="info-value"></span></div>
          <div id="rPurposeWrap" class="info-box full"><span class="info-label">Keperluan</span><span id="rPurpose" class="info-value text-xs text-muted"></span></div>
        </div>

        <div id="activeActionBox" class="hidden">
          <button type="button" id="openIkmBtn" class="btn btn-warning btn-lg w-full">
            Check-out &amp; Isi Survei IKM
          </button>
        </div>

        <div id="completedBox" class="hidden text-center p-4" style="background:var(--primary-50);border:1px solid var(--primary-200);border-radius:10px;">
          <div class="font-semibold text-sm" style="color:var(--black-900);">&#10003; Kunjungan Selesai (Checked-out)</div>
          <p class="text-xs text-muted mt-1">
            Terima kasih telah berkunjung ke Pusat Data dan Teknologi Informasi Kementerian Perhubungan RI. Semoga perjalanan Anda lancar.
          </p>
          <div id="completedRating" class="mt-2 text-xs font-semibold hidden" style="color:var(--primary-700);"></div>
        </div>

        <button type="button" id="resetScanBtn" class="btn btn-outline btn-sm w-full mt-4">Scan / Cari Tamu Lain</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Survei IKM -->
<div id="ikmModal" class="modal-overlay hidden" role="dialog" aria-modal="true" aria-labelledby="ikmModalTitle">
  <div class="modal-container" style="max-width:440px;">
    <div style="height:6px;background:linear-gradient(90deg, var(--black-900) 0%, var(--primary-600) 55%, var(--primary-500) 100%);"></div>
    <div class="modal-header">
      <h3 id="ikmModalTitle" style="font-size:1.02rem;font-weight:700;color:var(--black-900);">Survei Kepuasan Layanan (IKM)</h3>
      <button type="button" class="btn-close" id="closeIkmBtn" aria-label="Tutup">&times;</button>
    </div>

    <div class="modal-body text-center">
      <p class="text-sm text-muted mb-4" style="line-height:1.55;">
        Bagaimana pengalaman layanan Anda di <strong style="color:var(--black-900);">Pusdatin Kemenhub RI</strong> hari ini?
      </p>

      <div class="star-row" id="starRow">
        <button type="button" class="star-btn filled" data-star="1" aria-label="1 bintang">&#9733;</button>
        <button type="button" class="star-btn filled" data-star="2" aria-label="2 bintang">&#9733;</button>
        <button type="button" class="star-btn filled" data-star="3" aria-label="3 bintang">&#9733;</button>
        <button type="button" class="star-btn filled" data-star="4" aria-label="4 bintang">&#9733;</button>
        <button type="button" class="star-btn filled" data-star="5" aria-label="5 bintang">&#9733;</button>
      </div>
      <div class="mb-4">
        <span id="ratingCaption" class="badge badge-warning" style="font-size:0.78rem;padding:0.28rem 0.9rem;">Sangat Puas</span>
      </div>

      <div class="form-group" style="text-align:left;margin-bottom:0;">
        <label class="form-label text-xs" for="ikmFeedback">Kritik &amp; Saran Layanan <span class="optional-tag">(Opsional)</span></label>
        <textarea id="ikmFeedback" class="form-control text-xs" rows="2" placeholder="Tuliskan masukan Anda untuk membantu kami lebih baik..."></textarea>
      </div>
    </div>

    <div class="modal-footer" style="flex-direction:column;gap:0.55rem;background:#ffffff;">
      <button type="button" class="btn btn-primary btn-lg w-full" id="submitIkmBtn">Kirim Survei &amp; Check-out</button>
      <button type="button" class="btn btn-outline w-full" id="skipIkmBtn">Lewati Survei &amp; Langsung Check-out</button>
    </div>
  </div>
</div>

<!-- Modal Terima Kasih Check-out -->
<div id="thankYouModal" class="modal-overlay hidden" role="dialog" aria-modal="true" aria-labelledby="checkoutThankTitle">
  <div class="modal-container" style="max-width:440px;">
    <div style="height:6px;background:linear-gradient(90deg, var(--black-900) 0%, var(--primary-600) 55%, var(--primary-500) 100%);"></div>
    <div class="modal-header" style="border-bottom:none;padding:0.9rem 1.15rem 0;">
      <span class="badge badge-success">Check-out Selesai</span>
      <button type="button" class="btn-close" id="closeThankYouBtn" aria-label="Tutup">&times;</button>
    </div>
    <div class="modal-body text-center" style="padding:0.4rem 1.5rem 1.35rem;">
      <div style="width:58px;height:58px;border-radius:50%;background:linear-gradient(135deg,var(--primary-500),var(--primary-700));color:#ffffff;display:inline-flex;align-items:center;justify-content:center;margin:0 auto 0.9rem;box-shadow:0 8px 20px rgba(37,99,235,0.28);">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <polyline points="20 6 9 17 4 12"/>
        </svg>
      </div>
      <h3 id="checkoutThankTitle" style="font-size:1.3rem;font-weight:700;color:var(--black-900);margin-bottom:0.35rem;">
        Terima Kasih Telah Berkunjung!
      </h3>
      <p class="text-sm text-muted" style="line-height:1.55;">
        Kunjungan Anda di <strong style="color:var(--primary-700);">Pusdatin Kemenhub RI</strong> telah selesai. Semoga perjalanan Anda lancar dan selamat sampai tujuan.
      </p>

      <div class="popup-summary-card">
        <div class="popup-summary-row">
          <span class="popup-summary-lbl">Nama Tamu</span>
          <span id="tyGuestName" class="popup-summary-val">-</span>
        </div>
        <div class="popup-summary-row">
          <span class="popup-summary-lbl">No. Tiket</span>
          <span id="tyTicket" class="popup-summary-val text-primary">-</span>
        </div>
        <div class="popup-summary-row">
          <span class="popup-summary-lbl">Durasi Kunjungan</span>
          <span id="tyDuration" class="popup-summary-val">-</span>
        </div>
        <div id="tyRatingRow" class="popup-summary-row hidden">
          <span class="popup-summary-lbl">Penilaian IKM</span>
          <span id="tyRating" class="popup-summary-val text-primary">-</span>
        </div>
      </div>
    </div>
    <div class="modal-footer" style="flex-direction:column;gap:0.55rem;padding:1rem 1.5rem 1.35rem;background:#ffffff;border-top:1px solid var(--border-subtle);">
      <button type="button" class="btn btn-primary btn-lg w-full" id="nextScanThankYouBtn">Scan Tamu Berikutnya</button>
      <button type="button" class="btn btn-outline w-full" id="okThankYouBtn">Lihat Detail Kunjungan</button>
    </div>
  </div>
</div>

<?php
$extraFooterHtml = '<script src="../assets/vendor/html5-qrcode.min.js"></script><script>
(function () {
  var currentVisit = null;
  var selectedRating = 5;
  var html5Qr = null;
  var isBusy = false;
  var ratingLabels = { 1: "Sangat Kurang", 2: "Kurang", 3: "Cukup", 4: "Puas", 5: "Sangat Puas" };

  var emptyState = document.getElementById("emptyState");
  var loadingState = document.getElementById("loadingState");
  var errorState = document.getElementById("errorState");
  var resultState = document.getElementById("resultState");
  var verifiedBadge = document.getElementById("verifiedBadge");
  var ikmModal = document.getElementById("ikmModal");
  var thankYouModal = document.getElementById("thankYouModal");

  function playBeep() {
    try {
      var AudioCtx = window.AudioContext || window.webkitAudioContext;
      if (!AudioCtx) return;
      var ctx = new AudioCtx();
      var osc = ctx.createOscillator();
      var gain = ctx.createGain();
      osc.type = "sine";
      osc.frequency.setValueAtTime(880, ctx.currentTime);
      gain.gain.setValueAtTime(0.25, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + 0.16);
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start();
      osc.stop(ctx.currentTime + 0.16);
    } catch (e) {}
  }

  function showPanel(mode) {
    emptyState.classList.toggle("hidden", mode !== "empty");
    loadingState.classList.toggle("hidden", mode !== "loading");
    errorState.classList.toggle("hidden", mode !== "error");
    resultState.classList.toggle("hidden", mode !== "result");
    verifiedBadge.classList.toggle("hidden", mode !== "result");
  }

  function formatTime(dt) {
    if (!dt) return "-";
    var m = String(dt).match(/(\d{2}:\d{2}(?::\d{2})?)/);
    return m ? m[1] : dt;
  }

  function renderVisit(v) {
    currentVisit = v;
    var banner = document.getElementById("statusBanner");
    banner.className = "status-banner " + (v.status === "Selesai" ? "banner-completed" : "banner-active");
    document.getElementById("rStatus").textContent = v.status;
    document.getElementById("rTicket").textContent = v.visit_number;

    var photoWrap = document.getElementById("rPhotoWrap");
    if (v.guest_photo) {
      document.getElementById("rPhotoImg").src = "../" + v.guest_photo;
      document.getElementById("rPhotoName").textContent = v.guest_name;
      document.getElementById("rPhotoInst").textContent = v.guest_institution;
      photoWrap.classList.remove("hidden");
    } else {
      photoWrap.classList.add("hidden");
    }

    document.getElementById("rName").textContent = v.guest_name;
    document.getElementById("rInst").textContent = v.guest_institution;
    document.getElementById("rUnit").textContent = v.target_unit;
    document.getElementById("rTime").textContent = formatTime(v.check_in_time) + " WIB";
    document.getElementById("rPurpose").textContent = v.visit_purpose || "-";
    document.getElementById("rPurposeWrap").classList.toggle("hidden", !v.visit_purpose);

    var isOngoing = v.status === "Sedang Berkunjung";
    document.getElementById("activeActionBox").classList.toggle("hidden", !isOngoing);
    document.getElementById("completedBox").classList.toggle("hidden", isOngoing);

    var ratingEl = document.getElementById("completedRating");
    if (!isOngoing && v.rating) {
      ratingEl.textContent = "★".repeat(Number(v.rating)) + " " + (ratingLabels[v.rating] || "Puas");
      ratingEl.classList.remove("hidden");
    } else {
      ratingEl.classList.add("hidden");
    }

    showPanel("result");
  }

  function lookupCode(code) {
    if (!code || isBusy) return;
    isBusy = true;
    showPanel("loading");

    fetch("scanner_api.php?action=lookup&code=" + encodeURIComponent(code))
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res.ok && res.visit) {
          playBeep();
          renderVisit(res.visit);
        } else {
          document.getElementById("errorText").textContent = res.message || "Data tidak ditemukan.";
          showPanel("error");
        }
      })
      .catch(function () {
        document.getElementById("errorText").textContent = "Gagal terhubung ke server.";
        showPanel("error");
      })
      .finally(function () { isBusy = false; });
  }

  function resetScanner() {
    currentVisit = null;
    document.getElementById("manualCodeInput").value = "";
    ikmModal.classList.add("hidden");
    thankYouModal.classList.add("hidden");
    showPanel("empty");
  }

  function startQrCamera() {
    var errBox = document.getElementById("camErrorBox");
    errBox.classList.add("hidden");
    if (typeof Html5Qrcode === "undefined") {
      errBox.textContent = "Library scanner tidak termuat.";
      errBox.classList.remove("hidden");
      return;
    }

    if (!html5Qr) {
      html5Qr = new Html5Qrcode("qrReader");
    } else {
      try { html5Qr.stop().catch(function () {}); } catch (e) {}
    }

    html5Qr.start(
      { facingMode: "environment" },
      { fps: 10, qrbox: { width: 220, height: 220 } },
      function (decodedText) {
        if (!currentVisit && !isBusy) {
          lookupCode(decodedText);
        }
      }
    ).catch(function (err) {
      errBox.textContent = "Kamera scanner tidak dapat dibuka (" + err + "). Gunakan kolom cari manual di bawah.";
      errBox.classList.remove("hidden");
    });
  }

  document.getElementById("manualSearchForm").addEventListener("submit", function (e) {
    e.preventDefault();
    var val = document.getElementById("manualCodeInput").value.trim();
    if (val) lookupCode(val);
  });

  document.getElementById("resetScanBtn").addEventListener("click", resetScanner);
  document.getElementById("resetErrBtn").addEventListener("click", resetScanner);
  document.getElementById("restartCamBtn").addEventListener("click", startQrCamera);

  function renderStars(val) {
    document.querySelectorAll("#starRow .star-btn").forEach(function (btn) {
      var s = Number(btn.getAttribute("data-star"));
      btn.classList.toggle("filled", s <= val);
    });
    document.getElementById("ratingCaption").textContent = ratingLabels[val] || "Puas";
  }

  document.querySelectorAll("#starRow .star-btn").forEach(function (btn) {
    btn.addEventListener("click", function () {
      selectedRating = Number(btn.getAttribute("data-star"));
      renderStars(selectedRating);
    });
  });

  document.getElementById("openIkmBtn").addEventListener("click", function () {
    selectedRating = 5;
    renderStars(5);
    document.getElementById("ikmFeedback").value = "";
    ikmModal.classList.remove("hidden");
  });

  document.getElementById("closeIkmBtn").addEventListener("click", function () {
    ikmModal.classList.add("hidden");
  });

  function submitCheckout(withRating) {
    if (!currentVisit) return;
    var fd = new FormData();
    fd.append("action", "checkout");
    fd.append("visit_id", currentVisit.id);
    if (withRating) {
      fd.append("rating", String(selectedRating));
      fd.append("feedback", document.getElementById("ikmFeedback").value.trim());
    }

    fetch("scanner_api.php", { method: "POST", body: fd })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res.ok && res.visit) {
          ikmModal.classList.add("hidden");
          renderVisit(res.visit);
          document.getElementById("tyGuestName").textContent = res.visit.guest_name;
          document.getElementById("tyTicket").textContent = res.visit.visit_number;
          document.getElementById("tyDuration").textContent = (res.visit.duration ? res.visit.duration + " menit" : "< 1 menit");
          var ratingRow = document.getElementById("tyRatingRow");
          if (res.visit.rating) {
            document.getElementById("tyRating").textContent = "★".repeat(Number(res.visit.rating)) + " (" + (ratingLabels[res.visit.rating] || "Puas") + ")";
            ratingRow.classList.remove("hidden");
          } else {
            ratingRow.classList.add("hidden");
          }
          thankYouModal.classList.remove("hidden");
          document.getElementById("nextScanThankYouBtn").focus();
          showToast("Check-out " + res.visit.guest_name + " berhasil dicatat.", "success");
        } else {
          showToast(res.message || "Gagal melakukan check-out.", "error");
        }
      })
      .catch(function () {
        showToast("Gagal terhubung ke server.", "error");
      });
  }

  document.getElementById("skipIkmBtn").addEventListener("click", function () { submitCheckout(false); });
  document.getElementById("submitIkmBtn").addEventListener("click", function () { submitCheckout(true); });
  document.getElementById("closeThankYouBtn").addEventListener("click", function () { thankYouModal.classList.add("hidden"); });
  document.getElementById("okThankYouBtn").addEventListener("click", function () { thankYouModal.classList.add("hidden"); });
  document.getElementById("nextScanThankYouBtn").addEventListener("click", resetScanner);
  thankYouModal.addEventListener("click", function (e) {
    if (e.target === thankYouModal) thankYouModal.classList.add("hidden");
  });
  ikmModal.addEventListener("click", function (e) {
    if (e.target === ikmModal) ikmModal.classList.add("hidden");
  });
  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") {
      ikmModal.classList.add("hidden");
      thankYouModal.classList.add("hidden");
    }
  });

  startQrCamera();
})();
</script>';
include dirname(__DIR__) . '/includes/admin_footer.php';
?>
