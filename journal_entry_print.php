<?php
require_once '../../includes/functions.php';
requireLogin();

$prefix = DB_PREFIX;
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$entry = $db->fetchOne("SELECT je.*, '-' AS created_by_name FROM {$prefix}journal_entries je WHERE je.id = ?", [$id]);
if (!$entry) {
    $_SESSION['error'] = 'القيد غير موجود';
    header('Location: journal_entries.php');
    exit;
}

$lines = $db->fetchAll("SELECT l.*, a.account_code, a.account_name_ar, cc.name_ar AS cost_center_name
                        FROM {$prefix}journal_entry_lines l
                        LEFT JOIN {$prefix}chart_of_accounts a ON a.id = l.account_id
                        LEFT JOIN {$prefix}cost_centers cc ON cc.id = l.cost_center_id
                        WHERE l.journal_entry_id = ?
                        ORDER BY l.line_no, l.id", [$id]);

$entryNo = $entry['entry_no'] ?? ($entry['entry_number'] ?? $entry['id']);
$totalDebit = 0;
$totalCredit = 0;
foreach ($lines as $line) {
    $totalDebit += (float)($line['debit'] ?? 0);
    $totalCredit += (float)($line['credit'] ?? 0);
}

function printMoneyValue($value) {
    return number_format((float)$value, 2, '.', ',');
}
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>طباعة القيد <?= htmlspecialchars($entryNo) ?></title>
    <style>
        body { font-family: Tahoma, Arial, sans-serif; margin: 0; background: #f4f6f8; color: #222; }
        .page { width: 210mm; min-height: 297mm; margin: 12px auto; background: #fff; padding: 18mm; box-sizing: border-box; }
        .top-actions { width: 210mm; margin: 15px auto; display: flex; gap: 8px; justify-content: flex-start; }
        .btn { border: 0; border-radius: 6px; padding: 9px 16px; text-decoration: none; cursor: pointer; font-size: 14px; }
        .btn-print { background: #0d6efd; color: #fff; }
        .btn-back { background: #6c757d; color: #fff; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #222; padding-bottom: 12px; margin-bottom: 18px; }
        .company h2 { margin: 0 0 6px; font-size: 22px; }
        .company p { margin: 0; font-size: 13px; color: #555; }
        .title { text-align: center; margin: 18px 0; }
        .title h1 { margin: 0; font-size: 24px; }
        .meta { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 16px; }
        .box { border: 1px solid #d7dce0; border-radius: 8px; padding: 9px; min-height: 42px; }
        .box .label { display: block; font-size: 12px; color: #666; margin-bottom: 5px; }
        .box .value { font-size: 14px; font-weight: bold; }
        .statement { border: 1px solid #d7dce0; border-radius: 8px; padding: 10px; margin-bottom: 16px; }
        .statement .label { color: #666; font-size: 12px; margin-bottom: 6px; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th { background: #222; color: #fff; border: 1px solid #222; padding: 8px; }
        td { border: 1px solid #d7dce0; padding: 7px; vertical-align: top; }
        tfoot td { background: #f1f3f5; font-weight: bold; }
        .num { text-align: left; direction: ltr; white-space: nowrap; }
        .center { text-align: center; }
        .signatures { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-top: 35px; }
        .sig { border-top: 1px solid #222; padding-top: 8px; text-align: center; font-size: 13px; }
        .footer { margin-top: 18px; font-size: 11px; color: #777; text-align: center; }
        @media print {
            body { background: #fff; }
            .top-actions { display: none; }
            .page { width: auto; min-height: auto; margin: 0; padding: 12mm; box-shadow: none; }
            @page { size: A4; margin: 10mm; }
        }
    </style>
</head>
<body>
    <div class="top-actions">
        <button class="btn btn-print" onclick="window.print()">🖨️ طباعة</button>
        <a class="btn btn-back" href="journal_entry_details.php?id=<?= (int)$id ?>">رجوع للتفاصيل</a>
    </div>

    <div class="page">
        <div class="header">
            <div class="company">
                <h2>النظام المحاسبي</h2>
                <p>سند قيد يومية</p>
            </div>
            <div>
                <div>تاريخ الطباعة: <?= date('Y-m-d H:i') ?></div>
            </div>
        </div>

        <div class="title">
            <h1>قيد يومية</h1>
        </div>

        <div class="meta">
            <div class="box"><span class="label">رقم القيد</span><span class="value"><?= htmlspecialchars($entryNo) ?></span></div>
            <div class="box"><span class="label">تاريخ القيد</span><span class="value"><?= htmlspecialchars($entry['entry_date'] ?? '') ?></span></div>
            <div class="box"><span class="label">الحالة</span><span class="value"><?= htmlspecialchars($entry['status'] ?? '-') ?></span></div>
            <div class="box"><span class="label">المرجع</span><span class="value"><?= htmlspecialchars($entry['reference_type'] ?? '-') ?></span></div>
        </div>

        <div class="statement">
            <div class="label">البيان</div>
            <div><?= nl2br(htmlspecialchars($entry['description'] ?? '')) ?></div>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width:35px">#</th>
                    <th style="width:95px">رقم الحساب</th>
                    <th>اسم الحساب</th>
                    <th>مركز التكلفة</th>
                    <th>البيان</th>
                    <th style="width:95px">مدين</th>
                    <th style="width:95px">دائن</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($lines)): ?>
                    <tr><td colspan="7" class="center">لا توجد سطور لهذا القيد</td></tr>
                <?php endif; ?>
                <?php foreach ($lines as $i => $line): ?>
                    <tr>
                        <td class="center"><?= $i + 1 ?></td>
                        <td><?= htmlspecialchars($line['account_code'] ?? '') ?></td>
                        <td><?= htmlspecialchars($line['account_name_ar'] ?? '') ?></td>
                        <td><?= htmlspecialchars($line['cost_center_name'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($line['description'] ?? '') ?></td>
                        <td class="num"><?= printMoneyValue($line['debit'] ?? 0) ?></td>
                        <td class="num"><?= printMoneyValue($line['credit'] ?? 0) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5" class="center">الإجمالي</td>
                    <td class="num"><?= printMoneyValue($totalDebit) ?></td>
                    <td class="num"><?= printMoneyValue($totalCredit) ?></td>
                </tr>
            </tfoot>
        </table>

        <div class="signatures">
            <div class="sig">أعده</div>
            <div class="sig">راجعه</div>
            <div class="sig">اعتمده</div>
        </div>

        <div class="footer">
            تم إنشاء هذا السند من النظام المحاسبي
        </div>
    </div>

    <script>
        window.addEventListener('load', function () {
            const params = new URLSearchParams(window.location.search);
            if (params.get('auto') === '1') window.print();
        });
    </script>
</body>
</html>
