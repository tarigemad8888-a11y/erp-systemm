<?php
require_once '../../includes/functions.php';
requireLogin();

$prefix = DB_PREFIX;
function fm_count($sql){ global $db; try { $r=$db->fetchOne($sql); return (int)($r['cnt'] ?? 0); } catch(Exception $e){ return 0; } }
function fm_sum($sql){ global $db; try { $r=$db->fetchOne($sql); return (float)($r['total'] ?? 0); } catch(Exception $e){ return 0; } }

$totalAccounts = fm_count("SELECT COUNT(*) cnt FROM {$prefix}chart_of_accounts");
$totalCenters  = fm_count("SELECT COUNT(*) cnt FROM {$prefix}cost_centers");
$totalEntries  = fm_count("SELECT COUNT(*) cnt FROM {$prefix}journal_entries");
$totalMethods  = fm_count("SELECT COUNT(*) cnt FROM {$prefix}accounting_payment_methods");
$debitTotal    = fm_sum("SELECT COALESCE(SUM(debit),0) total FROM {$prefix}journal_entry_details");
$creditTotal   = fm_sum("SELECT COALESCE(SUM(credit),0) total FROM {$prefix}journal_entry_details");
$diff          = $debitTotal - $creditTotal;

$pageTitle = 'الإدارة المالية والمحاسبية';
include '../../includes/header.php';
?>
<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">💼 الإدارة المالية والمحاسبية</h4>
            <small class="text-muted">لوحة مختصرة للوصول إلى الدليل، القيود، طرق الدفع، الربط، والتقارير المالية.</small>
        </div>
        <a href="../../accounting.php" class="btn btn-outline-primary">الرئيسية المالية</a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card shadow-sm border-0"><div class="card-body text-center"><div class="fs-2 fw-bold text-primary"><?= number_format($totalAccounts) ?></div><div>الحسابات</div></div></div></div>
        <div class="col-md-3"><div class="card shadow-sm border-0"><div class="card-body text-center"><div class="fs-2 fw-bold text-success"><?= number_format($totalCenters) ?></div><div>مراكز التكلفة</div></div></div></div>
        <div class="col-md-3"><div class="card shadow-sm border-0"><div class="card-body text-center"><div class="fs-2 fw-bold text-info"><?= number_format($totalEntries) ?></div><div>القيود اليومية</div></div></div></div>
        <div class="col-md-3"><div class="card shadow-sm border-0"><div class="card-body text-center"><div class="fs-2 fw-bold text-warning"><?= number_format($totalMethods) ?></div><div>طرق الدفع</div></div></div></div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="card"><div class="card-header bg-white fw-bold">الإعدادات المالية</div><div class="card-body d-grid gap-2">
            <a class="btn btn-outline-secondary" href="chart_of_accounts.php">📋 الدليل المحاسبي</a>
            <a class="btn btn-outline-secondary" href="cost_centers.php">🏢 مراكز التكلفة</a>
            <a class="btn btn-outline-secondary" href="payment_methods.php">💳 طرق الدفع</a>
            <a class="btn btn-outline-secondary" href="link_accounts.php">🔗 ربط الحسابات</a>
            <a class="btn btn-outline-secondary" href="accounting_paths.php">🧭 المسارات المحاسبية</a>
        </div></div></div>
        <div class="col-md-4"><div class="card"><div class="card-header bg-white fw-bold">الحركات المالية</div><div class="card-body d-grid gap-2">
            <a class="btn btn-outline-primary" href="opening_balances.php">🏁 الأرصدة الافتتاحية</a>
            <a class="btn btn-outline-primary" href="journal_entries.php">📝 القيود اليومية</a>
            <a class="btn btn-outline-primary" href="receipt_vouchers.php">📥 سندات القبض</a>
            <a class="btn btn-outline-primary" href="payment_vouchers.php">📤 سندات الصرف</a>
            <a class="btn btn-outline-primary" href="auto_journal_entry.php">⚙️ القيد التلقائي</a>
        </div></div></div>
        <div class="col-md-4"><div class="card"><div class="card-header bg-white fw-bold">التقارير</div><div class="card-body d-grid gap-2">
            <a class="btn btn-outline-success" href="reports/trial_balance.php">⚖️ ميزان المراجعة</a>
            <a class="btn btn-outline-success" href="reports/account_statement.php">📋 كشف حساب</a>
            <a class="btn btn-outline-success" href="reports/profit_loss.php">📈 قائمة الأرباح والخسائر</a>
            <a class="btn btn-outline-success" href="reports/balance_sheet.php">🏦 الميزانية العمومية</a>
            <a class="btn btn-outline-success" href="reports/financial_statements.php">📑 القوائم المالية</a>
        </div></div></div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white fw-bold">مؤشر توازن القيود</div>
        <div class="card-body">
            <div class="row text-center">
                <div class="col-md-4"><div class="fw-bold">إجمالي المدين</div><div><?= number_format($debitTotal,2) ?></div></div>
                <div class="col-md-4"><div class="fw-bold">إجمالي الدائن</div><div><?= number_format($creditTotal,2) ?></div></div>
                <div class="col-md-4"><div class="fw-bold">الفرق</div><div class="<?= abs($diff) < 0.01 ? 'text-success' : 'text-danger' ?>"><?= number_format($diff,2) ?></div></div>
            </div>
        </div>
    </div>
</div>
<?php include '../../includes/footer.php'; ?>
