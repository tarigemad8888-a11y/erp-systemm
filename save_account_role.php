<?php
require_once '../../includes/functions.php';
requireLogin();

$id = $_POST['id'] ?? null;
$role_code = trim($_POST['role_code'] ?? '');
$role_name_ar = trim($_POST['role_name_ar'] ?? '');
$role_name_en = trim($_POST['role_name_en'] ?? '');
$description = trim($_POST['description'] ?? '');

if (empty($role_code) || empty($role_name_ar)) {
    $_SESSION['error'] = 'الكود والاسم مطلوبان';
    header('Location: account_roles.php');
    exit;
}

$prefix = DB_PREFIX;
$table = $prefix . 'account_roles';

try {
    if ($id) {
        $db->query("UPDATE $table SET role_code=?, role_name_ar=?, role_name_en=?, description=? WHERE id=?", 
                   [$role_code, $role_name_ar, $role_name_en, $description, $id]);
        $_SESSION['success'] = 'تم تحديث النوع بنجاح';
    } else {
        $db->query("INSERT INTO $table (role_code, role_name_ar, role_name_en, description) VALUES (?,?,?,?)",
                   [$role_code, $role_name_ar, $role_name_en, $description]);
        $_SESSION['success'] = 'تم إضافة النوع بنجاح';
    }
} catch (Exception $e) {
    $_SESSION['error'] = 'خطأ: ' . $e->getMessage();
}
header('Location: account_roles.php');
exit;
?>