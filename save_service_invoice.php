<?php
require_once '../../includes/functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: service_invoices.php');
    exit;
}

$action = $_POST['action'] ?? '';
$prefix = DB_PREFIX;
$table = $prefix . 'service_invoices';

$branch_id = $_POST['branch_id'] ?: null;
$invoice_number = trim($_POST['invoice_number']);
$account_id = $_POST['account_id'] ?: null;
$invoice_account_id = $_POST['invoice_account_id'] ?: null;
$meter_number = trim($_POST['meter_number'] ?? '');
$cost_center_id = $_POST['cost_center_id'] ?: null;
$status = $_POST['status'] ?? 'نشط';
$stop_reason = ($status == 'موقوف') ? trim($_POST['stop_reason'] ?? '') : null;
$stop_date = ($status == 'موقوف') ? ($_POST['stop_date'] ?? null) : null;
$description = trim($_POST['description'] ?? '');
$notes = trim($_POST['notes'] ?? '');

if (empty($invoice_number)) {
    $_SESSION['error'] = 'رقم الفاتورة مطلوب';
    header('Location: service_invoices.php');
    exit;
}

try {
    if ($action == 'add') {
        $sql = "INSERT INTO $table (branch_id, invoice_number, account_id, invoice_account_id, meter_number, cost_center_id, status, stop_reason, stop_date, description, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $db->query($sql, [$branch_id, $invoice_number, $account_id, $invoice_account_id, $meter_number, $cost_center_id, $status, $stop_reason, $stop_date, $description, $notes]);
        $_SESSION['success'] = 'تم إضافة الفاتورة بنجاح';
    } elseif ($action == 'edit') {
        $id = $_POST['id'] ?? 0;
        if (!$id) throw new Exception('معرف غير صالح');
        $sql = "UPDATE $table SET branch_id=?, invoice_number=?, account_id=?, invoice_account_id=?, meter_number=?, cost_center_id=?, status=?, stop_reason=?, stop_date=?, description=?, notes=? WHERE id=?";
        $db->query($sql, [$branch_id, $invoice_number, $account_id, $invoice_account_id, $meter_number, $cost_center_id, $status, $stop_reason, $stop_date, $description, $notes, $id]);
        $_SESSION['success'] = 'تم تحديث الفاتورة بنجاح';
    } else {
        throw new Exception('إجراء غير معروف');
    }
} catch (Exception $e) {
    $_SESSION['error'] = 'حدث خطأ: ' . $e->getMessage();
}

header('Location: service_invoices.php');
exit;
?>