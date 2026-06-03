<?php
require_once '../../includes/functions.php';
requireLogin();

$prefix = DB_PREFIX;
$editId = (int)($_GET['id'] ?? 0);
$editItem = null;
$selectedGroupIds = [];

if ($editId > 0) {
    $editItem = $db->fetchOne("SELECT * FROM {$prefix}accounting_payment_methods WHERE id = ?", [$editId]);
    if (!$editItem) {
        $_SESSION['error'] = 'طريقة الدفع غير موجودة';
        header('Location: payment_methods.php');
        exit;
    }
    try {
        $selectedRows = $db->fetchAll("SELECT group_id FROM {$prefix}accounting_payment_method_groups WHERE payment_method_id = ?", [$editId]);
        $selectedGroupIds = array_map('intval', array_column($selectedRows, 'group_id'));
    } catch (Exception $e) {
        $selectedGroupIds = [];
    }
}

$accountGroups = $db->fetchAll("SELECT id, group_code, group_name_ar FROM {$prefix}account_groups ORDER BY group_name_ar");
$methodGroupsMap = [];
try {
    $mgRows = $db->fetchAll("SELECT pmg.payment_method_id, ag.group_name_ar
        FROM {$prefix}accounting_payment_method_groups pmg
        JOIN {$prefix}account_groups ag ON ag.id = pmg.group_id
        ORDER BY ag.group_name_ar");
    foreach ($mgRows as $row) {
        $methodGroupsMap[(int)$row['payment_method_id']][] = $row['group_name_ar'];
    }
} catch (Exception $e) {
    $methodGroupsMap = [];
}

$methods = $db->fetchAll("SELECT * FROM {$prefix}accounting_payment_methods ORDER BY sort_order, name_ar");
$pageTitle = 'طرق الدفع';
include '../../includes/header.php';
?>
<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-1">💳 طرق الدفع</h4>
            <small class="text-muted">إدارة طرق الدفع المستخدمة في المسارات المحاسبية والقيد التلقائي.</small>
        </div>
        <a href="operation_settings.php" class="btn btn-outline-secondary">⚙️ خيارات القيد التلقائي</a>
    </div>

    <?php if (!empty($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
    <?php endif; ?>
    <?php if (!empty($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white fw-bold"><?= $editItem ? 'تعديل طريقة دفع' : 'إضافة طريقة دفع جديدة' ?></div>
        <div class="card-body">
            <form method="post" action="save_payment_method.php" class="row g-3">
                <input type="hidden" name="id" value="<?= (int)($editItem['id'] ?? 0) ?>">
                <div class="col-md-2">
                    <label class="form-label">الكود</label>
                    <input type="text" name="code" class="form-control" value="<?= htmlspecialchars($editItem['code'] ?? '') ?>" placeholder="cash" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">اسم طريقة الدفع عربي</label>
                    <input type="text" name="name_ar" class="form-control" value="<?= htmlspecialchars($editItem['name_ar'] ?? '') ?>" placeholder="نقدي" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">اسم طريقة الدفع إنجليزي</label>
                    <input type="text" name="name_en" class="form-control" value="<?= htmlspecialchars($editItem['name_en'] ?? '') ?>" placeholder="Cash">
                </div>
                <div class="col-md-2">
                    <label class="form-label">الترتيب</label>
                    <input type="number" name="sort_order" class="form-control" value="<?= htmlspecialchars($editItem['sort_order'] ?? 1) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">الحالة</label>
                    <select name="is_active" class="form-select">
                        <option value="1" <?= (($editItem['is_active'] ?? 1) == 1) ? 'selected' : '' ?>>مفعل</option>
                        <option value="0" <?= (($editItem['is_active'] ?? 1) == 0) ? 'selected' : '' ?>>غير مفعل</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">مجموعات الحسابات المرتبطة</label>
                    <div class="border rounded p-3 bg-light">
                        <div class="small text-muted mb-3">يمكن تركها بدون اختيار. يمكنك الاختيار من القائمة المتعددة أو من مربعات الاختيار، وسيتم مزامنة الطريقتين تلقائيًا.</div>

                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label fw-bold">الطريقة الأولى: قائمة متعددة</label>
                                <select id="groupMultiSelect" class="form-select" multiple size="5">
                                    <?php foreach ($accountGroups as $g): ?>
                                        <option value="<?= (int)$g['id'] ?>" <?= in_array((int)$g['id'], $selectedGroupIds, true) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars(($g['group_code'] ? $g['group_code'] . ' - ' : '') . $g['group_name_ar']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text">اضغط Ctrl مع الماوس لاختيار أكثر من مجموعة، أو اتركها فارغة.</div>
                            </div>

                            <div class="col-md-7">
                                <label class="form-label fw-bold">الطريقة الثانية: مربعات اختيار</label>
                                <div class="row g-2" style="max-height: 280px; overflow-y: auto;">
                                    <?php foreach ($accountGroups as $g): ?>
                                        <div class="col-md-6 col-sm-12">
                                            <div class="form-check">
                                                <input class="form-check-input group-checkbox" type="checkbox" name="group_ids[]" id="group_<?= (int)$g['id'] ?>" value="<?= (int)$g['id'] ?>" <?= in_array((int)$g['id'], $selectedGroupIds, true) ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="group_<?= (int)$g['id'] ?>">
                                                    <?= htmlspecialchars(($g['group_code'] ? $g['group_code'] . ' - ' : '') . $g['group_name_ar']) ?>
                                                </label>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-10">
                    <label class="form-label">الوصف</label>
                    <input type="text" name="description" class="form-control" value="<?= htmlspecialchars($editItem['description'] ?? '') ?>" placeholder="وصف مختصر لطريقة الدفع">
                </div>
                <div class="col-md-2 d-flex align-items-end gap-2">
                    <button class="btn btn-primary w-100">حفظ</button>
                    <?php if ($editItem): ?>
                        <a href="payment_methods.php" class="btn btn-outline-secondary">إلغاء</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white fw-bold">قائمة طرق الدفع</div>
        <div class="card-body p-0">
            <table class="table table-bordered table-hover mb-0 align-middle">
                <thead class="table-dark">
                    <tr>
                        <th style="width:70px">#</th>
                        <th>الكود</th>
                        <th>الاسم عربي</th>
                        <th>الاسم إنجليزي</th>
                        <th>الترتيب</th>
                        <th>الحالة</th>
                        <th>مجموعات الحسابات</th>
                        <th style="width:160px">الإجراء</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($methods)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">لا توجد طرق دفع</td></tr>
                    <?php endif; ?>
                    <?php foreach ($methods as $index => $m): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><span class="badge bg-secondary"><?= htmlspecialchars($m['code']) ?></span></td>
                            <td><?= htmlspecialchars($m['name_ar']) ?></td>
                            <td><?= htmlspecialchars($m['name_en'] ?? '') ?></td>
                            <td><?= htmlspecialchars($m['sort_order'] ?? 0) ?></td>
                            <td><?= !empty($m['is_active']) ? '<span class="badge bg-success">مفعل</span>' : '<span class="badge bg-danger">غير مفعل</span>' ?></td>
                            <td><?php $names = $methodGroupsMap[(int)$m['id']] ?? []; echo $names ? htmlspecialchars(implode('، ', $names)) : '<span class="text-muted">غير محدد</span>'; ?></td>
                            <td>
                                <a class="btn btn-sm btn-outline-primary" href="payment_methods.php?id=<?= (int)$m['id'] ?>">تعديل</a>
                                <a class="btn btn-sm btn-outline-danger" onclick="return confirm('سيتم حذف طريقة الدفع وحذف مساراتها المرتبطة. هل تريد المتابعة؟')" href="delete_payment_method.php?id=<?= (int)$m['id'] ?>">حذف</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const multi = document.getElementById('groupMultiSelect');
    const checks = Array.from(document.querySelectorAll('.group-checkbox'));

    function syncChecksFromMulti() {
        const selected = new Set(Array.from(multi.selectedOptions).map(option => option.value));
        checks.forEach(check => {
            check.checked = selected.has(check.value);
        });
    }

    function syncMultiFromChecks() {
        const selected = new Set(checks.filter(check => check.checked).map(check => check.value));
        Array.from(multi.options).forEach(option => {
            option.selected = selected.has(option.value);
        });
    }

    if (multi) {
        multi.addEventListener('change', syncChecksFromMulti);
    }
    checks.forEach(check => {
        check.addEventListener('change', syncMultiFromChecks);
    });
});
</script>
<?php include '../../includes/footer.php'; ?>
