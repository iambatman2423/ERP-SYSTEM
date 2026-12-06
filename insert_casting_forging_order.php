<?php
require_once 'inc/auth.php';
requireLogin();
require_once __DIR__ . '/inc/config/db.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        $db = getDBConnection();
        
        $supplier_name = trim($_POST['supplier_name'] ?? '');
        $mandate = trim($_POST['mandate'] ?? '');
        $created_by = $_SESSION['username'] ?? 'User';

        if (empty($supplier_name)) {
            throw new Exception("Supplier name is required.");
        }

        $po_nos = $_POST['po_no'] ?? [];
        $po_dates = $_POST['po_date'] ?? [];
        $item_part_nos = $_POST['item_part_no'] ?? [];
        $input_weights = $_POST['input_weight'] ?? [];
        $order_qtys = $_POST['order_qty'] ?? [];
        $received_qtys = $_POST['received_qty'] ?? [];

        // If inputs are strings instead of arrays, normalize to arrays
        if (!is_array($po_nos)) {
            $po_nos = [$po_nos];
            $po_dates = [$po_dates];
            $item_part_nos = [$item_part_nos];
            $input_weights = [$input_weights];
            $order_qtys = [$order_qtys];
            $received_qtys = [$received_qtys];
        }

        $insertedCount = 0;
        $sql = "INSERT INTO `casting_forging_orders` 
                (`supplier_name`, `mandate`, `po_no`, `po_date`, `item_part_no`, `input_weight`, `order_qty`, `received_qty`, `balance_qty`, `balance_weight_kg`, `status`, `created_by`) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            throw new Exception("Database prepare error: " . $db->error);
        }

        for ($i = 0; $i < count($po_nos); $i++) {
            $po_no = trim($po_nos[$i] ?? '');
            $po_date = trim($po_dates[$i] ?? date('Y-m-d'));
            $item_part_no = trim($item_part_nos[$i] ?? '');
            $input_weight = isset($input_weights[$i]) && is_numeric($input_weights[$i]) ? (float)$input_weights[$i] : 0.0000;
            $order_qty = isset($order_qtys[$i]) && is_numeric($order_qtys[$i]) ? (float)$order_qtys[$i] : 0.00;
            $received_qty = isset($received_qtys[$i]) && is_numeric($received_qtys[$i]) ? (float)$received_qtys[$i] : 0.00;

            // Fallback: fetch input_weight from erp_item_input if not provided
            if ($input_weight <= 0 && !empty($item_part_no)) {
                $stmtW = $db->prepare("SELECT input_weight FROM erp_item_input WHERE item_part_no = ? ORDER BY id DESC LIMIT 1");
                $stmtW->bind_param("s", $item_part_no);
                $stmtW->execute();
                $resW = $stmtW->get_result()->fetch_assoc();
                if ($resW && isset($resW['input_weight'])) {
                    $input_weight = (float)$resW['input_weight'];
                }
                $stmtW->close();
            }

            // Skip empty rows if user left all fields blank
            if (empty($po_no) && empty($item_part_no) && $order_qty <= 0) {
                continue;
            }

            if (empty($po_no)) {
                throw new Exception("PO No. is required for row #" . ($i + 1));
            }
            if (empty($item_part_no)) {
                throw new Exception("Item Part No. is required for PO " . htmlspecialchars($po_no));
            }

            // Ensure valid date
            if (!strtotime($po_date)) {
                $po_date = date('Y-m-d');
            }

            $balance_qty = max(0.00, $order_qty - $received_qty);
            $balance_weight_kg = round($balance_qty * $input_weight, 2);

            $status = 'Pending';
            if ($received_qty >= $order_qty && $order_qty > 0) {
                $status = 'Completed';
            } elseif ($received_qty > 0) {
                $status = 'Partially Received';
            }

            // Bind: s s s s s d d d d d s s
            $stmt->bind_param(
                "sssssddddsss",
                $supplier_name,
                $mandate,
                $po_no,
                $po_date,
                $item_part_no,
                $input_weight,
                $order_qty,
                $received_qty,
                $balance_qty,
                $balance_weight_kg,
                $status,
                $created_by
            );

            if (!$stmt->execute()) {
                throw new Exception("Error saving order item: " . $stmt->error);
            }
            $insertedCount++;
        }

        $stmt->close();

        if ($insertedCount === 0) {
            throw new Exception("No valid order items were provided to save.");
        }

        header("Location: casting_forging_orders.php?status=success&count=" . $insertedCount);
        exit;

    } catch (Exception $e) {
        $errorMessage = urlencode($e->getMessage());
        header("Location: casting_forging_orders.php?status=error&message=" . $errorMessage);
        exit;
    }
} else {
    header("Location: casting_forging_orders.php");
    exit;
}
?>
