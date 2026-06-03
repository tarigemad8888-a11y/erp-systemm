<?php
/**
 * update_movements.php
 * تحديث حركة الحسابات - إضافة قيد يومي مع أسطره
 * متوافق مع هيكل قاعدة البيانات الحالي (account_number, level, إلخ)
 */

require_once '../../includes/functions.php';
requireLogin();

$prefix = DB_PREFIX;

/**
 * التحقق من أن الحساب قابل للترحيل (ليس رئيسيًا ولا تجميعيًا)
 * يعتمد على عمود is_postable إن وجد، وإلا على account_type
 */
function isPostableAccount($accountId) {
    global $db, $prefix;
    $acc = $db->fetchOne("SELECT is_postable, account_type FROM {$prefix}chart_of_accounts WHERE id = ?", [$accountId]);
    if (!$acc) return false;
    if (isset($acc['is_postable'])) {
        return (bool)$acc['is_postable'];
    }
    // منع الحسابات الرئيسية والتجميعية
    return !in_array($acc['account_type'], ['main', 'group']);
}

// دالة توحيد أسطر القيد من أكثر من صيغة إرسال
function normalizeMovementsRequest($jsonInput, $post) {
    $movements = [];

    if (isset($jsonInput['movements']) && is_array($jsonInput['movements'])) {
        foreach ($jsonInput['movements'] as $item) {
            $movements[] = [
                'account_id' => $item['account_id'] ?? 0,
                'debit' => $item['debit'] ?? 0,
                'credit' => $item['credit'] ?? 0,
                'description' => $item['description'] ?? '',
                'cost_center_id' => $item['cost_center_id'] ?? null
            ];
        }
        return $movements;
    }

    if (isset($post['movements']) && is_array($post['movements'])) {
        foreach ($post['movements'] as $item) {
            $movements[] = [
                'account_id' => $item['account_id'] ?? 0,
                'debit' => $item['debit'] ?? 0,
                'credit' => $item['credit'] ?? 0,
                'description' => $item['description'] ?? '',
                'cost_center_id' => $item['cost_center_id'] ?? null
            ];
        }
        return $movements;
    }

    // دعم شاشة القيود القديمة: account_id[] / debit[] / credit[]
    if (isset($post['account_id']) && is_array($post['account_id'])) {
        $count = count($post['account_id']);
        for ($i = 0; $i < $count; $i++) {
            $movements[] = [
                'account_id' => $post['account_id'][$i] ?? 0,
                'debit' => $post['debit'][$i] ?? 0,
                'credit' => $post['credit'][$i] ?? 0,
                'description' => $post['line_description'][$i] ?? ($post['description_line'][$i] ?? ''),
                'cost_center_id' => $post['cost_center_id'][$i] ?? null
            ];
        }
        return $movements;
    }

    // دعم JSON بصيغة lines أو entries
    foreach (['lines', 'entries', 'items'] as $key) {
        if (isset($jsonInput[$key]) && is_array($jsonInput[$key])) {
            foreach ($jsonInput[$key] as $item) {
                $movements[] = [
                    'account_id' => $item['account_id'] ?? 0,
                    'debit' => $item['debit'] ?? 0,
                    'credit' => $item['credit'] ?? 0,
                    'description' => $item['description'] ?? '',
                    'cost_center_id' => $item['cost_center_id'] ?? null
                ];
            }
            return $movements;
        }
    }

    return [];
}

function returnMovementResult($success, $message, $extra = []) {
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $xrw = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    $wantJson = stripos($accept, 'application/json') !== false
        || stripos($contentType, 'application/json') !== false
        || strtolower($xrw) === 'xmlhttprequest';

    if ($wantJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array_merge(['success' => $success, $success ? 'message' : 'error' => $message], $extra), JSON_UNESCAPED_UNICODE);
        exit;
    }

    $_SESSION[$success ? 'success' : 'error'] = $message;
    header('Location: update_movements.php');
    exit;
}

