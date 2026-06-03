<?php
require_once '../../includes/functions.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
$groupId = (int)($_GET['group_id'] ?? 0);
$prefix = DB_PREFIX;

if ($id <= 0 || $groupId <= 0) {
    $_SESSION['error'] = 'معرّف غير صالح';
    header('Location: link_accounts.php');
    exit;
}

try {
    $mapped = $db->fetchOne("SELECT id FROM {$prefix}account_group_roles WHERE group_id = ? AND role_id = ?", [$groupId, $id]);
    if (!$mapped) {
        $_SESSION['error'] = 'هذا النوع لا يتبع المجموعة المختارة';
        header('Location: link_accounts.php?group_id=' . $groupId);
        exit;
    }

    $db->query("DELETE FROM {$prefix}account_role_accounts WHERE group_id = ? AND role_id = ?", [$groupId, $id]);
    $db->query("DELETE FROM {$prefix}accounting_paths WHERE group_id = ? AND role_id = ?", [$groupId, $id]);
    $db->query("DELETE FROM {$prefix}account_group_roles WHERE group_id = ? AND role_id = ?", [$groupId, $id]);

    $stillUsed = $db->fetchOne("SELECT COUNT(*) AS cnt FROM {$prefix}account_group_roles WHERE role_id = ?", [$id]);
    if ((int)($stillUsed['cnt'] ?? 0) === 0) {
        $db->query("DELETE FROM {$prefix}account_roles WHERE id = ?", [$id]);
    }

    $_SESSION['success'] = 'تم حذف نوع الحساب الوظيفي من المجموعة المختارة';
} catch (Exception $e) {
    $_SESSION['error'] = 'خطأ: ' . $e->getMessage();
}

header('Location: link_accounts.php?group_id=' . $groupId);
exit;
?>
