<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? "ERP" ?> | tariig</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/erp_system/assets/css/style.css" rel="stylesheet">
    <link href="/erp_system/assets/css/sidebar.css" rel="stylesheet">
    <!-- تحميل jQuery و Bootstrap JS مبكراً -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body>
<?php include __DIR__."/sidebar.php"; ?>
<div class="app-main">
    <nav class="navbar topbar navbar-light px-4 mb-3">
        <div class="container-fluid">
            <div class="d-flex align-items-center gap-2">
                <button class="sidebar-toggle" type="button" id="sidebarToggle"><i class="bi bi-list"></i></button>
                <span class="navbar-brand mb-0 h5"><?= $pageTitle ?? "إدارة الحسابات" ?></span>
            </div>
        </div>
    </nav>

    <?php
    // =============================================
    // إضافة زر الرجوع إلى أزرار الوصول السريع
    // يعمل تلقائياً في صفحات التهيئة المحاسبية وحركة الحسابات
    // =============================================
    
    $current_file = basename($_SERVER['PHP_SELF']);
    
    // قائمة صفحات التهيئة المحاسبية (توجه إلى accounting_setup.php)
    $accounting_pages = [
        'chart_of_accounts.php',
        'account_groups.php',
        'analytical_accounts.php',
        'account_roles.php',
        'link_accounts.php',
        'cost_centers.php',
        'payment_methods.php',
        'payment_ratios.php',
        'operation_types.php',
        'accounting_paths.php',
        'operation_settings.php',
        'service_invoices.php',
        'manage_account_paths.php',
        'auto_journal_entry.php',
        'expense_distribution.php'
    ];
    
    // قائمة صفحات حركة الحسابات (توجه إلى movement_shortcuts.php)
    $movement_pages = [
        'opening_balances.php',
        'journal_entries.php',
        'receipt_vouchers.php',
        'payment_vouchers.php',
        'request_receipt.php',
        'request_payment.php',
        'branch_budgets.php',
        'update_movements.php',
        'electronic_notices.php',
        'bank_reconciliation.php'
    ];
    
    // لا نعرض الزر في صفحات الأزرار نفسها
    $exclude_pages = ['accounting_setup.php', 'movement_shortcuts.php'];
    
    $back_url = null;
    $back_title = null;
    
    if (!in_array($current_file, $exclude_pages)) {
        if (in_array($current_file, $accounting_pages)) {
            $back_url = '/erp_system/modules/accounts/accounting_setup.php';
            $back_title = 'رجوع';
        } elseif (in_array($current_file, $movement_pages)) {
            $back_url = '/erp_system/modules/accounts/movement_shortcuts.php';
            $back_title = 'رجوع';
        }
    }
    
    if ($back_url && $back_title):
    ?>
    <div class="back-button-wrapper" style="padding: 0 20px 15px 20px; margin-top: -10px;">
        <a href="<?= htmlspecialchars($back_url) ?>" class="btn-back-to-shortcuts">
            <i class="bi bi-arrow-right-circle"></i> <?= $back_title ?>
        </a>
    </div>
    <style>
        .btn-back-to-shortcuts {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(135deg, #0f766e, #14b8a6);
            color: white;
            padding: 8px 24px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.2s ease;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .btn-back-to-shortcuts:hover {
            background: linear-gradient(135deg, #0d9488, #0f766e);
            transform: translateX(-5px);
            color: white;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .btn-back-to-shortcuts i {
            font-size: 1.2rem;
        }
    </style>
    <?php endif; ?>
    
    <!-- بداية المحتوى الخاص بكل صفحة -->