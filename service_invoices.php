<?php
require_once '../../includes/functions.php';
requireLogin();

$prefix = DB_PREFIX;

// جلب الفروع (المحطات) والحسابات ومراكز التكلفة
$branches = $db->fetchAll("SELECT id, name_ar FROM {$prefix}branches ORDER BY name_ar");
$accounts = $db->fetchAll("SELECT id, account_code, account_name_ar FROM {$prefix}chart_of_accounts WHERE is_active = 1 ORDER BY account_code");
$costCenters = $db->fetchAll("SELECT id, code, name_ar FROM {$prefix}cost_centers ORDER BY code");

// معالجة البحث
$search = $_GET['search'] ?? '';
$where = '';
$params = [];
if (!empty($search)) {
    $where = "WHERE (si.invoice_number LIKE ? OR si.description LIKE ? OR si.notes LIKE ? OR si.status LIKE ? OR si.stop_reason LIKE ? OR br.name_ar LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%", "%$search%", "%$search%", "%$search%"];
}

// جلب الفواتير
$sql = "SELECT si.*, 
        br.name_ar AS branch_name,
        acc.account_code, acc.account_name_ar,
        inv_acc.account_code AS inv_account_code, inv_acc.account_name_ar AS inv_account_name,
        cc.name_ar AS cost_center_name
        FROM {$prefix}service_invoices si
        LEFT JOIN {$prefix}branches br ON si.branch_id = br.id
        LEFT JOIN {$prefix}chart_of_accounts acc ON si.account_id = acc.id
        LEFT JOIN {$prefix}chart_of_accounts inv_acc ON si.invoice_account_id = inv_acc.id
        LEFT JOIN {$prefix}cost_centers cc ON si.cost_center_id = cc.id
        $where
        ORDER BY si.id DESC";

$invoices = $db->fetchAll($sql, $params);

$pageTitle = 'الفواتير الخدمية - محطات الوقود';
include '../../includes/header.php';
?>

