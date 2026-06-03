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

<?php $pageTitle = 'سندات الصرف'; include '../../includes/header.php'; ?>
<div class="container-fluid">

<?php
$msg=''; $err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  $amount=(float)$_POST['amount']; $main=$_POST['main_account_id']; $other=$_POST['other_account_id'];
  $entryNo='payment-'.date('Ymd-His');
  $db->query("INSERT INTO {$prefix}journal_entries (entry_no,entry_date,reference_type,description,created_by) VALUES (?,?,?,?,?)",[$entryNo,$_POST['entry_date'],'payment',$_POST['description'],$_SESSION['user_id'] ?? null]);
  $eid=$db->getConnection()->lastInsertId();
  if('credit'==='debit'){ $lines=[[$main,$amount,0],[$other,0,$amount]]; } else { $lines=[[$other,$amount,0],[$main,0,$amount]]; }
  foreach($lines as $l){$db->query("INSERT INTO {$prefix}journal_entry_lines (journal_entry_id,account_id,debit,credit,description,cost_center_id) VALUES (?,?,?,?,?,?)",[$eid,$l[0],$l[1],$l[2],$_POST['description'],$_POST['cost_center_id'] ?: null]);}
  $msg='تم إنشاء القيد رقم '.$eid;
 }catch(Exception $e){$err=$e->getMessage();}
}
?>
<h4 class="mb-3">سندات الصرف</h4><?php if($msg): ?><div class="alert alert-success"><?= h($msg) ?></div><?php endif; ?><?php if($err): ?><div class="alert alert-danger"><?= h($err) ?></div><?php endif; ?>
<form method="post" class="card"><div class="card-body"><div class="row g-3"><div class="col-md-3"><label>التاريخ</label><input type="date" name="entry_date" value="<?= date('Y-m-d') ?>" class="form-control"></div><div class="col-md-3"><label>المبلغ</label><input type="number" step="0.01" name="amount" class="form-control" required></div><div class="col-md-3"><label>حساب الصندوق/البنك</label><select name="main_account_id" class="form-select" required><?= accountOptions($db,$prefix) ?></select></div><div class="col-md-3"><label>الحساب المقابل</label><select name="other_account_id" class="form-select" required><?= accountOptions($db,$prefix) ?></select></div><div class="col-md-3"><label>مركز التكلفة</label><select name="cost_center_id" class="form-select"><?= costCenterOptions($db,$prefix) ?></select></div><div class="col-md-9"><label>البيان</label><input name="description" class="form-control" required></div></div><button class="btn btn-primary mt-3">حفظ السند والقيد</button></div></form>

</div>
<?php include '../../includes/footer.php'; ?>
