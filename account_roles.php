<?php
require_once '../../includes/functions.php';
requireLogin();

$prefix = DB_PREFIX;
$table = $prefix . 'account_roles';

$roles = $db->fetchAll("SELECT * FROM $table ORDER BY role_code");

$pageTitle = 'أنواع الحسابات الوظيفية';
include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>🔧 أنواع الحسابات الوظيفية</h4>
        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addRoleModal">➕ إضافة نوع جديد</button>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>الكود</th>
                            <th>الاسم (عربي)</th>
                            <th>الاسم (إنجليزي)</th>
                            <th>الوصف</th>
                            <th style="width:80px">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($roles as $role): ?>
                        <tr>
                            <td><?= htmlspecialchars($role['role_code']) ?> </noscript>
                            <td><?= htmlspecialchars($role['role_name_ar']) ?> </noscript>
                            <td><?= htmlspecialchars($role['role_name_en'] ?? '-') ?> </noscript>
                            <td><?= htmlspecialchars($role['description'] ?? '-') ?> </noscript>
                            <td>
                                <button class="btn btn-sm btn-warning edit-role" 
                                    data-id="<?= $role['id'] ?>"
                                    data-code="<?= htmlspecialchars($role['role_code']) ?>"
                                    data-name-ar="<?= htmlspecialchars($role['role_name_ar']) ?>"
                                    data-name-en="<?= htmlspecialchars($role['role_name_en']) ?>"
                                    data-desc="<?= htmlspecialchars($role['description']) ?>">✏️</button>
                                <a href="delete_account_role.php?id=<?= $role['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('حذف هذا النوع؟')">🗑️</a>
                             </noscript>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer">عدد الأنواع: <?= count($roles) ?></div>
    </div>
</div>

<div class="modal fade" id="addRoleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title" id="modalTitle">➕ إضافة نوع حساب وظيفي</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="save_account_role.php">
                <input type="hidden" name="id" id="roleId">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">الكود (role_code) *</label>
                        <input type="text" name="role_code" id="roleCode" class="form-control" required>
                        <small class="text-muted">مثال: FREIGHT, INVENTORY, SUPPLIER</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">الاسم (عربي) *</label>
                        <input type="text" name="role_name_ar" id="roleNameAr" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">الاسم (إنجليزي)</label>
                        <input type="text" name="role_name_en" id="roleNameEn" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">الوصف</label>
                        <textarea name="description" id="roleDesc" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">حفظ</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.querySelectorAll('.edit-role').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('modalTitle').innerText = '✏️ تعديل نوع حساب وظيفي';
            document.getElementById('roleId').value = this.dataset.id;
            document.getElementById('roleCode').value = this.dataset.code;
            document.getElementById('roleNameAr').value = this.dataset.nameAr;
            document.getElementById('roleNameEn').value = this.dataset.nameEn || '';
            document.getElementById('roleDesc').value = this.dataset.desc || '';
            new bootstrap.Modal(document.getElementById('addRoleModal')).show();
        });
    });
    document.querySelector('[data-bs-target="#addRoleModal"]').addEventListener('click', function() {
        document.getElementById('modalTitle').innerText = '➕ إضافة نوع حساب وظيفي';
        document.getElementById('addRoleModal').querySelector('form').reset();
        document.getElementById('roleId').value = '';
    });
</script>

<?php include '../../includes/footer.php'; ?>