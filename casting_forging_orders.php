<?php
require_once 'inc/auth.php';
requireLogin();

require_once __DIR__ . '/inc/config/constants.php';
require_once __DIR__ . '/inc/config/db.php';

$db = getDBConnection();

// Handle Delete Action
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    if ($orderId > 0) {
        $stmtDel = $db->prepare("DELETE FROM casting_forging_orders WHERE id = ?");
        $stmtDel->bind_param("i", $orderId);
        if ($stmtDel->execute()) {
            $stmtDel->close();
            header("Location: casting_forging_orders.php?status=deleted&id=" . $orderId);
            exit;
        } else {
            $err = urlencode($stmtDel->error);
            $stmtDel->close();
            header("Location: casting_forging_orders.php?status=error&message=" . $err);
            exit;
        }
    }
}

// Handle Update / Edit Action
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $supplierName = trim($_POST['supplier_name'] ?? '');
    $poNo = trim($_POST['po_no'] ?? '');
    $poDate = trim($_POST['po_date'] ?? date('Y-m-d'));
    $partNo = trim($_POST['item_part_no'] ?? '');
    $inputWeight = (float)($_POST['input_weight'] ?? 0);
    $orderQty = (float)($_POST['order_qty'] ?? 0);
    $receivedQty = (float)($_POST['received_qty'] ?? 0);

    // If unit weight omitted or 0, fallback to Item Master
    if ($inputWeight <= 0 && !empty($partNo)) {
        $stmtW = $db->prepare("SELECT input_weight FROM erp_item_input WHERE item_part_no = ? ORDER BY id DESC LIMIT 1");
        $stmtW->bind_param("s", $partNo);
        $stmtW->execute();
        $resW = $stmtW->get_result();
        if ($rowW = $resW->fetch_assoc()) {
            $inputWeight = (float)($rowW['input_weight'] ?? 0);
        }
        $stmtW->close();
    }

    $balanceQty = max(0, $orderQty - $receivedQty);
    $balanceWeightKg = round($balanceQty * $inputWeight, 2);

    if ($balanceQty <= 0) {
        $status = 'Completed';
    } elseif ($receivedQty > 0) {
        $status = 'Partially Received';
    } else {
        $status = 'Pending';
    }

    if ($orderId > 0 && !empty($supplierName) && !empty($partNo)) {
        $stmtUp = $db->prepare("UPDATE casting_forging_orders SET supplier_name = ?, po_no = ?, po_date = ?, item_part_no = ?, input_weight = ?, order_qty = ?, received_qty = ?, balance_qty = ?, balance_weight_kg = ?, status = ? WHERE id = ?");
        $stmtUp->bind_param("ssssdddddsi", $supplierName, $poNo, $poDate, $partNo, $inputWeight, $orderQty, $receivedQty, $balanceQty, $balanceWeightKg, $status, $orderId);
        if ($stmtUp->execute()) {
            $stmtUp->close();
            header("Location: casting_forging_orders.php?status=updated&id=" . $orderId);
            exit;
        } else {
            $err = urlencode($stmtUp->error);
            $stmtUp->close();
            header("Location: casting_forging_orders.php?status=error&message=" . $err);
            exit;
        }
    }
}


// Fetch distinct part numbers, names and input weights from item master for auto-suggestions & auto-fetch
$partNumbers = [];
$itemMasterMap = [];
$resParts = $db->query("SELECT DISTINCT item_part_no, item_name, input_weight FROM erp_item_input WHERE item_part_no IS NOT NULL AND item_part_no != '' ORDER BY item_part_no ASC");
if ($resParts) {
    while ($row = $resParts->fetch_assoc()) {
        $partNumbers[] = $row;
        $cleanPart = trim($row['item_part_no']);
        $itemMasterMap[$cleanPart] = [
            'name' => $row['item_name'],
            'input_weight' => (float)($row['input_weight'] ?? 0)
        ];
    }
}

// Fetch distinct suppliers already entered in casting_forging_orders
$suppliers = [];
$resSuppliers = $db->query("SELECT DISTINCT supplier_name FROM casting_forging_orders WHERE supplier_name IS NOT NULL AND supplier_name != '' ORDER BY supplier_name ASC");
if ($resSuppliers) {
    while ($row = $resSuppliers->fetch_assoc()) {
        $suppliers[] = $row['supplier_name'];
    }
}


// Fetch recent orders for table preview & all orders for summary reporting
$recentOrders = [];
$allOrders = [];
$resAll = $db->query("SELECT * FROM casting_forging_orders ORDER BY id DESC");
if ($resAll) {
    while ($row = $resAll->fetch_assoc()) {
        $allOrders[] = $row;
        if (count($recentOrders) < 100) {
            $recentOrders[] = $row;
        }
    }
}

