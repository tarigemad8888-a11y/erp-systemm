<?php
require_once '../../includes/functions.php';
requireLogin();
$pageTitle = 'إعدادات الحسابات';
include '../../includes/header.php';
?>

<div class="container-fluid">
    <h4 class="mb-4">⚙️ إعدادات الحسابات – الوصول السريع</h4>
    <div class="row g-3">
        <div class="col-lg-3 col-md-4 col-sm-6"><a href="chart_of_accounts.php" class="card text-center text-decoration-none border-0 shadow-sm h-100"><div class="card-body py-4"><div style="font-size: 2.5rem;">📋</div><h6 class="mt-2">الدليل المحاسبي</h6></div></a></div>
        <div class="col-lg-3 col-md-4 col-sm-6"><a href="cost_centers.php" class="card text-center text-decoration-none border-0 shadow-sm h-100"><div class="card-body py-4"><div style="font-size: 2.5rem;">🏢</div><h6 class="mt-2">مراكز التكلفة</h6></div></a></div>
        <div class="col-lg-3 col-md-4 col-sm-6"><a href="account_groups.php" class="card text-center text-decoration-none border-0 shadow-sm h-100"><div class="card-body py-4"><div style="font-size: 2.5rem;">📦</div><h6 class="mt-2">مجموعات العمليات</h6></div></a></div>
        <div class="col-lg-3 col-md-4 col-sm-6"><a href="link_accounts.php" class="card text-center text-decoration-none border-0 shadow-sm h-100"><div class="card-body py-4"><div style="font-size: 2.5rem;">🔗</div><h6 class="mt-2">ربط الأدوار بالحسابات</h6></div></a></div>
        <div class="col-lg-3 col-md-4 col-sm-6"><a href="service_invoices.php" class="card text-center text-decoration-none border-0 shadow-sm h-100"><div class="card-body py-4"><div style="font-size: 2.5rem;">📄</div><h6 class="mt-2">الفواتير الخدمية</h6></div></a></div>
        <div class="col-lg-3 col-md-4 col-sm-6"><a href="journal_entries.php" class="card text-center text-decoration-none border-0 shadow-sm h-100"><div class="card-body py-4"><div style="font-size: 2.5rem;">📝</div><h6 class="mt-2">القيود اليومية</h6></div></a></div>
        <div class="col-lg-3 col-md-4 col-sm-6"><a href="reports/trial_balance.php" class="card text-center text-decoration-none border-0 shadow-sm h-100"><div class="card-body py-4"><div style="font-size: 2.5rem;">⚖️</div><h6 class="mt-2">ميزان المراجعة</h6></div></a></div>
        <div class="col-lg-3 col-md-4 col-sm-6"><a href="reports/balance_sheet.php" class="card text-center text-decoration-none border-0 shadow-sm h-100"><div class="card-body py-4"><div style="font-size: 2.5rem;">🏦</div><h6 class="mt-2">الميزانية العمومية</h6></div></a></div>
    </div>
</div>
<style>.card:hover{transform:translateY(-3px);}</style>
<?php include '../../includes/footer.php'; ?>