(function () {
  function ensureToastContainer() {
    var stack = document.getElementById('toast-stack');
    if (!stack) {
      stack = document.createElement('div');
      stack.id = 'toast-stack';
      stack.className = 'toast-stack';
      document.body.appendChild(stack);
    }
    return stack;
  }

  window.showToast = function (message, type) {
    type = type || 'info';
    var stack = ensureToastContainer();
    var item = document.createElement('div');
    item.className = 'toast-item toast-' + type;

    var span = document.createElement('span');
    span.textContent = message;

    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'toast-close';
    btn.innerHTML = '&times;';
    btn.onclick = function () {
      item.remove();
    };

    item.appendChild(span);
    item.appendChild(btn);
    stack.appendChild(item);

    setTimeout(function () {
      if (item.parentNode) item.remove();
    }, type === 'error' ? 4500 : 3200);
  };

  window.openConfirmModal = function (opts) {
    opts = opts || {};
    var existing = document.getElementById('global-confirm-modal');
    if (existing) existing.remove();

    var overlay = document.createElement('div');
    overlay.id = 'global-confirm-modal';
    overlay.className = 'modal-overlay';

    var variantClass = 'btn-primary';
    var iconBg = 'background:var(--primary-50);color:var(--primary-600);border:1px solid var(--primary-200);';
    var iconSvg = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" x2="12.01" y1="17" y2="17"/></svg>';
    if (opts.variant === 'danger') {
      variantClass = 'btn-danger';
      iconBg = 'background:var(--danger-light);color:var(--danger-color);border:1px solid #fecaca;';
      iconSvg = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" x2="12" y1="9" y2="13"/><line x1="12" x2="12.01" y1="17" y2="17"/></svg>';
    }
    if (opts.variant === 'warning') variantClass = 'btn-primary';

    overlay.innerHTML =
      '<div class="modal-container" style="max-width:420px;">' +
      '  <div style="height:5px;background:linear-gradient(90deg,var(--black-900) 0%,var(--primary-600) 100%);"></div>' +
      '  <div class="modal-header" style="border-bottom:none;padding-bottom:0.25rem;">' +
      '    <div style="display:flex;align-items:center;gap:0.75rem;">' +
      '      <span style="width:40px;height:40px;border-radius:12px;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;' + iconBg + '">' + iconSvg + '</span>' +
      '      <h3 style="font-size:1.02rem;font-weight:700;color:var(--black-900);margin:0;">' + (opts.title || 'Konfirmasi') + '</h3>' +
      '    </div>' +
      '    <button type="button" class="btn-close" data-cancel aria-label="Tutup">&times;</button>' +
      '  </div>' +
      '  <div class="modal-body" style="padding:0.85rem 1.35rem 1.35rem;">' +
      '    <p style="font-size:0.875rem;color:var(--text-muted);line-height:1.6;">' + (opts.message || 'Apakah Anda yakin ingin melanjutkan?') + '</p>' +
      '  </div>' +
      '  <div class="modal-footer">' +
      '    <button type="button" class="btn btn-outline" data-cancel>' + (opts.cancelText || 'Batal') + '</button>' +
      '    <button type="button" class="btn ' + variantClass + '" data-confirm>' + (opts.confirmText || 'Ya, Lanjutkan') + '</button>' +
      '  </div>' +
      '</div>';

    document.body.appendChild(overlay);

    var close = function () {
      document.removeEventListener('keydown', onKeyDown);
      overlay.remove();
    };
    var onKeyDown = function (e) {
      if (e.key === 'Escape') close();
    };
    document.addEventListener('keydown', onKeyDown);

    overlay.querySelectorAll('[data-cancel]').forEach(function (el) {
      el.addEventListener('click', close);
    });
    overlay.addEventListener('click', function (e) {
      if (e.target === overlay) close();
    });
    var confirmBtn = overlay.querySelector('[data-confirm]');
    confirmBtn.addEventListener('click', function () {
      close();
      if (typeof opts.onConfirm === 'function') opts.onConfirm();
    });
    confirmBtn.focus();
  };
})();
