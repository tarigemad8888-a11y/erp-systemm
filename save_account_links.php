<?php
require_once '../../includes/functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: link_accounts.php');
    exit;
}

$groupId = (int)($_POST['group_id'] ?? 0);
if ($groupId <= 0) {
    $_SESSION['error'] = 'مجموعة الحسابات غير صحيحة';
    header('Location: link_accounts.php');
    exit;
}

$accountIds = $_POST['account_id'] ?? [];
$defaultNumbers = $_POST['default_account_number'] ?? [];
$costCenterIds = $_POST['cost_center_id'] ?? [];
$prefix = DB_PREFIX;

try {
    $db->query("DELETE FROM {$prefix}account_role_accounts WHERE group_id = ?", [$groupId]);

    foreach ($accountIds as $roleId => $accountId) {
        $roleId = (int)$roleId;
        $accountId = (int)$accountId;
        if ($roleId <= 0 || $accountId <= 0) continue;

        $belongs = $db->fetchOne("SELECT id FROM {$prefix}account_group_roles WHERE group_id = ? AND role_id = ?", [$groupId, $roleId]);
        if (!$belongs) continue;

        $defaultNo = trim($defaultNumbers[$roleId] ?? '');
        if ($defaultNo === '') {
            $acc = $db->fetchOne("SELECT account_code FROM {$prefix}chart_of_accounts WHERE id = ?", [$accountId]);
            $defaultNo = $acc['account_code'] ?? null;
        }
        $costCenterId = (int)($costCenterIds[$roleId] ?? 0);

        $db->query("INSERT INTO {$prefix}account_role_accounts
            (group_id, role_id, account_id, default_account_number, cost_center_id, is_active)
            VALUES (?, ?, ?, ?, ?, 1)",
            [$groupId, $roleId, $accountId, $defaultNo, $costCenterId ?: null]
        );
    }

    $_SESSION['success'] = 'تم حفظ ربط الحسابات للمجموعة المختارة';
    header('Location: link_accounts.php?group_id=' . $groupId);
    exit;
} catch (Exception $e) {
    $_SESSION['error'] = 'خطأ في حفظ الربط: ' . $e->getMessage();
    header('Location: link_accounts.php?group_id=' . $groupId);
    exit;
}
?>
