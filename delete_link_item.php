<?php
require_once '../../includes/functions.php';
requireLogin();

$groupKey = $_GET['group'] ?? '';
$itemKey = $_GET['item'] ?? '';

if (empty($groupKey) || empty($itemKey)) {
    $_SESSION['error'] = 'بيانات غير صالحة لحذف البيان.';
    header('Location: link_accounts.php');
    exit;
}

$prefix = DB_PREFIX;
$tableLinks = $prefix . 'account_links';

// التحقق من وجود البيان قبل الحذف
$exists = $db->fetchOne("SELECT id FROM $tableLinks WHERE group_key = ? AND item_key = ?", [$groupKey, $itemKey]);
if (!$exists) {
    $_SESSION['error'] = 'البيان غير موجود.';
    header('Location: link_accounts.php?group=' . urlencode($groupKey));
    exit;
}

try {
    $db->query("DELETE FROM $tableLinks WHERE group_key = ? AND item_key = ?", [$groupKey, $itemKey]);
    $_SESSION['success'] = 'تم حذف البيان بنجاح.';
} catch (Exception $e) {
    $_SESSION['error'] = 'حدث خطأ أثناء الحذف: ' . $e->getMessage();
}

header('Location: link_accounts.php?group=' . urlencode($groupKey));
exit;
?>