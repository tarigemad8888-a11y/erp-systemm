<?php
require_once '../../includes/functions.php';
requireLogin();

$id = (int)($_POST['id'] ?? 0);
$groupId = (int)($_POST['group_id'] ?? 0);
$role_code = strtoupper(trim($_POST['role_code'] ?? ''));
$role_name_ar = trim($_POST['role_name_ar'] ?? '');
$role_name_en = trim($_POST['role_name_en'] ?? '');
$description = trim($_POST['description'] ?? '');
$redirect = $_POST['redirect'] ?? 'link_accounts';

if ($groupId <= 0) {
    $_SESSION['error'] = 'يجب اختيار مجموعة الحسابات أولاً';
    header("Location: {$redirect}.php");
    exit;
}

if ($role_code === '' || $role_name_ar === '') {
    $_SESSION['error'] = 'الكود والاسم العربي مطلوبان';
    header("Location: {$redirect}.php?group_id=" . $groupId);
    exit;
}

$prefix = DB_PREFIX;

try {
    if ($id > 0) {
        $mapped = $db->fetchOne("SELECT id FROM {$prefix}account_group_roles WHERE group_id = ? AND role_id = ?", [$groupId, $id]);
        if (!$mapped) {
            $_SESSION['error'] = 'هذا النوع لا يتبع المجموعة المختارة';
            header("Location: {$redirect}.php?group_id=" . $groupId);
            exit;
        }

        $duplicate = $db->fetchOne("SELECT id FROM {$prefix}account_roles WHERE role_code = ? AND id <> ?", [$role_code, $id]);
        if ($duplicate) {
            $_SESSION['error'] = 'كود نوع الحساب الوظيفي مستخدم مسبقاً';
            header("Location: {$redirect}.php?group_id=" . $groupId);
            exit;
        }

        $db->query("UPDATE {$prefix}account_roles
            SET role_code = ?, role_name_ar = ?, role_name_en = ?, description = ?
            WHERE id = ?", [$role_code, $role_name_ar, $role_name_en, $description, $id]);
        $_SESSION['success'] = 'تم تعديل نوع الحساب الوظيفي داخل المجموعة المختارة';
    } else {
        $existing = $db->fetchOne("SELECT id FROM {$prefix}account_roles WHERE role_code = ?", [$role_code]);
        if ($existing) {
            $roleId = (int)$existing['id'];
            $db->query("UPDATE {$prefix}account_roles
                SET role_name_ar = ?, role_name_en = ?, description = ?
                WHERE id = ?", [$role_name_ar, $role_name_en, $description, $roleId]);
        } else {
            $db->query("INSERT INTO {$prefix}account_roles (role_code, role_name_ar, role_name_en, description)
                VALUES (?, ?, ?, ?)", [$role_code, $role_name_ar, $role_name_en, $description]);
            $roleId = (int)$db->getConnection()->lastInsertId();
        }

        $existsMap = $db->fetchOne("SELECT id FROM {$prefix}account_group_roles WHERE group_id = ? AND role_id = ?", [$groupId, $roleId]);
        if (!$existsMap) {
            $db->query("INSERT INTO {$prefix}account_group_roles (group_id, role_id) VALUES (?, ?)", [$groupId, $roleId]);
        }
        $_SESSION['success'] = 'تم إضافة نوع الحساب الوظيفي داخل المجموعة المختارة';
    }
} catch (Exception $e) {
    $_SESSION['error'] = 'خطأ: ' . $e->getMessage();
}

header("Location: {$redirect}.php?group_id=" . $groupId);
exit;
?>
