<?php
session_start();
require_once __DIR__ . '/../config/database.php';

function isLoggedIn() {
    return true;
}

function requireLogin() {
    return true;
}

function getCurrentUser() {
    return null;
}

function formatNumber($num, $decimals = 2) {
    return number_format($num, $decimals, '.', ',');
}

function getPageTitle() {
    $page = basename($_SERVER['PHP_SELF'], '.php');
    $titles = [
        'index' => 'الرئيسية - Dashboard',
        'chart_of_accounts' => 'الدليل المحاسبي',
        'chart_of_accounts_report' => 'تقرير الدليل المحاسبي',
        'account_detail' => 'تفاصيل الحساب',
        'cost_centers' => 'مراكز التكلفة',
        'account_groups' => 'مجموعات العمليات',
        'analytical_accounts' => 'حسابات تحليلية',
        'payment_methods' => 'طرق الدفع',
        'journal_entries' => 'القيود اليومية',
        'trial_balance' => 'ميزان المراجعة',
        'balance_sheet' => 'الميزانية العمومية',
        'profit_loss' => 'قائمة الأرباح والخسائر',
        'link_accounts' => 'ربط الحسابات',
        'service_invoices' => 'الفواتير الخدمية',
        'accounting_paths' => 'المسارات المحاسبية',
        'auto_journal_entry' => 'توليد قيد تلقائي'
    ];
    return $titles[$page] ?? 'نظام إدارة الحسابات';
}

function getAccountLevelName($level) {
    $levels = [
        1 => 'رئيسي',
        2 => 'تجميعي',
        3 => 'فرعي',
        4 => 'تفصيلي',
        5 => 'تحليلي'
    ];
    return $levels[$level] ?? 'فرعي';
}

function getNatureName($nature) {
    return $nature == 'debit' ? 'مدين' : 'دائن';
}

function getReportTypeName($type) {
    return $type == 'balance_sheet' ? 'ميزانية عمومية' : 'قائمة الدخل';
}

function getAccountTypeName($type) {
    $types = [
        'main' => 'رئيسي',
        'group' => 'تجميعي',
        'sub' => 'فرعي',
        'detail' => 'تفصيلي',
        'analytical' => 'تحليلي'
    ];
    return $types[$type] ?? 'فرعي';
}

function getFiscalYears($start = 1990, $end = 2030) {
    $years = [];
    for ($y = $end; $y >= $start; $y--) {
        $years[] = $y;
    }
    return $years;
}

function generateEntryNo() {
    return 'ENT-' . date('Ymd') . '-' . rand(1000, 9999);
}

function getAccountLink($groupKey, $itemKey) {
    global $db;
    $link = $db->fetchOne("SELECT account_id FROM " . DB_PREFIX . "account_links WHERE group_key = ? AND item_key = ?", [$groupKey, $itemKey]);
    return $link['account_id'] ?? null;
}
?>