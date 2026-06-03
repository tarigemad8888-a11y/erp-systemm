<?php
require_once '../../includes/functions.php';
requireLogin();

$prefix = DB_PREFIX;
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$entry = $db->fetchOne("SELECT je.*, '-' AS created_by_name FROM {$prefix}journal_entries je WHERE je.id = ?", [$id]);
if (!$entry) {
    $_SESSION['error'] = 'القيد غير موجود';
    header('Location: journal_entries.php');
    exit;
}
$lines = $db->fetchAll("SELECT l.*, a.account_code, a.account_name_ar, cc.name_ar AS cost_center_name
                        FROM {$prefix}journal_entry_lines l
                        LEFT JOIN {$prefix}chart_of_accounts a ON a.id = l.account_id
                        LEFT JOIN {$prefix}cost_centers cc ON cc.id = l.cost_center_id
                        WHERE l.journal_entry_id = ?
                        ORDER BY l.line_no, l.id", [$id]);
$pageTitle = 'تفاصيل القيد';
include '../../includes/header.php';
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>تفاصيل القيد <?= htmlspecialchars($entry['entry_no']) ?></h4>
        <div class="d-flex gap-2">
            <a href="journal_entry_print.php?id=<?= $entry['id'] ?>" target="_blank" class="btn btn-primary">🖨️ طباعة القيد</a>
            <a href="journal_entries.php" class="btn btn-secondary">رجوع</a>
        </div>
    </div>
    <?php if(isset($_SESSION['error'])): ?><div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div><?php endif; ?>
    <div class="card mb-3">
        <div class="card-body row g-3">
            <div class="col-md-3"><strong>التاريخ:</strong> <?= htmlspecialchars($entry['entry_date']) ?></div>
            <div class="col-md-3"><strong>الحالة:</strong> <?= htmlspecialchars($entry['status'] ?? '') ?></div>
            <div class="col-md-3"><strong>المرجع:</strong> <?= htmlspecialchars($entry['reference_type'] ?? '-') ?></div>
            <div class="col-md-3"><strong>بواسطة:</strong> <?= htmlspecialchars($entry['created_by_name'] ?? '-') ?></div>
            <div class="col-12"><strong>البيان:</strong> <?= htmlspecialchars($entry['description'] ?? '') ?></div>
        </div>
    </div>
    <div class="card">
        <div class="card-body p-0 table-responsive">
            <table class="table table-bordered table-striped mb-0">
                <thead class="table-dark"><tr><th>#</th><th>رقم الحساب</th><th>اسم الحساب</th><th>مركز التكلفة</th><th>البيان</th><th class="text-end">مدين</th><th class="text-end">دائن</th></tr></thead>
                <tbody>
                    <?php $td=0; $tc=0; foreach($lines as $i=>$l): $td += (float)$l['debit']; $tc += (float)$l['credit']; ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><?= htmlspecialchars($l['account_code'] ?? '') ?></td>
                        <td><?= htmlspecialchars($l['account_name_ar'] ?? '') ?></td>
                        <td><?= htmlspecialchars($l['cost_center_name'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($l['description'] ?? '') ?></td>
                        <td class="text-end"><?= formatNumber($l['debit']) ?></td>
                        <td class="text-end"><?= formatNumber($l['credit']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="table-secondary fw-bold"><tr><td colspan="5" class="text-center">المجموع</td><td class="text-end"><?= formatNumber($td) ?></td><td class="text-end"><?= formatNumber($tc) ?></td></tr></tfoot>
            </table>
        </div>
    </div>
</div>
<?php include '../../includes/footer.php'; ?>
