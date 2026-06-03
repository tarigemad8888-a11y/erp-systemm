<?php
/**
 * محرك القيود التلقائية
 * الإصلاح: قراءة المسارات بدقة، قبول مسار عام all، اختيار حساب واحد فقط لكل دور، ومنع إنشاء أي قيد غير متوازن.
 */
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/accounting_options.php';

function ae_money($value) {
    return round((float)$value, 2);
}

function ae_table_exists($db, $tableName) {
    try {
        $row = $db->fetchOne("SHOW TABLES LIKE ?", [$tableName]);
        return !empty($row);
    } catch (Exception $e) {
        return false;
    }
}

function ae_get_payment_method_id($db, $paymentMethod) {
    $prefix = DB_PREFIX;
    if (!ae_table_exists($db, $prefix . 'accounting_payment_methods')) {
        return null;
    }
    $row = $db->fetchOne("SELECT id FROM {$prefix}accounting_payment_methods WHERE code = ? LIMIT 1", [$paymentMethod]);
    return $row ? (int)$row['id'] : null;
}

function ae_get_role_account($db, $groupId, $roleId, $paymentMethodId = null) {
    $prefix = DB_PREFIX;
    $params = [$groupId, $roleId];
    $methodSql = '';

    if ($paymentMethodId) {
        $methodSql = " AND (l.payment_method_id = ? OR l.payment_method_id IS NULL)";
        $params[] = $paymentMethodId;
    }

    return $db->fetchOne("SELECT
            l.account_id,
            l.cost_center_id,
            coa.account_code,
            coa.account_name_ar,
            coa.is_postable,
            cc.name_ar AS cost_center_name
        FROM {$prefix}account_role_accounts l
        LEFT JOIN {$prefix}chart_of_accounts coa ON coa.id = l.account_id
        LEFT JOIN {$prefix}cost_centers cc ON cc.id = l.cost_center_id
        WHERE l.group_id = ?
          AND l.role_id = ?
          AND COALESCE(l.is_active, 1) = 1
          {$methodSql}
        ORDER BY CASE WHEN l.payment_method_id IS NOT NULL THEN 0 ELSE 1 END, COALESCE(l.priority_order, 1), l.id
        LIMIT 1", $params);
}

function ae_get_auto_journal_preview($db, $groupId, $transactionType, $paymentMethod, $amount) {
    $prefix = DB_PREFIX;
    $amount = ae_money($amount);

    $result = [
        'lines' => [],
        'total_debit' => 0,
        'total_credit' => 0,
        'debit_percent' => 0,
        'credit_percent' => 0,
        'is_balanced' => false,
        'has_missing_accounts' => false,
        'errors' => [],
        'warnings' => []
    ];

    if ((int)$groupId <= 0) {
        $result['errors'][] = 'مجموعة العمليات مطلوبة';
        return $result;
    }
    if (trim($transactionType) === '') {
        $result['errors'][] = 'نوع العملية مطلوب';
        return $result;
    }
    if (trim($paymentMethod) === '') {
        $result['errors'][] = 'طريقة الدفع مطلوبة';
        return $result;
    }
    if ($amount <= 0) {
        $result['errors'][] = 'المبلغ يجب أن يكون أكبر من صفر';
        return $result;
    }

    $paymentMethodId = ae_get_payment_method_id($db, $paymentMethod);
    $params = [$groupId, $transactionType, $paymentMethod];
    $methodCondition = "(p.payment_method = ? OR p.payment_method = 'all')";

    if ($paymentMethodId) {
        $methodCondition = "((p.payment_method = ? OR p.payment_method = 'all') OR p.payment_method_id = ?)";
        $params[] = $paymentMethodId;
    }

    $paths = $db->fetchAll("SELECT
            p.id AS path_id,
            p.group_id,
            p.transaction_type,
            p.payment_method,
            p.payment_method_id,
            p.role_id,
            p.entry_side,
            COALESCE(p.amount_percent, 100) AS amount_percent,
            COALESCE(p.sort_order, 1) AS sort_order,
            p.notes,
            r.role_code,
            r.role_name_ar
        FROM {$prefix}accounting_paths p
        JOIN {$prefix}account_roles r ON r.id = p.role_id
        WHERE p.group_id = ?
          AND p.transaction_type = ?
          AND {$methodCondition}
          AND COALESCE(p.is_active, 1) = 1
        ORDER BY CASE WHEN p.payment_method = ? THEN 0 ELSE 1 END, p.sort_order ASC, p.id ASC", array_merge($params, [$paymentMethod]));

    if (!$paths) {
        $result['errors'][] = 'لا توجد مسارات مفعلة لهذه العملية وطريقة الدفع';
        return $result;
    }

    $usedKeys = [];
    foreach ($paths as $path) {
        $entrySide = $path['entry_side'];
        if (!in_array($entrySide, ['debit', 'credit'], true)) {
            $result['warnings'][] = 'تم تجاهل مسار غير صحيح للدور: ' . ($path['role_name_ar'] ?? $path['role_code']);
            continue;
        }

        $dedupeKey = $path['role_id'] . '|' . $entrySide . '|' . number_format((float)$path['amount_percent'], 2, '.', '');
        if (isset($usedKeys[$dedupeKey])) {
            continue;
        }
        $usedKeys[$dedupeKey] = true;

        $roleAccount = ae_get_role_account($db, (int)$path['group_id'], (int)$path['role_id'], $paymentMethodId);
        $lineAmount = ae_money($amount * ((float)$path['amount_percent'] / 100));
        $debit = $entrySide === 'debit' ? $lineAmount : 0;
        $credit = $entrySide === 'credit' ? $lineAmount : 0;

        if ($entrySide === 'debit') {
            $result['debit_percent'] += (float)$path['amount_percent'];
        } else {
            $result['credit_percent'] += (float)$path['amount_percent'];
        }

        if (empty($roleAccount['account_id'])) {
            $result['has_missing_accounts'] = true;
            $result['warnings'][] = 'الدور غير مربوط بحساب: ' . ($path['role_name_ar'] ?? $path['role_code']);
        } elseif (isset($roleAccount['is_postable']) && (int)$roleAccount['is_postable'] !== 1) {
            $result['has_missing_accounts'] = true;
            $result['warnings'][] = 'الحساب المرتبط غير قابل للترحيل: ' . ($roleAccount['account_code'] ?? '') . ' - ' . ($roleAccount['account_name_ar'] ?? '');
        }

        $result['lines'][] = [
            'path_id' => $path['path_id'],
            'role_id' => $path['role_id'],
            'role_code' => $path['role_code'],
            'role_name_ar' => $path['role_name_ar'],
            'entry_side' => $entrySide,
            'amount_percent' => (float)$path['amount_percent'],
            'amount' => $lineAmount,
            'debit' => $debit,
            'credit' => $credit,
            'account_id' => $roleAccount['account_id'] ?? null,
            'account_code' => $roleAccount['account_code'] ?? null,
            'account_name_ar' => $roleAccount['account_name_ar'] ?? null,
            'cost_center_id' => $roleAccount['cost_center_id'] ?? null,
            'cost_center_name' => $roleAccount['cost_center_name'] ?? null,
            'notes' => $path['notes'] ?? ''
        ];

        $result['total_debit'] += $debit;
        $result['total_credit'] += $credit;
    }

    $result['total_debit'] = ae_money($result['total_debit']);
    $result['total_credit'] = ae_money($result['total_credit']);
    $result['debit_percent'] = ae_money($result['debit_percent']);
    $result['credit_percent'] = ae_money($result['credit_percent']);
    $result['is_balanced'] = abs($result['total_debit'] - $result['total_credit']) < 0.01;

    if (empty($result['lines'])) {
        $result['errors'][] = 'لم ينتج النظام أي سطر صالح للقيد';
    }
    if ($result['debit_percent'] <= 0 || $result['credit_percent'] <= 0) {
        $result['errors'][] = 'المسار يجب أن يحتوي على طرف مدين وطرف دائن';
    }
    if (!$result['is_balanced']) {
        $result['errors'][] = 'القيد غير متوازن. إجمالي المدين لا يساوي إجمالي الدائن';
    }
    if ($result['has_missing_accounts']) {
        $result['errors'][] = 'توجد أدوار غير مربوطة بحسابات قابلة للترحيل في شاشة ربط الحسابات';
    }

    return $result;
}

function ae_create_auto_journal_entry($db, $data) {
    $prefix = DB_PREFIX;
    $groupId = (int)($data['group_id'] ?? 0);
    $transactionType = trim($data['transaction_type'] ?? '');
    $paymentMethod = trim($data['payment_method'] ?? '');
    $amount = ae_money($data['amount'] ?? 0);
    $entryDate = $data['entry_date'] ?? date('Y-m-d');
    $description = trim($data['description'] ?? 'قيد تلقائي');
    $referenceNo = trim($data['reference_no'] ?? '');
    $branchId = !empty($data['branch_id']) ? (int)$data['branch_id'] : null;

    $preview = ae_get_auto_journal_preview($db, $groupId, $transactionType, $paymentMethod, $amount);
    if (!empty($preview['errors'])) {
        throw new Exception(implode('، ', $preview['errors']));
    }

    $pdo = $db->getConnection();
    $pdo->beginTransaction();

    try {
        $entryNo = generateEntryNo();
        $referenceType = 'AUTO_' . strtoupper($transactionType);
        $userId = null;

        $db->query("INSERT INTO {$prefix}journal_entries
            (entry_no, entry_date, reference_type, reference_no, description, total_debit, total_credit, status, branch_id, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", [
                $entryNo,
                $entryDate,
                $referenceType,
                $referenceNo,
                $description,
                $preview['total_debit'],
                $preview['total_credit'],
                'posted',
                $branchId,
                $userId
            ]);

        $entryId = $pdo->lastInsertId();

        foreach ($preview['lines'] as $line) {
            if (empty($line['account_id'])) {
                throw new Exception('لا يمكن إنشاء قيد بسطر بدون حساب');
            }
            $lineDesc = trim($description . ' - ' . $line['role_name_ar']);
            $db->query("INSERT INTO {$prefix}journal_entry_lines
                (journal_entry_id, account_id, debit, credit, description, cost_center_id)
                VALUES (?, ?, ?, ?, ?, ?)", [
                    $entryId,
                    $line['account_id'],
                    $line['debit'],
                    $line['credit'],
                    $lineDesc,
                    $line['cost_center_id'] ?: null
                ]);
        }

        $db->query("INSERT INTO {$prefix}auto_journal_runs
            (journal_entry_id, group_id, transaction_type, payment_method, amount, reference_no, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?)", [
                $entryId,
                $groupId,
                $transactionType,
                $paymentMethod,
                $amount,
                $referenceNo,
                $userId
            ]);

        $pdo->commit();

        return [
            'entry_id' => $entryId,
            'entry_no' => $entryNo,
            'preview' => $preview
        ];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
?>
