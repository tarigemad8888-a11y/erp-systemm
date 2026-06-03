<?php
require_once '../../includes/functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: payment_methods.php');
    exit;
}

$prefix = DB_PREFIX;
function pm_table_exists($db, $table) {
    $row = $db->fetchOne("SHOW TABLES LIKE ?", [$table]);
    return !empty($row);
}
$id = (int)($_POST['id'] ?? 0);
$code = trim($_POST['code'] ?? '');
$nameAr = trim($_POST['name_ar'] ?? '');
$nameEn = trim($_POST['name_en'] ?? '');
$description = trim($_POST['description'] ?? '');
$sortOrder = (int)($_POST['sort_order'] ?? 1);
$isActive = (int)($_POST['is_active'] ?? 1);
$groupIds = array_values(array_unique(array_filter(array_map('intval', $_POST['group_ids'] ?? []))));

if ($code === '' || $nameAr === '') {
    $_SESSION['error'] = 'أكمل كود طريقة الدفع والاسم العربي';
    header('Location: payment_methods.php' . ($id > 0 ? '?id=' . $id : ''));
    exit;
}

try {
    $exists = $db->fetchOne(
        "SELECT id FROM {$prefix}accounting_payment_methods WHERE code = ? AND id <> ?",
        [$code, $id]
    );
    if ($exists) {
        throw new Exception('كود طريقة الدفع مستخدم من قبل');
    }

    if ($id > 0) {
        $old = $db->fetchOne("SELECT code FROM {$prefix}accounting_payment_methods WHERE id = ?", [$id]);
        if (!$old) {
            throw new Exception('طريقة الدفع غير موجودة');
        }

        $db->query(
            "UPDATE {$prefix}accounting_payment_methods SET code=?, name_ar=?, name_en=?, description=?, sort_order=?, is_active=? WHERE id=?",
            [$code, $nameAr, $nameEn, $description, $sortOrder, $isActive, $id]
        );

        if ($old['code'] !== $code) {
            if (pm_table_exists($db, $prefix . 'accounting_paths')) {
                $db->query("UPDATE {$prefix}accounting_paths SET payment_method=? WHERE payment_method=?", [$code, $old['code']]);
            }
            if (pm_table_exists($db, $prefix . 'auto_journal_runs')) {
                $db->query("UPDATE {$prefix}auto_journal_runs SET payment_method=? WHERE payment_method=?", [$code, $old['code']]);
            }
        }
    } else {
        $db->query(
            "INSERT INTO {$prefix}accounting_payment_methods (code, name_ar, name_en, description, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?)",
            [$code, $nameAr, $nameEn, $description, $sortOrder, $isActive]
        );
        $id = (int)$db->getConnection()->lastInsertId();
    }

    if (pm_table_exists($db, $prefix . 'accounting_payment_method_groups')) {
        $db->query("DELETE FROM {$prefix}accounting_payment_method_groups WHERE payment_method_id = ?", [$id]);
        foreach ($groupIds as $groupId) {
            if ($groupId > 0) {
                $db->query("INSERT IGNORE INTO {$prefix}accounting_payment_method_groups (payment_method_id, group_id) VALUES (?, ?)", [$id, $groupId]);
            }
        }
    }

    $_SESSION['success'] = 'تم حفظ طريقة الدفع بنجاح';
} catch (Exception $e) {
    $_SESSION['error'] = 'خطأ: ' . $e->getMessage();
}

header('Location: payment_methods.php');
exit;
?>
