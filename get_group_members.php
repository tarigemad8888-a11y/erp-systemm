<?php
require_once '../../includes/functions.php';
requireLogin();

$id = $_GET['id'] ?? 0;
$account_ids = [];
if ($id) {
    $prefix = DB_PREFIX;
    $rows = $db->fetchAll("SELECT account_id FROM {$prefix}account_group_members WHERE group_id = ?", [$id]);
    $account_ids = array_column($rows, 'account_id');
}
header('Content-Type: application/json');
echo json_encode(['account_ids' => $account_ids]);