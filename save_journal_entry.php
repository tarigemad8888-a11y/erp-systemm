<?php
/**
 * save_journal_entry.php
 * حفظ القيود المحاسبية اليدوية والتلقائية
 * الإصلاح: يدعم صيغة شاشة القيود اليومية account_id[] / debit[] / credit[]
 * ويدعم صيغة API القديمة movements[] بدون التأثير على باقي النظام.
 */

require_once '../../includes/functions.php';
requireLogin();

$prefix = DB_PREFIX;
$pdo = $db->getConnection();

function wantsJsonResponse() {
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    return stripos($accept, 'application/json') !== false
        || strtolower($requestedWith) === 'xmlhttprequest'
        || stripos($contentType, 'application/json') !== false;
}

function sendResult($success, $message, $extra = []) {
    if (wantsJsonResponse()) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array_merge(['success' => $success, $success ? 'message' : 'error' => $message], $extra), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if ($success) {
        $_SESSION['success'] = $message;
    } else {
        $_SESSION['error'] = $message;
    }

    header('Location: journal_entries.php');
    exit;
}

function normalizeJournalLines($input, $post) {
    $lines = [];

    // الصيغة الأولى: JSON أو Form Data باسم movements
    if (isset($input['movements']) && is_array($input['movements'])) {
        foreach ($input['movements'] as $item) {
            $lines[] = [
                'account_id' => $item['account_id'] ?? 0,
                'debit' => $item['debit'] ?? 0,
                'credit' => $item['credit'] ?? 0,
                'description' => $item['description'] ?? '',
                'cost_center_id' => $item['cost_center_id'] ?? null,
            ];
        }
        return $lines;
    }

    if (isset($post['movements']) && is_array($post['movements'])) {
        foreach ($post['movements'] as $item) {
            $lines[] = [
                'account_id' => $item['account_id'] ?? 0,
                'debit' => $item['debit'] ?? 0,
                'credit' => $item['credit'] ?? 0,
                'description' => $item['description'] ?? '',
                'cost_center_id' => $item['cost_center_id'] ?? null,
            ];
        }
        return $lines;
    }

    // الصيغة الثانية: شاشة القيود اليومية الحالية
    // account_id[] / debit[] / credit[] / line_description[]
    if (isset($post['account_id']) && is_array($post['account_id'])) {
        $count = count($post['account_id']);
        for ($i = 0; $i < $count; $i++) {
            $lines[] = [
                'account_id' => $post['account_id'][$i] ?? 0,
                'debit' => $post['debit'][$i] ?? 0,
                'credit' => $post['credit'][$i] ?? 0,
                'description' => $post['line_description'][$i] ?? '',
                'cost_center_id' => $post['cost_center_id'][$i] ?? null,
            ];
        }
        return $lines;
    }

    // أسماء بديلة لتفادي كسر أي شاشة قديمة
    if (isset($input['lines']) && is_array($input['lines'])) {
        foreach ($input['lines'] as $item) {
            $lines[] = [
                'account_id' => $item['account_id'] ?? 0,
                'debit' => $item['debit'] ?? 0,
                'credit' => $item['credit'] ?? 0,
                'description' => $item['description'] ?? '',
                'cost_center_id' => $item['cost_center_id'] ?? null,
            ];
        }
        return $lines;
    }

    return [];
}