// معالجة طلب POST (حفظ القيد)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $jsonInput = [];
        if (strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) throw new Exception('بيانات JSON غير صالحة');
            $jsonInput = $decoded;
        }

        $movements = normalizeMovementsRequest($jsonInput, $_POST);
        $description = $jsonInput['description'] ?? $_POST['description'] ?? '';
        $referenceType = $jsonInput['reference_type'] ?? $_POST['reference_type'] ?? 'manual';
        $referenceNo = $jsonInput['reference_no'] ?? $_POST['reference_no'] ?? '';
        $branchId = $jsonInput['branch_id'] ?? $_POST['branch_id'] ?? null;
        $createdBy = $jsonInput['created_by'] ?? $_POST['created_by'] ?? ($_SESSION['user_id'] ?? 1);
        $entryDate = $jsonInput['entry_date'] ?? $_POST['entry_date'] ?? date('Y-m-d');

        if (empty($movements)) throw new Exception('لا توجد أسطر قيد. النظام يقبل movements[] أو account_id[] مع debit[] و credit[].');
        if (empty($description)) $description = 'قيد يدوي';

        $totalDebit = 0;
        $totalCredit = 0;
        $lines = [];

        foreach ($movements as $i => $mov) {
            $accountId = (int)($mov['account_id'] ?? 0);
            $debit = round((float)($mov['debit'] ?? 0), 2);
            $credit = round((float)($mov['credit'] ?? 0), 2);

            if ($accountId <= 0 && $debit == 0 && $credit == 0) continue;
            if ($accountId <= 0) throw new Exception('السطر ' . ($i+1) . ': معرف الحساب غير صالح');
            if ($debit < 0 || $credit < 0) throw new Exception('السطر ' . ($i+1) . ': لا يسمح بالقيم السالبة');
            if (($debit == 0 && $credit == 0) || ($debit > 0 && $credit > 0)) {
                throw new Exception('السطر ' . ($i+1) . ': يجب أن يكون إما مدين فقط أو دائن فقط');
            }

            if (!isPostableAccount($accountId)) {
                $accInfo = $db->fetchOne("SELECT account_number, account_name_ar FROM {$prefix}chart_of_accounts WHERE id = ?", [$accountId]);
                $accName = ($accInfo['account_number'] ?? '') . ' - ' . ($accInfo['account_name_ar'] ?? '');
                throw new Exception("الحساب ($accName) غير قابل للترحيل. استخدم حساباً تفصيلياً.");
            }

            $totalDebit += $debit;
            $totalCredit += $credit;

            $lines[] = [
                'account_id' => $accountId,
                'debit' => $debit,
                'credit' => $credit,
                'description' => $mov['description'] ?? '',
                'cost_center_id' => !empty($mov['cost_center_id']) ? (int)$mov['cost_center_id'] : null
            ];
        }

        if (count($lines) < 2) throw new Exception('القيد يحتاج سطرين على الأقل');
        if (abs($totalDebit - $totalCredit) > 0.01) {
            throw new Exception('مجموع المدين (' . number_format($totalDebit, 2) . ') لا يساوي مجموع الدائن (' . number_format($totalCredit, 2) . ')');
        }

        $pdo = $db->getConnection();
        $pdo->beginTransaction();

        $entryNo = function_exists('generateEntryNo') ? generateEntryNo() : ('ENT-' . date('Y') . '-' . time());
        $status = 'posted';
        $postedAt = date('Y-m-d H:i:s');

        $stmt = $pdo->prepare("
            INSERT INTO {$prefix}journal_entries 
            (entry_no, entry_date, reference_type, reference_no, description, total_debit, total_credit, status, posted_at, branch_id, created_by, approved_by, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $entryNo, $entryDate, $referenceType, $referenceNo, $description,
            $totalDebit, $totalCredit, $status, $postedAt, $branchId ?: null, $createdBy ?: null, $createdBy ?: null
        ]);
        $entryId = (int)$pdo->lastInsertId();

        if ($entryId <= 0) throw new Exception('فشل في الحصول على معرف صالح للقيد');

        $insertLine = $pdo->prepare("
            INSERT INTO {$prefix}journal_entry_lines 
            (line_no, journal_entry_id, account_id, debit, credit, description, cost_center_id, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $lineNo = 1;
        foreach ($lines as $line) {
            $insertLine->execute([
                $lineNo++,
                $entryId,
                $line['account_id'],
                $line['debit'],
                $line['credit'],
                $line['description'] ?: $description,
                $line['cost_center_id']
            ]);
        }

        $pdo->commit();
        returnMovementResult(true, 'تم حفظ حركة الحسابات بنجاح.', ['entry_id' => $entryId, 'entry_no' => $entryNo]);

    } catch (Exception $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        returnMovementResult(false, $e->getMessage());
    }
}

