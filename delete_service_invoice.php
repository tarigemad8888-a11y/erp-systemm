<?php
require_once '../../includes/functions.php';
requireLogin();

$id = $_GET['id'] ?? 0;
if ($id) {
    $prefix = DB_PREFIX;
    $table = $prefix . 'service_invoices';
    try {
        $db->query("DELETE FROM $table WHERE id = ?", [$id]);
        $_SESSION['success'] = 'تم حذف الفاتورة بنجاح';
    } catch (Exception $e) {
        $_SESSION['error'] = 'حدث خطأ أثناء الحذف: ' . $e->getMessage();
    }
} else {
    $_SESSION['error'] = 'معرّف غير صالح';
}
header('Location: service_invoices.php');
exit;
?>