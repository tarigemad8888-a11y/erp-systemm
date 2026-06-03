<?php
require_once '../../../includes/functions.php';
requireLogin();
$prefix=DB_PREFIX;
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function money($v){return number_format((float)$v,2);}
$pageTitle='القوائم المالية';
include '../../../includes/header.php';
?>
<div class="container-fluid">

<h4 class="mb-3">📑 القوائم المالية</h4><div class="row g-3"><div class="col-md-4"><a class="btn btn-outline-primary w-100" href="trial_balance.php">ميزان المراجعة</a></div><div class="col-md-4"><a class="btn btn-outline-primary w-100" href="profit_loss.php">قائمة الأرباح والخسائر</a></div><div class="col-md-4"><a class="btn btn-outline-primary w-100" href="balance_sheet.php">الميزانية العمومية</a></div></div>

</div>
<?php include '../../../includes/footer.php'; ?>
