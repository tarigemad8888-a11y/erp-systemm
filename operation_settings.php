<?php
require_once '../../includes/functions.php';
requireLogin();
require_once '../../includes/accounting_options.php';

$prefix = DB_PREFIX;
$editType = $_GET['type'] ?? '';
$editId = (int)($_GET['id'] ?? 0);
$editItem = null;

if ($editId > 0 && in_array($editType, ['group','transaction'], true)) {
    if ($editType === 'group') {
        $editItem = $db->fetchOne("SELECT id, group_code AS code, group_name_ar AS name_ar, group_name_en AS name_en, description, 1 AS is_active, 0 AS sort_order FROM {$prefix}account_groups WHERE id = ?", [$editId]);
    } else {
        $editItem = $db->fetchOne("SELECT * FROM {$prefix}accounting_transaction_types WHERE id = ?", [$editId]);
    }
}

$groups = getAccountingOperationGroups($db);
$transactions = $db->fetchAll("SELECT t.*, g.group_name_ar FROM {$prefix}accounting_transaction_types t LEFT JOIN {$prefix}account_groups g ON g.id = t.group_id ORDER BY g.group_name_ar, t.sort_order, t.name_ar");

$pageTitle = 'إدارة خيارات القيد التلقائي';
include '../../includes/header.php';
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">⚙️ إدارة خيارات القيد التلقائي</h4>
            <small class="text-muted">إدارة مجموعات العمليات وأنواع العمليات المستخدمة في القيد التلقائي والمسارات.</small>
        </div>
        <div>
            <a href="payment_methods.php" class="btn btn-outline-secondary">💳 طرق الدفع</a>
            <a href="accounting_paths.php" class="btn btn-outline-primary">🧭 المسارات</a>
            <a href="auto_journal_entry.php" class="btn btn-success">⚙️ قيد تلقائي</a>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?><div class="alert alert-success"><?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div><?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?><div class="alert alert-danger"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div><?php endif; ?>

    <div class="card mb-4">
        <div class="card-header bg-light fw-bold"><?= $editItem ? 'تعديل الخيار' : 'إضافة خيار جديد' ?></div>
        <div class="card-body">
            <form method="POST" action="save_operation_setting.php" class="row g-3">
                <input type="hidden" name="id" value="<?= (int)($editItem['id'] ?? 0) ?>">
                <div class="col-md-2">
                    <label class="form-label">نوع الخيار</label>
                    <select name="type" class="form-select" required>
                        <option value="group" <?= $editType === 'group' ? 'selected' : '' ?>>مجموعة العمليات</option>
                        <option value="transaction" <?= $editType === 'transaction' ? 'selected' : '' ?>>نوع العملية</option>
                    </select>
                </div>
                <div class="col-md-2" id="transaction_group_box">
                    <label class="form-label">مجموعة الحسابات</label>
                    <select name="group_id" class="form-select">
                        <option value="">اختر المجموعة</option>
                        <?php foreach ($groups as $g): ?>
                            <option value="<?= (int)$g['id'] ?>" <?= (int)($editItem['group_id'] ?? 0) === (int)$g['id'] ? 'selected' : '' ?>><?= htmlspecialchars($g['name_ar']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">الكود</label>
                    <input type="text" name="code" class="form-control" value="<?= htmlspecialchars($editItem['code'] ?? '') ?>" placeholder="fuel_purchase" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">الاسم عربي</label>
                    <input type="text" name="name_ar" class="form-control" value="<?= htmlspecialchars($editItem['name_ar'] ?? '') ?>" placeholder="شراء وقود" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">الاسم إنجليزي</label>
                    <input type="text" name="name_en" class="form-control" value="<?= htmlspecialchars($editItem['name_en'] ?? '') ?>">
                </div>
                <div class="col-md-1">
                    <label class="form-label">الترتيب</label>
                    <input type="number" name="sort_order" class="form-control" value="<?= htmlspecialchars($editItem['sort_order'] ?? 1) ?>">
                </div>
                <div class="col-md-1">
                    <label class="form-label">تفعيل</label>
                    <select name="is_active" class="form-select">
                        <option value="1" <?= (($editItem['is_active'] ?? 1) == 1) ? 'selected' : '' ?>>نعم</option>
                        <option value="0" <?= (($editItem['is_active'] ?? 1) == 0) ? 'selected' : '' ?>>لا</option>
                    </select>
                </div>
                <div class="col-md-1 d-flex align-items-end">
                    <button class="btn btn-primary w-100">حفظ</button>
                </div>
                <div class="col-md-12">
                    <label class="form-label">الوصف</label>
                    <input type="text" name="description" class="form-control" value="<?= htmlspecialchars($editItem['description'] ?? '') ?>">
                </div>
            </form>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header bg-white fw-bold">📂 مجموعات العمليات</div>
                <div class="card-body p-0">
                    <table class="table table-bordered mb-0 align-middle">
                        <thead class="table-dark"><tr><th>الكود</th><th>الاسم</th><th style="width:115px"></th></tr></thead>
                        <tbody>
                        <?php foreach ($groups as $g): ?>
                            <tr>
                                <td><?= htmlspecialchars($g['code']) ?></td>
                                <td><?= htmlspecialchars($g['name_ar']) ?></td>
                                <td>
                                    <a class="btn btn-sm btn-outline-primary" href="?type=group&id=<?= (int)$g['id'] ?>">تعديل</a>
                                    <a class="btn btn-sm btn-outline-danger" onclick="return confirm('حذف؟')" href="delete_operation_setting.php?type=group&id=<?= (int)$g['id'] ?>">حذف</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header bg-white fw-bold">🧾 أنواع العمليات</div>
                <div class="card-body p-0">
                    <table class="table table-bordered mb-0 align-middle">
                        <thead class="table-dark"><tr><th>المجموعة</th><th>الكود</th><th>الاسم</th><th>تفعيل</th><th style="width:115px"></th></tr></thead>
                        <tbody>
                        <?php foreach ($transactions as $t): ?>
                            <tr>
                                <td><?= htmlspecialchars($t['group_name_ar'] ?? 'غير محدد') ?></td>
                                <td><?= htmlspecialchars($t['code']) ?></td>
                                <td><?= htmlspecialchars($t['name_ar']) ?></td>
                                <td><?= $t['is_active'] ? 'نعم' : 'لا' ?></td>
                                <td>
                                    <a class="btn btn-sm btn-outline-primary" href="?type=transaction&id=<?= (int)$t['id'] ?>">تعديل</a>
                                    <a class="btn btn-sm btn-outline-danger" onclick="return confirm('حذف؟')" href="delete_operation_setting.php?type=transaction&id=<?= (int)$t['id'] ?>">حذف</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
(function(){
    const typeSelect = document.querySelector('select[name="type"]');
    const groupBox = document.getElementById('transaction_group_box');
    function toggleGroupBox(){
        if (!typeSelect || !groupBox) return;
        groupBox.style.display = typeSelect.value === 'transaction' ? '' : 'none';
    }
    if (typeSelect) { typeSelect.addEventListener('change', toggleGroupBox); toggleGroupBox(); }
})();
</script>
<?php include '../../includes/footer.php'; ?>
