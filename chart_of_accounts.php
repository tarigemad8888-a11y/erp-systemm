<?php
require_once '../../includes/functions.php';
requireLogin();

$prefix = DB_PREFIX;
$table = $prefix . 'chart_of_accounts';

// جلب جميع الحسابات المرتبطة (للأيقونة)
$linkedAccounts = $db->fetchAll("SELECT DISTINCT account_id FROM {$prefix}account_role_accounts");
$linkedIds = array_column($linkedAccounts, 'account_id');

// جلب جميع الحسابات
$allAccounts = $db->fetchAll("SELECT * FROM $table ORDER BY account_code");

$natureFilter = $_GET['nature'] ?? '';
if ($natureFilter == 'debit') {
    $accounts = array_filter($allAccounts, function($acc) { return $acc['nature'] == 'debit'; });
} elseif ($natureFilter == 'credit') {
    $accounts = array_filter($allAccounts, function($acc) { return $acc['nature'] == 'credit'; });
} else {
    $accounts = $allAccounts;
}

$tree = [];
foreach ($accounts as $acc) {
    $tree[$acc['parent_id']][] = $acc;
}

$pageTitle = getPageTitle();
include '../../includes/header.php';
?>

<style>
    .tree, .tree ul { padding-right: 20px; list-style: none; }
    .tree-node { margin: 5px 0; position: relative; }
    .tree-node-content { display: flex; align-items: center; flex-wrap: wrap; gap: 5px; background: #fff; padding: 6px 12px; border-radius: 8px; border: 1px solid #e9ecef; transition: all 0.2s; }
    .tree-node-content:hover { background: #f8f9fa; border-color: #dee2e6; }
    .toggle-icon { cursor: pointer; color: #0d6efd; display: inline-block; width: 20px; text-align: center; }
    .toggle-icon.expanded { transform: rotate(90deg); }
    .account-code-badge { background: #e9ecef; padding: 2px 10px; border-radius: 20px; font-size: 0.7rem; font-family: monospace; }
    .account-name { font-size: 0.9rem; flex-grow: 1; }
    .nature-badge { font-size: 0.7rem; padding: 2px 8px; border-radius: 20px; margin: 0 5px; }
    .nature-debit { background-color: #28a745; color: white; }
    .nature-credit { background-color: #dc3545; color: white; }
    .linked-icon { color: #0d6efd; margin-right: 5px; }
    .btn-add-xs { padding: 2px 6px; font-size: 0.7rem; margin: 0 2px; }
    .filter-bar { margin-bottom: 15px; }
    .action-buttons { display: flex; gap: 5px; margin-right: 10px; }
</style>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>📋 الدليل المحاسبي</h4>
        <div class="btn-group">
            <button class="btn btn-outline-secondary active">📋 الدليل المحاسبي</button>
            <a href="chart_of_accounts_report.php" class="btn btn-outline-secondary">📄 تقرير الدليل المحاسبي</a>
        </div>
    </div>

    <?php if (isset($_GET['msg']) && $_GET['msg'] == 'links_saved'): ?>
        <div class="alert alert-success alert-dismissible fade show">✅ تم حفظ الروابط بنجاح. الحسابات المرتبطة تظهر مع أيقونة 🔗<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="filter-bar">
        <span class="me-2">تصفية حسب طبيعة الحساب:</span>
        <a href="?nature=" class="btn btn-sm btn-outline-secondary <?= $natureFilter==''?'active':'' ?>">الكل</a>
        <a href="?nature=debit" class="btn btn-sm btn-outline-success <?= $natureFilter=='debit'?'active':'' ?>">مدين فقط</a>
        <a href="?nature=credit" class="btn btn-sm btn-outline-danger <?= $natureFilter=='credit'?'active':'' ?>">دائن فقط</a>
    </div>

    <div class="mb-3">
        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addRootAccountModal">➕ إضافة حساب رئيسي</button>
        <button class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#uploadModal">📂 رفع ملف</button>
        <button class="btn btn-outline-secondary" onclick="expandAll()">📂 إظهار الكل</button>
        <button class="btn btn-outline-secondary" onclick="collapseAll()">📁 طي الكل</button>
    </div>

    <div class="card">
        <div class="card-body">
            <ul class="tree list-unstyled" id="accountsTree">
                <?php
                function renderTree($parent_id, $tree, $linkedIds, $allAccountsFlat = []) {
                    if (!isset($tree[$parent_id])) return;
                    foreach ($tree[$parent_id] as $index => $item) {
                        $hasChildren = isset($tree[$item['id']]);
                        $natureClass = ($item['nature'] == 'debit') ? 'nature-debit' : 'nature-credit';
                        $natureText = ($item['nature'] == 'debit') ? 'مدين' : 'دائن';
                        $isLinked = in_array($item['id'], $linkedIds);
                        $linkIcon = $isLinked ? ' <span class="linked-icon" title="مرتبط بدور وظيفي">🔗</span>' : '';
                        
                        // الحصول على الحساب السابق والتالي (في نفس المستوى)
                        $prevAccount = $tree[$parent_id][$index - 1] ?? null;
                        $nextAccount = $tree[$parent_id][$index + 1] ?? null;
                        $prevId = $prevAccount ? $prevAccount['id'] : 0;
                        $nextId = $nextAccount ? $nextAccount['id'] : 0;
                        
                        echo '<li class="tree-node">';
                        echo '<div class="tree-node-content">';
                        if ($hasChildren) {
                            echo '<span class="toggle-icon" onclick="toggleNode(this)">▶</span>';
                        } else {
                            echo '<span style="width:20px;"></span>';
                        }
                        echo '<span class="account-code-badge">' . htmlspecialchars($item['account_code']) . '</span>';
                        echo '<span class="account-name">' . htmlspecialchars($item['account_name_ar']) . $linkIcon . '</span>';
                        echo '<span class="nature-badge ' . $natureClass . '">' . $natureText . '</span>';
                        
                        // أزرار الإضافة
                        echo '<div class="action-buttons">';
                        if ($prevId) {
                            echo '<button class="btn btn-xs btn-outline-primary btn-add-xs add-before" data-id="' . $prevId . '" data-parent-id="' . $item['parent_id'] . '">➕ قبله</button>';
                        }
                        echo '<button class="btn btn-xs btn-outline-success btn-add-xs add-child" data-id="' . $item['id'] . '">➕ كابن</button>';
                        if ($nextId) {
                            echo '<button class="btn btn-xs btn-outline-primary btn-add-xs add-after" data-id="' . $nextId . '" data-parent-id="' . $item['parent_id'] . '">➕ بعده</button>';
                        }
                        echo '<a href="account_detail.php?id=' . $item['id'] . '" class="btn btn-xs btn-outline-info btn-add-xs" title="تفاصيل">🔍</a>';
                        echo '</div>';
                        
                        echo '</div>';
                        if ($hasChildren) {
                            echo '<ul class="nested list-unstyled" style="display:none;">';
                            renderTree($item['id'], $tree, $linkedIds);
                            echo '</ul>';
                        }
                        echo '</li>';
                    }
                }
                renderTree(null, $tree, $linkedIds);
                ?>
            </ul>
        </div>
    </div>
</div>

<!-- مودال إضافة حساب سريع (للقبله/بعده/كابن) -->
<div class="modal fade" id="quickAddModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title" id="quickModalTitle">➕ إضافة حساب جديد</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="save_account.php" id="quickAddForm">
                <input type="hidden" name="position" id="position" value="">
                <input type="hidden" name="target_id" id="target_id" value="">
                <input type="hidden" name="parent_id" id="parent_id_hidden" value="">
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">رقم الحساب</label>
                            <input type="text" name="account_code" id="account_code" class="form-control" required>
                            <small class="text-muted" id="code_suggestion"></small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">اسم الحساب (عربي)</label>
                            <input type="text" name="account_name_ar" class="form-control" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">اسم الحساب (إنجليزي)</label>
                            <input type="text" name="account_name_en" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">المستوى</label>
                            <input type="number" name="level_no" id="level_no" class="form-control" readonly>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">طبيعة الحساب</label>
                            <select name="nature" class="form-select">
                                <option value="debit">مدين</option>
                                <option value="credit">دائن</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">نوع التقرير</label>
                            <select name="report_type" class="form-select">
                                <option value="balance_sheet">ميزانية عمومية</option>
                                <option value="profit_loss">قائمة الدخل</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">نوع الحساب</label>
                            <select name="account_type" class="form-select">
                                <option value="main">رئيسي</option>
                                <option value="group">تجميعي</option>
                                <option value="sub">فرعي</option>
                                <option value="detail">تفصيلي</option>
                                <option value="analytical">تحليلي</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">ملاحظات</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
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

<!-- مودال إضافة حساب رئيسي (بدون أب) -->
<div class="modal fade" id="addRootAccountModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-light"><h5 class="modal-title">➕ إضافة حساب رئيسي</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST" action="save_account.php">
                <input type="hidden" name="position" value="root">
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-6"><label>رقم الحساب</label><input type="text" name="account_code" class="form-control" required></div>
                        <div class="col-md-6"><label>اسم الحساب (عربي)</label><input type="text" name="account_name_ar" class="form-control" required></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6"><label>اسم الحساب (إنجليزي)</label><input type="text" name="account_name_en" class="form-control"></div>
                        <div class="col-md-6"><label>المستوى</label><input type="number" name="level_no" class="form-control" value="1" readonly></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4"><label>طبيعة الحساب</label><select name="nature" class="form-select"><option value="debit">مدين</option><option value="credit">دائن</option></select></div>
                        <div class="col-md-4"><label>نوع التقرير</label><select name="report_type" class="form-select"><option value="balance_sheet">ميزانية</option><option value="profit_loss">قائمة دخل</option></select></div>
                        <div class="col-md-4"><label>نوع الحساب</label><select name="account_type" class="form-select"><option value="main">رئيسي</option></select></div>
                    </div>
                    <div class="mb-3"><label>ملاحظات</label><textarea name="notes" class="form-control" rows="2"></textarea></div>
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-primary">حفظ</button><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button></div>
            </form>
        </div>
    </div>
</div>

<!-- مودال رفع ملف CSV -->
<div class="modal fade" id="uploadModal" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content"><div class="modal-header bg-light"><h5 class="modal-title">رفع ملف حسابات CSV</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><form method="POST" action="import_accounts.php" enctype="multipart/form-data"><input type="file" name="csv_file" class="form-control mb-2" accept=".csv" required><button type="submit" class="btn btn-success w-100">رفع واستيراد</button></form></div></div></div>
</div>

<script>
function toggleNode(el) {
    const nested = el.closest('.tree-node').querySelector(':scope > ul.nested');
    if (nested) {
        const isHidden = nested.style.display === 'none';
        nested.style.display = isHidden ? 'block' : 'none';
        el.classList.toggle('expanded', isHidden);
    }
}
function expandAll() {
    document.querySelectorAll('.nested').forEach(ul => ul.style.display = 'block');
    document.querySelectorAll('.toggle-icon').forEach(el => el.classList.add('expanded'));
}
function collapseAll() {
    document.querySelectorAll('.nested').forEach(ul => ul.style.display = 'none');
    document.querySelectorAll('.toggle-icon').forEach(el => el.classList.remove('expanded'));
}

// فتح المودال السريع مع تعيين البيانات
document.querySelectorAll('.add-child').forEach(btn => {
    btn.addEventListener('click', function() {
        let parentId = this.dataset.id;
        document.getElementById('position').value = 'child';
        document.getElementById('target_id').value = parentId;
        document.getElementById('parent_id_hidden').value = parentId;
        document.getElementById('quickModalTitle').innerText = '➕ إضافة حساب كابن';
        // جلب مستوى الأب واقتراح رقم الحساب
        fetch('get_account_level.php?id=' + parentId)
            .then(r => r.json())
            .then(data => {
                if (data.level) {
                    document.getElementById('level_no').value = parseInt(data.level) + 1;
                }
            });
        fetch('get_next_account_code.php?parent_id=' + parentId)
            .then(r => r.json())
            .then(data => {
                if (data.next_code) {
                    document.getElementById('account_code').value = data.next_code;
                    document.getElementById('code_suggestion').innerHTML = '✅ رقم مقترح: ' + data.next_code;
                }
            });
        new bootstrap.Modal(document.getElementById('quickAddModal')).show();
    });
});

document.querySelectorAll('.add-before').forEach(btn => {
    btn.addEventListener('click', function() {
        let targetId = this.dataset.id;
        let parentId = this.dataset.parentId;
        document.getElementById('position').value = 'before';
        document.getElementById('target_id').value = targetId;
        document.getElementById('parent_id_hidden').value = parentId;
        document.getElementById('quickModalTitle').innerText = '➕ إضافة حساب قبل الحساب المحدد';
        fetch('get_account_level.php?id=' + parentId)
            .then(r => r.json())
            .then(data => {
                if (data.level) {
                    document.getElementById('level_no').value = parseInt(data.level) + 1;
                }
            });
        fetch('get_next_account_code.php?parent_id=' + parentId)
            .then(r => r.json())
            .then(data => {
                if (data.next_code) {
                    document.getElementById('account_code').value = data.next_code;
                    document.getElementById('code_suggestion').innerHTML = '✅ رقم مقترح: ' + data.next_code;
                }
            });
        new bootstrap.Modal(document.getElementById('quickAddModal')).show();
    });
});

document.querySelectorAll('.add-after').forEach(btn => {
    btn.addEventListener('click', function() {
        let targetId = this.dataset.id;
        let parentId = this.dataset.parentId;
        document.getElementById('position').value = 'after';
        document.getElementById('target_id').value = targetId;
        document.getElementById('parent_id_hidden').value = parentId;
        document.getElementById('quickModalTitle').innerText = '➕ إضافة حساب بعد الحساب المحدد';
        fetch('get_account_level.php?id=' + parentId)
            .then(r => r.json())
            .then(data => {
                if (data.level) {
                    document.getElementById('level_no').value = parseInt(data.level) + 1;
                }
            });
        fetch('get_next_account_code.php?parent_id=' + parentId)
            .then(r => r.json())
            .then(data => {
                if (data.next_code) {
                    document.getElementById('account_code').value = data.next_code;
                    document.getElementById('code_suggestion').innerHTML = '✅ رقم مقترح: ' + data.next_code;
                }
            });
        new bootstrap.Modal(document.getElementById('quickAddModal')).show();
    });
});

// تنظيف المودال عند الإغلاق
document.getElementById('quickAddModal').addEventListener('hidden.bs.modal', function() {
    document.getElementById('quickAddForm').reset();
    document.getElementById('code_suggestion').innerHTML = '';
});
</script>

<?php include '../../includes/footer.php'; ?>