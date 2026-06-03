<?php
$currentFile = basename($_SERVER['PHP_SELF']);
$currentPath = $_SERVER['PHP_SELF'] ?? '';

function sidebar_is_current($url, $currentFile, $currentPath) {
    if ($url === '#') return false;
    $path = parse_url($url, PHP_URL_PATH) ?: $url;
    return basename($path) === $currentFile || strpos($currentPath, $path) !== false;
}

function sidebar_group_active($items, $currentFile, $currentPath) {
    foreach ($items as $item) {
        if (isset($item['url']) && sidebar_is_current($item['url'], $currentFile, $currentPath)) return true;
        if (isset($item['items']) && sidebar_group_active($item['items'], $currentFile, $currentPath)) return true;
    }
    return false;
}

function sidebar_render_items($items, $currentFile, $currentPath, $level = 1) {
    foreach ($items as $item) {
        $hasChildren = isset($item['items']) && is_array($item['items']) && count($item['items']) > 0;
        $active = $hasChildren ? (sidebar_is_current($item['url'] ?? '#', $currentFile, $currentPath) || sidebar_group_active($item['items'], $currentFile, $currentPath)) : sidebar_is_current($item['url'] ?? '#', $currentFile, $currentPath);
        $id = 'menu_' . md5(($item['title'] ?? '') . $level);
        $paddingClass = $level > 1 ? ' sidebar-nested' : '';

        if ($hasChildren) {
            $parentUrl = $item['url'] ?? '#';
            $titleRaw = $item['title'] ?? '';
            $titleClean = trim($titleRaw);
            $isAccountingSetup = ($titleClean === 'التهيئة المحاسبية' || mb_strpos($titleClean, 'التهيئة المحاسبية') !== false);
            $isMovement = ($titleClean === 'حركة الحسابات' || mb_strpos($titleClean, 'حركة الحسابات') !== false);
            $specialClass = '';
            if ($isAccountingSetup) $specialClass = ' accounting-setup-menu';
            if ($isMovement) $specialClass = ' movement-menu';
            
            echo '<li class="sidebar-item' . $specialClass . '">';

            // المعاملة الخاصة للتهيئة المحاسبية (إعادة أزرار الوصول السريع)
            if ($isAccountingSetup) {
                $safeParentUrl = htmlspecialchars($parentUrl, ENT_QUOTES, 'UTF-8');
                echo '<div class="sidebar-link sidebar-parent sidebar-parent-split ' . ($active ? 'active' : '') . '">';
                echo '<a class="sidebar-parent-title accounting-setup-title-link" href="' . $safeParentUrl . '" title="فتح شاشة أزرار الوصول السريع">';
                echo '<span class="sidebar-title"><i class="bi ' . htmlspecialchars($item['icon'] ?? 'bi-circle', ENT_QUOTES, 'UTF-8') . '"></i><span>' . htmlspecialchars($titleRaw, ENT_QUOTES, 'UTF-8') . '</span></span>';
                echo '</a>';
                echo '<button class="sidebar-collapse-btn accounting-setup-arrow-btn" type="button" data-bs-toggle="collapse" data-bs-target="#' . $id . '" aria-expanded="' . ($active ? 'true' : 'false') . '" aria-controls="' . $id . '" title="فتح القائمة المنسدلة">';
                echo '<i class="bi bi-chevron-down sidebar-arrow"></i>';
                echo '</button>';
                echo '</div>';
            }
            // المعاملة الخاصة لحركة الحسابات (أزرار وصول سريع بلون أخضر)
            elseif ($isMovement) {
                $safeParentUrl = htmlspecialchars($parentUrl, ENT_QUOTES, 'UTF-8');
                echo '<div class="sidebar-link sidebar-parent sidebar-parent-split ' . ($active ? 'active' : '') . '">';
                echo '<a class="sidebar-parent-title movement-title-link" href="' . $safeParentUrl . '" title="فتح شاشة أزرار الوصول السريع لحركة الحسابات">';
                echo '<span class="sidebar-title"><i class="bi ' . htmlspecialchars($item['icon'] ?? 'bi-circle', ENT_QUOTES, 'UTF-8') . '"></i><span>' . htmlspecialchars($titleRaw, ENT_QUOTES, 'UTF-8') . '</span></span>';
                echo '</a>';
                echo '<button class="sidebar-collapse-btn movement-arrow-btn" type="button" data-bs-toggle="collapse" data-bs-target="#' . $id . '" aria-expanded="' . ($active ? 'true' : 'false') . '" aria-controls="' . $id . '" title="فتح القائمة المنسدلة">';
                echo '<i class="bi bi-chevron-down sidebar-arrow"></i>';
                echo '</button>';
                echo '</div>';
            }
            // باقي الأقسام العادية
            else {
                if ($parentUrl !== '#') {
                    echo '<div class="sidebar-link sidebar-parent sidebar-parent-split ' . ($active ? 'active' : '') . '">';
                    echo '<a class="sidebar-parent-title" href="' . htmlspecialchars($parentUrl, ENT_QUOTES, 'UTF-8') . '">';
                    echo '<span class="sidebar-title"><i class="bi ' . htmlspecialchars($item['icon'] ?? 'bi-circle', ENT_QUOTES, 'UTF-8') . '"></i><span>' . htmlspecialchars($titleRaw, ENT_QUOTES, 'UTF-8') . '</span></span>';
                    echo '</a>';
                    echo '<button class="sidebar-collapse-btn" type="button" data-bs-toggle="collapse" data-bs-target="#' . $id . '" aria-expanded="' . ($active ? 'true' : 'false') . '" aria-controls="' . $id . '" title="فتح القائمة">';
                    echo '<i class="bi bi-chevron-down sidebar-arrow"></i>';
                    echo '</button>';
                    echo '</div>';
                } else {
                    echo '<button class="sidebar-link sidebar-parent ' . ($active ? 'active' : '') . '" type="button" data-bs-toggle="collapse" data-bs-target="#' . $id . '" aria-expanded="' . ($active ? 'true' : 'false') . '" aria-controls="' . $id . '">';
                    echo '<span class="sidebar-title"><i class="bi ' . htmlspecialchars($item['icon'] ?? 'bi-circle', ENT_QUOTES, 'UTF-8') . '"></i><span>' . htmlspecialchars($titleRaw, ENT_QUOTES, 'UTF-8') . '</span></span>';
                    echo '<i class="bi bi-chevron-down sidebar-arrow"></i>';
                    echo '</button>';
                }
            }

            echo '<ul class="collapse ' . ($active ? 'show' : '') . ' sidebar-submenu' . $paddingClass . '" id="' . $id . '">';
            sidebar_render_items($item['items'], $currentFile, $currentPath, $level + 1);
            echo '</ul>';
            echo '</li>';
        } else {
            $url = htmlspecialchars($item['url'] ?? '#', ENT_QUOTES, 'UTF-8');
            $titleRaw = $item['title'] ?? '';
            echo '<li class="sidebar-item">';
            echo '<a class="sidebar-link ' . ($active ? 'active' : '') . '" href="' . $url . '">';
            echo '<span class="sidebar-title"><i class="bi ' . htmlspecialchars($item['icon'] ?? 'bi-dot', ENT_QUOTES, 'UTF-8') . '"></i><span>' . htmlspecialchars($titleRaw, ENT_QUOTES, 'UTF-8') . '</span></span>';
            echo '</a>';
            echo '</li>';
        }
    }
}

