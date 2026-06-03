<?php
// بدء الجلسة (إذا كان النظام يستخدمها)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// تحديد المسار الأساسي للمشروع (نصعد مستويين من modules/accounts إلى جذر erp_system)
define('ROOT_PATH', dirname(__DIR__, 2) . '/');

// تضمين ملف الإعدادات الأساسية (إذا وجد)
$config_file = ROOT_PATH . 'includes/config.php';
if (file_exists($config_file)) {
    require_once $config_file;
}

// تضمين ملف الرأس (header) الذي يحتوي على القائمة الجانبية
// هذا الملف هو المسؤول عن عرض القائمة الجانبية بشكل ثابت
$header_file = ROOT_PATH . 'includes/header.php';
if (!file_exists($header_file)) {
    // محاولة مسار بديل (في حالة اختلاف الهيكل)
    $header_file = ROOT_PATH . 'inc/header.php';
}
if (!file_exists($header_file)) {
    die('خطأ: لم يتم العثور على ملف الرأس (header.php). تأكد من المسار.');
}
require_once $header_file;
?>

<!-- ========== بداية محتوى صفحة حركة الحسابات (أزرار الوصول السريع) ========== -->
<div class="content-wrapper" style="padding: 20px; background: #f4f6f9;">
    <div class="container-fluid">
        <!-- عنوان الصفحة بنفس نمط التهيئة المحاسبية -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm" style="background: linear-gradient(135deg, #0f766e, #14b8a6); border-radius: 20px;">
                    <div class="card-body text-white">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-arrow-left-right fs-1 me-3"></i>
                            <div>
                                <h2 class="mb-0">أزرار الوصول السريع - حركة الحسابات</h2>
                                <p class="mb-0 mt-1 opacity-75">اختر العملية التي تريد تنفيذها بالضغط على الزر المخصص</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- شبكة البطاقات (الأزرار) -->
        <div class="row g-4">
            <!-- الرصيد الافتتاحي -->
            <div class="col-md-6 col-lg-4 col-xl-3">
                <div class="card h-100 text-center shadow-sm border-0 transition-card" style="border-radius: 20px;">
                    <div class="card-body">
                        <div class="rounded-circle bg-success bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width: 70px; height: 70px;">
                            <i class="bi bi-flag fs-1 text-success"></i>
                        </div>
                        <h5 class="card-title fw-bold">الرصيد الافتتاحي</h5>
                        <p class="card-text text-muted small">إدخال أو تعديل الأرصدة الافتتاحية للحسابات</p>
                        <a href="opening_balances.php" class="btn btn-sm btn-outline-success rounded-pill px-4">انتقال <i class="bi bi-arrow-left"></i></a>
                    </div>
                </div>
            </div>
            <!-- قيود يومية -->
            <div class="col-md-6 col-lg-4 col-xl-3">
                <div class="card h-100 text-center shadow-sm border-0 transition-card" style="border-radius: 20px;">
                    <div class="card-body">
                        <div class="rounded-circle bg-primary bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width: 70px; height: 70px;">
                            <i class="bi bi-journal-text fs-1 text-primary"></i>
                        </div>
                        <h5 class="card-title fw-bold">قيود يومية</h5>
                        <p class="card-text text-muted small">إدخال وعرض القيود اليومية المحاسبية</p>
                        <a href="journal_entries.php" class="btn btn-sm btn-outline-primary rounded-pill px-4">انتقال <i class="bi bi-arrow-left"></i></a>
                    </div>
                </div>
            </div>
            <!-- سندات القبض -->
            <div class="col-md-6 col-lg-4 col-xl-3">
                <div class="card h-100 text-center shadow-sm border-0 transition-card" style="border-radius: 20px;">
                    <div class="card-body">
                        <div class="rounded-circle bg-info bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width: 70px; height: 70px;">
                            <i class="bi bi-box-arrow-in-down fs-1 text-info"></i>
                        </div>
                        <h5 class="card-title fw-bold">سندات القبض</h5>
                        <p class="card-text text-muted small">تسجيل وإدارة سندات القبض النقدية والبنكية</p>
                        <a href="receipt_vouchers.php" class="btn btn-sm btn-outline-info rounded-pill px-4">انتقال <i class="bi bi-arrow-left"></i></a>
                    </div>
                </div>
            </div>
            <!-- سندات الصرف -->
            <div class="col-md-6 col-lg-4 col-xl-3">
                <div class="card h-100 text-center shadow-sm border-0 transition-card" style="border-radius: 20px;">
                    <div class="card-body">
                        <div class="rounded-circle bg-warning bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width: 70px; height: 70px;">
                            <i class="bi bi-box-arrow-up fs-1 text-warning"></i>
                        </div>
                        <h5 class="card-title fw-bold">سندات الصرف</h5>
                        <p class="card-text text-muted small">تسجيل وإدارة سندات الصرف النقدية والبنكية</p>
                        <a href="payment_vouchers.php" class="btn btn-sm btn-outline-warning rounded-pill px-4">انتقال <i class="bi bi-arrow-left"></i></a>
                    </div>
                </div>
            </div>
            <!-- طلب سند قبض -->
            <div class="col-md-6 col-lg-4 col-xl-3">
                <div class="card h-100 text-center shadow-sm border-0 transition-card" style="border-radius: 20px;">
                    <div class="card-body">
                        <div class="rounded-circle bg-secondary bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width: 70px; height: 70px;">
                            <i class="bi bi-inbox fs-1 text-secondary"></i>
                        </div>
                        <h5 class="card-title fw-bold">طلب سند قبض</h5>
                        <p class="card-text text-muted small">تقديم طلب سند قبض للمراجعة والاعتماد</p>
                        <a href="request_receipt.php" class="btn btn-sm btn-outline-secondary rounded-pill px-4">انتقال <i class="bi bi-arrow-left"></i></a>
                    </div>
                </div>
            </div>
            <!-- طلب سند صرف -->
            <div class="col-md-6 col-lg-4 col-xl-3">
                <div class="card h-100 text-center shadow-sm border-0 transition-card" style="border-radius: 20px;">
                    <div class="card-body">
                        <div class="rounded-circle bg-danger bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width: 70px; height: 70px;">
                            <i class="bi bi-send fs-1 text-danger"></i>
                        </div>
                        <h5 class="card-title fw-bold">طلب سند صرف</h5>
                        <p class="card-text text-muted small">تقديم طلب سند صرف للمراجعة والاعتماد</p>
                        <a href="request_payment.php" class="btn btn-sm btn-outline-danger rounded-pill px-4">انتقال <i class="bi bi-arrow-left"></i></a>
                    </div>
                </div>
            </div>
            <!-- ميزانية الفروع -->
            <div class="col-md-6 col-lg-4 col-xl-3">
                <div class="card h-100 text-center shadow-sm border-0 transition-card" style="border-radius: 20px;">
                    <div class="card-body">
                        <div class="rounded-circle bg-dark bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width: 70px; height: 70px;">
                            <i class="bi bi-bank fs-1 text-dark"></i>
                        </div>
                        <h5 class="card-title fw-bold">ميزانية الفروع</h5>
                        <p class="card-text text-muted small">إعداد ومتابعة ميزانيات الفروع المختلفة</p>
                        <a href="branch_budgets.php" class="btn btn-sm btn-outline-dark rounded-pill px-4">انتقال <i class="bi bi-arrow-left"></i></a>
                    </div>
                </div>
            </div>
            <!-- تحديث بيانات الحركة -->
            <div class="col-md-6 col-lg-4 col-xl-3">
                <div class="card h-100 text-center shadow-sm border-0 transition-card" style="border-radius: 20px;">
                    <div class="card-body">
                        <div class="rounded-circle bg-success bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width: 70px; height: 70px;">
                            <i class="bi bi-arrow-clockwise fs-1 text-success"></i>
                        </div>
                        <h5 class="card-title fw-bold">تحديث بيانات الحركة</h5>
                        <p class="card-text text-muted small">تحديث وإعادة حساب الأرصدة والحركات</p>
                        <a href="update_movements.php" class="btn btn-sm btn-outline-success rounded-pill px-4">انتقال <i class="bi bi-arrow-left"></i></a>
                    </div>
                </div>
            </div>
            <!-- الإشعارات الإلكترونية -->
            <div class="col-md-6 col-lg-4 col-xl-3">
                <div class="card h-100 text-center shadow-sm border-0 transition-card" style="border-radius: 20px;">
                    <div class="card-body">
                        <div class="rounded-circle bg-primary bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width: 70px; height: 70px;">
                            <i class="bi bi-bell fs-1 text-primary"></i>
                        </div>
                        <h5 class="card-title fw-bold">الإشعارات الإلكترونية</h5>
                        <p class="card-text text-muted small">إدارة الإشعارات والتنبيهات للنظام</p>
                        <a href="electronic_notices.php" class="btn btn-sm btn-outline-primary rounded-pill px-4">انتقال <i class="bi bi-arrow-left"></i></a>
                    </div>
                </div>
            </div>
            <!-- مطابقة البنوك -->
            <div class="col-md-6 col-lg-4 col-xl-3">
                <div class="card h-100 text-center shadow-sm border-0 transition-card" style="border-radius: 20px;">
                    <div class="card-body">
                        <div class="rounded-circle bg-info bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width: 70px; height: 70px;">
                            <i class="bi bi-bank2 fs-1 text-info"></i>
                        </div>
                        <h5 class="card-title fw-bold">مطابقة البنوك</h5>
                        <p class="card-text text-muted small">تسوية كشوف البنوك مع حركة الحسابات البنكية</p>
                        <a href="bank_reconciliation.php" class="btn btn-sm btn-outline-info rounded-pill px-4">انتقال <i class="bi bi-arrow-left"></i></a>
                    </div>
                </div>
            </div>
        </div>

        <!-- شريط معلومات إضافي -->
        <div class="row mt-5">
            <div class="col-12 text-center">
                <p class="text-muted small">
                    <i class="bi bi-info-circle"></i> يمكنك أيضاً الوصول إلى هذه الصفحات من خلال القائمة الجانبية ← حركة الحسابات ← اختر العنصر المطلوب.
                </p>
            </div>
        </div>
    </div>
</div>

<style>
    /* تأثير حركة عند المرور على البطاقات */
    .transition-card {
        transition: all 0.3s ease;
        cursor: pointer;
    }
    .transition-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 20px 30px -12px rgba(0,0,0,0.2) !important;
    }
    /* تحسين ألوان الأزرار عند التمرير */
    .btn-outline-success:hover,
    .btn-outline-primary:hover,
    .btn-outline-info:hover,
    .btn-outline-warning:hover,
    .btn-outline-secondary:hover,
    .btn-outline-danger:hover,
    .btn-outline-dark:hover {
        color: white !important;
    }
    .btn-outline-success:hover { background-color: #0f766e; border-color: #0f766e; }
    .btn-outline-primary:hover { background-color: #0d6efd; border-color: #0d6efd; }
    .btn-outline-info:hover { background-color: #0dcaf0; border-color: #0dcaf0; }
    .btn-outline-warning:hover { background-color: #ffc107; border-color: #ffc107; }
    .btn-outline-secondary:hover { background-color: #6c757d; border-color: #6c757d; }
    .btn-outline-danger:hover { background-color: #dc3545; border-color: #dc3545; }
    .btn-outline-dark:hover { background-color: #212529; border-color: #212529; }
</style>

<?php
// تضمين ملف التذييل (footer) الخاص بالنظام
$footer_file = ROOT_PATH . 'includes/footer.php';
if (!file_exists($footer_file)) {
    $footer_file = ROOT_PATH . 'inc/footer.php';
}
if (file_exists($footer_file)) {
    require_once $footer_file;
} else {
    // إغلاق الصفحة بشكل آمن إذا لم يوجد footer
    echo '</div></body></html>';
}
?>