<?php
require_once 'inc/auth.php';
requireLogin();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_ids']) && is_array($_POST['delete_ids'])) {
    require_once(__DIR__ . '/inc/config/db.php');
    $db = getDBConnection();
    $ids = array_map('intval', $_POST['delete_ids']);
    if (count($ids) > 0) {
        $datatype = $_GET['datatype'] ?? 'item_input';
        $table = ($datatype === 'state_wise_status') ? 'state_wise_status' : 'erp_item_input';
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "DELETE FROM $table WHERE id IN ($placeholders)";
        $types = str_repeat('i', count($ids));
        executeQuery($sql, $ids, $types);
    }
    $redirectUrl = 'erp_item_list.php';
    $queryParams = [];
    if (isset($_GET['module'])) { $queryParams['module'] = $_GET['module']; }
    if (isset($_GET['datatype'])) { $queryParams['datatype'] = $_GET['datatype']; }
    if (!empty($queryParams)) { $redirectUrl .= '?' . http_build_query($queryParams); }
    header("Location: " . $redirectUrl);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ERP System - Saved Item Records</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="erp-styles.css?v=<?php echo time(); ?>">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #FAFAFA;
        }
        .records-container {
            max-width: 100%;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #E5E7EB;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05), 0 2px 4px -1px rgba(0,0,0,0.03);
        }
        .records-header {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .records-header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .records-header h1 {
            font-size: 1.5rem;
            font-weight: 600;
            color: #111827;
            letter-spacing: -0.025em;
        }
        .records-header a {
            text-decoration: none;
            background: linear-gradient(180deg, #4F46E5 0%, #4338CA 100%);
            color: white;
            padding: 0.6rem 1rem;
            border-radius: 8px;
            font-weight: 500;
            font-size: 0.875rem;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
            border: 1px solid #4338CA;
            transition: all 0.2s ease;
        }
        .records-header a:hover {
            box-shadow: 0 4px 6px -1px rgba(79, 70, 229, 0.2);
        }
        .export-btn {
            background: linear-gradient(180deg, #10B981 0%, #059669 100%) !important;
            border-color: #059669 !important;
        }
        .table-wrapper {
            width: 100%;
            overflow-x: auto;
            margin-top: 1rem;
            border-radius: 8px;
            border: 1px solid #E5E7EB;
            /* For sticky header */
            max-height: 70vh; 
            overflow-y: auto;
        }
        table {
            width: 100%;
            min-width: 1200px;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 0.875rem;
        }
        th, td {
            padding: 0.75rem 1rem;
            text-align: left;
            vertical-align: middle;
            white-space: nowrap;
            border-bottom: 1px solid #F3F4F6;
            color: #374151;
        }
        th {
            background: rgba(249, 250, 251, 0.85);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            font-weight: 500;
            color: #6B7280;
            position: sticky;
            top: 0;
            z-index: 10;
            border-bottom: 1px solid #E5E7EB;
        }
        tr {
            transition: background-color 0.15s ease;
        }
        tr:hover td {
            background-color: #F9FAFB;
        }
        .empty-state {
            padding: 3rem 2rem;
            text-align: center;
            color: #6B7280;
            border: 1px dashed #D1D5DB;
            border-radius: 12px;
            font-size: 0.875rem;
        }

        /* Sticky Table Columns */
        .datatable th:first-child,
        .datatable td:first-child {
            position: sticky !important;
            left: 0 !important;
            z-index: 5;
            background-color: #ffffff;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.04);
        }
        .datatable thead th:first-child {
            z-index: 15 !important;
            background-color: #f9fafb !important;
        }
        .datatable tbody tr:hover td:first-child {
            background-color: #f9fafb !important;
        }

        .datatable th:last-child,
        .datatable td:last-child {
            position: sticky !important;
            right: 0 !important;
            z-index: 5;
            background-color: #ffffff;
            box-shadow: -3px 0 6px rgba(0, 0, 0, 0.06);
        }
        .datatable thead th:last-child {
            z-index: 15 !important;
            background-color: #f9fafb !important;
        }
        .datatable tbody tr:hover td:last-child {
            background-color: #f9fafb !important;
        }

        /* Quick View Filter Pills */
        .col-filter-pill {
            background: #ffffff;
            color: #4b5563;
            border: 1px solid #d1d5db;
            padding: 0.4rem 0.85rem;
            border-radius: 20px;
            font-size: 0.825rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .col-filter-pill:hover {
            background: #f3f4f6;
            color: #111827;
            border-color: #9ca3af;
        }
        .col-filter-pill.active {
            background: #4f46e5;
            color: #ffffff;
            border-color: #4338ca;
            box-shadow: 0 2px 4px rgba(79, 70, 229, 0.25);
        }
        .col-hidden {
            display: none !important;
        }

        /* Direct Quick Edit Button */
        .btn-quick-edit {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: #eef2ff;
            color: #4f46e5;
            border: 1px solid #c7d2fe;
            padding: 0.35rem 0.65rem;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .btn-quick-edit:hover {
            background: #4f46e5;
            color: #ffffff;
            border-color: #4338ca;
            box-shadow: 0 2px 4px rgba(79, 70, 229, 0.2);
        }

        /* Modal and Animations */
        #erpEditModal {
            display: none !important;
            opacity: 0 !important;
            pointer-events: none !important;
            transition: opacity 0.2s ease !important;
        }
        #erpEditModal.show {
            display: flex !important;
            opacity: 1 !important;
            pointer-events: auto !important;
        }

        @keyframes modalPopIn {
            from {
                opacity: 0;
                transform: scale(0.96) translateY(12px);
            }
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }
        @keyframes rowUpdatePulse {
            0% { background-color: rgba(16, 185, 129, 0.35); }
            100% { background-color: transparent; }
        }
        .row-updated td {
            animation: rowUpdatePulse 2.5s ease-out;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .modal-section-card {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 1rem 1.25rem;
            transition: all 0.2s ease;
        }
        .modal-section-header {
            font-size: 0.95rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.85rem;
            padding-bottom: 0.4rem;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .modal-section-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
            gap: 0.85rem;
        }
        .modal-field-group {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        .modal-field-group label {
            font-size: 0.78rem;
            font-weight: 600;
            color: #4b5563;
        }
        .modal-field-group input, 
        .modal-field-group select {
            padding: 0.5rem 0.65rem;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 0.85rem;
            color: #111827;
            background: #ffffff;
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
            font-family: inherit;
            width: 100%;
            box-sizing: border-box;
        }
        .modal-field-group input:focus, 
        .modal-field-group select:focus {
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.12);
        }
        .modal-field-group input[readonly] {
            background: #f3f4f6;
            color: #6b7280;
            cursor: not-allowed;
            border-color: #e5e7eb;
        }
        .modal-field-group small {
            font-size: 0.72rem;
            color: #6b7280;
        }
        .modal-nav-pill {
            background: #ffffff;
            color: #4b5563;
            border: 1px solid #d1d5db;
            padding: 0.35rem 0.75rem;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .modal-nav-pill:hover {
            background: #f3f4f6;
            color: #111827;
        }
        .modal-nav-pill.active {
            background: #4f46e5;
            color: #ffffff;
            border-color: #4338ca;
        }
        .field-highlight {
            outline: 2px solid #4f46e5 !important;
            background-color: #f5f3ff !important;
        }

        /* Machine Operations and Defect Reasons Breakdown */
        .machine-op-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 0.9rem 1rem;
            margin-bottom: 0.85rem;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .machine-op-card:hover {
            border-color: #cbd5e1;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
        }
        .machine-op-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 0.75rem;
            padding-bottom: 0.65rem;
            border-bottom: 1px dashed #e2e8f0;
        }
        .machine-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            background: #4f46e5;
            color: #ffffff;
            font-size: 0.82rem;
            font-weight: 700;
            padding: 0.25rem 0.65rem;
            border-radius: 6px;
            letter-spacing: 0.3px;
        }
        .machine-metrics {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .machine-metric-box {
            display: flex;
            align-items: center;
            gap: 0.45rem;
        }
        .machine-metric-box label {
            font-size: 0.78rem;
            font-weight: 600;
            color: #4b5563;
            margin: 0;
            white-space: nowrap;
        }
        .machine-metric-box input {
            padding: 0.4rem 0.6rem;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 600;
            outline: none;
            width: 105px;
            box-sizing: border-box;
            background: #ffffff;
        }
        .machine-metric-box input:focus {
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.12);
        }
        .machine-metric-box input[readonly].reject-total-input {
            background: #fef2f2;
            color: #991b1b;
            border-color: #fecaca;
            font-weight: 700;
            cursor: default;
        }
        .machine-reasons-body {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        .reasons-header-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .reasons-header-label {
            font-size: 0.76rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #64748b;
        }
        .active-reasons-list {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            min-height: 28px;
            align-items: center;
        }
        .no-reasons-placeholder {
            font-size: 0.78rem;
            color: #94a3b8;
            font-style: italic;
        }
        .reason-row-chip {
            display: inline-flex;
            align-items: center;
            background: #fff5f5;
            border: 1px solid #fecaca;
            border-radius: 8px;
            padding: 0.2rem 0.45rem;
            gap: 0.4rem;
            box-shadow: 0 1px 2px rgba(239, 68, 68, 0.08);
            animation: chipFadeIn 0.18s ease;
        }
        @keyframes chipFadeIn {
            from { opacity: 0; transform: scale(0.92); }
            to { opacity: 1; transform: scale(1); }
        }
        .reason-row-chip .reason-tag {
            font-weight: 700;
            font-size: 0.8rem;
            color: #991b1b;
        }
        .reason-qty-wrap {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            background: #ffffff;
            border: 1px solid #fca5a5;
            border-radius: 5px;
            padding: 0.15rem 0.35rem;
        }
        .reason-qty-input {
            width: 52px;
            border: none;
            outline: none;
            background: transparent;
            font-size: 0.82rem;
            font-weight: 700;
            color: #111827;
            text-align: center;
            padding: 0;
            margin: 0;
        }
        .reason-unit {
            font-size: 0.7rem;
            color: #6b7280;
            font-weight: 500;
        }
        .reason-del-btn {
            background: transparent;
            border: none;
            color: #ef4444;
            font-size: 1.15rem;
            line-height: 1;
            padding: 0 0.15rem;
            cursor: pointer;
            border-radius: 4px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: color 0.15s, background 0.15s;
        }
        .reason-del-btn:hover {
            color: #991b1b;
            background: #fee2e2;
        }
        .reasons-pill-tray {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.35rem;
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 8px;
            padding: 0.4rem 0.65rem;
        }
        .tray-label {
            font-size: 0.73rem;
            font-weight: 700;
            color: #64748b;
            margin-right: 0.25rem;
        }
        .btn-reason-pill {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            color: #334155;
            font-size: 0.75rem;
            font-weight: 600;
            padding: 0.2rem 0.55rem;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.15s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.2rem;
        }
        .btn-reason-pill:hover:not(.tray-btn-active) {
            border-color: #4f46e5;
            color: #4f46e5;
            background: #eef2ff;
        }
        .btn-reason-pill.tray-btn-active {
            background: #e2e8f0;
            color: #94a3b8;
            border-color: #cbd5e1;
            cursor: default;
        }
        .machine-summary-banner {
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.75rem;
            margin-top: 0.5rem;
            font-size: 0.85rem;
        }
        .machine-summary-banner .rem-stat {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .machine-summary-banner .rem-stat label {
            font-weight: 700;
            color: #1e293b;
            margin: 0;
        }
        .machine-summary-banner .rem-stat input {
            padding: 0.4rem 0.6rem;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 0.88rem;
            font-weight: 700;
            color: #4f46e5;
            width: 100px;
            outline: none;
            text-align: center;
        }

        @media (max-width: 900px) {
            .table-wrapper {
                overflow-x: auto;
            }
        }
        @media (max-width: 768px) {
            .records-container {
                padding: 1rem 0.75rem;
            }
            .records-header-top h1 {
                font-size: 1.3rem !important;
            }
            .datatable th:first-child,
            .datatable td:first-child,
            .datatable th:last-child,
            .datatable td:last-child {
                position: static !important;
                box-shadow: none !important;
            }
            #erpEditModal {
                padding: 0.5rem !important;
            }
            #erpEditModal .modal-dialog {
                max-height: 95vh !important;
            }
            #modalFormContainer {
                padding: 1rem !important;
            }
            #erpEditModal .modal-dialog > div:last-child {
                flex-direction: column;
                gap: 0.75rem;
                padding: 0.85rem 1rem !important;
            }
            #erpEditModal .modal-dialog > div:last-child > div:first-child {
                display: none;
            }
            #erpEditModal .modal-dialog > div:last-child > div:last-child {
                width: 100%;
            }
            #erpEditModal .modal-dialog > div:last-child button {
                flex: 1;
                justify-content: center;
            }
        }
    </style>
    <link href="https://cdn.jsdelivr.net/npm/simple-datatables@latest/dist/style.css" rel="stylesheet" type="text/css">
    <script src="https://cdn.jsdelivr.net/npm/simple-datatables@latest" type="text/javascript"></script>
    <script src="erp-scripts.js?v=<?php echo time(); ?>"></script>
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
                <a href="erp_item_list.php" class="sidebar-link active">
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
                <a href="casting_forging_orders.php" class="sidebar-link">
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
                    <span style="font-weight: 500;">
                        Hi, <?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?>
                    </span>
                    <a href="logout.php" class="nav-btn logout-btn">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                    </a>
                </div>
            </header>
    <div class="records-container">
        <?php
        $datatype = isset($_GET['datatype']) ? $_GET['datatype'] : 'item_input';
        $moduleNames = [
            'all' => 'All Modules',
            'forging' => 'Forging',
            'raw_material' => 'Raw Material',
            'casting' => 'Casting',
            'ring_rolling' => 'Ring Rolling'
        ];
        $selectedModule = isset($_GET['module']) && array_key_exists($_GET['module'], $moduleNames) ? $_GET['module'] : 'all';
        $searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';
        
        $exportParams = [];
        if ($datatype !== 'item_input') $exportParams['datatype'] = $datatype;
        if ($selectedModule !== 'all') $exportParams['module'] = $selectedModule;
        if ($searchTerm !== '') $exportParams['search'] = $searchTerm;
        $exportUrl = 'export_erp_items.php' . (!empty($exportParams) ? '?' . http_build_query($exportParams) : '');
        ?>
        <div class="records-header">
            <div class="records-header-top" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.25rem;">
                <div>
                    <h1 style="margin: 0; font-size: 1.75rem; color: #111111; font-weight: 700;">
                        <?php echo $datatype === 'state_wise_status' ? 'Production & State-Wise Records' : 'Item Master Inventory Records'; ?>
                    </h1>
                    <p style="margin: 0.25rem 0 0 0; font-size: 0.85rem; color: #6b7280;">
                        <?php echo $datatype === 'state_wise_status' 
                            ? 'Live tracking of machining stages, defect rejections, and dispatch-ready quantities.' 
                            : 'Comprehensive catalog of parts, material weights, scrap metrics, and commercial rates.'; ?>
                    </p>
                </div>
                <div style="display:flex; gap:0.65rem; flex-wrap:wrap; align-items:center;">
                    <button type="submit" form="deleteForm" id="deleteSelectedBtn" class="export-btn" style="background: linear-gradient(135deg, #ef4444, #dc2626) !important; border: none; cursor: pointer; color: white; padding: 0.6rem 1rem; border-radius: 8px; font-weight: 600; font-family: inherit; font-size: 0.88rem;" onclick="return confirm('Are you sure you want to delete the selected records?');">
                        Delete Selected (<span id="selectedCount">0</span>)
                    </button>

                    <!-- PRINT REPORT BUTTON -->
                    <button type="button" onclick="printErpReport()" class="btn-print-report" style="display: inline-flex; align-items: center; gap: 7px; background: rgba(59, 130, 246, 0.12); color: #2563EB; border: 1px solid rgba(59, 130, 246, 0.35); padding: 0.6rem 1.15rem; border-radius: 8px; font-weight: 600; font-size: 0.88rem; cursor: pointer; transition: all 0.2s;" title="Print executive summary report for <?php echo $datatype === 'state_wise_status' ? 'State-Wise Production' : 'Item Master'; ?>">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="6 9 6 2 18 2 18 9"></polyline>
                            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                            <rect x="6" y="14" width="12" height="8"></rect>
                        </svg>
                        <span><?php echo $datatype === 'state_wise_status' ? 'Print Production Report' : 'Print Item Master Report'; ?></span>
                    </button>

                    <!-- DOWNLOAD REPORT BUTTON -->
                    <a href="<?php echo htmlspecialchars($exportUrl); ?>" id="downloadExcelButton" class="export-btn" style="display: inline-flex; align-items: center; gap: 7px; background: linear-gradient(180deg, #10B981 0%, #059669 100%) !important; color: white; text-decoration: none; padding: 0.6rem 1.15rem; border-radius: 8px; font-weight: 600; font-size: 0.88rem; border: 1px solid #059669;" title="Download <?php echo $datatype === 'state_wise_status' ? 'State-Wise Production' : 'Item Master'; ?> data in Excel/CSV">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="7 10 12 15 17 10"></polyline>
                            <line x1="12" y1="15" x2="12" y2="3"></line>
                        </svg>
                        <span><?php echo $datatype === 'state_wise_status' ? 'Download Production (Excel)' : 'Download Item Master (Excel)'; ?></span>
                    </a>
                </div>
            </div>
            
            <div style="width: 100%; background: #f9fafb; padding: 1rem 1.5rem; border-radius: 12px; border: 1px solid #e5e7eb; box-sizing: border-box;">
                <form method="GET" style="display:flex; gap:1.5rem; align-items:center; margin:0; flex-wrap:wrap;">
                    <div style="display:flex; align-items:center; gap:0.5rem;">
                        <label for="datatype_filter" style="font-weight:600; color: #374151;">View:</label>
                        <select id="datatype_filter" name="datatype" onchange="this.form.submit()" style="padding: 0.6rem; border-radius: 8px; border: 1px solid #d1d5db; outline: none; font-family: inherit;">
                            <option value="item_input" <?php if($datatype === 'item_input') echo 'selected'; ?>>Item Input Data</option>
                            <option value="state_wise_status" <?php if($datatype === 'state_wise_status') echo 'selected'; ?>>State Wise Status Data</option>
                        </select>
                    </div>

                    <?php if ($datatype === 'item_input'): ?>
                    <div style="display:flex; align-items:center; gap:0.5rem;">
                        <label for="module_filter" style="font-weight:600; color: #374151;">Module:</label>
                        <select id="module_filter" name="module" onchange="this.form.submit()" style="padding: 0.6rem; border-radius: 8px; border: 1px solid #d1d5db; outline: none; font-family: inherit;">
                            <option value="all">All Modules</option>
                            <option value="forging">Forging</option>
                            <option value="raw_material">Raw Material</option>
                            <option value="casting">Casting</option>
                            <option value="ring_rolling">Ring Rolling</option>
                        </select>
                    </div>
                    <?php endif; ?>
                    
                    <div style="display:flex; align-items:center; gap:0.5rem; flex-grow: 1; flex-wrap: wrap;">
                        <input type="text" id="search_filter" name="search" placeholder="Search..." style="padding: 0.6rem 1rem; border: 1px solid #d1d5db; border-radius: 8px; flex-grow: 1; outline: none; min-width: 200px; font-family: inherit; box-sizing: border-box;" value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                        <button type="submit" style="background: linear-gradient(135deg, #6366f1, #4f46e5); border: none; cursor: pointer; color: white; padding: 0.6rem 1.5rem; border-radius: 8px; font-weight: 600; font-family: inherit;">Search</button>
                        <?php if(isset($_GET['search']) && $_GET['search'] !== ''): ?>
                            <a href="erp_item_list.php<?php echo '?datatype=' . htmlspecialchars($datatype); ?>" style="text-decoration:none; color: #f7f6f6ff ; font-weight:600; font-size: 0.95rem; margin-left: 0.5rem; padding: 0.5rem;">Clear</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <?php
        require_once(__DIR__ . '/inc/config/constants.php');
        require_once(__DIR__ . '/inc/config/db.php');

        $moduleNames = [
            'all' => 'All Modules',
            'forging' => 'Forging',
            'raw_material' => 'Raw Material',
            'casting' => 'Casting',
            'ring_rolling' => 'Ring Rolling'
        ];

        $selectedModule = isset($_GET['module']) && array_key_exists($_GET['module'], $moduleNames) ? $_GET['module'] : 'all';
        $searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';
        
        $exportParams = [];
        if ($datatype !== 'item_input') $exportParams['datatype'] = $datatype;
        if ($selectedModule !== 'all') $exportParams['module'] = $selectedModule;
        if ($searchTerm !== '') $exportParams['search'] = $searchTerm;
        $exportUrl = 'export_erp_items.php' . (!empty($exportParams) ? '?' . http_build_query($exportParams) : '');

        // Always show the full set of columns so the list contains all stored fields
        $columns = [
            'item_id' => 'Item ID',
            'module' => 'Module',
            'item_name' => 'Item Name',
            'item_part_no' => 'Part No',
            'customer_code' => 'Customer Code',
            'material_grade' => 'Grade',
            'input_weight' => 'Input Weight',
            'finish_weight' => 'Finish Weight',
            'scraper_pc' => 'Scraper per pc',
            'lynx_rate' => 'LYNC220 Rate',
            'puma_rate' => 'PUMA Rate',
            'vmc_rate' => 'VMC Rate',
            'bandshaw_rate' => 'Bandshaw Rate',
            'bandshaw_time' => 'Bandshaw Time',
            'cnc1_time' => 'CNC1 Time',
            'cnc2_time' => 'CNC2 Time',
            'cnc3_time' => 'CNC3 Time',
            'cnc4_time' => 'CNC4 Time',
            'vmc1_time' => 'VMC1 Time',
            'vmc2_time' => 'VMC2 Time',
            'vmc3_time' => 'VMC3 Time',
            'vmc4_time' => 'VMC4 Time',
            'outsource_process' => 'Outsource Process',
            'outsource_rate' => 'Outsource Rate',
            'casting_process' => 'Casting Process',
            'casting_die_no' => 'Die No.',
            'casting_rate' => 'Casting Rate',
            'casting_mold_type' => 'Mold Type',
            'forging_rate' => 'Forging Rate',
            'machine_used' => 'Machine Used',
            'forging_machine' => 'Forging Machine',
            'raw_material_type' => 'Raw Material Type',
            'raw_material_supplier' => 'Supplier Name',
            'raw_material_source' => 'Material Source',
            'raw_material_rate' => 'Raw Material Rate',
            'ring_rolling_diameter' => 'Ring Diameter',
            'ring_rolling_thickness' => 'Ring Thickness',
            'ring_rolling_speed' => 'Rolling Speed',
            'ring_rolling_rate' => 'Ring Rolling Rate',
            'special_rate' => 'Special Rate',
            'additional_rate' => 'Additional Rate',
            'total_rate_pc' => 'Total Rate /pc',
            'created_at' => 'Created At'
        ];
        ?>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                var selectedModule = '<?php echo $selectedModule; ?>';
                var moduleSelect = document.getElementById('module_filter');
                if (moduleSelect) {
                    moduleSelect.value = selectedModule;
                }
                var downloadButton = document.getElementById('downloadExcelButton');
                if (downloadButton) {
                    downloadButton.href = '<?php echo $exportUrl; ?>';
                }
            });
        </script>

        <form id="deleteForm" method="POST" action="">
        <?php
        try {
            $db = getDBConnection();
            $params = [];
            $types = '';

            if ($datatype === 'state_wise_status') {
                $sql = 'SELECT * FROM state_wise_status WHERE 1=1';
                if ($searchTerm !== '') {
                    $sql .= ' AND (item LIKE ? OR jc_no LIKE ? OR bandshaw LIKE ? OR proof_machine LIKE ?)';
                    $likeTerm = '%' . $searchTerm . '%';
                    array_push($params, $likeTerm, $likeTerm, $likeTerm, $likeTerm);
                    $types .= 'ssss';
                }
                $sql .= ' ORDER BY id DESC';
            } else {
                $sql = 'SELECT * FROM erp_item_input WHERE 1=1';
                if ($selectedModule !== 'all') {
                    $sql .= ' AND module = ?';
                    $params[] = $selectedModule;
                    $types .= 's';
                }
                if ($searchTerm !== '') {
                    $sql .= ' AND (item_id LIKE ? OR item_name LIKE ? OR item_part_no LIKE ? OR module LIKE ?)';
                    $likeTerm = '%' . $searchTerm . '%';
                    array_push($params, $likeTerm, $likeTerm, $likeTerm, $likeTerm);
                    $types .= 'ssss';
                }
                $sql .= ' ORDER BY module, id DESC';
            }
            
            if (count($params) > 0) {
                $stmt = executeQuery($sql, $params, $types);
            } else {
                $stmt = executeQuery($sql);
            }
            $rows = fetchResults($stmt);

            if ($rows && count($rows) > 0) {
                $recordsMap = [];
                foreach ($rows as $r) {
                    $recordsMap[$r['id']] = $r;
                }
                echo '<script>window.erpRecordsData = ' . json_encode($recordsMap) . ';</script>';

                // Preload production summaries for Item Master view (gold.docx metrics)
                $itemProdSummary = [];
                try {
                    $pRes = $db->query("
                        SELECT 
                            item,
                            SUM(batch_qty) as total_batch_qty,
                            SUM(remaining_qty) as total_remaining_qty,
                            SUM(cnc1_qty) as cnc1_good,
                            SUM(cnc2_qty) as cnc2_good,
                            SUM(cnc3_qty) as cnc3_good,
                            SUM(cnc4_qty) as cnc4_good,
                            SUM(vmc1_qty) as vmc1_good,
                            SUM(vmc2_qty) as vmc2_good,
                            SUM(vmc3_qty) as vmc3_good,
                            SUM(cnc1_qty + cnc2_qty + cnc3_qty + cnc4_qty) as cnc_good,
                            SUM(vmc1_qty + vmc2_qty + vmc3_qty) as vmc_good,
                            SUM(GREATEST(0, batch_qty - (cnc1_qty + cnc2_qty + cnc3_qty + cnc4_qty))) as cnc_rem,
                            SUM(GREATEST(0, batch_qty - (vmc1_qty + vmc2_qty + vmc3_qty))) as vmc_rem,
                            SUM(cnc1_qty + cnc2_qty + cnc3_qty + cnc4_qty + vmc1_qty + vmc2_qty + vmc3_qty) as total_completed_good,
                            SUM(cnc1_reject + cnc2_reject + cnc3_reject + cnc4_reject + vmc1_reject + vmc2_reject + vmc3_reject) as total_reject
                        FROM state_wise_status
                        GROUP BY item
                    ");
                    if ($pRes) {
                        while ($pRow = $pRes->fetch_assoc()) {
                            $itemKey = trim($pRow['item']);
                            $itemProdSummary[$itemKey] = [
                                'total_batch_qty' => (int)$pRow['total_batch_qty'],
                                'total_remaining_qty' => (int)$pRow['total_remaining_qty'],
                                'cnc1_good' => (int)$pRow['cnc1_good'],
                                'cnc2_good' => (int)$pRow['cnc2_good'],
                                'cnc3_good' => (int)$pRow['cnc3_good'],
                                'cnc4_good' => (int)$pRow['cnc4_good'],
                                'vmc1_good' => (int)$pRow['vmc1_good'],
                                'vmc2_good' => (int)$pRow['vmc2_good'],
                                'vmc3_good' => (int)$pRow['vmc3_good'],
                                'cnc_good' => (int)$pRow['cnc_good'],
                                'vmc_good' => (int)$pRow['vmc_good'],
                                'cnc_rem' => (int)$pRow['cnc_rem'],
                                'vmc_rem' => (int)$pRow['vmc_rem'],
                                'total_completed_good' => (int)$pRow['total_completed_good'],
                                'total_reject' => (int)$pRow['total_reject']
                            ];
                        }
                    }
                } catch (Exception $e) {}
                echo '<script>window.itemProductionSummaries = ' . json_encode($itemProdSummary) . ';</script>';

                // Preload master cycle times for State-Wise Status view
                $masterTimesMap = [];
                try {
                    $mRes = $db->query("SELECT item_name, item_part_no, bandshaw_time, cnc1_time, cnc2_time, cnc3_time, cnc4_time, vmc1_time, vmc2_time, vmc3_time, vmc4_time FROM erp_item_input");
                    if ($mRes) {
                        while ($mRow = $mRes->fetch_assoc()) {
                            $nameKey = trim($mRow['item_name'] ?? '');
                            $partKey = trim($mRow['item_part_no'] ?? '');
                            if ($nameKey) $masterTimesMap[$nameKey] = $mRow;
                            if ($partKey) $masterTimesMap[$partKey] = $mRow;
                        }
                    }
                } catch (Exception $e) {}
                echo '<script>window.itemMasterTimes = ' . json_encode($masterTimesMap) . ';</script>';

                if ($datatype === 'item_input') {
                    echo '
                    <div class="table-category-tabs" style="display: flex; gap: 0.5rem; margin-top: 1.25rem; margin-bottom: 0.5rem; align-items: center; flex-wrap: wrap;">
                        <span style="font-size: 0.8rem; font-weight: 700; color: #6b7280; text-transform: uppercase; letter-spacing: 0.05em; margin-right: 0.25rem;">Quick View:</span>
                        <button type="button" class="col-filter-pill active" onclick="applyColumnFilter(this, \'all\')">📋 All Columns</button>
                        <button type="button" class="col-filter-pill" onclick="applyColumnFilter(this, \'basic\')">🏷️ Basic &amp; Weights</button>
                        <button type="button" class="col-filter-pill" onclick="applyColumnFilter(this, \'times\')">⏱️ Machine Times</button>
                        <button type="button" class="col-filter-pill" onclick="applyColumnFilter(this, \'rates\')">💰 Rates &amp; Commercials</button>
                    </div>
                    ';
                }

                if ($datatype === 'state_wise_status') {
                    echo '
                    <div class="table-category-tabs" style="display: flex; gap: 0.5rem; margin-top: 1.25rem; margin-bottom: 0.75rem; align-items: center; flex-wrap: wrap;">
                        <span style="font-size: 0.8rem; font-weight: 700; color: #6b7280; text-transform: uppercase; letter-spacing: 0.05em; margin-right: 0.25rem;">Quick View:</span>
                        <button type="button" class="col-filter-pill active" onclick="applyColumnFilter(this, \'all\')">📋 All Columns</button>
                        <button type="button" class="col-filter-pill" onclick="applyColumnFilter(this, \'state_basic\')">🏷️ Basic Info</button>
                        <button type="button" class="col-filter-pill" onclick="applyColumnFilter(this, \'state_cnc\')">⚙️ CNC Operations</button>
                        <button type="button" class="col-filter-pill" onclick="applyColumnFilter(this, \'state_vmc\')">⚙️ VMC Operations</button>
                        <button type="button" class="col-filter-pill" onclick="applyColumnFilter(this, \'state_machining\')">🛠️ All Machining</button>
                        <button type="button" class="col-filter-pill" onclick="applyColumnFilter(this, \'state_dispatch\')">📦 Dispatch &amp; Post-Process</button>
                    </div>
                    ';
                    $cols = [
                        'item' => 'Item',
                        'jc_no' => 'JC No',
                        'batch_qty' => 'Batch Qty',
                        'bandshaw' => 'Bandshaw',
                        'proof_machine' => 'Proof machine',
                        'cnc1_qty' => 'CNC1 Good Qty',
                        'cnc1_reject' => 'CNC1 Reject',
                        'cnc1_reason' => 'CNC1 Reason',
                        'cnc2_qty' => 'CNC2 Good Qty',
                        'cnc2_reject' => 'CNC2 Reject',
                        'cnc2_reason' => 'CNC2 Reason',
                        'cnc3_qty' => 'CNC3 Good Qty',
                        'cnc3_reject' => 'CNC3 Reject',
                        'cnc3_reason' => 'CNC3 Reason',
                        'cnc4_qty' => 'CNC4 Good Qty',
                        'cnc4_reject' => 'CNC4 Reject',
                        'cnc4_reason' => 'CNC4 Reason',
                        'cnc_remaining_qty' => 'CNC Remaining Qty',
                        'vmc1_qty' => 'VMC1 Good Qty',
                        'vmc1_reject' => 'VMC1 Reject',
                        'vmc1_reason' => 'VMC1 Reason',
                        'vmc2_qty' => 'VMC2 Good Qty',
                        'vmc2_reject' => 'VMC2 Reject',
                        'vmc2_reason' => 'VMC2 Reason',
                        'vmc3_qty' => 'VMC3 Good Qty',
                        'vmc3_reject' => 'VMC3 Reject',
                        'vmc3_reason' => 'VMC3 Reason',
                        'vmc_remaining_qty' => 'VMC Remaining Qty',
                        'wirecut' => 'Wirecut',
                        'ep' => 'EP',
                        'zinc_plating' => 'Zinc Plating',
                        'iceywax' => 'Icey/Wax',
                        'pp' => 'PP',
                        'deburing' => 'Deburing',
                        'tnsoreily' => 'Tn/Soreily',
                        'ready_to_dispatch' => 'Ready to Dispatch',
                        'created_at' => 'Created At'
                    ];

                    echo '<div class="table-wrapper">';
                    echo '<h2 style="margin-top:0.5rem;">State Wise Status Records</h2>';
                    echo '<table class="datatable">';
                    echo '<thead><tr>';
                    echo '<th style="width: 40px; text-align: center;"><input type="checkbox" title="Select All" onclick="document.querySelectorAll(\'.del-cb-state\').forEach(cb => cb.checked = this.checked)"></th>';
                    foreach ($cols as $fieldKey => $label) {
                        echo '<th data-field="' . htmlspecialchars($fieldKey) . '">' . htmlspecialchars($label) . '</th>';
                    }
                    echo '<th style="text-align: center; min-width: 100px;">Action</th>';
                    echo '</tr></thead>';
                    echo '<tbody>';
                    foreach ($rows as $row) {
                        echo '<tr id="tr-record-' . htmlspecialchars($row['id']) . '" data-record-id="' . htmlspecialchars($row['id']) . '">';
                        echo '<td style="text-align: center;"><input type="checkbox" name="delete_ids[]" value="' . htmlspecialchars($row['id'] ?? '') . '" class="del-cb-state"></td>';
                        foreach ($cols as $fieldKey => $label) {
                            if (strpos($fieldKey, '_reason') !== false && !empty($row[$fieldKey])) {
                                $reasons = explode(',', $row[$fieldKey]);
                                echo '<td data-field="' . htmlspecialchars($fieldKey) . '" style="white-space: normal; min-width: 120px;" data-original="' . htmlspecialchars($row[$fieldKey] ?? '') . '">';
                                foreach ($reasons as $reason) {
                                    $reason = trim($reason);
                                    if (!empty($reason)) {
                                        echo '<span style="background: #fee2e2; color: #991b1b; padding: 2px 8px; border-radius: 12px; margin: 2px 2px 2px 0; font-size: 12px; display: inline-block; border: 1px solid #fca5a5;">' . htmlspecialchars($reason) . '</span>';
                                    }
                                }
                                echo '</td>';
                            } else {
                                echo '<td data-field="' . htmlspecialchars($fieldKey) . '" data-original="' . htmlspecialchars($row[$fieldKey] ?? '') . '">' . htmlspecialchars($row[$fieldKey] ?? '') . '</td>';
                            }
                        }
                        echo '<td class="actions" style="overflow: visible; text-align: center;">';
                        echo '    <div style="display: inline-flex; align-items: center; gap: 6px;">';
                        echo '        <button type="button" class="btn-quick-edit" onclick="openItemEditModal(' . htmlspecialchars($row['id']) . ', \'state_wise_status\')" title="Edit this record">';
                        echo '            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg> Edit';
                        echo '        </button>';
                        echo '        <div class="action-dropdown">';
                        echo '            <button type="button" class="action-dropdown-btn" onclick="toggleDropdown(this, event)">⋮</button>';
                        echo '            <div class="action-dropdown-content">';
                        echo '                <a href="#" onclick="openItemEditModal(' . htmlspecialchars($row['id']) . ', \'state_wise_status\'); return false;">✏️ Edit in Modal</a>';
                        echo '                <a href="#" onclick="enableInlineEdit(this, \'state_wise_status\', ' . htmlspecialchars($row['id']) . '); return false;">📝 Inline Edit</a>';
                        echo '                <a href="#" onclick="alert(\'View Details feature coming soon\'); return false;">👁️ View Details</a>';
                        echo '                <a href="#" onclick="alert(\'Duplicate feature coming soon\'); return false;">📋 Duplicate</a>';
                        echo '                <a href="#" class="danger-action" onclick="if(confirm(\'Are you sure you want to delete this record?\')) { deleteSingleRecord(' . htmlspecialchars($row['id']) . ', \'del-cb-state\'); } return false;">🗑️ Delete</a>';
                        echo '            </div>';
                        echo '        </div>';
                        echo '    </div>';
                        echo '</td>';
                        echo '</tr>';
                    }
                    echo '</tbody></table>';
                    echo '</div>';

                } else {
                    // Function to get correctly ordered columns per module, matching input form
                    function getColumnsForModule($module) {
                        $cols = [
                            'module' => 'Module',
                            'item_id' => 'Item ID',
                            'item_name' => 'Item Name',
                            'item_part_no' => 'Part No',
                            'customer_code' => 'Customer Code',
                            'material_grade' => 'Grade',
                        ];
                        
                        if ($module === 'casting') {
                            $cols['casting_die_no'] = 'Die No.';
                            $cols['casting_rate'] = 'Casting Rate';
                        } elseif ($module === 'forging') {
                            // $cols['forging_machine'] = 'Forging Machine';
                            $cols['forging_rate'] = 'Forging Rate';
                        } elseif ($module === 'raw_material') {
                            // $cols['raw_material_type'] = 'Raw Material Type';
                            // $cols['raw_material_supplier'] = 'Supplier Name';
                            // $cols['raw_material_source'] = 'Material Source';
                            $cols['raw_material_rate'] = 'Raw Material Rate';
                        } elseif ($module === 'ring_rolling') {
                            // $cols['ring_rolling_diameter'] = 'Ring Diameter';
                            // $cols['ring_rolling_thickness'] = 'Ring Thickness';
                            // $cols['ring_rolling_speed'] = 'Rolling Speed';
                            $cols['ring_rolling_rate'] = 'Ring Rolling Rate';
                        }

                        $cols['input_weight'] = 'Input Weight';
                        $cols['finish_weight'] = 'Finish Weight';
                        $cols['scraper_pc'] = 'Scraper per pc';

                        $cols['lynx_rate'] = 'LYNC220 Rate';
                        $cols['puma_rate'] = 'PUMA Rate';
                        $cols['vmc_rate'] = 'VMC Rate';
                        if ($module !== 'casting') {
                            $cols['bandshaw_rate'] = 'Bandshaw Rate';
                            $cols['bandshaw_machine'] = 'Bandshaw Machine';
                            $cols['bandshaw_time'] = 'Bandshaw Time';
                        }

                        $cols['cnc_machine'] = 'CNC Machine';
                        $cols['cnc1_time'] = 'CNC1 Time';
                        $cols['cnc2_time'] = 'CNC2 Time';
                        $cols['cnc3_time'] = 'CNC3 Time';
                        $cols['cnc4_time'] = 'CNC4 Time';

                        $cols['vmc_machine'] = 'VMC Machine';
                        $cols['vmc1_time'] = 'VMC1 Time';
                        $cols['vmc2_time'] = 'VMC2 Time';
                        $cols['vmc3_time'] = 'VMC3 Time';
                        $cols['vmc4_time'] = 'VMC4 Time';

                        $cols['cut_rate'] = 'Cut Rate';
                        $cols['heat_treatment_rate'] = 'Heat Treatment Rate';
                        $cols['black_oxide_rate'] = 'Black Oxide Rate';
                        $cols['zinc_plating_rate'] = 'Zinc Plating Rate';
                        $cols['blasting_rate'] = 'Blasting Rate';
                        $cols['ep_rate'] = 'EP Rate';
                        
                        $cols['special_rate'] = 'Special Rate';
                        $cols['additional_rate'] = 'Additional Rate';
                        $cols['total_rate_pc'] = 'Total Rate /pc';
                        
                        $cols['created_at'] = 'Created At';

                        return $cols;
                    }

                    // Helper function to render a table for a given module and rows
                    function renderTable($moduleKey, $rowsForModule) {
                        $cols = getColumnsForModule($moduleKey);
                        echo '<div class="table-wrapper">';
                        echo '<h2 style="margin-top:0.5rem;">' . htmlspecialchars(ucfirst(str_replace('_', ' ', $moduleKey))) . '</h2>';
                        echo '<table class="datatable">';
                        echo '<thead><tr>';
                        echo '<th style="width: 40px; text-align: center;"><input type="checkbox" title="Select All" onclick="document.querySelectorAll(\'.del-cb-'.$moduleKey.'\').forEach(cb => cb.checked = this.checked)"></th>';
                        foreach ($cols as $fieldKey => $label) {
                            echo '<th data-field="' . htmlspecialchars($fieldKey) . '">' . htmlspecialchars($label) . '</th>';
                        }
                        echo '<th style="text-align: center; min-width: 100px;">Action</th>';
                        echo '</tr></thead>';
                        echo '<tbody>';
                        foreach ($rowsForModule as $row) {
                            echo '<tr id="tr-record-' . htmlspecialchars($row['id']) . '" data-record-id="' . htmlspecialchars($row['id']) . '">';
                            echo '<td style="text-align: center;"><input type="checkbox" name="delete_ids[]" value="' . htmlspecialchars($row['id'] ?? '') . '" class="del-cb-'.$moduleKey.'"></td>';
                            foreach ($cols as $fieldKey => $label) {
                                echo '<td data-field="' . htmlspecialchars($fieldKey) . '" data-original="' . htmlspecialchars($row[$fieldKey] ?? '') . '">' . htmlspecialchars($row[$fieldKey] ?? '') . '</td>';
                            }
                            echo '<td class="actions" style="overflow: visible; text-align: center;">';
                            echo '    <div style="display: inline-flex; align-items: center; gap: 6px;">';
                            echo '        <button type="button" class="btn-quick-edit" onclick="openItemEditModal(' . htmlspecialchars($row['id']) . ', \'erp_item_input\')" title="Edit this item">';
                            echo '            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg> Edit';
                            echo '        </button>';
                            echo '        <div class="action-dropdown">';
                            echo '            <button type="button" class="action-dropdown-btn" onclick="toggleDropdown(this, event)">⋮</button>';
                            echo '            <div class="action-dropdown-content">';
                            echo '                <a href="#" onclick="openItemEditModal(' . htmlspecialchars($row['id']) . ', \'erp_item_input\'); return false;">✏️ Edit in Modal</a>';
                            echo '                <a href="#" onclick="enableInlineEdit(this, \'erp_item_input\', ' . htmlspecialchars($row['id'] ?? '') . '); return false;">📝 Inline Edit</a>';
                            echo '                <a href="#" onclick="alert(\'View Details feature coming soon\'); return false;">👁️ View Details</a>';
                            echo '                <a href="#" onclick="alert(\'Duplicate feature coming soon\'); return false;">📋 Duplicate</a>';
                            echo '                <a href="#" class="danger-action" onclick="if(confirm(\'Are you sure you want to delete this record?\')) { deleteSingleRecord(' . htmlspecialchars($row['id'] ?? '') . ', \'del-cb-'.$moduleKey.'\'); } return false;">🗑️ Delete</a>';
                            echo '            </div>';
                            echo '        </div>';
                            echo '    </div>';
                            echo '</td>';
                            echo '</tr>';
                        }
                        echo '</tbody></table>';
                        echo '</div>';
                    }

                    if ($selectedModule === 'all') {
                        // Group rows by module and render a table per module
                        $grouped = [];
                        foreach ($rows as $r) {
                            $grouped[$r['module']][] = $r;
                        }
                        foreach (['forging','raw_material','casting','ring_rolling'] as $mKey) {
                            if (!empty($grouped[$mKey])) {
                                renderTable($mKey, $grouped[$mKey]);
                            }
                        }
                    } else {
                        // Single module view
                        $rowsForModule = array_values(array_filter($rows, function($r) use ($selectedModule) { return $r['module'] === $selectedModule; }));
                        if (!empty($rowsForModule)) {
                            renderTable($selectedModule, $rowsForModule);
                        } else {
                            echo '<div class="empty-state">No saved records found for this module.</div>';
                        }
                    }
                }
            } else {
                echo '<div class="empty-state">No saved records found yet.</div>';
            }
        } catch (Exception $e) {
            echo '<div class="alert alert-danger">Unable to load records: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
        ?>
        </form>
    </div>
    </div>
        </main>
    </div>

    <!-- Edit Record Modal -->
    <div id="erpEditModal" class="modal" style="display:none; align-items:center; justify-content:center; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(17,24,39,0.65); backdrop-filter:blur(4px); z-index:9999; padding:1.5rem; box-sizing:border-box;">
        <div class="modal-dialog" style="background:#ffffff; width:100%; max-width:960px; max-height:92vh; border-radius:16px; box-shadow:0 25px 50px -12px rgba(0,0,0,0.3); display:flex; flex-direction:column; overflow:hidden; animation:modalPopIn 0.22s cubic-bezier(0.16,1,0.3,1);">
            
            <!-- Header -->
            <div style="padding:1.25rem 1.75rem; border-bottom:1px solid #e5e7eb; display:flex; justify-content:space-between; align-items:center; background:#ffffff;">
                <div style="display:flex; align-items:center; gap:0.85rem;">
                    <div style="width:42px; height:42px; border-radius:10px; background:#eef2ff; color:#4f46e5; display:flex; align-items:center; justify-content:center; box-shadow:0 1px 3px rgba(79,70,229,0.15);">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                    </div>
                    <div>
                        <h3 id="modalRecordTitle" style="margin:0; font-size:1.2rem; font-weight:700; color:#111827;">Edit Item</h3>
                        <p id="modalRecordSubtitle" style="margin:2px 0 0 0; font-size:0.8rem; color:#6b7280;">ID: #-- | Part No: --</p>
                    </div>
                </div>
                <button type="button" onclick="closeEditModal()" style="background:transparent; border:none; color:#9ca3af; font-size:1.75rem; line-height:1; cursor:pointer; padding:0.25rem 0.5rem; border-radius:6px; transition:color 0.15s;" onmouseover="this.style.color='#111827'" onmouseout="this.style.color='#9ca3af'">&times;</button>
            </div>

            <!-- Toolbar: Search & Section Navigation -->
            <div style="padding:0.75rem 1.75rem; background:#f9fafb; border-bottom:1px solid #e5e7eb; display:flex; gap:1rem; flex-wrap:wrap; align-items:center; justify-content:space-between;">
                <div style="position:relative; flex:1; min-width:240px;">
                    <span style="position:absolute; left:12px; top:50%; transform:translateY(-50%); color:#9ca3af; display:flex;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    </span>
                    <input type="text" id="modalFieldFilterInput" oninput="filterModalFields(this.value)" placeholder="Search any field (e.g. rate, weight, cnc2, cut)..." style="width:100%; padding:0.5rem 0.75rem 0.5rem 2.25rem; border:1px solid #d1d5db; border-radius:8px; font-size:0.85rem; outline:none; transition:border-color 0.2s;" onfocus="this.style.borderColor='#4f46e5'" onblur="this.style.borderColor='#d1d5db'">
                </div>
                <div id="modalNavPills" style="display:flex; gap:0.4rem; flex-wrap:wrap;"></div>
            </div>

            <!-- Form Body (Scrollable) -->
            <div id="modalFormContainer" style="padding:1.5rem 1.75rem; overflow-y:auto; flex:1; display:flex; flex-direction:column; gap:1.25rem; max-height:calc(92vh - 200px);"></div>

            <!-- Footer -->
            <div style="padding:1rem 1.75rem; border-top:1px solid #e5e7eb; background:#ffffff; display:flex; justify-content:space-between; align-items:center;">
                <div style="font-size:0.8rem; color:#6b7280;">
                    <kbd style="background:#f3f4f6; border:1px solid #d1d5db; border-radius:4px; padding:2px 6px; font-size:0.75rem; font-weight:600;">Ctrl + S</kbd> to save &bull; <kbd style="background:#f3f4f6; border:1px solid #d1d5db; border-radius:4px; padding:2px 6px; font-size:0.75rem; font-weight:600;">Esc</kbd> to close
                </div>
                <div style="display:flex; gap:0.75rem;">
                    <button type="button" onclick="closeEditModal()" style="padding:0.6rem 1.25rem; border:1px solid #d1d5db; background:#ffffff; color:#374151; border-radius:8px; font-weight:500; font-size:0.875rem; cursor:pointer;">Cancel</button>
                    <button type="button" id="modalSaveBtn" onclick="saveModalEdit()" style="padding:0.6rem 1.5rem; border:none; background:linear-gradient(180deg, #4f46e5 0%, #4338ca 100%); color:#ffffff; border-radius:8px; font-weight:600; font-size:0.875rem; cursor:pointer; box-shadow:0 1px 2px rgba(0,0,0,0.05); display:flex; align-items:center; gap:6px;">
                        <span>Save Changes</span>
                    </button>
                </div>
            </div>

        </div>
    </div>
    
    <script>
        window.CURRENT_DATATYPE = <?php echo json_encode($datatype); ?>;
        window.SELECTED_MODULE = <?php echo json_encode($selectedModule); ?>;
        window.SEARCH_TERM = <?php echo json_encode($searchTerm); ?>;
        window.CURRENT_USER = <?php echo json_encode($_SESSION['username'] ?? 'User'); ?>;
        if (!window.erpRecordsData) { window.erpRecordsData = {}; }
        if (!window.itemProductionSummaries) { window.itemProductionSummaries = {}; }
        if (!window.itemMasterTimes) { window.itemMasterTimes = {}; }

        let currentEditId = null;
        let currentEditTable = null;
        window.currentColFilter = 'all';

        const COLUMN_GROUPS = {
            all: null,
            // erp_item_input column groups
            basic: ['module', 'item_id', 'item_name', 'item_part_no', 'customer_code', 'material_grade', 'input_weight', 'finish_weight', 'scraper_pc', 'created_at'],
            times: ['item_id', 'item_name', 'item_part_no', 'bandshaw_machine', 'bandshaw_time', 'bandshaw_rate', 'cnc_machine', 'cnc1_time', 'cnc2_time', 'cnc3_time', 'cnc4_time', 'vmc_machine', 'vmc1_time', 'vmc2_time', 'vmc3_time', 'vmc4_time'],
            rates: ['item_id', 'item_name', 'item_part_no', 'casting_die_no', 'casting_rate', 'forging_rate', 'raw_material_rate', 'ring_rolling_rate', 'lynx_rate', 'puma_rate', 'vmc_rate', 'cut_rate', 'heat_treatment_rate', 'black_oxide_rate', 'zinc_plating_rate', 'blasting_rate', 'ep_rate', 'special_rate', 'additional_rate', 'total_rate_pc'],

            // state_wise_status column groups
            state_basic: ['item', 'jc_no', 'batch_qty', 'bandshaw', 'proof_machine', 'created_at'],
            state_cnc: ['item', 'jc_no', 'batch_qty', 'cnc1_qty', 'cnc1_reject', 'cnc1_reason', 'cnc2_qty', 'cnc2_reject', 'cnc2_reason', 'cnc3_qty', 'cnc3_reject', 'cnc3_reason', 'cnc4_qty', 'cnc4_reject', 'cnc4_reason', 'cnc_remaining_qty'],
            state_vmc: ['item', 'jc_no', 'batch_qty', 'vmc1_qty', 'vmc1_reject', 'vmc1_reason', 'vmc2_qty', 'vmc2_reject', 'vmc2_reason', 'vmc3_qty', 'vmc3_reject', 'vmc3_reason', 'vmc_remaining_qty'],
            state_machining: ['item', 'jc_no', 'batch_qty', 'cnc1_qty', 'cnc1_reject', 'cnc1_reason', 'cnc2_qty', 'cnc2_reject', 'cnc2_reason', 'cnc3_qty', 'cnc3_reject', 'cnc3_reason', 'cnc4_qty', 'cnc4_reject', 'cnc4_reason', 'cnc_remaining_qty', 'vmc1_qty', 'vmc1_reject', 'vmc1_reason', 'vmc2_qty', 'vmc2_reject', 'vmc2_reason', 'vmc3_qty', 'vmc3_reject', 'vmc3_reason', 'vmc_remaining_qty'],
            state_dispatch: ['item', 'jc_no', 'batch_qty', 'wirecut', 'ep', 'zinc_plating', 'iceywax', 'pp', 'deburing', 'tnsoreily', 'ready_to_dispatch', 'created_at']
        };

        function applyColumnFilter(btn, group) {
            if (btn) {
                document.querySelectorAll('.col-filter-pill').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
            }
            window.currentColFilter = group;

            const allowed = COLUMN_GROUPS[group];
            document.querySelectorAll('.datatable').forEach(table => {
                table.querySelectorAll('thead th[data-field]').forEach(th => {
                    const field = th.getAttribute('data-field');
                    if (!allowed || allowed.includes(field)) {
                        th.classList.remove('col-hidden');
                    } else {
                        th.classList.add('col-hidden');
                    }
                });
                table.querySelectorAll('tbody td[data-field]').forEach(td => {
                    const field = td.getAttribute('data-field');
                    if (!allowed || allowed.includes(field)) {
                        td.classList.remove('col-hidden');
                    } else {
                        td.classList.add('col-hidden');
                    }
                });
            });
        }

        // Schemas for Modal
        const erpItemSchema = [
            {
                id: 'sec-basic',
                navTitle: 'Basic Info',
                title: '📋 Basic Item Information',
                fields: [
                    { key: 'module', label: 'Module', type: 'select', options: ['forging', 'raw_material', 'casting', 'ring_rolling'] },
                    { key: 'item_id', label: 'Item ID', type: 'text' },
                    { key: 'item_part_no', label: 'Part Number', type: 'text' },
                    { key: 'item_name', label: 'Item Name', type: 'text' },
                    { key: 'customer_code', label: 'Customer Code', type: 'text' },
                    { key: 'material_grade', label: 'Material Grade', type: 'text' }
                ]
            },
            {
                id: 'sec-weights',
                navTitle: 'Weights',
                title: '⚖️ Weights & Dimensions',
                fields: [
                    { key: 'input_weight', label: 'Input Weight (kg)', type: 'number', step: 'any' },
                    { key: 'finish_weight', label: 'Finish Weight (kg)', type: 'number', step: 'any' },
                    { key: 'scraper_pc', label: 'Scraper per pc (kg)', type: 'number', step: 'any', readonly: true, help: 'Auto-calculated: Input - Finish' }
                ]
            },
            {
                id: 'sec-times',
                navTitle: 'Machine Times',
                title: '⏱️ Machine Operations & Cycle Times',
                fields: [
                    { key: 'bandshaw_machine', label: 'Bandshaw Machine', type: 'text' },
                    { key: 'bandshaw_time', label: 'Bandshaw Time (sec)', type: 'number', step: 'any' },
                    { key: 'bandshaw_rate', label: 'Bandshaw Rate (₹/hr)', type: 'number', step: 'any' },
                    { key: 'cnc_machine', label: 'CNC Machine', type: 'text' },
                    { key: 'cnc1_time', label: 'CNC 1 Time (sec)', type: 'number', step: 'any' },
                    { key: 'cnc2_time', label: 'CNC 2 Time (sec)', type: 'number', step: 'any' },
                    { key: 'cnc3_time', label: 'CNC 3 Time (sec)', type: 'number', step: 'any' },
                    { key: 'cnc4_time', label: 'CNC 4 Time (sec)', type: 'number', step: 'any' },
                    { key: 'vmc_machine', label: 'VMC Machine', type: 'text' },
                    { key: 'vmc1_time', label: 'VMC 1 Time (sec)', type: 'number', step: 'any' },
                    { key: 'vmc2_time', label: 'VMC 2 Time (sec)', type: 'number', step: 'any' },
                    { key: 'vmc3_time', label: 'VMC 3 Time (sec)', type: 'number', step: 'any' },
                    { key: 'vmc4_time', label: 'VMC 4 Time (sec)', type: 'number', step: 'any' },
                    { key: 'vmc_rate', label: 'VMC Rate (₹/hr)', type: 'number', step: 'any' }
                ]
            },
            {
                id: 'sec-rates',
                navTitle: 'Rates & Costs',
                title: '💰 Commercials & Process Rates',
                fields: [
                    { key: 'forging_rate', label: 'Forging Rate (₹)', type: 'number', step: 'any', showForModule: 'forging' },
                    { key: 'forging_machine', label: 'Forging Machine', type: 'text', showForModule: 'forging' },
                    { key: 'casting_rate', label: 'Casting Rate (₹)', type: 'number', step: 'any', showForModule: 'casting' },
                    { key: 'casting_die_no', label: 'Die No.', type: 'text', showForModule: 'casting' },
                    { key: 'casting_mold_type', label: 'Mold Type', type: 'text', showForModule: 'casting' },
                    { key: 'raw_material_rate', label: 'Raw Material Rate (₹)', type: 'number', step: 'any', showForModule: 'raw_material' },
                    { key: 'raw_material_supplier', label: 'Supplier Name', type: 'text', showForModule: 'raw_material' },
                    { key: 'raw_material_source', label: 'Material Source', type: 'text', showForModule: 'raw_material' },
                    { key: 'ring_rolling_rate', label: 'Ring Rolling Rate (₹)', type: 'number', step: 'any', showForModule: 'ring_rolling' },
                    { key: 'lynx_rate', label: 'LYNC220 Rate (₹/hr)', type: 'number', step: 'any' },
                    { key: 'puma_rate', label: 'PUMA Rate (₹/hr)', type: 'number', step: 'any' },
                    { key: 'cut_rate', label: 'Cut Rate (₹)', type: 'number', step: 'any' },
                    { key: 'heat_treatment_rate', label: 'Heat Treatment Rate (₹)', type: 'number', step: 'any' },
                    { key: 'black_oxide_rate', label: 'Black Oxide Rate (₹)', type: 'number', step: 'any' },
                    { key: 'zinc_plating_rate', label: 'Zinc Plating Rate (₹)', type: 'number', step: 'any' },
                    { key: 'blasting_rate', label: 'Blasting Rate (₹)', type: 'number', step: 'any' },
                    { key: 'ep_rate', label: 'EP Rate (₹)', type: 'number', step: 'any' },
                    { key: 'special_rate', label: 'Special Rate (₹)', type: 'number', step: 'any' },
                    { key: 'additional_rate', label: 'Additional Rate (₹)', type: 'number', step: 'any' },
                    { key: 'total_rate_pc', label: 'Total Rate /pc (₹)', type: 'number', step: 'any', readonly: true, help: 'Auto-calculated on save' }
                ]
            }
        ];

        const STANDARD_DEFECT_REASONS = ["OD", "ID", "Damage", "Thread", "Slop", "Drilled", "Length", "Depth", "Casting", "Forging", "Others"];

        const stateStatusSchema = [
            {
                id: 'sec-basic',
                navTitle: 'Basic Info',
                title: '📋 Basic Production Info',
                fields: [
                    { key: 'item', label: 'Item Name', type: 'text' },
                    { key: 'jc_no', label: 'JC No.', type: 'text' },
                    { key: 'batch_qty', label: 'Batch Qty', type: 'number', oninput: 'updateLiveProductionTotals()' },
                    { key: 'bandshaw', label: 'Bandshaw', type: 'text' },
                    { key: 'proof_machine', label: 'Proof Machine', type: 'text' }
                ]
            },
            {
                id: 'sec-cnc',
                navTitle: 'CNC Ops',
                title: '⚙️ CNC Operations',
                isMachineSection: true,
                summaryPrefix: 'cnc',
                remainingKey: 'cnc_remaining_qty',
                remainingLabel: 'CNC Remaining Qty',
                machines: [
                    { prefix: 'cnc1', name: 'CNC 1' },
                    { prefix: 'cnc2', name: 'CNC 2' },
                    { prefix: 'cnc3', name: 'CNC 3' },
                    { prefix: 'cnc4', name: 'CNC 4' }
                ]
            },
            {
                id: 'sec-vmc',
                navTitle: 'VMC Ops',
                title: '⚙️ VMC Operations',
                isMachineSection: true,
                summaryPrefix: 'vmc',
                remainingKey: 'vmc_remaining_qty',
                remainingLabel: 'VMC Remaining Qty',
                machines: [
                    { prefix: 'vmc1', name: 'VMC 1' },
                    { prefix: 'vmc2', name: 'VMC 2' },
                    { prefix: 'vmc3', name: 'VMC 3' }
                ]
            },
            {
                id: 'sec-dispatch',
                navTitle: 'Post-Process & Dispatch',
                title: '📦 Post-Processing & Dispatch',
                fields: [
                    { key: 'wirecut', label: 'Wirecut', type: 'text' },
                    { key: 'ep', label: 'EP', type: 'text' },
                    { key: 'zinc_plating', label: 'Zinc Plating', type: 'text' },
                    { key: 'iceywax', label: 'Icey/Wax', type: 'text' },
                    { key: 'pp', label: 'PP', type: 'text' },
                    { key: 'deburing', label: 'Deburing', type: 'text' },
                    { key: 'tnsoreily', label: 'Tn/Soreily', type: 'text' },
                    { key: 'ready_to_dispatch', label: 'Ready to Dispatch', type: 'text' }
                ]
            }
        ];

        function openItemEditModal(id, tableName) {
            if (activeEditRow) cancelInlineEdit(activeEditRow);

            currentEditId = id;
            currentEditTable = tableName;

            const record = (window.erpRecordsData && window.erpRecordsData[id]) || {};
            const schema = tableName === 'state_wise_status' ? stateStatusSchema : erpItemSchema;

            const titleEl = document.getElementById('modalRecordTitle');
            const subTitleEl = document.getElementById('modalRecordSubtitle');

            if (tableName === 'state_wise_status') {
                titleEl.textContent = 'Edit Status: ' + (record.item || record.jc_no || '#' + id);
                subTitleEl.textContent = 'JC No: ' + (record.jc_no || 'N/A') + ' | Batch Qty: ' + (record.batch_qty || 0) + ' | ID: #' + id;
            } else {
                titleEl.textContent = 'Edit Item: ' + (record.item_name || record.item_part_no || '#' + id);
                subTitleEl.textContent = 'Module: ' + (record.module || '').toUpperCase() + ' | Part No: ' + (record.item_part_no || 'N/A') + ' | ID: #' + id;
            }

            // Build Navigation Pills
            const pillsContainer = document.getElementById('modalNavPills');
            let pillsHtml = '<button type="button" class="modal-nav-pill active" onclick="switchModalSection(\'all\', this)">All</button>';
            schema.forEach(sec => {
                pillsHtml += `<button type="button" class="modal-nav-pill" onclick="switchModalSection('${sec.id}', this)">${sec.navTitle || sec.title}</button>`;
            });
            pillsContainer.innerHTML = pillsHtml;

            // Build Form
            const formContainer = document.getElementById('modalFormContainer');
            let formHtml = '';

            // Dedicated Overview Display Box directly above Part Details (gold.docx metrics)
            formHtml += `
                <div id="modalPartSummaryBox" style="background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 55%, #312e81 100%); border-radius: 12px; padding: 1.15rem 1.4rem; color: #ffffff; box-shadow: 0 10px 25px -5px rgba(30, 27, 75, 0.25); border: 1px solid rgba(255, 255, 255, 0.12); margin-bottom: 0.85rem;">
                    <!-- Top Bar -->
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.85rem; border-bottom: 1px solid rgba(255, 255, 255, 0.12); padding-bottom: 0.55rem; flex-wrap: wrap; gap: 0.5rem;">
                        <div style="display: flex; align-items: center; gap: 0.6rem;">
                            <div style="width: 28px; height: 28px; border-radius: 7px; background: rgba(255, 255, 255, 0.15); display: flex; align-items: center; justify-content: center; font-size: 0.95rem;">
                                ⚡
                            </div>
                            <div>
                                <span style="font-weight: 700; font-size: 0.92rem; letter-spacing: 0.03em; color: #ffffff;">PRODUCTION &amp; CYCLE TIME CAPACITY OVERVIEW</span>
                                <span style="font-size: 0.72rem; color: #a5b4fc; display: block;">Calculated per gold.docx &bull; 10h Shift (36,000s) &bull; Capacity = 36,000s / Cycle Time</span>
                            </div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                            <span id="summary_line_throughput_pill" style="font-size: 0.74rem; background: rgba(99, 102, 241, 0.25); border: 1px solid rgba(165, 180, 252, 0.3); padding: 3px 10px; border-radius: 20px; color: #e0e7ff; font-weight: 600;">
                                Line Bottleneck: <strong id="summary_bottleneck_cap">—</strong>
                            </span>
                        </div>
                    </div>

                    <!-- Row 1: Separate CNC & VMC Capacity Cards -->
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.85rem; margin-bottom: 0.85rem;">
                        <!-- 1. CNC Operations Card -->
                        <div style="background: rgba(30, 58, 138, 0.35); backdrop-filter: blur(8px); border: 1px solid rgba(96, 165, 250, 0.25); border-radius: 10px; padding: 0.75rem 0.95rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                                <span style="font-size: 0.72rem; font-weight: 700; color: #93c5fd; text-transform: uppercase; letter-spacing: 0.05em; display: flex; align-items: center; gap: 5px;">
                                    <span style="display:inline-block; width:8px; height:8px; border-radius:50%; background:#60a5fa;"></span>
                                    CNC Operations
                                </span>
                                <span style="font-size: 0.68rem; color: #bfdbfe; background: rgba(59, 130, 246, 0.2); padding: 1px 7px; border-radius: 10px; font-weight: 600;">CNC 1–4</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-top: 4px;">
                                <div>
                                    <div style="font-size: 0.65rem; color: #94a3b8; text-transform: uppercase; font-weight: 600;">CNC Cycle Time</div>
                                    <div style="font-size: 1.35rem; font-weight: 800; color: #38bdf8; line-height: 1.15; margin-top: 2px;">
                                        <span id="summary_cnc_cycle_time">0</span> <span style="font-size: 0.72rem; font-weight: 500; color: #94a3b8;">sec</span>
                                    </div>
                                    <div style="font-size: 0.68rem; color: #cbd5e1; margin-top: 2px;" id="summary_cnc_time_mins">0.0 min</div>
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-size: 0.65rem; color: #94a3b8; text-transform: uppercase; font-weight: 600;">CNC Shift Cap</div>
                                    <div style="font-size: 1.35rem; font-weight: 800; color: #60a5fa; line-height: 1.15; margin-top: 2px;">
                                        <span id="summary_cnc_capacity">—</span> <span style="font-size: 0.7rem; font-weight: 500; color: #93c5fd;">pcs</span>
                                    </div>
                                    <div style="font-size: 0.68rem; color: #93c5fd; margin-top: 2px;">36,000s / CNC sec</div>
                                </div>
                            </div>
                            <!-- CNC Good & Remaining Row inside Card -->
                            <div style="margin-top: 8px; padding-top: 6px; border-top: 1px solid rgba(255, 255, 255, 0.1); display: flex; justify-content: space-between; align-items: center; font-size: 0.72rem;">
                                <span style="color: #cbd5e1;">CNC Good: <strong id="summary_cnc_card_good_qty" style="color: #67e8f9;">0</strong> pcs</span>
                                <span style="color: #cbd5e1;">CNC Rem: <strong id="summary_cnc_card_rem_qty" style="color: #38bdf8;">0</strong> pcs (<span id="summary_cnc_card_rem_pct">0.0%</span>)</span>
                            </div>
                        </div>

                        <!-- 2. VMC Operations Card -->
                        <div style="background: rgba(88, 28, 135, 0.35); backdrop-filter: blur(8px); border: 1px solid rgba(192, 132, 252, 0.25); border-radius: 10px; padding: 0.75rem 0.95rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                                <span style="font-size: 0.72rem; font-weight: 700; color: #d8b4fe; text-transform: uppercase; letter-spacing: 0.05em; display: flex; align-items: center; gap: 5px;">
                                    <span style="display:inline-block; width:8px; height:8px; border-radius:50%; background:#c084fc;"></span>
                                    VMC Operations
                                </span>
                                <span style="font-size: 0.68rem; color: #e9d5ff; background: rgba(168, 85, 247, 0.2); padding: 1px 7px; border-radius: 10px; font-weight: 600;">VMC 1–4</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-top: 4px;">
                                <div>
                                    <div style="font-size: 0.65rem; color: #94a3b8; text-transform: uppercase; font-weight: 600;">VMC Cycle Time</div>
                                    <div style="font-size: 1.35rem; font-weight: 800; color: #e879f9; line-height: 1.15; margin-top: 2px;">
                                        <span id="summary_vmc_cycle_time">0</span> <span style="font-size: 0.72rem; font-weight: 500; color: #94a3b8;">sec</span>
                                    </div>
                                    <div style="font-size: 0.68rem; color: #cbd5e1; margin-top: 2px;" id="summary_vmc_time_mins">0.0 min</div>
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-size: 0.65rem; color: #94a3b8; text-transform: uppercase; font-weight: 600;">VMC Shift Cap</div>
                                    <div style="font-size: 1.35rem; font-weight: 800; color: #c084fc; line-height: 1.15; margin-top: 2px;">
                                        <span id="summary_vmc_capacity">—</span> <span style="font-size: 0.7rem; font-weight: 500; color: #e9d5ff;">pcs</span>
                                    </div>
                                    <div style="font-size: 0.68rem; color: #e9d5ff; margin-top: 2px;">36,000s / VMC sec</div>
                                </div>
                            </div>
                            <!-- VMC Good & Remaining Row inside Card -->
                            <div style="margin-top: 8px; padding-top: 6px; border-top: 1px solid rgba(255, 255, 255, 0.1); display: flex; justify-content: space-between; align-items: center; font-size: 0.72rem;">
                                <span style="color: #cbd5e1;">VMC Good: <strong id="summary_vmc_card_good_qty" style="color: #f0abfc;">0</strong> pcs</span>
                                <span style="color: #cbd5e1;">VMC Rem: <strong id="summary_vmc_card_rem_qty" style="color: #e879f9;">0</strong> pcs (<span id="summary_vmc_card_rem_pct">0.0%</span>)</span>
                            </div>
                        </div>
                    </div>

                    <!-- Row 2: Production Progress & Separate CNC / VMC Remaining % Metrics -->
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.75rem;">
                        <!-- 1. Planned / Batch Qty -->
                        <div style="background: rgba(255, 255, 255, 0.08); backdrop-filter: blur(8px); border: 1px solid rgba(255, 255, 255, 0.12); border-radius: 10px; padding: 0.65rem 0.85rem;">
                            <div style="font-size: 0.67rem; font-weight: 600; color: #a5b4fc; text-transform: uppercase; letter-spacing: 0.05em;">Total Planned Qty</div>
                            <div style="font-size: 1.25rem; font-weight: 800; color: #ffffff; margin: 2px 0 1px 0;">
                                <span id="summary_batch_qty">0</span> <span style="font-size: 0.72rem; font-weight: 500; color: #94a3b8;">pcs</span>
                            </div>
                            <div style="font-size: 0.68rem; color: #cbd5e1;">Batch Workload</div>
                        </div>

                        <!-- 2. Completed (Good) Qty Distribution (Separate CNC & VMC) -->
                        <div style="background: rgba(255, 255, 255, 0.08); backdrop-filter: blur(8px); border: 1px solid rgba(255, 255, 255, 0.12); border-radius: 10px; padding: 0.65rem 0.85rem; display: flex; flex-direction: column; justify-content: space-between;">
                            <div style="font-size: 0.67rem; font-weight: 700; color: #a5b4fc; text-transform: uppercase; letter-spacing: 0.05em; display:flex; justify-content:space-between; align-items:center; margin-bottom: 5px;">
                                <span>Completed (Good) Qty</span>
                                <span style="font-size:0.6rem; color:#6ee7b7; background:rgba(16, 185, 129, 0.2); padding:1px 6px; border-radius:10px; font-weight:600;">CNC &amp; VMC Qty</span>
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                                <!-- CNC Good Distribution -->
                                <div style="background: rgba(30, 58, 138, 0.35); border: 1px solid rgba(96, 165, 250, 0.3); border-radius: 7px; padding: 0.35rem 0.55rem;">
                                    <div style="display:flex; justify-content:space-between; align-items:center;">
                                        <span style="font-size: 0.62rem; color: #93c5fd; font-weight: 700; text-transform: uppercase;">CNC Good</span>
                                        <span id="summary_cnc_good_pct" style="font-size: 0.58rem; color: #67e8f9; font-weight: 700;">0.0%</span>
                                    </div>
                                    <div style="font-size: 1.15rem; font-weight: 800; color: #38bdf8; margin: 1px 0; line-height: 1.15;">
                                        <span id="summary_cnc_good_qty">0</span> <span style="font-size: 0.65rem; font-weight: 500; color: #93c5fd;">pcs</span>
                                    </div>
                                    <div style="font-size: 0.58rem; color: #cbd5e1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" id="summary_cnc_distribution" title="CNC Distribution">CNC 1–4: 0</div>
                                </div>

                                <!-- VMC Good Distribution -->
                                <div style="background: rgba(88, 28, 135, 0.35); border: 1px solid rgba(192, 132, 252, 0.3); border-radius: 7px; padding: 0.35rem 0.55rem;">
                                    <div style="display:flex; justify-content:space-between; align-items:center;">
                                        <span style="font-size: 0.62rem; color: #d8b4fe; font-weight: 700; text-transform: uppercase;">VMC Good</span>
                                        <span id="summary_vmc_good_pct" style="font-size: 0.58rem; color: #f0abfc; font-weight: 700;">0.0%</span>
                                    </div>
                                    <div style="font-size: 1.15rem; font-weight: 800; color: #e879f9; margin: 1px 0; line-height: 1.15;">
                                        <span id="summary_vmc_good_qty">0</span> <span style="font-size: 0.65rem; font-weight: 500; color: #e9d5ff;">pcs</span>
                                    </div>
                                    <div style="font-size: 0.58rem; color: #cbd5e1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" id="summary_vmc_distribution" title="VMC Distribution">VMC 1–3: 0</div>
                                </div>
                            </div>
                        </div>

                        <!-- 3. CNC Remaining % (Separate) -->
                        <div style="background: rgba(30, 58, 138, 0.25); backdrop-filter: blur(8px); border: 1px solid rgba(96, 165, 250, 0.25); border-radius: 10px; padding: 0.65rem 0.85rem;">
                            <div style="font-size: 0.67rem; font-weight: 700; color: #93c5fd; text-transform: uppercase; letter-spacing: 0.05em; display:flex; justify-content:space-between; align-items:center;">
                                <span>CNC Remaining %</span>
                                <span style="font-size:0.62rem; color:#bfdbfe; background:rgba(59,130,246,0.25); padding:1px 6px; border-radius:10px;">CNC</span>
                            </div>
                            <div style="font-size: 1.25rem; font-weight: 800; color: #38bdf8; margin: 2px 0 1px 0;">
                                <span id="summary_cnc_rem_pct">0.0%</span>
                            </div>
                            <div style="font-size: 0.68rem; color: #cbd5e1;"><span id="summary_cnc_rem_qty">0</span> pcs pending</div>
                        </div>

                        <!-- 4. VMC Remaining % (Separate) -->
                        <div style="background: rgba(88, 28, 135, 0.25); backdrop-filter: blur(8px); border: 1px solid rgba(192, 132, 252, 0.25); border-radius: 10px; padding: 0.65rem 0.85rem;">
                            <div style="font-size: 0.67rem; font-weight: 700; color: #d8b4fe; text-transform: uppercase; letter-spacing: 0.05em; display:flex; justify-content:space-between; align-items:center;">
                                <span>VMC Remaining %</span>
                                <span style="font-size:0.62rem; color:#e9d5ff; background:rgba(168,85,247,0.25); padding:1px 6px; border-radius:10px;">VMC</span>
                            </div>
                            <div style="font-size: 1.25rem; font-weight: 800; color: #e879f9; margin: 2px 0 1px 0;">
                                <span id="summary_vmc_rem_pct">0.0%</span>
                            </div>
                            <div style="font-size: 0.68rem; color: #cbd5e1;"><span id="summary_vmc_rem_qty">0</span> pcs pending</div>
                        </div>
                    </div>
                </div>
            `;

            schema.forEach(sec => {
                if (sec.isMachineSection) {
                    formHtml += `
                        <div class="modal-section-card" id="${sec.id}">
                            <div class="modal-section-header">
                                <span>${sec.title}</span>
                                <span style="font-size: 0.78rem; font-weight: 500; color: #6b7280;">Specify Good Qty & add defect reasons</span>
                            </div>
                            <div class="machine-cards-wrap">
                    `;

                    sec.machines.forEach(m => {
                        const prefix = m.prefix;
                        const goodQty = record[prefix + '_qty'] !== undefined && record[prefix + '_qty'] !== null ? record[prefix + '_qty'] : 0;
                        const rejectQty = record[prefix + '_reject'] !== undefined && record[prefix + '_reject'] !== null ? record[prefix + '_reject'] : 0;
                        const reasonVal = record[prefix + '_reason'] || '';
                        const inputQty = (goodQty + rejectQty);

                        formHtml += `
                            <div class="machine-op-card" id="machine_card_${prefix}" data-machine-prefix="${prefix}">
                                <div class="machine-op-header">
                                    <div style="display:flex; align-items:center; gap:0.5rem;">
                                        <span class="machine-badge">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                                            ${m.name}
                                        </span>
                                    </div>
                                    <div class="machine-metrics">
                                        <div class="machine-metric-box">
                                            <label>Product Input:</label>
                                            <input type="number" min="0" id="${prefix}_input_display" value="${inputQty}" oninput="handleMachineInputLive('${prefix}')" style="width: 80px;" title="Gross parts fed into machine (gold.docx)">
                                        </div>
                                        <div class="machine-metric-box">
                                            <label>Good Qty:</label>
                                            <input type="number" min="0" data-modal-field="${prefix}_qty" id="${prefix}_qty_display" value="${goodQty}" oninput="handleMachineGoodLive('${prefix}')" style="width: 80px;" title="Good Qty = Product Input - Rejection (gold.docx)">
                                        </div>
                                        <div class="machine-metric-box">
                                            <label>Total Rejects:</label>
                                            <input type="number" readonly class="reject-total-input" data-modal-field="${prefix}_reject" id="${prefix}_reject_display" value="${rejectQty}" style="width: 75px;">
                                        </div>
                                    </div>
                                </div>

                                <!-- Hidden field holding the serialized reason string -->
                                <input type="hidden" data-modal-field="${prefix}_reason" id="${prefix}_reason_input" value="${String(reasonVal).replace(/"/g, '&quot;')}">

                                <!-- Active Reasons Breakdown -->
                                <div class="machine-reasons-body">
                                    <div class="reasons-header-row">
                                        <span class="reasons-header-label">Defect Reasons Breakdown</span>
                                    </div>
                                    <div class="active-reasons-list" id="${prefix}_reasons_list"></div>
                                    <div class="no-reasons-placeholder" id="${prefix}_no_reasons">No reject reasons added. Click defect pills below to specify reasons & quantities:</div>

                                    <!-- Defect Pills Tray -->
                                    <div class="reasons-pill-tray">
                                        <span class="tray-label">+ Add Defect:</span>
                        `;

                        STANDARD_DEFECT_REASONS.forEach(rName => {
                            const safeName = rName.replace(/[^a-zA-Z0-9]/g, '_');
                            formHtml += `
                                        <button type="button" class="btn-reason-pill" id="tray_btn_${prefix}_${safeName}" onclick="addMachineReason('${prefix}', '${rName}')">
                                            + ${rName}
                                        </button>
                            `;
                        });

                        formHtml += `
                                    </div>
                                </div>
                            </div>
                        `;
                    });

                    const remVal = record[sec.remainingKey] !== undefined && record[sec.remainingKey] !== null ? record[sec.remainingKey] : 0;
                    formHtml += `
                            </div>
                            <!-- Summary Banner -->
                            <div class="machine-summary-banner">
                                <div>
                                    <strong>Total ${sec.summaryPrefix.toUpperCase()} Good:</strong> <span id="${sec.summaryPrefix}_good_sum">0</span> pcs
                                    <span style="margin: 0 10px; color: #cbd5e1;">|</span>
                                    <strong>Total ${sec.summaryPrefix.toUpperCase()} Rejects:</strong> <span id="${sec.summaryPrefix}_reject_sum">0</span> pcs
                                </div>
                                <div class="rem-stat" style="display: flex; align-items: center; gap: 8px;">
                                    <label>${sec.remainingLabel}:</label>
                                    <input type="number" readonly data-modal-field="${sec.remainingKey}" id="${sec.remainingKey}_display" value="${remVal}" style="width: 80px;">
                                    <span id="${sec.summaryPrefix}_rem_pct_badge" style="background:#dbeafe; color:#1e40af; padding:4px 10px; border-radius:12px; font-weight:700; font-size:0.82rem; border:1px solid #bfdbfe;" title="Remaining % of Total Batch Qty (gold.docx)">0.0%</span>
                                </div>
                            </div>
                        </div>
                    `;
                } else {
                    formHtml += `
                        <div class="modal-section-card" id="${sec.id}">
                            <div class="modal-section-header">${sec.title}</div>
                            <div class="modal-section-grid">
                    `;

                    sec.fields.forEach(f => {
                        const val = record[f.key] !== undefined && record[f.key] !== null ? record[f.key] : '';
                        const showAttr = f.showForModule ? `data-show-for-module="${f.showForModule}"` : '';
                        const isCycleTimeField = ['bandshaw_time', 'cnc1_time', 'cnc2_time', 'cnc3_time', 'cnc4_time', 'vmc1_time', 'vmc2_time', 'vmc3_time', 'vmc4_time'].includes(f.key);
                        
                        formHtml += `<div class="modal-field-group" data-field-key="${f.key}" ${showAttr}>`;
                        formHtml += `<label>${f.label}</label>`;

                        if (f.type === 'select') {
                            formHtml += `<select data-modal-field="${f.key}" onchange="${f.key === 'module' ? 'updateModuleVisibility(this.value)' : ''}">`;
                            f.options.forEach(opt => {
                                const isSel = String(val).toLowerCase() === opt.toLowerCase() ? 'selected' : '';
                                formHtml += `<option value="${opt}" ${isSel}>${opt.replace(/_/g, ' ').toUpperCase()}</option>`;
                            });
                            formHtml += `</select>`;
                        } else {
                            const stepAttr = f.step ? `step="${f.step}"` : '';
                            const readAttr = f.readonly ? 'readonly' : '';
                            let onInputAttr = '';
                            if (f.key === 'input_weight' || f.key === 'finish_weight') {
                                onInputAttr = 'oninput="recalcScraperLive()"';
                            } else if (isCycleTimeField) {
                                onInputAttr = `oninput="recalcCapacityLive('${f.key}')"`;
                            } else if (f.oninput) {
                                onInputAttr = `oninput="${f.oninput}"`;
                            }
                            formHtml += `<input type="${f.type}" ${stepAttr} ${readAttr} ${onInputAttr} data-modal-field="${f.key}" value="${String(val).replace(/"/g, '&quot;')}">`;
                        }

                        if (f.help) {
                            formHtml += `<small>${f.help}</small>`;
                        }
                        if (isCycleTimeField) {
                            formHtml += `<div class="capacity-hint-badge" id="cap_hint_${f.key}" style="margin-top: 6px; font-size: 0.76rem; font-weight: 600; color: #4338ca; background: #eef2ff; border: 1px solid #c7d2fe; padding: 4px 8px; border-radius: 6px; display: inline-flex; align-items: center; gap: 4px;">⚡ Shift Capacity: <span>—</span></div>`;
                        }
                        formHtml += `</div>`;
                    });

                    formHtml += `
                            </div>
                        </div>
                    `;
                }
            });

            formContainer.innerHTML = formHtml;

            if (tableName === 'erp_item_input') {
                updateModuleVisibility(record.module || 'forging');
                recalcAllCapacitiesLive();
            } else if (tableName === 'state_wise_status') {
                const allPrefixes = ['cnc1', 'cnc2', 'cnc3', 'cnc4', 'vmc1', 'vmc2', 'vmc3'];
                allPrefixes.forEach(prefix => {
                    const rawReasonStr = record[prefix + '_reason'] || '';
                    const rejCount = parseInt(record[prefix + '_reject'], 10) || 0;
                    const parsed = parseReasonString(rawReasonStr);

                    if (parsed.length > 0) {
                        parsed.forEach(pItem => {
                            addMachineReason(prefix, pItem.reason, pItem.qty, false);
                        });
                    } else if (rejCount > 0) {
                        // Reject count exists but no classified reasons recorded
                        addMachineReason(prefix, 'Others', rejCount, false);
                    }
                    syncMachineReasons(prefix);
                });
                updateLiveProductionTotals();
            }

            updateModalOverviewBox();

            const searchInput = document.getElementById('modalFieldFilterInput');
            if (searchInput) searchInput.value = '';

            const saveBtn = document.getElementById('modalSaveBtn');
            saveBtn.disabled = false;
            saveBtn.innerHTML = '<span>Save Changes</span>';

            const modal = document.getElementById('erpEditModal');
            if (modal) {
                modal.classList.add('show');
                modal.style.setProperty('display', 'flex', 'important');
                modal.style.setProperty('opacity', '1', 'important');
                modal.style.setProperty('pointer-events', 'auto', 'important');
            }

            setTimeout(() => {
                const firstInput = formContainer.querySelector('input:not([readonly]), select');
                if (firstInput) firstInput.focus();
            }, 60);
        }

        function updateModuleVisibility(currentModule) {
            const modGroups = document.querySelectorAll('#modalFormContainer [data-show-for-module]');
            modGroups.forEach(grp => {
                const targetMod = grp.getAttribute('data-show-for-module');
                if (targetMod === currentModule) {
                    grp.style.display = '';
                } else {
                    grp.style.display = 'none';
                }
            });
        }

        function recalcScraperLive() {
            const inInput = document.querySelector('[data-modal-field="input_weight"]');
            const finInput = document.querySelector('[data-modal-field="finish_weight"]');
            const scraperInput = document.querySelector('[data-modal-field="scraper_pc"]');
            if (inInput && finInput && scraperInput) {
                const inVal = parseFloat(inInput.value) || 0;
                const finVal = parseFloat(finInput.value) || 0;
                scraperInput.value = (inVal - finVal).toFixed(4);
            }
        }

        // gold.docx Formula: Daily Shift = 36000s (10h), Shift Capacity = 36000 / Cycle Time
        function recalcCapacityLive(fieldKey) {
            const inp = document.querySelector(`[data-modal-field="${fieldKey}"]`);
            const badge = document.getElementById(`cap_hint_${fieldKey}`);
            if (!inp || !badge) return;
            const span = badge.querySelector('span');
            const sec = parseFloat(inp.value) || 0;
            if (sec > 0) {
                const cap = 36000 / sec;
                const capFormatted = (cap % 1 === 0 ? cap : cap.toFixed(1)).toLocaleString();
                if (span) span.innerHTML = `<strong style="color: #1e1b4b;">${capFormatted} pcs / shift</strong> <span style="font-weight: normal; color: #6366f1;">(36,000s / ${sec}s)</span>`;
            } else {
                if (span) span.innerHTML = `<span style="font-weight: normal; color: #9ca3af;">— (enter sec)</span>`;
            }
            updateModalOverviewBox();
        }

        function recalcAllCapacitiesLive() {
            const keys = ['bandshaw_time', 'cnc1_time', 'cnc2_time', 'cnc3_time', 'cnc4_time', 'vmc1_time', 'vmc2_time', 'vmc3_time', 'vmc4_time'];
            keys.forEach(k => recalcCapacityLive(k));
            updateModalOverviewBox();
        }

        // Dedicated Top Display Box Calculator (gold.docx formulas: CNC, VMC, Combined, and Production Progress)
        function updateModalOverviewBox() {
            const box = document.getElementById('modalPartSummaryBox');
            if (!box) return;

            const record = (window.erpRecordsData && window.erpRecordsData[currentEditId]) || {};
            const isStateWise = (currentEditTable === 'state_wise_status');

            const cncKeys = ['cnc1_time', 'cnc2_time', 'cnc3_time', 'cnc4_time'];
            const vmcKeys = ['vmc1_time', 'vmc2_time', 'vmc3_time', 'vmc4_time'];

            let cncCycleSec = 0;
            let vmcCycleSec = 0;
            let bandshawSec = 0;
            let maxOpSec = 0;
            let bottleneckName = '';

            const getSec = (k) => {
                if (!isStateWise) {
                    const inp = document.querySelector(`[data-modal-field="${k}"]`);
                    return parseFloat(inp ? inp.value : (record[k] || 0)) || 0;
                } else {
                    const master = (window.itemMasterTimes && (window.itemMasterTimes[record.item] || window.itemMasterTimes[record.jc_no])) || {};
                    return parseFloat(master[k] || 0) || 0;
                }
            };

            cncKeys.forEach(k => {
                const s = getSec(k);
                if (s > 0) {
                    cncCycleSec += s;
                    if (s > maxOpSec) {
                        maxOpSec = s;
                        bottleneckName = k.replace('_time', '').toUpperCase();
                    }
                }
            });

            vmcKeys.forEach(k => {
                const s = getSec(k);
                if (s > 0) {
                    vmcCycleSec += s;
                    if (s > maxOpSec) {
                        maxOpSec = s;
                        bottleneckName = k.replace('_time', '').toUpperCase();
                    }
                }
            });

            bandshawSec = getSec('bandshaw_time');
            if (bandshawSec > maxOpSec) {
                maxOpSec = bandshawSec;
                bottleneckName = 'BANDSHAW';
            }

            const totalCycleSec = bandshawSec + cncCycleSec + vmcCycleSec;

            // 1. CNC Operations Metrics
            const cncTimeEl = document.getElementById('summary_cnc_cycle_time');
            if (cncTimeEl) cncTimeEl.textContent = cncCycleSec > 0 ? cncCycleSec.toLocaleString() : '0';

            const cncMinsEl = document.getElementById('summary_cnc_time_mins');
            if (cncMinsEl) cncMinsEl.textContent = cncCycleSec > 0 ? (cncCycleSec / 60).toFixed(1) + ' min' : '0.0 min';

            const cncCapEl = document.getElementById('summary_cnc_capacity');
            if (cncCapEl) {
                if (cncCycleSec > 0) {
                    const cap = 36000 / cncCycleSec;
                    cncCapEl.textContent = (cap % 1 === 0 ? cap : cap.toFixed(1)).toLocaleString();
                } else {
                    cncCapEl.textContent = '—';
                }
            }

            // 2. VMC Operations Metrics
            const vmcTimeEl = document.getElementById('summary_vmc_cycle_time');
            if (vmcTimeEl) vmcTimeEl.textContent = vmcCycleSec > 0 ? vmcCycleSec.toLocaleString() : '0';

            const vmcMinsEl = document.getElementById('summary_vmc_time_mins');
            if (vmcMinsEl) vmcMinsEl.textContent = vmcCycleSec > 0 ? (vmcCycleSec / 60).toFixed(1) + ' min' : '0.0 min';

            const vmcCapEl = document.getElementById('summary_vmc_capacity');
            if (vmcCapEl) {
                if (vmcCycleSec > 0) {
                    const cap = 36000 / vmcCycleSec;
                    vmcCapEl.textContent = (cap % 1 === 0 ? cap : cap.toFixed(1)).toLocaleString();
                } else {
                    vmcCapEl.textContent = '—';
                }
            }

            // 3. Total Combined Metrics
            const timeEl = document.getElementById('summary_total_cycle_time');
            if (timeEl) timeEl.textContent = totalCycleSec > 0 ? totalCycleSec.toLocaleString() : '0';

            const minsEl = document.getElementById('summary_total_time_mins');
            if (minsEl) minsEl.textContent = totalCycleSec > 0 ? (totalCycleSec / 60).toFixed(1) + ' min total' : '0.0 min total';

            const capEl = document.getElementById('summary_total_capacity');
            if (capEl) {
                if (totalCycleSec > 0) {
                    const totalCap = 36000 / totalCycleSec;
                    capEl.textContent = (totalCap % 1 === 0 ? totalCap : totalCap.toFixed(1)).toLocaleString();
                } else {
                    capEl.textContent = '—';
                }
            }

            // Bottleneck
            const bNeckEl = document.getElementById('summary_bottleneck_cap');
            if (bNeckEl) {
                if (maxOpSec > 0) {
                    const bCap = 36000 / maxOpSec;
                    bNeckEl.textContent = `${(bCap % 1 === 0 ? bCap : bCap.toFixed(1)).toLocaleString()} pcs/shift (${bottleneckName}: ${maxOpSec}s)`;
                } else {
                    bNeckEl.textContent = '—';
                }
            }

            // 4. Production Quantities: Batch Qty, Completed Good, Remaining Qty, Remaining %
            let totalBatch = 0;
            let totalGood = 0;
            let totalRem = 0;
            let cncGood = 0;
            let vmcGood = 0;
            let cncRemQty = 0;
            let vmcRemQty = 0;
            let cncStages = { cnc1: 0, cnc2: 0, cnc3: 0, cnc4: 0 };
            let vmcStages = { vmc1: 0, vmc2: 0, vmc3: 0 };

            if (isStateWise) {
                const batchInp = document.querySelector('[data-modal-field="batch_qty"]');
                totalBatch = parseInt(batchInp ? batchInp.value : (record.batch_qty || 0), 10) || 0;

                ['cnc1', 'cnc2', 'cnc3', 'cnc4'].forEach(p => {
                    const gInp = document.querySelector(`[data-modal-field="${p}_qty"]`);
                    const val = gInp ? (parseInt(gInp.value, 10) || 0) : (parseInt(record[p + '_qty'] || 0, 10) || 0);
                    cncStages[p] = val;
                    cncGood += val;
                });
                ['vmc1', 'vmc2', 'vmc3'].forEach(p => {
                    const gInp = document.querySelector(`[data-modal-field="${p}_qty"]`);
                    const val = gInp ? (parseInt(gInp.value, 10) || 0) : (parseInt(record[p + '_qty'] || 0, 10) || 0);
                    vmcStages[p] = val;
                    vmcGood += val;
                });

                totalGood = cncGood + vmcGood;
                totalRem = Math.max(0, totalBatch - totalGood);
                cncRemQty = Math.max(0, totalBatch - cncGood);
                vmcRemQty = Math.max(0, totalBatch - vmcGood);
            } else {
                const pName = (record.item_name || '').trim();
                const pPart = (record.item_part_no || '').trim();
                const summaries = window.itemProductionSummaries || {};
                const pData = summaries[pName] || summaries[pPart] || null;

                if (pData) {
                    totalBatch = parseInt(pData.total_batch_qty, 10) || 0;
                    totalGood = parseInt(pData.total_completed_good, 10) || 0;
                    cncGood = parseInt(pData.cnc_good, 10) || 0;
                    vmcGood = parseInt(pData.vmc_good, 10) || 0;
                    totalRem = parseInt(pData.total_remaining_qty, 10) || Math.max(0, totalBatch - totalGood);
                    cncRemQty = parseInt(pData.cnc_rem, 10) || Math.max(0, totalBatch - cncGood);
                    vmcRemQty = parseInt(pData.vmc_rem, 10) || Math.max(0, totalBatch - vmcGood);
                    cncStages = {
                        cnc1: parseInt(pData.cnc1_good || 0, 10),
                        cnc2: parseInt(pData.cnc2_good || 0, 10),
                        cnc3: parseInt(pData.cnc3_good || 0, 10),
                        cnc4: parseInt(pData.cnc4_good || 0, 10)
                    };
                    vmcStages = {
                        vmc1: parseInt(pData.vmc1_good || 0, 10),
                        vmc2: parseInt(pData.vmc2_good || 0, 10),
                        vmc3: parseInt(pData.vmc3_good || 0, 10)
                    };
                }
            }

            const remPct = totalBatch > 0 ? ((totalRem / totalBatch) * 100).toFixed(1) : '0.0';
            const cncRemPct = totalBatch > 0 ? ((cncRemQty / totalBatch) * 100).toFixed(1) : '0.0';
            const vmcRemPct = totalBatch > 0 ? ((vmcRemQty / totalBatch) * 100).toFixed(1) : '0.0';
            const cncGoodPct = totalBatch > 0 ? ((cncGood / totalBatch) * 100).toFixed(1) : '0.0';
            const vmcGoodPct = totalBatch > 0 ? ((vmcGood / totalBatch) * 100).toFixed(1) : '0.0';

            // Inside Operation Cards Status Lines
            const cncCardGood = document.getElementById('summary_cnc_card_good_qty');
            if (cncCardGood) cncCardGood.textContent = cncGood.toLocaleString();
            const cncCardQty = document.getElementById('summary_cnc_card_rem_qty');
            if (cncCardQty) cncCardQty.textContent = cncRemQty.toLocaleString();
            const cncCardPct = document.getElementById('summary_cnc_card_rem_pct');
            if (cncCardPct) cncCardPct.textContent = cncRemPct + '%';

            const vmcCardGood = document.getElementById('summary_vmc_card_good_qty');
            if (vmcCardGood) vmcCardGood.textContent = vmcGood.toLocaleString();
            const vmcCardQty = document.getElementById('summary_vmc_card_rem_qty');
            if (vmcCardQty) vmcCardQty.textContent = vmcRemQty.toLocaleString();
            const vmcCardPct = document.getElementById('summary_vmc_card_rem_pct');
            if (vmcCardPct) vmcCardPct.textContent = vmcRemPct + '%';

            const totalCardQty = document.getElementById('summary_total_card_rem_qty');
            if (totalCardQty) totalCardQty.textContent = totalRem.toLocaleString();
            const totalCardPct = document.getElementById('summary_total_card_rem_pct');
            if (totalCardPct) totalCardPct.textContent = remPct + '%';

            // Row 2 KPI Cards
            const batchEl = document.getElementById('summary_batch_qty');
            if (batchEl) batchEl.textContent = totalBatch > 0 ? totalBatch.toLocaleString() : '0';

            // Separate CNC & VMC Good Quantity Distribution
            const cncGoodEl = document.getElementById('summary_cnc_good_qty');
            if (cncGoodEl) cncGoodEl.textContent = cncGood.toLocaleString();
            const cncGoodPctEl = document.getElementById('summary_cnc_good_pct');
            if (cncGoodPctEl) cncGoodPctEl.textContent = cncGoodPct + '%';

            const vmcGoodEl = document.getElementById('summary_vmc_good_qty');
            if (vmcGoodEl) vmcGoodEl.textContent = vmcGood.toLocaleString();
            const vmcGoodPctEl = document.getElementById('summary_vmc_good_pct');
            if (vmcGoodPctEl) vmcGoodPctEl.textContent = vmcGoodPct + '%';

            // Distribution Breakdown Text
            const cncActiveStages = [];
            ['cnc1', 'cnc2', 'cnc3', 'cnc4'].forEach((k, idx) => {
                if (cncStages[k] > 0) cncActiveStages.push(`C${idx + 1}: ${cncStages[k].toLocaleString()}`);
            });
            const cncDistEl = document.getElementById('summary_cnc_distribution');
            if (cncDistEl) {
                const text = cncActiveStages.length > 0 ? cncActiveStages.join(' • ') : (cncGood > 0 ? `Good: ${cncGood.toLocaleString()}` : 'CNC 1–4: 0');
                cncDistEl.textContent = text;
                cncDistEl.title = text;
            }

            const vmcActiveStages = [];
            ['vmc1', 'vmc2', 'vmc3'].forEach((k, idx) => {
                if (vmcStages[k] > 0) vmcActiveStages.push(`V${idx + 1}: ${vmcStages[k].toLocaleString()}`);
            });
            const vmcDistEl = document.getElementById('summary_vmc_distribution');
            if (vmcDistEl) {
                const text = vmcActiveStages.length > 0 ? vmcActiveStages.join(' • ') : (vmcGood > 0 ? `Good: ${vmcGood.toLocaleString()}` : 'VMC 1–3: 0');
                vmcDistEl.textContent = text;
                vmcDistEl.title = text;
            }

            const goodEl = document.getElementById('summary_good_qty');
            if (goodEl) goodEl.textContent = totalGood.toLocaleString();

            const breakdownEl = document.getElementById('summary_good_breakdown');
            if (breakdownEl) {
                if (cncGood > 0 || vmcGood > 0) {
                    breakdownEl.textContent = `(CNC: ${cncGood.toLocaleString()} | VMC: ${vmcGood.toLocaleString()})`;
                } else {
                    breakdownEl.textContent = '';
                }
            }

            // Separate CNC Remaining Card
            const cncRemPctEl = document.getElementById('summary_cnc_rem_pct');
            if (cncRemPctEl) {
                cncRemPctEl.textContent = cncRemPct + '%';
                cncRemPctEl.style.color = (cncRemQty === 0 && totalBatch > 0) ? '#34d399' : '#38bdf8';
            }
            const cncRemQtyEl = document.getElementById('summary_cnc_rem_qty');
            if (cncRemQtyEl) cncRemQtyEl.textContent = cncRemQty.toLocaleString();

            // Separate VMC Remaining Card
            const vmcRemPctEl = document.getElementById('summary_vmc_rem_pct');
            if (vmcRemPctEl) {
                vmcRemPctEl.textContent = vmcRemPct + '%';
                vmcRemPctEl.style.color = (vmcRemQty === 0 && totalBatch > 0) ? '#34d399' : '#e879f9';
            }
            const vmcRemQtyEl = document.getElementById('summary_vmc_rem_qty');
            if (vmcRemQtyEl) vmcRemQtyEl.textContent = vmcRemQty.toLocaleString();

            // Total Remaining Card
            const remEl = document.getElementById('summary_rem_qty');
            if (remEl) remEl.textContent = totalRem.toLocaleString();

            const pctEl = document.getElementById('summary_rem_pct');
            if (pctEl) {
                pctEl.textContent = remPct + '%';
                pctEl.style.color = (totalRem === 0 && totalBatch > 0) ? '#34d399' : '#c084fc';
            }
        }

        // gold.docx Formula: Good qty = product input - rejection
        function handleMachineInputLive(prefix) {
            const inputEl = document.getElementById(`${prefix}_input_display`);
            const goodEl = document.getElementById(`${prefix}_qty_display`) || document.querySelector(`[data-modal-field="${prefix}_qty"]`);
            const rejEl = document.getElementById(`${prefix}_reject_display`) || document.querySelector(`[data-modal-field="${prefix}_reject"]`);
            
            const pInput = parseInt(inputEl ? inputEl.value : 0, 10) || 0;
            const pRej = parseInt(rejEl ? rejEl.value : 0, 10) || 0;
            
            const goodQty = Math.max(0, pInput - pRej);
            if (goodEl) goodEl.value = goodQty;
            
            updateLiveProductionTotals();
        }

        function handleMachineGoodLive(prefix) {
            const inputEl = document.getElementById(`${prefix}_input_display`);
            const goodEl = document.getElementById(`${prefix}_qty_display`) || document.querySelector(`[data-modal-field="${prefix}_qty"]`);
            const rejEl = document.getElementById(`${prefix}_reject_display`) || document.querySelector(`[data-modal-field="${prefix}_reject"]`);
            
            const goodQty = parseInt(goodEl ? goodEl.value : 0, 10) || 0;
            const pRej = parseInt(rejEl ? rejEl.value : 0, 10) || 0;
            
            if (inputEl) inputEl.value = goodQty + pRej;
            
            updateLiveProductionTotals();
        }

        function parseReasonString(str) {
            if (!str || typeof str !== 'string') return [];
            const parts = str.split(',').map(s => s.trim()).filter(Boolean);
            const results = [];
            parts.forEach(part => {
                const m = part.match(/^(.*?)\s*\((\d+)\)$/);
                if (m) {
                    results.push({ reason: m[1].trim(), qty: parseInt(m[2], 10) || 0 });
                } else if (part.length > 0) {
                    results.push({ reason: part, qty: 1 });
                }
            });
            return results;
        }

        function addMachineReason(prefix, reasonName, initialQty = 1, shouldFocus = true) {
            const list = document.getElementById(prefix + '_reasons_list');
            if (!list) return;

            const safeName = reasonName.replace(/[^a-zA-Z0-9]/g, '_');
            const existing = list.querySelector(`.reason-row-chip[data-reason="${reasonName}"]`);
            if (existing) {
                const inp = existing.querySelector('.reason-qty-input');
                if (inp && shouldFocus) {
                    inp.focus();
                    inp.select();
                }
                return;
            }

            const chip = document.createElement('div');
            chip.className = 'reason-row-chip';
            chip.setAttribute('data-reason', reasonName);
            chip.id = `chip_${prefix}_${safeName}`;
            chip.innerHTML = `
                <span class="reason-tag">${reasonName}</span>
                <div class="reason-qty-wrap">
                    <input type="number" min="1" class="reason-qty-input" value="${initialQty}" oninput="syncMachineReasons('${prefix}')">
                    <span class="reason-unit">pcs</span>
                </div>
                <button type="button" class="reason-del-btn" title="Remove ${reasonName}" onclick="removeMachineReason('${prefix}', '${reasonName}')">&times;</button>
            `;

            list.appendChild(chip);

            const trayBtn = document.getElementById(`tray_btn_${prefix}_${safeName}`);
            if (trayBtn) {
                trayBtn.classList.add('tray-btn-active');
            }

            syncMachineReasons(prefix);

            if (shouldFocus) {
                const inp = chip.querySelector('.reason-qty-input');
                if (inp) {
                    inp.focus();
                    inp.select();
                }
            }
        }

        function removeMachineReason(prefix, reasonName) {
            const safeName = reasonName.replace(/[^a-zA-Z0-9]/g, '_');
            const chip = document.getElementById(`chip_${prefix}_${safeName}`) || 
                         document.querySelector(`#${prefix}_reasons_list .reason-row-chip[data-reason="${reasonName}"]`);
            if (chip) chip.remove();

            const trayBtn = document.getElementById(`tray_btn_${prefix}_${safeName}`);
            if (trayBtn) {
                trayBtn.classList.remove('tray-btn-active');
            }

            syncMachineReasons(prefix);
        }

        function syncMachineReasons(prefix) {
            const list = document.getElementById(prefix + '_reasons_list');
            const placeholder = document.getElementById(prefix + '_no_reasons');
            if (!list) return;

            const chips = list.querySelectorAll('.reason-row-chip');
            if (placeholder) {
                placeholder.style.display = chips.length === 0 ? 'block' : 'none';
            }

            const parts = [];
            let totalReject = 0;

            chips.forEach(chip => {
                const reason = chip.getAttribute('data-reason');
                const qtyInp = chip.querySelector('.reason-qty-input');
                let q = parseInt(qtyInp ? qtyInp.value : 0, 10);
                if (isNaN(q) || q < 0) q = 0;
                if (reason && q > 0) {
                    parts.push(`${reason} (${q})`);
                    totalReject += q;
                }
            });

            const reasonInp = document.querySelector(`[data-modal-field="${prefix}_reason"]`);
            if (reasonInp) {
                reasonInp.value = parts.join(', ');
            }

            const rejInp = document.querySelector(`[data-modal-field="${prefix}_reject"]`);
            if (rejInp) {
                rejInp.value = totalReject;
            }

            // Automatically recalculate Good Qty if Product Input is present (gold.docx)
            const inputEl = document.getElementById(`${prefix}_input_display`);
            const goodEl = document.getElementById(`${prefix}_qty_display`) || document.querySelector(`[data-modal-field="${prefix}_qty"]`);
            if (inputEl && inputEl.value !== '') {
                const pInput = parseInt(inputEl.value, 10) || 0;
                if (pInput > 0) {
                    const newGood = Math.max(0, pInput - totalReject);
                    if (goodEl) goodEl.value = newGood;
                }
            } else if (goodEl) {
                const currentGood = parseInt(goodEl.value, 10) || 0;
                if (inputEl) inputEl.value = currentGood + totalReject;
            }

            updateLiveProductionTotals();
        }

        function updateLiveProductionTotals() {
            const batchInp = document.querySelector('[data-modal-field="batch_qty"]');
            const batchQty = parseInt(batchInp ? batchInp.value : 0, 10) || 0;

            let cncGood = 0;
            let cncReject = 0;
            ['cnc1', 'cnc2', 'cnc3', 'cnc4'].forEach(p => {
                const gInp = document.querySelector(`[data-modal-field="${p}_qty"]`);
                const rInp = document.querySelector(`[data-modal-field="${p}_reject"]`);
                if (gInp) cncGood += parseInt(gInp.value, 10) || 0;
                if (rInp) cncReject += parseInt(rInp.value, 10) || 0;
            });

            let vmcGood = 0;
            let vmcReject = 0;
            ['vmc1', 'vmc2', 'vmc3'].forEach(p => {
                const gInp = document.querySelector(`[data-modal-field="${p}_qty"]`);
                const rInp = document.querySelector(`[data-modal-field="${p}_reject"]`);
                if (gInp) vmcGood += parseInt(gInp.value, 10) || 0;
                if (rInp) vmcReject += parseInt(rInp.value, 10) || 0;
            });

            const cncGoodEl = document.getElementById('cnc_good_sum');
            if (cncGoodEl) cncGoodEl.textContent = cncGood.toLocaleString();
            const cncRejEl = document.getElementById('cnc_reject_sum');
            if (cncRejEl) cncRejEl.textContent = cncReject.toLocaleString();

            const vmcGoodEl = document.getElementById('vmc_good_sum');
            if (vmcGoodEl) vmcGoodEl.textContent = vmcGood.toLocaleString();
            const vmcRejEl = document.getElementById('vmc_reject_sum');
            if (vmcRejEl) vmcRejEl.textContent = vmcReject.toLocaleString();

            // gold.docx Formulas:
            // CNC Remaining qty = total qty (batch) - CNC good qty
            // VMC Remaining qty = total qty (batch) - VMC good qty
            // Total Remaining qty = total qty (batch) - total good qty
            const totalGood = cncGood + vmcGood;
            const remQty = Math.max(0, batchQty - totalGood);
            const cncRemQty = Math.max(0, batchQty - cncGood);
            const vmcRemQty = Math.max(0, batchQty - vmcGood);

            const remPct = batchQty > 0 ? ((remQty / batchQty) * 100).toFixed(1) : '0.0';
            const cncRemPct = batchQty > 0 ? ((cncRemQty / batchQty) * 100).toFixed(1) : '0.0';
            const vmcRemPct = batchQty > 0 ? ((vmcRemQty / batchQty) * 100).toFixed(1) : '0.0';

            const cncRemInp = document.querySelector('[data-modal-field="cnc_remaining_qty"]');
            if (cncRemInp) cncRemInp.value = cncRemQty;

            const vmcRemInp = document.querySelector('[data-modal-field="vmc_remaining_qty"]');
            if (vmcRemInp) vmcRemInp.value = vmcRemQty;

            const cncPctEl = document.getElementById('cnc_rem_pct_badge');
            if (cncPctEl) {
                cncPctEl.textContent = `${cncRemPct}%`;
                cncPctEl.style.background = cncRemQty === 0 ? '#dcfce7' : '#dbeafe';
                cncPctEl.style.color = cncRemQty === 0 ? '#166534' : '#1e40af';
                cncPctEl.title = `CNC Remaining: ${cncRemQty} pcs (${cncRemPct}% of ${batchQty} batch)`;
            }
            const vmcPctEl = document.getElementById('vmc_rem_pct_badge');
            if (vmcPctEl) {
                vmcPctEl.textContent = `${vmcRemPct}%`;
                vmcPctEl.style.background = vmcRemQty === 0 ? '#dcfce7' : '#f3e8ff';
                vmcPctEl.style.color = vmcRemQty === 0 ? '#166534' : '#6b21a8';
                vmcPctEl.title = `VMC Remaining: ${vmcRemQty} pcs (${vmcRemPct}% of ${batchQty} batch)`;
            }

            updateModalOverviewBox();
        }

        function switchModalSection(secId, btn) {
            if (btn) {
                document.querySelectorAll('.modal-nav-pill').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
            }

            const searchInput = document.getElementById('modalFieldFilterInput');
            if (searchInput) searchInput.value = '';

            const cards = document.querySelectorAll('.modal-section-card');
            cards.forEach(card => {
                card.querySelectorAll('.modal-field-group').forEach(grp => {
                    const showMod = grp.getAttribute('data-show-for-module');
                    const modSelect = document.querySelector('[data-modal-field="module"]');
                    if (showMod && modSelect && showMod !== modSelect.value) {
                        grp.style.display = 'none';
                    } else {
                        grp.style.display = '';
                    }
                    const inp = grp.querySelector('input, select');
                    if (inp) inp.classList.remove('field-highlight');
                });
                card.querySelectorAll('.machine-op-card').forEach(mCard => {
                    mCard.style.display = '';
                });

                if (secId === 'all' || card.id === secId) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        function filterModalFields(query) {
            query = (query || '').trim().toLowerCase();
            const cards = document.querySelectorAll('.modal-section-card');
            const modSelect = document.querySelector('[data-modal-field="module"]');
            const curModule = modSelect ? modSelect.value : '';

            cards.forEach(card => {
                let cardHasMatch = false;

                const groups = card.querySelectorAll('.modal-field-group');
                groups.forEach(grp => {
                    const showMod = grp.getAttribute('data-show-for-module');
                    if (showMod && curModule && showMod !== curModule) {
                        grp.style.display = 'none';
                        return;
                    }

                    const labelText = (grp.querySelector('label')?.textContent || '').toLowerCase();
                    const key = (grp.getAttribute('data-field-key') || '').toLowerCase();
                    const input = grp.querySelector('input, select');

                    if (!query) {
                        grp.style.display = '';
                        if (input) input.classList.remove('field-highlight');
                        cardHasMatch = true;
                    } else if (labelText.includes(query) || key.includes(query)) {
                        grp.style.display = '';
                        if (input) input.classList.add('field-highlight');
                        cardHasMatch = true;
                    } else {
                        grp.style.display = 'none';
                        if (input) input.classList.remove('field-highlight');
                    }
                });

                const machineCards = card.querySelectorAll('.machine-op-card');
                machineCards.forEach(mCard => {
                    if (!query) {
                        mCard.style.display = '';
                        cardHasMatch = true;
                    } else {
                        const mText = (mCard.textContent || '').toLowerCase();
                        const mPrefix = (mCard.getAttribute('data-machine-prefix') || '').toLowerCase();
                        if (mText.includes(query) || mPrefix.includes(query)) {
                            mCard.style.display = '';
                            cardHasMatch = true;
                        } else {
                            mCard.style.display = 'none';
                        }
                    }
                });

                if (cardHasMatch) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        function closeEditModal() {
            const modal = document.getElementById('erpEditModal');
            if (modal) {
                modal.classList.remove('show');
                modal.style.setProperty('display', 'none', 'important');
                modal.style.setProperty('opacity', '0', 'important');
                modal.style.setProperty('pointer-events', 'none', 'important');
            }
            currentEditId = null;
            currentEditTable = null;
        }

        async function saveModalEdit() {
            if (!currentEditId || !currentEditTable) return;

            const saveBtn = document.getElementById('modalSaveBtn');
            const origHtml = saveBtn.innerHTML;
            saveBtn.disabled = true;
            saveBtn.innerHTML = `
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="animation: spin 1s linear infinite;"><path d="M21 12a9 9 0 1 1-6.219-8.56"></path></svg>
                <span>Saving...</span>
            `;

            const allowReadonly = [
                'scraper_pc',
                'cnc1_reject', 'cnc2_reject', 'cnc3_reject', 'cnc4_reject',
                'vmc1_reject', 'vmc2_reject', 'vmc3_reject',
                'cnc_remaining_qty', 'vmc_remaining_qty'
            ];

            const fields = {};
            const inputs = document.querySelectorAll('#modalFormContainer [data-modal-field]');
            inputs.forEach(inp => {
                const key = inp.getAttribute('data-modal-field');
                if (inp.hasAttribute('readonly') && !allowReadonly.includes(key)) return;

                let val = inp.value;
                if (inp.type === 'number') {
                    val = val.trim() === '' ? null : Number(val);
                } else {
                    val = val.trim();
                }
                fields[key] = val;
            });

            try {
                const response = await fetch('api/update_record.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        id: currentEditId,
                        table: currentEditTable,
                        fields: fields
                    })
                });

                const result = await response.json();

                if (result.success) {
                    if (window.erpRecordsData && window.erpRecordsData[currentEditId]) {
                        Object.assign(window.erpRecordsData[currentEditId], fields);
                        if (result.calculated) {
                            Object.assign(window.erpRecordsData[currentEditId], result.calculated);
                        }
                    }

                    const tr = document.getElementById('tr-record-' + currentEditId) || document.querySelector(`tr[data-record-id="${currentEditId}"]`);
                    if (tr) {
                        const mergedData = Object.assign({}, fields, result.calculated || {});
                        tr.querySelectorAll('td[data-field]').forEach(td => {
                            const fKey = td.getAttribute('data-field');
                            if (mergedData[fKey] !== undefined) {
                                const newVal = mergedData[fKey];
                                td.setAttribute('data-original', newVal === null ? '' : newVal);

                                if (fKey.includes('_reason') && newVal) {
                                    const reasons = String(newVal).split(',');
                                    td.innerHTML = reasons.map(r => {
                                        const trimR = r.trim();
                                        return trimR ? `<span style="background: #fee2e2; color: #991b1b; padding: 2px 8px; border-radius: 12px; margin: 2px 2px 2px 0; font-size: 12px; display: inline-block; border: 1px solid #fca5a5;">${trimR}</span>` : '';
                                    }).join('');
                                } else {
                                    td.textContent = newVal === null ? '' : newVal;
                                }
                            }
                        });

                        tr.classList.remove('row-updated');
                        void tr.offsetWidth;
                        tr.classList.add('row-updated');
                    }

                    showToast('Record #' + currentEditId + ' updated successfully!', 'success');
                    closeEditModal();
                } else {
                    showToast('Failed to save: ' + (result.message || 'Unknown error'), 'error');
                    saveBtn.disabled = false;
                    saveBtn.innerHTML = origHtml;
                }
            } catch (err) {
                console.error('Save error:', err);
                showToast('Network error while saving. Please try again.', 'error');
                saveBtn.disabled = false;
                saveBtn.innerHTML = origHtml;
            }
        }

        function showToast(message, type = 'success') {
            let toast = document.getElementById('erpToast');
            if (!toast) {
                toast = document.createElement('div');
                toast.id = 'erpToast';
                toast.style.cssText = `
                    position: fixed;
                    bottom: 24px;
                    right: 24px;
                    padding: 12px 20px;
                    border-radius: 10px;
                    font-size: 0.875rem;
                    font-weight: 600;
                    color: #ffffff;
                    box-shadow: 0 10px 25px -5px rgba(0,0,0,0.25);
                    z-index: 100000;
                    display: flex;
                    align-items: center;
                    gap: 10px;
                    transform: translateY(30px);
                    opacity: 0;
                    transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
                `;
                document.body.appendChild(toast);
            }
            toast.style.background = type === 'success' ? 'linear-gradient(135deg, #10b981, #059669)' : 'linear-gradient(135deg, #ef4444, #dc2626)';
            toast.innerHTML = (type === 'success' ? '✓ ' : '✕ ') + message;
            toast.style.transform = 'translateY(0)';
            toast.style.opacity = '1';
            setTimeout(() => {
                toast.style.transform = 'translateY(30px)';
                toast.style.opacity = '0';
            }, 3200);
        }

        // Global Keyboard Shortcuts
        document.addEventListener('keydown', (e) => {
            const modal = document.getElementById('erpEditModal');
            if (!modal || !modal.classList.contains('show')) return;

            if (e.key === 'Escape') {
                closeEditModal();
            } else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
                e.preventDefault();
                saveModalEdit();
            }
        });

        // Initialize simple-datatables & Event listeners
        document.addEventListener('DOMContentLoaded', () => {
            const modal = document.getElementById('erpEditModal');
            if (modal) {
                modal.addEventListener('click', (e) => {
                    if (e.target === modal) closeEditModal();
                });
            }

            const dataTables = document.querySelectorAll('.datatable');
            dataTables.forEach(table => {
                const dt = new simpleDatatables.DataTable(table, {
                    searchable: true,
                    fixedHeight: false,
                    perPage: 10,
                    perPageSelect: [10, 50, 100000],
                });

                const refreshFilter = () => {
                    if (window.currentColFilter && window.currentColFilter !== 'all') {
                        setTimeout(() => applyColumnFilter(null, window.currentColFilter), 25);
                    }
                };

                dt.on('datatable.page', refreshFilter);
                dt.on('datatable.sort', refreshFilter);
                dt.on('datatable.search', refreshFilter);
                dt.on('datatable.perpage', refreshFilter);
                
                // Rename 100000 to "All data" in the dropdown
                setTimeout(() => {
                    const wrapper = table.closest('.dataTable-wrapper');
                    if (wrapper) {
                        const select = wrapper.querySelector('.dataTable-selector');
                        if (select) {
                            for (let i = 0; i < select.options.length; i++) {
                                if (select.options[i].value === '100000') {
                                    select.options[i].text = 'All data';
                                }
                            }
                        }
                    }
                }, 50);
            });

            // Update selected count
            document.addEventListener('change', (e) => {
                if (e.target.type === 'checkbox') {
                    setTimeout(() => {
                        const count = document.querySelectorAll('input[name="delete_ids[]"]:checked').length;
                        const countEl = document.getElementById('selectedCount');
                        if (countEl) countEl.textContent = count;
                    }, 10);
                }
            });
        });

        // Action Dropdown logic
        function toggleDropdown(btn, event) {
            event.stopPropagation();
            // Close all other dropdowns
            document.querySelectorAll('.action-dropdown-content.show').forEach(content => {
                if (content !== btn.nextElementSibling) {
                    content.classList.remove('show');
                    content.previousElementSibling.classList.remove('active');
                }
            });
            const content = btn.nextElementSibling;
            content.classList.toggle('show');
            btn.classList.toggle('active');
        }

        // Close dropdowns when clicking outside
        document.addEventListener('click', () => {
            document.querySelectorAll('.action-dropdown-content.show').forEach(content => {
                content.classList.remove('show');
                content.previousElementSibling.classList.remove('active');
            });
        });

        // Delete Single Record
        function deleteSingleRecord(id, checkboxClass) {
            document.querySelectorAll('.' + checkboxClass).forEach(cb => cb.checked = false);
            const cb = document.querySelector('input[value="' + id + '"].' + checkboxClass);
            if(cb) {
                cb.checked = true;
                document.getElementById('deleteForm').submit();
            }
        }

        // Inline Editing
        let activeEditRow = null;

        function enableInlineEdit(btn, tableName, id) {
            // Close dropdown
            const dropdown = btn.closest('.action-dropdown-content');
            if (dropdown) dropdown.classList.remove('show');

            const row = btn.closest('tr');
            if (!row) return;

            if (activeEditRow && activeEditRow !== row) {
                cancelInlineEdit(activeEditRow);
            }
            activeEditRow = row;

            row.classList.add('editing');
            const cells = row.querySelectorAll('td[data-field]');
            
            cells.forEach(cell => {
                const field = cell.getAttribute('data-field');
                const readOnlyFields = ['created_at', 'total_rate_pc'];
                if (readOnlyFields.includes(field)) return;

                const originalValue = cell.getAttribute('data-original') || '';
                
                if (cell.querySelector('span')) {
                    return; // Skip complex reason field
                }

                if (field === 'module') {
                    cell.innerHTML = `<select class="inline-edit-input form-control" data-field="${field}" style="width: 100%; box-sizing: border-box; padding: 4px; font-size: 13px; border-radius: 4px; border: 1px solid #d1d5db;">
                        <option value="forging" ${originalValue === 'forging' ? 'selected' : ''}>Forging</option>
                        <option value="raw_material" ${originalValue === 'raw_material' ? 'selected' : ''}>Raw Material</option>
                        <option value="casting" ${originalValue === 'casting' ? 'selected' : ''}>Casting</option>
                        <option value="ring_rolling" ${originalValue === 'ring_rolling' ? 'selected' : ''}>Ring Rolling</option>
                    </select>`;
                    return;
                }

                let inputType = 'text';
                if (field.includes('rate') || field.includes('weight') || field.includes('qty') || field.includes('reject') || field.includes('diameter') || field.includes('thickness') || field.includes('speed') || field === 'scraper_pc') {
                    inputType = 'number';
                }

                cell.innerHTML = `<input type="${inputType}" step="any" class="inline-edit-input form-control" data-field="${field}" value="${originalValue.replace(/"/g, '&quot;')}" style="width: 100%; box-sizing: border-box; padding: 4px; font-size: 13px;">`;
            });

            // Change action cell to Save/Cancel
            const actionCell = row.querySelector('.actions');
            actionCell.setAttribute('data-original-html', actionCell.innerHTML);
            actionCell.innerHTML = `
                <button type="button" class="btn btn-primary" onclick="saveInlineEdit(this, '${tableName}', ${id})" style="padding: 4px 8px; font-size: 12px; margin-bottom:4px; width: 100%;">Save</button>
                <button type="button" class="btn btn-secondary" onclick="cancelInlineEdit(this.closest('tr'))" style="padding: 4px 8px; font-size: 12px; width: 100%; background: #6b7280; color: white;">Cancel</button>
            `;
        }

        function cancelInlineEdit(row) {
            if (!row) return;
            const cells = row.querySelectorAll('td[data-field]');
            cells.forEach(cell => {
                if (cell.querySelector('.inline-edit-input')) {
                    const originalValue = cell.getAttribute('data-original') || '';
                    cell.innerHTML = originalValue;
                }
            });

            const actionCell = row.querySelector('.actions');
            if (actionCell.hasAttribute('data-original-html')) {
                actionCell.innerHTML = actionCell.getAttribute('data-original-html');
            }
            row.classList.remove('editing');
            if (activeEditRow === row) activeEditRow = null;
        }

        async function saveInlineEdit(btn, tableName, id) {
            const row = btn.closest('tr');
            if (!row) return;

            const inputs = row.querySelectorAll('.inline-edit-input');
            const fields = {};
            
            inputs.forEach(input => {
                const field = input.getAttribute('data-field');
                let value = input.value;
                if (input.type === 'number') {
                    value = value === '' ? null : Number(value);
                }
                fields[field] = value;
            });

            btn.disabled = true;
            btn.textContent = 'Saving...';

            try {
                const response = await fetch('api/update_record.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        id: id,
                        table: tableName,
                        fields: fields
                    })
                });

                const result = await response.json();
                
                if (result.success) {
                    inputs.forEach(input => {
                        const cell = input.closest('td');
                        const newVal = input.value;
                        cell.setAttribute('data-original', newVal);
                        cell.innerHTML = newVal;
                    });

                    const actionCell = row.querySelector('.actions');
                    if (actionCell.hasAttribute('data-original-html')) {
                        actionCell.innerHTML = actionCell.getAttribute('data-original-html');
                    }
                    row.classList.remove('editing');
                    if (activeEditRow === row) activeEditRow = null;
                    
                    // Optional: show a small toast or notification instead of alert
                    console.log('Record updated successfully.');
                } else {
                    alert('Failed to update record: ' + result.message);
                    btn.disabled = false;
                    btn.textContent = 'Save';
                }
            } catch (error) {
                console.error('Error saving record:', error);
                alert('An error occurred while saving the record.');
                btn.disabled = false;
                btn.textContent = 'Save';
            }
        }

        function escapeHtml(text) {
            if (!text && text !== 0) return '';
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        // =========================================================================
        // DYNAMIC PRINT REPORT ENGINE (ITEM MASTER vs STATE-WISE PRODUCTION)
        // =========================================================================
        function printErpReport() {
            const recordsObj = window.erpRecordsData || {};
            const records = Object.values(recordsObj);

            if (records.length === 0) {
                alert('No records available to generate a report with current filter settings.');
                return;
            }

            const isStateWise = (window.CURRENT_DATATYPE === 'state_wise_status');
            const genDate = new Date().toLocaleString('en-IN', { dateStyle: 'medium', timeStyle: 'short' });
            const userName = window.CURRENT_USER || 'User';
            const searchTerm = window.SEARCH_TERM ? window.SEARCH_TERM : 'None (All Records)';

            let reportTitle = '';
            let reportSub = '';
            let metaStripHtml = '';
            let kpiTableHtml = '';
            let dataTableHtml = '';

            if (!isStateWise) {
                // ==========================================
                // REPORT 1: ITEM MASTER INVENTORY REPORT
                // ==========================================
                reportTitle = 'ITEM MASTER INVENTORY REPORT';
                reportSub = 'Material Specifications, Component Weights & Commercial Valuation';

                const modFilterName = (window.SELECTED_MODULE === 'all') ? 'All Modules' : window.SELECTED_MODULE.toUpperCase();

                let countForging = 0;
                let countCasting = 0;
                let countRM = 0;
                let countRing = 0;
                let sumInputWt = 0;
                let sumFinishWt = 0;
                let sumScrap = 0;

                const moduleGroups = {};
                records.forEach(r => {
                    const mod = (r.module || 'other').toLowerCase();
                    if (mod === 'forging') countForging++;
                    else if (mod === 'casting') countCasting++;
                    else if (mod === 'raw_material') countRM++;
                    else if (mod === 'ring_rolling') countRing++;

                    const inWt = parseFloat(r.input_weight) || 0;
                    const finWt = parseFloat(r.finish_weight) || 0;
                    const scr = parseFloat(r.scraper_pc) || Math.max(0, inWt - finWt);

                    sumInputWt += inWt;
                    sumFinishWt += finWt;
                    sumScrap += scr;

                    if (!moduleGroups[mod]) {
                        moduleGroups[mod] = {
                            name: mod.replace('_', ' ').toUpperCase(),
                            items: [],
                            inputWt: 0,
                            finishWt: 0,
                            scrapWt: 0,
                            sumRate: 0
                        };
                    }
                    moduleGroups[mod].items.push(r);
                    moduleGroups[mod].inputWt += inWt;
                    moduleGroups[mod].finishWt += finWt;
                    moduleGroups[mod].scrapWt += scr;
                    moduleGroups[mod].sumRate += (parseFloat(r.total_rate_pc) || 0);
                });

                metaStripHtml = `
                    <tr>
                        <td><div class="meta-label">View / Datatype</div><div class="meta-value">Item Master Inventory</div></td>
                        <td><div class="meta-label">Module Filter</div><div class="meta-value">${escapeHtml(modFilterName)}</div></td>
                        <td><div class="meta-label">Search Filter</div><div class="meta-value">${escapeHtml(searchTerm)}</div></td>
                        <td><div class="meta-label">Generated On</div><div class="meta-value">${genDate}</div></td>
                        <td><div class="meta-label">Generated By</div><div class="meta-value">${escapeHtml(userName)}</div></td>
                    </tr>
                `;

                kpiTableHtml = `
                    <tr>
                        <td><div class="k-lbl">Total Parts</div><div class="k-val">${records.length.toLocaleString()}</div></td>
                        <td><div class="k-lbl">Forging Items</div><div class="k-val" style="color: #6366f1;">${countForging}</div></td>
                        <td><div class="k-lbl">Casting Items</div><div class="k-val" style="color: #8b5cf6;">${countCasting}</div></td>
                        <td><div class="k-lbl">Raw Material</div><div class="k-val" style="color: #059669;">${countRM}</div></td>
                        <td><div class="k-lbl">Ring Rolling</div><div class="k-val" style="color: #d97706;">${countRing}</div></td>
                        <td><div class="k-lbl">Total Input Wt</div><div class="k-val" style="color: #1e40af;">${sumInputWt.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})} kg</div></td>
                        <td><div class="k-lbl">Total Scrap Wt</div><div class="k-val" style="color: #dc2626;">${sumScrap.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})} kg</div></td>
                    </tr>
                `;

                let tableRowsHtml = '';
                const sortedMods = Object.keys(moduleGroups).sort();
                sortedMods.forEach((modKey, mIdx) => {
                    const g = moduleGroups[modKey];
                    tableRowsHtml += `
                        <tr class="section-group-header">
                            <td colspan="10">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span><strong>MODULE: ${escapeHtml(g.name)}</strong> (${g.items.length} items)</span>
                                    <span>Total Input: <strong>${g.inputWt.toFixed(2)} kg</strong> &bull; Total Finish: <strong>${g.finishWt.toFixed(2)} kg</strong> &bull; Total Scrap: <strong>${g.scrapWt.toFixed(2)} kg</strong></span>
                                </div>
                            </td>
                        </tr>
                    `;

                    g.items.forEach((item, iIdx) => {
                        const inWt = parseFloat(item.input_weight) || 0;
                        const finWt = parseFloat(item.finish_weight) || 0;
                        const scr = parseFloat(item.scraper_pc) || Math.max(0, inWt - finWt);
                        const rate = parseFloat(item.total_rate_pc) || 0;
                        const dateStr = item.created_at ? new Date(item.created_at).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) : '-';

                        tableRowsHtml += `
                            <tr>
                                <td style="text-align: center; color: #64748b; font-size: 8pt;">${mIdx + 1}.${iIdx + 1}</td>
                                <td><strong style="font-family: monospace; font-size: 8.5pt;">${escapeHtml(item.item_part_no || '-')}</strong></td>
                                <td>${escapeHtml(item.item_name || '-')}</td>
                                <td style="text-align: center;">${escapeHtml(item.customer_code || '-')}</td>
                                <td>${escapeHtml(item.material_grade || '-')}</td>
                                <td style="text-align: right;">${inWt.toFixed(4)}</td>
                                <td style="text-align: right;">${finWt.toFixed(4)}</td>
                                <td style="text-align: right; color: #dc2626;">${scr.toFixed(4)}</td>
                                <td style="text-align: right; font-weight: 700; color: #047857;">${rate > 0 ? '₹' + rate.toFixed(2) : '-'}</td>
                                <td style="text-align: center; font-size: 8pt; color: #64748b;">${dateStr}</td>
                            </tr>
                        `;
                    });

                    tableRowsHtml += `
                        <tr class="section-subtotal-row">
                            <td colspan="5" style="text-align: right;">Subtotal for ${escapeHtml(g.name)} (${g.items.length} items):</td>
                            <td style="text-align: right;">${g.inputWt.toFixed(2)} kg</td>
                            <td style="text-align: right;">${g.finishWt.toFixed(2)} kg</td>
                            <td style="text-align: right; color: #dc2626;">${g.scrapWt.toFixed(2)} kg</td>
                            <td style="text-align: right; color: #047857;">${g.items.length > 0 && g.sumRate > 0 ? 'Avg ₹' + (g.sumRate / g.items.length).toFixed(2) : '-'}</td>
                            <td></td>
                        </tr>
                    `;
                });

                dataTableHtml = `
                    <thead>
                        <tr>
                            <th style="width: 40px; text-align: center;">#</th>
                            <th style="width: 130px;">Part Number</th>
                            <th>Item Name / Description</th>
                            <th style="width: 100px; text-align: center;">Customer Code</th>
                            <th style="width: 100px;">Grade</th>
                            <th style="width: 85px; text-align: right;">Input Wt (kg)</th>
                            <th style="width: 85px; text-align: right;">Finish Wt (kg)</th>
                            <th style="width: 85px; text-align: right;">Scrap/pc (kg)</th>
                            <th style="width: 95px; text-align: right;">Total Rate/pc</th>
                            <th style="width: 90px; text-align: center;">Date Added</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${tableRowsHtml}
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="5" style="font-weight: 800;">GRAND TOTAL (${records.length} Items across ${sortedMods.length} Modules)</td>
                            <td style="text-align: right; font-weight: 800;">${sumInputWt.toFixed(2)} kg</td>
                            <td style="text-align: right; font-weight: 800;">${sumFinishWt.toFixed(2)} kg</td>
                            <td style="text-align: right; font-weight: 800; color: #dc2626;">${sumScrap.toFixed(2)} kg</td>
                            <td style="text-align: right; font-weight: 800; color: #047857;">-</td>
                            <td style="text-align: center;">-</td>
                        </tr>
                    </tfoot>
                `;

            } else {
                // ==========================================
                // REPORT 2: STATE-WISE STATUS / PRODUCTION REPORT
                // ==========================================
                reportTitle = 'PRODUCTION & STATE-WISE STATUS REPORT';
                reportSub = 'Shop-Floor Machining Progress, Defect Analysis & Dispatch Readiness';

                let sumBatchQty = 0;
                let sumCncRej = 0;
                let sumVmcRej = 0;
                let sumTotalRej = 0;
                let sumReadyDispatch = 0;

                records.forEach(r => {
                    const bQty = parseFloat(r.batch_qty) || 0;
                    const c1Rej = parseFloat(r.cnc1_reject) || 0;
                    const c2Rej = parseFloat(r.cnc2_reject) || 0;
                    const c3Rej = parseFloat(r.cnc3_reject) || 0;
                    const c4Rej = parseFloat(r.cnc4_reject) || 0;
                    const v1Rej = parseFloat(r.vmc1_reject) || 0;
                    const v2Rej = parseFloat(r.vmc2_reject) || 0;
                    const v3Rej = parseFloat(r.vmc3_reject) || 0;
                    const ready = parseFloat(r.ready_to_dispatch) || 0;

                    const cncRejTot = c1Rej + c2Rej + c3Rej + c4Rej;
                    const vmcRejTot = v1Rej + v2Rej + v3Rej;

                    sumBatchQty += bQty;
                    sumCncRej += cncRejTot;
                    sumVmcRej += vmcRejTot;
                    sumTotalRej += (cncRejTot + vmcRejTot);
                    sumReadyDispatch += ready;
                });

                const overallDefectPct = sumBatchQty > 0 ? ((sumTotalRej / sumBatchQty) * 100).toFixed(1) : '0.0';
                const overallDispatchPct = sumBatchQty > 0 ? ((sumReadyDispatch / sumBatchQty) * 100).toFixed(1) : '0.0';

                metaStripHtml = `
                    <tr>
                        <td><div class="meta-label">View / Datatype</div><div class="meta-value">State-Wise Production &amp; Dispatch</div></td>
                        <td><div class="meta-label">Search Filter</div><div class="meta-value">${escapeHtml(searchTerm)}</div></td>
                        <td><div class="meta-label">Generated On</div><div class="meta-value">${genDate}</div></td>
                        <td><div class="meta-label">Generated By</div><div class="meta-value">${escapeHtml(userName)}</div></td>
                    </tr>
                `;

                kpiTableHtml = `
                    <tr>
                        <td><div class="k-lbl">Active Batches</div><div class="k-val">${records.length.toLocaleString()}</div></td>
                        <td><div class="k-lbl">Total Batch Qty</div><div class="k-val">${sumBatchQty.toLocaleString()} pcs</div></td>
                        <td><div class="k-lbl">CNC Rejections</div><div class="k-val" style="color: #dc2626;">${sumCncRej.toLocaleString()} pcs</div></td>
                        <td><div class="k-lbl">VMC Rejections</div><div class="k-val" style="color: #dc2626;">${sumVmcRej.toLocaleString()} pcs</div></td>
                        <td><div class="k-lbl">Total Rejections</div><div class="k-val" style="color: #b91c1c;">${sumTotalRej.toLocaleString()} pcs (${overallDefectPct}%)</div></td>
                        <td><div class="k-lbl">Ready to Dispatch</div><div class="k-val" style="color: #047857;">${sumReadyDispatch.toLocaleString()} pcs (${overallDispatchPct}%)</div></td>
                    </tr>
                `;

                let tableRowsHtml = '';
                records.forEach((r, idx) => {
                    const bQty = parseFloat(r.batch_qty) || 0;
                    const c1G = parseFloat(r.cnc1_qty) || 0;
                    const c2G = parseFloat(r.cnc2_qty) || 0;
                    const c3G = parseFloat(r.cnc3_qty) || 0;
                    const c4G = parseFloat(r.cnc4_qty) || 0;
                    const cTotGood = Math.max(c1G, c2G, c3G, c4G);

                    const c1R = parseFloat(r.cnc1_reject) || 0;
                    const c2R = parseFloat(r.cnc2_reject) || 0;
                    const c3R = parseFloat(r.cnc3_reject) || 0;
                    const c4R = parseFloat(r.cnc4_reject) || 0;
                    const cTotRej = c1R + c2R + c3R + c4R;

                    const cncReasons = [];
                    if (c1R > 0 && r.cnc1_reason) cncReasons.push(`${c1R}x ${r.cnc1_reason}`);
                    if (c2R > 0 && r.cnc2_reason) cncReasons.push(`${c2R}x ${r.cnc2_reason}`);
                    if (c3R > 0 && r.cnc3_reason) cncReasons.push(`${c3R}x ${r.cnc3_reason}`);
                    if (c4R > 0 && r.cnc4_reason) cncReasons.push(`${c4R}x ${r.cnc4_reason}`);

                    const v1G = parseFloat(r.vmc1_qty) || 0;
                    const v2G = parseFloat(r.vmc2_qty) || 0;
                    const v3G = parseFloat(r.vmc3_qty) || 0;
                    const vTotGood = Math.max(v1G, v2G, v3G);

                    const v1R = parseFloat(r.vmc1_reject) || 0;
                    const v2R = parseFloat(r.vmc2_reject) || 0;
                    const v3R = parseFloat(r.vmc3_reject) || 0;
                    const vTotRej = v1R + v2R + v3R;

                    const vmcReasons = [];
                    if (v1R > 0 && r.vmc1_reason) vmcReasons.push(`${v1R}x ${r.vmc1_reason}`);
                    if (v2R > 0 && r.vmc2_reason) vmcReasons.push(`${v2R}x ${r.vmc2_reason}`);
                    if (v3R > 0 && r.vmc3_reason) vmcReasons.push(`${v3R}x ${r.vmc3_reason}`);

                    const secOps = [];
                    if (r.wirecut) secOps.push('Wirecut');
                    if (r.ep) secOps.push('EP');
                    if (r.zinc_plating) secOps.push('Zinc');
                    if (r.pp) secOps.push('PP');
                    if (r.deburing) secOps.push('Debur');

                    const readyQty = parseFloat(r.ready_to_dispatch) || 0;

                    let statusBadge = '<span style="display:inline-block; padding: 2px 7px; border-radius: 4px; font-weight: 700; font-size: 7.5pt; color: #1e40af; background: #dbeafe; border: 1px solid #3b82f6;">In Machining</span>';
                    if (readyQty >= bQty && bQty > 0) {
                        statusBadge = '<span style="display:inline-block; padding: 2px 7px; border-radius: 4px; font-weight: 700; font-size: 7.5pt; color: #065f46; background: #d1fae5; border: 1px solid #10b981;">Ready to Dispatch</span>';
                    } else if (readyQty > 0) {
                        statusBadge = '<span style="display:inline-block; padding: 2px 7px; border-radius: 4px; font-weight: 700; font-size: 7.5pt; color: #92400e; background: #fef3c7; border: 1px solid #f59e0b;">Partial Ready</span>';
                    }

                    tableRowsHtml += `
                        <tr>
                            <td style="text-align: center; color: #64748b; font-size: 8pt;">${idx + 1}</td>
                            <td><strong style="font-family: monospace; font-size: 8.5pt;">${escapeHtml(r.jc_no || '-')}</strong></td>
                            <td style="font-weight: 600;">${escapeHtml(r.item || '-')}</td>
                            <td style="text-align: right; font-weight: 700;">${bQty.toLocaleString()}</td>
                            <td style="font-size: 8pt; color: #475569;">${escapeHtml((r.bandshaw || '') + (r.proof_machine ? ' / ' + r.proof_machine : '')) || '-'}</td>
                            <td style="font-size: 8pt;">
                                ${cTotGood > 0 ? '<span style="color:#059669; font-weight:600;">Good: ' + cTotGood + '</span>' : '-'}
                                ${cTotRej > 0 ? '<span style="color:#dc2626; font-weight:600; margin-left:4px;">Rej: ' + cTotRej + '</span>' : ''}
                            </td>
                            <td style="font-size: 7.5pt; color: #b91c1c; max-width: 140px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                ${cncReasons.length > 0 ? escapeHtml(cncReasons.join(', ')) : '-'}
                            </td>
                            <td style="font-size: 8pt;">
                                ${vTotGood > 0 ? '<span style="color:#059669; font-weight:600;">Good: ' + vTotGood + '</span>' : '-'}
                                ${vTotRej > 0 ? '<span style="color:#dc2626; font-weight:600; margin-left:4px;">Rej: ' + vTotRej + '</span>' : ''}
                            </td>
                            <td style="font-size: 7.5pt; color: #b91c1c; max-width: 140px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                ${vmcReasons.length > 0 ? escapeHtml(vmcReasons.join(', ')) : '-'}
                            </td>
                            <td style="font-size: 7.5pt; color: #475569;">${secOps.length > 0 ? escapeHtml(secOps.join(', ')) : '-'}</td>
                            <td style="text-align: right; font-weight: 800; color: #047857; font-size: 9pt;">${readyQty > 0 ? readyQty.toLocaleString() : '-'}</td>
                            <td style="text-align: center;">${statusBadge}</td>
                        </tr>
                    `;
                });

                dataTableHtml = `
                    <thead>
                        <tr>
                            <th style="width: 35px; text-align: center;">#</th>
                            <th style="width: 100px;">JC No.</th>
                            <th>Item Name / Component</th>
                            <th style="width: 80px; text-align: right;">Batch Qty</th>
                            <th style="width: 95px;">Bandshaw / Proof</th>
                            <th style="width: 110px;">CNC Good / Rej</th>
                            <th style="width: 130px;">CNC Reject Reasons</th>
                            <th style="width: 110px;">VMC Good / Rej</th>
                            <th style="width: 130px;">VMC Reject Reasons</th>
                            <th style="width: 110px;">Post-Process</th>
                            <th style="width: 95px; text-align: right; color: #047857;">Ready Qty</th>
                            <th style="width: 105px; text-align: center;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${tableRowsHtml}
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" style="font-weight: 800;">GRAND TOTAL (${records.length} Batches)</td>
                            <td style="text-align: right; font-weight: 800;">${sumBatchQty.toLocaleString()} pcs</td>
                            <td>-</td>
                            <td style="font-weight: 700;">Rej: ${sumCncRej} pcs</td>
                            <td>-</td>
                            <td style="font-weight: 700;">Rej: ${sumVmcRej} pcs</td>
                            <td style="color: #b91c1c; font-weight: 700;">Total Rej: ${sumTotalRej} (${overallDefectPct}%)</td>
                            <td>-</td>
                            <td style="text-align: right; font-weight: 800; color: #047857;">${sumReadyDispatch.toLocaleString()} pcs</td>
                            <td style="text-align: center; font-weight: 800;">${overallDispatchPct}% Ready</td>
                        </tr>
                    </tfoot>
                `;
            }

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
            font-size: 8.5pt;
        }
        .report-header-table {
            width: 100%;
            border-bottom: 2.5px solid #1e3a8a;
            padding-bottom: 6px;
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
            font-size: 8pt;
            border-right: 1px solid #e2e8f0;
        }
        .meta-strip td:last-child {
            border-right: none;
        }
        .meta-label {
            color: #64748b;
            font-size: 7pt;
            text-transform: uppercase;
            font-weight: 600;
        }
        .meta-value {
            font-weight: bold;
            color: #0f172a;
        }
        /* KPI Cards Strip */
        .kpi-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .kpi-table td {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 5px 8px;
            text-align: center;
        }
        .kpi-table .k-lbl {
            font-size: 7pt;
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 2px;
        }
        .kpi-table .k-val {
            font-size: 11pt;
            font-weight: 800;
            color: #0f172a;
        }
        /* Main Report Table */
        table.data-report-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8pt;
            margin-top: 4px;
        }
        table.data-report-table th, 
        table.data-report-table td {
            border: 1px solid #475569;
            padding: 4px 6px;
            line-height: 1.25;
        }
        table.data-report-table th {
            background-color: #f1f5f9;
            color: #0f172a;
            font-weight: 800;
            text-transform: uppercase;
            font-size: 7pt;
            letter-spacing: 0.03em;
            border-bottom: 2px solid #0f172a;
        }
        table.data-report-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }
        tr.section-group-header td {
            background-color: #e2e8f0 !important;
            color: #0f172a !important;
            font-weight: 800 !important;
            font-size: 8pt !important;
            border-top: 2px solid #1e3a8a !important;
            border-bottom: 1.5px solid #475569 !important;
            padding: 5px 8px !important;
        }
        tr.section-subtotal-row td {
            background-color: #f8fafc !important;
            color: #0f172a !important;
            font-weight: 800 !important;
            font-size: 7.5pt !important;
            border-top: 1px solid #94a3b8 !important;
            border-bottom: 2px solid #475569 !important;
            padding: 4px 6px !important;
        }
        table.data-report-table tfoot td {
            background-color: #e2e8f0 !important;
            color: #0f172a !important;
            font-weight: 800 !important;
            font-size: 8.5pt !important;
            border-top: 2.5px solid #0f172a !important;
            border-bottom: 2.5px solid #0f172a !important;
            padding: 5px 8px !important;
        }
        tr {
            page-break-inside: avoid;
        }
        thead {
            display: table-header-group;
        }
        .footer-note-table {
            width: 100%;
            margin-top: 18px;
            padding-top: 8px;
            border-top: 1px solid #cbd5e1;
            font-size: 7.5pt;
            color: #64748b;
        }
        .sig-box {
            text-align: right;
            font-size: 8pt;
            color: #334155;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <table class="report-header-table">
        <tr>
            <td style="vertical-align: top;">
                <div class="company-name">ERP INVENTORY SYSTEM</div>
                <div class="report-heading">${reportTitle}</div>
                <div class="report-sub">${reportSub}</div>
            </td>
            <td style="text-align: right; vertical-align: middle;">
                <div style="font-size: 7.5pt; text-transform: uppercase; color: #64748b; font-weight: 700;">Records In Report</div>
                <div style="font-size: 16pt; font-weight: 800; color: #1e40af;">${records.length.toLocaleString()}</div>
            </td>
        </tr>
    </table>

    <table class="meta-strip">
        ${metaStripHtml}
    </table>

    <table class="kpi-table">
        ${kpiTableHtml}
    </table>

    <table class="data-report-table">
        ${dataTableHtml}
    </table>

    <table class="footer-note-table">
        <tr>
            <td>
                * Generated from LINIT ERP System &bull; Confidential Internal Report.<br>
                Verification: Confirmed active inventory and production records.
            </td>
            <td class="sig-box">
                Authorized Signature: ___________________________
            </td>
        </tr>
    </table>
</body>
</html>`;

            let printFrame = document.getElementById('printErpReportFrame');
            if (!printFrame) {
                printFrame = document.createElement('iframe');
                printFrame.id = 'printErpReportFrame';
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
    </script>
</body>
</html>
