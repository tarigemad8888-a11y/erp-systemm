<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
header('Location: /erp_system/modules/accounts/financial_management.php');
exit;
