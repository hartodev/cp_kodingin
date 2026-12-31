// ============================================================
//  RINOVA - Panel Admin JS
//  public/backend/assets/js/admin.js
//  Tanpa build step. Semua fitur lama tetap ada.
// ============================================================

document.addEventListener('DOMContentLoaded', function () {

    var sidebar = document.getElementById('sidebar');
    var mainWrapper = document.getElementById('mainWrapper');
    var toggleBtn = document.getElementById('sidebarToggle');
    var overlay = document.getElementById('rvOverlay');

    function isMobile() { return window.innerWidth <= 1024; }

    function store(key, value) {
        try { localStorage.setItem(key, value); } catch (e) { /* abaikan */ }
    }
    function read(key) {
        try { return localStorage.getItem(key); } catch (e) { return null; }
    }

    // -- Buka/tutup sidebar -----------------------------------------
    if (toggleBtn && sidebar && mainWrapper) {
        toggleBtn.addEventListener('click', function () {
            if (isMobile()) {
                sidebar.classList.toggle('mobile-open');
            } else {
                sidebar.classList.toggle('collapsed');
                mainWrapper.classList.toggle('sidebar-collapsed');
                store('sidebarCollapsed', sidebar.classList.contains('collapsed'));
            }
        });

        if (read('sidebarCollapsed') === 'true' && !isMobile()) {
            sidebar.classList.add('collapsed');
            mainWrapper.classList.add('sidebar-collapsed');
        }
    }

    if (overlay && sidebar) {
        overlay.addEventListener('click', function () { sidebar.classList.remove('mobile-open'); });
    }

    window.addEventListener('resize', function () {
        if (!isMobile() && sidebar) { sidebar.classList.remove('mobile-open'); }
    });

    // -- Gulir menu aktif ke tampilan --------------------------------
    var activeItem = sidebar ? sidebar.querySelector('.menu-item.active') : null;
    if (activeItem && activeItem.scrollIntoView) {
        activeItem.scrollIntoView({ block: 'center' });
    }

    // -- Cari menu ---------------------------------------------------
    var search = document.getElementById('rvMenuSearch');
    var menu = document.getElementById('rvMenu');
    if (search && menu) {
        search.addEventListener('input', function () {
            var q = search.value.trim().toLowerCase();
            menu.querySelectorAll('.menu-group').forEach(function (group) {
                var visible = 0;
                group.querySelectorAll('a.menu-item').forEach(function (item) {
                    var hit = q === '' || item.textContent.toLowerCase().indexOf(q) !== -1;
                    item.classList.toggle('rv-hidden', !hit);
                    if (hit) { visible++; }
                });
                var hasLinks = group.querySelector('a.menu-item') !== null;
                group.classList.toggle('rv-hidden', hasLinks && visible === 0);
            });
        });
        search.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                var first = menu.querySelector('a.menu-item:not(.rv-hidden)');
                if (first) { window.location.href = first.href; }
            }
            if (e.key === 'Escape') { search.value = ''; search.dispatchEvent(new Event('input')); }
        });
        document.addEventListener('keydown', function (e) {
            var tag = (document.activeElement && document.activeElement.tagName) || '';
            if (e.key === '/' && tag !== 'INPUT' && tag !== 'TEXTAREA' && tag !== 'SELECT') {
                e.preventDefault();
                if (isMobile() && sidebar) { sidebar.classList.add('mobile-open'); }
                search.focus();
            }
        });
    }

    // -- Dropdown header ---------------------------------------------
    document.querySelectorAll('[data-rv-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            var target = document.getElementById(btn.getAttribute('data-rv-toggle'));
            document.querySelectorAll('.rv-dropdown-menu.open').forEach(function (m) {
                if (m !== target) { m.classList.remove('open'); }
            });
            if (target) { target.classList.toggle('open'); }
        });
    });
    document.addEventListener('click', function (e) {
        document.querySelectorAll('.rv-dropdown-menu.open').forEach(function (m) {
            if (!m.contains(e.target)) { m.classList.remove('open'); }
        });
    });

    // -- Pesan sukses hilang sendiri setelah 4 detik -----------------
    //    Pesan error validasi (.rv-alert-stay) tetap tampil.
    document.querySelectorAll('.alert:not(.rv-alert-stay)').forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(function () { alert.remove(); }, 500);
        }, 4000);
    });

    // -- Konfirmasi hapus --------------------------------------------
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            var msg = el.getAttribute('data-confirm') || 'Yakin ingin menghapus data ini?';
            if (!confirm(msg)) { e.preventDefault(); }
        });
    });

    // -- CSRF token untuk fetch --------------------------------------
    var csrfToken = document.querySelector('meta[name="csrf-token"]');
    if (csrfToken) { window._csrf = csrfToken.getAttribute('content'); }
});