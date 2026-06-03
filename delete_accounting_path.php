<?php
require_once '../../includes/functions.php';
requireLogin();
$id = (int)($_GET['id'] ?? 0);
$groupId = (int)($_GET['group_id'] ?? 0);
if ($id > 0) {
    try { $db->query("DELETE FROM " . DB_PREFIX . "accounting_paths WHERE id = ?", [$id]); $_SESSION['success']='تم حذف المسار'; }
    catch (Exception $e) { $_SESSION['error']='خطأ: '.$e->getMessage(); }
}
header('Location: accounting_paths.php?group_id=' . $groupId); exit;
?>
