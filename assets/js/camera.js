(function () {
  window.initGuestCamera = function (config) {
    var root = document.getElementById(config.rootId);
    var hiddenInput = document.getElementById(config.inputId);
    if (!root || !hiddenInput) return;

    var idleBox = root.querySelector('[data-state="idle"]');
    var liveBox = root.querySelector('[data-state="live"]');
    var previewBox = root.querySelector('[data-state="preview"]');
    var video = root.querySelector('video');
    var previewImg = root.querySelector('[data-preview-img]');
    var errorEl = root.querySelector('[data-cam-error]');
    var fileInput = root.querySelector('[data-file-input]');
    var stream = null;
    var facingMode = 'user';

    function showState(state) {
      idleBox.classList.toggle('hidden', state !== 'idle');
      liveBox.classList.toggle('hidden', state !== 'live');
      previewBox.classList.toggle('hidden', state !== 'preview');
    }

    function stopStream() {
      if (stream) {
        stream.getTracks().forEach(function (t) { t.stop(); });
        stream = null;
      }
    }

    function setError(msg) {
      if (!errorEl) return;
      errorEl.textContent = msg || '';
      errorEl.classList.toggle('hidden', !msg);
    }

    function compressToJpeg(source, srcW, srcH, mirror) {
      var maxDim = 480;
      var w = srcW;
      var h = srcH;
      if (w > h && w > maxDim) {
        h = Math.round((h * maxDim) / w);
        w = maxDim;
      } else if (h >= w && h > maxDim) {
        w = Math.round((w * maxDim) / h);
        h = maxDim;
      }
      var canvas = document.createElement('canvas');
      canvas.width = w;
      canvas.height = h;
      var ctx = canvas.getContext('2d');
      if (mirror) {
        ctx.translate(w, 0);
        ctx.scale(-1, 1);
      }
      ctx.drawImage(source, 0, 0, w, h);
      return canvas.toDataURL('image/jpeg', 0.72);
    }

    function setCapturedPhoto(dataUrl) {
      hiddenInput.value = dataUrl;
      previewImg.src = dataUrl;
      root.classList.remove('has-error');
      if (typeof config.onCaptured === 'function') config.onCaptured(dataUrl);
      showState('preview');
    }

    function startCamera() {
      setError('');
      if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        setError('Browser tidak mendukung kamera langsung. Gunakan tombol "Unggah / Kamera HP".');
        showState('idle');
        return;
      }
      stopStream();
      showState('live');
      video.classList.toggle('mirrored', facingMode === 'user');

      navigator.mediaDevices.getUserMedia({
        video: { facingMode: { ideal: facingMode }, width: { ideal: 640 }, height: { ideal: 480 } },
        audio: false
      }).then(function (mediaStream) {
        stream = mediaStream;
        video.srcObject = mediaStream;
        video.play().catch(function () {});
      }).catch(function (err) {
        stopStream();
        showState('idle');
        if (err && err.name === 'NotAllowedError') {
          setError('Izin kamera ditolak. Izinkan akses kamera atau gunakan "Unggah / Kamera HP".');
        } else {
          setError('Kamera tidak tersedia. Gunakan tombol "Unggah / Kamera HP".');
        }
      });
    }

    root.querySelector('[data-btn-open]').addEventListener('click', startCamera);
    root.querySelector('[data-btn-cancel]').addEventListener('click', function () {
      stopStream();
      showState('idle');
    });
    root.querySelector('[data-btn-switch]').addEventListener('click', function () {
      facingMode = facingMode === 'user' ? 'environment' : 'user';
      startCamera();
    });
    root.querySelector('[data-btn-snap]').addEventListener('click', function () {
      if (!video.videoWidth) return;
      var dataUrl = compressToJpeg(video, video.videoWidth, video.videoHeight, facingMode === 'user');
      stopStream();
      setCapturedPhoto(dataUrl);
    });
    root.querySelector('[data-btn-retake]').addEventListener('click', function () {
      hiddenInput.value = '';
      startCamera();
    });
    root.querySelector('[data-btn-clear]').addEventListener('click', function () {
      stopStream();
      hiddenInput.value = '';
      previewImg.src = '';
      showState('idle');
    });
    root.querySelector('[data-btn-upload]').addEventListener('click', function () {
      fileInput.click();
    });
    fileInput.addEventListener('change', function (e) {
      var file = e.target.files && e.target.files[0];
      if (!file) return;
      var reader = new FileReader();
      reader.onload = function (ev) {
        var img = new Image();
        img.onload = function () {
          setCapturedPhoto(compressToJpeg(img, img.width, img.height, false));
        };
        img.src = ev.target.result;
      };
      reader.readAsDataURL(file);
      fileInput.value = '';
    });

    if (hiddenInput.value) {
      previewImg.src = hiddenInput.value;
      showState('preview');
    } else {
      showState('idle');
    }

    window.addEventListener('beforeunload', stopStream);
  };
})();
