<?php
require_once '../../includes/functions.php';
requireLogin();
$prefix = DB_PREFIX;
$accounts = $db->fetchAll("SELECT id,parent_id,account_code,account_name_ar,account_type,nature,is_postable FROM {$prefix}chart_of_accounts WHERE is_active=1 ORDER BY account_code");
$children = [];
foreach ($accounts as $a) { $children[$a['parent_id'] ?? 0][] = $a; }
function renderAccountTree($parentId, $children) {
    if (empty($children[$parentId])) return;
    echo '<ul class="list-group list-group-flush ms-3">';
    foreach ($children[$parentId] as $a) {
        echo '<li class="list-group-item">';
        echo '<div class="d-flex justify-content-between">';
        echo '<span><strong>'.htmlspecialchars($a['account_code']).'</strong> - '.htmlspecialchars($a['account_name_ar']).'</span>';
        echo '<span><span class="badge bg-secondary">'.htmlspecialchars($a['account_type']).'</span> <span class="badge '.($a['nature']=='debit'?'bg-success':'bg-warning').'">'.($a['nature']=='debit'?'مدين':'دائن').'</span></span>';
        echo '</div>';
        renderAccountTree($a['id'], $children);
        echo '</li>';
    }
    echo '</ul>';
}
$pageTitle = 'شجرة الدليل المحاسبي';
include '../../includes/header.php';
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between mb-3">
        <h4>شجرة الدليل المحاسبي</h4>
        <a class="btn btn-secondary" href="chart_of_accounts.php">رجوع للدليل</a>
    </div>
    <div class="card"><div class="card-body"><?php renderAccountTree(0, $children); ?></div></div>
</div>
<?php include '../../includes/footer.php'; ?>
