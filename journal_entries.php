<?php
require_once '../../includes/functions.php';
requireLogin();

$prefix = DB_PREFIX;
$entries = $db->fetchAll("SELECT je.*, '-' as created_by_name
                          FROM {$prefix}journal_entries je
                          ORDER BY je.entry_date DESC, je.id DESC");

$accounts = $db->fetchAll("SELECT id, account_code, account_name_ar, nature FROM {$prefix}chart_of_accounts WHERE is_postable = 1 ORDER BY account_code");

$pageTitle = getPageTitle();
include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between mb-3">
        <h4>📝 قيود يومية</h4>
        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addEntryModal">➕ إضافة قيد جديد</button>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header bg-light fw-bold">قائمة القيود</div>
        <div class="card-body p-0">
            <table class="table table-bordered table-hover mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>رقم القيد</th>
                        <th>التاريخ</th>
                        <th>الوصف</th>
                        <th>النوع المرجعي</th>
                        <th>تاريخ الإضافة</th>
                        <th>بواسطة</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entries as $e): ?>
                    <tr>
                        <td><?= htmlspecialchars($e['entry_no']) ?></td>
                        <td><?= $e['entry_date'] ?></td>
                        <td><?= htmlspecialchars($e['description']) ?></td>
                        <td><?= htmlspecialchars($e['reference_type'] ?? '-') ?></td>
                        <td><?= $e['created_at'] ?></td>
                        <td><?= htmlspecialchars($e['created_by_name'] ?? '-') ?></td>
                        <td>
                            <a href="journal_entry_details.php?id=<?= $e['id'] ?>" class="btn btn-sm btn-info">تفاصيل</a>
                            <a href="journal_entry_print.php?id=<?= $e['id'] ?>" target="_blank" class="btn btn-sm btn-primary">🖨️ طباعة</a>
                            <a href="delete_journal_entry.php?id=<?= $e['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('حذف القيد؟')">🗑️</a>
                         </noscript>
                      </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal إضافة قيد -->
<div class="modal fade" id="addEntryModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title">➕ إضافة قيد يومية</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="save_journal_entry.php">
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">التاريخ</label>
                            <input type="date" name="entry_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">نوع المرجع</label>
                            <input type="text" name="reference_type" class="form-control" placeholder="مثلاً: PURCHASE_INVOICE">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">الوصف</label>
                        <textarea name="description" class="form-control" rows="2" required></textarea>
                    </div>
                    <div class="mb-3">
                        <table class="table table-sm table-bordered" id="linesTable">
                            <thead class="table-light">
                                <tr><th>الحساب</th><th>مدين</th><th>دائن</th><th>الوصف</th><th style="width:40px"></th></tr>
                            </thead>
                            <tbody>
                                <tr class="line-row">
                                    <td><select name="account_id[]" class="form-select account-select" required><option value="">اختر</option><?php foreach($accounts as $a):?><option value="<?=$a['id']?>"><?=$a['account_code'].' - '.$a['account_name_ar']?></option><?php endforeach;?></select></td>
                                    <td><input type="number" step="0.01" name="debit[]" class="form-control debit-input" value="0"></td>
                                    <td><input type="number" step="0.01" name="credit[]" class="form-control credit-input" value="0"></td>
                                    <td><input type="text" name="line_description[]" class="form-control"></td>
                                    <td><button type="button" class="btn btn-sm btn-danger remove-line">✖</button></td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr><td colspan="5"><button type="button" class="btn btn-sm btn-secondary" id="addLine">➕ إضافة سطر</button></td></tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">حفظ القيد</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('addLine').addEventListener('click', function() {
    let tbody = document.querySelector('#linesTable tbody');
    let newRow = tbody.children[0].cloneNode(true);
    newRow.querySelectorAll('input, select').forEach(inp => inp.value = '');
    newRow.querySelector('.debit-input').value = '0';
    newRow.querySelector('.credit-input').value = '0';
    tbody.appendChild(newRow);
});
document.querySelector('#linesTable tbody').addEventListener('click', function(e) {
    if(e.target.classList.contains('remove-line')) {
        if(document.querySelectorAll('.line-row').length > 1)
            e.target.closest('.line-row').remove();
        else alert('يجب وجود سطر واحد على الأقل');
    }
});
</script>

<?php include '../../includes/footer.php'; ?>