<?php
require_once '../../includes/functions.php';
requireLogin();

$position = $_POST['position'] ?? '';
$target_id = $_POST['target_id'] ?? 0;
$parent_id = $_POST['parent_id'] ?? null;

$account_code = trim($_POST['account_code']);
$account_name_ar = trim($_POST['account_name_ar']);
$account_name_en = trim($_POST['account_name_en'] ?? '');
$level_no = (int)($_POST['level_no'] ?? 1);
$account_type = $_POST['account_type'] ?? 'sub';
$nature = $_POST['nature'] ?? 'debit';
$report_type = $_POST['report_type'] ?? 'balance_sheet';
$notes = trim($_POST['notes'] ?? '');

if (empty($account_code) || empty($account_name_ar)) {
    $_SESSION['error'] = 'رقم الحساب والاسم مطلوبان.';
    header('Location: chart_of_accounts.php');
    exit;
}

$prefix = DB_PREFIX;
$table = $prefix . 'chart_of_accounts';

// التحقق من عدم تكرار الكود
$exists = $db->fetchOne("SELECT id FROM $table WHERE account_code = ?", [$account_code]);
if ($exists) {
    $_SESSION['error'] = 'رقم الحساب موجود بالفعل.';
    header('Location: chart_of_accounts.php');
    exit;
}

try {
    if ($position == 'root') {
        // إضافة حساب رئيسي (بدون أب)
        $db->insert('chart_of_accounts', [
            'account_code' => $account_code,
            'account_name_ar' => $account_name_ar,
            'account_name_en' => $account_name_en,
            'level_no' => 1,
            'account_type' => 'main',
            'nature' => $nature,
            'report_type' => $report_type,
            'is_active' => 1,
            'is_postable' => 0,
            'notes' => $notes
        ]);
        $_SESSION['success'] = 'تم إضافة الحساب الرئيسي بنجاح.';
    } 
    else {
        // تحديد الحساب الأب النهائي
        $finalParentId = null;
        if ($position == 'child') {
            $finalParentId = $target_id;
        } 
        else {
            // before / after: نحتاج إلى إدراج الحساب في نفس مستوى الحساب المستهدف، أي نفس parent_id
            $targetAccount = $db->fetchOne("SELECT parent_id FROM $table WHERE id = ?", [$target_id]);
            $finalParentId = $targetAccount['parent_id'];
            if ($finalParentId == 0) $finalParentId = null;
        }
        
        // مستوى الحساب: إذا كان هناك أب، فمستوى الحساب = مستوى الأب + 1
        if ($finalParentId) {
            $parentAcc = $db->fetchOne("SELECT level_no FROM $table WHERE id = ?", [$finalParentId]);
            $level_no = ($parentAcc['level_no'] ?? 0) + 1;
        } else {
            $level_no = 1;
        }
        
        // إدراج الحساب
        $db->insert('chart_of_accounts', [
            'account_code' => $account_code,
            'account_name_ar' => $account_name_ar,
            'account_name_en' => $account_name_en,
            'parent_id' => $finalParentId,
            'level_no' => $level_no,
            'account_type' => $account_type,
            'nature' => $nature,
            'report_type' => $report_type,
            'is_active' => 1,
            'is_postable' => ($level_no >= 4) ? 1 : 0,
            'notes' => $notes
        ]);
        
        // إذا كان الموضع before/after، نحتاج إلى إعادة ترتيب الأكواد (اختياري لكن مفيد)
        // نستطيع بعد الإدراج أن نعيد ترتيب الأكواد حسب الموضع المطلوب (معقد، لكن يمكن تجاهله مؤقتاً)
        
        $_SESSION['success'] = 'تم إضافة الحساب بنجاح.';
    }
} catch (Exception $e) {
    $_SESSION['error'] = 'حدث خطأ: ' . $e->getMessage();
}

header('Location: chart_of_accounts.php');
exit;
?>