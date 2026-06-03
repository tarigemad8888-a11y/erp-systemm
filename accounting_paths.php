<?php
require_once '../../includes/functions.php';
requireLogin();
require_once '../../includes/accounting_options.php';

$prefix = DB_PREFIX;
$groups = getAccountingOperationGroups($db);
$activeGroupId = (int)($_GET['group_id'] ?? ($groups[0]['id'] ?? 0));
$roles = [];
if ($activeGroupId > 0) {
    $roles = $db->fetchAll("SELECT r.* FROM {$prefix}account_roles r
        INNER JOIN {$prefix}account_group_roles gr ON gr.role_id = r.id
        WHERE gr.group_id = ?
        ORDER BY r.role_name_ar", [$activeGroupId]);
}
$editId = (int)($_GET['edit_id'] ?? 0);

$transactionTypeRows = getAccountingTransactionTypes($db, $activeGroupId);
$paymentMethodRows = getAccountingPaymentMethods($db, $activeGroupId);
$operationTypes = optionsMap($transactionTypeRows);
$paymentMethods = optionsMap($paymentMethodRows);

$editPath = null;
if ($editId > 0) {
    $editPath = $db->fetchOne("SELECT * FROM {$prefix}accounting_paths WHERE id = ?", [$editId]);
    if ($editPath) {
        $activeGroupId = (int)$editPath['group_id'];
        $roles = $db->fetchAll("SELECT r.* FROM {$prefix}account_roles r
            INNER JOIN {$prefix}account_group_roles gr ON gr.role_id = r.id
            WHERE gr.group_id = ?
            ORDER BY r.role_name_ar", [$activeGroupId]);
        $transactionTypeRows = getAccountingTransactionTypes($db, $activeGroupId);
        $paymentMethodRows = getAccountingPaymentMethods($db, $activeGroupId);
        $operationTypes = optionsMap($transactionTypeRows);
        $paymentMethods = optionsMap($paymentMethodRows);
    }
}

$paths = [];
if ($activeGroupId > 0) {
    $paths = $db->fetchAll("SELECT p.*, r.role_code, r.role_name_ar, a.account_id, coa.account_code, coa.account_name_ar
        FROM {$prefix}accounting_paths p
        JOIN {$prefix}account_roles r ON r.id = p.role_id
        LEFT JOIN {$prefix}account_role_accounts a ON a.group_id = p.group_id AND a.role_id = p.role_id AND COALESCE(a.is_active, 1) = 1
        LEFT JOIN {$prefix}chart_of_accounts coa ON coa.id = a.account_id
        WHERE p.group_id = ?
        ORDER BY p.transaction_type, p.payment_method, p.sort_order, p.entry_side DESC, r.role_name_ar", [$activeGroupId]);
}

$form = [
    'id' => $editPath['id'] ?? 0,
    'group_id' => $editPath['group_id'] ?? $activeGroupId,
    'transaction_type' => $editPath['transaction_type'] ?? ($transactionTypeRows[0]['code'] ?? ''),
    'payment_method' => $editPath['payment_method'] ?? ($paymentMethodRows[0]['code'] ?? ''),
    'role_id' => $editPath['role_id'] ?? ($roles[0]['id'] ?? 0),
    'entry_side' => $editPath['entry_side'] ?? 'debit',
    'amount_percent' => $editPath['amount_percent'] ?? 100,
    'sort_order' => $editPath['sort_order'] ?? 1,
    'is_active' => $editPath['is_active'] ?? 1,
    'notes' => $editPath['notes'] ?? ''
];

$pageTitle = 'المسارات المحاسبية';
include '../../includes/header.php';
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">🧭 المسارات المحاسبية</h4>
            <small class="text-muted">هنا تحدد كيف تتحول العملية إلى مدين ودائن حسب الأدوار والحسابات المرتبطة.</small>
        </div>
        <div class="d-flex gap-2">
            <a href="link_accounts.php<?= $activeGroupId ? '?group_id='.$activeGroupId : '' ?>" class="btn btn-outline-secondary">🔗 ربط الحسابات</a>
            <a href="operation_settings.php" class="btn btn-outline-secondary">⚙️ إدارة الخيارات</a>
            <a href="auto_journal_entry.php<?= $activeGroupId ? '?group_id='.$activeGroupId : '' ?>" class="btn btn-success">⚙️ تجربة قيد تلقائي</a>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?><div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div><?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?><div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div><?php endif; ?>

    <div class="row g-4">
        <div class="col-md-3">
            <div class="card shadow-sm">
                <div class="card-header bg-white fw-bold">📂 مجموعة العمليات</div>
                <div class="list-group list-group-flush">
                    <?php foreach ($groups as $g): ?>
                        <a class="list-group-item list-group-item-action <?= $activeGroupId == $g['id'] ? 'active' : '' ?>" href="?group_id=<?= $g['id'] ?>">
                            <?= htmlspecialchars($g['name_ar'] ?? '') ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="card shadow-sm mt-3">
                <div class="card-header bg-light fw-bold">ملاحظات مهمة</div>
                <div class="card-body small text-muted">
                    <div>الربط يحدد الحساب.</div>
                    <div>المسار يحدد متى يكون الحساب مدين أو دائن.</div>
                    <div>النسبة تتيح سطور مثل الضريبة أو العمولة.</div>
                </div>
            </div>
        </div>

        <div class="col-md-9">
            <div class="card mb-4 shadow-sm">
                <div class="card-header bg-light fw-bold"><?= $editId ? '✏️ تعديل مسار' : '➕ إضافة مسار' ?></div>
                <div class="card-body">
                    <form method="POST" action="save_accounting_path.php" class="row g-3">
                        <input type="hidden" name="id" value="<?= (int)$form['id'] ?>">
                        <div class="col-md-3">
                            <label class="form-label">مجموعة العمليات</label>
                            <select name="group_id" class="form-select" required onchange="window.location.href='accounting_paths.php?group_id=' + this.value;">
                                <?php foreach ($groups as $g): ?>
                                    <option value="<?= $g['id'] ?>" <?= (int)$form['group_id'] === (int)$g['id'] ? 'selected' : '' ?>><?= htmlspecialchars($g['name_ar'] ?? '') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">نوع العملية</label>
                            <select name="transaction_type" class="form-select" required>
                                <?php if (!$operationTypes): ?>
                                    <option value="">لا توجد أنواع عمليات لهذه المجموعة</option>
                                <?php endif; ?>
                                <?php foreach ($operationTypes as $code => $name): ?>
                                    <option value="<?= htmlspecialchars($code) ?>" <?= $form['transaction_type'] === $code ? 'selected' : '' ?>><?= htmlspecialchars($name) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">طريقة الدفع</label>
                            <select name="payment_method" class="form-select" required>
                                <?php if (!$paymentMethods): ?>
                                    <option value="">لا توجد طرق دفع مرتبطة بهذه المجموعة</option>
                                <?php endif; ?>
                                <?php foreach ($paymentMethods as $code => $name): ?>
                                    <option value="<?= htmlspecialchars($code) ?>" <?= $form['payment_method'] === $code ? 'selected' : '' ?>><?= htmlspecialchars($name) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">الدور الوظيفي</label>
                            <select name="role_id" class="form-select" required>
                                <?php foreach ($roles as $r): ?>
                                    <option value="<?= $r['id'] ?>" <?= (int)$form['role_id'] === (int)$r['id'] ? 'selected' : '' ?>><?= htmlspecialchars($r['role_name_ar'] . ' - ' . $r['role_code']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">الاتجاه</label>
                            <select name="entry_side" class="form-select" required>
                                <option value="debit" <?= $form['entry_side'] === 'debit' ? 'selected' : '' ?>>مدين</option>
                                <option value="credit" <?= $form['entry_side'] === 'credit' ? 'selected' : '' ?>>دائن</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">النسبة</label>
                            <input type="number" name="amount_percent" step="0.01" min="0.01" class="form-control" value="<?= htmlspecialchars($form['amount_percent']) ?>" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">الترتيب</label>
                            <input type="number" name="sort_order" class="form-control" value="<?= htmlspecialchars($form['sort_order']) ?>">
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="is_active" id="is_active" <?= (int)$form['is_active'] === 1 ? 'checked' : '' ?>>
                                <label class="form-check-label" for="is_active">مفعل</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">ملاحظات</label>
                            <input type="text" name="notes" class="form-control" value="<?= htmlspecialchars($form['notes']) ?>" placeholder="اختياري">
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button class="btn btn-primary w-100">حفظ</button>
                        </div>
                        <?php if ($editId): ?>
                        <div class="col-md-2 d-flex align-items-end">
                            <a href="accounting_paths.php?group_id=<?= $activeGroupId ?>" class="btn btn-outline-secondary w-100">إلغاء</a>
                        </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header bg-white fw-bold">قائمة المسارات</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover mb-0 align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>نوع العملية</th>
                                    <th>طريقة الدفع</th>
                                    <th>الدور</th>
                                    <th>الحساب المرتبط</th>
                                    <th>الاتجاه</th>
                                    <th>النسبة</th>
                                    <th>الترتيب</th>
                                    <th>الحالة</th>
                                    <th style="width:140px">إجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($paths as $p): ?>
                                <tr>
                                    <td><?= htmlspecialchars($operationTypes[$p['transaction_type']] ?? $p['transaction_type']) ?></td>
                                    <td><?= htmlspecialchars($paymentMethods[$p['payment_method']] ?? $p['payment_method']) ?></td>
                                    <td><strong><?= htmlspecialchars($p['role_name_ar']) ?></strong><br><small><?= htmlspecialchars($p['role_code']) ?></small></td>
                                    <td><?= $p['account_id'] ? htmlspecialchars($p['account_code'].' - '.$p['account_name_ar']) : '<span class="text-danger">غير مربوط</span>' ?></td>
                                    <td><?= $p['entry_side'] === 'debit' ? '<span class="badge bg-success">مدين</span>' : '<span class="badge bg-danger">دائن</span>' ?></td>
                                    <td><?= number_format((float)($p['amount_percent'] ?? 100), 2) ?>%</td>
                                    <td><?= (int)($p['sort_order'] ?? 1) ?></td>
                                    <td><?= $p['is_active'] ? '<span class="badge bg-success">مفعل</span>' : '<span class="badge bg-secondary">موقوف</span>' ?></td>
                                    <td>
                                        <a href="accounting_paths.php?group_id=<?= $activeGroupId ?>&edit_id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary">تعديل</a>
                                        <a href="delete_accounting_path.php?id=<?= $p['id'] ?>&group_id=<?= $activeGroupId ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('حذف المسار؟')">حذف</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (!$paths): ?><tr><td colspan="9" class="text-center text-muted p-4">لا توجد مسارات لهذه المجموعة</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include '../../includes/footer.php'; ?>
