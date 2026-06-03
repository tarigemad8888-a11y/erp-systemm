<?php
require_once '../../includes/functions.php';
requireLogin();

$groupKey = $_GET['group'] ?? '';
if (!$groupKey) {
    echo json_encode(['error' => 'no_group']);
    exit;
}

$prefix = DB_PREFIX;
$items = $db->fetchAll("SELECT l.*, c.account_number, c.account_name_ar 
                        FROM {$prefix}account_links l
                        LEFT JOIN {$prefix}chart_of_accounts c ON l.account_id = c.id
                        WHERE l.group_key = ?
                        ORDER BY l.sort_order, l.id", [$groupKey]);

$allAccounts = $db->fetchAll("SELECT id, account_number, account_name_ar 
                              FROM {$prefix}chart_of_accounts 
                              WHERE is_active = 1 
                              ORDER BY account_number");

header('Content-Type: application/json');
echo json_encode([
    'items' => $items,
    'accounts' => $allAccounts
]);
?>