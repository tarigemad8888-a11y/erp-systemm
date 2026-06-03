<?php
require_once '../../includes/functions.php';
requireLogin();

$groupId = $_GET['group_id'] ?? 0;
$selectedIds = [];
if (isset($_GET['selected'])) {
    $selectedIds = json_decode($_GET['selected'], true) ?: [];
}

$prefix = DB_PREFIX;
$accounts = $db->fetchAll("SELECT * FROM {$prefix}chart_of_accounts ORDER BY account_code");
$tree = [];
foreach ($accounts as $acc) {
    $tree[$acc['parent_id']][] = $acc;
}

function renderCheckboxTree($parent_id, $tree, $selectedIds) {
    if (!isset($tree[$parent_id])) return;
    echo '<ul class="tree list-unstyled" style="padding-right:20px;">';
    foreach ($tree[$parent_id] as $item) {
        $hasChildren = isset($tree[$item['id']]);
        $checked = in_array($item['id'], $selectedIds) ? 'checked' : '';
        echo '<li class="tree-node">';
        echo '<div class="d-flex align-items-center py-1">';
        if ($hasChildren) {
            echo '<span class="toggle-icon" style="cursor:pointer; width:20px;">▶</span>';
        } else {
            echo '<span style="width:20px;"></span>';
        }
        echo '<input type="checkbox" name="account_ids[]" value="' . $item['id'] . '" class="account-checkbox me-2" ' . $checked . '>';
        echo '<span class="account-code-badge ms-2">' . htmlspecialchars($item['account_code']) . '</span>';
        echo '<span class="account-name flex-grow-1">' . htmlspecialchars($item['account_name_ar']) . '</span>';
        echo '<span class="badge bg-secondary ms-1">' . ($item['level_no'] == 1 ? 'رئيسي' : ($item['level_no'] == 2 ? 'تجميعي' : ($item['level_no'] == 3 ? 'فرعي' : ($item['level_no'] == 4 ? 'تفصيلي' : 'تحليلي')))) . '</span>';
        echo '</div>';
        if ($hasChildren) {
            echo '<ul class="nested list-unstyled" style="display:none;">';
            renderCheckboxTree($item['id'], $tree, $selectedIds);
            echo '</ul>';
        }
        echo '</li>';
    }
    echo '</ul>';
}

header('Content-Type: text/html; charset=utf-8');
renderCheckboxTree(null, $tree, $selectedIds);