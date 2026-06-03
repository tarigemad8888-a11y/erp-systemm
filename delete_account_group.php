<?php
require_once '../../includes/functions.php';
requireLogin();

$id = $_GET['id'] ?? 0;
if ($id) {
    $prefix = DB_PREFIX;
    try {
        $db->query("DELETE FROM {$prefix}account_group_members WHERE group_id = ?", [$id]);
        $db->query("DELETE FROM {$prefix}account_groups WHERE id = ?", [$id]);
        $_SESSION['success'] = 'تم حذف المجموعة';
    } catch (Exception $e) {
        $_SESSION['error'] = 'خطأ: ' . $e->getMessage();
    }
} else {
    $_SESSION['error'] = 'معرّف غير صالح';
}
header('Location: account_groups.php');
exit;