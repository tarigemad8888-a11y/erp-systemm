<?php
require_once '../../includes/functions.php';
requireLogin();
$pageTitle = 'التهيئة المحاسبية';
include '../../includes/header.php';

$setupItems = [
    // العناصر الأصلية
    ['title' => 'إعدادات الحسابات', 'subtitle' => 'إدارة الإعدادات العامة للنظام المحاسبي.', 'icon' => 'bi-sliders', 'url' => 'account_settings.php', 'tone' => 'blue'],
    ['title' => 'الدليل المحاسبي', 'subtitle' => 'إنشاء وإدارة شجرة الحسابات والحسابات التفصيلية.', 'icon' => 'bi-list-tree', 'url' => 'chart_of_accounts.php', 'tone' => 'green'],
    ['title' => 'مجموعات الحسابات', 'subtitle' => 'تصنيف الحسابات داخل مجموعات واضحة ومنظمة.', 'icon' => 'bi-boxes', 'url' => 'account_groups.php', 'tone' => 'orange'],
    ['title' => 'الحسابات التحليلية', 'subtitle' => 'تحليل العمليات حسب المحطة أو العميل أو النشاط.', 'icon' => 'bi-pie-chart', 'url' => 'analytical_accounts.php', 'tone' => 'violet'],
    ['title' => 'أدوار الحسابات', 'subtitle' => 'تحديد وظيفة كل حساب داخل القيود والمسارات.', 'icon' => 'bi-person-badge', 'url' => 'account_roles.php', 'tone' => 'cyan'],
    ['title' => 'ربط الحسابات', 'subtitle' => 'ربط الأدوار والمجموعات بالحسابات المناسبة.', 'icon' => 'bi-link-45deg', 'url' => 'link_accounts.php', 'tone' => 'red'],
    ['title' => 'طرق الدفع', 'subtitle' => 'إعداد النقد والبنوك والمحافظ وشركات الدفع.', 'icon' => 'bi-credit-card-2-front', 'url' => 'payment_methods.php', 'tone' => 'yellow'],
    ['title' => 'نسب طرق الدفع', 'subtitle' => 'ضبط نسب التوزيع والعمولات لكل طريقة دفع.', 'icon' => 'bi-percent', 'url' => 'payment_ratios.php', 'tone' => 'green'],
    ['title' => 'مراكز التكلفة', 'subtitle' => 'إدارة المراكز المالية وربطها بالمحطات والفروع.', 'icon' => 'bi-buildings', 'url' => 'cost_centers.php', 'tone' => 'violet'],
    ['title' => 'نوع العملية', 'subtitle' => 'تصنيف عمليات البيع والشراء والصرف والتحويل.', 'icon' => 'bi-file-earmark-text', 'url' => 'operation_types.php', 'tone' => 'blue'],
    ['title' => 'المسارات المحاسبية', 'subtitle' => 'تحديد الحساب المدين والدائن لكل عملية.', 'icon' => 'bi-diagram-3', 'url' => 'accounting_paths.php', 'tone' => 'orange'],
    ['title' => 'خيارات القيد التلقائي', 'subtitle' => 'إعداد إنشاء القيود المحاسبية بصورة آلية.', 'icon' => 'bi-magic', 'url' => 'operation_settings.php', 'tone' => 'cyan'],
    ['title' => 'الفواتير الخدمية', 'subtitle' => 'إدارة الفواتير الخدمية وربطها بالحسابات.', 'icon' => 'bi-file-earmark-text', 'url' => 'service_invoices.php', 'tone' => 'teal'],
    
    // العناصر الجديدة المضافة (من القائمة المنسدلة)
    ['title' => 'إدارة المسارات', 'subtitle' => 'إدارة مسارات القيود المحاسبية المتقدمة.', 'icon' => 'bi-diagram-2', 'url' => 'manage_account_paths.php', 'tone' => 'purple'],
    ['title' => 'قيد تلقائي', 'subtitle' => 'توليد القيود المحاسبية تلقائياً بناءً على العمليات.', 'icon' => 'bi-lightning-charge', 'url' => 'auto_journal_entry.php', 'tone' => 'pink'],
    ['title' => 'توزيع المصروفات المقدمة', 'subtitle' => 'توزيع المصروفات المقدمة على الفترات المالية.', 'icon' => 'bi-cash-stack', 'url' => 'expense_distribution.php', 'tone' => 'indigo'],
];
?>

