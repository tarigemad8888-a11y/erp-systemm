<?php
require_once '../../includes/accounting_engine.php';
requireLogin();

$prefix = DB_PREFIX;
$groups = getAccountingOperationGroups($db);
$activeGroupId = (int)($_POST['group_id'] ?? ($_GET['group_id'] ?? ($groups[0]['id'] ?? 0)));
$transactionTypeRows = getAccountingTransactionTypes($db, $activeGroupId);
$paymentMethodRows = getAccountingPaymentMethods($db, $activeGroupId);
$operationTypes = optionsMap($transactionTypeRows);
$paymentMethods = optionsMap($paymentMethodRows);
$form = [
    'group_id' => $activeGroupId,
    'transaction_type' => $_POST['transaction_type'] ?? ($transactionTypeRows[0]['code'] ?? ''),
    'payment_method' => $_POST['payment_method'] ?? ($paymentMethodRows[0]['code'] ?? ''),
    'amount' => $_POST['amount'] ?? '',
    'entry_date' => $_POST['entry_date'] ?? date('Y-m-d'),
    'reference_no' => $_POST['reference_no'] ?? '',
    'description' => $_POST['description'] ?? ''
];

$preview = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'preview') {
    $preview = ae_get_auto_journal_preview(
        $db,
        (int)$form['group_id'],
        $form['transaction_type'],
        $form['payment_method'],
        (float)$form['amount']
    );
}

$pageTitle = 'توليد قيد تلقائي من المسارات';
include '../../includes/header.php';
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">⚙️ توليد قيد تلقائي من المسارات</h4>
            <small class="text-muted">اختر العملية وطريقة الدفع، النظام يقرأ المسارات ثم يولد القيد من الحسابات المرتبطة.</small>
        </div>
        <div class="d-flex gap-2">
            <a href="operation_settings.php" class="btn btn-outline-secondary">⚙️ إدارة الخيارات</a>
            <a href="accounting_paths.php<?= $activeGroupId ? '?group_id='.$activeGroupId : '' ?>" class="btn btn-outline-primary">🧭 المسارات</a>
            <a href="link_accounts.php<?= $activeGroupId ? '?group_id='.$activeGroupId : '' ?>" class="btn btn-outline-dark">🔗 ربط الحسابات</a>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?><div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div><?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?><div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div><?php endif; ?>

    <div class="card mb-4 shadow-sm">
        <div class="card-header bg-light fw-bold">بيانات العملية</div>
        <div class="card-body">
            <form method="POST" class="row g-3">
                <input type="hidden" name="action" value="preview">
                <div class="col-md-3">
                    <label class="form-label">مجموعة العمليات</label>
                    <select name="group_id" class="form-select" required>
                        <?php foreach ($groups as $g): ?>
                            <option value="<?= $g['id'] ?>" <?= (int)$form['group_id'] === (int)$g['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($g['name_ar'] ?? '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">نوع العملية</label>
                    <select name="transaction_type" class="form-select" required>
                        <?php foreach ($operationTypes as $code => $name): ?>
                            <option value="<?= htmlspecialchars($code) ?>" <?= $form['transaction_type'] === $code ? 'selected' : '' ?>><?= htmlspecialchars($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">طريقة الدفع</label>
                    <select name="payment_method" class="form-select" required>
                        <?php foreach ($paymentMethods as $code => $name): ?>
                            <option value="<?= htmlspecialchars($code) ?>" <?= $form['payment_method'] === $code ? 'selected' : '' ?>><?= htmlspecialchars($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">المبلغ الأساسي</label>
                    <input type="number" name="amount" step="0.01" min="0" class="form-control" value="<?= htmlspecialchars($form['amount']) ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">التاريخ</label>
                    <input type="date" name="entry_date" class="form-control" value="<?= htmlspecialchars($form['entry_date']) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">رقم المرجع</label>
                    <input type="text" name="reference_no" class="form-control" value="<?= htmlspecialchars($form['reference_no']) ?>" placeholder="رقم فاتورة أو سند">
                </div>
                <div class="col-md-7">
                    <label class="form-label">الوصف</label>
                    <input type="text" name="description" class="form-control" value="<?= htmlspecialchars($form['description']) ?>" placeholder="مثال: شراء وقود آجل من المورد">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button class="btn btn-primary w-100">معاينة القيد</button>
                </div>
            </form>
        </div>
    </div>

    <?php if ($preview !== null): ?>
        <?php if (!empty($preview['errors'])): ?>
            <div class="alert alert-danger">
                <?php foreach ($preview['errors'] as $err): ?>
                    <div><?= htmlspecialchars($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($preview['warnings'])): ?>
            <div class="alert alert-warning">
                <?php foreach ($preview['warnings'] as $warn): ?>
                    <div><?= htmlspecialchars($warn) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($preview['lines'])): ?>
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">معاينة القيد الناتج من المسارات</div>
            <div class="card-body p-0">
                <form method="POST" action="save_auto_journal_entry.php">
                    <input type="hidden" name="group_id" value="<?= (int)$form['group_id'] ?>">
                    <input type="hidden" name="transaction_type" value="<?= htmlspecialchars($form['transaction_type']) ?>">
                    <input type="hidden" name="payment_method" value="<?= htmlspecialchars($form['payment_method']) ?>">
                    <input type="hidden" name="amount" value="<?= htmlspecialchars($form['amount']) ?>">
                    <input type="hidden" name="entry_date" value="<?= htmlspecialchars($form['entry_date']) ?>">
                    <input type="hidden" name="reference_no" value="<?= htmlspecialchars($form['reference_no']) ?>">
                    <input type="hidden" name="description" value="<?= htmlspecialchars($form['description']) ?>">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover mb-0 align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>الدور</th>
                                    <th>الحساب المرتبط</th>
                                    <th>مركز التكلفة</th>
                                    <th>النسبة</th>
                                    <th>مدين</th>
                                    <th>دائن</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($preview['lines'] as $line): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($line['role_name_ar']) ?></strong><br>
                                            <small class="text-muted"><?= htmlspecialchars($line['role_code']) ?></small>
                                        </td>
                                        <td>
                                            <?php if ($line['account_id']): ?>
                                                <?= htmlspecialchars($line['account_code'] . ' - ' . $line['account_name_ar']) ?>
                                            <?php else: ?>
                                                <span class="text-danger">لا يوجد حساب مربوط</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($line['cost_center_name'] ?? '-') ?></td>
                                        <td><?= number_format($line['amount_percent'], 2) ?>%</td>
                                        <td><?= number_format($line['debit'], 2) ?></td>
                                        <td><?= number_format($line['credit'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <th colspan="4">الإجمالي</th>
                                    <th><?= number_format($preview['total_debit'], 2) ?></th>
                                    <th><?= number_format($preview['total_credit'], 2) ?></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div class="p-3 d-flex justify-content-between align-items-center">
                        <?php if ($preview['is_balanced'] && !$preview['has_missing_accounts']): ?>
                            <span class="badge bg-success fs-6">القيد متوازن وجاهز للحفظ</span>
                            <button class="btn btn-success">💾 إنشاء القيد الآن</button>
                        <?php else: ?>
                            <span class="badge bg-danger fs-6">لا يمكن إنشاء القيد قبل معالجة الأخطاء</span>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php include '../../includes/footer.php'; ?>
