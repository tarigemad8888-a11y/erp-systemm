<?php
function getAccountingOperationGroups($db) {
    $prefix = DB_PREFIX;
    return $db->fetchAll("SELECT id, group_code AS code, group_name_ar AS name_ar, group_name_en AS name_en, description, 1 AS is_active FROM {$prefix}account_groups ORDER BY group_name_ar");
}
function getAccountingTransactionTypes($db, $groupId = null) {
    $prefix = DB_PREFIX;
    if ($groupId !== null && (int)$groupId > 0) {
        return $db->fetchAll("SELECT * FROM {$prefix}accounting_transaction_types WHERE is_active = 1 AND group_id = ? ORDER BY sort_order, name_ar", [(int)$groupId]);
    }
    return $db->fetchAll("SELECT * FROM {$prefix}accounting_transaction_types WHERE is_active = 1 ORDER BY sort_order, name_ar");
}
function getAccountingPaymentMethods($db, $groupId = null) {
    $prefix = DB_PREFIX;
    $table = $prefix . 'accounting_payment_method_groups';
    try {
        $exists = $db->fetchOne("SHOW TABLES LIKE ?", [$table]);
    } catch (Exception $e) {
        $exists = false;
    }

    if ($groupId !== null && (int)$groupId > 0 && $exists) {
        return $db->fetchAll("SELECT DISTINCT pm.*
            FROM {$prefix}accounting_payment_methods pm
            LEFT JOIN {$prefix}accounting_payment_method_groups pmg ON pmg.payment_method_id = pm.id
            WHERE pm.is_active = 1
              AND (
                    pmg.group_id = ?
                    OR NOT EXISTS (
                        SELECT 1 FROM {$prefix}accounting_payment_method_groups x
                        WHERE x.payment_method_id = pm.id
                    )
              )
            ORDER BY pm.sort_order, pm.name_ar", [(int)$groupId]);
    }
    return $db->fetchAll("SELECT * FROM {$prefix}accounting_payment_methods WHERE is_active = 1 ORDER BY sort_order, name_ar");
}

function optionsMap($rows) {
    $map = [];
    foreach ($rows as $row) { $map[$row['code']] = $row['name_ar']; }
    return $map;
}
?>
