<?php
require_once '../../includes/functions.php';
requireLogin();

$parent_id = isset($_GET['parent_id']) ? (int)$_GET['parent_id'] : 0;
$prefix = DB_PREFIX;
$table = $prefix . 'chart_of_accounts';

if ($parent_id == 0) {
    // حساب رئيسي (أعلى مستوى)
    // نبحث عن أكبر رقم حساب بين الحسابات الرئيسية (level_no = 1)
    $maxCode = $db->fetchOne("SELECT MAX(account_code) as max_code FROM $table WHERE level_no = 1 AND is_active = 1");
    $maxCode = $maxCode['max_code'] ?? '0';
    // نزيد الرقم بمقدار 1
    $nextCode = (int)$maxCode + 1;
    echo json_encode(['next_code' => (string)$nextCode]);
    exit;
}

// الحصول على معلومات الحساب الأب
$parent = $db->fetchOne("SELECT account_code, level_no FROM $table WHERE id = ?", [$parent_id]);
if (!$parent) {
    echo json_encode(['error' => 'الحساب الأب غير موجود']);
    exit;
}

$parentCode = $parent['account_code'];
$parentLevel = $parent['level_no'];

// مستوى الحساب الابن = مستوى الأب + 1
$childLevel = $parentLevel + 1;

// طول رقم الحساب الابن = طول رقم الأب + 2 (كل مستوى يضيف رقمين)
$expectedLength = strlen($parentCode) + 2;

// البحث عن جميع الحسابات الأبناء لهذا الأب
$children = $db->fetchAll("SELECT account_code FROM $table WHERE parent_id = ? AND LENGTH(account_code) = ?", [$parent_id, $expectedLength]);

// استخراج الأجزاء الرقمية من الأكواد واستخراج أقصى رقم تسلسلي
$maxSeq = 0;
foreach ($children as $child) {
    $code = $child['account_code'];
    // الجزء الإضافي هو آخر رقمين (أو يمكن أن يكون أكثر إذا كان الترقيم متغيراً، لكن نفترض رقمين)
    $suffix = substr($code, -2);
    if (is_numeric($suffix)) {
        $maxSeq = max($maxSeq, (int)$suffix);
    }
}

$nextSeq = $maxSeq + 1;
// تنسيق الرقم التسلسلي إلى رقمين (01, 02, ... 99)
$nextSeqFormatted = str_pad($nextSeq, 2, '0', STR_PAD_LEFT);
$nextCode = $parentCode . $nextSeqFormatted;

echo json_encode(['next_code' => $nextCode]);