<?php
require_once '../../includes/functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: accounting_paths.php');
    exit;
}

$prefix = DB_PREFIX;
$id = (int)($_POST['id'] ?? 0);
$groupId = (int)($_POST['group_id'] ?? 0);
$roleId = (int)($_POST['role_id'] ?? 0);
$transactionType = trim($_POST['transaction_type'] ?? '');
$paymentMethod = trim($_POST['payment_method'] ?? '');
$entrySide = $_POST['entry_side'] ?? '';
$amountPercent = (float)($_POST['amount_percent'] ?? 100);
$sortOrder = (int)($_POST['sort_order'] ?? 1);
$isActive = isset($_POST['is_active']) ? 1 : 0;
$notes = trim($_POST['notes'] ?? '');

if ($groupId <= 0 || $roleId <= 0 || $transactionType === '' || $paymentMethod === '' || !in_array($entrySide, ['debit','credit'], true)) {
    $_SESSION['error'] = 'بيانات المسار غير مكتملة';
    header('Location: accounting_paths.php?group_id=' . $groupId);
    exit;
}

if ($amountPercent <= 0 || $amountPercent > 100) {
    $_SESSION['error'] = 'نسبة المسار يجب أن تكون أكبر من صفر ولا تتجاوز 100';
    header('Location: accounting_paths.php?group_id=' . $groupId);
    exit;
}

$roleBelongs = $db->fetchOne("SELECT id FROM {$prefix}account_group_roles WHERE group_id = ? AND role_id = ?", [$groupId, $roleId]);
if (!$roleBelongs) {
    $_SESSION['error'] = 'نوع الحساب الوظيفي لا يتبع مجموعة الحسابات المختارة';
    header('Location: accounting_paths.php?group_id=' . $groupId);
    exit;
}

$transactionBelongs = $db->fetchOne("SELECT id FROM {$prefix}accounting_transaction_types WHERE code = ? AND group_id = ? AND is_active = 1", [$transactionType, $groupId]);
if (!$transactionBelongs) {
    $_SESSION['error'] = 'نوع العملية لا يتبع مجموعة الحسابات المختارة';
    header('Location: accounting_paths.php?group_id=' . $groupId);
    exit;
}

$paymentRow = $db->fetchOne("SELECT id, code FROM {$prefix}accounting_payment_methods WHERE code = ? AND is_active = 1", [$paymentMethod]);
if (!$paymentRow) {
    $_SESSION['error'] = 'طريقة الدفع غير موجودة أو غير مفعلة';
    header('Location: accounting_paths.php?group_id=' . $groupId);
    exit;
}
$paymentMethodId = (int)$paymentRow['id'];
$paymentBelongs = $db->fetchOne("SELECT pm.id
    FROM {$prefix}accounting_payment_methods pm
    WHERE pm.id = ?
      AND (
        EXISTS (SELECT 1 FROM {$prefix}accounting_payment_method_groups pmg WHERE pmg.payment_method_id = pm.id AND pmg.group_id = ?)
        OR NOT EXISTS (SELECT 1 FROM {$prefix}accounting_payment_method_groups x WHERE x.payment_method_id = pm.id)
      )", [$paymentMethodId, $groupId]);
if (!$paymentBelongs) {
    $_SESSION['error'] = 'طريقة الدفع غير مرتبطة بمجموعة الحسابات المختارة';
    header('Location: accounting_paths.php?group_id=' . $groupId);
    exit;
}

try {
    if ($id > 0) {
        $db->query("UPDATE {$prefix}accounting_paths
            SET group_id = ?, transaction_type = ?, payment_method = ?, payment_method_id = ?, role_id = ?, entry_side = ?, amount_percent = ?, sort_order = ?, is_active = ?, notes = ?
            WHERE id = ?", [$groupId, $transactionType, $paymentMethod, $paymentMethodId, $roleId, $entrySide, $amountPercent, $sortOrder, $isActive, $notes, $id]);
        $_SESSION['success'] = 'تم تعديل المسار المحاسبي';
    } else {
        $exists = $db->fetchOne("SELECT id FROM {$prefix}accounting_paths
            WHERE group_id = ? AND transaction_type = ? AND payment_method_id = ? AND role_id = ?", [$groupId, $transactionType, $paymentMethodId, $roleId]);
        if ($exists) {
            $db->query("UPDATE {$prefix}accounting_paths
                SET payment_method = ?, entry_side = ?, amount_percent = ?, sort_order = ?, is_active = ?, notes = ?
                WHERE id = ?", [$paymentMethod, $entrySide, $amountPercent, $sortOrder, $isActive, $notes, $exists['id']]);
        } else {
            $db->query("INSERT INTO {$prefix}accounting_paths
                (group_id, transaction_type, payment_method, payment_method_id, role_id, entry_side, amount_percent, sort_order, is_active, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", [$groupId, $transactionType, $paymentMethod, $paymentMethodId, $roleId, $entrySide, $amountPercent, $sortOrder, $isActive, $notes]);
        }
        $_SESSION['success'] = 'تم حفظ المسار المحاسبي';
    }
} catch (Exception $e) {
    $_SESSION['error'] = 'خطأ: ' . $e->getMessage();
}

header('Location: accounting_paths.php?group_id=' . $groupId);
exit;
?>
