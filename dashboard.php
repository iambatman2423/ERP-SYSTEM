<?php
require_once 'inc/auth.php';
requireLogin();
require_once(__DIR__ . '/inc/config/constants.php');
require_once(__DIR__ . '/inc/config/db.php');

$db = getDBConnection();

// ==========================================
// 1. KPI & OVERVIEW METRICS (Live from DB)
// ==========================================

// A. Item Master Catalog Counts by Module
$sqlModuleCounts = "SELECT module, COUNT(*) as count FROM erp_item_input GROUP BY module";
$stmtModule = executeQuery($sqlModuleCounts);
$moduleCountsResult = fetchResults($stmtModule);

$moduleLabels = [];
$moduleData = [];
$totalItems = 0;

$moduleMapping = [
    'forging' => 'Forging',
    'raw_material' => 'Raw Material',
    'casting' => 'Casting',
    'ring_rolling' => 'Ring Rolling'
];

$rawModuleCounts = ['forging' => 0, 'raw_material' => 0, 'casting' => 0, 'ring_rolling' => 0];

foreach ($moduleCountsResult as $row) {
    $mKey = strtolower(trim($row['module']));
    $cnt = (int)$row['count'];
    if (isset($rawModuleCounts[$mKey])) {
        $rawModuleCounts[$mKey] = $cnt;
    }
    $totalItems += $cnt;
}

foreach ($moduleMapping as $key => $label) {
    $moduleLabels[] = $label;
    $moduleData[] = $rawModuleCounts[$key] ?? 0;
}

// B. Production State Stats (Batches, Good, Rejects, Machines)
$sqlProdStats = "SELECT 
    COUNT(*) as total_batches,
    COALESCE(SUM(batch_qty), 0) as total_batch_qty,
    COALESCE(SUM(remaining_qty), 0) as total_remaining_qty,
    COALESCE(SUM(cnc1_qty), 0) as cnc1_good,
    COALESCE(SUM(cnc1_reject), 0) as cnc1_reject,
    COALESCE(SUM(cnc2_qty), 0) as cnc2_good,
    COALESCE(SUM(cnc2_reject), 0) as cnc2_reject,
    COALESCE(SUM(cnc3_qty), 0) as cnc3_good,
    COALESCE(SUM(cnc3_reject), 0) as cnc3_reject,
    COALESCE(SUM(cnc4_qty), 0) as cnc4_good,
    COALESCE(SUM(cnc4_reject), 0) as cnc4_reject,
    COALESCE(SUM(vmc1_qty), 0) as vmc1_good,
    COALESCE(SUM(vmc1_reject), 0) as vmc1_reject,
    COALESCE(SUM(vmc2_qty), 0) as vmc2_good,
    COALESCE(SUM(vmc2_reject), 0) as vmc2_reject,
    COALESCE(SUM(vmc3_qty), 0) as vmc3_good,
    COALESCE(SUM(vmc3_reject), 0) as vmc3_reject
FROM state_wise_status";
$stmtProd = executeQuery($sqlProdStats);
$prodStats = fetchResults($stmtProd)[0] ?? [];

$kpiActiveBatches = (int)($prodStats['total_batches'] ?? 0);
$kpiTotalBatchQty = (int)($prodStats['total_batch_qty'] ?? 0);

$cncGoodTotal = (int)$prodStats['cnc1_good'] + (int)$prodStats['cnc2_good'] + (int)$prodStats['cnc3_good'] + (int)$prodStats['cnc4_good'];
$cncRejectTotal = (int)$prodStats['cnc1_reject'] + (int)$prodStats['cnc2_reject'] + (int)$prodStats['cnc3_reject'] + (int)$prodStats['cnc4_reject'];

$vmcGoodTotal = (int)$prodStats['vmc1_good'] + (int)$prodStats['vmc2_good'] + (int)$prodStats['vmc3_good'];
$vmcRejectTotal = (int)$prodStats['vmc1_reject'] + (int)$prodStats['vmc2_reject'] + (int)$prodStats['vmc3_reject'];

$kpiTotalGood = $cncGoodTotal + $vmcGoodTotal;
$kpiTotalReject = $cncRejectTotal + $vmcRejectTotal;
$kpiYield = ($kpiTotalGood + $kpiTotalReject) > 0 ? round(($kpiTotalGood / ($kpiTotalGood + $kpiTotalReject)) * 100, 1) : 100;
$kpiRejectRate = ($kpiTotalGood + $kpiTotalReject) > 0 ? round(($kpiTotalReject / ($kpiTotalGood + $kpiTotalReject)) * 100, 2) : 0;

