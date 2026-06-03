<?php
require_once '../../includes/functions.php';
requireLogin();

$id = $_POST['id'] ?? null;
$code = trim($_POST['code'] ?? '');
$name_ar = trim($_POST['name_ar'] ?? '');
$name_en = trim($_POST['name_en'] ?? '');
$branch_id = $_POST['branch_id'] ?: null;
$parent_id = $_POST['parent_id'] ?: null;
$level = (int)($_POST['level'] ?? 1);
$notes = trim($_POST['notes'] ?? '');

if (empty($code) || empty($name_ar)) {
    $_SESSION['error'] = 'رمز المركز واسم المركز مطلوبان';
    header('Location: cost_centers.php');
    exit;
}

$prefix = DB_PREFIX;
$table = $prefix . 'cost_centers';

// التحقق من عدم تكرار الرمز
if ($id) {
    $existing = $db->fetchOne("SELECT id FROM $table WHERE code = ? AND id != ?", [$code, $id]);
} else {
    $existing = $db->fetchOne("SELECT id FROM $table WHERE code = ?", [$code]);
}

if ($existing) {
    $_SESSION['error'] = 'الرمز موجود بالفعل';
    header('Location: cost_centers.php');
    exit;
}

try {
    if ($id) {
        // تحديث
        $db->query("UPDATE $table SET 
                    code = ?, name_ar = ?, name_en = ?, branch_id = ?, 
                    parent_id = ?, level = ?, notes = ? 
                    WHERE id = ?", 
                    [$code, $name_ar, $name_en, $branch_id, $parent_id, $level, $notes, $id]);
        $_SESSION['success'] = 'تم تحديث مركز التكلفة بنجاح';
    } else {
        // إضافة جديدة
        $db->query("INSERT INTO $table (code, name_ar, name_en, branch_id, parent_id, level, notes) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)",
                    [$code, $name_ar, $name_en, $branch_id, $parent_id, $level, $notes]);
        $_SESSION['success'] = 'تم إضافة مركز التكلفة بنجاح';
    }
} catch (Exception $e) {
    $_SESSION['error'] = 'حدث خطأ: ' . $e->getMessage();
}

header('Location: cost_centers.php');
exit;