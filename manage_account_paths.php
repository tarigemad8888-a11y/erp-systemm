<?php
require_once '../../includes/functions.php';
requireLogin();

$prefix = DB_PREFIX;
$groupId = (int)($_GET['group_id'] ?? 0);
$roleId = (int)($_GET['role_id'] ?? 0);

$group = $db->fetchOne("SELECT * FROM {$prefix}account_groups WHERE id = ?", [$groupId]);
$role = $db->fetchOne("SELECT * FROM {$prefix}account_roles WHERE id = ?", [$roleId]);

if (!$group || !$role) {
    $_SESSION['error'] = 'المجموعة أو الدور غير صحيح';
    header('Location: link_accounts.php');
    exit;
}

$link = $db->fetchOne("SELECT ara.account_id, coa.account_code, coa.account_name_ar
    FROM {$prefix}account_role_accounts ara
    LEFT JOIN {$prefix}chart_of_accounts coa ON coa.id = ara.account_id
    WHERE ara.group_id = ? AND ara.role_id = ?", [$groupId, $roleId]);

$paths = [];
try {
    $paths = $db->fetchAll("SELECT * FROM {$prefix}accounting_paths WHERE group_id = ? AND role_id = ? ORDER BY sort_order, id", [$groupId, $roleId]);
} catch (Exception $e) {
    $paths = [];
}

$transactionTypes = [
    'fuel_purchase' => 'شراء وقود',
    'supplier_payment' => 'سداد مورد',
    'purchase_return' => 'مرتجع مشتريات',
    'cash_sale' => 'مبيعات نقدية',
    'credit_sale' => 'مبيعات آجلة',
    'customer_collection' => 'تحصيل عميل',
    'expense' => 'مصروفات',
    'bank_transfer' => 'تحويل بنكي',
    'asset_purchase' => 'شراء أصل',
    'maintenance' => 'صيانة',
    'fuel_transport' => 'نقل وقود',
    'inventory_adjustment' => 'تسوية مخزون'
];

$paymentMethods = [
    'cash' => 'نقد',
    'credit' => 'آجل',
    'bank_transfer' => 'تحويل بنكي',
    'check' => 'شيك',
    'mada' => 'مدى',
    'visa' => 'فيزا',
    'mastercard' => 'ماستر كارد',
    'apple_pay' => 'Apple Pay',
    'stc_pay' => 'STC Pay',
    'tabby' => 'تابي',
    'tamara' => 'تمارا',
    'petroapp' => 'PetroApp',
    'mixed' => 'مختلط',
    'all' => 'كل طرق الدفع'
];

if (empty($paths)) {
    $paths[] = ['transaction_type' => '', 'payment_method' => '', 'entry_side' => '', 'sort_order' => 1, 'is_active' => 1];
}

$pageTitle = 'إدارة المسارات';
include '../../includes/header.php';
?>

<div class="container-fluid" style="background:#f8f9fc; padding:20px; border-radius:10px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4>🧭 إدارة المسارات المحاسبية</h4>
            <small class="text-muted">المسارات تحدد متى يكون الحساب مدين أو دائن حسب العملية وطريقة الدفع</small>
        </div>
        <a href="link_accounts.php?group_id=<?= $groupId ?>" class="btn btn-outline-secondary">رجوع</a>
    </div>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row">
                <div class="col-md-3"><strong>مجموعة العمليات:</strong><br><?= htmlspecialchars($group['group_name_ar']) ?></div>
                <div class="col-md-3"><strong>الدور الوظيفي:</strong><br><?= htmlspecialchars($role['role_name_ar']) ?> <small>(<?= htmlspecialchars($role['role_code']) ?>)</small></div>
                <div class="col-md-6"><strong>الحساب المرتبط:</strong><br><?= $link ? htmlspecialchars($link['account_code'] . ' - ' . $link['account_name_ar']) : '<span class="text-danger">غير مرتبط بحساب</span>' ?></div>
            </div>
        </div>
    </div>

    <form method="POST" action="save_account_paths.php">
        <input type="hidden" name="group_id" value="<?= $groupId ?>">
        <input type="hidden" name="role_id" value="<?= $roleId ?>">

        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">قواعد المسار</h5>
                <button type="button" class="btn btn-sm btn-success" id="addRow">➕ إضافة مسار</button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle" id="pathsTable">
                        <thead class="table-dark">
                            <tr>
                                <th style="width:28%">نوع العملية</th>
                                <th style="width:25%">طريقة الدفع</th>
                                <th style="width:18%">الاتجاه</th>
                                <th style="width:12%">الترتيب</th>
                                <th style="width:10%">تفعيل</th>
                                <th style="width:7%">حذف</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($paths as $index => $path): ?>
                                <tr>
                                    <td>
                                        <select name="transaction_type[]" class="form-select" required>
                                            <option value="">اختر</option>
                                            <?php foreach ($transactionTypes as $key => $label): ?>
                                                <option value="<?= $key ?>" <?= (($path['transaction_type'] ?? '') === $key) ? 'selected' : '' ?>><?= $label ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <select name="payment_method[]" class="form-select" required>
                                            <option value="">اختر</option>
                                            <?php foreach ($paymentMethods as $key => $label): ?>
                                                <option value="<?= $key ?>" <?= (($path['payment_method'] ?? '') === $key) ? 'selected' : '' ?>><?= $label ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <select name="entry_side[]" class="form-select" required>
                                            <option value="">اختر</option>
                                            <option value="debit" <?= (($path['entry_side'] ?? '') === 'debit') ? 'selected' : '' ?>>مدين</option>
                                            <option value="credit" <?= (($path['entry_side'] ?? '') === 'credit') ? 'selected' : '' ?>>دائن</option>
                                        </select>
                                    </td>
                                    <td><input type="number" name="sort_order[]" class="form-control" value="<?= (int)($path['sort_order'] ?? ($index + 1)) ?>" min="1"></td>
                                    <td class="text-center"><input type="checkbox" name="is_active[<?= $index ?>]" value="1" <?= ((int)($path['is_active'] ?? 1) === 1) ? 'checked' : '' ?>></td>
                                    <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger removeRow">×</button></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="alert alert-warning mt-3">
                    مثال: المورد في شراء الوقود الآجل يكون دائن، وفي سداد المورد بتحويل بنكي يكون مدين. لذلك الاتجاه موجود هنا وليس داخل شاشة الربط.
                </div>

                <button type="submit" class="btn btn-primary">💾 حفظ المسارات</button>
            </div>
        </div>
    </form>
</div>

<script>
(function(){
    const tbody = document.querySelector('#pathsTable tbody');
    const transactionOptions = `<?php foreach ($transactionTypes as $key => $label): ?><option value="<?= $key ?>"><?= $label ?></option><?php endforeach; ?>`;
    const paymentOptions = `<?php foreach ($paymentMethods as $key => $label): ?><option value="<?= $key ?>"><?= $label ?></option><?php endforeach; ?>`;

    document.getElementById('addRow').addEventListener('click', function(){
        const index = tbody.querySelectorAll('tr').length;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><select name="transaction_type[]" class="form-select" required><option value="">اختر</option>${transactionOptions}</select></td>
            <td><select name="payment_method[]" class="form-select" required><option value="">اختر</option>${paymentOptions}</select></td>
            <td><select name="entry_side[]" class="form-select" required><option value="">اختر</option><option value="debit">مدين</option><option value="credit">دائن</option></select></td>
            <td><input type="number" name="sort_order[]" class="form-control" value="${index + 1}" min="1"></td>
            <td class="text-center"><input type="checkbox" name="is_active[${index}]" value="1" checked></td>
            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger removeRow">×</button></td>
        `;
        tbody.appendChild(tr);
    });

    tbody.addEventListener('click', function(e){
        if (e.target.classList.contains('removeRow')) {
            const rows = tbody.querySelectorAll('tr');
            if (rows.length > 1) {
                e.target.closest('tr').remove();
            }
        }
    });
})();
</script>

<?php include '../../includes/footer.php'; ?>
