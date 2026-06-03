إصلاح القيد التلقائي V4

1) ارفع ملفات النظام كما هي.
2) من phpMyAdmin اختر قاعدة erp_accounting.
3) شغل الملف التالي مرة واحدة:
   erp_system/sql/fix_duplicate_primary_auto_increment.sql
4) بعده شغل الملف:
   erp_system/sql/fix_auto_journal_professional.sql

سبب خطأ Duplicate entry '0' for key 'PRIMARY':
جدول erp_journal_entry_lines كان حقل id فيه مفتاح رئيسي فقط، وليس AUTO_INCREMENT، لذلك أول سطر يأخذ 0، والسطر الثاني يفشل بنفس الرقم.
