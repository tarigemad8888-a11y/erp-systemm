<?php
require_once '../../includes/functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: operation_settings.php');
    exit;
}

$prefix = DB_PREFIX;
$id = (int)($_POST['id'] ?? 0);
$type = $_POST['type'] ?? '';
$code = trim($_POST['code'] ?? '');
$nameAr = trim($_POST['name_ar'] ?? '');
$nameEn = trim($_POST['name_en'] ?? '');
$description = trim($_POST['description'] ?? '');
$sortOrder = (int)($_POST['sort_order'] ?? 1);
$isActive = (int)($_POST['is_active'] ?? 1);
$groupId = (int)($_POST['group_id'] ?? 0);

if (!in_array($type, ['group','transaction'], true) || $code === '' || $nameAr === '' || ($type === 'transaction' && $groupId <= 0)) {
    $_SESSION['error'] = 'أكمل البيانات المطلوبة';
    header('Location: operation_settings.php');
    exit;
}

try {
    if ($type === 'group') {
        if ($id > 0) {
            $db->query("UPDATE {$prefix}account_groups SET group_code=?, group_name_ar=?, group_name_en=?, description=? WHERE id=?", [$code, $nameAr, $nameEn, $description, $id]);
        } else {
            $db->query("INSERT INTO {$prefix}account_groups (group_code, group_name_ar, group_name_en, description) VALUES (?, ?, ?, ?)", [$code, $nameAr, $nameEn, $description]);
        }
    } else {
        $table = "{$prefix}accounting_transaction_types";
        if ($id > 0) {
            $db->query("UPDATE {$table} SET group_id=?, code=?, name_ar=?, name_en=?, description=?, sort_order=?, is_active=? WHERE id=?", [$groupId, $code, $nameAr, $nameEn, $description, $sortOrder, $isActive, $id]);
        } else {
            $db->query("INSERT INTO {$table} (group_id, code, name_ar, name_en, description, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)", [$groupId, $code, $nameAr, $nameEn, $description, $sortOrder, $isActive]);
        }
    }
    $_SESSION['success'] = 'تم حفظ الخيار بنجاح';
} catch (Exception $e) {
    $_SESSION['error'] = 'خطأ: ' . $e->getMessage();
}

header('Location: operation_settings.php');
exit;
?>
