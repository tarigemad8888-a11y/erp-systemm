document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('sidebarSearch');
    const sidebar = document.getElementById('appSidebar');
    const toggle = document.getElementById('sidebarToggle');
    const backdrop = document.getElementById('sidebarBackdrop');

    if (toggle) {
        toggle.addEventListener('click', function () {
            document.body.classList.toggle('sidebar-open');
        });
    }
    if (backdrop) {
        backdrop.addEventListener('click', function () {
            document.body.classList.remove('sidebar-open');
        });
    }

    if (searchInput && sidebar) {
        searchInput.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            const links = sidebar.querySelectorAll('.sidebar-item');
            if (!q) {
                links.forEach(item => item.classList.remove('sidebar-hidden'));
                return;
            }
            links.forEach(item => {
                const text = item.textContent.toLowerCase();
                item.classList.toggle('sidebar-hidden', !text.includes(q));
            });
            sidebar.querySelectorAll('.collapse').forEach(el => {
                if (el.textContent.toLowerCase().includes(q)) {
                    bootstrap.Collapse.getOrCreateInstance(el, {toggle:false}).show();
                }
            });
        });
    }
});

/* التهيئة المحاسبية: ضغطة واحدة تفتح الصفحة وتترك القائمة المنسدلة مفتوحة */
document.addEventListener('DOMContentLoaded', function () {
    function openAccountingSetupMenu() {
        document.querySelectorAll('[data-accounting-setup-link="1"]').forEach(function (link) {
            const targetSelector = link.getAttribute('data-collapse-target');
            const target = targetSelector ? document.querySelector(targetSelector) : null;
            if (!target) return;

            target.classList.add('show');
            target.style.display = 'block';
            link.setAttribute('aria-expanded', 'true');
            link.classList.add('active');

            if (window.bootstrap && bootstrap.Collapse) {
                bootstrap.Collapse.getOrCreateInstance(target, { toggle: false }).show();
            }

            const parentCollapse = link.closest('.collapse');
            if (parentCollapse) {
                parentCollapse.classList.add('show');
                parentCollapse.style.display = 'block';
                if (window.bootstrap && bootstrap.Collapse) {
                    bootstrap.Collapse.getOrCreateInstance(parentCollapse, { toggle: false }).show();
                }
            }
        });
    }

    const currentPath = window.location.pathname.replace(/\\/g, '/');
    if (currentPath.indexOf('/modules/accounts/accounting_setup.php') !== -1 || sessionStorage.getItem('openAccountingSetupMenu') === '1') {
        openAccountingSetupMenu();
        setTimeout(openAccountingSetupMenu, 150);
        sessionStorage.removeItem('openAccountingSetupMenu');
    }

    document.querySelectorAll('[data-accounting-setup-link="1"]').forEach(function (link) {
        link.addEventListener('click', function () {
            sessionStorage.setItem('openAccountingSetupMenu', '1');
            openAccountingSetupMenu();
        });
    });
});
