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

<?php $pageTitle = 'ميزانية الفروع والمحطات'; include '../../includes/header.php'; ?>
<div class="container-fluid">
<h4 class="mb-3">🏦 ميزانية الفروع والمحطات</h4><div class="card"><div class="card-body">تعتمد ميزانية كل محطة على مراكز التكلفة. افتح تقرير أداء الفروع لمعرفة المدين والدائن والصافي لكل محطة.</div></div>
</div>
<?php include '../../includes/footer.php'; ?>
