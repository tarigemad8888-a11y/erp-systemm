<?php
require_once 'includes/functions.php';
requireLogin();

$prefix = DB_PREFIX;

// إحصائيات سريعة
$totalAccounts = $db->fetchOne("SELECT COUNT(*) as cnt FROM {$prefix}chart_of_accounts")['cnt'] ?? 0;
$totalCostCenters = $db->fetchOne("SELECT COUNT(*) as cnt FROM {$prefix}cost_centers")['cnt'] ?? 0;
$totalEntries = $db->fetchOne("SELECT COUNT(*) as cnt FROM {$prefix}journal_entries")['cnt'] ?? 0;

$pageTitle = getPageTitle();
include 'includes/header.php';
?>

<div class="container-fluid">
    <h4 class="mb-4">📊 لوحة التحكم</h4>
    
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <h1 class="display-4"><?= $totalAccounts ?></h1>
                    <p class="mb-0">إجمالي الحسابات</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h1 class="display-4"><?= $totalCostCenters ?></h1>
                    <p class="mb-0">مراكز التكلفة</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <h1 class="display-4"><?= $totalEntries ?></h1>
                    <p class="mb-0">القيود اليومية</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-dark">
                <div class="card-body text-center">
                    <h1 class="display-4"><?= date('Y') ?></h1>
                    <p class="mb-0">السنة المالية</p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-light">⚡ روابط سريعة</div>
                <div class="card-body">
                    <a href="modules/accounts/chart_of_accounts.php" class="btn btn-outline-primary m-1">📋 الدليل المحاسبي</a>
                    <a href="modules/accounts/cost_centers.php" class="btn btn-outline-success m-1">🏢 مراكز التكلفة</a>
                    <a href="modules/accounts/journal_entries.php" class="btn btn-outline-info m-1">📝 قيود يومية</a>
                    <a href="modules/accounts/reports/trial_balance.php" class="btn btn-outline-secondary m-1">⚖️ ميزان المراجعة</a>
                </div>
            </div>
        </div>

    </div>
</div>

<?php include 'includes/footer.php'; ?>