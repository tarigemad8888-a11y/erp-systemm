<?php
require_once '../../includes/functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: link_accounts.php');
    exit;
}

$prefix = DB_PREFIX;
$groupId = (int)($_POST['group_id'] ?? 0);
$roleId = (int)($_POST['role_id'] ?? 0);

if ($groupId <= 0 || $roleId <= 0) {
    $_SESSION['error'] = 'بيانات المسار غير صحيحة';
    header('Location: link_accounts.php');
    exit;
}

$transactionTypes = $_POST['transaction_type'] ?? [];
$paymentMethods = $_POST['payment_method'] ?? [];
$entrySides = $_POST['entry_side'] ?? [];
$sortOrders = $_POST['sort_order'] ?? [];
$activeFlags = $_POST['is_active'] ?? [];

try {
    $db->query("DELETE FROM {$prefix}accounting_paths WHERE group_id = ? AND role_id = ?", [$groupId, $roleId]);

    foreach ($transactionTypes as $i => $transactionType) {
        $transactionType = trim($transactionType);
        $paymentMethod = trim($paymentMethods[$i] ?? '');
        $entrySide = trim($entrySides[$i] ?? '');
        $sortOrder = (int)($sortOrders[$i] ?? ($i + 1));
        $isActive = isset($activeFlags[$i]) ? 1 : 0;

        if ($transactionType === '' || $paymentMethod === '' || !in_array($entrySide, ['debit', 'credit'], true)) {
            continue;
        }

        $db->query("INSERT INTO {$prefix}accounting_paths
            (group_id, role_id, transaction_type, payment_method, entry_side, sort_order, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?)",
            [$groupId, $roleId, $transactionType, $paymentMethod, $entrySide, $sortOrder, $isActive]
        );
    }

    $_SESSION['success'] = 'تم حفظ المسارات بنجاح';
    header('Location: link_accounts.php?group_id=' . $groupId);
    exit;
} catch (Exception $e) {
    $_SESSION['error'] = 'حدث خطأ أثناء حفظ المسارات: ' . $e->getMessage();
    header('Location: manage_account_paths.php?group_id=' . $groupId . '&role_id=' . $roleId);
    exit;
}
