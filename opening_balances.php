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

<?php $pageTitle = 'الأرصدة الافتتاحية'; include '../../includes/header.php'; ?>
<div class="container-fluid">

<?php
if($_SERVER['REQUEST_METHOD']==='POST'){
 $db->query("INSERT INTO {$prefix}opening_balances (account_id,branch_id,debit,credit,fiscal_year,entry_date,notes) VALUES (?,?,?,?,?,?,?)",[$_POST['account_id'],$_POST['branch_id'] ?: null,$_POST['debit'] ?: 0,$_POST['credit'] ?: 0,$_POST['fiscal_year'],$_POST['entry_date'],$_POST['notes'] ?? '']);
 header('Location: opening_balances.php?saved=1'); exit;
}
$rows=$db->fetchAll("SELECT ob.*, a.account_code,a.account_name_ar FROM {$prefix}opening_balances ob JOIN {$prefix}chart_of_accounts a ON a.id=ob.account_id ORDER BY ob.fiscal_year DESC, a.account_code");
?>
<h4 class="mb-3">🏁 الأرصدة الافتتاحية</h4><?php if(isset($_GET['saved'])): ?><div class="alert alert-success">تم الحفظ.</div><?php endif; ?>
<form method="post" class="card mb-3"><div class="card-body"><div class="row g-3"><div class="col-md-4"><label>الحساب</label><select name="account_id" class="form-select" required><?= accountOptions($db,$prefix) ?></select></div><div class="col-md-2"><label>السنة</label><input name="fiscal_year" class="form-control" value="<?= date('Y') ?>" required></div><div class="col-md-2"><label>التاريخ</label><input type="date" name="entry_date" class="form-control" value="<?= date('Y-m-d') ?>"></div><div class="col-md-2"><label>مدين</label><input type="number" step="0.01" name="debit" class="form-control" value="0"></div><div class="col-md-2"><label>دائن</label><input type="number" step="0.01" name="credit" class="form-control" value="0"></div><div class="col-md-3"><label>رقم الفرع</label><input name="branch_id" class="form-control"></div><div class="col-md-9"><label>ملاحظات</label><input name="notes" class="form-control"></div></div><button class="btn btn-primary mt-3">حفظ</button></div></form>
<div class="card"><div class="card-body table-responsive"><table class="table table-bordered table-sm"><thead><tr><th>السنة</th><th>الحساب</th><th>مدين</th><th>دائن</th><th>التاريخ</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?= h($r['fiscal_year']) ?></td><td><?= h($r['account_code'].' - '.$r['account_name_ar']) ?></td><td><?= money($r['debit']) ?></td><td><?= money($r['credit']) ?></td><td><?= h($r['entry_date']) ?></td></tr><?php endforeach; ?></tbody></table></div></div>

</div>
<?php include '../../includes/footer.php'; ?>