// C. Casting & Forging Orders Stats
$sqlOrderStats = "SELECT 
    COUNT(*) as total_orders,
    COALESCE(SUM(order_qty), 0) as total_order_qty,
    COALESCE(SUM(received_qty), 0) as total_received_qty,
    COALESCE(SUM(balance_qty), 0) as total_balance_qty,
    SUM(CASE WHEN balance_qty > 0 THEN 1 ELSE 0 END) as pending_orders
FROM casting_forging_orders";
$stmtOrder = executeQuery($sqlOrderStats);
$orderStats = fetchResults($stmtOrder)[0] ?? [];

$kpiPendingOrders = (int)($orderStats['pending_orders'] ?? 0);
$kpiBalanceQty = (float)($orderStats['total_balance_qty'] ?? 0);

// ==========================================
// 2. RECENT ITEMS ADDED (Last 30 Days)
// ==========================================
$sqlRecentItems = "
    SELECT DATE(created_at) as create_date, module, COUNT(*) as count 
    FROM erp_item_input 
    WHERE created_at IS NOT NULL
    GROUP BY DATE(created_at), module 
    ORDER BY DATE(created_at) DESC 
    LIMIT 30
";
$stmtRecent = executeQuery($sqlRecentItems);
$recentItemsResult = fetchResults($stmtRecent);

$recentDates = [];
$recentFormattedDates = [];
$recentData = [
    'Forging' => [],
    'Raw Material' => [],
    'Casting' => [],
    'Ring Rolling' => []
];

$tempDateMap = [];
foreach ($recentItemsResult as $row) {
    $date = $row['create_date'];
    $mod = isset($moduleMapping[$row['module']]) ? $moduleMapping[$row['module']] : ucfirst($row['module']);
    
    if (!isset($tempDateMap[$date])) {
        $tempDateMap[$date] = ['Forging' => 0, 'Raw Material' => 0, 'Casting' => 0, 'Ring Rolling' => 0];
    }
    if (isset($tempDateMap[$date][$mod])) {
        $tempDateMap[$date][$mod] += (int)$row['count'];
    }
}

ksort($tempDateMap);
foreach ($tempDateMap as $date => $counts) {
    $recentDates[] = $date;
    $recentFormattedDates[] = date('d M', strtotime($date));
    $recentData['Forging'][] = $counts['Forging'];
    $recentData['Raw Material'][] = $counts['Raw Material'];
    $recentData['Casting'][] = $counts['Casting'];
    $recentData['Ring Rolling'][] = $counts['Ring Rolling'];
}

// ==========================================
// 3. SHOPFLOOR MACHINE PERFORMANCE DATA
// ==========================================
$machineLabels = ['CNC 1', 'CNC 2', 'CNC 3', 'CNC 4', 'VMC 1', 'VMC 2', 'VMC 3'];
$machineGoodData = [
    (int)$prodStats['cnc1_good'],
    (int)$prodStats['cnc2_good'],
    (int)$prodStats['cnc3_good'],
    (int)$prodStats['cnc4_good'],
    (int)$prodStats['vmc1_good'],
    (int)$prodStats['vmc2_good'],
    (int)$prodStats['vmc3_good']
];
$machineRejectData = [
    (int)$prodStats['cnc1_reject'],
    (int)$prodStats['cnc2_reject'],
    (int)$prodStats['cnc3_reject'],
    (int)$prodStats['cnc4_reject'],
    (int)$prodStats['vmc1_reject'],
    (int)$prodStats['vmc2_reject'],
    (int)$prodStats['vmc3_reject']
];

