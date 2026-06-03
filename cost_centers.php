<?php
require_once '../../includes/functions.php';
requireLogin();

$prefix = DB_PREFIX;

// جلب جميع مراكز التكلفة للشجرة والجدول
$costCenters = $db->fetchAll("SELECT cc.*, b.name_ar AS branch_name 
                              FROM {$prefix}cost_centers cc 
                              LEFT JOIN {$prefix}branches b ON cc.branch_id = b.id 
                              ORDER BY cc.code");

// بناء الهيكل الهرمي للشجرة
$tree = [];
foreach ($costCenters as $cc) {
    $tree[$cc['parent_id']][] = $cc;
}

$branches = $db->fetchAll("SELECT id, name_ar FROM {$prefix}branches ORDER BY name_ar");
$parentCenters = $db->fetchAll("SELECT id, code, name_ar, level FROM {$prefix}cost_centers ORDER BY level, code");

$pageTitle = 'مراكز التكلفة';
include '../../includes/header.php';

$activeTab = $_GET['tab'] ?? 'report';
?>

<style>
    .tree, .tree ul {
        list-style: none;
        padding-right: 20px;
    }
    .tree-node {
        margin: 5px 0;
    }
    .tree-node-content {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 5px 8px;
        border-radius: 6px;
        transition: background 0.2s;
    }
    .tree-node-content:hover {
        background-color: #f0f0f0;
    }
    .toggle-icon {
        cursor: pointer;
        color: #0d6efd;
        width: 20px;
        text-align: center;
        font-weight: bold;
        transition: transform 0.2s;
    }
    .toggle-icon.expanded {
        transform: rotate(90deg);
    }
    .node-code {
        font-family: monospace;
        background: #e9ecef;
        padding: 2px 8px;
        border-radius: 20px;
        font-size: 0.75rem;
    }
    .node-name {
        flex: 1;
    }
    .node-branch {
        font-size: 0.7rem;
        color: #6c757d;
    }
    .node-actions {
        display: flex;
        gap: 5px;
    }
    .btn-xs {
        padding: 2px 6px;
        font-size: 0.7rem;
    }
</style>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>🏢 مراكز التكلفة</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="../account_settings.php">إعدادات الحسابات</a></li>
                <li class="breadcrumb-item active">مراكز التكلفة</li>
            </ol>
        </nav>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $_SESSION['success']; unset($_SESSION['success']); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $_SESSION['error']; unset($_SESSION['error']); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <ul class="nav nav-tabs mb-3">
        <li class="nav-item">
            <a class="nav-link <?= $activeTab == 'report' ? 'active' : '' ?>" href="?tab=report">📋 تقرير</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $activeTab == 'tree' ? 'active' : '' ?>" href="?tab=tree">🌳 شجرة</a>
        </li>
    </ul>

    <div class="mb-3">
        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addCostCenterModal">➕ إضافة مركز تكلفة</button>
    </div>

    <!-- تبويب التقرير (الجدول الموجود) -->
    <?php if ($activeTab == 'report'): ?>
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>الموقع</th>
                            <th>المصطلحات</th>
                            <th>الملاحظة</th>
                            <th>اسم المركز</th>
                            <th>رقم المركز</th>
                            <th>تعديل</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($costCenters) > 0): ?>
                            <?php foreach ($costCenters as $i => $cc): ?>
                            <tr id="row-<?= $cc['id'] ?>">
                                <td><?= $i+1 ?></td>
                                <td><?= htmlspecialchars($cc['location'] ?? '') ?></td>
                                <td><?= htmlspecialchars($cc['terminology'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($cc['notes'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($cc['name_ar']) ?></td>
                                <td><?= htmlspecialchars($cc['code']) ?></td>
                                <td>
                                    <button class="btn btn-sm btn-warning edit-cost-center" 
                                        data-id="<?= $cc['id'] ?>"
                                        data-code="<?= htmlspecialchars($cc['code']) ?>"
                                        data-name-ar="<?= htmlspecialchars($cc['name_ar']) ?>"
                                        data-name-en="<?= htmlspecialchars($cc['name_en']) ?>"
                                        data-branch="<?= $cc['branch_id'] ?>"
                                        data-parent="<?= $cc['parent_id'] ?>"
                                        data-level="<?= $cc['level'] ?>"
                                        data-location="<?= htmlspecialchars($cc['location'] ?? '') ?>"
                                        data-terminology="<?= htmlspecialchars($cc['terminology'] ?? '') ?>"
                                        data-notes="<?= htmlspecialchars($cc['notes'] ?? '') ?>">✏️</button>
                                    <a href="delete_cost_center.php?code=<?= urlencode($cc['code']) ?>" 
                                       class="btn btn-sm btn-danger" 
                                       onclick="return confirm('هل تريد حذف هذا المركز؟')">🗑️</a>
                                 </noscript>
                              </noscript>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="7" class="text-center">لا توجد مراكز تكلفة</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer">الإجمالي: <?= count($costCenters) ?></div>
    </div>
    <?php endif; ?>

    <!-- تبويب الشجرة (الهرمي) -->
    <?php if ($activeTab == 'tree'): ?>
    <div class="card">
        <div class="card-body">
            <div class="mb-2">
                <button class="btn btn-sm btn-outline-secondary" onclick="expandAllTree()">📂 توسيع الكل</button>
                <button class="btn btn-sm btn-outline-secondary" onclick="collapseAllTree()">📁 طي الكل</button>
                <span class="ms-3 text-muted">عرض هيكلي لمراكز التكلفة</span>
            </div>
            <ul class="tree list-unstyled" id="costTree">
                <?php
                // دالة لعرض الشجرة بشكل متكرر
                function renderTree($parent_id, $tree, $db, $prefix) {
                    if (!isset($tree[$parent_id])) return;
                    foreach ($tree[$parent_id] as $node) {
                        $hasChildren = isset($tree[$node['id']]);
                        // الحصول على اسم الفرع
                        $branchName = '';
                        if ($node['branch_id']) {
                            $branch = $db->fetchOne("SELECT name_ar FROM {$prefix}branches WHERE id = ?", [$node['branch_id']]);
                            $branchName = $branch ? ' (' . $branch['name_ar'] . ')' : '';
                        }
                        echo '<li class="tree-node">';
                        echo '<div class="tree-node-content">';
                        if ($hasChildren) {
                            echo '<span class="toggle-icon" onclick="toggleTreeNode(this)">▶</span>';
                        } else {
                            echo '<span style="width:20px;"></span>';
                        }
                        echo '<span class="node-code">' . htmlspecialchars($node['code']) . '</span>';
                        echo '<span class="node-name">' . htmlspecialchars($node['name_ar']) . '</span>';
                        echo '<span class="node-branch">' . htmlspecialchars($branchName) . '</span>';
                        echo '<div class="node-actions">';
                        echo '<button class="btn btn-xs btn-warning edit-cost-center" 
                                data-id="' . $node['id'] . '"
                                data-code="' . htmlspecialchars($node['code']) . '"
                                data-name-ar="' . htmlspecialchars($node['name_ar']) . '"
                                data-name-en="' . htmlspecialchars($node['name_en']) . '"
                                data-branch="' . $node['branch_id'] . '"
                                data-parent="' . $node['parent_id'] . '"
                                data-level="' . $node['level'] . '"
                                data-location="' . htmlspecialchars($node['location'] ?? '') . '"
                                data-terminology="' . htmlspecialchars($node['terminology'] ?? '') . '"
                                data-notes="' . htmlspecialchars($node['notes'] ?? '') . '">✏️</button>';
                        echo '<a href="delete_cost_center.php?code=' . urlencode($node['code']) . '" class="btn btn-xs btn-danger" onclick="return confirm(\'هل تريد حذف هذا المركز؟\')">🗑️</a>';
                        echo '</div>';
                        echo '</div>';
                        if ($hasChildren) {
                            echo '<ul class="nested list-unstyled" style="display:none;">';
                            renderTree($node['id'], $tree, $db, $prefix);
                            echo '</ul>';
                        }
                        echo '</li>';
                    }
                }
                renderTree(null, $tree, $db, $prefix);
                ?>
            </ul>
        </div>
    </div>

    <style>
        /* تحسينات إضافية للشجرة */
        .tree .node-code {
            background: #e9ecef;
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-family: monospace;
        }
        .tree .node-name {
            font-size: 0.9rem;
        }
        .tree .node-branch {
            font-size: 0.7rem;
            color: #6c757d;
        }
        .tree .node-actions {
            opacity: 0.6;
            transition: opacity 0.2s;
        }
        .tree .tree-node-content:hover .node-actions {
            opacity: 1;
        }
        .btn-xs {
            padding: 2px 6px;
            font-size: 0.7rem;
        }
    </style>

    <script>
        function toggleTreeNode(el) {
            const nested = el.closest('.tree-node').querySelector(':scope > .nested');
            if (nested) {
                const isHidden = nested.style.display === 'none';
                nested.style.display = isHidden ? 'block' : 'none';
                el.classList.toggle('expanded', isHidden);
            }
        }
        function expandAllTree() {
            document.querySelectorAll('#costTree .nested').forEach(ul => ul.style.display = 'block');
            document.querySelectorAll('#costTree .toggle-icon').forEach(el => el.classList.add('expanded'));
        }
        function collapseAllTree() {
            document.querySelectorAll('#costTree .nested').forEach(ul => ul.style.display = 'none');
            document.querySelectorAll('#costTree .toggle-icon').forEach(el => el.classList.remove('expanded'));
        }
    </script>
    <?php endif; ?>
</div>

<!-- Modal إضافة / تعديل مركز تكلفة (نفس الكود السابق) -->
<div class="modal fade" id="addCostCenterModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title" id="modalTitle">➕ اضافة مركز تكلفة</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="save_cost_center.php" id="costCenterForm">
                <input type="hidden" name="id" id="cost_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">الفرع</label>
                        <select name="branch_id" id="branch_id" class="form-select">
                            <option value="">- اختر -</option>
                            <?php foreach ($branches as $b): ?>
                                <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['name_ar']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">رقم مركز التكلفة</label>
                        <input type="text" name="code" id="code" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">اسم المركز عربي</label>
                        <input type="text" name="name_ar" id="name_ar" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">اسم المركز إنجليزي</label>
                        <input type="text" name="name_en" id="name_en" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">المستوى</label>
                        <input type="number" name="level" id="level" class="form-control" min="1" max="10" value="1">
                        <small class="text-muted">يحدد تلقائياً إذا اخترت مركزاً رئيسياً</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">المركز الرئيسي</label>
                        <select name="parent_id" id="parent_id" class="form-select">
                            <option value="">-- لا يوجد (أعلى مستوى) --</option>
                            <?php foreach ($parentCenters as $p): ?>
                                <option value="<?= $p['id'] ?>" data-level="<?= $p['level'] ?? 1 ?>"><?= htmlspecialchars($p['code'] . ' - ' . $p['name_ar']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">اختر المركز الأب إن وجد</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">ملاحظة</label>
                        <textarea name="notes" id="notes" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">رجوع</button>
                    <button type="submit" class="btn btn-primary">حفظ</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// تعديل (نفس الكود السابق)
document.querySelectorAll('.edit-cost-center').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('modalTitle').innerText = '✏️ تعديل مركز تكلفة';
        document.getElementById('cost_id').value = this.dataset.id;
        document.getElementById('code').value = this.dataset.code;
        document.getElementById('name_ar').value = this.dataset.nameAr;
        document.getElementById('name_en').value = this.dataset.nameEn || '';
        document.getElementById('branch_id').value = this.dataset.branch || '';
        document.getElementById('parent_id').value = this.dataset.parent || '';
        document.getElementById('level').value = this.dataset.level || 1;
        document.getElementById('notes').value = this.dataset.notes || '';
        new bootstrap.Modal(document.getElementById('addCostCenterModal')).show();
    });
});

// إضافة جديدة
document.querySelector('[data-bs-target="#addCostCenterModal"]').addEventListener('click', function() {
    document.getElementById('modalTitle').innerText = '➕ اضافة مركز تكلفة';
    document.getElementById('costCenterForm').reset();
    document.getElementById('cost_id').value = '';
    document.getElementById('level').value = 1;
    document.getElementById('parent_id').value = '';
});

// حساب المستوى تلقائياً
document.getElementById('parent_id').addEventListener('change', function() {
    let selectedOption = this.options[this.selectedIndex];
    let parentLevel = selectedOption.getAttribute('data-level');
    if (parentLevel && this.value !== '') {
        document.getElementById('level').value = parseInt(parentLevel) + 1;
    } else {
        document.getElementById('level').value = 1;
    }
});
</script>

<?php include '../../includes/footer.php'; ?>