function isPostableAccountForJournal($pdo, $prefix, $accountId) {
    $stmt = $pdo->prepare("SELECT id, is_postable FROM {$prefix}chart_of_accounts WHERE id = ? LIMIT 1");
    $stmt->execute([$accountId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row && (int)$row['is_postable'] === 1;
}

function buildEntryNoForJournal($pdo, $prefix) {
    $year = date('Y');
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$prefix}journal_entries WHERE entry_no LIKE ?");
    $stmt->execute(["ENT-$year-%"]);
    $next = ((int)$stmt->fetchColumn()) + 1;
    return 'ENT-' . $year . '-' . str_pad((string)$next, 5, '0', STR_PAD_LEFT);
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: journal_entries.php');
        exit;
    }

    $raw = file_get_contents('php://input');
    $jsonInput = [];
    if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new Exception('بيانات JSON غير صالحة.');
        }
        $jsonInput = $decoded;
    }

    $lines = normalizeJournalLines($jsonInput, $_POST);
    if (empty($lines)) {
        throw new Exception('لم تصل أسطر القيد. أرسل movements[] أو account_id[] مع debit[] و credit[].');
    }

    $description = trim($jsonInput['description'] ?? $_POST['description'] ?? 'قيد محاسبي');
    $referenceType = trim($jsonInput['reference_type'] ?? $_POST['reference_type'] ?? 'manual');
    $referenceNo = trim($jsonInput['reference_no'] ?? $_POST['reference_no'] ?? '');
    $entryDate = $jsonInput['entry_date'] ?? $_POST['entry_date'] ?? date('Y-m-d');
    $branchId = $jsonInput['branch_id'] ?? $_POST['branch_id'] ?? null;
    $createdBy = $jsonInput['created_by'] ?? $_POST['created_by'] ?? ($_SESSION['user_id'] ?? null);

    if ($description === '') {
        $description = 'قيد محاسبي';
    }

    $cleanLines = [];
    $totalDebit = 0.0;
    $totalCredit = 0.0;

    foreach ($lines as $index => $line) {
        $accountId = (int)($line['account_id'] ?? 0);
        $debit = round((float)($line['debit'] ?? 0), 2);
        $credit = round((float)($line['credit'] ?? 0), 2);
        $lineDescription = trim($line['description'] ?? '');
        $costCenterId = !empty($line['cost_center_id']) ? (int)$line['cost_center_id'] : null;

        if ($accountId <= 0 && $debit == 0 && $credit == 0) {
            continue;
        }

        if ($accountId <= 0) {
            throw new Exception('السطر ' . ($index + 1) . ': اختر الحساب.');
        }
        if ($debit < 0 || $credit < 0) {
            throw new Exception('السطر ' . ($index + 1) . ': لا يسمح بالقيم السالبة.');
        }
        if (($debit == 0 && $credit == 0) || ($debit > 0 && $credit > 0)) {
            throw new Exception('السطر ' . ($index + 1) . ': أدخل مدين فقط أو دائن فقط.');
        }
        if (!isPostableAccountForJournal($pdo, $prefix, $accountId)) {
            throw new Exception('السطر ' . ($index + 1) . ': الحساب غير قابل للترحيل. اختر حساباً تفصيلياً.');
        }

        $totalDebit += $debit;
        $totalCredit += $credit;
        $cleanLines[] = [
            'account_id' => $accountId,
            'debit' => $debit,
            'credit' => $credit,
            'description' => $lineDescription,
            'cost_center_id' => $costCenterId,
        ];
    }

    if (count($cleanLines) < 2) {
        throw new Exception('القيد يحتاج سطرين على الأقل.');
    }
    if (abs($totalDebit - $totalCredit) > 0.01) {
        throw new Exception('القيد غير متوازن. إجمالي المدين ' . number_format($totalDebit, 2) . ' لا يساوي إجمالي الدائن ' . number_format($totalCredit, 2) . '.');
    }

    $pdo->beginTransaction();

    $entryNo = buildEntryNoForJournal($pdo, $prefix);
    $stmt = $pdo->prepare("\n        INSERT INTO {$prefix}journal_entries\n        (entry_no, entry_date, reference_type, reference_no, description, total_debit, total_credit, status, posted_at, branch_id, created_by, approved_by, created_at)\n        VALUES (?, ?, ?, ?, ?, ?, ?, 'posted', NOW(), ?, ?, ?, NOW())\n    ");
    $stmt->execute([
        $entryNo,
        $entryDate,
        $referenceType,
        $referenceNo,
        $description,
        $totalDebit,
        $totalCredit,
        $branchId ?: null,
        $createdBy ?: null,
        $createdBy ?: null,
    ]);

    $entryId = (int)$pdo->lastInsertId();
    if ($entryId <= 0) {
        throw new Exception('تعذر إنشاء القيد الرئيسي.');
    }

    $lineStmt = $pdo->prepare("\n        INSERT INTO {$prefix}journal_entry_lines\n        (line_no, journal_entry_id, account_id, debit, credit, description, cost_center_id, created_at)\n        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())\n    ");

    $lineNo = 1;
    foreach ($cleanLines as $line) {
        $lineStmt->execute([
            $lineNo++,
            $entryId,
            $line['account_id'],
            $line['debit'],
            $line['credit'],
            $line['description'] !== '' ? $line['description'] : $description,
            $line['cost_center_id'],
        ]);
    }

    $pdo->commit();

    sendResult(true, 'تم حفظ القيد بنجاح.', [
        'journal_entry_id' => $entryId,
        'entry_id' => $entryId,
        'entry_no' => $entryNo,
    ]);

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    sendResult(false, $e->getMessage());
}