// ==========================================
// 4. RECENT ACTIVE PRODUCTION BATCHES
// ==========================================
$sqlRecentBatches = "
    SELECT id, item, jc_no, batch_qty, remaining_qty,
        (COALESCE(cnc1_qty,0) + COALESCE(cnc2_qty,0) + COALESCE(cnc3_qty,0) + COALESCE(cnc4_qty,0) + COALESCE(vmc1_qty,0) + COALESCE(vmc2_qty,0) + COALESCE(vmc3_qty,0)) as total_processed,
        (COALESCE(cnc1_reject,0) + COALESCE(cnc2_reject,0) + COALESCE(cnc3_reject,0) + COALESCE(cnc4_reject,0) + COALESCE(vmc1_reject,0) + COALESCE(vmc2_reject,0) + COALESCE(vmc3_reject,0)) as total_rejects
    FROM state_wise_status
    ORDER BY 
        CASE WHEN (COALESCE(cnc1_qty,0) + COALESCE(cnc2_qty,0) + COALESCE(cnc3_qty,0) + COALESCE(cnc4_qty,0) + COALESCE(vmc1_qty,0) + COALESCE(vmc2_qty,0) + COALESCE(vmc3_qty,0) + COALESCE(cnc1_reject,0) + COALESCE(cnc2_reject,0) + COALESCE(cnc3_reject,0) + COALESCE(cnc4_reject,0) + COALESCE(vmc1_reject,0) + COALESCE(vmc2_reject,0) + COALESCE(vmc3_reject,0)) > 0 THEN 0 ELSE 1 END,
        id DESC
    LIMIT 6
