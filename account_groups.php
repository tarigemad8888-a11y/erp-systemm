<?php
require_once '../../includes/functions.php';
requireLogin();

$prefix = DB_PREFIX;
$groups = $db->fetchAll("SELECT * FROM {$prefix}account_groups ORDER BY id");

$pageTitle = 'مجموعات الحسابات';
include '../../includes/header.php';
?>

<style>
    .tree, .tree ul { list-style: none; padding-right: 0; }
    .tree-node { margin: 3px 0; }
    .toggle-icon { cursor: pointer; color: #0d6efd; display: inline-block; width: 20px; transition: transform 0.2s; }
    .toggle-icon.expanded { transform: rotate(90deg); }
    .account-code-badge { background: #e9ecef; padding: 2px 10px; border-radius: 20px; font-size: 0.75rem; font-family: monospace; margin-left: 10px; }
    .tree-container { border: 1px solid #dee2e6; border-radius: 8px; padding: 10px; background: #f8f9fa; max-height: 400px; overflow-y: auto; }
</style>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>📦 مجموعات الحسابات</h4>
        <button class="btn btn-success" id="openStep1Btn">➕ إضافة مجموعة</button>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body p-0">
            <table class="table table-bordered mb-0">
                <thead class="table-dark"><tr><th>رقم المجموعة</th><th>اسم المجموعة</th><th>عدد الحسابات</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($groups as $g): 
                        $cnt = $db->fetchOne("SELECT COUNT(*) as c FROM {$prefix}account_group_members WHERE group_id = ?", [$g['id']])['c'];
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($g['group_code'] ?: $g['id']) ?></td>
                        <td><?= htmlspecialchars($g['group_name_ar']) ?></td>
                        <td><?= $cnt ?></td>
                        <td>
                            <button class="btn btn-sm btn-warning edit-group" data-id="<?= $g['id'] ?>" data-name="<?= htmlspecialchars($g['group_name_ar']) ?>">✏️</button>
                            <a href="delete_account_group.php?id=<?= $g['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('حذف المجموعة؟')">🗑️</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal الخطوة الأولى: إدخال اسم المجموعة -->
<div class="modal fade" id="step1Modal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title">➕ إنشاء مجموعة حسابات</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-bold">رقم المجموعة</label>
                    <input type="text" id="groupCode" class="form-control" placeholder="اختياري">
                    <small class="text-muted">يمكن تركه فارغاً ليقوم النظام بتوليده تلقائياً</small>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">اسم المجموعة <span class="text-danger">*</span></label>
                    <input type="text" id="groupName" class="form-control" required>
                    <small class="text-muted">هذا الحقل مطلوب. لا يسمح بتركه فارغاً!</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                <button type="button" class="btn btn-primary" id="saveGroupBtn">حفظ</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal الخطوة الثانية: اختيار الحسابات -->
<div class="modal fade" id="step2Modal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title">📋 اختيار الحسابات للمجموعة</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="currentGroupId" value="">
                <div class="tree-container">
                    <div class="mb-2">
                        <button type="button" class="btn btn-sm btn-secondary" id="selectAllBtn">✅ تحديد الكل</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="deselectAllBtn">❌ إلغاء الكل</button>
                    </div>
                    <div id="accountsTreeContainer">
                        <!-- سيتم تحميل الشجرة هنا عبر AJAX -->
                        <div class="text-center p-3">جارٍ تحميل الشجرة...</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">تخطي</button>
                <button type="button" class="btn btn-primary" id="saveAccountsBtn">حفظ الحسابات</button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    // الخطوة الأولى: فتح المودال
    $('#openStep1Btn').click(function() {
        $('#step1Modal').modal('show');
    });

    // حفظ المجموعة (الخطوة الأولى) عبر AJAX
    $('#saveGroupBtn').click(function() {
        let groupCode = $('#groupCode').val();
        let groupName = $('#groupName').val().trim();
        if (!groupName) {
            alert('اسم المجموعة مطلوب');
            return;
        }
        $.ajax({
            url: 'create_group_step1.php',
            type: 'POST',
            data: { group_code: groupCode, group_name_ar: groupName },
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    $('#step1Modal').modal('hide');
                    $('#currentGroupId').val(res.group_id);
                    // تحميل شجرة الحسابات مع تحديد الحسابات المرتبطة (لا توجد)
                    loadAccountsTree(res.group_id);
                    $('#step2Modal').modal('show');
                } else {
                    alert('خطأ: ' + res.error);
                }
            },
            error: function() {
                alert('حدث خطأ في الاتصال');
            }
        });
    });

    // تحميل شجرة الحسابات مع إمكانية اختيارها (للمجموعة الجديدة أو للتعديل)
    function loadAccountsTree(groupId, selectedIds = []) {
        $.ajax({
            url: 'get_accounts_tree_html.php',
            type: 'GET',
            data: { group_id: groupId, selected: JSON.stringify(selectedIds) },
            success: function(html) {
                $('#accountsTreeContainer').html(html);
                attachTreeEvents();
            }
        });
    }

    function attachTreeEvents() {
        $('.toggle-icon').off('click').on('click', function() {
            let nested = $(this).closest('.tree-node').children('.nested');
            if (nested.length) {
                let isHidden = nested.is(':hidden');
                nested.toggle(isHidden);
                $(this).toggleClass('expanded', isHidden);
            }
        });

        $('.account-checkbox').off('change').on('change', function() {
            let isChecked = $(this).is(':checked');
            let currentNode = $(this).closest('.tree-node');

            // عند اختيار أي حساب، يتم اختيار الحساب نفسه وأبنائه فقط
            // ولا يتم اختيار أي حساب أعلى منه
            currentNode.children('.nested').find('.account-checkbox').prop('checked', isChecked);
            $(this).prop('checked', isChecked);
        });
    }

    // تحديد الكل / إلغاء الكل
    $('#selectAllBtn').click(function() {
        $('.account-checkbox').prop('checked', true);
    });
    $('#deselectAllBtn').click(function() {
        $('.account-checkbox').prop('checked', false);
    });

    // حفظ الحسابات المحددة
    $('#saveAccountsBtn').click(function() {
        let groupId = $('#currentGroupId').val();
        let selected = [];
        $('.account-checkbox:checked').each(function() {
            selected.push($(this).val());
        });
        $.ajax({
            url: 'save_group_accounts.php',
            type: 'POST',
            data: { group_id: groupId, account_ids: selected },
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    alert('تم حفظ الحسابات بنجاح');
                    location.reload();
                } else {
                    alert('خطأ: ' + res.error);
                }
            }
        });
    });

    // عند التعديل: جلب المجموعة وفتح الخطوة الثانية مباشرة مع تحديد الحسابات
    $('.edit-group').click(function() {
        let groupId = $(this).data('id');
        let groupName = $(this).data('name');
        $('#currentGroupId').val(groupId);
        // تحميل الشجرة مع الحسابات المحددة مسبقاً
        $.ajax({
            url: 'get_group_members.php',
            type: 'GET',
            data: { id: groupId },
            dataType: 'json',
            success: function(res) {
                let selectedIds = res.account_ids || [];
                loadAccountsTree(groupId, selectedIds);
                $('#step2Modal').modal('show');
            }
        });
    });
});
</script>

<?php include '../../includes/footer.php'; ?>