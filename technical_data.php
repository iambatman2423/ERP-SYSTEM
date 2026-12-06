<?php
require_once 'inc/auth.php';
requireLogin();
require_once 'inc/config/db.php';

$db = getDBConnection();

// Fetch distinct part numbers and items for the searchable datalist
$itemList = [];
$res = $db->query("
    SELECT DISTINCT item_part_no, item_name, TRIM(customer_code) AS customer_code 
    FROM erp_item_input 
    WHERE item_part_no IS NOT NULL AND item_part_no != '' 
    ORDER BY item_part_no ASC
");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $itemList[] = [
            'item_part_no'  => trim($row['item_part_no']),
            'item_name'     => trim($row['item_name']),
            'customer_code' => trim($row['customer_code'] ?? '')
        ];
    }
}

// Fetch distinct customer codes for datalist
$customerCodeList = [];
$resCust = $db->query("
    SELECT DISTINCT customer_code 
    FROM erp_item_input 
    WHERE customer_code IS NOT NULL AND TRIM(customer_code) != '' AND customer_code != '--'
    ORDER BY customer_code ASC
");
if ($resCust) {
    while ($row = $resCust->fetch_assoc()) {
        $customerCodeList[] = trim($row['customer_code']);
    }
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
    <title>ERP System - Technical Data</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="erp-styles.css?v=<?php echo time(); ?>">
    <script>
        const savedTheme = localStorage.getItem('erp-theme') || 'light';
        document.documentElement.setAttribute('data-theme', savedTheme);
    </script>
    <script src="erp-scripts.js?v=<?php echo time(); ?>"></script>
    <style>
        .tech-filter-card {
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.75rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }
        .tech-filter-grid {
            display: grid;
            grid-template-columns: 1.6fr 1.15fr 1.15fr 1.4fr;
            gap: 1.1rem;
            align-items: flex-end;
        }
        @media (max-width: 900px) {
            .tech-filter-grid {
                grid-template-columns: 1fr 1fr;
            }
        }
        @media (max-width: 600px) {
            .tech-filter-grid {
                grid-template-columns: 1fr;
            }
        }
        .item-details-banner {
            margin-top: 1.25rem;
            padding: 0.85rem 1.25rem;
            background-color: rgba(99, 102, 241, 0.06);
            border: 1px solid rgba(99, 102, 241, 0.2);
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .item-details-label {
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--primary);
            font-weight: 700;
            white-space: nowrap;
        }
        .item-details-value {
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--text-main);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .tech-table-card {
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }
        .tech-row {
            display: grid;
            grid-template-columns: 260px 1fr auto;
            gap: 1.5rem;
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid var(--border-color);
            align-items: center;
            transition: background-color 0.15s;
        }
        .tech-row:last-child {
            border-bottom: none;
        }
        .tech-row:hover {
            background-color: var(--input-bg);
        }
        @media (max-width: 850px) {
            .tech-row {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
        }
        .tech-cat-title {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 600;
            font-size: 1.05rem;
            color: var(--text-main);
        }
        .tech-cat-icon {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: rgba(99, 102, 241, 0.1);
            color: var(--primary);
            flex-shrink: 0;
        }
        .tech-status-box {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        .badge-file-present {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            background-color: rgba(16, 185, 129, 0.12);
            color: #059669;
            padding: 5px 10px;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .badge-file-empty {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            background-color: rgba(156, 163, 175, 0.12);
            color: var(--text-muted);
            padding: 5px 10px;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        .tech-actions-group {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            flex-wrap: wrap;
        }
        .btn-tech {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.6rem 1.1rem;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            border: 1px solid transparent;
            transition: all 0.2s;
            text-decoration: none;
        }
        .btn-tech:disabled, .btn-tech.disabled {
            opacity: 0.45;
            cursor: not-allowed;
            pointer-events: none;
        }
        .btn-print {
            background-color: rgba(99, 102, 241, 0.1);
            color: var(--primary);
            border-color: rgba(99, 102, 241, 0.2);
        }
        .btn-print:hover:not(:disabled) {
            background-color: var(--primary);
            color: white;
        }
        .btn-view {
            background-color: rgba(59, 130, 246, 0.1);
            color: #2563EB;
            border-color: rgba(59, 130, 246, 0.2);
        }
        .btn-view:hover:not(:disabled) {
            background-color: #2563EB;
            color: white;
        }
        .btn-upload-new {
            background-color: var(--primary);
            color: white;
        }
        .btn-upload-new:hover {
            background-color: var(--primary-hover);
        }
        .btn-update {
            background-color: #10B981;
            color: white;
        }
        .btn-update:hover {
            background-color: #059669;
        }
        .btn-delete {
            background-color: rgba(239, 68, 68, 0.1);
            color: #DC2626;
            border-color: rgba(239, 68, 68, 0.2);
        }
        .btn-delete:hover:not(:disabled) {
            background-color: #DC2626;
            color: white;
        }

        /* Modal Viewer Styles */
        .pdf-modal-backdrop {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background-color: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(4px);
            z-index: 10000;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .pdf-modal-backdrop.show {
            display: flex;
        }
        .pdf-modal-container {
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            width: 95%;
            max-width: 1100px;
            height: 90vh;
            display: flex;
            flex-direction: column;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.25);
            overflow: hidden;
        }
        .pdf-modal-header {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
            background-color: var(--input-bg);
        }
        .pdf-modal-title {
            font-size: 1.15rem;
            font-weight: 600;
            color: var(--text-main);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .pdf-modal-actions {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .pdf-modal-body {
            flex: 1;
            padding: 0;
            position: relative;
            background-color: #525659;
        }
        .pdf-iframe {
            width: 100%;
            height: 100%;
            border: none;
        }
        .toast-notify {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            background-color: #10B981;
            color: white;
            padding: 0.85rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.2);
            z-index: 11000;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            opacity: 0;
            transform: translateY(15px);
            transition: all 0.3s;
            pointer-events: none;
        }
        .toast-notify.show {
            opacity: 1;
            transform: translateY(0);
        }
        .toast-notify.error {
            background-color: #EF4444;
        }

        /* Top Header Options & Switcher */
        .tech-header-controls {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        .tech-header-pill {
            background-color: rgba(99, 102, 241, 0.08);
            border: 1px solid rgba(99, 102, 241, 0.2);
            color: var(--primary);
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 500;
        }
        .pill-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: #10B981;
            display: inline-block;
        }
        .view-switch-group {
            display: inline-flex;
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 3px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        }
        .view-switch-btn {
            border: none;
            background: transparent;
            padding: 0.55rem 1.1rem;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-muted);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            transition: all 0.2s;
        }
        .view-switch-btn:hover {
            color: var(--text-main);
        }
        .view-switch-btn.active {
            background-color: var(--primary);
            color: #ffffff;
            box-shadow: 0 2px 4px rgba(99, 102, 241, 0.25);
        }

        /* Overview KPI Cards */
        .tech-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 1.25rem;
            margin-bottom: 1.5rem;
        }
        .tech-kpi-card {
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 1.25rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 1.25rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }
        .tech-kpi-icon {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .tech-kpi-val {
            font-size: 1.65rem;
            font-weight: 700;
            color: var(--text-main);
            line-height: 1.1;
        }
        .tech-kpi-label {
            font-size: 0.8rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-top: 2px;
            font-weight: 600;
        }

        /* Overview Table */
        .tech-overview-card {
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }
        .tech-overview-toolbar {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
            background: var(--input-bg);
        }
        .tech-search-input {
            padding: 0.6rem 1rem 0.6rem 2.4rem;
            border: 1px solid var(--input-border);
            border-radius: 8px;
            background: var(--card-bg);
            color: var(--text-main);
            width: 320px;
            font-size: 0.9rem;
        }
        .tech-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }
        .tech-table th {
            text-align: left;
            padding: 0.85rem 1rem;
            background-color: var(--input-bg);
            border-bottom: 1px solid var(--border-color);
            color: var(--text-muted);
            font-weight: 600;
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            white-space: nowrap;
        }
        .tech-table td {
            padding: 0.85rem 1rem;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
            color: var(--text-main);
        }
        .tech-table tr:hover {
            background-color: rgba(99, 102, 241, 0.03);
        }
        .doc-badge-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.15s;
            margin: 2px;
            white-space: nowrap;
            border: 1px solid transparent;
        }
        .doc-badge-chip.present {
            background-color: rgba(16, 185, 129, 0.12);
            color: #059669;
            border-color: rgba(16, 185, 129, 0.25);
        }
        .doc-badge-chip.present:hover {
            background-color: #10B981;
            color: #ffffff;
            transform: translateY(-1px);
        }
        .doc-badge-chip.missing {
            background-color: rgba(156, 163, 175, 0.1);
            color: var(--text-muted);
            border: 1px dashed rgba(156, 163, 175, 0.25);
            cursor: default;
        }
        .badge-completion {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 700;
        }
        .badge-completion.full {
            background-color: rgba(16, 185, 129, 0.15);
            color: #059669;
        }
        .badge-completion.partial {
            background-color: rgba(245, 158, 11, 0.15);
            color: #D97706;
        }
        .badge-completion.low {
            background-color: rgba(59, 130, 246, 0.15);
            color: #2563EB;
        }
        @media (max-width: 768px) {
            .tech-filter-card,
            .tech-row,
            .tech-overview-toolbar {
                padding: 1rem;
            }
            .tech-header-controls {
                width: 100%;
            }
            .view-switch-group {
                width: 100%;
                display: flex;
            }
            .view-switch-btn {
                flex: 1;
                justify-content: center;
                padding: 0.5rem 0.6rem;
                font-size: 0.82rem;
            }
            .tech-search-input {
                width: 100%;
            }
            .tech-overview-toolbar > div:first-child > div:first-child {
                width: 100%;
            }
            .tech-overview-toolbar select {
                width: 100%;
            }
            .tech-actions-group {
                width: 100%;
            }
            .tech-actions-group .btn-tech {
                flex: 1;
                min-width: 90px;
                justify-content: center;
                padding: 0.55rem 0.7rem;
                font-size: 0.82rem;
            }
            .item-details-value {
                white-space: normal;
                word-break: break-word;
            }
            .pdf-modal-backdrop {
                padding: 0.5rem;
            }
            .pdf-modal-container {
                width: 100%;
                height: 95vh;
            }
            .pdf-modal-header {
                padding: 0.75rem 1rem;
                flex-wrap: wrap;
                gap: 0.5rem;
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
                <a href="technical_data.php" class="sidebar-link active">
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
                    <button class="theme-toggle-btn" id="theme-toggle-btn" title="Toggle Light/Dark Theme">
                        <svg id="theme-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></svg>
                    </button>
                    <span style="font-weight: 500;">
                        Hi, <?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?>
                    </span>
                    <a href="logout.php" class="nav-btn logout-btn">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                    </a>
                </div>
            </header>

            <div class="erp-container">
                <div class="erp-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
                    <div>
                        <h1>Technical Data</h1>
                        <p>Drawings, sample approvals, and quality inspection reports (PDF only)</p>
                    </div>
                    <div class="tech-header-controls">
                        <div class="tech-header-pill" title="Total unique items and documents uploaded">
                            <span class="pill-dot"></span>
                            <span id="hdr_stats_text"><strong id="hdr_total_items">0</strong> Items &bull; <strong id="hdr_total_docs">0</strong> Files</span>
                        </div>
                        <div class="view-switch-group">
                            <button type="button" class="view-switch-btn active" id="btn_tab_entry" onclick="switchTechView('entry')">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                                Document Entry
                            </button>
                            <button type="button" class="view-switch-btn" id="btn_tab_overview" onclick="switchTechView('overview')">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                                Uploaded Data (<span id="hdr_total_records">0</span>)
                            </button>
                        </div>
                    </div>
                </div>

                <!-- VIEW 1: Document Entry (Single Item) -->
                <div id="tech_view_entry">
                    <!-- Input Filter Section (From gold.docx: Item no. Drg NO. Rev. NO Details of item) -->
                    <div class="tech-filter-card">
                    <form id="techSearchForm" onsubmit="event.preventDefault(); onTechSearchSubmit();" class="tech-filter-grid">
                        <div class="input-group">
                            <label for="item_no">Item no. *</label>
                            <input type="text" id="item_no" name="item_no" list="item_list" placeholder="Enter / Select Item No." required onchange="onItemNoChange()" autocomplete="off">
                            <datalist id="item_list">
                                <?php foreach ($itemList as $it): ?>
                                    <option value="<?php echo htmlspecialchars($it['item_part_no']); ?>">
                                        <?php echo htmlspecialchars($it['item_name']); ?><?php echo !empty($it['customer_code']) ? ' [' . htmlspecialchars($it['customer_code']) . ']' : ''; ?>
                                    </option>
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div class="input-group">
                            <label for="customer_code">Customer code</label>
                            <input type="text" id="customer_code" name="customer_code" list="customer_code_list" placeholder="e.g. IT12" autocomplete="off" oninput="handleCustomerCodeInput()" onchange="handleCustomerCodeChange()" onkeydown="handleCustomerCodeKey(event)">
                            <datalist id="customer_code_list">
                                <?php foreach ($customerCodeList as $c): ?>
                                    <option value="<?php echo htmlspecialchars($c); ?>"></option>
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div class="input-group">
                            <label for="drg_no">Drg NO.</label>
                            <input type="text" id="drg_no" name="drg_no" placeholder="e.g. DRG-1020" onchange="loadTechnicalData(false)">
                        </div>
                        <div class="input-group">
                            <label for="rev_no">Rev. NO</label>
                            <div style="display: flex; gap: 0.5rem; align-items: center;">
                                <input type="text" id="rev_no" name="rev_no" placeholder="e.g. R01" list="rev_datalist" autocomplete="off" style="flex: 1;" onkeydown="handleRevKey(event)">
                                <button type="button" id="btn_update_rev" class="btn-tech btn-update" onclick="updateRevisionNo()" title="Update Rev. NO in database" style="height: 42px; padding: 0 0.9rem; white-space: nowrap; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                    <span>Update</span>
                                </button>
                            </div>
                            <datalist id="rev_datalist"></datalist>
                        </div>
                        <button type="submit" style="display: none;" aria-hidden="true"></button>
                    </form>

                    <!-- Details of item Banner -->
                    <div class="item-details-banner" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
                        <div>
                            <span class="item-details-label">Details of item:</span>
                            <span class="item-details-value" id="item_details_text">Please select an Item No. above to view details.</span>
                        </div>
                        <button type="button" class="btn-tech btn-delete" id="btn_delete_entire_record" onclick="actionDeleteEntireRecord()" style="display: none; padding: 0.4rem 0.85rem; font-size: 0.825rem;" title="Delete all uploaded data for this item">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                            <span>Delete All Uploaded Data</span>
                        </button>
                    </div>
                </div>

                <!-- 6 Document Rows (Drawing, Sample approval, Inprocess Report, Final Inspection Report, Proof machining report, P/M drawing) -->
                <div class="tech-table-card">
                    <!-- Row 1: Drawing -->
                    <div class="tech-row" id="row_drawing">
                        <div class="tech-cat-title">
                            <div class="tech-cat-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline><polyline points="2 12 12 17 22 12"></polyline></svg>
                            </div>
                            <span>1. Drawing</span>
                        </div>
                        <div class="tech-status-box" id="status_drawing">
                            <span class="badge-file-empty">No document uploaded</span>
                        </div>
                        <div class="tech-actions-group">
                            <button type="button" class="btn-tech btn-print" id="btn_print_drawing" onclick="actionPrint('drawing')" disabled>
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                                Print
                            </button>
                            <button type="button" class="btn-tech btn-view" id="btn_view_drawing" onclick="actionView('drawing')" disabled>
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                View
                            </button>
                            <button type="button" class="btn-tech btn-upload-new" id="btn_upload_drawing" onclick="triggerFileInput('drawing')">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                                <span class="upload-btn-label">Upload</span>
                            </button>
                            <button type="button" class="btn-tech btn-delete" id="btn_delete_drawing" onclick="actionDeleteDoc('drawing')" disabled title="Delete this document">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                <span>Delete</span>
                            </button>
                            <input type="file" id="file_input_drawing" accept="application/pdf, .pdf" style="display: none;" onchange="handleFileSelected('drawing', this)">
                        </div>
                    </div>

                    <!-- Row 2: Sample Approval -->
                    <div class="tech-row" id="row_sample_approval">
                        <div class="tech-cat-title">
                            <div class="tech-cat-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                            </div>
                            <span>2. Sample approval</span>
                        </div>
                        <div class="tech-status-box" id="status_sample_approval">
                            <span class="badge-file-empty">No document uploaded</span>
                        </div>
                        <div class="tech-actions-group">
                            <button type="button" class="btn-tech btn-print" id="btn_print_sample_approval" onclick="actionPrint('sample_approval')" disabled>
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                                Print
                            </button>
                            <button type="button" class="btn-tech btn-view" id="btn_view_sample_approval" onclick="actionView('sample_approval')" disabled>
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                View
                            </button>
                            <button type="button" class="btn-tech btn-upload-new" id="btn_upload_sample_approval" onclick="triggerFileInput('sample_approval')">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                                <span class="upload-btn-label">Upload</span>
                            </button>
                            <button type="button" class="btn-tech btn-delete" id="btn_delete_sample_approval" onclick="actionDeleteDoc('sample_approval')" disabled title="Delete this document">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                <span>Delete</span>
                            </button>
                            <input type="file" id="file_input_sample_approval" accept="application/pdf, .pdf" style="display: none;" onchange="handleFileSelected('sample_approval', this)">
                        </div>
                    </div>

                    <!-- Row 3: Inprocess Report -->
                    <div class="tech-row" id="row_inprocess_report">
                        <div class="tech-cat-title">
                            <div class="tech-cat-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg>
                            </div>
                            <span>3. Inprocess Report</span>
                        </div>
                        <div class="tech-status-box" id="status_inprocess_report">
                            <span class="badge-file-empty">No document uploaded</span>
                        </div>
                        <div class="tech-actions-group">
                            <button type="button" class="btn-tech btn-print" id="btn_print_inprocess_report" onclick="actionPrint('inprocess_report')" disabled>
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                                Print
                            </button>
                            <button type="button" class="btn-tech btn-view" id="btn_view_inprocess_report" onclick="actionView('inprocess_report')" disabled>
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                View
                            </button>
                            <button type="button" class="btn-tech btn-upload-new" id="btn_upload_inprocess_report" onclick="triggerFileInput('inprocess_report')">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                                <span class="upload-btn-label">Upload</span>
                            </button>
                            <button type="button" class="btn-tech btn-delete" id="btn_delete_inprocess_report" onclick="actionDeleteDoc('inprocess_report')" disabled title="Delete this document">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                <span>Delete</span>
                            </button>
                            <input type="file" id="file_input_inprocess_report" accept="application/pdf, .pdf" style="display: none;" onchange="handleFileSelected('inprocess_report', this)">
                        </div>
                    </div>

                    <!-- Row 4: Final Inspection Report -->
                    <div class="tech-row" id="row_final_inspection_report">
                        <div class="tech-cat-title">
                            <div class="tech-cat-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><path d="m9 15 2 2 4-4"></path></svg>
                            </div>
                            <span>4. Final Inspection Report</span>
                        </div>
                        <div class="tech-status-box" id="status_final_inspection_report">
                            <span class="badge-file-empty">No document uploaded</span>
                        </div>
                        <div class="tech-actions-group">
                            <button type="button" class="btn-tech btn-print" id="btn_print_final_inspection_report" onclick="actionPrint('final_inspection_report')" disabled>
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                                Print
                            </button>
                            <button type="button" class="btn-tech btn-view" id="btn_view_final_inspection_report" onclick="actionView('final_inspection_report')" disabled>
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                View
                            </button>
                            <button type="button" class="btn-tech btn-upload-new" id="btn_upload_final_inspection_report" onclick="triggerFileInput('final_inspection_report')">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                                <span class="upload-btn-label">Upload</span>
                            </button>
                            <button type="button" class="btn-tech btn-delete" id="btn_delete_final_inspection_report" onclick="actionDeleteDoc('final_inspection_report')" disabled title="Delete this document">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                <span>Delete</span>
                            </button>
                            <input type="file" id="file_input_final_inspection_report" accept="application/pdf, .pdf" style="display: none;" onchange="handleFileSelected('final_inspection_report', this)">
                        </div>
                    </div>

                    <!-- Row 5: Proof Machining Report -->
                    <div class="tech-row" id="row_proof_machining_report">
                        <div class="tech-cat-title">
                            <div class="tech-cat-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                            </div>
                            <span>5. Proof machining report</span>
                        </div>
                        <div class="tech-status-box" id="status_proof_machining_report">
                            <span class="badge-file-empty">No document uploaded</span>
                        </div>
                        <div class="tech-actions-group">
                            <button type="button" class="btn-tech btn-print" id="btn_print_proof_machining_report" onclick="actionPrint('proof_machining_report')" disabled>
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                                Print
                            </button>
                            <button type="button" class="btn-tech btn-view" id="btn_view_proof_machining_report" onclick="actionView('proof_machining_report')" disabled>
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                View
                            </button>
                            <button type="button" class="btn-tech btn-upload-new" id="btn_upload_proof_machining_report" onclick="triggerFileInput('proof_machining_report')">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                                <span class="upload-btn-label">Upload</span>
                            </button>
                            <button type="button" class="btn-tech btn-delete" id="btn_delete_proof_machining_report" onclick="actionDeleteDoc('proof_machining_report')" disabled title="Delete this document">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                <span>Delete</span>
                            </button>
                            <input type="file" id="file_input_proof_machining_report" accept="application/pdf, .pdf" style="display: none;" onchange="handleFileSelected('proof_machining_report', this)">
                        </div>
                    </div>

                    <!-- Row 6: P/M Drawing -->
                    <div class="tech-row" id="row_pm_drawing">
                        <div class="tech-cat-title">
                            <div class="tech-cat-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline><polyline points="2 12 12 17 22 12"></polyline></svg>
                            </div>
                            <span>6. P/M drawing</span>
                        </div>
                        <div class="tech-status-box" id="status_pm_drawing">
                            <span class="badge-file-empty">No document uploaded</span>
                        </div>
                        <div class="tech-actions-group">
                            <button type="button" class="btn-tech btn-print" id="btn_print_pm_drawing" onclick="actionPrint('pm_drawing')" disabled>
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                                Print
                            </button>
                            <button type="button" class="btn-tech btn-view" id="btn_view_pm_drawing" onclick="actionView('pm_drawing')" disabled>
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                View
                            </button>
                            <button type="button" class="btn-tech btn-upload-new" id="btn_upload_pm_drawing" onclick="triggerFileInput('pm_drawing')">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                                <span class="upload-btn-label">Upload</span>
                            </button>
                            <button type="button" class="btn-tech btn-delete" id="btn_delete_pm_drawing" onclick="actionDeleteDoc('pm_drawing')" disabled title="Delete this document">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                <span>Delete</span>
                            </button>
                            <input type="file" id="file_input_pm_drawing" accept="application/pdf, .pdf" style="display: none;" onchange="handleFileSelected('pm_drawing', this)">
                        </div>
                    </div>
                </div>

                <!-- Footer Switch Banner -->
                <div style="margin-top: 1.5rem; padding: 1rem 1.5rem; background: var(--card-bg); border: 1px dashed var(--border-color); border-radius: 10px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
                    <div style="display: flex; align-items: center; gap: 0.75rem;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><line x1="3" y1="9" x2="21" y2="9"></line><line x1="3" y1="15" x2="21" y2="15"></line><line x1="9" y1="3" x2="9" y2="21"></line></svg>
                        <span style="font-weight: 500; font-size: 0.95rem;">
                            Currently in single item view. Want to see all <strong id="footer_records_count">0</strong> uploaded records divided by item?
                        </span>
                    </div>
                    <button type="button" class="btn-tech btn-view" onclick="switchTechView('overview')">
                        View All Uploaded Data &rarr;
                    </button>
                </div>
            </div>

            <!-- VIEW 2: Uploaded Data Overview (Divided by Item No.) -->
            <div id="tech_view_overview" style="display: none;">
                <!-- KPI Summary Cards -->
                <div class="tech-kpi-grid">
                    <div class="tech-kpi-card">
                        <div class="tech-kpi-icon" style="background-color: rgba(99, 102, 241, 0.12); color: var(--primary);">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                        </div>
                        <div>
                            <div class="tech-kpi-val" id="kpi_total_items">0</div>
                            <div class="tech-kpi-label">Total Items</div>
                        </div>
                    </div>

                    <div class="tech-kpi-card">
                        <div class="tech-kpi-icon" style="background-color: rgba(16, 185, 129, 0.12); color: #10B981;">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                        </div>
                        <div>
                            <div class="tech-kpi-val" id="kpi_total_docs">0</div>
                            <div class="tech-kpi-label">Uploaded PDF Files</div>
                        </div>
                    </div>

                    <div class="tech-kpi-card">
                        <div class="tech-kpi-icon" style="background-color: rgba(245, 158, 11, 0.12); color: #F59E0B;">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                        </div>
                        <div>
                            <div class="tech-kpi-val" id="kpi_complete_items">0</div>
                            <div class="tech-kpi-label">Full 6/6 Sets</div>
                        </div>
                    </div>
                </div>

                <!-- Master Table Card -->
                <div class="tech-overview-card">
                    <div class="tech-overview-toolbar">
                        <div style="display: flex; align-items: center; gap: 0.75rem; flex: 1; flex-wrap: wrap;">
                            <div style="position: relative;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--text-muted)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="position: absolute; left: 12px; top: 12px;"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                <input type="text" id="overview_search_input" class="tech-search-input" placeholder="Search by Item No, Customer Code, Drg No, Rev, or details..." oninput="filterOverviewTable()">
                            </div>
                            <select id="overview_filter_status" class="filter-select" onchange="filterOverviewTable()" style="height: 38px; border-radius: 8px; border: 1px solid var(--input-border); background: var(--card-bg); color: var(--text-main); padding: 0 10px; font-size: 0.875rem;">
                                <option value="all">All Records</option>
                                <option value="complete">Complete (6/6 Files)</option>
                                <option value="incomplete">Incomplete (< 6 Files)</option>
                                <option value="has_drg">Has Drawing</option>
                                <option value="has_final">Has Final Inspection</option>
                                <option value="has_pm">Has P/M Drawing</option>
                            </select>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.6rem;">
                            <button type="button" class="btn-tech" style="background: var(--card-bg); border-color: var(--border-color); color: var(--text-main);" onclick="loadAllTechnicalData(true)" title="Refresh data">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"></path></svg>
                                Refresh
                            </button>
                            <button type="button" class="btn-tech btn-update" onclick="switchTechView('entry', true)">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                                New / Upload Item
                            </button>
                        </div>
                    </div>

                    <!-- Table -->
                    <div style="overflow-x: auto;">
                        <table class="tech-table" id="allTechnicalDataTable">
                            <thead>
                                <tr>
                                    <th style="width: 40px;">#</th>
                                    <th style="min-width: 125px;">Item No.</th>
                                    <th style="min-width: 105px;">Customer Code</th>
                                    <th style="min-width: 155px;">Details of Item</th>
                                    <th style="min-width: 95px;">Drg NO.</th>
                                    <th style="min-width: 75px;">Rev. NO</th>
                                    <th style="min-width: 350px;">Uploaded Documents (Click to View)</th>
                                    <th style="min-width: 90px;">Status</th>
                                    <th style="min-width: 175px; text-align: center;">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="allTechnicalDataBody">
                                <tr>
                                    <td colspan="9" style="text-align: center; padding: 3rem; color: var(--text-muted);">
                                        Loading uploaded data...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            </div>
        </main>
    </div>

    <!-- Modal PDF Viewer -->
    <div class="pdf-modal-backdrop" id="pdfModal">
        <div class="pdf-modal-container">
            <div class="pdf-modal-header">
                <div class="pdf-modal-title" id="pdfModalTitle">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                    <span id="pdfModalLabel">Document Viewer</span>
                </div>
                <div class="pdf-modal-actions">
                    <button type="button" class="btn-tech btn-print" onclick="printModalIframe()">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                        Print PDF
                    </button>
                    <button type="button" class="btn-tech btn-delete" id="btn_modal_delete" onclick="actionDeleteModalDoc()" style="display: none;" title="Delete this uploaded document">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                        Delete Document
                    </button>
                    <button type="button" class="btn-tech" style="background: var(--input-bg); color: var(--text-main);" onclick="closePdfModal()">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                        Close
                    </button>
                </div>
            </div>
            <div class="pdf-modal-body">
                <iframe id="pdfViewerIframe" class="pdf-iframe" src="about:blank"></iframe>
            </div>
        </div>
    </div>

    <!-- Toast Notification -->
    <div id="toastNotification" class="toast-notify"></div>

    <script>
        // Theme toggle
        const themeBtn = document.getElementById('theme-toggle-btn');
        const themeIcon = document.getElementById('theme-icon');
        
        function updateThemeIcon() {
            if (document.documentElement.getAttribute('data-theme') === 'dark') {
                themeIcon.innerHTML = '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"></path>';
            } else {
                themeIcon.innerHTML = '<circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>';
            }
        }
        updateThemeIcon();

        themeBtn.addEventListener('click', () => {
            const currentTheme = document.documentElement.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('erp-theme', newTheme);
            updateThemeIcon();
        });

        // Current Technical Data State
        let currentRecord = null;
        let allRecordsData = [];
        const masterItems = <?php echo json_encode($itemList); ?>;
        let isCustCodeSaving = false;

        // Filter item_list datalist when customer code is typed or changed
        function filterItemListByCustomer(custCode) {
            const dl = document.getElementById('item_list');
            if (!dl) return;
            const filter = (custCode || '').toLowerCase().trim();
            const matches = filter 
                ? masterItems.filter(it => (it.customer_code || '').toLowerCase() === filter)
                : masterItems;
            
            const toRender = (matches.length > 0) ? matches : masterItems;
            dl.innerHTML = '';
            toRender.forEach(it => {
                const opt = document.createElement('option');
                opt.value = it.item_part_no;
                opt.textContent = it.item_name + (it.customer_code ? ` [${it.customer_code}]` : '');
                dl.appendChild(opt);
            });
        }

        // Real-time input on customer code field
        function handleCustomerCodeInput() {
            const custVal = document.getElementById('customer_code').value.trim();
            filterItemListByCustomer(custVal);
        }

        // Keydown on customer code field (e.g. Enter key)
        function handleCustomerCodeKey(event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                handleCustomerCodeChange();
                const itemInput = document.getElementById('item_no');
                if (!itemInput.value.trim()) {
                    itemInput.focus();
                } else {
                    document.getElementById('drg_no').focus();
                }
            }
        }

        // Customer code changed or blurred
        async function handleCustomerCodeChange() {
            const custVal = document.getElementById('customer_code').value.trim();
            filterItemListByCustomer(custVal);

            // If an existing record is currently loaded, save the updated customer code immediately
            if (currentRecord && (currentRecord.id || currentRecord.item_no)) {
                if (isCustCodeSaving) return;
                isCustCodeSaving = true;

                try {
                    const formData = new FormData();
                    if (currentRecord.id) formData.append('id', currentRecord.id);
                    formData.append('item_no', currentRecord.item_no || document.getElementById('item_no').value.trim());
                    formData.append('customer_code', custVal);

                    const response = await fetch('api/update_technical_customer_code.php', {
                        method: 'POST',
                        body: formData
                    });
                    const res = await response.json();
                    if (res.success) {
                        currentRecord.customer_code = custVal;
                        showToast(`Customer code saved as "${custVal}".`);
                        loadAllTechnicalData();
                    }
                } catch (err) {
                    console.error('Error updating customer code:', err);
                } finally {
                    isCustCodeSaving = false;
                }
            }
        }

        // Form submit on search form
        function onTechSearchSubmit() {
            const itemNo = document.getElementById('item_no').value.trim();
            if (itemNo) {
                loadTechnicalData(false);
            }
        }

        // Item number changed
        function onItemNoChange() {
            const itemNo = document.getElementById('item_no').value.trim();
            if (!itemNo) {
                resetAllRows();
                document.getElementById('item_details_text').textContent = 'Please select an Item No. above to view details.';
                return;
            }
            loadTechnicalData(true);
        }
        const docTypes = ['drawing', 'sample_approval', 'inprocess_report', 'final_inspection_report', 'proof_machining_report', 'pm_drawing'];
        const docTitles = {
            'drawing': 'Drawing',
            'sample_approval': 'Sample approval',
            'inprocess_report': 'Inprocess Report',
            'final_inspection_report': 'Final Inspection Report',
            'proof_machining_report': 'Proof machining report',
            'pm_drawing': 'P/M drawing'
        };
        const shortDocTitles = {
            'drawing': '1. Drawing',
            'sample_approval': '2. Sample',
            'inprocess_report': '3. Inprocess',
            'final_inspection_report': '4. Final Insp.',
            'proof_machining_report': '5. Proof Mach.',
            'pm_drawing': '6. P/M Drg'
        };

        // Switch between Document Entry and Uploaded Data Overview
        function switchTechView(viewName, resetForm = false) {
            const entryView = document.getElementById('tech_view_entry');
            const overviewView = document.getElementById('tech_view_overview');
            const btnEntry = document.getElementById('btn_tab_entry');
            const btnOverview = document.getElementById('btn_tab_overview');

            if (viewName === 'overview') {
                entryView.style.display = 'none';
                overviewView.style.display = 'block';
                btnEntry.classList.remove('active');
                btnOverview.classList.add('active');
                if (allRecordsData.length === 0) {
                    loadAllTechnicalData();
                }
            } else {
                entryView.style.display = 'block';
                overviewView.style.display = 'none';
                btnEntry.classList.add('active');
                btnOverview.classList.remove('active');
                if (resetForm) {
                    document.getElementById('item_no').value = '';
                    document.getElementById('customer_code').value = '';
                    document.getElementById('drg_no').value = '';
                    document.getElementById('rev_no').value = '';
                    document.getElementById('item_details_text').textContent = 'Please select an Item No. above to view details.';
                    currentRecord = null;
                    resetAllRows();
                    document.getElementById('item_no').focus();
                }
            }
        }

        // Show toast
        function showToast(message, isError = false) {
            const toast = document.getElementById('toastNotification');
            toast.textContent = message;
            toast.className = 'toast-notify show' + (isError ? ' error' : '');
            setTimeout(() => {
                toast.className = 'toast-notify' + (isError ? ' error' : '');
            }, 3500);
        }

        // Trigger hidden file picker
        function triggerFileInput(docType) {
            const itemNo = document.getElementById('item_no').value.trim();
            if (!itemNo) {
                showToast('Please enter or select an Item No. first.', true);
                document.getElementById('item_no').focus();
                return;
            }
            const fileInput = document.getElementById('file_input_' + docType);
            fileInput.value = ''; // Reset to allow re-uploading same file
            fileInput.click();
        }

        // Handle file selected & upload via AJAX
        async function handleFileSelected(docType, inputElement) {
            const file = inputElement.files[0];
            if (!file) return;

            // Strict client-side PDF verification
            const fileName = file.name.toLowerCase();
            if (!fileName.endsWith('.pdf') || file.type !== 'application/pdf') {
                showToast('Only PDF files (.pdf) are allowed. Other formats are restricted.', true);
                inputElement.value = '';
                return;
            }

            const itemNo = document.getElementById('item_no').value.trim();
            const customerCode = document.getElementById('customer_code').value.trim();
            const drgNo = document.getElementById('drg_no').value.trim();
            const revNo = document.getElementById('rev_no').value.trim();
            const itemDetails = document.getElementById('item_details_text').textContent.trim();

            const formData = new FormData();
            formData.append('item_no', itemNo);
            formData.append('customer_code', customerCode);
            formData.append('drg_no', drgNo);
            formData.append('rev_no', revNo);
            formData.append('item_details', itemDetails);
            formData.append('doc_type', docType);
            formData.append('file', file);

            const uploadBtn = document.getElementById('btn_upload_' + docType);
            const labelEl = uploadBtn.querySelector('.upload-btn-label');
            const originalLabel = labelEl ? labelEl.textContent : 'Upload';

            uploadBtn.disabled = true;
            if (labelEl) {
                labelEl.textContent = 'Uploading...';
            }

            let res = null;
            try {
                const response = await fetch('api/upload_technical_document.php', {
                    method: 'POST',
                    body: formData
                });
                const responseText = await response.text();
                try {
                    res = JSON.parse(responseText);
                } catch (jsonErr) {
                    console.error('Server response was not JSON:', responseText);
                    throw new Error(responseText.replace(/<[^>]*>?/gm, '').substring(0, 150).trim() || 'Invalid server response');
                }
            } catch (netErr) {
                console.error('Upload fetch error:', netErr);
                showToast(netErr.message && !netErr.message.toLowerCase().includes('fetch') ? netErr.message : 'Network error during upload. Please check your connection.', true);
                uploadBtn.disabled = false;
                if (labelEl) labelEl.textContent = originalLabel;
                inputElement.value = '';
                return;
            }

            uploadBtn.disabled = false;
            inputElement.value = '';

            try {
                if (res && res.session_expired) {
                    if (labelEl) labelEl.textContent = originalLabel;
                    showToast('Your session has expired. Redirecting to login...', true);
                    setTimeout(() => window.location.href = 'login.php', 1500);
                    return;
                }
                if (res && res.success) {
                    showToast(docTitles[docType] + ' uploaded successfully!');
                    updateDocRowUI(docType, res.document);
                    if (res.record_id && currentRecord) {
                        currentRecord.id = res.record_id;
                    }
                    loadAllTechnicalData();
                } else {
                    if (labelEl) labelEl.textContent = originalLabel;
                    showToast((res && res.error) ? res.error : 'Failed to upload file.', true);
                }
            } catch (uiErr) {
                console.error('UI update error:', uiErr);
            }
        }

        // Load technical data by item / drg / rev
        async function loadTechnicalData(itemChanged = false) {
            const itemNo = document.getElementById('item_no').value.trim();
            const customerCode = document.getElementById('customer_code').value.trim();
            const drgNo = document.getElementById('drg_no').value.trim();
            const revNo = document.getElementById('rev_no').value.trim();

            if (!itemNo) {
                resetAllRows();
                document.getElementById('item_details_text').textContent = 'Please select an Item No. above to view details.';
                return;
            }

            try {
                const url = `api/get_technical_data.php?item_no=${encodeURIComponent(itemNo)}&drg_no=${encodeURIComponent(drgNo)}&rev_no=${encodeURIComponent(revNo)}`;
                const response = await fetch(url);
                const res = await response.json();

                if (res.success) {
                    currentRecord = res;
                    
                    // Auto-fill Customer Code if loaded from record, but NEVER wipe manual input
                    if (res.customer_code) {
                        const curCustVal = document.getElementById('customer_code').value.trim();
                        if (itemChanged || !curCustVal) {
                            document.getElementById('customer_code').value = res.customer_code;
                        }
                    }
                    if (res.drg_no && !drgNo) {
                        document.getElementById('drg_no').value = res.drg_no;
                    }
                    if (res.rev_no && !revNo) {
                        document.getElementById('rev_no').value = res.rev_no;
                    }

                    // Populate revisions datalist
                    if (res.available_revisions) {
                        updateRevDatalist(res.available_revisions);
                    }

                    // Update Details of item
                    document.getElementById('item_details_text').textContent = res.item_details || 'Item details registered';

                    // Update each document row
                    let anyUploaded = false;
                    docTypes.forEach(type => {
                        const docInfo = res.documents[type] || { has_file: false };
                        if (docInfo.has_file) anyUploaded = true;
                        updateDocRowUI(type, docInfo);
                    });

                    const btnAll = document.getElementById('btn_delete_entire_record');
                    if (btnAll) btnAll.style.display = anyUploaded ? 'inline-flex' : 'none';

                } else {
                    resetAllRows();
                    document.getElementById('item_details_text').textContent = res.error || 'No item details found.';
                }
            } catch (err) {
                console.error(err);
                showToast('Failed to load technical data.', true);
            }
        }

        // Update Rev Datalist helper
        function updateRevDatalist(revs) {
            const dl = document.getElementById('rev_datalist');
            if (!dl) return;
            dl.innerHTML = '';
            if (Array.isArray(revs)) {
                revs.forEach(r => {
                    if (r.rev_no) {
                        const opt = document.createElement('option');
                        opt.value = r.rev_no;
                        opt.label = r.drg_no ? `Drg: ${r.drg_no}` : '';
                        dl.appendChild(opt);
                    }
                });
            }
        }

        // Handle Enter key on Rev input
        function handleRevKey(event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                const typedRev = document.getElementById('rev_no').value.trim();
                if (currentRecord && currentRecord.rev_no && typedRev && typedRev !== currentRecord.rev_no) {
                    updateRevisionNo();
                } else {
                    loadTechnicalData(true);
                }
            }
        }

        // Update Revision Number in Database
        async function updateRevisionNo() {
            const itemNo = document.getElementById('item_no').value.trim();
            const customerCode = document.getElementById('customer_code').value.trim();
            const drgNo = document.getElementById('drg_no').value.trim();
            const newRevNo = document.getElementById('rev_no').value.trim();

            if (!itemNo) {
                showToast('Please select an Item No. first.', true);
                document.getElementById('item_no').focus();
                return;
            }
            if (!newRevNo) {
                showToast('Please enter a valid Rev. NO.', true);
                document.getElementById('rev_no').focus();
                return;
            }

            if (currentRecord && currentRecord.rev_no === newRevNo && currentRecord.drg_no === drgNo) {
                showToast(`Rev. NO is already "${newRevNo}".`);
                return;
            }

            const btn = document.getElementById('btn_update_rev');
            const originalHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border" style="width:12px;height:12px;border:2px solid #fff;border-top-color:transparent;border-radius:50%;display:inline-block;animation:spin 0.6s linear infinite;"></span> Saving...';

            try {
                const formData = new FormData();
                formData.append('item_no', itemNo);
                formData.append('customer_code', customerCode);
                formData.append('drg_no', drgNo);
                formData.append('new_rev_no', newRevNo);
                if (currentRecord && currentRecord.id) {
                    formData.append('id', currentRecord.id);
                }

                const response = await fetch('api/update_technical_rev.php', {
                    method: 'POST',
                    body: formData
                });
                const res = await response.json();

                if (res.success) {
                    showToast(res.message || `Rev. NO updated to "${newRevNo}" successfully!`);
                    if (currentRecord) {
                        currentRecord.id = res.record_id || currentRecord.id;
                        currentRecord.rev_no = newRevNo;
                        currentRecord.drg_no = drgNo;
                        currentRecord.available_revisions = res.available_revisions || currentRecord.available_revisions;
                    }
                    if (res.available_revisions) {
                        updateRevDatalist(res.available_revisions);
                    }
                    loadAllTechnicalData();
                } else {
                    showToast(res.error || 'Failed to update Rev. NO.', true);
                }
            } catch (err) {
                console.error(err);
                showToast('Network error while updating Rev. NO.', true);
            } finally {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            }
        }

        // Listen for picking an existing revision from datalist
        document.getElementById('rev_no').addEventListener('input', (e) => {
            const val = e.target.value.trim();
            if (currentRecord && currentRecord.available_revisions) {
                const match = currentRecord.available_revisions.find(r => r.rev_no.toLowerCase() === val.toLowerCase());
                if (match && match.rev_no !== currentRecord.rev_no) {
                    loadTechnicalData(true);
                }
            }
        });

        // Update single document row UI
        function updateDocRowUI(docType, docInfo) {
            const statusBox = document.getElementById('status_' + docType);
            const btnPrint = document.getElementById('btn_print_' + docType);
            const btnView = document.getElementById('btn_view_' + docType);
            const btnUpload = document.getElementById('btn_upload_' + docType);
            const btnDelete = document.getElementById('btn_delete_' + docType);

            if (docInfo && docInfo.has_file) {
                statusBox.innerHTML = `
                    <span class="badge-file-present">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                        <strong>${escapeHtml(docInfo.filename)}</strong> (${docInfo.size})
                        <small style="opacity: 0.8; margin-left: 4px;">• ${docInfo.uploaded_at}</small>
                    </span>
                `;
                btnPrint.disabled = false;
                btnView.disabled = false;
                if (btnDelete) btnDelete.disabled = false;
                
                // Toggle upload button to "Update" mode
                btnUpload.className = 'btn-tech btn-update';
                btnUpload.disabled = false;
                const uploadLabel = btnUpload.querySelector('.upload-btn-label');
                if (uploadLabel) {
                    uploadLabel.textContent = 'Update';
                } else {
                    btnUpload.innerHTML = `
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                        <span class="upload-btn-label">Update</span>
                    `;
                }
            } else {
                statusBox.innerHTML = '<span class="badge-file-empty">No document uploaded</span>';
                btnPrint.disabled = true;
                btnView.disabled = true;
                if (btnDelete) btnDelete.disabled = true;
                
                // Toggle button to "Upload" mode
                btnUpload.className = 'btn-tech btn-upload-new';
                btnUpload.disabled = false;
                const uploadLabel = btnUpload.querySelector('.upload-btn-label');
                if (uploadLabel) {
                    uploadLabel.textContent = 'Upload';
                } else {
                    btnUpload.innerHTML = `
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                        <span class="upload-btn-label">Upload</span>
                    `;
                }
            }
        }

        // Reset rows to initial state
        function resetAllRows() {
            docTypes.forEach(type => {
                updateDocRowUI(type, { has_file: false });
            });
            const btnAll = document.getElementById('btn_delete_entire_record');
            if (btnAll) btnAll.style.display = 'none';
        }

        let currentModalDoc = null;

        // View PDF action (opens in responsive modal viewer)
        function actionView(docType) {
            const itemNo = document.getElementById('item_no').value.trim();
            const drgNo = document.getElementById('drg_no').value.trim();
            const revNo = document.getElementById('rev_no').value.trim();

            currentModalDoc = { itemNo, drgNo, revNo, docType, recordId: currentRecord?.id || 0 };

            const url = `api/view_technical_document.php?item_no=${encodeURIComponent(itemNo)}&drg_no=${encodeURIComponent(drgNo)}&rev_no=${encodeURIComponent(revNo)}&doc_type=${encodeURIComponent(docType)}&action=view`;
            
            document.getElementById('pdfModalLabel').textContent = `${docTitles[docType]} — ${itemNo} ${drgNo ? '(' + drgNo + ')' : ''}`;
            const iframe = document.getElementById('pdfViewerIframe');
            iframe.src = url;
            const btnModalDel = document.getElementById('btn_modal_delete');
            if (btnModalDel) btnModalDel.style.display = 'inline-flex';
            document.getElementById('pdfModal').classList.add('show');
        }

        // Close modal
        function closePdfModal() {
            document.getElementById('pdfModal').classList.remove('show');
            document.getElementById('pdfViewerIframe').src = 'about:blank';
            currentModalDoc = null;
            const btnModalDel = document.getElementById('btn_modal_delete');
            if (btnModalDel) btnModalDel.style.display = 'none';
        }

        // Print from modal iframe
        function printModalIframe() {
            const iframe = document.getElementById('pdfViewerIframe');
            try {
                iframe.contentWindow.focus();
                iframe.contentWindow.print();
            } catch (e) {
                // Fallback direct open for print
                window.open(iframe.src, '_blank');
            }
        }

        // Direct Print action button
        function actionPrint(docType) {
            const itemNo = document.getElementById('item_no').value.trim();
            const drgNo = document.getElementById('drg_no').value.trim();
            const revNo = document.getElementById('rev_no').value.trim();

            const url = `api/view_technical_document.php?item_no=${encodeURIComponent(itemNo)}&drg_no=${encodeURIComponent(drgNo)}&rev_no=${encodeURIComponent(revNo)}&doc_type=${encodeURIComponent(docType)}&action=print`;
            
            // Open clean printable window
            const printWin = window.open(url, '_blank');
            if (printWin) {
                printWin.focus();
            }
        }

        // Escape HTML helper
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Close modal on Escape key or clicking outside
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closePdfModal();
        });
        document.getElementById('pdfModal').addEventListener('click', (e) => {
            if (e.target === document.getElementById('pdfModal')) closePdfModal();
        });

        // Keyframe animation for spinner
        const styleSheet = document.createElement("style");
        styleSheet.innerText = "@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }";
        document.head.appendChild(styleSheet);

        // ==========================================
        // ALL UPLOADED DATA OVERVIEW FUNCTIONS
        // ==========================================

        // Fetch all technical data records grouped by item & rev
        async function loadAllTechnicalData(forceReload = false) {
            try {
                const response = await fetch('api/get_all_technical_data.php');
                const res = await response.json();
                if (res.success) {
                    allRecordsData = res.records || [];

                    // Header counts
                    const hdrItems = document.getElementById('hdr_total_items');
                    const hdrDocs = document.getElementById('hdr_total_docs');
                    const hdrRecords = document.getElementById('hdr_total_records');
                    const footerRecords = document.getElementById('footer_records_count');
                    if (hdrItems) hdrItems.textContent = res.total_items || res.total_records;
                    if (hdrDocs) hdrDocs.textContent = res.total_docs;
                    if (hdrRecords) hdrRecords.textContent = res.total_records || res.total_items;
                    if (footerRecords) footerRecords.textContent = res.total_records || res.total_items;

                    // KPI cards
                    const kpiItems = document.getElementById('kpi_total_items');
                    const kpiDocs = document.getElementById('kpi_total_docs');
                    const kpiComplete = document.getElementById('kpi_complete_items');
                    if (kpiItems) kpiItems.textContent = res.total_items || res.total_records;
                    if (kpiDocs) kpiDocs.textContent = res.total_docs;
                    if (kpiComplete) kpiComplete.textContent = res.complete_items;

                    filterOverviewTable();
                    if (forceReload) {
                        showToast('Overview data refreshed.');
                    }
                } else {
                    console.error('Failed to load overview records:', res.error);
                }
            } catch (err) {
                console.error('Error in loadAllTechnicalData:', err);
            }
        }

        // Filter overview table based on search input & status dropdown
        function filterOverviewTable() {
            const searchInput = (document.getElementById('overview_search_input')?.value || '').toLowerCase().trim();
            const statusFilter = document.getElementById('overview_filter_status')?.value || 'all';

            const filtered = allRecordsData.filter(r => {
                // Status filtering
                if (statusFilter === 'complete' && r.uploaded_count < 6) return false;
                if (statusFilter === 'incomplete' && r.uploaded_count === 6) return false;
                if (statusFilter === 'has_drg' && (!r.documents.drawing || !r.documents.drawing.has_file)) return false;
                if (statusFilter === 'has_final' && (!r.documents.final_inspection_report || !r.documents.final_inspection_report.has_file)) return false;
                if (statusFilter === 'has_pm' && (!r.documents.pm_drawing || !r.documents.pm_drawing.has_file)) return false;

                // Search query
                if (!searchInput) return true;
                const matchItem = (r.item_no || '').toLowerCase().includes(searchInput);
                const matchCust = (r.customer_code || '').toLowerCase().includes(searchInput);
                const matchDetails = (r.item_details || '').toLowerCase().includes(searchInput);
                const matchDrg = (r.drg_no || '').toLowerCase().includes(searchInput);
                const matchRev = (r.rev_no || '').toLowerCase().includes(searchInput);
                const matchFiles = Object.values(r.documents || {}).some(d => (d.filename || '').toLowerCase().includes(searchInput));

                return matchItem || matchCust || matchDetails || matchDrg || matchRev || matchFiles;
            });

            renderOverviewTable(filtered);
        }

        // Render master overview table divided by Item No.
        function renderOverviewTable(records) {
            const tbody = document.getElementById('allTechnicalDataBody');
            if (!tbody) return;

            if (!records || records.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 3rem; color: var(--text-muted);">
                            <div style="font-size: 1.05rem; font-weight: 500; margin-bottom: 0.35rem;">No technical data records found</div>
                            <span style="font-size: 0.85rem;">Try modifying your search or upload new technical data.</span>
                        </td>
                    </tr>
                `;
                return;
            }

            let html = '';
            records.forEach((r, idx) => {
                let badgeClass = 'badge-completion low';
                let badgeText = `${r.uploaded_count}/6`;
                if (r.uploaded_count === 6) {
                    badgeClass = 'badge-completion full';
                    badgeText = '&#10003; 6/6 Full';
                } else if (r.uploaded_count > 0) {
                    badgeClass = 'badge-completion partial';
                }

                // Render 6 document chips
                let docChips = '';
                docTypes.forEach(t => {
                    const doc = (r.documents && r.documents[t]) ? r.documents[t] : { has_file: false };
                    const label = shortDocTitles[t] || t;
                    if (doc.has_file) {
                        const safeItem = escapeHtml(r.item_no);
                        const safeDrg = escapeHtml(r.drg_no || '');
                        const safeRev = escapeHtml(r.rev_no || '');
                        const safeFilename = escapeHtml(doc.filename || '');
                        const tooltip = `View ${safeFilename} (${doc.size})`;
                        docChips += `
                            <button type="button" class="doc-badge-chip present" onclick="actionViewWithParams('${safeItem}', '${safeDrg}', '${safeRev}', '${t}')" title="${tooltip}">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                                <span>${label}</span>
                            </button>
                        `;
                    } else {
                        docChips += `
                            <span class="doc-badge-chip missing" title="${label}: Not uploaded">
                                <span>${label}</span>
                            </span>
                        `;
                    }
                });

                const safeItemNo = escapeHtml(r.item_no);
                const safeCustCode = escapeHtml(r.customer_code || '');
                const safeDrgNo = escapeHtml(r.drg_no || '');
                const safeRevNo = escapeHtml(r.rev_no || '');

                html += `
                    <tr>
                        <td style="color: var(--text-muted); font-weight: 500;">${idx + 1}</td>
                        <td>
                            <strong style="color: var(--primary); font-size: 0.95rem;">${safeItemNo}</strong>
                        </td>
                        <td>
                            ${safeCustCode ? `<span style="font-family: monospace; font-weight: 600; background: rgba(99, 102, 241, 0.08); padding: 3px 7px; border-radius: 4px; font-size: 0.85rem; color: var(--text-main);">${safeCustCode}</span>` : '<span style="color:var(--text-muted);">—</span>'}
                        </td>
                        <td style="max-width: 250px; font-size: 0.85rem; color: var(--text-muted);" title="${escapeHtml(r.item_details || '')}">
                            ${escapeHtml(r.item_details || '—')}
                        </td>
                        <td style="font-size: 0.875rem; font-weight: 500;">
                            ${safeDrgNo ? safeDrgNo : '<span style="color:var(--text-muted);">—</span>'}
                        </td>
                        <td>
                            ${safeRevNo ? `<span style="font-family: monospace; font-weight: 700; background: rgba(99, 102, 241, 0.08); padding: 3px 7px; border-radius: 4px; font-size: 0.85rem; color: var(--text-main);">${safeRevNo}</span>` : '<span style="color:var(--text-muted);">—</span>'}
                        </td>
                        <td>
                            <div style="display: flex; flex-wrap: wrap; gap: 3px;">
                                ${docChips}
                            </div>
                        </td>
                        <td>
                            <span class="${badgeClass}">${badgeText}</span>
                        </td>
                        <td style="text-align: center; white-space: nowrap;">
                            <div style="display: inline-flex; align-items: center; gap: 0.4rem;">
                                <button type="button" class="btn-tech btn-view" style="padding: 0.4rem 0.75rem; font-size: 0.8rem;" onclick="loadItemIntoEditor('${safeItemNo}', '${safeDrgNo}', '${safeRevNo}', '${safeCustCode}')" title="Edit / change files for ${safeItemNo}">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                    <span>Edit / Change</span>
                                </button>
                                <button type="button" class="btn-tech btn-delete" style="padding: 0.4rem 0.75rem; font-size: 0.8rem;" onclick="deleteTechnicalRecord(${r.id}, '${safeItemNo}', '${safeRevNo}')" title="Delete record for ${safeItemNo}">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                    <span>Delete</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            });

            tbody.innerHTML = html;
        }

        // View PDF action with specific item parameters (from overview table)
        function actionViewWithParams(itemNo, drgNo, revNo, docType) {
            currentModalDoc = { itemNo, drgNo, revNo, docType };

            const url = `api/view_technical_document.php?item_no=${encodeURIComponent(itemNo)}&drg_no=${encodeURIComponent(drgNo)}&rev_no=${encodeURIComponent(revNo)}&doc_type=${encodeURIComponent(docType)}&action=view`;
            const label = docTitles[docType] || docType;
            document.getElementById('pdfModalLabel').textContent = `${label} — ${itemNo} ${drgNo ? '(' + drgNo + ')' : ''} ${revNo ? '[Rev: ' + revNo + ']' : ''}`;
            const iframe = document.getElementById('pdfViewerIframe');
            iframe.src = url;
            const btnModalDel = document.getElementById('btn_modal_delete');
            if (btnModalDel) btnModalDel.style.display = 'inline-flex';
            document.getElementById('pdfModal').classList.add('show');
        }

        // Delete a single document (Drawing, Sample approval, Inprocess, Final Inspection, or Proof machining)
        async function actionDeleteDoc(docType) {
            const itemNo = document.getElementById('item_no').value.trim();
            const drgNo = document.getElementById('drg_no').value.trim();
            const revNo = document.getElementById('rev_no').value.trim();
            const title = docTitles[docType] || docType;

            if (!confirm(`Are you sure you want to delete ${title} for Item "${itemNo}"${revNo ? ' (Rev: ' + revNo + ')' : ''}?\n\nThis uploaded PDF will be permanently removed.`)) {
                return;
            }

            const btnDelete = document.getElementById('btn_delete_' + docType);
            const originalHtml = btnDelete ? btnDelete.innerHTML : '';
            if (btnDelete) {
                btnDelete.disabled = true;
                btnDelete.innerHTML = '<span class="spinner-border" style="width:12px;height:12px;border:2px solid currentColor;border-top-color:transparent;border-radius:50%;display:inline-block;animation:spin 0.6s linear infinite;"></span>';
            }

            try {
                const formData = new FormData();
                if (currentRecord && currentRecord.id) {
                    formData.append('record_id', currentRecord.id);
                }
                formData.append('item_no', itemNo);
                formData.append('drg_no', drgNo);
                formData.append('rev_no', revNo);
                formData.append('doc_type', docType);

                const response = await fetch('api/delete_technical_document.php', {
                    method: 'POST',
                    body: formData
                });
                const res = await response.json();

                if (res.success) {
                    showToast(`${title} deleted successfully.`);
                    updateDocRowUI(docType, { has_file: false });
                    if (currentRecord && currentRecord.documents && currentRecord.documents[docType]) {
                        currentRecord.documents[docType] = { has_file: false };
                    }
                    if (res.row_deleted) {
                        currentRecord = null;
                        const btnAll = document.getElementById('btn_delete_entire_record');
                        if (btnAll) btnAll.style.display = 'none';
                    } else {
                        const anyLeft = docTypes.some(t => currentRecord && currentRecord.documents && currentRecord.documents[t] && currentRecord.documents[t].has_file);
                        const btnAll = document.getElementById('btn_delete_entire_record');
                        if (btnAll) btnAll.style.display = anyLeft ? 'inline-flex' : 'none';
                    }
                    loadAllTechnicalData();
                } else {
                    showToast(res.error || `Failed to delete ${title}.`, true);
                    if (btnDelete) btnDelete.disabled = false;
                }
            } catch (err) {
                console.error(err);
                showToast(`Network error while deleting ${title}.`, true);
                if (btnDelete) btnDelete.disabled = false;
            } finally {
                if (btnDelete) btnDelete.innerHTML = originalHtml;
            }
        }

        // Delete document directly while previewing in Modal PDF Viewer
        async function actionDeleteModalDoc() {
            if (!currentModalDoc) return;
            const { itemNo, drgNo, revNo, docType, recordId } = currentModalDoc;
            const title = docTitles[docType] || docType;

            if (!confirm(`Are you sure you want to delete ${title} for Item "${itemNo}"${revNo ? ' (Rev: ' + revNo + ')' : ''}?\n\nThis uploaded PDF will be permanently removed.`)) {
                return;
            }

            try {
                const formData = new FormData();
                if (recordId) formData.append('record_id', recordId);
                formData.append('item_no', itemNo);
                formData.append('drg_no', drgNo || '');
                formData.append('rev_no', revNo || '');
                formData.append('doc_type', docType);

                const response = await fetch('api/delete_technical_document.php', {
                    method: 'POST',
                    body: formData
                });
                const res = await response.json();

                if (res.success) {
                    showToast(`${title} deleted successfully.`);
                    closePdfModal();
                    
                    const currentInput = document.getElementById('item_no')?.value.trim();
                    if (currentInput === itemNo) {
                        updateDocRowUI(docType, { has_file: false });
                        if (currentRecord && currentRecord.documents && currentRecord.documents[docType]) {
                            currentRecord.documents[docType] = { has_file: false };
                        }
                        const anyLeft = docTypes.some(t => currentRecord && currentRecord.documents && currentRecord.documents[t] && currentRecord.documents[t].has_file);
                        const btnAll = document.getElementById('btn_delete_entire_record');
                        if (btnAll) btnAll.style.display = anyLeft ? 'inline-flex' : 'none';
                    }
                    loadAllTechnicalData(true);
                } else {
                    showToast(res.error || `Failed to delete ${title}.`, true);
                }
            } catch (err) {
                console.error(err);
                showToast(`Network error while deleting ${title}.`, true);
            }
        }

        // Delete all uploaded data for currently selected item in Document Entry
        async function actionDeleteEntireRecord() {
            const itemNo = document.getElementById('item_no').value.trim();
            const revNo = document.getElementById('rev_no').value.trim();
            const recId = currentRecord?.id || 0;

            if (!itemNo) {
                showToast('Please select an Item No. first.', true);
                return;
            }

            await deleteTechnicalRecord(recId, itemNo, revNo);
        }

        // Load item into single item entry editor to view or change data
        function loadItemIntoEditor(itemNo, drgNo, revNo, customerCode = '') {
            switchTechView('entry');
            document.getElementById('item_no').value = itemNo;
            document.getElementById('customer_code').value = customerCode;
            document.getElementById('drg_no').value = drgNo;
            document.getElementById('rev_no').value = revNo;
            loadTechnicalData(true);
            showToast(`Loaded ${itemNo} into Document Entry. You can change or upload files below.`);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        // Delete a technical data record with confirmation
        async function deleteTechnicalRecord(id, itemNo, revNo) {
            const revText = revNo ? ` (Rev: ${revNo})` : '';
            if (!confirm(`Are you sure you want to delete technical data for Item "${itemNo}"${revText}?\n\nThis will permanently delete this record and all associated uploaded files.`)) {
                return;
            }

            try {
                const formData = new FormData();
                formData.append('record_id', id);

                const response = await fetch('api/delete_technical_record.php', {
                    method: 'POST',
                    body: formData
                });
                const res = await response.json();

                if (res.success) {
                    showToast(res.message || 'Record deleted successfully.');
                    loadAllTechnicalData(true);
                    if (currentRecord && currentRecord.id == id) {
                        resetAllRows();
                        document.getElementById('item_no').value = '';
                        document.getElementById('customer_code').value = '';
                        document.getElementById('drg_no').value = '';
                        document.getElementById('rev_no').value = '';
                        document.getElementById('item_details_text').textContent = 'Please select an Item No. above to view details.';
                        currentRecord = null;
                    }
                } else {
                    showToast(res.error || 'Failed to delete record.', true);
                }
            } catch (err) {
                console.error('Delete error:', err);
                showToast('Network error while deleting record.', true);
            }
        }

        // Initialize header counts and data on load
        document.addEventListener('DOMContentLoaded', () => {
            loadAllTechnicalData();
        });
        // Immediate call in case DOMContentLoaded already fired
        loadAllTechnicalData();
    </script>
</body>
</html>