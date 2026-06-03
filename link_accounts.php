<?php
require_once '../../includes/functions.php';
requireLogin();

$prefix = DB_PREFIX;

$groups = $db->fetchAll("SELECT * FROM {$prefix}account_groups ORDER BY group_name_ar");
$activeGroupId = (int)($_GET['group_id'] ?? ($groups[0]['id'] ?? 0));
$activeGroup = null;
foreach ($groups as $g) {
    if ((int)$g['id'] === $activeGroupId) {
        $activeGroup = $g;
        break;
    }
}

$roles = [];
if ($activeGroupId > 0) {
    $roles = $db->fetchAll("SELECT r.*
        FROM {$prefix}account_roles r
        INNER JOIN {$prefix}account_group_roles gr ON gr.role_id = r.id
        WHERE gr.group_id = ?
        ORDER BY r.role_name_ar", [$activeGroupId]);
}

$accounts = [];
if ($activeGroupId > 0) {
    // عرض الحسابات المختارة داخل مجموعة الحسابات فقط في حقل الحساب المرتبط
    $accounts = $db->fetchAll("SELECT coa.id, coa.account_code, coa.account_name_ar, coa.nature
        FROM {$prefix}chart_of_accounts coa
        INNER JOIN {$prefix}account_group_members agm ON agm.account_id = coa.id
        WHERE agm.group_id = ?
        ORDER BY coa.account_code", [$activeGroupId]);
}

$costCenters = $db->fetchAll("SELECT id, code, name_ar FROM {$prefix}cost_centers ORDER BY code");

$currentLinks = [];
if ($activeGroupId > 0) {
    $rows = $db->fetchAll("SELECT * FROM {$prefix}account_role_accounts WHERE group_id = ?", [$activeGroupId]);
    foreach ($rows as $row) {
        $currentLinks[(int)$row['role_id']] = $row;
    }
}

$pageTitle = 'ربط الحسابات';
include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">🔗 ربط الحسابات</h4>
            <small class="text-muted">اختر مجموعة الحسابات من اليسار، ثم أضف أو عدل أو احذف أنواع الحسابات الوظيفية الخاصة بها.</small>
        </div>
        <a href="accounting_paths.php<?= $activeGroupId ? '?group_id=' . $activeGroupId : '' ?>" class="btn btn-outline-primary">🧭 إدارة المسارات</a>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-md-3">
            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <strong>📂 مجموعات الحسابات</strong>
                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addGroupModal">➕</button>
                </div>
                <div class="list-group list-group-flush">
                    <?php foreach ($groups as $g): ?>
                        <a href="?group_id=<?= $g['id'] ?>" class="list-group-item list-group-item-action <?= $activeGroupId == $g['id'] ? 'active' : '' ?>">
                            <?= htmlspecialchars($g['group_name_ar'] ?? $g['name_ar'] ?? '') ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="col-md-9">
            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-0"><?= $activeGroup ? htmlspecialchars($activeGroup['group_name_ar'] ?? $activeGroup['name_ar'] ?? '') : 'اختر مجموعة' ?></h5>
                        <small class="text-muted">كل نوع وظيفي هنا يتبع المجموعة المختارة فقط.</small>
                    </div>
                    <?php if ($activeGroup): ?>
                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#roleModal" id="addRoleBtn">➕ إضافة نوع وظيفي</button>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <?php if (!$activeGroup): ?>
                        <div class="alert alert-warning">لا توجد مجموعة حسابات. أضف مجموعة أولاً.</div>
                    <?php else: ?>
                    <form method="POST" action="save_account_links.php">
                        <input type="hidden" name="group_id" value="<?= $activeGroupId ?>">
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width:20%">نوع الحساب الوظيفي</th>
                                        <th style="width:17%">اسم الحساب</th>
                                        <th style="width:15%">رقم الحساب الافتراضي</th>
                                        <th style="width:30%">الحساب المرتبط</th>
                                        <th style="width:12%">مركز التكلفة</th>
                                        <th style="width:6%">إجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!$roles): ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">لا توجد أنواع حسابات وظيفية لهذه المجموعة. اضغط إضافة نوع وظيفي.</td>
                                    </tr>
                                    <?php endif; ?>
                                    <?php foreach ($roles as $role):
                                        $roleId = (int)$role['id'];
                                        $link = $currentLinks[$roleId] ?? [];
                                        $currentAccountId = (int)($link['account_id'] ?? 0);
                                        $defaultNumber = $link['default_account_number'] ?? '';
                                        $costCenterId = (int)($link['cost_center_id'] ?? 0);
                                        $accountName = '';
                                        if ($currentAccountId) {
                                            foreach ($accounts as $a) {
                                                if ((int)$a['id'] === $currentAccountId) {
                                                    $accountName = $a['account_name_ar'];
                                                    if (!$defaultNumber) $defaultNumber = $a['account_code'];
                                                    break;
                                                }
                                            }
                                        }
                                    ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($role['role_name_ar']) ?></strong><br>
                                            <small class="text-muted"><?= htmlspecialchars($role['role_code']) ?></small>
                                        </td>
                                        <td><input type="text" class="form-control form-control-sm account-name" value="<?= htmlspecialchars($accountName) ?>" readonly></td>
                                        <td><input type="text" name="default_account_number[<?= $roleId ?>]" class="form-control form-control-sm account-code" value="<?= htmlspecialchars($defaultNumber) ?>" readonly></td>
                                        <td>
                                            <select name="account_id[<?= $roleId ?>]" class="form-select account-select">
                                                <option value="">غير مرتبط</option>
                                                <?php if (!$accounts): ?>
                                                    <option value="" disabled>لا توجد حسابات مختارة لهذه المجموعة</option>
                                                <?php endif; ?>
                                                <?php foreach ($accounts as $acc): ?>
                                                    <option value="<?= $acc['id'] ?>" data-code="<?= htmlspecialchars($acc['account_code']) ?>" data-name="<?= htmlspecialchars($acc['account_name_ar']) ?>" <?= $currentAccountId == $acc['id'] ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($acc['account_code'] . ' - ' . $acc['account_name_ar']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td>
                                            <select name="cost_center_id[<?= $roleId ?>]" class="form-select form-select-sm">
                                                <option value="">عام</option>
                                                <?php foreach ($costCenters as $cc): ?>
                                                    <option value="<?= $cc['id'] ?>" <?= $costCenterId == $cc['id'] ? 'selected' : '' ?>><?= htmlspecialchars(($cc['code'] ? $cc['code'].' - ' : '') . $cc['name_ar']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td class="text-nowrap">
                                            <button type="button" class="btn btn-sm btn-warning edit-role"
                                                data-id="<?= $role['id'] ?>"
                                                data-code="<?= htmlspecialchars($role['role_code']) ?>"
                                                data-name-ar="<?= htmlspecialchars($role['role_name_ar']) ?>"
                                                data-name-en="<?= htmlspecialchars($role['role_name_en'] ?? '') ?>"
                                                data-desc="<?= htmlspecialchars($role['description'] ?? '') ?>">✏️</button>
                                            <a href="delete_account_role.php?id=<?= $role['id'] ?>&group_id=<?= $activeGroupId ?>" class="btn btn-sm btn-danger" onclick="return confirm('سيتم حذف هذا النوع من المجموعة المختارة فقط. هل أنت متأكد؟')">🗑️</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <button type="submit" class="btn btn-primary">💾 حفظ الربط</button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addGroupModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5>إضافة مجموعة حسابات</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST" action="save_account_group.php">
                <input type="hidden" name="redirect_from" value="link_accounts">
                <div class="modal-body">
                    <input type="text" name="group_code" class="form-control mb-2" placeholder="كود المجموعة" required>
                    <input type="text" name="group_name_ar" class="form-control mb-2" placeholder="اسم المجموعة" required>
                    <textarea name="description" class="form-control" rows="2" placeholder="الوصف"></textarea>
                </div>
                <div class="modal-footer"><button class="btn btn-primary">حفظ</button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="roleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 id="roleModalTitle">إضافة نوع وظيفي</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST" action="save_account_role_ajax.php">
                <input type="hidden" name="redirect" value="link_accounts">
                <input type="hidden" name="group_id" value="<?= $activeGroupId ?>">
                <input type="hidden" name="id" id="roleId" value="">
                <div class="modal-body">
                    <div class="alert alert-info py-2">
                        المجموعة المختارة: <strong><?= $activeGroup ? htmlspecialchars($activeGroup['group_name_ar'] ?? $activeGroup['name_ar'] ?? '') : '' ?></strong>
                    </div>
                    <input type="text" name="role_code" id="roleCode" class="form-control mb-2" placeholder="الكود مثل SUPPLIER" required>
                    <input type="text" name="role_name_ar" id="roleNameAr" class="form-control mb-2" placeholder="الاسم العربي" required>
                    <input type="text" name="role_name_en" id="roleNameEn" class="form-control mb-2" placeholder="الاسم الإنجليزي">
                    <textarea name="description" id="roleDesc" class="form-control" rows="2" placeholder="الوصف"></textarea>
                </div>
                <div class="modal-footer"><button class="btn btn-primary">حفظ</button></div>
            </form>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.account-select').forEach(function(sel){
    sel.addEventListener('change', function(){
        const row = sel.closest('tr');
        const opt = sel.options[sel.selectedIndex];
        row.querySelector('.account-name').value = opt.dataset.name || '';
        row.querySelector('.account-code').value = opt.dataset.code || '';
    });
});

document.querySelectorAll('.edit-role').forEach(function(btn){
    btn.addEventListener('click', function(){
        document.getElementById('roleModalTitle').innerText = 'تعديل نوع وظيفي';
        document.getElementById('roleId').value = this.dataset.id;
        document.getElementById('roleCode').value = this.dataset.code || '';
        document.getElementById('roleNameAr').value = this.dataset.nameAr || '';
        document.getElementById('roleNameEn').value = this.dataset.nameEn || '';
        document.getElementById('roleDesc').value = this.dataset.desc || '';
        new bootstrap.Modal(document.getElementById('roleModal')).show();
    });
});

const addRoleBtn = document.getElementById('addRoleBtn');
if (addRoleBtn) {
    addRoleBtn.addEventListener('click', function(){
        document.getElementById('roleModalTitle').innerText = 'إضافة نوع وظيفي';
        document.getElementById('roleId').value = '';
        document.getElementById('roleCode').value = '';
        document.getElementById('roleNameAr').value = '';
        document.getElementById('roleNameEn').value = '';
        document.getElementById('roleDesc').value = '';
    });
}

if (window.jQuery && $.fn.select2) {
    $('.account-select').select2({width:'100%', placeholder:'ابحث عن الحساب', allowClear:true, language:'ar'});
}
</script>

<?php include '../../includes/footer.php'; ?>