";
$stmtBatches = executeQuery($sqlRecentBatches);
$recentBatches = fetchResults($stmtBatches);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ERP System - Production Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="erp-styles.css?v=<?php echo time(); ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="erp-scripts.js?v=<?php echo time(); ?>"></script>
    <style>
        .kpi-link-card {
            text-decoration: none;
            color: inherit;
            display: flex;
            align-items: center;
            gap: 1.25rem;
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
            overflow: hidden;
        }
        .kpi-link-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px -10px rgba(0, 0, 0, 0.12);
            border-color: #cbd5e1;
        }
        .kpi-link-arrow {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--primary);
            opacity: 0;
            transform: translateX(-4px);
            transition: all 0.2s ease;
        }
        .kpi-link-card:hover .kpi-link-arrow {
            opacity: 1;
            transform: translateX(0);
        }
        .custom-legend-pill {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.45rem 0.65rem;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 0.78rem;
            font-weight: 600;
            color: #334155;
            transition: all 0.15s ease;
        }
        .custom-legend-pill:hover {
            background: #ffffff;
            border-color: #cbd5e1;
        }
        .custom-legend-pill .dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 6px;
        }
        .badge-soft-success {
            background: #d1fae5;
            color: #065f46;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        .badge-soft-warning {
            background: #fef3c7;
            color: #92400e;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        .badge-soft-danger {
            background: #fee2e2;
            color: #991b1b;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        .badge-soft-primary {
            background: #e0e7ff;
            color: #3730a3;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        .dash-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.85rem;
        }
        .dash-table th {
            background: #f8fafc;
            color: #64748b;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.72rem;
            letter-spacing: 0.4px;
            padding: 0.75rem 1rem;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }
        .dash-table td {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid #f1f5f9;
            color: #1e293b;
            vertical-align: middle;
        }
        .dash-table tbody tr:hover {
            background: #f8fafc;
        }
        .mini-progress-track {
            background: #e2e8f0;
            border-radius: 999px;
            height: 6px;
            width: 85px;
            overflow: hidden;
            display: inline-block;
            vertical-align: middle;
            margin-right: 6px;
        }
        .mini-progress-fill {
            height: 100%;
            background: #10b981;
            border-radius: 999px;
            transition: width 0.3s ease;
        }
        @media (max-width: 1024px) {
            .dash-two-col {
                grid-template-columns: 1fr !important;
            }
        }
        @media (max-width: 640px) {
            .dash-donut-card {
                height: auto !important;
                min-height: 0 !important;
            }
            .dash-bar-card {
                height: 310px !important;
            }
            .dash-donut-body {
                flex-direction: column !important;
                align-items: stretch !important;
            }
            .dash-donut-canvas-wrap {
                flex: none !important;
                height: 210px !important;
                width: 100% !important;
            }
            .dash-donut-legend {
                flex: none !important;
                display: grid !important;
                grid-template-columns: 1fr 1fr;
                gap: 0.5rem !important;
                width: 100%;
            }
            .dash-machine-chart-wrap {
                height: 240px !important;
            }
            .kpi-details div {
                white-space: normal !important;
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
                <a href="dashboard.php" class="sidebar-link active">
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
                <a href="erp_item_list.php?datatype=state_wise_status" class="sidebar-link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                    Production Status
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="app-main">
            <!-- Top Bar -->
            <header class="top-bar">
                <div class="top-bar-actions">
                    <span style="font-weight: 500;">
                        Good Morning, <?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?> 👋
                    </span>
                    <a href="logout.php" class="nav-btn logout-btn" title="Sign Out">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                    </a>
                </div>
            </header>

            <!-- 1. LIVE DYNAMIC KPI CARDS -->
            <div class="kpi-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 1.25rem; margin-bottom: 2rem;">
                
                <!-- Card 1: Item Catalog -->
                <a href="erp_item_input.php" class="kpi-card kpi-link-card">
                    <div class="kpi-icon indigo">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>
                    </div>
                    <div class="kpi-details" style="flex: 1;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <h3>Item Catalog</h3>
                            <span class="kpi-link-arrow">Master &rarr;</span>
                        </div>
                        <p style="margin: 0.2rem 0;"><?php echo number_format($totalItems); ?></p>
                        <div style="font-size: 0.74rem; color: var(--text-muted); white-space: nowrap;">
                            <?php echo "{$rawModuleCounts['raw_material']} Raw · {$rawModuleCounts['casting']} Cast · {$rawModuleCounts['forging']} Forge"; ?>
                        </div>
                    </div>
                </a>

                <!-- Card 2: Active Production Batches -->
                <a href="state_wise_status_input.php" class="kpi-card kpi-link-card">
                    <div class="kpi-icon green">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>
                    </div>
                    <div class="kpi-details" style="flex: 1;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <h3>Active Batches</h3>
                            <span class="kpi-link-arrow">Input &rarr;</span>
                        </div>
                        <p style="margin: 0.2rem 0;"><?php echo number_format($kpiActiveBatches); ?> <span style="font-size: 0.85rem; font-weight: 500; color: var(--text-muted);">JCs</span></p>
                        <div style="font-size: 0.74rem; color: var(--text-muted);">
                            <?php echo number_format($kpiTotalBatchQty); ?> pcs total batch volume
                        </div>
                    </div>
                </a>

                <!-- Card 3: Shopfloor Machined Output -->
                <a href="erp_item_list.php?datatype=state_wise_status" class="kpi-card kpi-link-card">
                    <div class="kpi-icon amber">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path></svg>
                    </div>
                    <div class="kpi-details" style="flex: 1;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <h3>Machined Output</h3>
                            <span class="kpi-link-arrow">View &rarr;</span>
                        </div>
                        <p style="margin: 0.2rem 0;"><?php echo number_format($kpiTotalGood); ?> <span style="font-size: 0.85rem; font-weight: 500; color: var(--text-muted);">pcs</span></p>
                        <div style="font-size: 0.74rem; display: flex; align-items: center; gap: 0.4rem;">
                            <span style="color: #ef4444; font-weight: 600;"><?php echo $kpiTotalReject; ?> Rejects</span>
                            <span style="color: #94a3b8;">·</span>
                            <span style="color: #10b981; font-weight: 600;"><?php echo $kpiYield; ?>% Yield</span>
                        </div>
                    </div>
                </a>

                <!-- Card 4: Pending Casting & Forging Orders -->
                <a href="casting_forging_orders.php" class="kpi-card kpi-link-card">
                    <div class="kpi-icon red">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    </div>
                    <div class="kpi-details" style="flex: 1;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <h3>Pending Orders</h3>
                            <span class="kpi-link-arrow">Orders &rarr;</span>
                        </div>
                        <p style="margin: 0.2rem 0;"><?php echo number_format($kpiPendingOrders); ?> <span style="font-size: 0.85rem; font-weight: 500; color: var(--text-muted);">Active</span></p>
                        <div style="font-size: 0.74rem; color: #ef4444; font-weight: 600;">
                            <?php echo number_format($kpiBalanceQty); ?> pcs balance awaiting
                        </div>
                    </div>
                </a>

            </div>

            <!-- 2. MAIN ANALYTICS ROW -->
            <div class="dash-two-col" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 2rem;">
                
                <!-- Chart 1: Products by Module (Enhanced Donut) -->
                <div class="dash-donut-card" style="background: var(--card-bg); border-radius: 16px; padding: 1.5rem; border: 1px solid var(--input-border); box-shadow: var(--shadow-md); height: 410px; display: flex; flex-direction: column;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                        <h2 style="font-size: 1.1rem; font-weight: 700; color: var(--text-main); margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2"><path d="M21.21 15.89A10 10 0 1 1 8 2.83"></path><path d="M22 12A10 10 0 0 0 12 2v10z"></path></svg>
                            Catalog by Module
                        </h2>
                        <span style="font-size: 0.78rem; font-weight: 600; color: var(--text-muted); background: #f1f5f9; padding: 2px 8px; border-radius: 6px;">
                            <?php echo number_format($totalItems); ?> Total
                        </span>
                    </div>

                    <div class="dash-donut-body" style="display: flex; align-items: center; flex: 1; min-height: 0; gap: 1rem;">
                        <div class="dash-donut-canvas-wrap" style="flex: 1.2; position: relative; height: 100%;">
                            <canvas id="modulePieChart"></canvas>
                        </div>
                        <div class="dash-donut-legend" style="flex: 0.8; display: flex; flex-direction: column; gap: 0.5rem; justify-content: center;">
                            <?php
                            $colorsMap = [
                                'Forging' => '#6366f1',
                                'Raw Material' => '#10b981',
                                'Casting' => '#f59e0b',
                                'Ring Rolling' => '#ec4899'
                            ];
                            foreach ($moduleMapping as $mKey => $mName):
                                $cnt = $rawModuleCounts[$mKey] ?? 0;
                                $pct = $totalItems > 0 ? round(($cnt / $totalItems) * 100, 1) : 0;
                                $color = $colorsMap[$mName] ?? '#94a3b8';
                            ?>
                            <div class="custom-legend-pill">
                                <div>
                                    <span class="dot" style="background: <?php echo $color; ?>;"></span>
                                    <span><?php echo $mName; ?></span>
                                </div>
                                <div style="display: flex; align-items: center; gap: 0.35rem;">
                                    <strong><?php echo number_format($cnt); ?></strong>
                                    <span style="color: #94a3b8; font-size: 0.7rem;">(<?php echo $pct; ?>%)</span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Chart 2: Recent Items Added (Cleaned Date Labels) -->
                <div class="dash-bar-card" style="background: var(--card-bg); border-radius: 16px; padding: 1.5rem; border: 1px solid var(--input-border); box-shadow: var(--shadow-md); height: 410px; display: flex; flex-direction: column;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                        <h2 style="font-size: 1.1rem; font-weight: 700; color: var(--text-main); margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg>
                            Recent Item Registrations
                        </h2>
                        <span style="font-size: 0.78rem; color: var(--text-muted);">Last 30 Days Activity</span>
                    </div>
                    <div style="flex-grow: 1; position: relative; width: 100%; min-height: 0;">
                        <canvas id="recentBarChart"></canvas>
                    </div>
                </div>

            </div>

            <!-- 3. SHOPFLOOR MACHINE PERFORMANCE & REJECTIONS (Replaces duplicate line chart) -->
            <div style="background: var(--card-bg); border-radius: 16px; padding: 1.5rem; border: 1px solid var(--input-border); box-shadow: var(--shadow-md); margin-bottom: 2rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.75rem;">
                    <div>
                        <h2 style="font-size: 1.15rem; font-weight: 700; color: var(--text-main); margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                            Shopfloor Machine Operations &amp; Quality Analysis
                        </h2>
                        <p style="font-size: 0.8rem; color: var(--text-muted); margin: 0.2rem 0 0 0;">
                            Good Machined pieces vs. Rejection breakdown across CNC 1–4 and VMC 1–3
                        </p>
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.65rem;">
                        <span class="badge-soft-success" style="font-size: 0.78rem; padding: 4px 10px;">
                            Total Output: <?php echo number_format($kpiTotalGood); ?> pcs
                        </span>
                        <span class="badge-soft-danger" style="font-size: 0.78rem; padding: 4px 10px;">
                            Total Defects: <?php echo number_format($kpiTotalReject); ?> pcs (<?php echo $kpiRejectRate; ?>%)
                        </span>
                    </div>
                </div>

                <div class="dash-machine-chart-wrap" style="height: 320px; position: relative; width: 100%;">
                    <canvas id="machinePerfChart"></canvas>
                </div>
            </div>

            <!-- 4. RECENT PRODUCTION BATCHES & QUICK ACTIONS TABLE -->
            <div style="background: var(--card-bg); border-radius: 16px; padding: 1.5rem; border: 1px solid var(--input-border); box-shadow: var(--shadow-md); margin-bottom: 2.5rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 0.75rem;">
                    <div>
                        <h2 style="font-size: 1.15rem; font-weight: 700; color: var(--text-main); margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>
                            Recent Active Batches &amp; Shopfloor Progress
                        </h2>
                        <p style="font-size: 0.8rem; color: var(--text-muted); margin: 0.2rem 0 0 0;">
                            Top active job cards with real-time machining completion rates
                        </p>
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                        <a href="erp_item_input.php" class="nav-btn" style="padding: 0.45rem 0.85rem; font-size: 0.78rem; background: var(--input-bg); border: 1px solid var(--input-border); color: var(--text-main); border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-flex; align-items: center; gap: 0.35rem;">
                            + New Item
                        </a>
                        <a href="state_wise_status_input.php" class="nav-btn" style="padding: 0.45rem 0.85rem; font-size: 0.78rem; background: var(--input-bg); border: 1px solid var(--input-border); color: var(--text-main); border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-flex; align-items: center; gap: 0.35rem;">
                            + New Batch
                        </a>
                        <a href="casting_forging_orders.php" class="nav-btn" style="padding: 0.45rem 0.85rem; font-size: 0.78rem; background: var(--input-bg); border: 1px solid var(--input-border); color: var(--text-main); border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-flex; align-items: center; gap: 0.35rem;">
                            + New Order
                        </a>
                        <a href="erp_item_list.php?datatype=state_wise_status" class="nav-btn" style="padding: 0.45rem 0.95rem; font-size: 0.78rem; background: var(--primary); color: #ffffff; border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-flex; align-items: center; gap: 0.35rem; border: none;">
                            View All Batches (<?php echo $kpiActiveBatches; ?>) &rarr;
                        </a>
                    </div>
                </div>

                <div style="overflow-x: auto;">
                    <table class="dash-table">
                        <thead>
                            <tr>
                                <th>Job Card No</th>
                                <th>Item Name</th>
                                <th style="text-align: center;">Batch Qty</th>
                                <th style="text-align: center;">Machined Good</th>
                                <th style="text-align: center;">Rejections</th>
                                <th style="text-align: center;">Remaining Bal</th>
                                <th>Completion</th>
                                <th style="text-align: center;">Status</th>
                                <th style="text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentBatches)): ?>
                                <tr>
                                    <td colspan="9" style="text-align: center; color: #94a3b8; padding: 2rem;">No active batches recorded yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recentBatches as $batch): 
                                    $bQty = (int)($batch['batch_qty'] ?? 0);
                                    $proc = (int)($batch['total_processed'] ?? 0);
                                    $rej = (int)($batch['total_rejects'] ?? 0);
                                    $rem = (int)($batch['remaining_qty'] ?? 0);
                                    $pct = $bQty > 0 ? min(100, round(($proc / $bQty) * 100)) : 0;
                                    
                                    if ($rem <= 0 && $bQty > 0) {
                                        $statusClass = 'badge-soft-success';
                                        $statusLabel = 'Completed';
                                    } elseif ($proc > 0 || $rej > 0) {
                                        $statusClass = 'badge-soft-warning';
                                        $statusLabel = 'In Progress';
                                    } else {
                                        $statusClass = 'badge-soft-primary';
                                        $statusLabel = 'Pending';
                                    }
                                ?>
                                <tr>
                                    <td>
                                        <span style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($batch['jc_no'] ?: 'N/A'); ?></span>
                                    </td>
                                    <td>
                                        <span style="font-weight: 600; color: #475569;"><?php echo htmlspecialchars($batch['item']); ?></span>
                                    </td>
                                    <td style="text-align: center; font-weight: 600;">
                                        <?php echo number_format($bQty); ?>
                                    </td>
                                    <td style="text-align: center; font-weight: 700; color: #059669;">
                                        <?php echo number_format($proc); ?>
                                    </td>
                                    <td style="text-align: center;">
                                        <?php if ($rej > 0): ?>
                                            <span class="badge-soft-danger"><?php echo $rej; ?> pcs</span>
                                        <?php else: ?>
                                            <span style="color: #94a3b8;">0</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align: center; font-weight: 600; color: #64748b;">
                                        <?php echo number_format($rem); ?>
                                    </td>
                                    <td>
                                        <div style="display: flex; align-items: center;">
                                            <div class="mini-progress-track">
                                                <div class="mini-progress-fill" style="width: <?php echo $pct; ?>%;"></div>
                                            </div>
                                            <span style="font-size: 0.75rem; font-weight: 700; color: #334155;"><?php echo $pct; ?>%</span>
                                        </div>
                                    </td>
                                    <td style="text-align: center;">
                                        <span class="<?php echo $statusClass; ?>"><?php echo $statusLabel; ?></span>
                                    </td>
                                    <td style="text-align: right;">
                                        <a href="erp_item_list.php?datatype=state_wise_status" style="font-size: 0.78rem; font-weight: 600; color: var(--primary); text-decoration: none; padding: 2px 6px; border-radius: 4px; background: #eef2ff;">
                                            Edit / View
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
        </main>
    </div>

    <script>
        // Data from PHP
        const totalItems = <?php echo (int)$totalItems; ?>;
        const moduleLabels = <?php echo json_encode($moduleLabels); ?>;
        const moduleData = <?php echo json_encode($moduleData); ?>;
        
        const recentDates = <?php echo json_encode(empty($recentFormattedDates) ? [date('d M')] : $recentFormattedDates); ?>;
        const recentFullDates = <?php echo json_encode(empty($recentDates) ? [date('Y-m-d')] : $recentDates); ?>;
        const recentDataForging = <?php echo json_encode(empty($recentData['Forging']) ? [0] : $recentData['Forging']); ?>;
        const recentDataRaw = <?php echo json_encode(empty($recentData['Raw Material']) ? [0] : $recentData['Raw Material']); ?>;
        const recentDataCasting = <?php echo json_encode(empty($recentData['Casting']) ? [0] : $recentData['Casting']); ?>;
        const recentDataRing = <?php echo json_encode(empty($recentData['Ring Rolling']) ? [0] : $recentData['Ring Rolling']); ?>;

        const machineLabels = <?php echo json_encode($machineLabels); ?>;
        const machineGoodData = <?php echo json_encode($machineGoodData); ?>;
        const machineRejectData = <?php echo json_encode($machineRejectData); ?>;

        // Common Chart.js options
        Chart.defaults.font.family = "'Inter', sans-serif";
        Chart.defaults.color = '#64748b';
        Chart.defaults.animation = {
            duration: 1000,
            easing: 'easeOutQuart'
        };
        
        // Colors for modules
        const chartColors = [
            'rgba(99, 102, 241, 0.9)',   // Indigo (Forging)
            'rgba(16, 185, 129, 0.9)',   // Emerald (Raw Material)
            'rgba(245, 158, 11, 0.9)',   // Amber (Casting)
            'rgba(236, 72, 153, 0.9)'    // Pink (Ring Rolling)
        ];

        // 1. Doughnut Chart (Products by Module) with Center Text
        const ctxPie = document.getElementById('modulePieChart').getContext('2d');
        new Chart(ctxPie, {
            type: 'doughnut',
            data: {
                labels: moduleLabels,
                datasets: [{
                    data: moduleData,
                    backgroundColor: chartColors,
                    borderColor: '#ffffff',
                    borderWidth: 3,
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false // Using custom clean legend pills on the right
                    },
                    tooltip: {
                        backgroundColor: 'rgba(17, 24, 39, 0.95)',
                        padding: 12,
                        cornerRadius: 8,
                        titleFont: { size: 13, weight: '700' },
                        bodyFont: { size: 13 },
                        callbacks: {
                            label: function(context) {
                                const val = context.raw || 0;
                                const pct = totalItems > 0 ? ((val / totalItems) * 100).toFixed(1) : 0;
                                return ` ${context.label}: ${val} items (${pct}%)`;
                            }
                        }
                    }
                },
                cutout: '72%'
            },
            plugins: [{
                id: 'centerTextPlugin',
                afterDraw: function(chart) {
                    const { ctx, chartArea } = chart;
                    if (!chartArea) return;
                    const centerX = (chartArea.left + chartArea.right) / 2;
                    const centerY = (chartArea.top + chartArea.bottom) / 2;
                    ctx.save();
                    
                    ctx.font = '700 1.6rem Inter, sans-serif';
                    ctx.fillStyle = '#0f172a';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.fillText(totalItems.toLocaleString(), centerX, centerY - 8);

                    ctx.font = '600 0.72rem Inter, sans-serif';
                    ctx.fillStyle = '#64748b';
                    ctx.letterSpacing = '0.5px';
                    ctx.fillText('TOTAL ITEMS', centerX, centerY + 16);
                    ctx.restore();
                }
            }]
        });

        // 2. Stacked Bar Chart (Recent Items Added with Human-Readable Dates)
        const ctxBar = document.getElementById('recentBarChart').getContext('2d');
        new Chart(ctxBar, {
            type: 'bar',
            data: {
                labels: recentDates,
                datasets: [
                    {
                        label: 'Raw Material',
                        data: recentDataRaw,
                        backgroundColor: chartColors[1],
                        borderRadius: 3
                    },
                    {
                        label: 'Casting',
                        data: recentDataCasting,
                        backgroundColor: chartColors[2],
                        borderRadius: 3
                    },
                    {
                        label: 'Forging',
                        data: recentDataForging,
                        backgroundColor: chartColors[0],
                        borderRadius: 3
                    },
                    {
                        label: 'Ring Rolling',
                        data: recentDataRing,
                        backgroundColor: chartColors[3],
                        borderRadius: 3
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 6, font: { size: 11, weight: '500' } }
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        backgroundColor: 'rgba(17, 24, 39, 0.95)',
                        padding: 12,
                        cornerRadius: 8,
                        callbacks: {
                            title: function(items) {
                                const idx = items[0].dataIndex;
                                return recentFullDates[idx] ? recentFullDates[idx] : items[0].label;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        stacked: true,
                        grid: { display: false },
                        ticks: {
                            font: { size: 11 },
                            maxRotation: 0,
                            autoSkip: true,
                            maxTicksLimit: 10
                        }
                    },
                    y: {
                        stacked: true,
                        grid: {
                            color: 'rgba(226, 232, 240, 0.6)',
                            drawBorder: false
                        },
                        ticks: { precision: 0, font: { size: 11 } }
                    }
                }
            }
        });

        // 3. Grouped Bar Chart (Shopfloor Machine Operations & Rejections)
        const ctxMachine = document.getElementById('machinePerfChart').getContext('2d');
        new Chart(ctxMachine, {
            type: 'bar',
            data: {
                labels: machineLabels,
                datasets: [
                    {
                        label: 'Good Machined (pcs)',
                        data: machineGoodData,
                        backgroundColor: 'rgba(79, 70, 229, 0.85)',
                        hoverBackgroundColor: 'rgba(79, 70, 229, 1)',
                        borderRadius: 6,
                        barPercentage: 0.65,
                        categoryPercentage: 0.8
                    },
                    {
                        label: 'Defect Rejections (pcs)',
                        data: machineRejectData,
                        backgroundColor: 'rgba(239, 68, 68, 0.85)',
                        hoverBackgroundColor: 'rgba(239, 68, 68, 1)',
                        borderRadius: 6,
                        barPercentage: 0.65,
                        categoryPercentage: 0.8
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 16,
                            font: { size: 12, weight: '600' }
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(17, 24, 39, 0.95)',
                        padding: 12,
                        cornerRadius: 8,
                        titleFont: { size: 13, weight: '700' },
                        bodyFont: { size: 13 },
                        callbacks: {
                            afterBody: function(items) {
                                const machineIndex = items[0].dataIndex;
                                const good = machineGoodData[machineIndex] || 0;
                                const rej = machineRejectData[machineIndex] || 0;
                                const tot = good + rej;
                                if (tot > 0) {
                                    const rate = ((rej / tot) * 100).toFixed(1);
                                    return `Defect Rate: ${rate}%`;
                                }
                                return 'No activity recorded';
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 12, weight: '600' }, color: '#334155' }
                    },
                    y: {
                        grid: {
                            color: 'rgba(226, 232, 240, 0.6)',
                            drawBorder: false
                        },
                        ticks: {
                            precision: 0,
                            font: { size: 11 }
                        },
                        title: {
                            display: true,
                            text: 'Volume (pcs)',
                            color: '#94a3b8',
                            font: { size: 11, weight: '500' }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>
