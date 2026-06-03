<?php
require_once '../../includes/functions.php';
requireLogin();

$group_code = trim($_POST['group_code'] ?? '');
$group_name_ar = trim($_POST['group_name_ar'] ?? '');
$description = trim($_POST['description'] ?? '');
$redirect_from = $_POST['redirect_from'] ?? '';

if (empty($group_code) || empty($group_name_ar)) {
    $_SESSION['error'] = 'كود المجموعة واسم المجموعة مطلوبان';
    header('Location: ' . ($redirect_from == 'link_accounts' ? 'link_accounts.php' : 'account_groups.php'));
    exit;
}

$prefix = DB_PREFIX;
try {
    // إدراج المجموعة الجديدة
    $db->query("INSERT INTO {$prefix}account_groups (group_code, group_name_ar, description) VALUES (?, ?, ?)", 
               [$group_code, $group_name_ar, $description]);
    $newId = $db->getConnection()->lastInsertId();
    
    $_SESSION['success'] = 'تم إضافة المجموعة بنجاح';
    
    if ($redirect_from == 'link_accounts') {
        header('Location: link_accounts.php?group_id=' . $newId);
    } else {
        header('Location: account_groups.php');
    }
} catch (Exception $e) {
    $_SESSION['error'] = 'خطأ: ' . $e->getMessage();
    header('Location: ' . ($redirect_from == 'link_accounts' ? 'link_accounts.php' : 'account_groups.php'));
}
exit;
?>