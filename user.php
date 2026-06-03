<?php
require_once 'config/database.php';

// تعيين كلمة المرور الجديدة
$new_password = '123456';
$hashed = password_hash($new_password, PASSWORD_DEFAULT);

$db->query("UPDATE " . DB_PREFIX . "users SET password = ? WHERE username = 'admin'", [$hashed]);

echo "تم تغيير كلمة مرور admin إلى 123456 بنجاح. <a href='login.php'>تسجيل الدخول</a>";
