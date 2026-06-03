<?php
require_once '../../../includes/functions.php';
requireLogin();
$prefix=DB_PREFIX;
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function money($v){return number_format((float)$v,2);}
$pageTitle='أداء الفروع والمحطات';
include '../../../includes/header.php';
?>
<div class="container-fluid">

<?php $rows=$db->fetchAll("SELECT COALESCE(cc.name_ar,'بدون مركز') center_name, SUM(l.debit) debit, SUM(l.credit) credit FROM {$prefix}journal_entry_lines l LEFT JOIN {$prefix}cost_centers cc ON cc.id=l.cost_center_id GROUP BY cc.id,cc.name_ar ORDER BY center_name"); ?>
<h4 class="mb-3">📈 أداء الفروع والمحطات حسب مراكز التكلفة</h4><div class="card"><div class="card-body table-responsive"><table class="table table-bordered"><thead><tr><th>المحطة / مركز التكلفة</th><th>مدين</th><th>دائن</th><th>الصافي</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?=h($r['center_name'])?></td><td><?=money($r['debit'])?></td><td><?=money($r['credit'])?></td><td><?=money($r['debit']-$r['credit'])?></td></tr><?php endforeach; ?></tbody></table></div></div>

</div>
<?php include '../../../includes/footer.php'; ?>
