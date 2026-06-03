<?php
require_once '../../includes/functions.php';
requireLogin();

$code = $_GET['code'] ?? '';

if (empty($code)) {
    $_SESSION['error'] = 'رمز المركز غير صالح';
    header('Location: cost_centers.php');
    exit;
}

$prefix = DB_PREFIX;
$table = $prefix . 'cost_centers';

// الحصول على id من الكود
$row = $db->fetchOne("SELECT id FROM $table WHERE code = ?", [$code]);
if (!$row) {
    $_SESSION['error'] = 'مركز التكلفة غير موجود';
    header('Location: cost_centers.php');
    exit;
}

$id = $row['id'];

try {
    // إزالة العلاقة الأبوية للمراكز التابعة
    $db->query("UPDATE $table SET parent_id = NULL WHERE parent_id = ?", [$id]);
    // حذف المركز
    $db->query("DELETE FROM $table WHERE id = ?", [$id]);
    $_SESSION['success'] = 'تم حذف مركز التكلفة بنجاح';
} catch (Exception $e) {
    $_SESSION['error'] = 'حدث خطأ أثناء الحذف: ' . $e->getMessage();
}

header('Location: cost_centers.php');
exit;