<?php
require_once '../../includes/functions.php';
requireLogin();

$id = $_GET['id'] ?? 0;
$acc = $db->fetchOne("SELECT level_no FROM " . DB_PREFIX . "chart_of_accounts WHERE id = ?", [$id]);

header('Content-Type: application/json');
echo json_encode(['level' => $acc['level_no'] ?? 1]);