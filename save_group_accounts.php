<?php
require_once '../../includes/functions.php';
requireLogin();

$group_id = $_POST['group_id'] ?? 0;
$account_ids = $_POST['account_ids'] ?? [];

if (!$group_id) {
    echo json_encode(['success' => false, 'error' => 'معرّف المجموعة غير صالح']);
    exit;
}

$prefix = DB_PREFIX;
$membersTable = $prefix . 'account_group_members';

try {
    // حذف الروابط القديمة
    $db->query("DELETE FROM $membersTable WHERE group_id = ?", [$group_id]);
    // إضافة الروابط الجديدة
    foreach ($account_ids as $aid) {
        $aid = (int)$aid;
        if ($aid > 0) {
            $db->query("INSERT INTO $membersTable (group_id, account_id) VALUES (?, ?)", [$group_id, $aid]);
        }
    }
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}