?>
<div class="container-fluid">
    <h4>📝 تحديث حركة الحسابات</h4>
    <div class="card">
        <div class="card-body">
            <form id="movementForm">
                <div class="row mb-3">
                    <div class="col-md-4"><label>الوصف</label><input type="text" name="description" class="form-control" required></div>
                    <div class="col-md-4"><label>نوع المرجع</label><input type="text" name="reference_type" class="form-control"></div>
                    <div class="col-md-4"><label>رقم المرجع</label><input type="text" name="reference_no" class="form-control"></div>
                </div>
                <div id="linesContainer">
                    <div class="row mb-2">
                        <div class="col-md-4"><input type="text" name="movements[0][account_id]" class="form-control" placeholder="معرف الحساب" required></div>
                        <div class="col-md-3"><input type="number" step="0.01" name="movements[0][debit]" class="form-control" placeholder="مدين"></div>
                        <div class="col-md-3"><input type="number" step="0.01" name="movements[0][credit]" class="form-control" placeholder="دائن"></div>
                        <div class="col-md-2"><input type="text" name="movements[0][description]" class="form-control" placeholder="وصف السطر"></div>
                    </div>
                </div>
                <button type="button" class="btn btn-secondary btn-sm" id="addLine">➕ إضافة سطر</button>
                <button type="submit" class="btn btn-primary">💾 حفظ الحركة</button>
                <div id="resultMsg" class="mt-3"></div>
            </form>
        </div>
    </div>
</div>
<script>
let lineIndex = 1;
document.getElementById('addLine').addEventListener('click', function() {
    const container = document.getElementById('linesContainer');
    const newRow = document.createElement('div');
    newRow.className = 'row mb-2';
    newRow.innerHTML = `
        <div class="col-md-4"><input type="text" name="movements[${lineIndex}][account_id]" class="form-control" placeholder="معرف الحساب" required></div>
        <div class="col-md-3"><input type="number" step="0.01" name="movements[${lineIndex}][debit]" class="form-control" placeholder="مدين"></div>
        <div class="col-md-3"><input type="number" step="0.01" name="movements[${lineIndex}][credit]" class="form-control" placeholder="دائن"></div>
        <div class="col-md-2"><input type="text" name="movements[${lineIndex}][description]" class="form-control" placeholder="وصف السطر"></div>
    `;
    container.appendChild(newRow);
    lineIndex++;
});
document.getElementById('movementForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const response = await fetch(window.location.href, { method: 'POST', body: formData });
    const result = await response.json();
    const msgDiv = document.getElementById('resultMsg');
    if (result.success) {
        msgDiv.innerHTML = `<div class="alert alert-success">✅ ${result.message} - رقم القيد: ${result.entry_no}</div>`;
        document.getElementById('movementForm').reset();
        document.getElementById('linesContainer').innerHTML = `
            <div class="row mb-2">
                <div class="col-md-4"><input type="text" name="movements[0][account_id]" class="form-control" placeholder="معرف الحساب" required></div>
                <div class="col-md-3"><input type="number" step="0.01" name="movements[0][debit]" class="form-control" placeholder="مدين"></div>
                <div class="col-md-3"><input type="number" step="0.01" name="movements[0][credit]" class="form-control" placeholder="دائن"></div>
                <div class="col-md-2"><input type="text" name="movements[0][description]" class="form-control" placeholder="وصف السطر"></div>
            </div>
        `;
        lineIndex = 1;
    } else {
        msgDiv.innerHTML = `<div class="alert alert-danger">❌ ${result.message}</div>`;
    }
});
</script>
<?php include '../../includes/footer.php'; ?>