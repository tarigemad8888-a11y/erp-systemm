<?php
require_once '../../includes/functions.php';
requireLogin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id > 0) {
    try {
        $db->delete('journal_entries', 'id = ?', [$id]);
        $_SESSION['success'] = 'تم حذف القيد بنجاح';
    } catch (Exception $e) {
        $_SESSION['error'] = 'تعذر حذف القيد: ' . $e->getMessage();
    }
}
header('Location: journal_entries.php');
exit;