// Calculate summary stats
$totalPendingOrdersCount = 0;
$totalBalancePcs = 0;
$totalBalanceKg = 0;
$resSummary = $db->query("SELECT COUNT(*) as total_orders, SUM(balance_qty) as total_balance, SUM(balance_weight_kg) as total_balance_kg FROM casting_forging_orders WHERE status != 'Completed'");
if ($resSummary && $rowSum = $resSummary->fetch_assoc()) {
    $totalPendingOrdersCount = (int)($rowSum['total_orders'] ?? 0);
    $totalBalancePcs = (float)($rowSum['total_balance'] ?? 0);
    $totalBalanceKg = (float)($rowSum['total_balance_kg'] ?? 0);
}

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ERP System - Casting & Forging Pending Orders</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="erp-styles.css?v=<?php echo time(); ?>">
    <script>
        const savedTheme = localStorage.getItem('erp-theme') || 'light';
        document.documentElement.setAttribute('data-theme', savedTheme);
    </script>
    <script src="erp-scripts.js?v=<?php echo time(); ?>"></script>
    <style>
        /* Modern Enhancements for Casting & Forging Pending Orders Module */
        .major-boxes-card {
            background: var(--card-bg);
            border: 1.5px solid var(--primary);
            border-radius: 12px;
            padding: 1.75rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 20px -2px rgba(79, 70, 229, 0.08);
            position: relative;
            overflow: hidden;
        }

        .major-boxes-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
            background: var(--primary);
        }

        .major-boxes-title {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--heading-color);
            margin-bottom: 1.25rem;
        }

        .major-grid {
            display: grid;
            grid-template-columns: 1fr;
            max-width: 650px;
        }

        .major-input-group label {
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--text-main);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }

        .major-input {
            width: 100%;
            padding: 0.9rem 1.15rem !important;
            font-size: 1.1rem !important;
            font-weight: 500 !important;
            border: 1.5px solid var(--input-border) !important;
            border-radius: 8px !important;
            background: var(--input-bg) !important;
            color: var(--text-main) !important;
            transition: all 0.25s ease !important;
        }

        .major-input:focus {
            border-color: var(--primary) !important;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.15) !important;
            outline: none !important;
        }

        .helper-text {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-top: 0.35rem;
        }

        /* Order Items Table / Rows Section */
        .items-section-card {
            background: var(--card-bg);
            border: 1px solid var(--input-border);
            border-radius: 12px;
            padding: 1.75rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-sm);
        }

        .items-section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .order-row {
            background: var(--bg-color);
            border: 1px solid var(--input-border);
            border-radius: 10px;
            padding: 1.25rem;
            margin-bottom: 1.25rem;
            transition: all 0.2s ease;
            position: relative;
        }

        .order-row:hover {
            border-color: var(--primary);
            box-shadow: var(--shadow-sm);
        }

        .order-row-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px dashed var(--input-border);
        }

        .row-badge {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--primary);
            background: rgba(79, 70, 229, 0.1);
            padding: 0.2rem 0.6rem;
            border-radius: 20px;
        }

        .small-inputs-grid {
            display: grid;
            grid-template-columns: repeat(8, 1fr) 45px;
            gap: 0.75rem;
            align-items: flex-end;
        }

        @media (max-width: 1400px) {
            .small-inputs-grid {
                grid-template-columns: repeat(4, 1fr);
            }
            .action-col {
                grid-column: span 4;
                display: flex;
                justify-content: flex-end;
            }
        }

        @media (max-width: 768px) {
            .small-inputs-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .action-col {
                grid-column: span 2;
            }
        }

        @media (max-width: 480px) {
            .small-inputs-grid {
                grid-template-columns: 1fr;
            }
            .action-col {
                grid-column: span 1;
            }
        }

        .weight-balance-input {
            background: rgba(59, 130, 246, 0.08) !important;
            border-color: rgba(59, 130, 246, 0.4) !important;
            color: #2563EB !important;
            font-weight: 700 !important;
        }

        .input-weight-field {
            background: rgba(16, 185, 129, 0.06) !important;
            border-color: rgba(16, 185, 129, 0.3) !important;
            font-weight: 600 !important;
        }

        .small-input-group label {
            font-size: 0.82rem;
            font-weight: 500;
            color: var(--text-muted);
            margin-bottom: 0.35rem;
            display: block;
        }

        .small-input-group input {
            width: 100%;
            padding: 0.65rem 0.85rem;
            font-size: 0.95rem;
            border: 1px solid var(--input-border);
            border-radius: 6px;
            background: var(--input-bg);
            color: var(--text-main);
            transition: border-color 0.2s ease;
        }

        .small-input-group input:focus {
            outline: none;
            border-color: var(--accent);
        }

        .balance-input {
            background: rgba(99, 102, 241, 0.08) !important;
            font-weight: 700 !important;
            color: var(--primary) !important;
            border: 1.5px solid var(--primary) !important;
            cursor: default;
        }

        .remove-row-btn {
            background: transparent;
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #ef4444;
            width: 38px;
            height: 38px;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        .remove-row-btn:hover:not(:disabled) {
            background: #ef4444;
            color: #ffffff;
            border-color: #ef4444;
        }

        .remove-row-btn:disabled {
            opacity: 0.3;
            cursor: not-allowed;
            border-color: var(--input-border);
            color: var(--text-muted);
        }

        .btn-add-row {
            background: transparent;
            border: 1.5px dashed var(--primary);
            color: var(--primary);
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.2s ease;
            width: 100%;
            justify-content: center;
            margin-top: 0.5rem;
        }

        .btn-add-row:hover {
            background: rgba(79, 70, 229, 0.08);
            border-style: solid;
        }

        /* Summary Bar */
        .order-summary-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--bg-color);
            border: 1px solid var(--input-border);
            border-radius: 8px;
            padding: 1rem 1.5rem;
            margin-top: 1.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .summary-metric {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            font-size: 0.9rem;
            color: var(--text-muted);
        }

        .summary-metric strong {
            font-size: 1.1rem;
            color: var(--text-main);
        }

        .form-actions-bar {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 2rem;
        }

        .btn-save-order {
            padding: 0.9rem 2.2rem;
            background: var(--btn-bg);
            color: var(--btn-text);
            border: 1px solid var(--btn-border);
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25);
            transition: all 0.2s ease;
        }

        .btn-save-order:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(79, 70, 229, 0.35);
        }

        .btn-reset {
            padding: 0.9rem 1.5rem;
            background: transparent;
            color: var(--text-muted);
            border: 1px solid var(--input-border);
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-reset:hover {
            background: rgba(0, 0, 0, 0.04);
            color: var(--text-main);
        }

        /* Table styles */
        .table-responsive {
            width: 100%;
            overflow-x: auto;
            border-radius: 8px;
            border: 1px solid var(--input-border);
            position: relative;
        }

        .custom-data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.84rem;
            text-align: left;
        }

        .custom-data-table th {
            background: var(--bg-color);
            color: var(--text-muted);
            padding: 0.72rem 0.65rem;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.72rem;
            letter-spacing: 0.04em;
            border-bottom: 1px solid var(--input-border);
            white-space: nowrap;
        }

        .custom-data-table td {
            padding: 0.68rem 0.65rem;
            border-bottom: 1px solid var(--input-border);
            color: var(--text-main);
        }

        .custom-data-table tr:last-child td {
            border-bottom: none;
        }

        .custom-data-table tr:hover td {
            background: rgba(79, 70, 229, 0.03);
        }

        /* Keep Actions column sticky on the right so Edit/Delete/Report are always reachable without horizontal scroll */
        .custom-data-table th:last-child,
        .custom-data-table td:last-child {
            position: sticky;
            right: 0;
            z-index: 2;
            border-left: 1px solid var(--input-border);
            box-shadow: -6px 0 12px -4px rgba(15, 23, 42, 0.08);
        }

        .custom-data-table th:last-child {
            background: var(--bg-color);
            z-index: 3;
        }

        .custom-data-table td:last-child {
            background: var(--card-bg);
        }

        .custom-data-table .btn-row-action {
            padding: 4px 8px;
            font-size: 0.76rem;
            gap: 4px;
        }

        .custom-data-table tr.row-just-updated td {
            background: rgba(16, 185, 129, 0.14);
        }

        .custom-data-table tr.row-just-updated td:last-child {
            background: var(--card-bg);
        }

        @media (max-width: 768px) {
            .major-boxes-card,
            .items-section-card,
            .report-generator-card,
            .report-output-card {
                padding: 1.15rem 0.9rem !important;
            }
            .page-nav-tabs {
                flex-wrap: wrap;
                gap: 0.45rem;
            }
            .tab-btn {
                padding: 0.55rem 0.85rem;
                font-size: 0.86rem;
                margin-bottom: 0;
            }
            .small-inputs-grid {
                grid-template-columns: 1fr !important;
            }
            .action-col {
                grid-column: span 1 !important;
            }
            .form-actions-bar {
                flex-direction: column-reverse;
                gap: 0.75rem;
            }
            .btn-save-order,
            .form-actions-bar .btn-reset {
                width: 100%;
                justify-content: center;
                text-align: center;
            }
            .recent-supplier-filter-box {
                width: 100%;
            }
            .recent-supplier-select {
                flex: 1;
                min-width: 0;
            }
            #recentOrdersSection .btn-row-action[onclick="printRecentFilteredSupplierReport()"] {
                width: 100%;
                justify-content: center;
            }
            .custom-data-table th:last-child,
            .custom-data-table td:last-child {
                position: static;
                border-left: none;
                box-shadow: none;
            }
            .report-actions-row > div {
                margin-left: 0 !important;
                width: 100%;
                flex-wrap: wrap;
            }
            .report-actions-row button {
                flex: 1;
                justify-content: center;
            }
        }

        .badge-status {
            display: inline-block;
            padding: 0.25rem 0.6rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .badge-pending {
            background: rgba(245, 158, 11, 0.12);
            color: #d97706;
            border: 1px solid rgba(245, 158, 11, 0.25);
        }

        .badge-partially {
            background: rgba(99, 102, 241, 0.12);
            color: #4f46e5;
            border: 1px solid rgba(99, 102, 241, 0.25);
        }

        .badge-completed {
            background: rgba(16, 185, 129, 0.12);
            color: #059669;
            border: 1px solid rgba(16, 185, 129, 0.25);
        }

        /* Recent Orders By Supplier Filter */
        .recent-supplier-filter-box {
            display: inline-flex;
            align-items: center;
            gap: 0.55rem;
            background: var(--bg-color);
            border: 1px solid var(--input-border);
            border-radius: 8px;
            padding: 0.3rem 0.45rem 0.3rem 0.85rem;
        }

        .recent-supplier-filter-box label {
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--text-muted);
            white-space: nowrap;
            margin: 0;
        }

        .recent-supplier-select {
            padding: 0.38rem 0.75rem;
            font-size: 0.86rem;
            font-weight: 600;
            font-family: inherit;
            color: var(--text-main);
            background: var(--card-bg);
            border: 1px solid var(--input-border);
            border-radius: 6px;
            outline: none;
            cursor: pointer;
            min-width: 170px;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .recent-supplier-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
        }
    
        /* Action buttons in table */
        .btn-row-action {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 11px;
            font-size: 0.8rem;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.2s ease;
            font-family: inherit;
            line-height: 1.2;
            text-decoration: none;
        }

        .btn-row-edit {
            background: rgba(99, 102, 241, 0.1);
            color: #4f46e5;
            border: 1px solid rgba(99, 102, 241, 0.25);
        }

        .btn-row-edit:hover {
            background: var(--primary, #6366f1);
            color: #ffffff;
            border-color: var(--primary, #6366f1);
            box-shadow: 0 2px 8px rgba(99, 102, 241, 0.35);
        }

        .btn-row-delete {
            background: rgba(239, 68, 68, 0.1);
            color: #dc2626;
            border: 1px solid rgba(239, 68, 68, 0.25);
        }

        .btn-row-delete:hover {
            background: #dc2626;
            color: #ffffff;
            border-color: #dc2626;
            box-shadow: 0 2px 8px rgba(220, 38, 38, 0.35);
        }

        /* Custom Modal Styles */
        .custom-modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(4px);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            padding: 1.25rem;
            opacity: 0;
            transition: opacity 0.25s ease;
        }

        .custom-modal-overlay.active {
            display: flex;
            opacity: 1;
        }

        .custom-modal-card {
            background: var(--card-bg, #ffffff);
            border: 1px solid var(--input-border, #e2e8f0);
            border-radius: 16px;
            width: 100%;
            max-width: 640px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            overflow: hidden;
            transform: scale(0.95) translateY(12px);
            transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            max-height: 90vh;
            display: flex;
            flex-direction: column;
        }

        .custom-modal-overlay.active .custom-modal-card {
            transform: scale(1) translateY(0);
        }

        .custom-modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid var(--input-border, #e2e8f0);
            background: var(--input-bg, #f8fafc);
        }

        .custom-modal-close {
            background: transparent;
            border: none;
            font-size: 1.6rem;
            line-height: 1;
            color: var(--text-muted, #94a3b8);
            cursor: pointer;
            padding: 4px;
            border-radius: 6px;
            transition: color 0.15s, background-color 0.15s;
        }

        .custom-modal-close:hover {
            color: var(--text-main, #0f172a);
            background: var(--input-border, #e2e8f0);
        }

        .modal-form-body {
            padding: 1.5rem;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 1.15rem;
        }

        .modal-grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        @media (max-width: 580px) {
            .modal-grid-2 {
                grid-template-columns: 1fr;
            }
        }

        .modal-field {
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }

        .modal-field label {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--text-muted, #64748b);
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        .modal-field input, .modal-field select {
            width: 100%;
            padding: 0.65rem 0.85rem;
            font-size: 0.92rem;
            font-family: inherit;
            color: var(--text-main, #0f172a);
            background: var(--input-bg, #f8fafc);
            border: 1.5px solid var(--input-border, #cbd5e1);
            border-radius: 8px;
            transition: border-color 0.2s, box-shadow 0.2s;
            outline: none;
        }

        .modal-field input:focus, .modal-field select:focus {
            border-color: var(--primary, #6366f1);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
        }

        .modal-calc-box {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 0.75rem;
            background: var(--input-bg, #f8fafc);
            border: 1px dashed var(--input-border, #cbd5e1);
            border-radius: 10px;
            padding: 0.9rem 1rem;
            align-items: center;
        }

        @media (max-width: 580px) {
            .modal-calc-box {
                grid-template-columns: 1fr;
            }
        }

        .modal-calc-item {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .modal-calc-item .calc-label {
            font-size: 0.75rem;
            color: var(--text-muted, #64748b);
            font-weight: 500;
        }

        .modal-calc-item .calc-value {
            font-size: 1.15rem;
            font-weight: 700;
        }

        .custom-modal-footer {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.75rem;
            padding: 1rem 1.5rem;
            border-top: 1px solid var(--input-border, #e2e8f0);
            background: var(--input-bg, #f8fafc);
        }

        .btn-modal-cancel {
            padding: 0.65rem 1.25rem;
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--text-muted, #64748b);
            background: transparent;
            border: 1.5px solid var(--input-border, #cbd5e1);
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-modal-cancel:hover {
            color: var(--text-main, #0f172a);
            background: var(--card-bg, #ffffff);
            border-color: var(--text-muted, #94a3b8);
        }

        .btn-modal-save {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 0.65rem 1.5rem;
            font-size: 0.9rem;
            font-weight: 600;
            color: #ffffff;
            background: var(--primary, #6366f1);
            border: none;
            border-radius: 8px;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(99, 102, 241, 0.3);
            transition: all 0.2s ease;
        }

        .btn-modal-save:hover {
            opacity: 0.92;
            transform: translateY(-1px);
            box-shadow: 0 6px 14px rgba(99, 102, 241, 0.4);
        }

        .btn-modal-danger-delete {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 0.65rem 1.5rem;
            font-size: 0.9rem;
            font-weight: 600;
            color: #ffffff;
            background: #dc2626;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(220, 38, 38, 0.3);
            transition: all 0.2s ease;
        }

        .btn-modal-danger-delete:hover {
            background: #b91c1c;
            transform: translateY(-1px);
            box-shadow: 0 6px 14px rgba(220, 38, 38, 0.4);
        }

    
        /* Page Navigation Tabs */
        .page-nav-tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 2rem;
            border-bottom: 2px solid var(--input-border);
            padding-bottom: 0.5rem;
        }

        .tab-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 0.75rem 1.4rem;
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--text-muted);
            background: transparent;
            border: none;
            border-bottom: 3px solid transparent;
            cursor: pointer;
            transition: all 0.2s ease;
            margin-bottom: -0.6rem;
            border-radius: 6px 6px 0 0;
            font-family: inherit;
        }

        .tab-btn:hover {
            color: var(--text-main);
            background: rgba(0, 0, 0, 0.03);
        }

        .tab-btn.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
            background: rgba(99, 102, 241, 0.08);
        }

        .main-tab-view {
            display: block;
        }

        /* Report Generator Card */
        .report-generator-card {
            background: var(--card-bg);
            border: 1px solid var(--input-border);
            border-radius: 12px;
            padding: 1.75rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }

        .report-filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.25rem;
            align-items: flex-end;
            margin-top: 1.25rem;
        }

        .report-filter-group {
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
        }

        .report-filter-group label {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .report-filter-group select, 
        .report-filter-group input {
            padding: 0.65rem 0.85rem;
            font-size: 0.92rem;
            font-family: inherit;
            color: var(--text-main);
            background: var(--input-bg);
            border: 1.5px solid var(--input-border);
            border-radius: 8px;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
            width: 100%;
        }

        .report-filter-group select:focus, 
        .report-filter-group input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
        }

        .report-actions-row {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
            margin-top: 1.5rem;
            padding-top: 1.25rem;
            border-top: 1px solid var(--input-border);
            align-items: center;
        }

        /* Report Output Presentation */
        .report-output-card {
            background: var(--card-bg);
            border: 1px solid var(--input-border);
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
        }

        .report-banner {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 1.25rem;
            padding-bottom: 1.5rem;
            border-bottom: 2px solid var(--input-border);
            margin-bottom: 1.75rem;
        }

        .report-title-box h2 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--heading-color);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }

        .report-meta-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }

        .report-meta-badge {
            font-size: 0.78rem;
            font-weight: 600;
            padding: 3px 10px;
            border-radius: 20px;
            background: var(--input-bg);
            border: 1px solid var(--input-border);
            color: var(--text-muted);
        }

        /* Report KPI Grid */
        .report-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .report-kpi-box {
            background: var(--input-bg);
            border: 1px solid var(--input-border);
            border-radius: 10px;
            padding: 1.15rem;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
            transition: transform 0.2s ease;
        }

        .report-kpi-box:hover {
            transform: translateY(-2px);
        }

        .report-kpi-title {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .report-kpi-value {
            font-size: 1.45rem;
            font-weight: 700;
            color: var(--text-main);
        }

        /* Report Summary Table Overrides */
        .report-summary-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }

        .report-summary-table th {
            background: var(--bg-color);
            color: var(--text-muted);
            padding: 0.85rem 1rem;
            font-weight: 700;
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-bottom: 2px solid var(--input-border);
            border-top: 1px solid var(--input-border);
        }

        .report-summary-table td {
            padding: 0.85rem 1rem;
            border-bottom: 1px solid var(--input-border);
            color: var(--text-main);
        }

        .report-summary-table tbody tr:hover {
            background: rgba(99, 102, 241, 0.03);
        }

        .report-summary-table tr.supplier-section-header td {
            background: #e2e8f0;
            border-top: 2.5px solid #2563EB;
            border-bottom: 1.5px solid #94a3b8;
            padding: 0.65rem 0.9rem;
        }

        .report-summary-table tr.supplier-subtotal-row td {
            background: #f8fafc;
            border-bottom: 2px solid #cbd5e1;
            font-weight: 700;
            padding: 0.6rem 0.9rem;
        }

        .report-summary-table tr.supplier-order-row td {
            padding: 0.65rem 0.9rem;
        }

        .report-summary-table tfoot td {
            background: var(--input-bg);
            font-weight: 700;
            padding: 1rem;
            border-top: 2px solid var(--primary);
            border-bottom: 2px solid var(--primary);
            font-size: 0.95rem;
        }

        /* Pure Table Format Print Rules */
        @media print {
            @page {
                size: A4 landscape;
                margin: 12mm 10mm;
            }

            html, body {
                background: #ffffff !important;
                color: #000000 !important;
                font-family: Arial, sans-serif !important;
                margin: 0 !important;
                padding: 0 !important;
                font-size: 10pt !important;
            }

            /* Hide everything from website layout */
            .erp-sidebar, 
            .top-bar, 
            .erp-header,
            .page-nav-tabs, 
            .report-generator-card, 
            .report-actions-row,
            .btn-row-action,
            .btn-primary,
            .btn-reset,
            .btn-secondary,
            #entryView,
            .custom-modal-overlay,
            #statusAlert,
            .major-boxes-card,
            .items-section-card {
                display: none !important;
            }

            .erp-layout, .erp-main, .erp-container {
                display: block !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                box-shadow: none !important;
                border: none !important;
            }

            #reportView {
                display: block !important;
            }

            .report-output-card {
                border: none !important;
                box-shadow: none !important;
                padding: 0 !important;
                background: #fff !important;
            }

            .report-banner {
                border-bottom: 2px solid #000 !important;
                padding-bottom: 8px !important;
                margin-bottom: 12px !important;
            }

            .report-kpi-grid {
                margin-bottom: 12px !important;
                display: grid !important;
                grid-template-columns: repeat(5, 1fr) !important;
                gap: 6px !important;
            }

            .report-kpi-box {
                border: 1px solid #777 !important;
                background: #fafafa !important;
                padding: 6px !important;
                border-left: 4px solid #333 !important;
            }

            .report-summary-table {
                width: 100% !important;
                border-collapse: collapse !important;
                margin-top: 5px !important;
                font-size: 9pt !important;
            }

            .report-summary-table th, 
            .report-summary-table td {
                border: 1px solid #444 !important;
                padding: 6px 8px !important;
                color: #000 !important;
            }

            .report-summary-table th {
                background: #e5e7eb !important;
                font-weight: bold !important;
            }

            .report-summary-table tr.supplier-section-header td {
                background: #e2e8f0 !important;
                font-weight: 800 !important;
                border-top: 2px solid #1e3a8a !important;
                border-bottom: 1.5px solid #475569 !important;
            }

            .report-summary-table tr.supplier-subtotal-row td {
                background: #f8fafc !important;
                font-weight: 800 !important;
                border-bottom: 2px solid #475569 !important;
            }

            .report-summary-table tfoot td {
                background: #e5e7eb !important;
                font-weight: bold !important;
                border-top: 2px solid #000 !important;
                border-bottom: 2px solid #000 !important;
            }
        }

    </style>
</head>
<body>
    <div class="app-layout">
        <!-- Sidebar -->
        <aside class="app-sidebar">
            <div class="sidebar-brand">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>
                LINIT ERP
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="sidebar-link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                    Dashboard
                </a>
                <a href="erp_item_input.php" class="sidebar-link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                    Item Master
                </a>
                <a href="erp_item_list.php" class="sidebar-link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line><line x1="3" y1="6" x2="3.01" y2="6"></line><line x1="3" y1="12" x2="3.01" y2="12"></line><line x1="3" y1="18" x2="3.01" y2="18"></line></svg>
                    Inventory
                </a>
                <a href="state_wise_status_input.php" class="sidebar-link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>
                    Production
                </a>
                <a href="technical_data.php" class="sidebar-link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                    Technical Data
                </a>


                <div class="sidebar-group-title" style="padding: 1rem 1.5rem 0.5rem; font-size: 0.75rem; text-transform: uppercase; color: var(--text-muted); font-weight: 700; letter-spacing: 0.05em;">Manufacturing</div>
                <a href="casting_forging_orders.php" class="sidebar-link active">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                    Casting &amp; Forging Orders
                </a>
                <a href="production_planning.php" class="sidebar-link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>
                    Production Planning
                </a>
                <a href="pending_work.php" class="sidebar-link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    Pending Work
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="app-main">
            <!-- Top Bar -->
            <header class="top-bar">
                <div class="top-bar-actions">
                    <button class="theme-toggle-btn" id="theme-toggle-btn" title="Toggle Light/Dark Theme">
                        <svg id="theme-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></svg>
                    </button>
                    <span style="font-weight: 500;">
                        Hi, <?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?>
                    </span>
                    <a href="logout.php" class="nav-btn logout-btn" title="Logout">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                    </a>
                </div>
            </header>

            <div class="erp-container" style="max-width: 1480px; margin: 0 auto; padding: 2rem 1.5rem;">
                <div class="erp-header" style="margin-bottom: 1.5rem;">
                    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
                        <div>
                            <h1 style="font-size: 1.85rem; font-weight: 700; color: var(--heading-color);">Casting &amp; Forging Orders</h1>
                            <p style="color: var(--text-muted); font-size: 0.88rem; margin-top: 0.2rem;">Track incoming supplier purchase orders, live piece balance, and pending raw material weight.</p>
                        </div>

                    </div>
                </div>

                <!-- Page Navigation Tabs -->
                <div class="page-nav-tabs">
                    <button type="button" class="tab-btn active" id="tabBtnEntry" onclick="switchMainTab('entry')">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                        </svg>
                        <span>Order Entry &amp; Recent Orders</span>
                    </button>
                    <button type="button" class="tab-btn" id="tabBtnReport" onclick="switchMainTab('report')">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="20" x2="18" y2="10"></line>
                            <line x1="12" y1="20" x2="12" y2="4"></line>
                            <line x1="6" y1="20" x2="6" y2="14"></line>
                        </svg>
                        <span>📊 Summary Report Generator</span>
                    </button>
                    <button type="button" class="btn-row-action" onclick="jumpToRecentOrders()" style="margin-left: auto; background: rgba(99, 102, 241, 0.1); color: var(--primary); border: 1px solid rgba(99, 102, 241, 0.25); padding: 0.5rem 0.95rem; font-size: 0.84rem;" title="Jump directly to Recent Pending Orders table to view or edit">
                        <span>Jump to Orders Table &darr;</span>
                    </button>
                </div>

                <!-- Status Alerts -->
                <?php if (isset($_GET['status']) && $_GET['status'] === 'success'): ?>
                    <div id="statusAlert" class="alert alert-success" style="margin-bottom: 1.5rem; background: rgba(16, 185, 129, 0.15); color: #059669; border: 1px solid rgba(16, 185, 129, 0.3); border-radius: 8px; padding: 1rem 1.25rem;">
                        ✅ Order details successfully saved into the system! (<?php echo htmlspecialchars($_GET['count'] ?? '1'); ?> item(s) processed)
                    </div>
                <?php elseif (isset($_GET['status']) && $_GET['status'] === 'updated'): ?>
                    <div id="statusAlert" class="alert alert-success" style="margin-bottom: 1.5rem; background: rgba(16, 185, 129, 0.15); color: #059669; border: 1px solid rgba(16, 185, 129, 0.3); border-radius: 8px; padding: 1rem 1.25rem;">
                        ✅ Order #<?php echo htmlspecialchars($_GET['id'] ?? ''); ?> details successfully updated!
                    </div>
                <?php elseif (isset($_GET['status']) && $_GET['status'] === 'deleted'): ?>
                    <div id="statusAlert" class="alert alert-success" style="margin-bottom: 1.5rem; background: rgba(239, 68, 68, 0.15); color: #dc2626; border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 8px; padding: 1rem 1.25rem;">
                        🗑️ Order #<?php echo htmlspecialchars($_GET['id'] ?? ''); ?> was permanently deleted from the system.
                    </div>
                <?php elseif (isset($_GET['status']) && $_GET['status'] === 'error'): ?>
                    <div id="statusAlert" class="alert alert-error" style="margin-bottom: 1.5rem; background: rgba(239, 68, 68, 0.15); color: #dc2626; border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 8px; padding: 1rem 1.25rem;">
                        ⚠️ <?php echo htmlspecialchars($_GET['message'] ?? 'An error occurred while saving order details.'); ?>
                    </div>
                <?php endif; ?>

                <script>
                    setTimeout(function() {
                        var alertBox = document.getElementById('statusAlert');
                        if (alertBox) {
                            alertBox.style.transition = 'opacity 0.5s ease';
                            alertBox.style.opacity = '0';
                            setTimeout(function() { alertBox.style.display = 'none'; }, 500);
                        }
                    }, 4000);
                </script>

                <!-- TAB 1: ORDER ENTRY VIEW -->
                <div id="entryView" class="main-tab-view active">
                    <!-- MAIN ORDER FORM -->
                    <form id="pendingOrderForm" action="insert_casting_forging_order.php" method="POST">
                    
                    <!-- 2 MAJOR INPUT BOXES FIRST (As requested in gold.docx) -->
                    <div class="major-boxes-card">
                        <div class="major-boxes-title">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="20" y1="8" x2="20" y2="14"></line><line x1="23" y1="11" x2="17" y2="11"></line></svg>
                            Primary Details
                        </div>
                        <div class="major-grid">
                            <!-- Supplier Name -->
                            <div class="major-input-group">
                                <label for="supplier_name">
                                    <span>Supplier Name</span>
                                    <span style="color: #ef4444;">*</span>
                                </label>
                                <input type="text" 
                                       id="supplier_name" 
                                       name="supplier_name" 
                                       class="major-input" 
                                       placeholder="Enter or select supplier name..." 
                                       list="supplier_list" 
                                       autocomplete="off" 
                                       required>
                                <datalist id="supplier_list">
                                    <?php foreach ($suppliers as $s): ?>
                                        <option value="<?php echo htmlspecialchars($s); ?>"></option>
                                    <?php endforeach; ?>
                                </datalist>
                                <div class="helper-text">Specify casting foundry or forging supplier.</div>
                            </div>
                        </div>
                    </div>

                    <!-- SMALL INPUT BOXES SECTION (As requested in gold.docx) -->
                    <div class="items-section-card">
                        <div class="items-section-header">
                            <div>
                                <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--heading-color); display: flex; align-items: center; gap: 0.5rem;">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>
                                    Order Line Items (6 Small Input Boxes)
                                </h3>
                                <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                                    Fields: 1. PO No. &bull; 2. PO Date &bull; 3. Item Part No. &bull; 4. Unit Wt (kg) &bull; 5. Order Qty &bull; 6. Received Qty &bull; 7. Balance in pcs &bull; 8. Balance in kgs
                                </p>
                            </div>
                        </div>

                        <!-- Container for dynamic order rows -->
                        <div id="orderRowsContainer">
                            <!-- Row 1 -->
                            <div class="order-row" data-row-index="0">
                                <div class="order-row-header">
                                    <span class="row-badge">Line Item #1</span>
                                    <span class="row-status-text" style="font-size: 0.8rem; font-weight: 600; color: var(--text-muted);">Status: Initializing</span>
                                </div>
                                <div class="small-inputs-grid">
                                    <!-- 1. Po No. -->
                                    <div class="small-input-group">
                                        <label>1. PO No. *</label>
                                        <input type="text" name="po_no[]" placeholder="e.g. PO-5011" required>
                                    </div>

                                    <!-- 2. Po date -->
                                    <div class="small-input-group">
                                        <label>2. PO Date *</label>
                                        <input type="date" name="po_date[]" value="<?php echo date('Y-m-d'); ?>" required>
                                    </div>

                                    <!-- 3. Item part no. -->
                                    <div class="small-input-group">
                                        <label>3. Item Part No. *</label>
                                        <input type="text" 
                                               name="item_part_no[]" 
                                               class="item-part-input" 
                                               placeholder="Type or select part..." 
                                               list="parts_list" 
                                               autocomplete="off" 
                                               required>
                                    </div>

                                    <!-- 4. Unit Input Weight (kg/pc) -->
                                    <div class="small-input-group">
                                        <label>4. Unit Wt (kg) *</label>
                                        <input type="number" 
                                               step="0.0001" 
                                               min="0" 
                                               name="input_weight[]" 
                                               class="calc-input-weight input-weight-field" 
                                               placeholder="0.0000" 
                                               title="Input weight auto-fetched from item master" 
                                               required>
                                    </div>

                                    <!-- 5. Order qty -->
                                    <div class="small-input-group">
                                        <label>5. Order Qty *</label>
                                        <input type="number" 
                                               step="any" 
                                               min="0" 
                                               name="order_qty[]" 
                                               class="calc-order-qty" 
                                               placeholder="0" 
                                               required>
                                    </div>

                                    <!-- 6. Received qty -->
                                    <div class="small-input-group">
                                        <label>6. Received Qty</label>
                                        <input type="number" 
                                               step="any" 
                                               min="0" 
                                               name="received_qty[]" 
                                               class="calc-rcvd-qty" 
                                               placeholder="0" 
                                               value="0">
                                    </div>

                                    <!-- 7. Balance in pcs. -->
                                    <div class="small-input-group">
                                        <label>7. Balance (pcs)</label>
                                        <input type="text" 
                                               name="balance_qty[]" 
                                               class="calc-balance-qty balance-input" 
                                               placeholder="0" 
                                               readonly>
                                    </div>

                                    <!-- 8. Balance in kgs -->
                                    <div class="small-input-group">
                                        <label>8. Balance (kg)</label>
                                        <input type="text" 
                                               name="balance_weight_kg[]" 
                                               class="calc-balance-kg balance-input weight-balance-input" 
                                               placeholder="0.00" 
                                               readonly>
                                    </div>

                                    <!-- Action Button -->
                                    <div class="small-input-group action-col">
                                        <button type="button" class="remove-row-btn" title="Remove line item" disabled>
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Add Item Row Button -->
                        <button type="button" id="btnAddRow" class="btn-add-row">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                            Add Another Line Item for this Supplier
                        </button>

                        <!-- Live Summary Bar -->
                        <div class="order-summary-bar">
                            <div class="summary-metric">
                                Total Items: <strong id="summaryTotalItems">1</strong>
                            </div>
                            <div class="summary-metric">
                                Total Order Qty: <strong id="summaryTotalOrder">0 pcs</strong>
                            </div>
                            <div class="summary-metric">
                                Total Received Qty: <strong id="summaryTotalReceived">0 pcs</strong>
                            </div>
                            <div class="summary-metric" style="color: var(--primary);">
                                Net Pending Balance: <strong id="summaryTotalBalance" style="color: var(--primary); font-size: 1.15rem;">0 pcs</strong>
                            </div>
                            <div class="summary-metric" style="color: #2563EB;">
                                Net Pending Weight: <strong id="summaryTotalBalanceKg" style="color: #2563EB; font-size: 1.25rem;">0.00 kg</strong>
                            </div>
                        </div>

                        <!-- Submit Buttons -->
                        <div class="form-actions-bar">
                            <button type="reset" class="btn-reset" id="btnResetForm">Reset Form</button>
                            <button type="submit" class="btn-save-order">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                Save Pending Order(s)
                            </button>
                        </div>
                    </div>
                </form>

                <!-- Part Numbers Datalist -->
                <datalist id="parts_list">
                    <?php foreach ($partNumbers as $p): ?>
                        <option value="<?php echo htmlspecialchars($p['item_part_no']); ?>">
                            <?php echo htmlspecialchars($p['item_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </datalist>

                <!-- RECENT PENDING ORDERS TABLE -->
                <div id="recentOrdersSection" class="items-section-card" style="margin-top: 3rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 1rem;">
                        <div>
                            <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--heading-color);">
                                Recent Casting &amp; Forging Pending Orders
                            </h3>
                            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                                Instant overview of the latest entries submitted through this form.
                                <span id="recentOrdersFilterInfo" style="margin-left: 0.35rem; font-weight: 600; color: var(--primary);"></span>
                            </p>
                        </div>
                        <div style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
                            <div class="recent-supplier-filter-box">
                                <label for="recentSupplierFilter">By Supplier</label>
                                <select id="recentSupplierFilter" class="recent-supplier-select" onchange="filterRecentOrdersBySupplier()">
                                    <option value="all">All Suppliers</option>
                                    <?php foreach ($suppliers as $sup): ?>
                                        <option value="<?php echo htmlspecialchars($sup); ?>"><?php echo htmlspecialchars($sup); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="button" class="btn-row-action" onclick="printRecentFilteredSupplierReport()" style="display: inline-flex; align-items: center; gap: 8px; padding: 0.6rem 1.25rem; background: rgba(59, 130, 246, 0.12); color: #2563EB; border: 1px solid rgba(59, 130, 246, 0.3); border-radius: 8px; font-weight: 600; font-size: 0.88rem; cursor: pointer; transition: all 0.2s;" title="Print full comprehensive supplier breakdown with all parts, balances, and completion status">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="6 9 6 2 18 2 18 9"></polyline>
                                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                                    <rect x="6" y="14" width="12" height="8"></rect>
                                </svg>
                                <span>Print Full Supplier Report</span>
                            </button>
                        </div>
                    </div>

                    <?php if (count($recentOrders) > 0): ?>
                        <div class="table-responsive">
                            <table class="custom-data-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Supplier Name</th>
                                        <th>PO No.</th>
                                        <th>PO Date</th>
                                        <th>Part No.</th>
                                        <th>Unit Wt (kg)</th>
                                        <th>Order Qty</th>
                                        <th>Received</th>
                                        <th>Balance (pcs)</th>
                                        <th>Balance (kg)</th>
                                        <th>Status</th>
                                        <th>Added</th>
                                        <th style="text-align: center; min-width: 150px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="recentOrdersTbody">
                                    <?php foreach ($recentOrders as $order): ?>
                                        <tr data-order-id="<?php echo $order['id']; ?>">
                                            <td style="white-space: nowrap;">#<?php echo $order['id']; ?></td>
                                            <td style="font-weight: 600;"><?php echo htmlspecialchars($order['supplier_name']); ?></td>
                                            <td style="white-space: nowrap;"><strong><?php echo htmlspecialchars($order['po_no']); ?></strong></td>
                                            <td style="white-space: nowrap;"><?php echo htmlspecialchars($order['po_date']); ?></td>
                                            <td style="white-space: nowrap;"><?php echo htmlspecialchars($order['item_part_no']); ?></td>
                                            <td style="white-space: nowrap;"><?php echo number_format((float)($order['input_weight'] ?? 0), 4); ?></td>
                                            <td style="white-space: nowrap;"><?php echo number_format($order['order_qty']); ?></td>
                                            <td style="white-space: nowrap;"><?php echo number_format($order['received_qty']); ?></td>
                                            <td style="font-weight: 700; color: var(--primary); white-space: nowrap;">
                                                <?php echo number_format($order['balance_qty']); ?>
                                            </td>
                                            <td style="font-weight: 700; color: #2563EB; white-space: nowrap;">
                                                <?php echo number_format((float)($order['balance_weight_kg'] ?? 0), 2); ?> kg
                                            </td>
                                            <td style="white-space: nowrap;">
                                                <?php 
                                                    $st = $order['status'] ?? 'Pending';
                                                    $badgeClass = 'badge-pending';
                                                    if ($st === 'Completed') $badgeClass = 'badge-completed';
                                                    elseif ($st === 'Partially Received') $badgeClass = 'badge-partially';
                                                ?>
                                                <span class="badge-status <?php echo $badgeClass; ?>">
                                                    <?php echo htmlspecialchars($st); ?>
                                                </span>
                                            </td>
                                            <td style="font-size: 0.78rem; color: var(--text-muted); white-space: nowrap;">
                                                <?php echo date('d M Y', strtotime($order['created_at'])); ?>
                                            </td>
                                            <td style="text-align: center; white-space: nowrap;">
                                                <div style="display: inline-flex; gap: 6px; align-items: center; justify-content: center;">
                                                    <button type="button" 
                                                            class="btn-row-action" 
                                                            onclick="printFullSupplierReport('<?php echo htmlspecialchars($order['supplier_name'], ENT_QUOTES, 'UTF-8'); ?>')"
                                                            title="Print full report for <?php echo htmlspecialchars($order['supplier_name']); ?>"
                                                            style="background: rgba(59, 130, 246, 0.08); color: #2563EB; border: 1px solid rgba(59, 130, 246, 0.25);">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                            <polyline points="6 9 6 2 18 2 18 9"></polyline>
                                                            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                                                            <rect x="6" y="14" width="12" height="8"></rect>
                                                        </svg>
                                                        Report
                                                    </button>
                                                    <button type="button" 
                                                            class="btn-row-action btn-row-edit" 
                                                            data-order="<?php echo htmlspecialchars(json_encode($order), ENT_QUOTES, 'UTF-8'); ?>"
                                                            title="Edit Order #<?php echo $order['id']; ?>">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                                        </svg>
                                                        Edit
                                                    </button>
                                                    <button type="button" 
                                                            class="btn-row-action btn-row-delete" 
                                                            data-id="<?php echo $order['id']; ?>" 
                                                            data-po="<?php echo htmlspecialchars($order['po_no']); ?>" 
                                                            data-supplier="<?php echo htmlspecialchars($order['supplier_name']); ?>"
                                                            title="Delete Order #<?php echo $order['id']; ?>">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                            <polyline points="3 6 5 6 21 6"></polyline>
                                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                                            <line x1="10" y1="11" x2="10" y2="17"></line>
                                                            <line x1="14" y1="11" x2="14" y2="17"></line>
                                                        </svg>
                                                        Delete
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div style="text-align: center; padding: 3rem 1rem; color: var(--text-muted);">
                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 0.75rem; opacity: 0.6;"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                            <p style="font-size: 1rem; font-weight: 500;">No pending orders recorded yet.</p>
                            <p style="font-size: 0.85rem; margin-top: 0.25rem;">Use the form above to add your first supplier PO details.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <!-- END TAB 1: ENTRY VIEW -->

            <!-- TAB 2: SUMMARY REPORT VIEW -->
            <div id="reportView" class="main-tab-view" style="display: none;">
                
                <!-- Report Generator Controls Card -->
                <div class="report-generator-card">
                    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
                        <div>
                            <h3 style="font-size: 1.25rem; font-weight: 700; color: var(--heading-color); margin: 0; display: flex; align-items: center; gap: 0.6rem;">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="18" y1="20" x2="18" y2="10"></line>
                                    <line x1="12" y1="20" x2="12" y2="4"></line>
                                    <line x1="6" y1="20" x2="6" y2="14"></line>
                                </svg>
                                Generate Summary Report
                            </h3>
                            <p style="font-size: 0.85rem; color: var(--text-muted); margin: 0.25rem 0 0 0;">
                                Select aggregation level, apply filters, and generate an instant consolidated summary of pending orders and weights.
                            </p>
                        </div>
                    </div>

                    <form id="reportFilterForm" onsubmit="event.preventDefault(); generateSummaryReport();">
                        <div class="report-filter-grid">
                            <!-- Group By -->
                            <div class="report-filter-group">
                                <label for="rep_group_by">Report Grouping *</label>
                                <select id="rep_group_by" onchange="generateSummaryReport()">
                                    <option value="supplier" selected>🏢 By Supplier Summary</option>
                                    <option value="part">⚙️ By Item Part No. Summary</option>
                                    <option value="po">📋 Detailed PO-wise Summary</option>
                                </select>
                            </div>

                            <!-- Supplier Filter -->
                            <div class="report-filter-group">
                                <label for="rep_supplier">Filter Supplier</label>
                                <select id="rep_supplier" onchange="generateSummaryReport()">
                                    <option value="all">All Suppliers (Overall)</option>
                                    <?php foreach ($suppliers as $sup): ?>
                                        <option value="<?php echo htmlspecialchars($sup); ?>"><?php echo htmlspecialchars($sup); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Part Filter -->
                            <div class="report-filter-group">
                                <label for="rep_part">Filter Part No.</label>
                                <input type="text" id="rep_part" placeholder="All Parts or type part..." list="parts_list" oninput="generateSummaryReport()">
                            </div>

                            <!-- Status Filter -->
                            <div class="report-filter-group">
                                <label for="rep_status">Filter Status</label>
                                <select id="rep_status" onchange="generateSummaryReport()">
                                    <option value="all" selected>All Statuses</option>
                                    <option value="Pending">Pending Only</option>
                                    <option value="Partially Received">Partially Received</option>
                                    <option value="Completed">Completed</option>
                                </select>
                            </div>

                            <!-- Date From -->
                            <div class="report-filter-group">
                                <label for="rep_date_from">PO Date From</label>
                                <input type="date" id="rep_date_from" onchange="generateSummaryReport()" oninput="generateSummaryReport()">
                            </div>

                            <!-- Date To -->
                            <div class="report-filter-group">
                                <label for="rep_date_to">PO Date To</label>
                                <input type="date" id="rep_date_to" onchange="generateSummaryReport()" oninput="generateSummaryReport()">
                            </div>
                        </div>

                        <!-- Report Action Buttons -->
                        <div class="report-actions-row">
                            <button type="button" onclick="generateSummaryReport()" class="btn-primary" style="display: inline-flex; align-items: center; gap: 8px; padding: 0.65rem 1.4rem;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <polygon points="5 3 19 12 5 21 5 3"></polygon>
                                </svg>
                                <span>Generate Report</span>
                            </button>

                            <button type="button" class="btn-reset" onclick="resetReportFilters()" style="padding: 0.65rem 1.25rem;">
                                <span>Reset Filters</span>
                            </button>

                            <div style="margin-left: auto; display: flex; gap: 0.75rem;">
                                <button type="button" class="btn-row-action" onclick="exportSummaryCSV()" style="background: rgba(16, 185, 129, 0.12); color: #059669; border: 1px solid rgba(16, 185, 129, 0.3); font-size: 0.88rem; padding: 0.6rem 1.2rem;">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                        <polyline points="7 10 12 15 17 10"></polyline>
                                        <line x1="12" y1="15" x2="12" y2="3"></line>
                                    </svg>
                                    <span>Export CSV</span>
                                </button>

                                <button type="button" class="btn-row-action" onclick="printSummaryReport()" style="background: rgba(59, 130, 246, 0.12); color: #2563EB; border: 1px solid rgba(59, 130, 246, 0.3); font-size: 0.88rem; padding: 0.6rem 1.2rem;">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="6 9 6 2 18 2 18 9"></polyline>
                                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                                        <rect x="6" y="14" width="12" height="8"></rect>
                                    </svg>
                                    <span>Print Report</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Generated Report Display Card -->
                <div class="report-output-card" id="generatedReportArea">
                    
                    <!-- Report Header Banner -->
                    <div class="report-banner">
                        <div class="report-title-box">
                            <h2 id="reportDisplayTitle">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                    <polyline points="14 2 14 8 20 8"></polyline>
                                    <line x1="16" y1="13" x2="8" y2="13"></line>
                                    <line x1="16" y1="17" x2="8" y2="17"></line>
                                    <polyline points="10 9 9 9 8 9"></polyline>
                                </svg>
                                <span id="reportHeaderMainText">Supplier Summary Report</span>
                            </h2>
                            <p style="font-size: 0.85rem; color: var(--text-muted); margin: 0.35rem 0 0 0;">
                                ERP System &bull; Casting &amp; Forging Procurement Management
                            </p>
                            <div class="report-meta-badges">
                                <span class="report-meta-badge" id="reportMetaGrouping">Grouping: By Supplier</span>
                                <span class="report-meta-badge" id="reportMetaFilter">Filter: All Statuses</span>
                                <span class="report-meta-badge" id="reportMetaDateRange" style="color: #2563EB; font-weight: 700; border-color: rgba(37, 99, 235, 0.3);">Dates: All Dates</span>
                                <span class="report-meta-badge" id="reportMetaDate">Generated: <?php echo date('d M Y, h:i A'); ?></span>
                            </div>
                        </div>

                        <div style="text-align: right;">
                            <div style="font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted);">Grand Pending Weight</div>
                            <div id="bannerTotalWeightKg" style="font-size: 1.85rem; font-weight: 800; color: #2563EB;">0.00 kg</div>
                            <div id="bannerTotalWeightMt" style="font-size: 0.82rem; color: var(--text-muted); font-weight: 600;">(0.00 Metric Tons)</div>
                        </div>
                    </div>

                    <!-- Summary KPI Highlights -->
                    <div class="report-kpi-grid">
                        <div class="report-kpi-box" style="border-left: 4px solid var(--primary);">
                            <div class="report-kpi-title">Records Analyzed</div>
                            <div class="report-kpi-value" id="kpiRepOrdersCount">0</div>
                        </div>
                        <div class="report-kpi-box" style="border-left: 4px solid #6366f1;">
                            <div class="report-kpi-title">Total Ordered Qty</div>
                            <div class="report-kpi-value" id="kpiRepOrderQty">0 pcs</div>
                        </div>
                        <div class="report-kpi-box" style="border-left: 4px solid #10b981;">
                            <div class="report-kpi-title">Total Received Qty</div>
                            <div class="report-kpi-value" id="kpiRepReceivedQty" style="color: #059669;">0 pcs</div>
                        </div>
                        <div class="report-kpi-box" style="border-left: 4px solid #f59e0b;">
                            <div class="report-kpi-title">Pending Balance (pcs)</div>
                            <div class="report-kpi-value" id="kpiRepBalancePcs" style="color: #d97706;">0 pcs</div>
                        </div>
                        <div class="report-kpi-box" style="border-left: 4px solid #2563eb;">
                            <div class="report-kpi-title">Pending Weight (kg)</div>
                            <div class="report-kpi-value" id="kpiRepBalanceKg" style="color: #2563eb;">0.00 kg</div>
                        </div>
                    </div>

                    <!-- Report Table Container -->
                    <div class="table-responsive" style="margin-top: 1rem;">
                        <table class="report-summary-table" id="summaryReportTable">
                            <thead id="summaryReportThead">
                                <!-- Populated dynamically by JS -->
                            </thead>
                            <tbody id="summaryReportTbody">
                                <!-- Populated dynamically by JS -->
                            </tbody>
                            <tfoot id="summaryReportTfoot">
                                <!-- Populated dynamically by JS -->
                            </tfoot>
                        </table>
                    </div>

                    <div style="margin-top: 1.5rem; display: flex; justify-content: space-between; align-items: center; font-size: 0.8rem; color: var(--text-muted); border-top: 1px solid var(--input-border); padding-top: 1rem;">
                        <span>* Live calculation: Balance (pcs) = Order Qty - Received Qty | Balance (kg) = Balance (pcs) &times; Unit Weight</span>
                        <span>ERP Inventory System</span>
                    </div>
                </div>

            </div>
            <!-- END TAB 2: SUMMARY REPORT VIEW -->

            </div>
        </main>
    </div>

    <!-- JavaScript for Theme Toggle, Dynamic Rows, and Real-Time Balance Calculations -->
    <script>
        // Global Master Data
        const ITEM_MASTER_DATA = <?php echo json_encode($itemMasterMap); ?>;
        const ALL_ORDERS_DATA = <?php echo json_encode($allOrders, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

        document.addEventListener('DOMContentLoaded', function() {
            // 1. Theme Toggle
            const themeToggleBtn = document.getElementById('theme-toggle-btn');
            const themeIcon = document.getElementById('theme-icon');
            
            const sunIcon = '<circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>';
            const moonIcon = '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>';

            function updateIcon(theme) {
                if (themeIcon) {
                    themeIcon.innerHTML = theme === 'dark' ? sunIcon : moonIcon;
                }
            }
            updateIcon(document.documentElement.getAttribute('data-theme'));

            if (themeToggleBtn) {
                themeToggleBtn.addEventListener('click', () => {
                    let currentTheme = document.documentElement.getAttribute('data-theme');
                    let newTheme = currentTheme === 'dark' ? 'light' : 'dark';
                    document.documentElement.setAttribute('data-theme', newTheme);
                    localStorage.setItem('erp-theme', newTheme);
                    updateIcon(newTheme);
                });
            }

            // Item Master Map is defined globally

            // 2. Dynamic Calculation of Balance in pcs. and Balance in kgs (gold.docx)
            const container = document.getElementById('orderRowsContainer');
            const btnAddRow = document.getElementById('btnAddRow');
            const form = document.getElementById('pendingOrderForm');

            function calculateRow(row) {
                const partInput = row.querySelector('.item-part-input');
                const wtInput = row.querySelector('.calc-input-weight');
                const orderInput = row.querySelector('.calc-order-qty');
                const rcvdInput = row.querySelector('.calc-rcvd-qty');
                const balInput = row.querySelector('.calc-balance-qty');
                const balKgInput = row.querySelector('.calc-balance-kg');
                const statusText = row.querySelector('.row-status-text');

                // Auto-fetch input weight from item master when part no. is selected/typed
                const partNo = (partInput.value || '').trim();
                if (partNo && ITEM_MASTER_DATA[partNo] && wtInput.dataset.manual !== 'true') {
                    wtInput.value = ITEM_MASTER_DATA[partNo].input_weight;
                }

                const inputWeight = parseFloat(wtInput.value) || 0;
                const order = parseFloat(orderInput.value) || 0;
                const rcvd = parseFloat(rcvdInput.value) || 0;
                
                // Balance/Remaining in pcs = Order qty - Received qty
                const balancePcs = Math.max(0, order - rcvd);
                balInput.value = balancePcs;

                // Balance/Remaining qty in kgs = Balance pcs * Input weight
                const balanceKg = (balancePcs * inputWeight).toFixed(2);
                balKgInput.value = balanceKg;

                if (statusText) {
                    if (order <= 0) {
                        statusText.innerHTML = '<span style="color:var(--text-muted);">Status: Draft</span>';
                    } else if (rcvd >= order) {
                        statusText.innerHTML = '<span style="color:#059669;">Status: Completed (' + balanceKg + ' kg)</span>';
                    } else if (rcvd > 0) {
                        statusText.innerHTML = '<span style="color:#4f46e5;">Status: Partially Received (' + Math.round((rcvd/order)*100) + '%, ' + balanceKg + ' kg remaining)</span>';
                    } else {
                        statusText.innerHTML = '<span style="color:#d97706;">Status: Pending Full Receipt (' + balanceKg + ' kg remaining)</span>';
                    }
                }

                updateGrandSummary();
            }

            function updateGrandSummary() {
                const rows = container.querySelectorAll('.order-row');
                let totalOrder = 0;
                let totalReceived = 0;
                let totalBalancePcs = 0;
                let totalBalanceKg = 0;

                rows.forEach(r => {
                    const order = parseFloat(r.querySelector('.calc-order-qty').value) || 0;
                    const rcvd = parseFloat(r.querySelector('.calc-rcvd-qty').value) || 0;
                    const wt = parseFloat(r.querySelector('.calc-input-weight').value) || 0;
                    const balPcs = Math.max(0, order - rcvd);
                    const balKg = balPcs * wt;

                    totalOrder += order;
                    totalReceived += rcvd;
                    totalBalancePcs += balPcs;
                    totalBalanceKg += balKg;
                });

                document.getElementById('summaryTotalItems').textContent = rows.length;
                document.getElementById('summaryTotalOrder').textContent = totalOrder.toLocaleString() + ' pcs';
                document.getElementById('summaryTotalReceived').textContent = totalReceived.toLocaleString() + ' pcs';
                document.getElementById('summaryTotalBalance').textContent = totalBalancePcs.toLocaleString() + ' pcs';
                document.getElementById('summaryTotalBalanceKg').textContent = totalBalanceKg.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' kg';

                // Manage disabled state of delete buttons
                const removeButtons = container.querySelectorAll('.remove-row-btn');
                removeButtons.forEach(btn => {
                    btn.disabled = rows.length === 1;
                });
            }

            // Bind listeners to a row
            function attachRowListeners(row) {
                const partInput = row.querySelector('.item-part-input');
                const wtInput = row.querySelector('.calc-input-weight');
                const orderInput = row.querySelector('.calc-order-qty');
                const rcvdInput = row.querySelector('.calc-rcvd-qty');
                const removeBtn = row.querySelector('.remove-row-btn');

                partInput.addEventListener('input', () => {
                    wtInput.dataset.manual = 'false';
                    calculateRow(row);
                });
                partInput.addEventListener('change', () => {
                    wtInput.dataset.manual = 'false';
                    calculateRow(row);
                });
                wtInput.addEventListener('input', () => {
                    wtInput.dataset.manual = 'true';
                    calculateRow(row);
                });
                orderInput.addEventListener('input', () => calculateRow(row));
                rcvdInput.addEventListener('input', () => calculateRow(row));

                if (removeBtn) {
                    removeBtn.addEventListener('click', () => {
                        const allRows = container.querySelectorAll('.order-row');
                        if (allRows.length > 1) {
                            row.remove();
                            // Renumber badges
                            container.querySelectorAll('.order-row').forEach((r, idx) => {
                                r.querySelector('.row-badge').textContent = 'Line Item #' + (idx + 1);
                            });
                            updateGrandSummary();
                        }
                    });
                }

                calculateRow(row);
            }

            // Initialize existing rows
            container.querySelectorAll('.order-row').forEach(attachRowListeners);

            // 3. Add Row Event
            if (btnAddRow) {
                btnAddRow.addEventListener('click', () => {
                    const currentRows = container.querySelectorAll('.order-row');
                    const nextIndex = currentRows.length;
                    const firstRow = currentRows[0];
                    const newRow = firstRow.cloneNode(true);

                    // Reset values in cloned row
                    newRow.setAttribute('data-row-index', nextIndex);
                    newRow.querySelector('.row-badge').textContent = 'Line Item #' + (nextIndex + 1);
                    
                    const inputs = newRow.querySelectorAll('input');
                    inputs.forEach(input => {
                        if (input.name === 'po_date[]') {
                            input.value = new Date().toISOString().split('T')[0];
                        } else if (input.name === 'received_qty[]') {
                            input.value = '0';
                        } else if (input.name === 'balance_qty[]') {
                            input.value = '0';
                        } else if (input.name === 'balance_weight_kg[]') {
                            input.value = '0.00';
                        } else if (input.name === 'input_weight[]') {
                            input.value = '';
                            input.dataset.manual = 'false';
                        } else {
                            input.value = '';
                        }
                    });

                    container.appendChild(newRow);
                    attachRowListeners(newRow);
                    
                    // Smoothly focus first input of new row
                    newRow.querySelector('input[name="po_no[]"]').focus();
                });
            }


            // 4. Edit & Delete Order Modal Handlers
            const editModal = document.getElementById('editOrderModal');
            const deleteModal = document.getElementById('deleteOrderModal');
            const editForm = document.getElementById('editOrderForm');
            const deleteForm = document.getElementById('deleteOrderForm');

            function openEditModal(order) {
                if (!editModal) return;
                document.getElementById('edit_order_id').value = order.id || '';
                document.getElementById('editModalOrderBadge').textContent = '#' + (order.id || '');
                document.getElementById('edit_supplier_name').value = order.supplier_name || '';
                                document.getElementById('edit_po_no').value = order.po_no || '';
                document.getElementById('edit_po_date').value = order.po_date || '';
                document.getElementById('edit_item_part_no').value = order.item_part_no || '';
                document.getElementById('edit_input_weight').value = parseFloat(order.input_weight || 0) || '';
                document.getElementById('edit_order_qty').value = parseFloat(order.order_qty || 0);
                document.getElementById('edit_received_qty').value = parseFloat(order.received_qty || 0);

                recalcEditModal();
                editModal.classList.add('active');
                document.body.style.overflow = 'hidden';
            }

            function closeEditModal() {
                if (!editModal) return;
                editModal.classList.remove('active');
                document.body.style.overflow = '';
            }

            function recalcEditModal() {
                const partNo = document.getElementById('edit_item_part_no').value.trim();
                const wtInput = document.getElementById('edit_input_weight');
                const ordQty = parseFloat(document.getElementById('edit_order_qty').value) || 0;
                const recQty = parseFloat(document.getElementById('edit_received_qty').value) || 0;
                const unitWt = parseFloat(wtInput.value) || 0;

                const balPcs = Math.max(0, ordQty - recQty);
                const balKg = balPcs * unitWt;

                document.getElementById('edit_calc_balance_pcs').textContent = balPcs.toLocaleString() + ' pcs';
                document.getElementById('edit_calc_balance_kg').textContent = balKg.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' kg';

                const badge = document.getElementById('edit_calc_status_badge');
                if (balPcs === 0 && (ordQty > 0 || recQty > 0)) {
                    badge.textContent = 'Completed';
                    badge.className = 'badge-status badge-completed';
                } else if (recQty > 0 && balPcs > 0) {
                    badge.textContent = 'Partially Received';
                    badge.className = 'badge-status badge-partially';
                } else {
                    badge.textContent = 'Pending';
                    badge.className = 'badge-status badge-pending';
                }
            }

            // Auto-update unit weight if part changed in edit modal
            const editPartInput = document.getElementById('edit_item_part_no');
            if (editPartInput) {
                editPartInput.addEventListener('change', () => {
                    const cleanPart = editPartInput.value.trim();
                    if (ITEM_MASTER_DATA[cleanPart] && ITEM_MASTER_DATA[cleanPart].input_weight > 0) {
                        document.getElementById('edit_input_weight').value = ITEM_MASTER_DATA[cleanPart].input_weight;
                    }
                    recalcEditModal();
                });
                editPartInput.addEventListener('input', () => {
                    const cleanPart = editPartInput.value.trim();
                    if (ITEM_MASTER_DATA[cleanPart] && ITEM_MASTER_DATA[cleanPart].input_weight > 0) {
                        document.getElementById('edit_input_weight').value = ITEM_MASTER_DATA[cleanPart].input_weight;
                    }
                    recalcEditModal();
                });
            }

            ['edit_input_weight', 'edit_order_qty', 'edit_received_qty'].forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    el.addEventListener('input', recalcEditModal);
                    el.addEventListener('change', recalcEditModal);
                }
            });

            // Delete modal functions
            function openDeleteModal(id, po, supplier) {
                if (!deleteModal) return;
                document.getElementById('delete_order_id').value = id;
                document.getElementById('deleteModalOrderBadge').textContent = '#' + id;
                document.getElementById('deleteModalPO').textContent = po || 'N/A';
                document.getElementById('deleteModalSupplier').textContent = supplier || 'N/A';
                deleteModal.classList.add('active');
                document.body.style.overflow = 'hidden';
            }

            function closeDeleteModal() {
                if (!deleteModal) return;
                deleteModal.classList.remove('active');
                document.body.style.overflow = '';
            }

            // Attach delegated click listeners for table row actions (works across filtering)
            const recentTbody = document.getElementById('recentOrdersTbody');
            if (recentTbody) {
                recentTbody.addEventListener('click', (e) => {
                    const reportBtn = e.target.closest('.btn-row-report');
                    if (reportBtn) {
                        const sup = reportBtn.getAttribute('data-supplier') || '';
                        printFullSupplierReport(sup);
                        return;
                    }

                    const editBtn = e.target.closest('.btn-row-edit');
                    if (editBtn) {
                        try {
                            const orderData = JSON.parse(editBtn.getAttribute('data-order'));
                            openEditModal(orderData);
                        } catch (err) {
                            console.error('Error parsing order data:', err);
                        }
                        return;
                    }

                    const deleteBtn = e.target.closest('.btn-row-delete');
                    if (deleteBtn) {
                        const id = deleteBtn.getAttribute('data-id');
                        const po = deleteBtn.getAttribute('data-po');
                        const supplier = deleteBtn.getAttribute('data-supplier');
                        openDeleteModal(id, po, supplier);
                    }
                });
            }

            // Close modal buttons & background click
            const btnCloseEdit = document.getElementById('btnCloseEditModal');
            const btnCancelEdit = document.getElementById('btnCancelEditModal');
            if (btnCloseEdit) btnCloseEdit.addEventListener('click', closeEditModal);
            if (btnCancelEdit) btnCancelEdit.addEventListener('click', closeEditModal);

            const btnCloseDelete = document.getElementById('btnCloseDeleteModal');
            const btnCancelDelete = document.getElementById('btnCancelDeleteModal');
            if (btnCloseDelete) btnCloseDelete.addEventListener('click', closeDeleteModal);
            if (btnCancelDelete) btnCancelDelete.addEventListener('click', closeDeleteModal);

            window.addEventListener('click', (e) => {
                if (e.target === editModal) closeEditModal();
                if (e.target === deleteModal) closeDeleteModal();
            });

            window.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closeEditModal();
                    closeDeleteModal();
                }
            });

            // Reset form handler
            if (form) {
                form.addEventListener('reset', () => {
                    setTimeout(() => {
                        container.querySelectorAll('.order-row').forEach(calculateRow);
                    }, 50);
                });
            }
        });
    
        // --------------------------------------------------------------------------
        // RECENT PENDING ORDERS TABLE FILTER BY SUPPLIER
        // --------------------------------------------------------------------------
        function filterRecentOrdersBySupplier() {
            const select = document.getElementById('recentSupplierFilter');
            const tbody = document.getElementById('recentOrdersTbody');
            const infoEl = document.getElementById('recentOrdersFilterInfo');
            if (!select || !tbody) return;

            const selected = select.value.trim();
            const isAll = (selected === 'all' || selected === '');

            const filtered = isAll
                ? ALL_ORDERS_DATA.slice(0, 100)
                : ALL_ORDERS_DATA.filter(o => (o.supplier_name || '').trim() === selected);

            if (infoEl) {
                if (isAll) {
                    infoEl.textContent = '';
                } else {
                    const totalBalPcs = filtered.reduce((acc, o) => acc + (parseFloat(o.balance_qty) || 0), 0);
                    const totalBalKg = filtered.reduce((acc, o) => acc + (parseFloat(o.balance_weight_kg) || 0), 0);
                    infoEl.textContent = `— Showing ${filtered.length} order${filtered.length === 1 ? '' : 's'} for ${selected} (Balance: ${totalBalPcs.toLocaleString()} pcs / ${totalBalKg.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})} kg)`;
                }
            }

            if (filtered.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="13" style="text-align: center; padding: 2.5rem 1rem; color: var(--text-muted);">
                            No orders found for supplier <strong>${escapeHtml(selected)}</strong>.
                        </td>
                    </tr>
                `;
                return;
            }

            let html = '';
            filtered.forEach(order => {
                const st = order.status || 'Pending';
                let badgeClass = 'badge-pending';
                if (st === 'Completed') badgeClass = 'badge-completed';
                else if (st === 'Partially Received') badgeClass = 'badge-partially';

                const unitWt = parseFloat(order.input_weight || 0).toFixed(4);
                const ordQty = (parseFloat(order.order_qty) || 0).toLocaleString();
                const recQty = (parseFloat(order.received_qty) || 0).toLocaleString();
                const balQty = (parseFloat(order.balance_qty) || 0).toLocaleString();
                const balKg = (parseFloat(order.balance_weight_kg) || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
                const addedDate = formatDisplayDate(order.created_at);
                const safeSupplier = escapeHtml(order.supplier_name || '');
                const safePo = escapeHtml(order.po_no || '');
                const orderJson = escapeHtml(JSON.stringify(order));

                html += `
                    <tr data-order-id="${order.id}">
                        <td style="white-space: nowrap;">#${order.id}</td>
                        <td style="font-weight: 600;">${safeSupplier}</td>
                        <td style="white-space: nowrap;"><strong>${safePo}</strong></td>
                        <td style="white-space: nowrap;">${escapeHtml(order.po_date || '')}</td>
                        <td style="white-space: nowrap;">${escapeHtml(order.item_part_no || '')}</td>
                        <td style="white-space: nowrap;">${unitWt}</td>
                        <td style="white-space: nowrap;">${ordQty}</td>
                        <td style="white-space: nowrap;">${recQty}</td>
                        <td style="font-weight: 700; color: var(--primary); white-space: nowrap;">${balQty}</td>
                        <td style="font-weight: 700; color: #2563EB; white-space: nowrap;">${balKg} kg</td>
                        <td style="white-space: nowrap;"><span class="badge-status ${badgeClass}">${escapeHtml(st)}</span></td>
                        <td style="font-size: 0.78rem; color: var(--text-muted); white-space: nowrap;">${escapeHtml(addedDate)}</td>
                        <td style="text-align: center; white-space: nowrap;">
                            <div style="display: inline-flex; gap: 6px; align-items: center; justify-content: center;">
                                <button type="button"
                                        class="btn-row-action btn-row-report"
                                        data-supplier="${safeSupplier}"
                                        title="Print full report for ${safeSupplier}"
                                        style="background: rgba(59, 130, 246, 0.08); color: #2563EB; border: 1px solid rgba(59, 130, 246, 0.25);">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="6 9 6 2 18 2 18 9"></polyline>
                                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                                        <rect x="6" y="14" width="12" height="8"></rect>
                                    </svg>
                                    Report
                                </button>
                                <button type="button"
                                        class="btn-row-action btn-row-edit"
                                        data-order="${orderJson}"
                                        title="Edit Order #${order.id}">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                    </svg>
                                    Edit
                                </button>
                                <button type="button"
                                        class="btn-row-action btn-row-delete"
                                        data-id="${order.id}"
                                        data-po="${safePo}"
                                        data-supplier="${safeSupplier}"
                                        title="Delete Order #${order.id}">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="3 6 5 6 21 6"></polyline>
                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                        <line x1="10" y1="11" x2="10" y2="17"></line>
                                        <line x1="14" y1="11" x2="14" y2="17"></line>
                                    </svg>
                                    Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            });
            tbody.innerHTML = html;
        }

        function printRecentFilteredSupplierReport() {
            const select = document.getElementById('recentSupplierFilter');
            const selected = select ? select.value.trim() : 'all';
            printFullSupplierReport(selected === 'all' ? '' : selected);
        }

        function jumpToRecentOrders() {
            switchMainTab('entry');
            const sec = document.getElementById('recentOrdersSection');
            if (sec) {
                sec.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        // --------------------------------------------------------------------------
        // SUMMARY REPORT GENERATION ENGINE
        // --------------------------------------------------------------------------

        function switchMainTab(tabName) {
            const entryView = document.getElementById('entryView');
            const reportView = document.getElementById('reportView');
            const tabBtnEntry = document.getElementById('tabBtnEntry');
            const tabBtnReport = document.getElementById('tabBtnReport');

            if (tabName === 'report') {
                if (entryView) entryView.style.display = 'none';
                if (reportView) reportView.style.display = 'block';
                if (tabBtnEntry) tabBtnEntry.classList.remove('active');
                if (tabBtnReport) tabBtnReport.classList.add('active');
                generateSummaryReport();
                window.location.hash = 'report';
            } else {
                if (reportView) reportView.style.display = 'none';
                if (entryView) entryView.style.display = 'block';
                if (tabBtnReport) tabBtnReport.classList.remove('active');
                if (tabBtnEntry) tabBtnEntry.classList.add('active');
                window.location.hash = 'entry';
            }
        }

        function resetReportFilters() {
            document.getElementById('rep_group_by').value = 'supplier';
            document.getElementById('rep_supplier').value = 'all';
            document.getElementById('rep_part').value = '';
            document.getElementById('rep_status').value = 'all';
            document.getElementById('rep_date_from').value = '';
            document.getElementById('rep_date_to').value = '';
            generateSummaryReport();
        }

        // Universal date parser supporting YYYY-MM-DD, DD-MM-YYYY, DD/MM/YYYY, and timestamps
        function parseDateToTimestamp(str, isEndOfDay) {
            if (!str) return null;
            str = String(str).trim();
            if (!str || str === '0000-00-00') return null;

            let y, m, d;
            // Case 1: YYYY-MM-DD or YYYY/MM/DD
            let match = str.match(/^(\d{4})[-/.](\d{1,2})[-/.](\d{1,2})/);
            if (match) {
                y = parseInt(match[1], 10);
                m = parseInt(match[2], 10) - 1;
                d = parseInt(match[3], 10);
            } else {
                // Case 2: DD-MM-YYYY or DD/MM/YYYY
                match = str.match(/^(\d{1,2})[-/.](\d{1,2})[-/.](\d{4})/);
                if (match) {
                    d = parseInt(match[1], 10);
                    m = parseInt(match[2], 10) - 1;
                    y = parseInt(match[3], 10);
                } else {
                    const ts = Date.parse(str);
                    if (!isNaN(ts)) {
                        const dt = new Date(ts);
                        y = dt.getFullYear();
                        m = dt.getMonth();
                        d = dt.getDate();
                    } else {
                        return null;
                    }
                }
            }

            if (isNaN(y) || isNaN(m) || isNaN(d)) return null;

            if (isEndOfDay) {
                return new Date(y, m, d, 23, 59, 59, 999).getTime();
            } else {
                return new Date(y, m, d, 0, 0, 0, 0).getTime();
            }
        }

        function formatDisplayDate(str) {
            const ts = parseDateToTimestamp(str, false);
            if (!ts) return str || '';
            const dt = new Date(ts);
            return dt.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
        }

        function generateSummaryReport() {
            const groupBy = document.getElementById('rep_group_by').value;
            const supplierFilter = document.getElementById('rep_supplier').value;
            const partFilter = document.getElementById('rep_part').value.trim().toLowerCase();
            const statusFilter = document.getElementById('rep_status').value;
            const dateFromInput = document.getElementById('rep_date_from').value;
            const dateToInput = document.getElementById('rep_date_to').value;

            // Parse start and end timestamps (start: 00:00:00, end: 23:59:59)
            let fromTs = parseDateToTimestamp(dateFromInput, false);
            let toTs = parseDateToTimestamp(dateToInput, true);

            // If user swapped dates (From > To), handle gracefully
            if (fromTs !== null && toTs !== null && fromTs > toTs) {
                const temp = fromTs;
                fromTs = parseDateToTimestamp(dateToInput, false);
                toTs = parseDateToTimestamp(dateFromInput, true);
            }

            // 1. Filter ALL_ORDERS_DATA with robust criteria
            const filteredOrders = ALL_ORDERS_DATA.filter(order => {
                if (supplierFilter !== 'all' && order.supplier_name !== supplierFilter) return false;
                if (partFilter !== '' && !order.item_part_no.toLowerCase().includes(partFilter)) return false;
                if (statusFilter !== 'all' && order.status !== statusFilter) return false;

                // Date filtering
                if (fromTs !== null || toTs !== null) {
                    const rawOrderDate = order.po_date || order.created_at || '';
                    const orderTs = parseDateToTimestamp(rawOrderDate, false);
                    if (orderTs !== null) {
                        if (fromTs !== null && orderTs < fromTs) return false;
                        if (toTs !== null && orderTs > toTs) return false;
                    }
                }
                return true;
            });

            // 2. Update Header Badges
            const groupText = groupBy === 'supplier' ? 'By Supplier' : (groupBy === 'part' ? 'By Item Part No.' : 'Detailed PO Summary');
            document.getElementById('reportHeaderMainText').textContent = groupText + ' Report';
            document.getElementById('reportMetaGrouping').textContent = 'Grouping: ' + groupText;
            document.getElementById('reportMetaFilter').textContent = 'Status: ' + (statusFilter === 'all' ? 'All Statuses' : statusFilter);

            let dateLabel = 'Dates: All Dates';
            if (dateFromInput && dateToInput) {
                dateLabel = `Dates: ${formatDisplayDate(dateFromInput)} to ${formatDisplayDate(dateToInput)}`;
            } else if (dateFromInput) {
                dateLabel = `Dates: From ${formatDisplayDate(dateFromInput)}`;
            } else if (dateToInput) {
                dateLabel = `Dates: Up to ${formatDisplayDate(dateToInput)}`;
            }
            const dateBadge = document.getElementById('reportMetaDateRange');
            if (dateBadge) dateBadge.textContent = dateLabel;

            // 3. Compute KPI Highlights
            let sumOrderQty = 0;
            let sumReceivedQty = 0;
            let sumBalancePcs = 0;
            let sumBalanceKg = 0;

            filteredOrders.forEach(o => {
                sumOrderQty += parseFloat(o.order_qty) || 0;
                sumReceivedQty += parseFloat(o.received_qty) || 0;
                sumBalancePcs += parseFloat(o.balance_qty) || 0;
                sumBalanceKg += parseFloat(o.balance_weight_kg) || 0;
            });

            document.getElementById('kpiRepOrdersCount').textContent = filteredOrders.length.toLocaleString() + ' orders';
            document.getElementById('kpiRepOrderQty').textContent = sumOrderQty.toLocaleString() + ' pcs';
            document.getElementById('kpiRepReceivedQty').textContent = sumReceivedQty.toLocaleString() + ' pcs';
            document.getElementById('kpiRepBalancePcs').textContent = sumBalancePcs.toLocaleString() + ' pcs';
            document.getElementById('kpiRepBalanceKg').textContent = sumBalanceKg.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' kg';

            document.getElementById('bannerTotalWeightKg').textContent = sumBalanceKg.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' kg';
            const mtWeight = sumBalanceKg / 1000;
            document.getElementById('bannerTotalWeightMt').textContent = '(' + mtWeight.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' Metric Tons)';

            // 4. Render Table based on Grouping
            const thead = document.getElementById('summaryReportThead');
            const tbody = document.getElementById('summaryReportTbody');
            const tfoot = document.getElementById('summaryReportTfoot');

            if (filteredOrders.length === 0) {
                thead.innerHTML = `<tr><th>Report Result</th></tr>`;
                tbody.innerHTML = `<tr><td style="text-align: center; padding: 3rem; color: var(--text-muted);">No orders match the selected report filters.</td></tr>`;
                tfoot.innerHTML = '';
                return;
            }

            if (groupBy === 'supplier') {
                renderSupplierSummaryTable(filteredOrders, thead, tbody, tfoot, sumOrderQty, sumReceivedQty, sumBalancePcs, sumBalanceKg);
            } else if (groupBy === 'part') {
                renderPartSummaryTable(filteredOrders, thead, tbody, tfoot, sumOrderQty, sumReceivedQty, sumBalancePcs, sumBalanceKg);
            } else {
                renderPoSummaryTable(filteredOrders, thead, tbody, tfoot, sumOrderQty, sumReceivedQty, sumBalancePcs, sumBalanceKg);
            }
        }

        function renderSupplierSummaryTable(orders, thead, tbody, tfoot, sumOrder, sumRec, sumBalPcs, sumBalKg) {
            thead.innerHTML = `
                <tr>
                    <th style="width: 45px; text-align: center;">#</th>
                    <th style="width: 85px;">PO No.</th>
                    <th style="width: 95px;">PO Date</th>
                    <th style="width: 140px;">Part Number</th>
                    <th>Part Description</th>
                    <th style="text-align: right; width: 95px;">Unit Wt (kg)</th>
                    <th style="text-align: right; width: 90px;">Order Qty</th>
                    <th style="text-align: right; width: 90px;">Received</th>
                    <th style="text-align: right; width: 100px; color: var(--primary);">Balance (pcs)</th>
                    <th style="text-align: right; width: 110px; color: #2563EB;">Balance (kg)</th>
                    <th style="text-align: center; width: 105px;">Fulfillment %</th>
                    <th style="text-align: center; width: 120px;">Status</th>
                </tr>
            `;

            // Group data by supplier
            const groups = {};
            orders.forEach(o => {
                const s = (o.supplier_name || 'Unknown Supplier').trim();
                if (!groups[s]) {
                    groups[s] = {
                        name: s,
                        orders: [],
                        order_qty: 0,
                        received_qty: 0,
                        balance_qty: 0,
                        balance_kg: 0
                    };
                }
                groups[s].orders.push(o);
                groups[s].order_qty += parseFloat(o.order_qty) || 0;
                groups[s].received_qty += parseFloat(o.received_qty) || 0;
                groups[s].balance_qty += parseFloat(o.balance_qty) || 0;
                groups[s].balance_kg += parseFloat(o.balance_weight_kg) || 0;
            });

            // Sort suppliers by pending weight descending, then by name
            const sortedSuppliers = Object.values(groups).sort((a, b) => {
                if (b.balance_kg !== a.balance_kg) {
                    return b.balance_kg - a.balance_kg;
                }
                return a.name.localeCompare(b.name);
            });

            let html = '';
            sortedSuppliers.forEach((g, sIdx) => {
                const supPct = g.order_qty > 0 ? Math.round((g.received_qty / g.order_qty) * 100) : 0;
                const isSupCompleted = g.balance_qty <= 0;
                const isSupPartial = !isSupCompleted && g.received_qty > 0;
                const supStatusBadge = isSupCompleted 
                    ? '<span class="badge-status badge-completed">Completed</span>' 
                    : (isSupPartial ? '<span class="badge-status badge-partially">Partially Received</span>' : '<span class="badge-status badge-pending">Pending</span>');

                // Supplier Section Header Row
                html += `
                    <tr class="supplier-section-header">
                        <td colspan="12" style="background: #e2e8f0; padding: 9px 12px; border-top: 2.5px solid #2563EB; border-bottom: 1.5px solid #94a3b8;">
                            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <span style="display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; background: #1e3a8a; color: #fff; border-radius: 4px; font-weight: 800; font-size: 0.8rem;">
                                        ${sIdx + 1}
                                    </span>
                                    <span style="font-size: 1rem; font-weight: 800; color: #0f172a; text-transform: uppercase; letter-spacing: 0.03em;">
                                        🏢 SUPPLIER: ${escapeHtml(g.name)}
                                    </span>
                                    <span style="font-size: 0.8rem; background: #fff; padding: 2px 8px; border-radius: 12px; border: 1px solid #cbd5e1; color: #475569; font-weight: 600;">
                                        ${g.orders.length} Part Order${g.orders.length > 1 ? 's' : ''}
                                    </span>
                                </div>
                                <div style="display: flex; align-items: center; gap: 12px; font-size: 0.84rem; flex-wrap: wrap;">
                                    <span>Ordered: <strong>${g.order_qty.toLocaleString()}</strong> pcs</span>
                                    <span style="color: #94a3b8;">&bull;</span>
                                    <span>Received: <strong style="color: #059669;">${g.received_qty.toLocaleString()}</strong> pcs</span>
                                    <span style="color: #94a3b8;">&bull;</span>
                                    <span>Balance: <strong style="color: var(--primary);">${g.balance_qty.toLocaleString()}</strong> pcs (<strong style="color: #2563EB;">${g.balance_kg.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})} kg</strong>)</span>
                                    <span style="color: #94a3b8;">&bull;</span>
                                    <span style="font-weight: 700;">${supPct}%</span>
                                    <span style="color: #94a3b8;">&bull;</span>
                                    ${supStatusBadge}
                                </div>
                            </div>
                        </td>
                    </tr>
                `;

                // Sort orders within supplier: Pending/Partial first, then by PO Date descending
                g.orders.sort((a, b) => {
                    const statusOrder = { 'Pending': 1, 'Partially Received': 2, 'Completed': 3 };
                    const diff = (statusOrder[a.status] || 99) - (statusOrder[b.status] || 99);
                    if (diff !== 0) return diff;
                    return (b.po_date || '').localeCompare(a.po_date || '');
                });

                // Detail rows for each part order
                g.orders.forEach((o, oIdx) => {
                    const oPartNo = (o.item_part_no || '').trim();
                    const masterInfo = ITEM_MASTER_DATA[oPartNo] || {};
                    const partDesc = masterInfo.name || '-';
                    const unitWt = parseFloat(o.input_weight) || masterInfo.input_weight || 0;
                    const ordQty = parseFloat(o.order_qty) || 0;
                    const recQty = parseFloat(o.received_qty) || 0;
                    const balQty = parseFloat(o.balance_qty) || Math.max(0, ordQty - recQty);
                    const balKg = parseFloat(o.balance_weight_kg) || (balQty * unitWt);
                    const pct = ordQty > 0 ? Math.round((recQty / ordQty) * 100) : 0;

                    const isCompleted = o.status === 'Completed' || balQty <= 0;
                    const isPartial = !isCompleted && (recQty > 0 || o.status === 'Partially Received');
                    const orderStatusBadge = isCompleted 
                        ? '<span class="badge-status badge-completed">Completed</span>' 
                        : (isPartial ? '<span class="badge-status badge-partially">Partially Received</span>' : '<span class="badge-status badge-pending">Pending</span>');

                    const progressColor = isCompleted ? '#10B981' : (isPartial ? '#3B82F6' : '#EF4444');

                    html += `
                        <tr class="supplier-order-row">
                            <td style="text-align: center; color: var(--text-muted); font-size: 0.8rem;">${sIdx + 1}.${oIdx + 1}</td>
                            <td style="font-weight: 700; color: var(--heading-color);">${escapeHtml(o.po_no)}</td>
                            <td style="white-space: nowrap; font-size: 0.84rem;">${formatDisplayDate(o.po_date)}</td>
                            <td><strong style="color: #0f172a; font-family: monospace; font-size: 0.92rem;">${escapeHtml(oPartNo)}</strong></td>
                            <td style="font-size: 0.84rem; color: var(--text-muted); max-width: 220px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="${escapeHtml(partDesc)}">${escapeHtml(partDesc)}</td>
                            <td style="text-align: right; font-size: 0.86rem;">${unitWt.toFixed(4)}</td>
                            <td style="text-align: right; font-weight: 600;">${ordQty.toLocaleString()}</td>
                            <td style="text-align: right; font-weight: 600; color: #059669;">${recQty.toLocaleString()}</td>
                            <td style="text-align: right; font-weight: 700; color: ${balQty > 0 ? 'var(--primary)' : '#059669'};">${balQty.toLocaleString()}</td>
                            <td style="text-align: right; font-weight: 700; color: #2563EB;">${balKg.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})} kg</td>
                            <td style="text-align: center;">
                                <div style="display: flex; align-items: center; justify-content: center; gap: 5px;">
                                    <div style="width: 45px; background: var(--input-border); height: 6px; border-radius: 3px; overflow: hidden;">
                                        <div style="width: ${pct}%; background: ${progressColor}; height: 100%;"></div>
                                    </div>
                                    <span style="font-size: 0.78rem; font-weight: 700;">${pct}%</span>
                                </div>
                            </td>
                            <td style="text-align: center;">${orderStatusBadge}</td>
                        </tr>
                    `;
                });

                // Supplier Subtotal Row
                html += `
                    <tr class="supplier-subtotal-row" style="background: #f8fafc; border-bottom: 2px solid #cbd5e1;">
                        <td colspan="6" style="text-align: right; font-weight: 800; color: #334155; font-size: 0.86rem; padding: 8px 12px;">
                            Subtotal for ${escapeHtml(g.name)} (${g.orders.length} order${g.orders.length > 1 ? 's' : ''}):
                        </td>
                        <td style="text-align: right; font-weight: 800; font-size: 0.88rem;">${g.order_qty.toLocaleString()}</td>
                        <td style="text-align: right; font-weight: 800; color: #059669; font-size: 0.88rem;">${g.received_qty.toLocaleString()}</td>
                        <td style="text-align: right; font-weight: 800; color: var(--primary); font-size: 0.88rem;">${g.balance_qty.toLocaleString()} pcs</td>
                        <td style="text-align: right; font-weight: 800; color: #2563EB; font-size: 0.88rem;">${g.balance_kg.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})} kg</td>
                        <td style="text-align: center; font-weight: 800; font-size: 0.84rem;">${supPct}%</td>
                        <td style="text-align: center;">${supStatusBadge}</td>
                    </tr>
                `;
            });

            tbody.innerHTML = html;

            const grandPct = sumOrder > 0 ? Math.round((sumRec / sumOrder) * 100) : 0;
            const grandStatusBadge = sumBalPcs <= 0 
                ? '<span class="badge-status badge-completed">Completed</span>' 
                : (sumRec > 0 ? '<span class="badge-status badge-partially">Partially Received</span>' : '<span class="badge-status badge-pending">Pending</span>');

            tfoot.innerHTML = `
                <tr style="background: #e2e8f0; border-top: 2.5px solid #0f172a; border-bottom: 2.5px solid #0f172a;">
                    <td colspan="6" style="font-weight: 800; font-size: 0.95rem; color: #0f172a; padding: 10px 12px;">
                        GRAND TOTAL (${sortedSuppliers.length} Suppliers, ${orders.length} Part Orders)
                    </td>
                    <td style="text-align: right; font-weight: 800; font-size: 0.95rem; color: #0f172a;">${sumOrder.toLocaleString()}</td>
                    <td style="text-align: right; font-weight: 800; font-size: 0.95rem; color: #059669;">${sumRec.toLocaleString()}</td>
                    <td style="text-align: right; font-weight: 800; font-size: 0.95rem; color: var(--primary);">${sumBalPcs.toLocaleString()} pcs</td>
                    <td style="text-align: right; font-weight: 800; font-size: 0.95rem; color: #2563EB;">${sumBalKg.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})} kg</td>
                    <td style="text-align: center; font-weight: 800; font-size: 0.95rem;">${grandPct}%</td>
                    <td style="text-align: center; font-weight: 800; font-size: 0.88rem;">${grandStatusBadge}</td>
                </tr>
            `;
        }

        function renderPartSummaryTable(orders, thead, tbody, tfoot, sumOrder, sumRec, sumBalPcs, sumBalKg) {
            thead.innerHTML = `
                <tr>
                    <th style="width: 40px;">#</th>
                    <th>Part Number</th>
                    <th>Part Description</th>
                    <th style="text-align: right;">Unit Wt (kg)</th>
                    <th>Suppliers Involved</th>
                    <th style="text-align: right;">Total Ordered (pcs)</th>
                    <th style="text-align: right;">Total Received (pcs)</th>
                    <th style="text-align: right; color: var(--primary);">Pending Balance (pcs)</th>
                    <th style="text-align: right; color: #2563EB;">Pending Weight (kg)</th>
                </tr>
            `;

            const groups = {};
            orders.forEach(o => {
                const p = o.item_part_no.trim();
                if (!groups[p]) {
                    const masterName = (ITEM_MASTER_DATA[p] && ITEM_MASTER_DATA[p].name) ? ITEM_MASTER_DATA[p].name : '-';
                    groups[p] = {
                        part: p,
                        name: masterName,
                        weight: parseFloat(o.input_weight) || 0,
                        suppliers: new Set(),
                        order_qty: 0,
                        received_qty: 0,
                        balance_qty: 0,
                        balance_kg: 0
                    };
                }
                groups[p].suppliers.add(o.supplier_name.trim());
                groups[p].order_qty += parseFloat(o.order_qty) || 0;
                groups[p].received_qty += parseFloat(o.received_qty) || 0;
                groups[p].balance_qty += parseFloat(o.balance_qty) || 0;
                groups[p].balance_kg += parseFloat(o.balance_weight_kg) || 0;
            });

            const sortedParts = Object.values(groups).sort((a, b) => b.balance_kg - a.balance_kg);

            let html = '';
            sortedParts.forEach((g, idx) => {
                const supsList = Array.from(g.suppliers).join(', ');
                html += `
                    <tr>
                        <td>${idx + 1}</td>
                        <td style="font-weight: 700; color: var(--heading-color);">${escapeHtml(g.part)}</td>
                        <td style="color: var(--text-muted);">${escapeHtml(g.name)}</td>
                        <td style="text-align: right; font-weight: 600;">${g.weight.toFixed(4)}</td>
                        <td>${escapeHtml(supsList)}</td>
                        <td style="text-align: right;">${g.order_qty.toLocaleString()}</td>
                        <td style="text-align: right; color: #059669; font-weight: 600;">${g.received_qty.toLocaleString()}</td>
                        <td style="text-align: right; font-weight: 700; color: var(--primary);">${g.balance_qty.toLocaleString()}</td>
                        <td style="text-align: right; font-weight: 700; color: #2563EB;">${g.balance_kg.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})} kg</td>
                    </tr>
                `;
            });

            tbody.innerHTML = html;

            tfoot.innerHTML = `
                <tr>
                    <td colspan="5" style="font-weight: 800;">GRAND TOTAL (${sortedParts.length} Unique Parts)</td>
                    <td style="text-align: right; font-weight: 800;">${sumOrder.toLocaleString()}</td>
                    <td style="text-align: right; font-weight: 800; color: #059669;">${sumRec.toLocaleString()}</td>
                    <td style="text-align: right; font-weight: 800; color: var(--primary);">${sumBalPcs.toLocaleString()} pcs</td>
                    <td style="text-align: right; font-weight: 800; color: #2563EB;">${sumBalKg.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})} kg</td>
                </tr>
            `;
        }

        function renderPoSummaryTable(orders, thead, tbody, tfoot, sumOrder, sumRec, sumBalPcs, sumBalKg) {
            thead.innerHTML = `
                <tr>
                    <th style="width: 40px;">#</th>
                    <th>PO No.</th>
                    <th>PO Date</th>
                    <th>Supplier Name</th>
                    <th>Part Number</th>
                    <th style="text-align: right;">Unit Wt (kg)</th>
                    <th style="text-align: right;">Order Qty</th>
                    <th style="text-align: right;">Received</th>
                    <th style="text-align: right; color: var(--primary);">Balance (pcs)</th>
                    <th style="text-align: right; color: #2563EB;">Balance (kg)</th>
                    <th style="text-align: center;">Status</th>
                </tr>
            `;

            let html = '';
            orders.forEach((o, idx) => {
                const badgeClass = o.status === 'Completed' ? 'badge-completed' : (o.status === 'Partially Received' ? 'badge-partially' : 'badge-pending');
                html += `
                    <tr>
                        <td>${idx + 1}</td>
                        <td style="font-weight: 700;">${escapeHtml(o.po_no)}</td>
                        <td>${escapeHtml(o.po_date)}</td>
                        <td>${escapeHtml(o.supplier_name)}</td>
                        <td><strong>${escapeHtml(o.item_part_no)}</strong></td>
                        <td style="text-align: right;">${(parseFloat(o.input_weight) || 0).toFixed(4)}</td>
                        <td style="text-align: right;">${(parseFloat(o.order_qty) || 0).toLocaleString()}</td>
                        <td style="text-align: right; color: #059669;">${(parseFloat(o.received_qty) || 0).toLocaleString()}</td>
                        <td style="text-align: right; font-weight: 700; color: var(--primary);">${(parseFloat(o.balance_qty) || 0).toLocaleString()}</td>
                        <td style="text-align: right; font-weight: 700; color: #2563EB;">${(parseFloat(o.balance_weight_kg) || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})} kg</td>
                        <td style="text-align: center;"><span class="badge-status ${badgeClass}">${escapeHtml(o.status)}</span></td>
                    </tr>
                `;
            });

            tbody.innerHTML = html;

            tfoot.innerHTML = `
                <tr>
                    <td colspan="6" style="font-weight: 800;">GRAND TOTAL (${orders.length} Orders)</td>
                    <td style="text-align: right; font-weight: 800;">${sumOrder.toLocaleString()}</td>
                    <td style="text-align: right; font-weight: 800; color: #059669;">${sumRec.toLocaleString()}</td>
                    <td style="text-align: right; font-weight: 800; color: var(--primary);">${sumBalPcs.toLocaleString()} pcs</td>
                    <td style="text-align: right; font-weight: 800; color: #2563EB;">${sumBalKg.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})} kg</td>
                    <td style="text-align: center;">-</td>
                </tr>
            `;
        }

        function escapeHtml(text) {
            if (!text) return '';
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function exportSummaryCSV() {
            const table = document.getElementById('summaryReportTable');
            if (!table) return;

            let csv = [];
            const rows = table.querySelectorAll('tr');
            rows.forEach(r => {
                let row = [];
                const cols = r.querySelectorAll('th, td');
                cols.forEach(c => {
                    let text = c.innerText.replace(/\n/g, ' ').replace(/"/g, '""').trim();
                    row.push('"' + text + '"');
                });
                if (row.length > 0) csv.push(row.join(','));
            });

            const csvString = csv.join('\n');
            const blob = new Blob([csvString], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            const groupBy = document.getElementById('rep_group_by').value;
            a.href = url;
            a.download = `casting_forging_summary_${groupBy}_${new Date().toISOString().split('T')[0]}.csv`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        }

        function printFullSupplierReport(supplierName) {
            // Switch to Report Tab
            switchMainTab('report');
            // Ensure Grouping is By Supplier
            const groupSelect = document.getElementById('rep_group_by');
            if (groupSelect) groupSelect.value = 'supplier';
            
            // Set supplier filter
            const supSelect = document.getElementById('rep_supplier');
            if (supSelect) {
                if (supplierName && supplierName.trim() !== '') {
                    supSelect.value = supplierName.trim();
                } else {
                    supSelect.value = 'all';
                }
            }
            
            // Reset filters to full
            const statusSelect = document.getElementById('rep_status');
            if (statusSelect) statusSelect.value = 'all';
            const partInput = document.getElementById('rep_part');
            if (partInput) partInput.value = '';
            const dateFrom = document.getElementById('rep_date_from');
            if (dateFrom) dateFrom.value = '';
            const dateTo = document.getElementById('rep_date_to');
            if (dateTo) dateTo.value = '';
            
            // Generate and open print dialog
            generateSummaryReport();
            setTimeout(() => {
                printSummaryReport();
            }, 200);
        }

        function printSummaryReport() {
            // Ensure report data is freshly generated
            generateSummaryReport();

            const table = document.getElementById('summaryReportTable');
            if (!table) {
                window.print();
                return;
            }

            // Extract metadata
            const reportTitle = document.getElementById('reportHeaderMainText') ? document.getElementById('reportHeaderMainText').innerText.trim() : 'Supplier Procurement & Pending Orders Report';
            const metaGrouping = document.getElementById('reportMetaGrouping') ? document.getElementById('reportMetaGrouping').innerText.trim() : '';
            const metaFilter = document.getElementById('reportMetaFilter') ? document.getElementById('reportMetaFilter').innerText.trim() : '';
            const metaDateRange = document.getElementById('reportMetaDateRange') ? document.getElementById('reportMetaDateRange').innerText.trim() : 'Dates: All';
            const genDate = new Date().toLocaleString('en-IN', { dateStyle: 'medium', timeStyle: 'short' });

            // Extract KPI summary numbers
            const kpiCount = document.getElementById('kpiRepOrdersCount') ? document.getElementById('kpiRepOrdersCount').innerText.trim() : '-';
            const kpiOrdered = document.getElementById('kpiRepOrderQty') ? document.getElementById('kpiRepOrderQty').innerText.trim() : '-';
            const kpiReceived = document.getElementById('kpiRepReceivedQty') ? document.getElementById('kpiRepReceivedQty').innerText.trim() : '-';
            const kpiBalancePcs = document.getElementById('kpiRepBalancePcs') ? document.getElementById('kpiRepBalancePcs').innerText.trim() : '-';
            const kpiBalanceKg = document.getElementById('kpiRepBalanceKg') ? document.getElementById('kpiRepBalanceKg').innerText.trim() : '-';
            const bannerWeightMt = document.getElementById('bannerTotalWeightMt') ? document.getElementById('bannerTotalWeightMt').innerText.trim() : '';

            // Clone table and sanitize for pure print layout
            const tableClone = table.cloneNode(true);
            
            // Clean up progress bars inside table clone to show clean bold text percentage
            tableClone.querySelectorAll('.supplier-order-row td').forEach(td => {
                const progressDiv = td.querySelector('div');
                const pctSpan = td.querySelector('span');
                if (progressDiv && pctSpan && pctSpan.innerText.includes('%')) {
                    td.innerHTML = '<strong>' + pctSpan.innerText.trim() + '</strong>';
                }
            });

            // Format badges cleanly across all rows (without replacing surrounding td text)
            tableClone.querySelectorAll('.badge-status').forEach(badgeSpan => {
                const text = badgeSpan.innerText.trim();
                let color = '#b91c1c';
                let bg = '#fee2e2';
                let border = '#ef4444';
                if (text === 'Completed') {
                    color = '#065f46'; bg = '#d1fae5'; border = '#10b981';
                } else if (text === 'Partially Received') {
                    color = '#92400e'; bg = '#fef3c7'; border = '#f59e0b';
                }
                badgeSpan.outerHTML = `<span style="display: inline-block; padding: 2px 7px; border-radius: 4px; font-weight: 700; font-size: 8pt; color: ${color}; background: ${bg}; border: 1px solid ${border};">${text}</span>`;
            });

            // Construct pure table format printable document
            const printHtml = `<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>${reportTitle}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm 8mm;
        }
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        body {
            font-family: Arial, "Helvetica Neue", Helvetica, sans-serif;
            color: #111;
            background: #fff;
            margin: 0;
            padding: 8px;
            font-size: 9pt;
        }
        .report-header-table {
            width: 100%;
            border-bottom: 2.5px solid #1e3a8a;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }
        .company-name {
            font-size: 13pt;
            font-weight: 800;
            color: #111;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }
        .report-heading {
            font-size: 15pt;
            font-weight: 800;
            color: #1e3a8a;
            margin: 2px 0;
            text-transform: uppercase;
        }
        .report-sub {
            font-size: 8.5pt;
            color: #555;
        }
        .meta-strip {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
        }
        .meta-strip td {
            padding: 5px 10px;
            font-size: 8.5pt;
            border-right: 1px solid #e2e8f0;
        }
        .meta-strip td:last-child {
            border-right: none;
        }
        .meta-label {
            color: #64748b;
            font-size: 7.5pt;
            text-transform: uppercase;
            font-weight: 600;
        }
        .meta-value {
            font-weight: bold;
            color: #0f172a;
        }
        /* Summary KPI Cards Strip */
        .kpi-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .kpi-table td {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 6px 8px;
            text-align: center;
        }
        .kpi-table .k-lbl {
            font-size: 7.5pt;
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 2px;
        }
        .kpi-table .k-val {
            font-size: 12pt;
            font-weight: 800;
            color: #0f172a;
        }
        /* Main Report Table */
        table.data-report-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
            margin-top: 4px;
        }
        table.data-report-table th, 
        table.data-report-table td {
            border: 1px solid #475569;
            padding: 4px 6px;
            line-height: 1.3;
        }
        table.data-report-table th {
            background-color: #f1f5f9;
            color: #0f172a;
            font-weight: 800;
            text-transform: uppercase;
            font-size: 7.5pt;
            letter-spacing: 0.03em;
            border-bottom: 2px solid #0f172a;
        }
        table.data-report-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }
        tr.supplier-section-header td {
            background-color: #e2e8f0 !important;
            color: #0f172a !important;
            font-weight: 800 !important;
            font-size: 8.5pt !important;
            border-top: 2px solid #1e3a8a !important;
            border-bottom: 1.5px solid #475569 !important;
            padding: 5px 8px !important;
        }
        tr.supplier-subtotal-row td {
            background-color: #f8fafc !important;
            color: #0f172a !important;
            font-weight: 800 !important;
            font-size: 8pt !important;
            border-top: 1px solid #94a3b8 !important;
            border-bottom: 2px solid #475569 !important;
            padding: 4px 6px !important;
        }
        tr.supplier-order-row td {
            font-size: 8pt !important;
            padding: 3px 6px !important;
        }
        table.data-report-table tfoot td {
            background-color: #e2e8f0 !important;
            color: #0f172a !important;
            font-weight: 800 !important;
            font-size: 9pt !important;
            border-top: 2.5px solid #0f172a !important;
            border-bottom: 2.5px solid #0f172a !important;
            padding: 6px 8px !important;
        }
        tr {
            page-break-inside: avoid;
        }
        thead {
            display: table-header-group;
        }
        .footer-note-table {
            width: 100%;
            margin-top: 20px;
            padding-top: 8px;
            border-top: 1px solid #cbd5e1;
            font-size: 7.5pt;
            color: #64748b;
        }
        .sig-box {
            text-align: right;
            font-size: 8.5pt;
            color: #334155;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <!-- Document Header -->
    <table class="report-header-table">
        <tr>
            <td style="vertical-align: top;">
                <div class="company-name">ERP INVENTORY SYSTEM</div>
                <div class="report-heading">${reportTitle}</div>
                <div class="report-sub">Procurement, Part Fulfilment &amp; Pending Orders Summary</div>
            </td>
            <td style="text-align: right; vertical-align: middle;">
                <div style="font-size: 7.5pt; text-transform: uppercase; color: #64748b; font-weight: 700;">Grand Pending Weight</div>
                <div style="font-size: 15pt; font-weight: 800; color: #1e40af;">${kpiBalanceKg}</div>
                <div style="font-size: 7.5pt; font-weight: 600; color: #64748b;">${bannerWeightMt}</div>
            </td>
        </tr>
    </table>

    <!-- Metadata Bar -->
    <table class="meta-strip">
        <tr>
            <td>
                <div class="meta-label">Aggregation</div>
                <div class="meta-value">${metaGrouping}</div>
            </td>
            <td>
                <div class="meta-label">Status Filter</div>
                <div class="meta-value">${metaFilter}</div>
            </td>
            <td>
                <div class="meta-label">Date Filter</div>
                <div class="meta-value">${metaDateRange}</div>
            </td>
            <td>
                <div class="meta-label">Generated On</div>
                <div class="meta-value">${genDate}</div>
            </td>
            <td>
                <div class="meta-label">Generated By</div>
                <div class="meta-value"><?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?></div>
            </td>
        </tr>
    </table>

    <!-- KPI Summary Row -->
    <table class="kpi-table">
        <tr>
            <td>
                <div class="k-lbl">Records</div>
                <div class="k-val">${kpiCount}</div>
            </td>
            <td>
                <div class="k-lbl">Total Ordered</div>
                <div class="k-val">${kpiOrdered}</div>
            </td>
            <td>
                <div class="k-lbl">Total Received</div>
                <div class="k-val" style="color: #047857;">${kpiReceived}</div>
            </td>
            <td>
                <div class="k-lbl">Pending Balance (pcs)</div>
                <div class="k-val" style="color: #b45309;">${kpiBalancePcs}</div>
            </td>
            <td>
                <div class="k-lbl">Pending Weight (kg)</div>
                <div class="k-val" style="color: #1e40af;">${kpiBalanceKg}</div>
            </td>
        </tr>
    </table>

    <!-- Main Report Table -->
    <table class="data-report-table">
        ${tableClone.innerHTML}
    </table>

    <!-- Report Footer -->
    <table class="footer-note-table">
        <tr>
            <td>
                * Comprehensive Report Generated from Casting &amp; Forging Pending Orders Module.<br>
                Formula: Balance (pcs) = Order Qty - Received Qty | Balance (kg) = Balance (pcs) &times; Unit Weight
            </td>
            <td class="sig-box">
                Authorized Signature: ___________________________
            </td>
        </tr>
    </table>
</body>
</html>`;

            // Open dedicated print preview iframe so website home page is NEVER printed
            let printFrame = document.getElementById('printReportFrame');
            if (!printFrame) {
                printFrame = document.createElement('iframe');
                printFrame.id = 'printReportFrame';
                printFrame.style.position = 'fixed';
                printFrame.style.right = '0';
                printFrame.style.bottom = '0';
                printFrame.style.width = '0';
                printFrame.style.height = '0';
                printFrame.style.border = '0';
                document.body.appendChild(printFrame);
            }

            const frameDoc = printFrame.contentWindow || printFrame.contentDocument.document || printFrame.contentDocument;
            frameDoc.document.open();
            frameDoc.document.write(printHtml);
            frameDoc.document.close();

            setTimeout(() => {
                printFrame.contentWindow.focus();
                printFrame.contentWindow.print();
            }, 300);
        }

        // Preserve supplier filter and scroll back to orders table after edit/delete
        window.addEventListener('DOMContentLoaded', () => {
            const saveFilterStateBeforeSubmit = () => {
                const supSel = document.getElementById('recentSupplierFilter');
                if (supSel) {
                    sessionStorage.setItem('cf_recent_supplier', supSel.value);
                }
                sessionStorage.setItem('cf_scroll_to_orders', '1');
            };

            const editFormEl = document.getElementById('editOrderForm');
            const delFormEl = document.getElementById('deleteOrderForm');
            if (editFormEl) editFormEl.addEventListener('submit', saveFilterStateBeforeSubmit);
            if (delFormEl) delFormEl.addEventListener('submit', saveFilterStateBeforeSubmit);

            const urlParams = new URLSearchParams(window.location.search);
            const status = urlParams.get('status');
            const updatedId = urlParams.get('id');

            if (urlParams.get('tab') === 'report' || window.location.hash === '#report') {
                switchMainTab('report');
                return;
            }

            if (status === 'updated' || status === 'deleted' || sessionStorage.getItem('cf_scroll_to_orders') === '1') {
                const savedSupplier = sessionStorage.getItem('cf_recent_supplier');
                sessionStorage.removeItem('cf_scroll_to_orders');
                sessionStorage.removeItem('cf_recent_supplier');

                const supSel = document.getElementById('recentSupplierFilter');
                if (supSel && savedSupplier && Array.from(supSel.options).some(o => o.value === savedSupplier)) {
                    supSel.value = savedSupplier;
                    filterRecentOrdersBySupplier();
                }

                setTimeout(() => {
                    const targetRow = updatedId
                        ? document.querySelector(`#recentOrdersTbody tr[data-order-id="${CSS.escape(updatedId)}"]`)
                        : null;
                    if (targetRow) {
                        targetRow.classList.add('row-just-updated');
                        targetRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        setTimeout(() => targetRow.classList.remove('row-just-updated'), 3500);
                    } else {
                        const sec = document.getElementById('recentOrdersSection');
                        if (sec) sec.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                }, 80);
            }
        });

</script>

    <!-- EDIT ORDER MODAL -->
    <div id="editOrderModal" class="custom-modal-overlay">
        <div class="custom-modal-card">
            <div class="custom-modal-header">
                <div>
                    <h3 style="font-size: 1.25rem; font-weight: 700; color: var(--heading-color); margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                        </svg>
                        Edit Order <span id="editModalOrderBadge" style="font-size: 0.9rem; font-weight: 600; color: var(--primary); background: rgba(99, 102, 241, 0.12); padding: 2px 8px; border-radius: 6px;">#0</span>
                    </h3>
                    <p style="font-size: 0.82rem; color: var(--text-muted); margin: 0.25rem 0 0 0;">
                        Update order quantities, supplier, part number, and unit weight with live balance calculations.
                    </p>
                </div>
                <button type="button" class="custom-modal-close" id="btnCloseEditModal" aria-label="Close modal">&times;</button>
            </div>
            
            <form id="editOrderForm" method="POST" action="casting_forging_orders.php">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="order_id" id="edit_order_id">
                
                <div class="modal-form-body">
                    <div class="modal-field">
                        <label for="edit_supplier_name">Supplier Name *</label>
                        <input type="text" id="edit_supplier_name" name="supplier_name" list="supplier_list" required>
                    </div>

                    <div class="modal-grid-2">
                        <div class="modal-field">
                            <label for="edit_po_no">PO No. *</label>
                            <input type="text" id="edit_po_no" name="po_no" required>
                        </div>
                        <div class="modal-field">
                            <label for="edit_po_date">PO Date *</label>
                            <input type="date" id="edit_po_date" name="po_date" required>
                        </div>
                    </div>

                    <div class="modal-grid-2">
                        <div class="modal-field">
                            <label for="edit_item_part_no">Item Part No. *</label>
                            <input type="text" id="edit_item_part_no" name="item_part_no" list="parts_list" required>
                        </div>
                        <div class="modal-field">
                            <label for="edit_input_weight">Unit Weight (kg) *</label>
                            <input type="number" step="any" min="0" id="edit_input_weight" name="input_weight" required>
                        </div>
                    </div>

                    <div class="modal-grid-2">
                        <div class="modal-field">
                            <label for="edit_order_qty">Order Qty *</label>
                            <input type="number" step="any" min="0" id="edit_order_qty" name="order_qty" required>
                        </div>
                        <div class="modal-field">
                            <label for="edit_received_qty">Received Qty</label>
                            <input type="number" step="any" min="0" id="edit_received_qty" name="received_qty" value="0">
                        </div>
                    </div>

                    <!-- Live Auto-Calculated Balances Banner -->
                    <div class="modal-calc-box">
                        <div class="modal-calc-item">
                            <span class="calc-label">Calculated Balance (pcs):</span>
                            <strong class="calc-value" id="edit_calc_balance_pcs" style="color: var(--primary);">0 pcs</strong>
                        </div>
                        <div class="modal-calc-item">
                            <span class="calc-label">Calculated Balance (kg):</span>
                            <strong class="calc-value" id="edit_calc_balance_kg" style="color: #2563EB;">0.00 kg</strong>
                        </div>
                        <div class="modal-calc-item">
                            <span class="calc-label">Computed Status:</span>
                            <div>
                                <span id="edit_calc_status_badge" class="badge-status badge-pending">Pending</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="custom-modal-footer">
                    <button type="button" class="btn-modal-cancel" id="btnCancelEditModal">Cancel</button>
                    <button type="submit" class="btn-modal-save">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- DELETE CONFIRMATION MODAL -->
    <div id="deleteOrderModal" class="custom-modal-overlay">
        <div class="custom-modal-card" style="max-width: 480px;">
            <div class="custom-modal-header" style="border-bottom: none; padding-bottom: 0;">
                <div>
                    <h3 style="font-size: 1.25rem; font-weight: 700; color: #DC2626; margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#DC2626" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                        Confirm Delete Order
                    </h3>
                </div>
                <button type="button" class="custom-modal-close" id="btnCloseDeleteModal" aria-label="Close modal">&times;</button>
            </div>
            
            <form id="deleteOrderForm" method="POST" action="casting_forging_orders.php">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="order_id" id="delete_order_id">
                
                <div class="modal-form-body" style="padding-top: 1rem;">
                    <p style="font-size: 0.95rem; color: var(--text-main); margin-bottom: 0.75rem;">
                        Are you sure you want to permanently delete order <strong id="deleteModalOrderBadge">#0</strong>?
                    </p>
                    <div style="background: var(--input-bg); border: 1px solid var(--input-border); border-radius: 8px; padding: 0.85rem 1rem; font-size: 0.88rem; line-height: 1.6;">
                        <div>Supplier: <strong id="deleteModalSupplier">-</strong></div>
                        <div>PO No.: <strong id="deleteModalPO">-</strong></div>
                    </div>
                    <p style="font-size: 0.82rem; color: #DC2626; margin-top: 0.85rem; font-weight: 500;">
                        ⚠️ This action cannot be undone and will permanently remove this record and update summary totals.
                    </p>
                </div>

                <div class="custom-modal-footer">
                    <button type="button" class="btn-modal-cancel" id="btnCancelDeleteModal">Cancel</button>
                    <button type="submit" class="btn-modal-danger-delete">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="3 6 5 6 21 6"></polyline>
                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                        </svg>
                        Delete Permanently
                    </button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>
