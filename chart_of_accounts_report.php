<?php
require_once '../../../includes/functions.php';
requireLogin();

// إعدادات الصفحات
$perPage = 20;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $perPage;

// جلب العدد الإجمالي
$total = $db->fetchOne("SELECT COUNT(*) as cnt FROM chart_of_accounts")['cnt'];

// جلب الحسابات مع معلومات الأب
$sql = "SELECT 
            coa.*,
            parent.account_number AS parent_number,
            parent.account_name_ar AS parent_name
        FROM chart_of_accounts coa
        LEFT JOIN chart_of_accounts parent ON coa.parent_id = parent.id
        ORDER BY coa.account_number ASC
        LIMIT $offset, $perPage";
$accounts = $db->fetchAll($sql);

$totalPages = ceil($total / $perPage);

$pageTitle = 'تقرير الدليل المحاسبي';
include '../../../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>📄 تقرير الدليل المحاسبي</h4>
        <div>
            <a href="../chart_of_accounts.php" class="btn btn-outline-secondary">📋 الدليل المحاسبي</a>
            <a href="../chart_of_accounts_tree.php" class="btn btn-outline-secondary">🌳 شجرة الدليل المحاسبي</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>رقم الحساب الرئيسي</th>
                            <th>اسم الحساب الرئيسي</th>
                            <th>رقم الحساب</th>
                            <th>اسم الحساب</th>
                            <th>نوع الحساب</th>
                            <th>حالة الحساب</th>
                            <th>طبيعة الحساب</th>
                            <th>نوع التقرير</th>
                            <th>المستوى</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($accounts) > 0): ?>
                            <?php foreach ($accounts as $i => $acc): ?>
                                <tr>
                                    <td><?= ($page - 1) * $perPage + $i + 1 ?></td>
                                    <td><?= $acc['parent_number'] ?? '-' ?></td>
                                    <td><?= htmlspecialchars($acc['parent_name'] ?? '-') ?></td>
                                    <td><?= $acc['account_number'] ?></td>
                                    <td>
                                        <a href="../account_detail.php?id=<?= $acc['id'] ?>" class="text-decoration-none">
                                            <?= htmlspecialchars($acc['account_name_ar']) ?>
                                        </a>
                                    </td>
                                    <td>
                                        <?php
                                        if ($acc['account_type'] == 'main') echo 'رئيسي';
                                        elseif ($acc['account_type'] == 'sub') echo 'فرعي';
                                        else echo 'تحليلي';
                                        ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= $acc['is_active'] ? 'bg-success' : 'bg-danger' ?>">
                                            <?= $acc['is_active'] ? 'قائم' : 'غير نشط' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?= $acc['nature'] == 'debit' ? 'bg-primary' : 'bg-warning text-dark' ?>">
                                            <?= $acc['nature'] == 'debit' ? 'مدين' : 'دائن' ?>
                                        </span>
                                    </td>
                                    <td><?= $acc['report_type'] == 'balance_sheet' ? 'ميزانية' : 'قائمة دخل' ?></td>
                                    <td><?= $acc['level'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="10" class="text-center py-3">لا توجد حسابات</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <!-- الترقيم -->
        <?php if ($totalPages > 1): ?>
        <div class="card-footer">
            <nav>
                <ul class="pagination justify-content-center mb-0">
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $page - 1 ?>">السابق</a>
                    </li>
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <li class="page-item <?= $p == $page ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $p ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $page + 1 ?>">التالي</a>
                    </li>
                </ul>
            </nav>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../../../includes/footer.php'; ?>