// ===================== القائمة الجانبية بعد التعديل =====================
$menus = [
    ['title' => 'الرئيسية', 'icon' => 'bi-speedometer2', 'url' => '/erp_system/index.php'],
    ['title' => 'الإدارة المالية والمحاسبة', 'icon' => 'bi-calculator', 'items' => [
        // التهيئة المحاسبية (تم إعادة أزرار الوصول السريع)
        ['title' => 'التهيئة المحاسبية', 'icon' => 'bi-gear', 'url' => '/erp_system/modules/accounts/accounting_setup.php', 'items' => [
            // تم حذف "إعدادات الحسابات" بناءً على الطلب السابق
            ['title' => 'الدليل المحاسبي', 'icon' => 'bi-list-tree', 'url' => '/erp_system/modules/accounts/chart_of_accounts.php'],
            ['title' => 'مجموعات الحسابات', 'icon' => 'bi-boxes', 'url' => '/erp_system/modules/accounts/account_groups.php'],
            ['title' => 'الحسابات التحليلية', 'icon' => 'bi-search', 'url' => '/erp_system/modules/accounts/analytical_accounts.php'],
            ['title' => 'أدوار الحسابات', 'icon' => 'bi-shield-check', 'url' => '/erp_system/modules/accounts/account_roles.php'],
            ['title' => 'ربط الحسابات', 'icon' => 'bi-link', 'url' => '/erp_system/modules/accounts/link_accounts.php'],
            ['title' => 'مراكز التكلفة', 'icon' => 'bi-building', 'url' => '/erp_system/modules/accounts/cost_centers.php'],
            ['title' => 'طرق الدفع', 'icon' => 'bi-credit-card', 'url' => '/erp_system/modules/accounts/payment_methods.php'],
            ['title' => 'نسب طرق الدفع', 'icon' => 'bi-percent', 'url' => '/erp_system/modules/accounts/payment_ratios.php'],
            ['title' => 'نوع العملية', 'icon' => 'bi-tags', 'url' => '/erp_system/modules/accounts/operation_types.php'],
            ['title' => 'المسارات المحاسبية', 'icon' => 'bi-signpost-split', 'url' => '/erp_system/modules/accounts/accounting_paths.php'],
            ['title' => 'خيارات القيد التلقائي', 'icon' => 'bi-magic', 'url' => '/erp_system/modules/accounts/operation_settings.php'],
            ['title' => 'الفواتير الخدمية', 'icon' => 'bi-file-earmark-text', 'url' => '/erp_system/modules/accounts/service_invoices.php'],
            ['title' => 'إدارة المسارات', 'icon' => 'bi-diagram-2', 'url' => '/erp_system/modules/accounts/manage_account_paths.php'],
            ['title' => 'قيد تلقائي', 'icon' => 'bi-lightning-charge', 'url' => '/erp_system/modules/accounts/auto_journal_entry.php'],
            ['title' => 'توزيع المصروفات المقدمة', 'icon' => 'bi-cash-stack', 'url' => '/erp_system/modules/accounts/expense_distribution.php'],
        ]],

        // لوحات وتحكم الوقود
        ['title' => 'لوحات وتحكم الوقود', 'icon' => 'bi-fuel-pump', 'items' => [
            ['title' => 'لوحة الإدارة المالية', 'icon' => 'bi-bar-chart', 'url' => '/erp_system/modules/accounts/financial_dashboard.php'],
            ['title' => 'ربط محاسبة الوقود', 'icon' => 'bi-diagram-3', 'url' => '/erp_system/modules/accounts/fuel_accounting_settings.php'],
            ['title' => 'وردية وقود وقيد تلقائي', 'icon' => 'bi-receipt-cutoff', 'url' => '/erp_system/modules/accounts/fuel_daily_operations.php'],
            ['title' => 'جسر محاسبة الوقود', 'icon' => 'bi-link-45deg', 'url' => '/erp_system/modules/accounts/fuel_accounting_bridge.php'],
        ]],

        // حركة الحسابات (مع أزرار وصول سريع خاصة بها)
        ['title' => 'حركة الحسابات', 'icon' => 'bi-arrow-left-right', 'url' => '/erp_system/modules/accounts/movement_shortcuts.php', 'items' => [
            ['title' => 'الرصيد الافتتاحي', 'icon' => 'bi-flag', 'url' => '/erp_system/modules/accounts/opening_balances.php'],
            ['title' => 'قيود يومية', 'icon' => 'bi-journal-text', 'url' => '/erp_system/modules/accounts/journal_entries.php'],
            ['title' => 'سندات القبض', 'icon' => 'bi-box-arrow-in-down', 'url' => '/erp_system/modules/accounts/receipt_vouchers.php'],
            ['title' => 'سندات الصرف', 'icon' => 'bi-box-arrow-up', 'url' => '/erp_system/modules/accounts/payment_vouchers.php'],
            ['title' => 'طلب سند قبض', 'icon' => 'bi-inbox', 'url' => '/erp_system/modules/accounts/request_receipt.php'],
            ['title' => 'طلب سند صرف', 'icon' => 'bi-send', 'url' => '/erp_system/modules/accounts/request_payment.php'],
            ['title' => 'ميزانية الفروع', 'icon' => 'bi-bank', 'url' => '/erp_system/modules/accounts/branch_budgets.php'],
            ['title' => 'تحديث بيانات الحركة', 'icon' => 'bi-arrow-clockwise', 'url' => '/erp_system/modules/accounts/update_movements.php'],
            ['title' => 'الإشعارات الإلكترونية', 'icon' => 'bi-bell', 'url' => '/erp_system/modules/accounts/electronic_notices.php'],
            ['title' => 'مطابقة البنوك', 'icon' => 'bi-bank2', 'url' => '/erp_system/modules/accounts/bank_reconciliation.php'],
        ]],

        // التقارير المالية
        ['title' => 'التقارير المالية', 'icon' => 'bi-graph-up-arrow', 'items' => [
            ['title' => 'تقرير الفواتير', 'icon' => 'bi-file-earmark-spreadsheet', 'url' => '/erp_system/modules/accounts/reports/invoice_report.php'],
            ['title' => 'كشف حساب', 'icon' => 'bi-card-list', 'url' => '/erp_system/modules/accounts/reports/account_statement.php'],
            ['title' => 'تقرير القيود', 'icon' => 'bi-journals', 'url' => '/erp_system/modules/accounts/reports/entries_report.php'],
            ['title' => 'تقرير السندات', 'icon' => 'bi-receipt', 'url' => '/erp_system/modules/accounts/reports/vouchers_report.php'],
            ['title' => 'أداء الفروع', 'icon' => 'bi-activity', 'url' => '/erp_system/modules/accounts/reports/branch_performance.php'],
            ['title' => 'ميزان المراجعة', 'icon' => 'bi-balance-scale', 'url' => '/erp_system/modules/accounts/reports/trial_balance.php'],
            ['title' => 'الميزانية العمومية', 'icon' => 'bi-bank', 'url' => '/erp_system/modules/accounts/reports/balance_sheet.php'],
            ['title' => 'قائمة الأرباح والخسائر', 'icon' => 'bi-graph-up', 'url' => '/erp_system/modules/accounts/reports/profit_loss.php'],
            ['title' => 'القوائم المالية', 'icon' => 'bi-files', 'url' => '/erp_system/modules/accounts/reports/financial_statements.php'],
            ['title' => 'تقرير الدليل المحاسبي', 'icon' => 'bi-list-columns', 'url' => '/erp_system/modules/accounts/reports/chart_of_accounts_report.php'],
        ]],

        // المراجعة والإقفال
        ['title' => 'المراجعة والإقفال', 'icon' => 'bi-check2-circle', 'items' => [
            ['title' => 'تدقيق البيانات', 'icon' => 'bi-clipboard-check', 'url' => '/erp_system/modules/accounts/audit_entries.php'],
            ['title' => 'ترحيل البيانات', 'icon' => 'bi-upload', 'url' => '/erp_system/modules/accounts/transfer_data.php'],
            ['title' => 'الإقفال الشهري', 'icon' => 'bi-lock', 'url' => '/erp_system/modules/accounts/monthly_closing.php'],
            ['title' => 'إقفال حسب المستخدم', 'icon' => 'bi-person-lock', 'url' => '/erp_system/modules/accounts/user_closing.php'],
            ['title' => 'إقفال بين تاريخين', 'icon' => 'bi-calendar-range', 'url' => '/erp_system/modules/accounts/closing_between.php'],
        ]],
    ]]
];
?>

