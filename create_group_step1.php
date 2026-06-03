<?php
require_once '../../includes/functions.php';
requireLogin();

$group_code = trim($_POST['group_code'] ?? '');
$group_name_ar = trim($_POST['group_name_ar'] ?? '');

if (empty($group_name_ar)) {
    echo json_encode(['success' => false, 'error' => 'اسم المجموعة مطلوب']);
    exit;
}

$prefix = DB_PREFIX;
$table = $prefix . 'account_groups';

try {
    if ($group_code === '') {
        $row = $db->fetchOne("SELECT COALESCE(MAX(CAST(group_code AS UNSIGNED)), 0) + 1 AS next_code FROM $table");
        $group_code = (string)($row['next_code'] ?? 1);
    }

    $db->query("INSERT INTO $table (group_code, group_name_ar) VALUES (?, ?)", [$group_code, $group_name_ar]);
    $newId = $db->getConnection()->lastInsertId();
    echo json_encode(['success' => true, 'group_id' => $newId, 'group_code' => $group_code]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}