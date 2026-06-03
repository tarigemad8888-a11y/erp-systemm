<?php
require_once '../../includes/functions.php';
requireLogin();

$id = $_GET['id'] ?? 0;
$prefix = DB_PREFIX;

$account = $db->fetchOne("SELECT * FROM {$prefix}chart_of_accounts WHERE id = ?", [$id]);
if (!$account) {
    die("الحساب غير موجود. <a href='chart_of_accounts.php'>العودة إلى الدليل</a>");
}

$editMode = isset($_GET['edit']) && $_GET['edit'] == '1';

// جلب جميع الروابط المرتبطة بهذا الحساب (أدوار ومجموعات)
$links = $db->fetchAll("
    SELECT 
        ara.id,
        g.group_name_ar,
        g.group_code,
        r.role_code,
        r.role_name_ar,
        r.description as role_description,
        c.account_code as linked_account_code,
        c.account_name_ar as linked_account_name
    FROM {$prefix}account_role_accounts ara
    JOIN {$prefix}account_groups g ON ara.group_id = g.id
    JOIN {$prefix}account_roles r ON ara.role_id = r.id
    JOIN {$prefix}chart_of_accounts c ON ara.account_id = c.id
    WHERE ara.account_id = ?
    ORDER BY g.group_name_ar, r.role_name_ar
", [$id]);

$pageTitle = 'تفاصيل الحساب - ' . htmlspecialchars($account['account_name_ar']);
include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>📋 تفاصيل الحساب: <?= htmlspecialchars($account['account_name_ar']) ?></h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="chart_of_accounts.php">الدليل المحاسبي</a></li>
                <li class="breadcrumb-item active">تفاصيل الحساب</li>
            </ol>
        </nav>
    </div>

    <div class="card">
        <div class="card-body">
            <?php if (!$editMode): ?>
                <!-- عرض المعلومات الأساسية للحساب -->
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr><td style="width:40%"><strong>كود الحساب</strong></td><td><?= htmlspecialchars($account['account_code']) ?></td></tr>
                            <tr><td><strong>اسم الحساب (عربي)</strong></td><td><?= htmlspecialchars($account['account_name_ar']) ?></td></tr>
                            <tr><td><strong>اسم الحساب (إنجليزي)</strong></td><td><?= htmlspecialchars($account['account_name_en'] ?? '---') ?></td></tr>
                            <tr><td><strong>المستوى</strong></td><td><?= getAccountLevelName($account['level_no']) ?> (<?= $account['level_no'] ?>)</td></tr>
                            <tr><td><strong>نوع الحساب</strong></td><td><?= getAccountTypeName($account['account_type']) ?></td></tr>
                            <tr><td><strong>طبيعة الحساب</strong></td><td><span class="badge <?= $account['nature'] == 'debit' ? 'bg-success' : 'bg-warning' ?>"><?= getNatureName($account['nature']) ?></span></td></tr>
                            <tr><td><strong>نوع التقرير</strong></td><td><?= getReportTypeName($account['report_type']) ?></td></tr>
                            <tr><td><strong>قابل للترحيل</strong></td><td><span class="badge <?= $account['is_postable'] ? 'bg-success' : 'bg-secondary' ?>"><?= $account['is_postable'] ? 'نعم' : 'لا' ?></span></td></tr>
                            <tr><td><strong>الحالة</strong></td><td><span class="badge <?= $account['is_active'] ? 'bg-success' : 'bg-danger' ?>"><?= $account['is_active'] ? 'نشط' : 'غير نشط' ?></span></td></tr>
                            <tr><td><strong>ملاحظات</strong></td><td><?= nl2br(htmlspecialchars($account['notes'] ?? '---')) ?></td></tr>
                        </table>
                    </div>
                </div>

                <!-- عرض الروابط المرتبطة بهذا الحساب -->
                <div class="mt-4">
                    <h5>🔗 الروابط المحاسبية المرتبطة بهذا الحساب</h5>
                    <?php if (count($links) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>مجموعة العمليات</th>
                                        <th>الدور المحاسبي</th>
                                        <th>نوع القيد</th>
                                        <th>الحساب المرتبط</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($links as $link): 
                                        // تحديد نوع القيد بناءً على طبيعة الحساب (مدين/دائن)
                                        $entryType = ($account['nature'] == 'debit') ? 'مدين' : 'دائن';
                                        $entryTypeClass = ($account['nature'] == 'debit') ? 'text-success' : 'text-danger';
                                    ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($link['group_name_ar']) ?></strong><br><small><?= $link['group_code'] ?></small></td>
                                        <td><strong><?= htmlspecialchars($link['role_name_ar']) ?></strong><br><small><?= $link['role_code'] ?></small></td>
                                        <td class="<?= $entryTypeClass ?> fw-bold"><?= $entryType ?></td>
                                        <td><?= htmlspecialchars($link['linked_account_code'] . ' - ' . $link['linked_account_name']) ?></td>
                                        <td>
                                            <a href="link_accounts.php?group_id=<?= $link['group_id'] ?>" class="btn btn-sm btn-outline-primary" target="_blank">
                                                🔗 إدارة الربط
                                            </a>
                                         </noscript>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            هذا الحساب غير مرتبط بأي دور محاسبي حالياً. 
                            <a href="link_accounts.php">يمكنك ربطه من صفحة ربط الحسابات</a>.
                        </div>
                    <?php endif; ?>
                </div>

                <div class="mt-3 border-top pt-3">
                    <a href="chart_of_accounts.php" class="btn btn-secondary">🔙 رجوع</a>
                    <a href="?id=<?= $account['id'] ?>&edit=1" class="btn btn-warning">✏️ تعديل</a>
                    <button class="btn btn-danger" onclick="confirmDelete(<?= $account['id'] ?>)">🗑️ حذف</button>
                </div>

            <?php else: ?>
                <!-- وضع التعديل (نفس السابق) -->
                <form method="POST" action="update_account.php">
                    <input type="hidden" name="id" value="<?= $account['id'] ?>">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3"><label class="form-label fw-bold">كود الحساب</label><input type="text" class="form-control" name="account_code" value="<?= htmlspecialchars($account['account_code']) ?>" required></div>
                            <div class="mb-3"><label class="form-label fw-bold">اسم الحساب (عربي)</label><input type="text" class="form-control" name="account_name_ar" value="<?= htmlspecialchars($account['account_name_ar']) ?>" required></div>
                            <div class="mb-3"><label class="form-label fw-bold">اسم الحساب (إنجليزي)</label><input type="text" class="form-control" name="account_name_en" value="<?= htmlspecialchars($account['account_name_en'] ?? '') ?>"></div>
                            <div class="mb-3"><label class="form-label fw-bold">المستوى</label><input type="number" class="form-control" name="level_no" value="<?= $account['level_no'] ?>" min="1" max="5"></div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3"><label class="form-label fw-bold">نوع الحساب</label>
                                <select class="form-select" name="account_type">
                                    <option value="main" <?= $account['account_type'] == 'main' ? 'selected' : '' ?>>رئيسي</option>
                                    <option value="group" <?= $account['account_type'] == 'group' ? 'selected' : '' ?>>تجميعي</option>
                                    <option value="sub" <?= $account['account_type'] == 'sub' ? 'selected' : '' ?>>فرعي</option>
                                    <option value="detail" <?= $account['account_type'] == 'detail' ? 'selected' : '' ?>>تفصيلي</option>
                                    <option value="analytical" <?= $account['account_type'] == 'analytical' ? 'selected' : '' ?>>تحليلي</option>
                                </select>
                            </div>
                            <div class="mb-3"><label class="form-label fw-bold">طبيعة الحساب</label>
                                <select class="form-select" name="nature">
                                    <option value="debit" <?= $account['nature'] == 'debit' ? 'selected' : '' ?>>مدين</option>
                                    <option value="credit" <?= $account['nature'] == 'credit' ? 'selected' : '' ?>>دائن</option>
                                </select>
                            </div>
                            <div class="mb-3"><label class="form-label fw-bold">نوع التقرير</label>
                                <select class="form-select" name="report_type">
                                    <option value="balance_sheet" <?= $account['report_type'] == 'balance_sheet' ? 'selected' : '' ?>>ميزانية عمومية</option>
                                    <option value="profit_loss" <?= $account['report_type'] == 'profit_loss' ? 'selected' : '' ?>>قائمة الدخل</option>
                                </select>
                            </div>
                            <div class="mb-3"><label class="form-label fw-bold">الحالة</label>
                                <select class="form-select" name="is_active">
                                    <option value="1" <?= $account['is_active'] ? 'selected' : '' ?>>نشط</option>
                                    <option value="0" <?= !$account['is_active'] ? 'selected' : '' ?>>غير نشط</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3"><label class="form-label fw-bold">ملاحظات</label><textarea class="form-control" name="notes" rows="3"><?= htmlspecialchars($account['notes'] ?? '') ?></textarea></div>
                    
                    <div class="mt-3 border-top pt-3">
                        <button type="submit" class="btn btn-primary">💾 حفظ التعديلات</button>
                        <a href="?id=<?= $account['id'] ?>" class="btn btn-secondary">إلغاء</a>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function confirmDelete(id) {
    if (confirm('هل أنت متأكد من حذف هذا الحساب؟ لا يمكن التراجع.')) {
        window.location.href = 'delete_account.php?id=' + id;
    }
}
</script>

<?php include '../../includes/footer.php'; ?>