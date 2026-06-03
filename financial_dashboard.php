<?php
require_once '../../includes/functions.php';
requireLogin();
$prefix = DB_PREFIX;
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function money($v){ return number_format((float)$v,2); }
function tableExists($db,$table){ try{$db->fetchOne("SELECT 1 FROM `$table` LIMIT 1"); return true;}catch(Exception $e){return false;} }
function colExists($db,$table,$col){ try{$r=$db->fetchOne("SHOW COLUMNS FROM `$table` LIKE ?",[$col]); return (bool)$r;}catch(Exception $e){return false;} }
function accountOptions($db,$prefix,$selected=null){
    $rows=$db->fetchAll("SELECT id,account_code,account_name_ar FROM {$prefix}chart_of_accounts WHERE is_active=1 ORDER BY account_code");
    $html='<option value="">اختر الحساب</option>';
    foreach($rows as $r){$sel=((string)$selected===(string)$r['id'])?'selected':''; $html.='<option value="'.h($r['id']).'" '.$sel.'>'.h($r['account_code'].' - '.$r['account_name_ar']).'</option>';}
    return $html;
}
function costCenterOptions($db,$prefix,$selected=null){
    $rows=$db->fetchAll("SELECT id,code,name_ar FROM {$prefix}cost_centers ORDER BY code");
    $html='<option value="">بدون مركز تكلفة</option>';
    foreach($rows as $r){$sel=((string)$selected===(string)$r['id'])?'selected':''; $html.='<option value="'.h($r['id']).'" '.$sel.'>'.h($r['code'].' - '.$r['name_ar']).'</option>';}
    return $html;
}
?>

<?php $pageTitle = 'لوحة الإدارة المالية لمحطات الوقود'; include '../../includes/header.php'; ?>
<div class="container-fluid">

<?php
$accountsCount = $db->fetchOne("SELECT COUNT(*) c FROM {$prefix}chart_of_accounts")['c'] ?? 0;
$entriesCount = tableExists($db,"{$prefix}journal_entries") ? ($db->fetchOne("SELECT COUNT(*) c FROM {$prefix}journal_entries")['c'] ?? 0) : 0;
$debit = tableExists($db,"{$prefix}journal_entry_lines") ? ($db->fetchOne("SELECT COALESCE(SUM(debit),0) s FROM {$prefix}journal_entry_lines")['s'] ?? 0) : 0;
$credit = tableExists($db,"{$prefix}journal_entry_lines") ? ($db->fetchOne("SELECT COALESCE(SUM(credit),0) s FROM {$prefix}journal_entry_lines")['s'] ?? 0) : 0;
$methods = tableExists($db,"{$prefix}payment_methods") ? $db->fetchAll("SELECT * FROM {$prefix}payment_methods ORDER BY id") : [];
?>
<h4 class="mb-3">⛽ لوحة الإدارة المالية لمحطات الوقود</h4>
<div class="row g-3 mb-4">
 <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted">عدد الحسابات</div><h3><?= h($accountsCount) ?></h3></div></div></div>
 <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted">عدد القيود</div><h3><?= h($entriesCount) ?></h3></div></div></div>
 <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted">إجمالي المدين</div><h3><?= money($debit) ?></h3></div></div></div>
 <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted">إجمالي الدائن</div><h3><?= money($credit) ?></h3></div></div></div>
</div>
<div class="card mb-3"><div class="card-header bg-primary text-white">الربط المحاسبي المهم لنظام الوقود</div><div class="card-body">
 <div class="row g-2">
  <div class="col-md-3"><a class="btn btn-outline-primary w-100" href="chart_of_accounts.php">الدليل المحاسبي</a></div>
  <div class="col-md-3"><a class="btn btn-outline-primary w-100" href="fuel_accounting_settings.php">إعدادات ربط الوقود</a></div>
  <div class="col-md-3"><a class="btn btn-outline-primary w-100" href="fuel_daily_operations.php">تسجيل وردية وقود</a></div>
  <div class="col-md-3"><a class="btn btn-outline-primary w-100" href="journal_entries.php">القيود اليومية</a></div>
 </div>
</div></div>
<div class="card"><div class="card-header">طرق الدفع الحالية</div><div class="card-body table-responsive"><table class="table table-bordered table-sm"><thead><tr><th>#</th><th>الطريقة</th><th>نشطة</th></tr></thead><tbody>
<?php foreach($methods as $m): ?><tr><td><?= h($m['id']) ?></td><td><?= h($m['name_ar'] ?? $m['method_name_ar'] ?? '') ?></td><td><?= !empty($m['is_active'])?'نعم':'لا' ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>

</div>
<?php include '../../includes/footer.php'; ?>
