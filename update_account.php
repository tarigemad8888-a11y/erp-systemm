<?php
require_once '../../includes/functions.php';
requireLogin();

$id = $_POST['id'] ?? 0;
if ($id) {
    $data = [
        'account_code' => $_POST['account_code'],
        'account_name_ar' => $_POST['account_name_ar'],
        'account_name_en' => $_POST['account_name_en'] ?? '',
        'level_no' => $_POST['level_no'] ?? 1,
        'account_type' => $_POST['account_type'] ?? 'sub',
        'nature' => $_POST['nature'] ?? 'debit',
        'report_type' => $_POST['report_type'] ?? 'balance_sheet',
        'is_active' => $_POST['is_active'] ?? 1,
        'notes' => $_POST['notes'] ?? ''
    ];
    
    $db->update('chart_of_accounts', $data, 'id = ?', [$id]);
    
    header('Location: account_detail.php?id=' . $id . '&msg=updated');
} else {
    header('Location: chart_of_accounts.php');
}
exit;