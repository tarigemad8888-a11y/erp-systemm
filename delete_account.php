<?php
require_once '../../includes/functions.php';
requireLogin();

$id = $_GET['id'] ?? 0;

if ($id) {
    // التحقق من وجود حسابات فرعية
    $children = $db->fetchOne("SELECT COUNT(*) as cnt FROM " . DB_PREFIX . "chart_of_accounts WHERE parent_id = ?", [$id]);
    if ($children['cnt'] > 0) {
        $_SESSION['error'] = 'لا يمكن حذف الحساب لأنه يحتوي على حسابات فرعية';
    } else {
        $db->delete('chart_of_accounts', 'id = ?', [$id]);
        $_SESSION['success'] = 'تم حذف الحساب بنجاح';
    }
}

header('Location: chart_of_accounts.php');
exit;