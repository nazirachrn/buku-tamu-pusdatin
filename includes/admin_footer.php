      </div>
    </main>
  </div>

  <script src="../assets/js/ui.js"></script>
  <script>
    (function () {
      var sidebar = document.getElementById('adminSidebar');
      var backdrop = document.getElementById('sidebarBackdrop');
      var openBtn = document.getElementById('mobileMenuBtn');
      var closeBtn = document.getElementById('mobileCloseBtn');

      function closeSidebar() {
        sidebar.classList.remove('open');
        backdrop.classList.remove('open');
      }
      if (openBtn) {
        openBtn.addEventListener('click', function () {
          sidebar.classList.add('open');
          backdrop.classList.add('open');
        });
      }
      if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
      if (backdrop) backdrop.addEventListener('click', closeSidebar);

      var clockEl = document.getElementById('liveClock');
      var hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
      var bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
      function updateClock() {
        if (!clockEl) return;
        var now = new Date();
        var hh = String(now.getHours()).padStart(2, '0');
        var mm = String(now.getMinutes()).padStart(2, '0');
        var ss = String(now.getSeconds()).padStart(2, '0');
        clockEl.textContent = hari[now.getDay()] + ', ' + now.getDate() + ' ' + bulan[now.getMonth()] + ' ' + now.getFullYear() + ' • ' + hh + ':' + mm + ':' + ss + ' WIB';
      }
      updateClock();
      setInterval(updateClock, 1000);

      <?php if (!empty($flash)): ?>
        showToast(<?= json_encode($flash['message']) ?>, <?= json_encode($flash['type']) ?>);
      <?php endif; ?>
    })();
  </script>
  <?php if (!empty($extraFooterHtml)) echo $extraFooterHtml; ?>
</body>
</html>
