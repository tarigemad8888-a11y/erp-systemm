<?php
require_once '../../includes/functions.php';
requireLogin();

$prefix = DB_PREFIX;
function pm_delete_table_exists($db, $table) {
    try { return !empty($db->fetchOne("SHOW TABLES LIKE ?", [$table])); } catch (Exception $e) { return false; }
}
function pm_table_exists($db, $table) {
    $row = $db->fetchOne("SHOW TABLES LIKE ?", [$table]);
    return !empty($row);
}
$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    $_SESSION['error'] = 'طلب غير صحيح';
    header('Location: payment_methods.php');
    exit;
}

try {
    $item = $db->fetchOne("SELECT code FROM {$prefix}accounting_payment_methods WHERE id = ?", [$id]);
    if (!$item) {
        throw new Exception('طريقة الدفع غير موجودة');
    }

    if (pm_table_exists($db, $prefix . 'accounting_paths')) {
        $db->query("DELETE FROM {$prefix}accounting_paths WHERE payment_method = ?", [$item['code']]);
    }
    if (pm_delete_table_exists($db, $prefix . 'accounting_payment_method_groups')) {
        $db->query("DELETE FROM {$prefix}accounting_payment_method_groups WHERE payment_method_id = ?", [$id]);
    }
    $db->query("DELETE FROM {$prefix}accounting_payment_methods WHERE id = ?", [$id]);

    $_SESSION['success'] = 'تم حذف طريقة الدفع بنجاح';
} catch (Exception $e) {
    $_SESSION['error'] = 'لا يمكن حذف طريقة الدفع. الخطأ: ' . $e->getMessage();
}

header('Location: payment_methods.php');
exit;
?>
