<?php
require_once "../../includes/functions.php";
requireLogin();
$pageTitle = getPageTitle();
include "../../includes/header.php";
?>
<div class="container-fluid">
    <h4><?= $pageTitle ?></h4>
    <div class="card"><div class="card-body">قيد التطوير</div></div>
</div>
<?php include "../../includes/footer.php"; ?>