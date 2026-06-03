<?php
require_once '../../includes/functions.php';
requireLogin();

$parent_id = isset($_GET['parent_id']) ? (int)$_GET['parent_id'] : 0;
$prefix = DB_PREFIX;
$table = $prefix . 'chart_of_accounts';

if ($parent_id == 0) {
    // حساب رئيسي: نقترح الرقم التالي للحسابات الرئيسية (مثل 1,2,3...)
    $maxMain = $db->fetchOne("SELECT MAX(CAST(account_code AS UNSIGNED)) as max_code FROM $table WHERE parent_id IS NULL");
    $suggested = (int)($maxMain['max_code'] ?? 0) + 1;
    echo json_encode(['suggested' => (string)$suggested, 'level' => 1]);
    exit;
}

// جلب الحساب الأب
$parent = $db->fetchOne("SELECT account_code, level_no FROM $table WHERE id = ?", [$parent_id]);
if (!$parent) {
    echo json_encode(['suggested' => '', 'error' => 'الحساب الأب غير موجود']);
    exit;
}

$parentCode = $parent['account_code'];
$level = $parent['level_no'] + 1;

// تحديد طول الرقم المتوقع (حسب المستوى)
// يمكن جعله ديناميكياً: مثلاً المستوى الأول رقم واحد، الثاني رقمين، إلخ.
// لكن الأفضل أن نعتمد على طول رقم الأب + 2
$expectedLength = strlen($parentCode) + 2;

// جلب أكبر رقم حساب تابع لهذا الأب (بحيث يبدأ برقم الأب)
$maxChild = $db->fetchOne("SELECT MAX(account_code) as max_code FROM $table WHERE parent_id = ? AND account_code LIKE ?", [$parent_id, $parentCode . '%']);
if ($maxChild['max_code']) {
    // استخراج الجزء العددي بعد رقم الأب
    $lastNum = (int)substr($maxChild['max_code'], strlen($parentCode));
    $newNum = $lastNum + 1;
    $suggested = $parentCode . str_pad($newNum, 2, '0', STR_PAD_LEFT);
} else {
    $suggested = $parentCode . '01';
}

echo json_encode(['suggested' => $suggested, 'level' => $level]);
?>