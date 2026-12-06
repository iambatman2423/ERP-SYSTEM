<?php
require_once 'inc/auth.php';
requireLogin();
require_once(__DIR__ . '/inc/config/db.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    file_put_contents('post_log.txt', date('Y-m-d H:i:s') . " - POST Data:\n" . print_r($_POST, true) . "\n\n", FILE_APPEND);
    try {
        $db = getDBConnection();
        
        $edit_id = !empty($_POST['edit_id']) ? (int)$_POST['edit_id'] : null;
        
        $item = $_POST['item'] ?? '';
        $jc_no = $_POST['jc_no'] ?? '';
        $batch_qty = !empty($_POST['batch_qty']) ? (int)$_POST['batch_qty'] : 0;
        $bandshaw = $_POST['bandshaw'] ?? '';
        $proof_machine = $_POST['proof_machine'] ?? '';
        
        $cnc_data = [];
        $cnc_total_good = 0;
        for ($i = 1; $i <= 4; $i++) {
            $good_q = !empty($_POST["cnc{$i}_qty"]) ? (int)$_POST["cnc{$i}_qty"] : 0;
            $cnc_total_good += $good_q;
            $cnc_data[] = $good_q;
            
            $reject_sum = 0;
            $reasons_list = [];
            if (isset($_POST["cnc{$i}_reasons"]) && is_array($_POST["cnc{$i}_reasons"])) {
                $reasons = $_POST["cnc{$i}_reasons"];
                $rejects = $_POST["cnc{$i}_rejects"] ?? [];
                for ($j = 0; $j < count($reasons); $j++) {
                    $r = trim($reasons[$j]);
                    $q = isset($rejects[$j]) ? (int)$rejects[$j] : 0;
                    if ($r !== '' && $q > 0) {
                        $reject_sum += $q;
                        $reasons_list[] = "$r ($q)";
                    }
                }
            }
            
            $cnc_data[] = $reject_sum;
            $cnc_data[] = implode(", ", $reasons_list);
        }
        
        $vmc_data = [];
        $vmc_total_good = 0;
        for ($i = 1; $i <= 3; $i++) {
            $good_q = !empty($_POST["vmc{$i}_qty"]) ? (int)$_POST["vmc{$i}_qty"] : 0;
            $vmc_total_good += $good_q;
            $vmc_data[] = $good_q;
            
            $reject_sum = 0;
            $reasons_list = [];
            if (isset($_POST["vmc{$i}_reasons"]) && is_array($_POST["vmc{$i}_reasons"])) {
                $reasons = $_POST["vmc{$i}_reasons"];
                $rejects = $_POST["vmc{$i}_rejects"] ?? [];
                for ($j = 0; $j < count($reasons); $j++) {
                    $r = trim($reasons[$j]);
                    $q = isset($rejects[$j]) ? (int)$rejects[$j] : 0;
                    if ($r !== '' && $q > 0) {
                        $reject_sum += $q;
                        $reasons_list[] = "$r ($q)";
                    }
                }
            }
            
            $vmc_data[] = $reject_sum;
            $vmc_data[] = implode(", ", $reasons_list);
        }
        
        // Unified remaining quantity: Remaining total = Batch Qty - (CNC or VMC total)
        $total_processed = $cnc_total_good + $vmc_total_good;
        $remaining_qty = max(0, $batch_qty - $total_processed);
        $cnc_remaining_qty = $remaining_qty;
        $vmc_remaining_qty = $remaining_qty;
        
        $wirecut = $_POST['wirecut'] ?? '';
        $ep = $_POST['ep'] ?? '';
        $zinc_plating = $_POST['zinc_plating'] ?? '';
        $iceywax = $_POST['iceywax'] ?? '';
        $pp = $_POST['pp'] ?? '';
        $deburing = $_POST['deburing'] ?? '';
        $tnsoreily = $_POST['tnsoreily'] ?? '';
        $ready_to_dispatch = $_POST['ready_to_dispatch'] ?? '';

        $params = array_merge(
            [$item, $jc_no, $batch_qty, $remaining_qty, $bandshaw, $proof_machine],
            $cnc_data,
            [$cnc_remaining_qty],
            $vmc_data,
            [$vmc_remaining_qty],
            [$wirecut, $ep, $zinc_plating, $iceywax, $pp, $deburing, $tnsoreily, $ready_to_dispatch]
        );
        
        if ($edit_id) {
            $sql = "UPDATE state_wise_status SET 
                item=?, jc_no=?, batch_qty=?, remaining_qty=?, bandshaw=?, proof_machine=?, 
                cnc1_qty=?, cnc1_reject=?, cnc1_reason=?, cnc2_qty=?, cnc2_reject=?, cnc2_reason=?, 
                cnc3_qty=?, cnc3_reject=?, cnc3_reason=?, cnc4_qty=?, cnc4_reject=?, cnc4_reason=?,
                cnc_remaining_qty=?,
                vmc1_qty=?, vmc1_reject=?, vmc1_reason=?, vmc2_qty=?, vmc2_reject=?, vmc2_reason=?, 
                vmc3_qty=?, vmc3_reject=?, vmc3_reason=?,
                vmc_remaining_qty=?,
                wirecut=?, ep=?, zinc_plating=?, iceywax=?, pp=?, deburing=?, tnsoreily=?, ready_to_dispatch=?
                WHERE id=?";
            $params[] = $edit_id;
            $types = "ssiiss" . str_repeat("iis", 4) . "i" . str_repeat("iis", 3) . "i" . "ssssssssi";
            executeQuery($sql, $params, $types);
            header("Location: erp_item_list.php?datatype=state_wise_status&status=updated");
            exit;
        } else {
            $sql = "INSERT INTO state_wise_status (
                item, jc_no, batch_qty, remaining_qty, bandshaw, proof_machine, 
                cnc1_qty, cnc1_reject, cnc1_reason, cnc2_qty, cnc2_reject, cnc2_reason, 
                cnc3_qty, cnc3_reject, cnc3_reason, cnc4_qty, cnc4_reject, cnc4_reason,
                cnc_remaining_qty,
                vmc1_qty, vmc1_reject, vmc1_reason, vmc2_qty, vmc2_reject, vmc2_reason, 
                vmc3_qty, vmc3_reject, vmc3_reason,
                vmc_remaining_qty,
                wirecut, ep, zinc_plating, iceywax, pp, deburing, tnsoreily, ready_to_dispatch
            ) VALUES (
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?,
                ?,
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?,
                ?,
                ?, ?, ?, ?, ?, ?, ?, ?
            )";
            $types = "ssiiss" . str_repeat("iis", 4) . "i" . str_repeat("iis", 3) . "i" . "ssssssss";
            executeQuery($sql, $params, $types);
            header("Location: state_wise_status_input.php?status=success");
            exit;
        }
    } catch (Exception $e) {
        $errorMessage = urlencode($e->getMessage());
        header("Location: state_wise_status_input.php?status=error&message=" . $errorMessage);
        exit;
    }
} else {
    header("Location: state_wise_status_input.php");
    exit;
}
?>
