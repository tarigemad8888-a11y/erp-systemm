<?php
require_once '../../../includes/functions.php';
requireLogin();
$prefix=DB_PREFIX;
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function money($v){return number_format((float)$v,2);}
$pageTitle='تقرير القيود';
include '../../../includes/header.php';
?>
<div class="container-fluid">

<?php $from=$_GET['from'] ?? date('Y-01-01'); $to=$_GET['to'] ?? date('Y-m-d'); $rows=$db->fetchAll("SELECT e.entry_date,e.entry_no,e.description,a.account_code,a.account_name_ar,l.debit,l.credit FROM {$prefix}journal_entries e JOIN {$prefix}journal_entry_lines l ON l.journal_entry_id=e.id JOIN {$prefix}chart_of_accounts a ON a.id=l.account_id WHERE e.entry_date BETWEEN ? AND ? ORDER BY e.entry_date,e.id",[$from,$to]); ?>
<h4 class="mb-3">📝 تقرير القيود</h4><form class="card mb-3"><div class="card-body row g-2"><div class="col-md-3"><input type="date" name="from" value="<?=h($from)?>" class="form-control"></div><div class="col-md-3"><input type="date" name="to" value="<?=h($to)?>" class="form-control"></div><div class="col-md-2"><button class="btn btn-primary">عرض</button></div></div></form><div class="card"><div class="card-body table-responsive"><table class="table table-bordered table-sm"><thead><tr><th>التاريخ</th><th>القيد</th><th>الحساب</th><th>البيان</th><th>مدين</th><th>دائن</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?=h($r['entry_date'])?></td><td><?=h($r['entry_no'])?></td><td><?=h($r['account_code'].' - '.$r['account_name_ar'])?></td><td><?=h($r['description'])?></td><td><?=money($r['debit'])?></td><td><?=money($r['credit'])?></td></tr><?php endforeach; ?></tbody></table></div></div>

</div>
<?php include '../../../includes/footer.php'; ?>
