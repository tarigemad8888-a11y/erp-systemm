<?php
require_once '../../includes/functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['csv_file'])) {
    header('Location: chart_of_accounts.php');
    exit;
}

$file = $_FILES['csv_file']['tmp_name'];
if (!is_uploaded_file($file)) {
    $_SESSION['error'] = 'لم يتم رفع ملف صالح';
    header('Location: chart_of_accounts.php');
    exit;
}

$handle = fopen($file, 'r');
$headers = fgetcsv($handle); // السطر الأول (يمكن تجاهله)

$inserted = 0;
$errors = [];

while (($data = fgetcsv($handle)) !== false) {
    $account_code = trim($data[0] ?? '');
    $account_name_ar = trim($data[1] ?? '');
    $account_name_en = trim($data[2] ?? '');
    $level_no = (int)($data[3] ?? 1);
    $nature = trim($data[4] ?? 'debit');
    $report_type = trim($data[5] ?? 'balance_sheet');
    $account_type = trim($data[6] ?? 'sub');
    
    if (empty($account_code) || empty($account_name_ar)) {
        continue;
    }
    
    // التحقق من عدم التكرار
    $exists = $db->fetchOne("SELECT id FROM " . DB_PREFIX . "chart_of_accounts WHERE account_code = ?", [$account_code]);
    if ($exists) {
        $errors[] = "الكود $account_code موجود مسبقاً - تم تخطيه";
        continue;
    }
    
    try {
        $db->insert('chart_of_accounts', [
            'account_code' => $account_code,
            'account_name_ar' => $account_name_ar,
            'account_name_en' => $account_name_en,
            'level_no' => $level_no,
            'nature' => $nature,
            'report_type' => $report_type,
            'account_type' => $account_type,
            'is_active' => 1,
            'is_postable' => ($level_no >= 4) ? 1 : 0
        ]);
        $inserted++;
    } catch (Exception $e) {
        $errors[] = "خطأ في إدخال $account_code: " . $e->getMessage();
    }
}
fclose($handle);

$_SESSION['success'] = "تم استيراد $inserted حساباً بنجاح";
if (!empty($errors)) {
    $_SESSION['error'] = implode('<br>', array_slice($errors, 0, 10));
}
header('Location: chart_of_accounts.php');
exit;