<style>
    .table-actions { white-space: nowrap; }
    .badge-active { background-color: #28a745; }
    .badge-inactive { background-color: #dc3545; }
    .modal-lg-custom { max-width: 800px; }
</style>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>⛽ الفواتير الخدمية - محطات الوقود</h4>
        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addInvoiceModal">
            ➕ إضافة فاتورة خدمية
        </button>
    </div>

    <!-- شريط البحث -->
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">البحث في كل الأعمدة النصية</label>
                    <input type="text" name="search" class="form-control" placeholder="ابحث برقم الفاتورة، الوصف، الملاحظات، المحطة..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-auto">
                    <button class="btn btn-primary">🔍 بحث</button>
                    <a href="service_invoices.php" class="btn btn-secondary">إلغاء</a>
                </div>
            </form>
        </div>
    </div>

    <!-- جدول الفواتير -->
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>المحطة</th>
                            <th>رقم الفاتورة</th>
                            <th>رقم الحساب</th>
                            <th>رقم حساب الفاتورة</th>
                            <th>رقم العداد</th>
                            <th>مركز التكلفة</th>
                            <th>الوصف</th>
                            <th>الموقف</th>
                            <th>سبب الإيقاف</th>
                            <th>تاريخ الإيقاف</th>
                            <th>ملاحظة</th>
                            <th style="width: 80px"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($invoices) > 0): ?>
                            <?php foreach ($invoices as $inv): ?>
                            <tr>
                                <td><?= htmlspecialchars($inv['branch_name'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($inv['invoice_number']) ?></td>
                                <td><?= htmlspecialchars($inv['account_code'] ?? '-') . ' - ' . htmlspecialchars($inv['account_name_ar'] ?? '') ?></td>
                                <td><?= htmlspecialchars($inv['inv_account_code'] ?? '-') . ' - ' . htmlspecialchars($inv['inv_account_name'] ?? '') ?></td>
                                <td><?= htmlspecialchars($inv['meter_number'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($inv['cost_center_name'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($inv['description'] ?? '-') ?></td>
                                <td>
                                    <span class="badge <?= $inv['status'] == 'نشط' ? 'bg-success' : 'bg-danger' ?>">
                                        <?= $inv['status'] == 'نشط' ? 'نشط' : 'موقوف' ?>
                                    </span>
                                 </noscript>
                                <td><?= htmlspecialchars($inv['stop_reason'] ?? '-') ?></td>
                                <td><?= $inv['stop_date'] ? date('Y-m-d', strtotime($inv['stop_date'])) : '-' ?></td>
                                <td><?= htmlspecialchars($inv['notes'] ?? '-') ?></td>
                                <td class="table-actions">
                                    <button class="btn btn-sm btn-warning edit-invoice" 
                                        data-id="<?= $inv['id'] ?>"
                                        data-branch="<?= $inv['branch_id'] ?>"
                                        data-invoice-number="<?= htmlspecialchars($inv['invoice_number']) ?>"
                                        data-account-id="<?= $inv['account_id'] ?>"
                                        data-invoice-account-id="<?= $inv['invoice_account_id'] ?>"
                                        data-meter-number="<?= htmlspecialchars($inv['meter_number']) ?>"
                                        data-cost-center="<?= $inv['cost_center_id'] ?>"
                                        data-status="<?= htmlspecialchars($inv['status']) ?>"
                                        data-stop-reason="<?= htmlspecialchars($inv['stop_reason']) ?>"
                                        data-stop-date="<?= $inv['stop_date'] ?>"
                                        data-description="<?= htmlspecialchars($inv['description']) ?>"
                                        data-notes="<?= htmlspecialchars($inv['notes']) ?>">
                                        ✏️
                                    </button>
                                    <a href="delete_service_invoice.php?id=<?= $inv['id'] ?>" 
                                       class="btn btn-sm btn-danger" 
                                       onclick="return confirm('هل تريد حذف هذه الفاتورة نهائياً؟')">🗑️</a>
                                 </noscript>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="12" class="text-center py-3">لا توجد فواتير خدمية بعد</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer text-muted">
            إجمالي السجلات: <?= count($invoices) ?>
        </div>
    </div>
</div>

<!-- مودال إضافة فاتورة -->
<div class="modal fade" id="addInvoiceModal" tabindex="-1">
    <div class="modal-dialog modal-lg-custom">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title">➕ إضافة فاتورة خدمية</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="save_service_invoice.php">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">المحطة</label>
                            <select name="branch_id" class="form-select" required>
                                <option value="">-- اختر محطة --</option>
                                <?php foreach ($branches as $b): ?>
                                    <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['name_ar']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">رقم الفاتورة</label>
                            <input type="text" name="invoice_number" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">رقم الحساب</label>
                            <select name="account_id" class="form-select">
                                <option value="">-- اختر --</option>
                                <?php foreach ($accounts as $acc): ?>
                                    <option value="<?= $acc['id'] ?>"><?= $acc['account_code'] . ' - ' . $acc['account_name_ar'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">رقم حساب الفاتورة</label>
                            <select name="invoice_account_id" class="form-select">
                                <option value="">-- اختر --</option>
                                <?php foreach ($accounts as $acc): ?>
                                    <option value="<?= $acc['id'] ?>"><?= $acc['account_code'] . ' - ' . $acc['account_name_ar'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">رقم العداد</label>
                            <input type="text" name="meter_number" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">مركز التكلفة</label>
                            <select name="cost_center_id" class="form-select">
                                <option value="">-- اختر --</option>
                                <?php foreach ($costCenters as $cc): ?>
                                    <option value="<?= $cc['id'] ?>"><?= $cc['code'] . ' - ' . $cc['name_ar'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">الموقف</label>
                            <select name="status" class="form-select">
                                <option value="نشط">نشط</option>
                                <option value="موقوف">موقوف</option>
                            </select>
                        </div>
                        <div class="col-md-6" id="stop_reason_div" style="display: none;">
                            <label class="form-label fw-bold">سبب الإيقاف</label>
                            <input type="text" name="stop_reason" class="form-control">
                        </div>
                        <div class="col-md-6" id="stop_date_div" style="display: none;">
                            <label class="form-label fw-bold">تاريخ الإيقاف</label>
                            <input type="date" name="stop_date" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">الوصف</label>
                            <textarea name="description" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">ملاحظات</label>
                            <textarea name="notes" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">حفظ</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- مودال تعديل فاتورة -->
<div class="modal fade" id="editInvoiceModal" tabindex="-1">
    <div class="modal-dialog modal-lg-custom">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title">✏️ تعديل فاتورة خدمية</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="save_service_invoice.php">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">المحطة</label>
                            <select name="branch_id" id="edit_branch_id" class="form-select" required>
                                <option value="">-- اختر محطة --</option>
                                <?php foreach ($branches as $b): ?>
                                    <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['name_ar']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">رقم الفاتورة</label>
                            <input type="text" name="invoice_number" id="edit_invoice_number" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">رقم الحساب</label>
                            <select name="account_id" id="edit_account_id" class="form-select">
                                <option value="">-- اختر --</option>
                                <?php foreach ($accounts as $acc): ?>
                                    <option value="<?= $acc['id'] ?>"><?= $acc['account_code'] . ' - ' . $acc['account_name_ar'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">رقم حساب الفاتورة</label>
                            <select name="invoice_account_id" id="edit_invoice_account_id" class="form-select">
                                <option value="">-- اختر --</option>
                                <?php foreach ($accounts as $acc): ?>
                                    <option value="<?= $acc['id'] ?>"><?= $acc['account_code'] . ' - ' . $acc['account_name_ar'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">رقم العداد</label>
                            <input type="text" name="meter_number" id="edit_meter_number" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">مركز التكلفة</label>
                            <select name="cost_center_id" id="edit_cost_center_id" class="form-select">
                                <option value="">-- اختر --</option>
                                <?php foreach ($costCenters as $cc): ?>
                                    <option value="<?= $cc['id'] ?>"><?= $cc['code'] . ' - ' . $cc['name_ar'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">الموقف</label>
                            <select name="status" id="edit_status" class="form-select">
                                <option value="نشط">نشط</option>
                                <option value="موقوف">موقوف</option>
                            </select>
                        </div>
                        <div class="col-md-6" id="edit_stop_reason_div">
                            <label class="form-label fw-bold">سبب الإيقاف</label>
                            <input type="text" name="stop_reason" id="edit_stop_reason" class="form-control">
                        </div>
                        <div class="col-md-6" id="edit_stop_date_div">
                            <label class="form-label fw-bold">تاريخ الإيقاف</label>
                            <input type="date" name="stop_date" id="edit_stop_date" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">الوصف</label>
                            <textarea name="description" id="edit_description" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">ملاحظات</label>
                            <textarea name="notes" id="edit_notes" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">حفظ التعديلات</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function toggleStopFields(selectElement, stopReasonDiv, stopDateDiv) {
        if (selectElement.val() === 'موقوف') {
            stopReasonDiv.show();
            stopDateDiv.show();
        } else {
            stopReasonDiv.hide();
            stopDateDiv.hide();
        }
    }

    // الإضافة
    const addStatus = $('select[name="status"]', '#addInvoiceModal');
    const addStopReasonDiv = $('#stop_reason_div', '#addInvoiceModal');
    const addStopDateDiv = $('#stop_date_div', '#addInvoiceModal');
    addStatus.on('change', function() { toggleStopFields($(this), addStopReasonDiv, addStopDateDiv); });
    toggleStopFields(addStatus, addStopReasonDiv, addStopDateDiv);

    // التعديل
    function initEditToggle() {
        const editStatus = $('#edit_status');
        const editStopReasonDiv = $('#edit_stop_reason_div');
        const editStopDateDiv = $('#edit_stop_date_div');
        editStatus.off('change').on('change', function() { toggleStopFields($(this), editStopReasonDiv, editStopDateDiv); });
        toggleStopFields(editStatus, editStopReasonDiv, editStopDateDiv);
    }

    $('.edit-invoice').on('click', function() {
        const btn = $(this);
        $('#edit_id').val(btn.data('id'));
        $('#edit_branch_id').val(btn.data('branch'));
        $('#edit_invoice_number').val(btn.data('invoice-number'));
        $('#edit_account_id').val(btn.data('account-id'));
        $('#edit_invoice_account_id').val(btn.data('invoice-account-id'));
        $('#edit_meter_number').val(btn.data('meter-number'));
        $('#edit_cost_center_id').val(btn.data('cost-center'));
        $('#edit_status').val(btn.data('status'));
        $('#edit_stop_reason').val(btn.data('stop-reason') || '');
        $('#edit_stop_date').val(btn.data('stop-date') || '');
        $('#edit_description').val(btn.data('description') || '');
        $('#edit_notes').val(btn.data('notes') || '');
        initEditToggle();
        new bootstrap.Modal(document.getElementById('editInvoiceModal')).show();
    });

    $('#addInvoiceModal').on('show.bs.modal', function() {
        $(this).find('form')[0].reset();
        addStopReasonDiv.hide();
        addStopDateDiv.hide();
        addStatus.val('نشط').trigger('change');
    });
</script>

<?php include '../../includes/footer.php'; ?>