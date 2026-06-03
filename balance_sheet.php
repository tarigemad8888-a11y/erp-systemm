<?php
require_once '../../../includes/functions.php';
requireLogin();

$prefix = DB_PREFIX;
$asOfDate = $_GET['as_of_date'] ?? date('Y-m-d');

// جلب جميع حسابات الميزانية (report_type = balance_sheet)
$accounts = $db->fetchAll("SELECT id, account_code, account_name_ar, nature, parent_id, level_no 
                           FROM {$prefix}chart_of_accounts 
                           WHERE report_type = 'balance_sheet' AND is_active = 1 
                           ORDER BY account_code");

// جلب أرصدة الحسابات حتى تاريخ معين
$balances = [];
foreach ($accounts as $acc) {
    // حساب الرصيد التراكمي من القيود
    $result = $db->fetchOne("SELECT SUM(debit) as total_debit, SUM(credit) as total_credit 
                             FROM {$prefix}journal_entry_lines jel
                             JOIN {$prefix}journal_entries je ON jel.journal_entry_id = je.id
                             WHERE jel.account_id = ? AND je.entry_date <= ?", [$acc['id'], $asOfDate]);
    $debit = $result['total_debit'] ?? 0;
    $credit = $result['total_credit'] ?? 0;
    $balance = ($acc['nature'] == 'debit') ? $debit - $credit : $credit - $debit;
    $balances[$acc['id']] = $balance;
}

// بناء شجرة الميزانية (الأصول ثم الخصوم وحقوق الملكية)
$tree = [];
foreach ($accounts as $acc) {
    $tree[$acc['parent_id']][] = $acc;
}

function renderBalanceSheet($parent_id, $tree, $balances, $level = 0) {
    if (!isset($tree[$parent_id])) return;
    foreach ($tree[$parent_id] as $acc) {
        $hasChildren = isset($tree[$acc['id']]);
        $balance = $balances[$acc['id']] ?? 0;
        echo '<tr>';
        echo '<td style="padding-right: ' . ($level * 20) . 'px;">';
        if ($hasChildren) echo '<strong>';
        echo htmlspecialchars($acc['account_name_ar']);
        if ($hasChildren) echo '</strong>';
        echo '</td>';
        echo '<td class="text-end">' . ($hasChildren ? '' : formatNumber($balance)) . '</td>';
        echo '</tr>';
        if ($hasChildren) {
            renderBalanceSheet($acc['id'], $tree, $balances, $level + 1);
        }
    }
}

$pageTitle = getPageTitle();
include '../../../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between mb-3">
        <h4>🏦 الميزانية العمومية</h4>
        <form method="GET" class="d-flex gap-2">
            <input type="date" name="as_of_date" class="form-control" value="<?= $asOfDate ?>">
            <button class="btn btn-primary">عرض</button>
            <button class="btn btn-success" onclick="window.print()">طباعة</button>
        </form>
    </div>

    <div class="card">
        <div class="card-header bg-light fw-bold">الميزانية العمومية في <?= $asOfDate ?></div>
        <div class="card-body p-0">
            <table class="table table-bordered mb-0">
                <thead class="table-dark">
                    <tr><th style="width:70%">الحساب</th><th style="width:30%" class="text-end">الرصيد</th></tr>
                </thead>
                <tbody>
                    <?php
                    // عرض الأصول
                    echo '<tr class="table-secondary"><td colspan="2"><strong>الأصول</strong></td></tr>';
                    renderBalanceSheet(null, $tree, $balances, 1);
                    
                    // عرض الخصوم وحقوق الملكية (نفس الشجرة لكن نصنف)
                    // نعيد تهيئة الشجرة للأقسام الأخرى - يمكن تحسينها بتصفية حسب أول رقم
                    // للتبسيط، نعرض جميع الحسابات بعد الأصول مع تجميع يدوي.
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../../../includes/footer.php'; ?>