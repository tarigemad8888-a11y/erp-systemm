<?php
require_once '../../../includes/functions.php';
requireLogin();

$prefix = DB_PREFIX;
$fromDate = $_GET['from_date'] ?? date('Y-m-01');
$toDate = $_GET['to_date'] ?? date('Y-m-d');

// حسابات الإيرادات والمصروفات (report_type = profit_loss)
$revenueAccounts = $db->fetchAll("SELECT id, account_code, account_name_ar FROM {$prefix}chart_of_accounts 
                                  WHERE report_type = 'profit_loss' AND nature = 'credit' AND is_active = 1 
                                  ORDER BY account_code");
$expenseAccounts = $db->fetchAll("SELECT id, account_code, account_name_ar FROM {$prefix}chart_of_accounts 
                                  WHERE report_type = 'profit_loss' AND nature = 'debit' AND is_active = 1 
                                  ORDER BY account_code");

function getTotalForAccount($accountId, $fromDate, $toDate) {
    global $db, $prefix;
    $result = $db->fetchOne("SELECT SUM(debit) as debit, SUM(credit) as credit 
                             FROM {$prefix}journal_entry_lines jel
                             JOIN {$prefix}journal_entries je ON jel.journal_entry_id = je.id
                             WHERE jel.account_id = ? AND je.entry_date BETWEEN ? AND ?", 
                             [$accountId, $fromDate, $toDate]);
    return ($result['credit'] ?? 0) - ($result['debit'] ?? 0);
}

$totalRevenue = 0;
$revenues = [];
foreach ($revenueAccounts as $acc) {
    $balance = getTotalForAccount($acc['id'], $fromDate, $toDate);
    $revenues[] = ['name' => $acc['account_name_ar'], 'balance' => $balance];
    $totalRevenue += $balance;
}

$totalExpense = 0;
$expenses = [];
foreach ($expenseAccounts as $acc) {
    $balance = getTotalForAccount($acc['id'], $fromDate, $toDate);
    $expenses[] = ['name' => $acc['account_name_ar'], 'balance' => $balance];
    $totalExpense += $balance;
}

$netProfit = $totalRevenue - $totalExpense;

$pageTitle = getPageTitle();
include '../../../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between mb-3">
        <h4>📈 قائمة الأرباح والخسائر</h4>
        <form method="GET" class="d-flex gap-2">
            <input type="date" name="from_date" class="form-control" value="<?= $fromDate ?>">
            <input type="date" name="to_date" class="form-control" value="<?= $toDate ?>">
            <button class="btn btn-primary">عرض</button>
            <button class="btn btn-success" onclick="window.print()">طباعة</button>
        </form>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-success text-white fw-bold">الإيرادات</div>
                <div class="card-body p-0">
                    <table class="table table-bordered mb-0">
                        <?php foreach ($revenues as $rev): ?>
                        <tr><td><?= htmlspecialchars($rev['name']) ?></td><td class="text-end"><?= formatNumber($rev['balance']) ?></td></tr>
                        <?php endforeach; ?>
                        <tr class="table-secondary fw-bold"><td>إجمالي الإيرادات</td><td class="text-end"><?= formatNumber($totalRevenue) ?></td></tr>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-danger text-white fw-bold">المصروفات</div>
                <div class="card-body p-0">
                    <table class="table table-bordered mb-0">
                        <?php foreach ($expenses as $exp): ?>
                        <tr><td><?= htmlspecialchars($exp['name']) ?></td><td class="text-end"><?= formatNumber($exp['balance']) ?></td></tr>
                        <?php endforeach; ?>
                        <tr class="table-secondary fw-bold"><td>إجمالي المصروفات</td><td class="text-end"><?= formatNumber($totalExpense) ?></td></tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="row mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-primary text-white fw-bold">صافي الربح / الخسارة</div>
                <div class="card-body text-center">
                    <h3 class="<?= $netProfit >= 0 ? 'text-success' : 'text-danger' ?>">
                        <?= formatNumber($netProfit) ?>
                    </h3>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../../includes/footer.php'; ?>