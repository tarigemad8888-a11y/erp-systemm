<?php
require_once '../../../includes/functions.php';
requireLogin();
$prefix=DB_PREFIX;
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function money($v){return number_format((float)$v,2);}
$pageTitle='كشف حساب';
include '../../../includes/header.php';
?>
<div class="container-fluid">

<?php $account=$_GET['account_id'] ?? ''; $from=$_GET['from'] ?? date('Y-01-01'); $to=$_GET['to'] ?? date('Y-m-d'); ?>
<h4 class="mb-3">📋 كشف حساب</h4><form class="card mb-3"><div class="card-body row g-2"><div class="col-md-4"><select name="account_id" class="form-select"><option value="">اختر الحساب</option><?php foreach($db->fetchAll("SELECT id,account_code,account_name_ar FROM {$prefix}chart_of_accounts ORDER BY account_code") as $a): ?><option value="<?=h($a['id'])?>" <?=$account==$a['id']?'selected':''?>><?=h($a['account_code'].' - '.$a['account_name_ar'])?></option><?php endforeach; ?></select></div><div class="col-md-2"><input type="date" name="from" value="<?=h($from)?>" class="form-control"></div><div class="col-md-2"><input type="date" name="to" value="<?=h($to)?>" class="form-control"></div><div class="col-md-2"><button class="btn btn-primary">عرض</button></div></div></form>
<?php if($account): $rows=$db->fetchAll("SELECT e.entry_date,e.entry_no,l.description,l.debit,l.credit FROM {$prefix}journal_entry_lines l JOIN {$prefix}journal_entries e ON e.id=l.journal_entry_id WHERE l.account_id=? AND e.entry_date BETWEEN ? AND ? ORDER BY e.entry_date,e.id",[$account,$from,$to]); $bal=0; ?><div class="card"><div class="card-body table-responsive"><table class="table table-bordered table-sm"><thead><tr><th>التاريخ</th><th>رقم القيد</th><th>البيان</th><th>مدين</th><th>دائن</th><th>الرصيد</th></tr></thead><tbody><?php foreach($rows as $r): $bal += $r['debit']-$r['credit']; ?><tr><td><?=h($r['entry_date'])?></td><td><?=h($r['entry_no'])?></td><td><?=h($r['description'])?></td><td><?=money($r['debit'])?></td><td><?=money($r['credit'])?></td><td><?=money($bal)?></td></tr><?php endforeach; ?></tbody></table></div></div><?php endif; ?>

</div>
<?php include '../../../includes/footer.php'; ?>
