<?php
require_once '../../../includes/functions.php';
requireLogin();

$prefix = DB_PREFIX;
$fromDate = $_GET['from_date'] ?? date('Y-01-01');
$toDate = $_GET['to_date'] ?? date('Y-m-d');
$company = $_GET['company_id'] ?? '';
$branch = $_GET['branch_id'] ?? '';

$sql = "SELECT 
    coa.id, coa.account_number, coa.account_name_ar, coa.nature,
    COALESCE(SUM(jed.debit), 0) as total_debit,
    COALESCE(SUM(jed.credit), 0) as total_credit
FROM {$prefix}chart_of_accounts coa
LEFT JOIN {$prefix}journal_entry_details jed ON coa.id = jed.account_id
LEFT JOIN {$prefix}journal_entries je ON jed.entry_id = je.id AND je.entry_date BETWEEN ? AND ? AND je.status = 'posted'
WHERE coa.is_active = 1
GROUP BY coa.id
ORDER BY coa.account_number ASC";

$accounts = $db->fetchAll($sql, [$fromDate, $toDate]);

$pageTitle = 'ميزان المراجعة';
include '../../../includes/header.php';
?>

<div class="container-fluid">
    <h4>⚖️ ميزان المراجعة</h4>
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-2">
                <div class="col-md-2"><label class="form-label">من تاريخ</label><input type="date" name="from_date" class="form-control" value="<?= $fromDate ?>"></div>
                <div class="col-md-2"><label class="form-label">إلى تاريخ</label><input type="date" name="to_date" class="form-control" value="<?= $toDate ?>"></div>
                <div class="col-md-2"><label class="form-label">الشركة</label><select name="company_id" class="form-select"><option value="">الكل</option><?php foreach ($db->fetchAll("SELECT * FROM {$prefix}companies") as $c): ?><option value="<?= $c['id'] ?>" <?= $company==$c['id']?'selected':'' ?>><?= $c['name_ar'] ?></option><?php endforeach; ?></select></div>
                <div class="col-md-2"><label class="form-label">الفرع</label><select name="branch_id" class="form-select"><option value="">الكل</option></select></div>
                <div class="col-auto align-self-end"><button class="btn btn-primary">🔍 عرض</button><button class="btn btn-success" onclick="window.print()">🖨️ طباعة</button></div>
            </form>
        </div>
    </div>
    <div class="card">
        <div class="card-body p-0">
            <table class="table table-bordered table-striped">
                <thead class="table-dark"><tr><th>رقم الحساب</th><th>اسم الحساب</th><th>طبيعة الحساب</th><th class="text-end">مدين</th><th class="text-end">دائن</th><th class="text-end">الرصيد</th></tr></thead>
                <tbody>
                    <?php 
                    $totalDebit = 0; $totalCredit = 0;
                    foreach ($accounts as $acc): 
                        $debit = $acc['total_debit'];
                        $credit = $acc['total_credit'];
                        $balance = $acc['nature'] === 'debit' ? $debit - $credit : $credit - $debit;
                        $totalDebit += $debit;
                        $totalCredit += $credit;
                    ?>
                    <tr>
                        <td><?= $acc['account_number'] ?></td>
                        <td><?= $acc['account_name_ar'] ?></td>
                        <td><span class="badge <?= $acc['nature']==='debit'?'bg-success':'bg-warning' ?>"><?= $acc['nature']==='debit'?'مدين':'دائن' ?></span></td>
                        <td class="text-end"><?= formatNumber($debit) ?></td>
                        <td class="text-end"><?= formatNumber($credit) ?></td>
                        <td class="text-end fw-bold <?= $balance >=0 ? 'text-success' : 'text-danger' ?>"><?= formatNumber($balance) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="table-secondary fw-bold"><tr><td colspan="3" class="text-center">المجموع</td><td class="text-end"><?= formatNumber($totalDebit) ?></td><td class="text-end"><?= formatNumber($totalCredit) ?></td><td class="text-end"><?= formatNumber($totalDebit - $totalCredit) ?></td></tr></tfoot>
            </table>
        </div>
    </div>
</div>

<?php include '../../../includes/footer.php'; ?>