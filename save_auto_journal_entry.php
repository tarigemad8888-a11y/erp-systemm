<?php
require_once '../../includes/accounting_engine.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: auto_journal_entry.php');
    exit;
}

$groupId = (int)($_POST['group_id'] ?? 0);

try {
    $result = ae_create_auto_journal_entry($db, [
        'group_id' => $groupId,
        'transaction_type' => $_POST['transaction_type'] ?? '',
        'payment_method' => $_POST['payment_method'] ?? '',
        'amount' => $_POST['amount'] ?? 0,
        'entry_date' => $_POST['entry_date'] ?? date('Y-m-d'),
        'reference_no' => $_POST['reference_no'] ?? '',
        'description' => $_POST['description'] ?? 'قيد تلقائي'
    ]);

    $_SESSION['success'] = 'تم إنشاء القيد التلقائي رقم ' . $result['entry_no'];
    header('Location: journal_entries.php');
    exit;
} catch (Exception $e) {
    $_SESSION['error'] = 'لم يتم إنشاء القيد: ' . $e->getMessage();
    header('Location: auto_journal_entry.php?group_id=' . $groupId);
    exit;
}
?>
