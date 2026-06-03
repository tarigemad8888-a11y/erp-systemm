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

<?php $pageTitle = 'تسجيل وردية وقود مع قيد تلقائي'; include '../../includes/header.php'; ?>
<div class="container-fluid">

<?php require_once 'fuel_accounting_bridge.php'; ensureFuelAccountingTables($db,$prefix);
$msg=''; $err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  $data=['sale_date'=>$_POST['sale_date'],'branch_id'=>$_POST['branch_id'] ?: null,'cost_center_id'=>$_POST['cost_center_id'] ?: null,'fuel_type'=>$_POST['fuel_type'],'quantity'=>$_POST['quantity'] ?: 0,'unit_price'=>$_POST['unit_price'] ?: 0,'total_amount'=>$_POST['total_amount'],'vat_amount'=>$_POST['vat_amount'] ?: 0,'payment_method_id'=>$_POST['payment_method_id'] ?: null,'notes'=>$_POST['notes'] ?? ''];
  $entryId=createFuelSaleEntry($db,$prefix,$data);
  $db->query("INSERT INTO {$prefix}fuel_daily_sales (sale_date,branch_id,cost_center_id,fuel_type,quantity,unit_price,total_amount,vat_amount,payment_method_id,journal_entry_id,notes) VALUES (?,?,?,?,?,?,?,?,?,?,?)",[$data['sale_date'],$data['branch_id'],$data['cost_center_id'],$data['fuel_type'],$data['quantity'],$data['unit_price'],$data['total_amount'],$data['vat_amount'],$data['payment_method_id'],$entryId,$data['notes']]);
  $msg='تم تسجيل وردية الوقود وإنشاء القيد رقم '.$entryId;
 }catch(Exception $e){$err=$e->getMessage();}
}
$methods=tableExists($db,"{$prefix}payment_methods")?$db->fetchAll("SELECT * FROM {$prefix}payment_methods ORDER BY id"):[];
$sales=$db->fetchAll("SELECT s.*, p.name_ar payment_name FROM {$prefix}fuel_daily_sales s LEFT JOIN {$prefix}payment_methods p ON p.id=s.payment_method_id ORDER BY s.id DESC LIMIT 30");
?>
<h4 class="mb-3">⛽ تسجيل وردية وقود مع قيد تلقائي</h4>
<?php if($msg): ?><div class="alert alert-success"><?= h($msg) ?></div><?php endif; ?><?php if($err): ?><div class="alert alert-danger"><?= h($err) ?></div><?php endif; ?>
<form method="post" class="card mb-3"><div class="card-body"><div class="row g-3">
 <div class="col-md-3"><label class="form-label">التاريخ</label><input type="date" name="sale_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
 <div class="col-md-3"><label class="form-label">نوع الوقود</label><input name="fuel_type" class="form-control" placeholder="بنزين 91 / 95 / ديزل" required></div>
 <div class="col-md-2"><label class="form-label">الكمية</label><input type="number" step="0.001" name="quantity" id="qty" class="form-control"></div>
 <div class="col-md-2"><label class="form-label">سعر الوحدة</label><input type="number" step="0.0001" name="unit_price" id="price" class="form-control"></div>
 <div class="col-md-2"><label class="form-label">الإجمالي</label><input type="number" step="0.01" name="total_amount" id="total" class="form-control" required></div>
 <div class="col-md-3"><label class="form-label">الضريبة</label><input type="number" step="0.01" name="vat_amount" class="form-control" value="0"></div>
 <div class="col-md-3"><label class="form-label">طريقة الدفع</label><select name="payment_method_id" class="form-select"><option value="">افتراضي</option><?php foreach($methods as $m): ?><option value="<?= h($m['id']) ?>"><?= h($m['name_ar'] ?? '') ?></option><?php endforeach; ?></select></div>
 <div class="col-md-3"><label class="form-label">مركز التكلفة / المحطة</label><select name="cost_center_id" class="form-select"><?= costCenterOptions($db,$prefix) ?></select></div>
 <div class="col-md-3"><label class="form-label">الفرع</label><input name="branch_id" class="form-control" placeholder="رقم الفرع إن وجد"></div>
 <div class="col-md-12"><label class="form-label">ملاحظات</label><input name="notes" class="form-control"></div>
</div><div class="mt-3"><button class="btn btn-primary">حفظ وإنشاء القيد</button></div></div></form>
<div class="card"><div class="card-header">آخر ورديات الوقود</div><div class="card-body table-responsive"><table class="table table-bordered table-sm"><thead><tr><th>التاريخ</th><th>الوقود</th><th>الكمية</th><th>الإجمالي</th><th>الضريبة</th><th>الدفع</th><th>القيد</th></tr></thead><tbody><?php foreach($sales as $s): ?><tr><td><?= h($s['sale_date']) ?></td><td><?= h($s['fuel_type']) ?></td><td><?= h($s['quantity']) ?></td><td><?= money($s['total_amount']) ?></td><td><?= money($s['vat_amount']) ?></td><td><?= h($s['payment_name']) ?></td><td><?= h($s['journal_entry_id']) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<script>['qty','price'].forEach(id=>document.getElementById(id).addEventListener('input',()=>{let q=parseFloat(qty.value||0),p=parseFloat(price.value||0); if(q&&p) total.value=(q*p).toFixed(2);}));</script>

</div>
<?php include '../../includes/footer.php'; ?>
