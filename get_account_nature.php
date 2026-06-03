<?php
require_once '../../includes/functions.php';
requireLogin();

$account_id = isset($_GET['account_id']) ? (int)$_GET['account_id'] : 0;
if ($account_id <= 0) {
    echo json_encode(['nature' => '']);
    exit;
}

$prefix = DB_PREFIX;
$account = $db->fetchOne("SELECT nature FROM {$prefix}chart_of_accounts WHERE id = ?", [$account_id]);
echo json_encode(['nature' => $account['nature'] ?? '']);
exit;