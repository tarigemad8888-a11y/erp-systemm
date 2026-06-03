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

<?php $pageTitle = 'إعدادات ربط محاسبة الوقود'; include '../../includes/header.php'; ?>
<div class="container-fluid">

<?php require_once 'fuel_accounting_bridge.php'; ensureFuelAccountingTables($db,$prefix);
$labels=['cash_account'=>'حساب النقد الافتراضي','fuel_sales_revenue'=>'حساب إيرادات الوقود','fuel_inventory'=>'حساب مخزون الوقود','fuel_cogs'=>'حساب تكلفة مبيعات الوقود','vat_output'=>'ضريبة مخرجات','vat_input'=>'ضريبة مدخلات','fuel_purchase'=>'حساب مشتريات الوقود','shortage_expense'=>'مصروف عجز الوقود','surplus_revenue'=>'إيراد زيادة الوقود'];
if($_SERVER['REQUEST_METHOD']==='POST'){
 foreach($labels as $k=>$label){$acc=$_POST[$k] ?: null; $db->query("INSERT INTO {$prefix}fuel_accounting_settings (setting_key,account_id,notes) VALUES (?,?,?) ON DUPLICATE KEY UPDATE account_id=VALUES(account_id), notes=VALUES(notes)",[$k,$acc,$label]);}
 header('Location: fuel_accounting_settings.php?saved=1'); exit;
}
$current=[]; foreach($db->fetchAll("SELECT * FROM {$prefix}fuel_accounting_settings") as $r){$current[$r['setting_key']]=$r['account_id'];}
?>
<h4 class="mb-3">⛽ إعدادات ربط محاسبة الوقود</h4>
<?php if(isset($_GET['saved'])): ?><div class="alert alert-success">تم حفظ الربط بنجاح.</div><?php endif; ?>
<form method="post" class="card"><div class="card-body"><div class="row g-3">
<?php foreach($labels as $k=>$label): ?><div class="col-md-6"><label class="form-label"><?= h($label) ?></label><select name="<?= h($k) ?>" class="form-select"><?= accountOptions($db,$prefix,$current[$k] ?? null) ?></select></div><?php endforeach; ?>
</div><div class="mt-3"><button class="btn btn-primary">حفظ الإعدادات</button></div></div></form>

</div>
<?php include '../../includes/footer.php'; ?>
