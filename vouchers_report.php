<?php
require_once '../../../includes/functions.php';
requireLogin();
$prefix=DB_PREFIX;
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function money($v){return number_format((float)$v,2);}
$pageTitle='تقرير السندات';
include '../../../includes/header.php';
?>
<div class="container-fluid">

<?php $rows=$db->fetchAll("SELECT * FROM {$prefix}journal_entries WHERE reference_type IN ('receipt','payment') ORDER BY entry_date DESC,id DESC LIMIT 200"); ?>
<h4 class="mb-3">📥📤 تقرير السندات</h4><div class="card"><div class="card-body table-responsive"><table class="table table-bordered table-sm"><thead><tr><th>التاريخ</th><th>النوع</th><th>رقم القيد</th><th>البيان</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?=h($r['entry_date'])?></td><td><?=h($r['reference_type'])?></td><td><?=h($r['entry_no'])?></td><td><?=h($r['description'])?></td></tr><?php endforeach; ?></tbody></table></div></div>

</div>
<?php include '../../../includes/footer.php'; ?>
