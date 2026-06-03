<?php
require_once '../../includes/functions.php';
requireLogin();

$prefix = DB_PREFIX;
$accounts = $db->fetchAll("SELECT c.*, p.account_code as parent_code, p.account_name_ar as parent_name
                            FROM {$prefix}chart_of_accounts c
                            LEFT JOIN {$prefix}chart_of_accounts p ON c.parent_id = p.id
                            ORDER BY c.account_code");

$pageTitle = getPageTitle();
include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>📄 تقرير الدليل المحاسبي</h4>
        <div>
            <a href="chart_of_accounts.php" class="btn btn-outline-secondary">📋 الدليل المحاسبي</a>
            <button class="btn btn-outline-success" onclick="window.print()">🖨️ طباعة</button>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>كود الحساب</th>
                            <th>اسم الحساب (عربي)</th>
                            <th>اسم الحساب (إنجليزي)</th>
                            <th>الحساب الأب</th>
                            <th>المستوى</th>
                            <th>نوع الحساب</th>
                            <th>الطبيعة</th>
                            <th>نوع التقرير</th>
                            <th>الحالة</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($accounts) > 0): ?>
                            <?php foreach ($accounts as $i => $acc): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= htmlspecialchars($acc['account_code']) ?></td>
                                <td><?= htmlspecialchars($acc['account_name_ar']) ?></td>
                                <td><?= htmlspecialchars($acc['account_name_en'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($acc['parent_code'] ?? '-') ?></td>
                                <td><?= getAccountLevelName($acc['level_no']) ?></td>
                                <td><?= getAccountTypeName($acc['account_type']) ?></td>
                                <td><span class="badge <?= $acc['nature'] == 'debit' ? 'bg-success' : 'bg-warning' ?>"><?= getNatureName($acc['nature']) ?></span></td>
                                <td><?= getReportTypeName($acc['report_type']) ?></td>
                                <td><span class="badge <?= $acc['is_active'] ? 'bg-success' : 'bg-danger' ?>"><?= $acc['is_active'] ? 'نشط' : 'غير نشط' ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="10" class="text-center py-3">لا توجد حسابات مسجلة</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer text-muted">
            إجمالي الحسابات: <?= count($accounts) ?>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>