<style>
/* =============================================
   تنسيق قسم "التهيئة المحاسبية" (مع أزرار الوصول السريع - أزرق)
   ============================================= */
.sidebar-item.accounting-setup-menu {
    margin: 8px 0;
    border-radius: 12px;
    background: linear-gradient(135deg, #1e3a8a, #3b82f6);
    border: none;
    box-shadow: 0 2px 8px rgba(0,0,0,0.2);
    transition: all 0.25s ease;
}
.sidebar-item.accounting-setup-menu:hover {
    background: linear-gradient(135deg, #1e40af, #2563eb);
    transform: translateY(-2px);
}
.sidebar-parent-split {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 12px;
}
.accounting-setup-title-link {
    flex: 1;
    text-decoration: none;
    font-weight: 700;
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    gap: 10px;
    color: #ffffff !important;
}
.accounting-setup-title-link .sidebar-title i {
    background: rgba(255,255,255,0.2);
    width: 28px;
    height: 28px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
}
.accounting-setup-title-link .sidebar-title span:last-child {
    color: #ffffff !important;
}
.accounting-setup-arrow-btn {
    background: rgba(255,255,255,0.2);
    border: none;
    width: 32px;
    height: 32px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    color: #ffffff;
}
.accounting-setup-arrow-btn:hover {
    background: rgba(255,255,255,0.4);
    transform: scale(1.05);
}
.sidebar-parent-split .sidebar-collapse-btn[aria-expanded="true"] .sidebar-arrow {
    transform: rotate(180deg);
}
.sidebar-item.accounting-setup-menu .sidebar-submenu {
    background: #f8fafc;
    margin: 0 8px 8px 8px;
    border-radius: 12px;
    padding: 6px 0;
    border: 1px solid #cbd5e1;
}
.sidebar-item.accounting-setup-menu .sidebar-submenu .sidebar-link {
    padding: 8px 16px;
    color: #1e293b;
    font-weight: 500;
}
.sidebar-item.accounting-setup-menu .sidebar-submenu .sidebar-link:hover {
    background: #dbeafe;
    color: #1e3a8a;
}

/* =============================================
   تنسيق قسم "حركة الحسابات" (أخضر فيروزي)
   ============================================= */
.sidebar-item.movement-menu {
    margin: 8px 0;
    border-radius: 12px;
    background: linear-gradient(135deg, #0f766e, #14b8a6);
    border: none;
    box-shadow: 0 2px 8px rgba(0,0,0,0.2);
    transition: all 0.25s ease;
}
.sidebar-item.movement-menu:hover {
    background: linear-gradient(135deg, #0d9488, #0f766e);
    transform: translateY(-2px);
}
.movement-title-link {
    flex: 1;
    text-decoration: none;
    font-weight: 700;
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    gap: 10px;
    color: #ffffff !important;
}
.movement-title-link .sidebar-title i {
    background: rgba(255,255,255,0.2);
    width: 28px;
    height: 28px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
}
.movement-arrow-btn {
    background: rgba(255,255,255,0.2);
    border: none;
    width: 32px;
    height: 32px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    color: #ffffff;
}
.movement-arrow-btn:hover {
    background: rgba(255,255,255,0.4);
    transform: scale(1.05);
}
.sidebar-item.movement-menu .sidebar-submenu {
    background: #f8fafc;
    margin: 0 8px 8px 8px;
    border-radius: 12px;
    padding: 6px 0;
    border: 1px solid #cbd5e1;
}
.sidebar-item.movement-menu .sidebar-submenu .sidebar-link {
    padding: 8px 16px;
    color: #1e293b;
    font-weight: 500;
}
.sidebar-item.movement-menu .sidebar-submenu .sidebar-link:hover {
    background: #ccfbf1;
    color: #0f766e;
}

/* تحسينات عامة */
.sidebar-list {
    list-style: none;
    padding: 0;
    margin: 0;
}
.sidebar-link {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 12px;
    border-radius: 10px;
    transition: all 0.2s;
    cursor: pointer;
}
.sidebar-link .sidebar-title {
    display: flex;
    align-items: center;
    gap: 10px;
}
</style>

<aside id="appSidebar" class="app-sidebar">
    <div class="sidebar-brand">
        <div class="brand-logo"><i class="bi bi-fuel-pump-fill"></i></div>
        <div>
            <div class="brand-title">نظام الوقود</div>
            <div class="brand-subtitle">الإدارة المالية والتشغيل</div>
        </div>
    </div>

    <div class="sidebar-search">
        <i class="bi bi-search"></i>
        <input type="text" id="sidebarSearch" placeholder="بحث في القائمة">
    </div>

    <nav class="sidebar-nav" id="sidebarMenu">
        <ul class="sidebar-list">
            <?php sidebar_render_items($menus, $currentFile, $currentPath); ?>
        </ul>
    </nav>

    <div class="sidebar-footer">
        <span>tariig</span>
        <small>الإصدار 5.7.2.0.3</small>
    </div>
</aside>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<script>
// تدوير السهم للتهيئة المحاسبية
document.querySelectorAll('.accounting-setup-arrow-btn, .movement-arrow-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const icon = this.querySelector('.sidebar-arrow');
        if (icon) {
            const expanded = this.getAttribute('aria-expanded') === 'true';
            icon.style.transform = expanded ? 'rotate(180deg)' : 'rotate(0deg)';
        }
    });
});

// وظيفة البحث
const searchInput = document.getElementById('sidebarSearch');
if (searchInput) {
    searchInput.addEventListener('input', function(e) {
        const term = e.target.value.trim().toLowerCase();
        const allItems = document.querySelectorAll('.sidebar-item');
        if (term === '') {
            allItems.forEach(item => item.style.display = '');
            return;
        }
        allItems.forEach(item => {
            const text = item.innerText.toLowerCase();
            if (text.includes(term)) {
                item.style.display = '';
                let parent = item.closest('.collapse');
                while (parent) {
                    if (parent.classList.contains('collapse')) {
                        parent.classList.add('show');
                        const toggleBtn = document.querySelector(`[data-bs-target="#${parent.id}"]`);
                        if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'true');
                    }
                    parent = parent.parentElement.closest('.collapse');
                }
            } else {
                item.style.display = 'none';
            }
        });
    });
}
</script>