<?php
require_once '../../includes/functions.php';
requireLogin();

$prefix = DB_PREFIX;
$type = $_GET['type'] ?? '';
$id = (int)($_GET['id'] ?? 0);

if ($id <= 0 || !in_array($type, ['group','transaction'], true)) {
    $_SESSION['error'] = 'طلب غير صحيح';
    header('Location: operation_settings.php');
    exit;
}

try {
    if ($type === 'group') {
        $db->query("DELETE FROM {$prefix}account_groups WHERE id=?", [$id]);
    } elseif ($type === 'transaction') {
        $item = $db->fetchOne("SELECT code FROM {$prefix}accounting_transaction_types WHERE id=?", [$id]);
        if ($item) {
            $db->query("DELETE FROM {$prefix}accounting_paths WHERE transaction_type=?", [$item['code']]);
        }
        $db->query("DELETE FROM {$prefix}accounting_transaction_types WHERE id=?", [$id]);
    }
    $_SESSION['success'] = 'تم الحذف بنجاح';
} catch (Exception $e) {
    $_SESSION['error'] = 'لا يمكن الحذف لأنه مرتبط ببيانات أخرى. الخطأ: ' . $e->getMessage();
}

header('Location: operation_settings.php');
exit;
?>