<style>
.accounting-setup-page{
    direction:rtl;
    padding-bottom:26px;
}
.accounting-setup-head{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:16px;
    margin-bottom:18px;
}
.accounting-setup-breadcrumb{
    color:#64748b;
    font-size:13px;
    margin-bottom:6px;
}
.accounting-setup-title-wrap h3{
    margin:0;
    color:#0f172a;
    font-weight:900;
    letter-spacing:-.3px;
}
.accounting-setup-title-wrap p{
    margin:7px 0 0;
    color:#64748b;
    font-size:13px;
}
.accounting-setup-main-icon{
    width:56px;
    height:56px;
    border-radius:18px;
    display:flex;
    align-items:center;
    justify-content:center;
    background:#fff;
    color:#1d4ed8;
    font-size:26px;
    box-shadow:0 12px 28px rgba(15,23,42,.10);
    border:1px solid #e8eef8;
}
.accounting-setup-panel{
    border:1px solid #e6edf7;
    border-radius:20px;
    background:rgba(255,255,255,.92);
    box-shadow:0 16px 36px rgba(15,23,42,.08);
    padding:18px;
    margin-bottom:16px;
}
.accounting-dashboard-grid{
    display:grid;
    grid-template-columns:repeat(4,minmax(210px,1fr));
    gap:16px;
}
.accounting-card{
    position:relative;
    overflow:hidden;
    min-height:150px;
    padding:20px;
    border:1px solid #e6edf7;
    border-radius:18px;
    background:#fff;
    text-decoration:none;
    color:#0f172a;
    display:flex;
    flex-direction:column;
    justify-content:space-between;
    box-shadow:0 10px 24px rgba(15,23,42,.055);
    transition:.18s ease;
}
.accounting-card::before{
    content:"";
    position:absolute;
    inset:0;
    opacity:.72;
    pointer-events:none;
}
.accounting-card:hover{
    color:#0f172a;
    transform:translateY(-4px);
    border-color:#bfdbfe;
    box-shadow:0 18px 36px rgba(15,23,42,.12);
}
.accounting-card-content{
    position:relative;
    z-index:1;
}
.accounting-card-icon{
    width:62px;
    height:62px;
    border-radius:22px;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:28px;
    margin-bottom:15px;
    box-shadow:inset 0 0 0 1px rgba(255,255,255,.65);
}
.accounting-card-title{
    font-size:17px;
    font-weight:900;
    color:#0f172a;
    margin-bottom:8px;
}
.accounting-card-desc{
    color:#475569;
    font-size:13px;
    line-height:1.75;
    margin:0;
}
.accounting-card-footer{
    position:relative;
    z-index:1;
    display:flex;
    align-items:center;
    justify-content:space-between;
    margin-top:16px;
}
.accounting-card-open{
    color:#1e3a8a;
    font-weight:800;
    font-size:12px;
}
.accounting-card-arrow{
    width:32px;
    height:32px;
    border-radius:50%;
    display:flex;
    align-items:center;
    justify-content:center;
    background:#f8fafc;
    color:#0f172a;
    border:1px solid #e2e8f0;
}
/* الألوان الموجودة */
.tone-blue::before{background:linear-gradient(135deg,#eff6ff 0%,#ffffff 62%);}
.tone-green::before{background:linear-gradient(135deg,#ecfdf5 0%,#ffffff 62%);}
.tone-orange::before{background:linear-gradient(135deg,#fff7ed 0%,#ffffff 62%);}
.tone-violet::before{background:linear-gradient(135deg,#f5f3ff 0%,#ffffff 62%);}
.tone-cyan::before{background:linear-gradient(135deg,#ecfeff 0%,#ffffff 62%);}
.tone-red::before{background:linear-gradient(135deg,#fff1f2 0%,#ffffff 62%);}
.tone-yellow::before{background:linear-gradient(135deg,#fffbeb 0%,#ffffff 62%);}
.tone-teal::before{background:linear-gradient(135deg,#ccfbf1 0%,#ffffff 62%);}

/* الألوان الجديدة */
.tone-purple::before{background:linear-gradient(135deg,#f3e8ff 0%,#ffffff 62%);}
.tone-pink::before{background:linear-gradient(135deg,#fce7f3 0%,#ffffff 62%);}
.tone-indigo::before{background:linear-gradient(135deg,#e0e7ff 0%,#ffffff 62%);}

/* ألوان الأيقونات الموجودة */
.tone-blue .accounting-card-icon{background:#dbeafe;color:#2563eb;}
.tone-green .accounting-card-icon{background:#dcfce7;color:#16a34a;}
.tone-orange .accounting-card-icon{background:#ffedd5;color:#f97316;}
.tone-violet .accounting-card-icon{background:#ede9fe;color:#7c3aed;}
.tone-cyan .accounting-card-icon{background:#cffafe;color:#0891b2;}
.tone-red .accounting-card-icon{background:#ffe4e6;color:#e11d48;}
.tone-yellow .accounting-card-icon{background:#fef3c7;color:#d97706;}
.tone-teal .accounting-card-icon{background:#ccfbf1;color:#0f766e;}

/* ألوان الأيقونات الجديدة */
.tone-purple .accounting-card-icon{background:#f3e8ff;color:#9333ea;}
.tone-pink .accounting-card-icon{background:#fce7f3;color:#db2777;}
.tone-indigo .accounting-card-icon{background:#e0e7ff;color:#4f46e5;}

@media (max-width:1200px){
    .accounting-dashboard-grid{grid-template-columns:repeat(3,minmax(210px,1fr));}
}
@media (max-width:992px){
    .accounting-dashboard-grid{grid-template-columns:repeat(2,minmax(210px,1fr));}
}
@media (max-width:768px){
    .accounting-setup-head{align-items:flex-start;}
    .accounting-setup-panel{padding:14px;}
}
@media (max-width:560px){
    .accounting-dashboard-grid{grid-template-columns:1fr;}
    .accounting-card{min-height:135px;}
}
</style>

<div class="container-fluid accounting-setup-page">
    <div class="accounting-setup-head">
        <div class="accounting-setup-title-wrap">
            <div class="accounting-setup-breadcrumb">الرئيسية &nbsp;‹&nbsp; التهيئة المحاسبية</div>
            <h3>التهيئة المحاسبية</h3>
            <p>أزرار احترافية لإدارة عناصر التهيئة المحاسبية دون تغيير أي جزء آخر من النظام.</p>
        </div>
        <div class="accounting-setup-main-icon"><i class="bi bi-gear"></i></div>
    </div>

    <div class="accounting-setup-panel">
        <div class="accounting-dashboard-grid">
            <?php foreach ($setupItems as $item): ?>
                <a href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>" class="accounting-card tone-<?= htmlspecialchars($item['tone'], ENT_QUOTES, 'UTF-8') ?>">
                    <div class="accounting-card-content">
                        <div class="accounting-card-icon"><i class="bi <?= htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') ?>"></i></div>
                        <div class="accounting-card-title"><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></div>
                        <p class="accounting-card-desc"><?= htmlspecialchars($item['subtitle'], ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <div class="accounting-card-footer">
                        <span class="accounting-card-open">فتح الشاشة</span>
                        <span class="accounting-card-arrow"><i class="bi bi-arrow-left"></i></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>