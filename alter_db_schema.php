<?php
require_once(__DIR__ . '/inc/config/db.php');

try {
    $db = getDBConnection();
    
    // Check if sl10_rate already exists to avoid errors on multiple runs
    $result = $db->query("SHOW COLUMNS FROM `erp_item_input` LIKE 'sl10_rate'");
    
    if ($result->num_rows == 0) {
        $alterSql = "
        ALTER TABLE `erp_item_input`
          ADD COLUMN `sl10_rate` decimal(10,2) DEFAULT NULL AFTER `puma_rate`,
          ADD COLUMN `ace520_rate` decimal(10,2) DEFAULT NULL AFTER `sl10_rate`,
          ADD COLUMN `ace800_rate` decimal(10,2) DEFAULT NULL AFTER `ace520_rate`,
          ADD COLUMN `ace450_rate` decimal(10,2) DEFAULT NULL AFTER `ace800_rate`,
          ADD COLUMN `additional_rate` decimal(10,2) DEFAULT NULL AFTER `special_rate`,
          ADD COLUMN `total_rate_pc` decimal(10,2) DEFAULT NULL AFTER `additional_rate`;
        ";
        
        if ($db->query($alterSql)) {
            echo "Columns successfully added to the database.";
        } else {
            echo "Error adding columns: " . $db->error;
        }
    } else {
        echo "Columns already exist in the database.";
    }
} catch (Exception $e) {
    echo "Exception: " . $e->getMessage();
}
?>
