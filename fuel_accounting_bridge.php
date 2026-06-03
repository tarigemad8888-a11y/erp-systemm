<?php
function ensureFuelAccountingTables($db,$prefix){
    $db->query("CREATE TABLE IF NOT EXISTS {$prefix}fuel_accounting_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(80) NOT NULL UNIQUE,
        account_id BIGINT NULL,
        notes VARCHAR(255) NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->query("CREATE TABLE IF NOT EXISTS {$prefix}fuel_daily_sales (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        sale_date DATE NOT NULL,
        branch_id BIGINT NULL,
        cost_center_id BIGINT NULL,
        fuel_type VARCHAR(100) NOT NULL,
        quantity DECIMAL(15,3) DEFAULT 0,
        unit_price DECIMAL(15,4) DEFAULT 0,
        total_amount DECIMAL(15,2) NOT NULL,
        vat_amount DECIMAL(15,2) DEFAULT 0,
        payment_method_id INT NULL,
        journal_entry_id BIGINT NULL,
        notes TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
function getFuelSetting($db,$prefix,$key){
    $r=$db->fetchOne("SELECT account_id FROM {$prefix}fuel_accounting_settings WHERE setting_key=?",[$key]);
    return $r['account_id'] ?? null;
}
function getPaymentAccount($db,$prefix,$payment_method_id){
    if(!$payment_method_id) return null;
    try{
        $r=$db->fetchOne("SELECT payment_account_id, account_id FROM {$prefix}payment_methods WHERE id=?",[$payment_method_id]);
        return $r['payment_account_id'] ?? $r['account_id'] ?? null;
    }catch(Exception $e){return null;}
}
function createFuelSaleEntry($db,$prefix,$data){
    ensureFuelAccountingTables($db,$prefix);
    $cashAcc = getPaymentAccount($db,$prefix,$data['payment_method_id']) ?: getFuelSetting($db,$prefix,'cash_account');
    $revAcc = getFuelSetting($db,$prefix,'fuel_sales_revenue');
    $vatAcc = getFuelSetting($db,$prefix,'vat_output');
    if(!$cashAcc || !$revAcc){ throw new Exception('أكمل ربط حساب النقد أو طريقة الدفع وحساب إيرادات الوقود أولاً.'); }
    $total=(float)$data['total_amount']; $vat=(float)($data['vat_amount'] ?? 0); $revenue=$total-$vat;
    $entryNo='FUEL-'.date('Ymd-His').'-'.rand(10,99);
    $db->query("INSERT INTO {$prefix}journal_entries (entry_no,entry_date,reference_type,reference_id,description,created_by) VALUES (?,?,?,?,?,?)",[$entryNo,$data['sale_date'],'fuel_daily_sale',0,'قيد مبيعات وقود - '.$data['fuel_type'],$_SESSION['user_id'] ?? null]);
    $entryId=$db->getConnection()->lastInsertId();
    $db->query("INSERT INTO {$prefix}journal_entry_lines (journal_entry_id,account_id,debit,credit,description,cost_center_id) VALUES (?,?,?,?,?,?)",[$entryId,$cashAcc,$total,0,'تحصيل مبيعات وقود',$data['cost_center_id'] ?: null]);
    $db->query("INSERT INTO {$prefix}journal_entry_lines (journal_entry_id,account_id,debit,credit,description,cost_center_id) VALUES (?,?,?,?,?,?)",[$entryId,$revAcc,0,$revenue,'إيرادات وقود',$data['cost_center_id'] ?: null]);
    if($vat>0 && $vatAcc){$db->query("INSERT INTO {$prefix}journal_entry_lines (journal_entry_id,account_id,debit,credit,description,cost_center_id) VALUES (?,?,?,?,?,?)",[$entryId,$vatAcc,0,$vat,'ضريبة مخرجات',$data['cost_center_id'] ?: null]);}
    return $entryId;
}
?>
