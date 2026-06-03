<?php
require_once '../../includes/functions.php';
requireLogin();

$prefix = DB_PREFIX;
$table = "{$prefix}accounting_transaction_types";
$groupsTable = "{$prefix}account_groups";
$pathsTable = "{$prefix}accounting_paths";

/*
 * شاشة نوع العملية
 * نوع العملية مرتبط بمجموعة الحسابات من خلال group_id.
 * هذا الملف يفترض وجود الأعمدة التالية في erp_accounting_transaction_types:
 * id, group_id, code, name_ar, name_en, description, sort_order, is_active, created_at
 */

try {
    $hasGroupId = $db->fetchOne("
        SELECT COLUMN_NAME
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND COLUMN_NAME = 'group_id'
        LIMIT 1
    ", [$table]);

    if (!$hasGroupId) {
        $db->query("ALTER TABLE {$table} ADD COLUMN group_id BIGINT(20) DEFAULT NULL AFTER id");
    }
} catch (Exception $e) {
    $_SESSION['error'] = 'تعذر التأكد من عمود مجموعة الحسابات: ' . $e->getMessage();
}

$groups = $db->fetchAll("
    SELECT id, group_code, group_name_ar, group_name_en
    FROM {$groupsTable}
    ORDER BY group_name_ar
");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'save';
    $id = (int)($_POST['id'] ?? 0);

    try {
        if ($action === 'delete') {
            if ($id <= 0) {
                throw new Exception('طلب الحذف غير صحيح');
            }

            $item = $db->fetchOne("SELECT code, group_id FROM {$table} WHERE id = ?", [$id]);

            if ($item) {
                $db->query(
                    "DELETE FROM {$pathsTable} WHERE transaction_type = ? AND group_id = ?",
                    [$item['code'], (int)$item['group_id']]
                );

                $db->query("DELETE FROM {$table} WHERE id = ?", [$id]);
            }

            $_SESSION['success'] = 'تم حذف نوع العملية بنجاح';
            header('Location: operation_types.php');
            exit;
        }

        $groupId = (int)($_POST['group_id'] ?? 0);
        $code = trim($_POST['code'] ?? '');
        $nameAr = trim($_POST['name_ar'] ?? '');
        $nameEn = trim($_POST['name_en'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $sortOrder = (int)($_POST['sort_order'] ?? 1);
        $isActive = (int)($_POST['is_active'] ?? 1);

        if ($groupId <= 0) {
            throw new Exception('اختر مجموعة الحسابات');
        }

        $groupExists = $db->fetchOne("SELECT id FROM {$groupsTable} WHERE id = ? LIMIT 1", [$groupId]);
        if (!$groupExists) {
            throw new Exception('مجموعة الحسابات غير صحيحة');
        }

        if ($code === '' || $nameAr === '') {
            throw new Exception('أدخل الكود والاسم العربي');
        }

        $duplicate = $db->fetchOne("
            SELECT id
            FROM {$table}
            WHERE code = ?
              AND id <> ?
            LIMIT 1
        ", [$code, $id]);

        if ($duplicate) {
            throw new Exception('كود نوع العملية مستخدم من قبل. استخدم كودًا مختلفًا.');
        }

        if ($id > 0) {
            $old = $db->fetchOne("SELECT code, group_id FROM {$table} WHERE id = ?", [$id]);

            $db->query(
                "UPDATE {$table}
                 SET group_id = ?, code = ?, name_ar = ?, name_en = ?, description = ?, sort_order = ?, is_active = ?
                 WHERE id = ?",
                [$groupId, $code, $nameAr, $nameEn, $description, $sortOrder, $isActive, $id]
            );

            if ($old) {
                $oldCode = $old['code'];
                $oldGroupId = (int)$old['group_id'];

                $db->query(
                    "UPDATE {$pathsTable}
                     SET transaction_type = ?, group_id = ?
                     WHERE transaction_type = ? AND group_id = ?",
                    [$code, $groupId, $oldCode, $oldGroupId]
                );
            }

            $_SESSION['success'] = 'تم تعديل نوع العملية بنجاح';
        } else {
            $db->query(
                "INSERT INTO {$table}
                 (group_id, code, name_ar, name_en, description, sort_order, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?)",
                [$groupId, $code, $nameAr, $nameEn, $description, $sortOrder, $isActive]
            );

            $_SESSION['success'] = 'تمت إضافة نوع العملية بنجاح';
        }
    } catch (Exception $e) {
        $_SESSION['error'] = 'خطأ: ' . $e->getMessage();
    }

    header('Location: operation_types.php');
    exit;
}

$editId = (int)($_GET['edit'] ?? 0);
$editItem = null;

if ($editId > 0) {
    $editItem = $db->fetchOne("SELECT * FROM {$table} WHERE id = ?", [$editId]);
}

$types = $db->fetchAll("
    SELECT
        t.*,
        g.group_name_ar,
        g.group_code
    FROM {$table} t
    LEFT JOIN {$groupsTable} g ON g.id = t.group_id
    ORDER BY g.group_name_ar, t.sort_order, t.name_ar
");

$pageTitle = 'أنواع العمليات';
include '../../includes/header.php';
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">🧾 أنواع العمليات</h4>
            <small class="text-muted">إضافة وتعديل أنواع العمليات وربط كل نوع عملية بمجموعة الحسابات المناسبة.</small>
        </div>
        <div>
            <a href="accounting_paths.php" class="btn btn-outline-primary">المسارات المحاسبية</a>
            <a href="auto_journal_entry.php" class="btn btn-success">قيد تلقائي</a>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <div class="card mb-4">
        <div class="card-header bg-light fw-bold"><?= $editItem ? 'تعديل نوع العملية' : 'إضافة نوع عملية جديد' ?></div>
        <div class="card-body">
            <form method="POST" class="row g-3">
                <input type="hidden" name="id" value="<?= (int)($editItem['id'] ?? 0) ?>">

                <div class="col-md-3">
                    <label class="form-label">مجموعة الحسابات</label>
                    <select name="group_id" class="form-select" required>
                        <option value="">اختر مجموعة الحسابات</option>
                        <?php foreach ($groups as $group): ?>
                            <option value="<?= (int)$group['id'] ?>" <?= (int)($editItem['group_id'] ?? 0) === (int)$group['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($group['group_name_ar']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label">الكود</label>
                    <input type="text" name="code" class="form-control" value="<?= htmlspecialchars($editItem['code'] ?? '') ?>" placeholder="cash_sale" required>
                </div>

                <div class="col-md-3">
                    <label class="form-label">الاسم عربي</label>
                    <input type="text" name="name_ar" class="form-control" value="<?= htmlspecialchars($editItem['name_ar'] ?? '') ?>" placeholder="مبيعات نقدية" required>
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
                    <label class="form-label">الحالة</label>
                    <select name="is_active" class="form-select">
                        <option value="1" <?= (($editItem['is_active'] ?? 1) == 1) ? 'selected' : '' ?>>مفعل</option>
                        <option value="0" <?= (($editItem['is_active'] ?? 1) == 0) ? 'selected' : '' ?>>غير مفعل</option>
                    </select>
                </div>

                <div class="col-md-10">
                    <label class="form-label">الوصف</label>
                    <input type="text" name="description" class="form-control" value="<?= htmlspecialchars($editItem['description'] ?? '') ?>">
                </div>

                <div class="col-md-2 d-flex align-items-end gap-2">
                    <button class="btn btn-primary w-100">حفظ</button>
                    <?php if ($editItem): ?>
                        <a href="operation_types.php" class="btn btn-outline-secondary">إلغاء</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-white fw-bold">قائمة أنواع العمليات</div>
        <div class="card-body p-0">
            <table class="table table-bordered table-hover mb-0 align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>مجموعة الحسابات</th>
                        <th>الكود</th>
                        <th>الاسم عربي</th>
                        <th>الاسم إنجليزي</th>
                        <th>الترتيب</th>
                        <th>الحالة</th>
                        <th style="width:150px">الإجراء</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($types as $type): ?>
                        <tr>
                            <td><?= htmlspecialchars($type['group_name_ar'] ?? 'غير محدد') ?></td>
                            <td><?= htmlspecialchars($type['code']) ?></td>
                            <td><?= htmlspecialchars($type['name_ar']) ?></td>
                            <td><?= htmlspecialchars($type['name_en'] ?? '') ?></td>
                            <td><?= (int)$type['sort_order'] ?></td>
                            <td><?= $type['is_active'] ? 'مفعل' : 'غير مفعل' ?></td>
                            <td>
                                <a class="btn btn-sm btn-outline-primary" href="operation_types.php?edit=<?= (int)$type['id'] ?>">تعديل</a>
                                <form method="POST" class="d-inline" onsubmit="return confirm('حذف نوع العملية؟ سيتم حذف مساراته المحاسبية المرتبطة بنفس المجموعة.');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$type['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger">حذف</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (!$types): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">لا توجد أنواع عمليات مسجلة</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include '../../includes/footer.php'; ?>
