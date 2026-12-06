<?php
require_once 'inc/auth.php';
requireLogin();

require_once(__DIR__ . '/inc/config/constants.php');
require_once(__DIR__ . '/inc/config/db.php');

$isEdit = false;
$editItem = [];
$editParam = $_GET['edit_id'] ?? $_GET['id'] ?? null;
if ($editParam !== null && is_numeric($editParam)) {
    $editId = (int)$editParam;
    try {
        $db = getDBConnection();
        $stmt = executeQuery("SELECT * FROM erp_item_input WHERE id = ?", [$editId], "i");
        $results = fetchResults($stmt);
        if (count($results) > 0) {
            $isEdit = true;
            $editItem = $results[0];
        }
    } catch (Exception $e) {}
}

$batchQtySum = 0;
$remQtySum = 0;
$goodQtySum = 0;
$cncGoodSum = 0;
$vmcGoodSum = 0;
$cncRemSum = 0;
$vmcRemSum = 0;
$cnc1GoodSum = 0;
$cnc2GoodSum = 0;
$cnc3GoodSum = 0;
$cnc4GoodSum = 0;
$vmc1GoodSum = 0;
$vmc2GoodSum = 0;
$vmc3GoodSum = 0;
if ($isEdit) {
    try {
        $pName = $editItem['item_name'] ?? '';
        $pPart = $editItem['item_part_no'] ?? '';
        $stmtP = executeQuery("
            SELECT 
                SUM(batch_qty) as total_batch,
                SUM(remaining_qty) as total_rem,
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
                SUM(cnc1_qty + cnc2_qty + cnc3_qty + cnc4_qty + vmc1_qty + vmc2_qty + vmc3_qty) as total_good
            FROM state_wise_status
            WHERE item = ? OR item = ?
        ", [$pName, $pPart], "ss");
        $pRows = fetchResults($stmtP);
        if (!empty($pRows)) {
            $batchQtySum = (int)($pRows[0]['total_batch'] ?? 0);
            $remQtySum = (int)($pRows[0]['total_rem'] ?? 0);
            $cnc1GoodSum = (int)($pRows[0]['cnc1_good'] ?? 0);
            $cnc2GoodSum = (int)($pRows[0]['cnc2_good'] ?? 0);
            $cnc3GoodSum = (int)($pRows[0]['cnc3_good'] ?? 0);
            $cnc4GoodSum = (int)($pRows[0]['cnc4_good'] ?? 0);
            $vmc1GoodSum = (int)($pRows[0]['vmc1_good'] ?? 0);
            $vmc2GoodSum = (int)($pRows[0]['vmc2_good'] ?? 0);
            $vmc3GoodSum = (int)($pRows[0]['vmc3_good'] ?? 0);
            $cncGoodSum = (int)($pRows[0]['cnc_good'] ?? 0);
            $vmcGoodSum = (int)($pRows[0]['vmc_good'] ?? 0);
            $cncRemSum = (int)($pRows[0]['cnc_rem'] ?? 0);
            $vmcRemSum = (int)($pRows[0]['vmc_rem'] ?? 0);
            $goodQtySum = (int)($pRows[0]['total_good'] ?? 0);
        }
    } catch (Exception $e) {}
}
$remPctSum = $batchQtySum > 0 ? round(($remQtySum / $batchQtySum) * 100, 1) : 0;
$cncGoodPctSum = $batchQtySum > 0 ? round(($cncGoodSum / $batchQtySum) * 100, 1) : 0;
$vmcGoodPctSum = $batchQtySum > 0 ? round(($vmcGoodSum / $batchQtySum) * 100, 1) : 0;
$cncRemPctSum = $batchQtySum > 0 ? round(($cncRemSum / $batchQtySum) * 100, 1) : 0;
$vmcRemPctSum = $batchQtySum > 0 ? round(($vmcRemSum / $batchQtySum) * 100, 1) : 0;

$cncDistParts = [];
if ($cnc1GoodSum > 0) $cncDistParts[] = "CNC1: " . number_format($cnc1GoodSum);
if ($cnc2GoodSum > 0) $cncDistParts[] = "CNC2: " . number_format($cnc2GoodSum);
if ($cnc3GoodSum > 0) $cncDistParts[] = "CNC3: " . number_format($cnc3GoodSum);
if ($cnc4GoodSum > 0) $cncDistParts[] = "CNC4: " . number_format($cnc4GoodSum);
$cncDistStr = !empty($cncDistParts) ? implode(' • ', $cncDistParts) : ($cncGoodSum > 0 ? "CNC Good: " . number_format($cncGoodSum) : "CNC 1–4: 0");

$vmcDistParts = [];
if ($vmc1GoodSum > 0) $vmcDistParts[] = "VMC1: " . number_format($vmc1GoodSum);
if ($vmc2GoodSum > 0) $vmcDistParts[] = "VMC2: " . number_format($vmc2GoodSum);
if ($vmc3GoodSum > 0) $vmcDistParts[] = "VMC3: " . number_format($vmc3GoodSum);
$vmcDistStr = !empty($vmcDistParts) ? implode(' • ', $vmcDistParts) : ($vmcGoodSum > 0 ? "VMC Good: " . number_format($vmcGoodSum) : "VMC 1–3: 0");

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ERP System - <?= $isEdit ? 'Edit Item' : 'Input Item Details' ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="erp-styles.css?v=<?php echo time(); ?>">
    <script>
        const savedTheme = localStorage.getItem('erp-theme') || 'light';
        document.documentElement.setAttribute('data-theme', savedTheme);
    </script>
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
                <a href="erp_item_input.php" class="sidebar-link active">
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
        <div class="erp-header">
            <h1><?= $isEdit ? 'Edit Item Details' : 'Input Item Details' ?></h1>
            <p>Manage manufacturing items and modules</p>
        </div>

        <?php if (isset($_GET['status']) && $_GET['status'] === 'success'): ?>
            <div id="statusAlert" class="alert alert-success">
                Item details have been successfully saved!
            </div>
        <?php elseif (isset($_GET['status']) && $_GET['status'] === 'error'): ?>
            <div id="statusAlert" class="alert alert-error">
                <?php echo isset($_GET['message']) ? htmlspecialchars($_GET['message']) : 'An error occurred while saving the record. Please try again.'; ?>
            </div>
        <?php endif; ?>

        <script>
            setTimeout(function() {
                var alertBox = document.getElementById('statusAlert');
                if (alertBox) {
                    alertBox.style.transition = 'opacity 0.5s ease';
                    alertBox.style.opacity = '0';
                    setTimeout(function() {
                        alertBox.style.display = 'none';
                    }, 500);
                }
            }, 3000);
        </script>

        <form class="erp-form" action="insertErpItem.php" method="POST">
            <?php if ($isEdit): ?>
                <input type="hidden" name="id" value="<?= htmlspecialchars($editId) ?>">
            <?php endif; ?>
            
            <input type="hidden" name="id" value="<?= htmlspecialchars($editItem['id'] ?? '') ?>">
            <!-- Wizard Progress -->
            <div class="wizard-progress">
                <div class="wizard-progress-bar" id="wizardProgress" style="width: 0%;"></div>
                <div class="wizard-step-indicator active" id="indicator1" data-step="1">
                    <div class="wizard-step-circle">1</div>
                    <div class="wizard-step-label">Basic Info</div>
                </div>
                <div class="wizard-step-indicator" id="indicator2" data-step="2">
                    <div class="wizard-step-circle">2</div>
                    <div class="wizard-step-label">Material</div>
                </div>
                <div class="wizard-step-indicator" id="indicator3" data-step="3">
                    <div class="wizard-step-circle">3</div>
                    <div class="wizard-step-label">Machine</div>
                </div>
                <div class="wizard-step-indicator" id="indicator4" data-step="4">
                    <div class="wizard-step-circle">4</div>
                    <div class="wizard-step-label">Rates</div>
                </div>
                <div class="wizard-step-indicator" id="indicator5" data-step="5">
                    <div class="wizard-step-circle">5</div>
                    <div class="wizard-step-label">Review</div>
                </div>
            </div>

            <!-- Dedicated Top Display Box above Part Details (gold.docx metrics) -->
            <div id="inputPartSummaryBox" style="background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 55%, #312e81 100%); border-radius: 12px; padding: 1.15rem 1.4rem; color: #ffffff; box-shadow: 0 10px 25px -5px rgba(30, 27, 75, 0.25); border: 1px solid rgba(255, 255, 255, 0.12); margin-top: 1rem; margin-bottom: 1.5rem;">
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
                        <span style="font-size: 0.74rem; background: rgba(99, 102, 241, 0.25); border: 1px solid rgba(165, 180, 252, 0.3); padding: 3px 10px; border-radius: 20px; color: #e0e7ff; font-weight: 600;">
                            Line Bottleneck: <strong id="input_bottleneck_cap">—</strong>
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
                                    <span id="input_cnc_cycle_time">0</span> <span style="font-size: 0.72rem; font-weight: 500; color: #94a3b8;">sec</span>
                                </div>
                                <div style="font-size: 0.68rem; color: #cbd5e1; margin-top: 2px;" id="input_cnc_time_mins">0.0 min</div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-size: 0.65rem; color: #94a3b8; text-transform: uppercase; font-weight: 600;">CNC Shift Cap</div>
                                <div style="font-size: 1.35rem; font-weight: 800; color: #60a5fa; line-height: 1.15; margin-top: 2px;">
                                    <span id="input_cnc_capacity">—</span> <span style="font-size: 0.7rem; font-weight: 500; color: #93c5fd;">pcs</span>
                                </div>
                                <div style="font-size: 0.68rem; color: #93c5fd; margin-top: 2px;">36,000s / CNC sec</div>
                            </div>
                        </div>
                        <!-- CNC Good & Remaining Row inside Card -->
                        <div style="margin-top: 8px; padding-top: 6px; border-top: 1px solid rgba(255, 255, 255, 0.1); display: flex; justify-content: space-between; align-items: center; font-size: 0.72rem;">
                            <span style="color: #cbd5e1;">CNC Good: <strong id="input_cnc_card_good_qty" style="color: #67e8f9;"><?= number_format($cncGoodSum) ?></strong> pcs</span>
                            <span style="color: #cbd5e1;">CNC Rem: <strong style="color: #38bdf8;"><?= number_format($cncRemSum) ?></strong> pcs (<span><?= $cncRemPctSum ?>%</span>)</span>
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
                                    <span id="input_vmc_cycle_time">0</span> <span style="font-size: 0.72rem; font-weight: 500; color: #94a3b8;">sec</span>
                                </div>
                                <div style="font-size: 0.68rem; color: #cbd5e1; margin-top: 2px;" id="input_vmc_time_mins">0.0 min</div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-size: 0.65rem; color: #94a3b8; text-transform: uppercase; font-weight: 600;">VMC Shift Cap</div>
                                <div style="font-size: 1.35rem; font-weight: 800; color: #c084fc; line-height: 1.15; margin-top: 2px;">
                                    <span id="input_vmc_capacity">—</span> <span style="font-size: 0.7rem; font-weight: 500; color: #e9d5ff;">pcs</span>
                                </div>
                                <div style="font-size: 0.68rem; color: #e9d5ff; margin-top: 2px;">36,000s / VMC sec</div>
                            </div>
                        </div>
                        <!-- VMC Good & Remaining Row inside Card -->
                        <div style="margin-top: 8px; padding-top: 6px; border-top: 1px solid rgba(255, 255, 255, 0.1); display: flex; justify-content: space-between; align-items: center; font-size: 0.72rem;">
                            <span style="color: #cbd5e1;">VMC Good: <strong id="input_vmc_card_good_qty" style="color: #f0abfc;"><?= number_format($vmcGoodSum) ?></strong> pcs</span>
                            <span style="color: #cbd5e1;">VMC Rem: <strong style="color: #e879f9;"><?= number_format($vmcRemSum) ?></strong> pcs (<span><?= $vmcRemPctSum ?>%</span>)</span>
                        </div>
                    </div>
                </div>

                <!-- Row 2: Production Progress & Separate Remaining % Metrics -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.75rem;">
                    <!-- 1. Planned / Batch Qty -->
                    <div style="background: rgba(255, 255, 255, 0.08); backdrop-filter: blur(8px); border: 1px solid rgba(255, 255, 255, 0.12); border-radius: 10px; padding: 0.65rem 0.85rem;">
                        <div style="font-size: 0.67rem; font-weight: 600; color: #a5b4fc; text-transform: uppercase; letter-spacing: 0.05em;">Total Planned Qty</div>
                        <div style="font-size: 1.25rem; font-weight: 800; color: #ffffff; margin: 2px 0 1px 0;">
                            <span><?= $batchQtySum > 0 ? number_format($batchQtySum) : '0' ?></span> <span style="font-size: 0.72rem; font-weight: 500; color: #94a3b8;">pcs</span>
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
                                    <span id="input_cnc_good_pct" style="font-size: 0.58rem; color: #67e8f9; font-weight: 700;"><?= $cncGoodPctSum ?>%</span>
                                </div>
                                <div style="font-size: 1.15rem; font-weight: 800; color: #38bdf8; margin: 1px 0; line-height: 1.15;">
                                    <span id="input_cnc_good_qty"><?= number_format($cncGoodSum) ?></span> <span style="font-size: 0.65rem; font-weight: 500; color: #93c5fd;">pcs</span>
                                </div>
                                <div style="font-size: 0.58rem; color: #cbd5e1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" id="input_cnc_distribution" title="<?= htmlspecialchars($cncDistStr) ?>"><?= htmlspecialchars($cncDistStr) ?></div>
                            </div>

                            <!-- VMC Good Distribution -->
                            <div style="background: rgba(88, 28, 135, 0.35); border: 1px solid rgba(192, 132, 252, 0.3); border-radius: 7px; padding: 0.35rem 0.55rem;">
                                <div style="display:flex; justify-content:space-between; align-items:center;">
                                    <span style="font-size: 0.62rem; color: #d8b4fe; font-weight: 700; text-transform: uppercase;">VMC Good</span>
                                    <span id="input_vmc_good_pct" style="font-size: 0.58rem; color: #f0abfc; font-weight: 700;"><?= $vmcGoodPctSum ?>%</span>
                                </div>
                                <div style="font-size: 1.15rem; font-weight: 800; color: #e879f9; margin: 1px 0; line-height: 1.15;">
                                    <span id="input_vmc_good_qty"><?= number_format($vmcGoodSum) ?></span> <span style="font-size: 0.65rem; font-weight: 500; color: #e9d5ff;">pcs</span>
                                </div>
                                <div style="font-size: 0.58rem; color: #cbd5e1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" id="input_vmc_distribution" title="<?= htmlspecialchars($vmcDistStr) ?>"><?= htmlspecialchars($vmcDistStr) ?></div>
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
                            <span><?= $cncRemPctSum ?>%</span>
                        </div>
                        <div style="font-size: 0.68rem; color: #cbd5e1;"><span><?= number_format($cncRemSum) ?></span> pcs pending</div>
                    </div>

                    <!-- 4. VMC Remaining % (Separate) -->
                    <div style="background: rgba(88, 28, 135, 0.25); backdrop-filter: blur(8px); border: 1px solid rgba(192, 132, 252, 0.25); border-radius: 10px; padding: 0.65rem 0.85rem;">
                        <div style="font-size: 0.67rem; font-weight: 700; color: #d8b4fe; text-transform: uppercase; letter-spacing: 0.05em; display:flex; justify-content:space-between; align-items:center;">
                            <span>VMC Remaining %</span>
                            <span style="font-size:0.62rem; color:#e9d5ff; background:rgba(168,85,247,0.25); padding:1px 6px; border-radius:10px;">VMC</span>
                        </div>
                        <div style="font-size: 1.25rem; font-weight: 800; color: #e879f9; margin: 2px 0 1px 0;">
                            <span><?= $vmcRemPctSum ?>%</span>
                        </div>
                        <div style="font-size: 0.68rem; color: #cbd5e1;"><span><?= number_format($vmcRemSum) ?></span> pcs pending</div>
                    </div>
                </div>
            </div>

            <!-- STEP 1: Basic Information -->
            <div class="wizard-step-content active" id="step1">
                <!-- Module Selection -->
                <div class="form-section">
                <div class="section-title">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><line x1="9" y1="3" x2="9" y2="21"></line></svg>
                    Select Module
                </div>
                <div class="input-grid">
                    <div class="input-group">
                        <label for="module">Module</label>
                        <select id="module" name="module">
                            <option value="forging" selected>Forging</option>
                            <option value="raw_material">Raw Material</option>
                            <option value="casting">Casting</option>
                            <option value="ring_rolling">Ring Rolling</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Basic Info Section -->
            <div class="form-section">
                <div class="section-title">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                    Basic Details
                </div>
                <div class="input-grid">
                    <div class="input-group">
                        <label for="item_id">Item ID</label>
                        <input type="text" id="item_id" name="item_id" value="<?= htmlspecialchars($editItem['item_id'] ?? '') ?>" placeholder="Auto-generated" readonly>
                    </div>
                    <div class="input-group">
                        <label for="item_name">Item Name</label>
                        <input type="text" id="item_name" name="item_name" value="<?= htmlspecialchars($editItem['item_name'] ?? '') ?>" placeholder="Enter item name" required>
                    </div>
                    <div class="input-group">
                        <label for="item_part_no">Item Part No.</label>
                        <input type="text" id="item_part_no" name="item_part_no" value="<?= htmlspecialchars($editItem['item_part_no'] ?? '') ?>" placeholder="Enter part number" required>
                    </div>
                    <div class="input-group">
                        <label for="customer_code">Customer Code</label>
                        <input type="text" id="customer_code" name="customer_code" value="<?= htmlspecialchars($editItem['customer_code'] ?? '') ?>" placeholder="Enter customer code">
                    </div>
                    <div class="input-group">
                        <label for="material_grade">Material Grade</label>
                        <select id="material_grade" name="material_grade">
                            <option value="" disabled selected>Select Grade</option>
                            <option value="1.4305/SS303">1.4305/SS303</option>
                            <option value="1.4301/SS304">1.4301/SS304</option>
                            <option value="1.4401/SS316">1.4401/SS316</option>
                            <option value="1.4006/SS410">1.4006/SS410</option>
                            <option value="1.4021/SS420">1.4021/SS420</option>
                            <option value="1.4057/SS431">1.4057/SS431</option>
                            <option value="1.4122">1.4122</option>
                            <option value="1.4313">1.4313</option>
                            <option value="1.4542">1.4542</option>
                            <option value="SS316L/1.4404">SS316L/1.4404</option>
                            <option value="1.4005/SS416">1.4005/SS416</option>
                            <option value="1.4462/F-51">1.4462/F-51</option>
                            <option value="1.4307/SS304L">1.4307/SS304L</option>
                            <option value="AISI 316Ti/1.4571">AISI 316Ti/1.4571</option>
                            <option value="17.4PH">17.4PH</option>
                            <option value="1.4104/430F">1.4104/430F</option>
                            <option value="S355JR">S355JR</option>
                            <option value="F6NM">F6NM</option>
                            <option value="Aluminium">Aluminium</option>
                            <option value="XM-19">XM-19</option>
                        </select>
                    </div>
                    <div class="input-group hidden" id="die_no_container">
                        <label for="casting_die_no">Die No.</label>
                        <input type="text" id="casting_die_no" name="casting_die_no" value="<?= htmlspecialchars($editItem['casting_die_no'] ?? '') ?>" placeholder="Enter Die No.">
                    </div>
                    <div class="input-group hidden" id="forging_rate_container">
                        <label for="forging_rate">Forging Rate /KG</label>
                        <input type="number" step="0.01" id="forging_rate" name="forging_rate" value="<?= htmlspecialchars($editItem['forging_rate'] ?? '') ?>" placeholder="0.00">
                    </div>
                    <div class="input-group hidden" id="casting_rate_container">
                        <label for="casting_rate">Casting Rate /KG (grade wise)</label>
                        <input type="number" step="0.01" id="casting_rate" name="casting_rate" value="<?= htmlspecialchars($editItem['casting_rate'] ?? '') ?>" placeholder="0.00">
                    </div>
                    <div class="input-group hidden" id="raw_material_rate_container">
                        <label for="raw_material_rate">Raw Material Rate /KG</label>
                        <input type="number" step="0.01" id="raw_material_rate" name="raw_material_rate" value="<?= htmlspecialchars($editItem['raw_material_rate'] ?? '') ?>" placeholder="0.00">
                    </div>
                    <div class="input-group hidden" id="ring_rolling_rate_container">
                        <label for="ring_rolling_rate">Ring Rolling Rate /KG</label>
                        <input type="number" step="0.01" id="ring_rolling_rate" name="ring_rolling_rate" value="<?= htmlspecialchars($editItem['ring_rolling_rate'] ?? '') ?>" placeholder="0.00">
                    </div>
                </div>
            </div>


            </div>
            
            <!-- STEP 2: Material Details -->
            <div class="wizard-step-content" id="step2">
                <!-- Weight Section -->
                <div class="form-section">
                <div class="section-title">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20"></path><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
                    Weight & Material
                </div>
                <div class="input-grid">
                    <div class="input-group">
                        <label for="input_weight">Input Weight (KG)</label>
                        <input type="number" step="any" id="input_weight" name="input_weight" value="<?= isset($editItem['input_weight']) && $editItem['input_weight'] !== '' ? (float)$editItem['input_weight'] : '' ?>" placeholder="0.000" oninput="calculateScraperPc()">
                    </div>
                    <div class="input-group">
                        <label for="finish_weight">Finish Weight (KG)</label>
                        <input type="number" step="any" id="finish_weight" name="finish_weight" value="<?= isset($editItem['finish_weight']) && $editItem['finish_weight'] !== '' ? (float)$editItem['finish_weight'] : '' ?>" placeholder="0.000" oninput="calculateScraperPc()">
                    </div>
                    <div class="input-group">
                        <label for="scraper_pc">Scraper per pc (From point 4&5)</label>
                        <input type="number" step="any" id="scraper_pc" name="scraper_pc" value="<?= isset($editItem['scraper_pc']) && $editItem['scraper_pc'] !== '' ? (float)$editItem['scraper_pc'] : '' ?>" placeholder="0.000" readonly style="background-color: #f5f5f5; cursor: not-allowed;">
                    </div>
                </div>
            </div>

            </div>

            <!-- STEP 4: Rates -->
            <div class="wizard-step-content" id="step4">
                <!-- Machining Rates Section -->
                <div class="form-section">
                <div class="section-title">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                    Machining Rates (per hr)
                </div>
                <div class="input-grid">
                    <div class="input-group">
                        <label for="lynx_rate">LYNC220 Rate</label>
                        <input type="number" step="0.01" id="lynx_rate" name="lynx_rate" value="<?= htmlspecialchars($editItem['lynx_rate'] ?? '') ?>" placeholder="0.00">
                    </div>
                    <div class="input-group">
                        <label for="puma_rate">PUMA Rate</label>
                        <input type="number" step="0.01" id="puma_rate" name="puma_rate" value="<?= htmlspecialchars($editItem['puma_rate'] ?? '') ?>" placeholder="0.00">
                    </div>
                    <div class="input-group">
                        <label for="sl10_rate">SL10 Rate</label>
                        <input type="number" step="0.01" id="sl10_rate" name="sl10_rate" value="<?= htmlspecialchars($editItem['sl10_rate'] ?? '') ?>" placeholder="0.00">
                    </div>
                    <div class="input-group">
                        <label for="ace520_rate">ACE520 Rate</label>
                        <input type="number" step="0.01" id="ace520_rate" name="ace520_rate" value="<?= htmlspecialchars($editItem['ace520_rate'] ?? '') ?>" placeholder="0.00">
                    </div>
                    <div class="input-group">
                        <label for="ace800_rate">ACE800 Rate</label>
                        <input type="number" step="0.01" id="ace800_rate" name="ace800_rate" value="<?= htmlspecialchars($editItem['ace800_rate'] ?? '') ?>" placeholder="0.00">
                    </div>
                    <div class="input-group">
                        <label for="ace450_rate">ACE450 Rate</label>
                        <input type="number" step="0.01" id="ace450_rate" name="ace450_rate" value="<?= htmlspecialchars($editItem['ace450_rate'] ?? '') ?>" placeholder="0.00">
                    </div>
                    <div class="input-group">
                        <label for="vmc_rate">VMC Rate</label>
                        <input type="number" step="0.01" id="vmc_rate" name="vmc_rate" value="<?= htmlspecialchars($editItem['vmc_rate'] ?? '') ?>" placeholder="0.00">
                    </div>
                    <div class="input-group" id="bandshaw_rate_container">
                        <label for="bandshaw_rate">Bandshaw Rate</label>
                        <input type="number" step="0.01" id="bandshaw_rate" name="bandshaw_rate" value="<?= htmlspecialchars($editItem['bandshaw_rate'] ?? '') ?>" placeholder="0.00">
                    </div>
                </div>
            </div>

            </div>
            
            <!-- STEP 3: Machine Information -->
            <div class="wizard-step-content" id="step3">
                <!-- Cycle Times Section -->
                <div class="form-section">
                <div class="section-title">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    Cycle Times
                </div>
                <div class="cycle-times-wrapper">
                    <div class="input-grid" id="bandshaw_grid">
                        <div class="input-group">
                            <label for="bandshaw_machine">Bandshaw Machine</label>
                            <select id="bandshaw_machine" name="bandshaw_machine">
                                <option value="" disabled selected>Select Machine</option>
                                <option value="Circular">Circular</option>
                                <option value="Semi">Semi</option>
                            </select>
                        </div>
                        <div class="input-group">
                            <label for="bandshaw_time">Bandshaw Cycle Time</label>
                            <input type="text" id="bandshaw_time" name="bandshaw_time" value="<?= htmlspecialchars($editItem['bandshaw_time'] ?? '') ?>" placeholder="e.g. 150 sec">
                            <div class="capacity-hint-badge" id="cap_hint_bandshaw_time" style="margin-top: 6px; font-size: 0.76rem; font-weight: 600; color: #4338ca; background: #eef2ff; border: 1px solid #c7d2fe; padding: 4px 8px; border-radius: 6px; display: inline-flex; align-items: center; gap: 4px;">⚡ Shift Capacity: <span>—</span></div>
                        </div>
                    </div>
                    <div class="input-grid">
                        <div class="input-group">
                            <label for="cnc_machine">CNC Machine</label>
                            <select id="cnc_machine" name="cnc_machine">
                                <option value="" disabled selected>Select Machine</option>
                                <option value="LYNX220">LYNX220</option>
                                <option value="ACE08">ACE08</option>
                                <option value="ACE500">ACE500</option>
                                <option value="ACE800">ACE800</option>
                                <option value="PUMA400">PUMA400</option>
                                <option value="PUMA280">PUMA280</option>
                                <option value="SL10">SL10</option>
                                <option value="PUMA440">PUMA440</option>
                                <option value="PUMA280">PUMA280</option>
                            </select>
                        </div>
                    </div>

                    <div class="cycle-subsection">
                        <div class="cycle-subtitle">CNC Operations</div>
                        <div class="input-grid cycle-grid">
                            <div class="input-group">
                                <label for="cnc1_time">CNC1 Cycle Time</label>
                                <input type="text" id="cnc1_time" name="cnc1_time" value="<?= htmlspecialchars($editItem['cnc1_time'] ?? '') ?>" placeholder="e.g. 150 sec">
                                <div class="capacity-hint-badge" id="cap_hint_cnc1_time" style="margin-top: 6px; font-size: 0.76rem; font-weight: 600; color: #4338ca; background: #eef2ff; border: 1px solid #c7d2fe; padding: 4px 8px; border-radius: 6px; display: inline-flex; align-items: center; gap: 4px;">⚡ Shift Capacity: <span>—</span></div>
                            </div>
                            <div class="input-group">
                                <label for="cnc2_time">CNC2 Cycle Time</label>
                                <input type="text" id="cnc2_time" name="cnc2_time" value="<?= htmlspecialchars($editItem['cnc2_time'] ?? '') ?>" placeholder="e.g. 120 sec">
                                <div class="capacity-hint-badge" id="cap_hint_cnc2_time" style="margin-top: 6px; font-size: 0.76rem; font-weight: 600; color: #4338ca; background: #eef2ff; border: 1px solid #c7d2fe; padding: 4px 8px; border-radius: 6px; display: inline-flex; align-items: center; gap: 4px;">⚡ Shift Capacity: <span>—</span></div>
                            </div>
                            <div class="input-group">
                                <label for="cnc3_time">CNC3 Cycle Time</label>
                                <input type="text" id="cnc3_time" name="cnc3_time" value="<?= htmlspecialchars($editItem['cnc3_time'] ?? '') ?>" placeholder="e.g. 100 sec">
                                <div class="capacity-hint-badge" id="cap_hint_cnc3_time" style="margin-top: 6px; font-size: 0.76rem; font-weight: 600; color: #4338ca; background: #eef2ff; border: 1px solid #c7d2fe; padding: 4px 8px; border-radius: 6px; display: inline-flex; align-items: center; gap: 4px;">⚡ Shift Capacity: <span>—</span></div>
                            </div>
                            <div class="input-group">
                                <label for="cnc4_time">CNC4 Cycle Time</label>
                                <input type="text" id="cnc4_time" name="cnc4_time" value="<?= htmlspecialchars($editItem['cnc4_time'] ?? '') ?>" placeholder="e.g. 80 sec">
                                <div class="capacity-hint-badge" id="cap_hint_cnc4_time" style="margin-top: 6px; font-size: 0.76rem; font-weight: 600; color: #4338ca; background: #eef2ff; border: 1px solid #c7d2fe; padding: 4px 8px; border-radius: 6px; display: inline-flex; align-items: center; gap: 4px;">⚡ Shift Capacity: <span>—</span></div>
                            </div>
                        </div>
                    </div>

                    <div class="input-grid">
                        <div class="input-group">
                            <label for="vmc_machine">VMC Machine</label>
                            <select id="vmc_machine" name="vmc_machine">
                                <option value="" disabled selected>Select Machine</option>
                                <option value="VF1">VF1</option>
                                <option value="VF2">VF2</option>
                                <option value="VF3">VF3</option>
                                <option value="VF4">VF4</option>
                                <option value="ACE450">ACE450</option>
                            </select>
                        </div>
                    </div>

                    <div class="cycle-subsection">
                        <div class="cycle-subtitle">VMC Operations</div>
                        <div class="input-grid cycle-grid">
                            <div class="input-group">
                                <label for="vmc1_time">VMC1 Cycle Time</label>
                                <input type="text" id="vmc1_time" name="vmc1_time" value="<?= htmlspecialchars($editItem['vmc1_time'] ?? '') ?>" placeholder="e.g. 200 sec">
                                <div class="capacity-hint-badge" id="cap_hint_vmc1_time" style="margin-top: 6px; font-size: 0.76rem; font-weight: 600; color: #4338ca; background: #eef2ff; border: 1px solid #c7d2fe; padding: 4px 8px; border-radius: 6px; display: inline-flex; align-items: center; gap: 4px;">⚡ Shift Capacity: <span>—</span></div>
                            </div>
                            <div class="input-group">
                                <label for="vmc2_time">VMC2 Cycle Time</label>
                                <input type="text" id="vmc2_time" name="vmc2_time" value="<?= htmlspecialchars($editItem['vmc2_time'] ?? '') ?>" placeholder="e.g. 180 sec">
                                <div class="capacity-hint-badge" id="cap_hint_vmc2_time" style="margin-top: 6px; font-size: 0.76rem; font-weight: 600; color: #4338ca; background: #eef2ff; border: 1px solid #c7d2fe; padding: 4px 8px; border-radius: 6px; display: inline-flex; align-items: center; gap: 4px;">⚡ Shift Capacity: <span>—</span></div>
                            </div>
                            <div class="input-group">
                                <label for="vmc3_time">VMC3 Cycle Time</label>
                                <input type="text" id="vmc3_time" name="vmc3_time" value="<?= htmlspecialchars($editItem['vmc3_time'] ?? '') ?>" placeholder="e.g. 160 sec">
                                <div class="capacity-hint-badge" id="cap_hint_vmc3_time" style="margin-top: 6px; font-size: 0.76rem; font-weight: 600; color: #4338ca; background: #eef2ff; border: 1px solid #c7d2fe; padding: 4px 8px; border-radius: 6px; display: inline-flex; align-items: center; gap: 4px;">⚡ Shift Capacity: <span>—</span></div>
                            </div>
                            <div class="input-group">
                                <label for="vmc4_time">VMC4 Cycle Time</label>
                                <input type="text" id="vmc4_time" name="vmc4_time" value="<?= htmlspecialchars($editItem['vmc4_time'] ?? '') ?>" placeholder="e.g. 220 sec">
                                <div class="capacity-hint-badge" id="cap_hint_vmc4_time" style="margin-top: 6px; font-size: 0.76rem; font-weight: 600; color: #4338ca; background: #eef2ff; border: 1px solid #c7d2fe; padding: 4px 8px; border-radius: 6px; display: inline-flex; align-items: center; gap: 4px;">⚡ Shift Capacity: <span>—</span></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Additional Rates Section -->
            <div class="form-section">
                <div class="section-title">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>
                    Additional Rates & Processes
                </div>
                <div class="input-grid">
                    <div class="input-group">
                        <label for="cut_rate">Cut Rate /pc</label>
                        <input type="number" step="0.01" id="cut_rate" name="cut_rate" value="<?= htmlspecialchars($editItem['cut_rate'] ?? '') ?>" placeholder="0.00">
                    </div>
                    <div class="input-group">
                        <label for="heat_treatment_rate">Heat Treatment Rate /pc</label>
                        <input type="number" step="0.01" id="heat_treatment_rate" name="heat_treatment_rate" value="<?= htmlspecialchars($editItem['heat_treatment_rate'] ?? '') ?>" placeholder="0.00">
                    </div>
                    <div class="input-group">
                        <label for="black_oxide_rate">Black Oxide Rate /pc</label>
                        <input type="number" step="0.01" id="black_oxide_rate" name="black_oxide_rate" value="<?= htmlspecialchars($editItem['black_oxide_rate'] ?? '') ?>" placeholder="0.00">
                    </div>
                    <div class="input-group">
                        <label for="zinc_plating_rate">Zinc Plating Rate /pc</label>
                        <input type="number" step="0.01" id="zinc_plating_rate" name="zinc_plating_rate" value="<?= htmlspecialchars($editItem['zinc_plating_rate'] ?? '') ?>" placeholder="0.00">
                    </div>
                    <div class="input-group">
                        <label for="blasting_rate">Blasting Rate /pc</label>
                        <input type="number" step="0.01" id="blasting_rate" name="blasting_rate" value="<?= htmlspecialchars($editItem['blasting_rate'] ?? '') ?>" placeholder="0.00">
                    </div>
                    <div class="input-group">
                        <label for="ep_rate">EP Rate /pc</label>
                        <input type="number" step="0.01" id="ep_rate" name="ep_rate" value="<?= htmlspecialchars($editItem['ep_rate'] ?? '') ?>" placeholder="0.00">
                    </div>
                    <div class="input-group">
                        <label for="special_rate">Special Addl. Rate /pc</label>
                        <input type="number" step="0.01" id="special_rate" name="special_rate" value="<?= htmlspecialchars($editItem['special_rate'] ?? '') ?>" placeholder="tools, fixture, tool life less">
                    </div>
                    <div class="input-group">
                        <label for="additional_rate">Additional Rate /pc</label>
                        <input type="number" step="0.01" id="additional_rate" name="additional_rate" value="<?= htmlspecialchars($editItem['additional_rate'] ?? '') ?>" placeholder="0.00">
                    </div>
                </div>
            </div>

            </div>

            <!-- STEP 5: Review & Save -->
            <div class="wizard-step-content" id="step5">
                <!-- Total Calculation Section -->
                <div class="form-section" style="background: var(--card-bg); border-left: 4px solid var(--accent);">
                <div class="section-title">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="16" rx="2" ry="2"></rect><rect x="9" y="9" width="6" height="6"></rect><line x1="9" y1="1" x2="9" y2="4"></line><line x1="15" y1="1" x2="15" y2="4"></line><line x1="9" y1="20" x2="9" y2="23"></line><line x1="15" y1="20" x2="15" y2="23"></line><line x1="20" y1="9" x2="23" y2="9"></line><line x1="20" y1="14" x2="23" y2="14"></line><line x1="1" y1="9" x2="4" y2="9"></line><line x1="1" y1="14" x2="4" y2="14"></line></svg>
                    Calculation Results
                </div>
                <div class="input-grid">
                    <div class="input-group">
                        <label for="total_rate_pc" style="color: var(--accent); font-weight: bold; font-size: 1.1rem;">Total Rate /pc</label>
                        <input type="number" step="any" id="total_rate_pc" name="total_rate_pc" value="<?= htmlspecialchars($editItem['total_rate_pc'] ?? '') ?>" placeholder="0.00" readonly style="background-color: var(--bg-hover); cursor: not-allowed; border-color: var(--accent); font-weight: bold; font-size: 1.2rem; color: var(--accent);">
                    </div>
                </div>
            </div>

                </div>
            </div>

            <div class="wizard-footer">
                <button type="button" class="btn-secondary" id="btnPrev" style="display: none;">Previous</button>
                <div style="flex-grow: 1;"></div>
                <button type="button" class="btn-primary" id="btnNext">Next</button>
                <button type="submit" class="btn-primary" id="btnSubmit" style="display: none;"><?= $isEdit ? 'Update Item Details' : 'Save Item Details' ?></button>
            </div>
        </form>
    </div>

    <script>
        // Calculate scraper_pc automatically (Global function for inline oninput handlers)
        function calculateScraperPc() {
            var inputWeightElem = document.getElementById('input_weight');
            var finishWeightElem = document.getElementById('finish_weight');
            var scraperPcElem = document.getElementById('scraper_pc');

            var inputWeight = parseFloat(inputWeightElem.value);
            var finishWeight = parseFloat(finishWeightElem.value);
            
            // Use 0 if the value is NaN or empty
            var w1 = isNaN(inputWeight) ? 0 : inputWeight;
            var w2 = isNaN(finishWeight) ? 0 : finishWeight;

            if (inputWeightElem.value !== '' || finishWeightElem.value !== '') {
                var scraperPc = w1 - w2;
                scraperPcElem.value = Number(scraperPc.toFixed(4));
            } else {
                scraperPcElem.value = '';
            }
        }

        // Calculate Total Rate /pc
        function calculateTotalRatePc() {
            const getNum = (id) => {
                const el = document.getElementById(id);
                if (!el || !el.value) return 0;
                const val = parseFloat(el.value);
                return isNaN(val) ? 0 : val;
            };

            const inputWeight = getNum('input_weight');
            const module = document.getElementById('module') ? document.getElementById('module').value : '';
            let baseRate = 0;
            
            if (module === 'casting') {
                baseRate = getNum('casting_rate') * inputWeight;
            } else if (module === 'forging') {
                baseRate = getNum('forging_rate') * inputWeight;
            } else if (module === 'ring_rolling') {
                baseRate = getNum('ring_rolling_rate') * inputWeight;
            } else {
                baseRate = getNum('raw_material_rate') * inputWeight;
            }

            const cncMachine = document.getElementById('cnc_machine').value.toLowerCase();
            let cncRate = 0;
            if (cncMachine.includes('lynx220')) cncRate = getNum('lynx_rate');
            else if (cncMachine.includes('puma')) cncRate = getNum('puma_rate');
            else if (cncMachine.includes('sl10') || cncMachine.includes('ace08')) cncRate = getNum('sl10_rate');
            else if (cncMachine.includes('ace520') || cncMachine.includes('ace500')) cncRate = getNum('ace520_rate');
            else if (cncMachine.includes('ace800')) cncRate = getNum('ace800_rate');
            else if (cncMachine.includes('ace450')) cncRate = getNum('ace450_rate');
            
            const cncTimes = getNum('cnc1_time') + getNum('cnc2_time') + getNum('cnc3_time') + getNum('cnc4_time');
            const machineCost1 = (cncTimes / 3600) * cncRate;

            const vmcRate = getNum('vmc_rate');
            const vmcTimes = getNum('vmc1_time') + getNum('vmc2_time') + getNum('vmc3_time') + getNum('vmc4_time');
            const machineCost2 = (vmcTimes / 3600) * vmcRate;

            const bandshawRate = getNum('bandshaw_rate');
            const bandshawTime = getNum('bandshaw_time');
            const machineCost3 = (bandshawTime / 3600) * bandshawRate;

            const finalMachineCost = machineCost1 + machineCost2 + machineCost3;

            const additionalProcessRate = 
                getNum('cut_rate') + 
                getNum('heat_treatment_rate') + 
                getNum('zinc_plating_rate') + 
                getNum('blasting_rate') + 
                getNum('ep_rate') + 
                getNum('black_oxide_rate') + 
                getNum('special_rate') + 
                getNum('additional_rate');
            
            const totalRate = baseRate + finalMachineCost + additionalProcessRate;
            
            document.getElementById('total_rate_pc').value = totalRate.toFixed(2);
        }

        document.addEventListener('DOMContentLoaded', function () {
            <?php if ($isEdit): ?>
            var selectsToSet = {
                'module': '<?= htmlspecialchars($editItem['module'] ?? '') ?>',
                'material_grade': '<?= htmlspecialchars($editItem['material_grade'] ?? '') ?>',
                'bandshaw_machine': '<?= htmlspecialchars($editItem['bandshaw_machine'] ?? '') ?>',
                'cnc_machine': '<?= htmlspecialchars($editItem['cnc_machine'] ?? '') ?>',
                'vmc_machine': '<?= htmlspecialchars($editItem['vmc_machine'] ?? '') ?>',
                'casting_process': '<?= htmlspecialchars($editItem['casting_process'] ?? '') ?>',
                'casting_mold_type': '<?= htmlspecialchars($editItem['casting_mold_type'] ?? '') ?>',
                'raw_material_type': '<?= htmlspecialchars($editItem['raw_material_type'] ?? '') ?>',
                'raw_material_source': '<?= htmlspecialchars($editItem['raw_material_source'] ?? '') ?>'
            };
            for (var sid in selectsToSet) {
                var sel = document.getElementById(sid);
                if (sel && selectsToSet[sid] !== '') {
                    sel.value = selectsToSet[sid];
                }
            }
            <?php endif; ?>

            var moduleSelect = document.getElementById('module');
            var moduleSections = document.querySelectorAll('.module-section');
            var dieNoContainer = document.getElementById('die_no_container');
            var forgingRateContainer = document.getElementById('forging_rate_container');
            var castingRateContainer = document.getElementById('casting_rate_container');
            var rawMaterialRateContainer = document.getElementById('raw_material_rate_container');
            var ringRollingRateContainer = document.getElementById('ring_rolling_rate_container');
            var bandshawRateContainer = document.getElementById('bandshaw_rate_container');
            var bandshawGrid = document.getElementById('bandshaw_grid');

            function updateModuleSections() {
                var selectedModule = moduleSelect.value;
                moduleSections.forEach(function (section) {
                    section.classList.toggle('hidden', !section.classList.contains('module-' + selectedModule));
                });
                
                if (dieNoContainer) {
                    dieNoContainer.classList.toggle('hidden', selectedModule !== 'casting');
                }
                if (castingRateContainer) {
                    castingRateContainer.classList.toggle('hidden', selectedModule !== 'casting');
                }
                if (forgingRateContainer) {
                    forgingRateContainer.classList.toggle('hidden', selectedModule !== 'forging');
                }
                if (rawMaterialRateContainer) {
                    rawMaterialRateContainer.classList.toggle('hidden', selectedModule !== 'raw_material');
                }
                if (ringRollingRateContainer) {
                    ringRollingRateContainer.classList.toggle('hidden', selectedModule !== 'ring_rolling');
                }
                if (bandshawRateContainer) {
                    bandshawRateContainer.classList.toggle('hidden', selectedModule === 'casting');
                }
                if (bandshawGrid) {
                    bandshawGrid.classList.toggle('hidden', selectedModule === 'casting');
                }
                
                if (typeof calculateTotalRatePc === 'function') {
                    calculateTotalRatePc();
                }
            }

            moduleSelect.addEventListener('change', updateModuleSections);

            updateModuleSections();
            
            // Attach event listeners for total rate calculation
            const rateInputs = [
                'raw_material_rate', 'casting_rate', 'forging_rate', 'ring_rolling_rate', 'input_weight', 
                'cnc_machine', 'lynx_rate', 'puma_rate', 'sl10_rate', 'ace520_rate', 'ace800_rate', 'ace450_rate',
                'cnc1_time', 'cnc2_time', 'cnc3_time', 'cnc4_time',
                'vmc_rate', 'vmc1_time', 'vmc2_time', 'vmc3_time', 'vmc4_time',
                'bandshaw_rate', 'bandshaw_time',
                'cut_rate', 'heat_treatment_rate', 'zinc_plating_rate', 'blasting_rate', 'ep_rate', 'black_oxide_rate', 'special_rate', 'additional_rate'
            ];
            rateInputs.forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    el.addEventListener('input', calculateTotalRatePc);
                    if (el.tagName === 'SELECT') {
                        el.addEventListener('change', calculateTotalRatePc);
                    }
                }
            });
            // Initial calculation
            calculateTotalRatePc();

            // gold.docx Formula: Shift Capacity = 36000 / Cycle Time (Shift = 36000s = 10h)
            const cycleIds = ['bandshaw_time', 'cnc1_time', 'cnc2_time', 'cnc3_time', 'cnc4_time', 'vmc1_time', 'vmc2_time', 'vmc3_time', 'vmc4_time'];
            function recalcInputCapacity(id) {
                const inp = document.getElementById(id);
                const badge = document.getElementById('cap_hint_' + id);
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
                updateInputOverviewBox();
            }

            function updateInputOverviewBox() {
                const cncKeys = ['cnc1_time', 'cnc2_time', 'cnc3_time', 'cnc4_time'];
                const vmcKeys = ['vmc1_time', 'vmc2_time', 'vmc3_time', 'vmc4_time'];

                let cncCycleSec = 0;
                let vmcCycleSec = 0;
                let bandshawSec = 0;
                let maxOpSec = 0;
                let bottleneckName = '';

                const getSec = (id) => {
                    const inp = document.getElementById(id);
                    return parseFloat(inp ? inp.value : 0) || 0;
                };

                cncKeys.forEach(id => {
                    const s = getSec(id);
                    if (s > 0) {
                        cncCycleSec += s;
                        if (s > maxOpSec) {
                            maxOpSec = s;
                            bottleneckName = id.replace('_time', '').toUpperCase();
                        }
                    }
                });

                vmcKeys.forEach(id => {
                    const s = getSec(id);
                    if (s > 0) {
                        vmcCycleSec += s;
                        if (s > maxOpSec) {
                            maxOpSec = s;
                            bottleneckName = id.replace('_time', '').toUpperCase();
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
                const cncTimeEl = document.getElementById('input_cnc_cycle_time');
                if (cncTimeEl) cncTimeEl.textContent = cncCycleSec > 0 ? cncCycleSec.toLocaleString() : '0';

                const cncMinsEl = document.getElementById('input_cnc_time_mins');
                if (cncMinsEl) cncMinsEl.textContent = cncCycleSec > 0 ? (cncCycleSec / 60).toFixed(1) + ' min' : '0.0 min';

                const cncCapEl = document.getElementById('input_cnc_capacity');
                if (cncCapEl) {
                    if (cncCycleSec > 0) {
                        const cap = 36000 / cncCycleSec;
                        cncCapEl.textContent = (cap % 1 === 0 ? cap : cap.toFixed(1)).toLocaleString();
                    } else {
                        cncCapEl.textContent = '—';
                    }
                }

                // 2. VMC Operations Metrics
                const vmcTimeEl = document.getElementById('input_vmc_cycle_time');
                if (vmcTimeEl) vmcTimeEl.textContent = vmcCycleSec > 0 ? vmcCycleSec.toLocaleString() : '0';

                const vmcMinsEl = document.getElementById('input_vmc_time_mins');
                if (vmcMinsEl) vmcMinsEl.textContent = vmcCycleSec > 0 ? (vmcCycleSec / 60).toFixed(1) + ' min' : '0.0 min';

                const vmcCapEl = document.getElementById('input_vmc_capacity');
                if (vmcCapEl) {
                    if (vmcCycleSec > 0) {
                        const cap = 36000 / vmcCycleSec;
                        vmcCapEl.textContent = (cap % 1 === 0 ? cap : cap.toFixed(1)).toLocaleString();
                    } else {
                        vmcCapEl.textContent = '—';
                    }
                }

                // 3. Total Combined Metrics
                const timeEl = document.getElementById('input_total_cycle_time');
                if (timeEl) timeEl.textContent = totalCycleSec > 0 ? totalCycleSec.toLocaleString() : '0';

                const minsEl = document.getElementById('input_total_time_mins');
                if (minsEl) minsEl.textContent = totalCycleSec > 0 ? (totalCycleSec / 60).toFixed(1) + ' min total' : '0.0 min total';

                const capEl = document.getElementById('input_total_capacity');
                if (capEl) {
                    if (totalCycleSec > 0) {
                        const totalCap = 36000 / totalCycleSec;
                        capEl.textContent = (totalCap % 1 === 0 ? totalCap : totalCap.toFixed(1)).toLocaleString();
                    } else {
                        capEl.textContent = '—';
                    }
                }

                // Bottleneck
                const bNeckEl = document.getElementById('input_bottleneck_cap');
                if (bNeckEl) {
                    if (maxOpSec > 0) {
                        const bCap = 36000 / maxOpSec;
                        bNeckEl.textContent = `${(bCap % 1 === 0 ? bCap : bCap.toFixed(1)).toLocaleString()} pcs/shift (${bottleneckName}: ${maxOpSec}s)`;
                    } else {
                        bNeckEl.textContent = '—';
                    }
                }
            }

            cycleIds.forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    el.addEventListener('input', () => recalcInputCapacity(id));
                    recalcInputCapacity(id);
                }
            });
            updateInputOverviewBox();


            // Generate Item ID automatically
            const itemNameInput = document.getElementById('item_name');
            const itemPartNoInput = document.getElementById('item_part_no');
            const itemIdInput = document.getElementById('item_id');

            function generateItemId() {
                const name = itemNameInput.value.trim().toUpperCase();
                const partNo = itemPartNoInput.value.trim().toUpperCase();
                
                if (name && partNo) {
                    const combined = name + partNo;
                    let hash = 0;
                    for (let i = 0; i < combined.length; i++) {
                        hash = (hash << 5) - hash + combined.charCodeAt(i);
                        hash |= 0; // Convert to 32bit integer
                    }
                    hash = Math.abs(hash);
                    
                    const letters = "ABCDEFGHIJKLMNOPQRSTUVWXYZ";
                    const numbers = "0123456789";
                    
                    // Generate 2 letters and 2 numbers to guarantee a combination
                    const l1 = letters[hash % 26];
                    const n1 = numbers[hash % 10];
                    const l2 = letters[Math.floor(hash / 26) % 26];
                    const n2 = numbers[Math.floor(hash / 10) % 10];
                    
                    // Format: Letter-Number-Letter-Number (4 characters)
                    itemIdInput.value = l1 + n1 + l2 + n2;
                } else {
                    itemIdInput.value = '';
                }
            }

            itemNameInput.addEventListener('input', generateItemId);
            itemPartNoInput.addEventListener('input', generateItemId);


            // Theme Toggle Logic
            const themeToggleBtn = document.getElementById('theme-toggle-btn');
            const themeIcon = document.getElementById('theme-icon');
            
            const sunIcon = '<circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>';
            const moonIcon = '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>';

            function updateIcon(theme) {
                if (theme === 'dark') {
                    themeIcon.innerHTML = sunIcon; // Show sun in dark mode to switch to light
                } else {
                    themeIcon.innerHTML = moonIcon; // Show moon in light mode to switch to dark
                }
            }
            
            // Initial icon load
            updateIcon(document.documentElement.getAttribute('data-theme'));

            themeToggleBtn.addEventListener('click', () => {
                let currentTheme = document.documentElement.getAttribute('data-theme');
                let newTheme = currentTheme === 'dark' ? 'light' : 'dark';
                
                document.documentElement.setAttribute('data-theme', newTheme);
                localStorage.setItem('erp-theme', newTheme);
                updateIcon(newTheme);
            });

            // Wizard Logic
            let currentStep = 1;
            const totalSteps = 5;
            const wizardProgress = document.getElementById('wizardProgress');
            const btnPrev = document.getElementById('btnPrev');
            const btnNext = document.getElementById('btnNext');
            const btnSubmit = document.getElementById('btnSubmit');

            function updateWizardUI() {
                // Update Progress Bar
                wizardProgress.style.width = ((currentStep - 1) / (totalSteps - 1)) * 100 + '%';

                // Update Step Indicators
                document.querySelectorAll('.wizard-step-indicator').forEach(indicator => {
                    const stepNum = parseInt(indicator.getAttribute('data-step'));
                    if (stepNum < currentStep) {
                        indicator.classList.add('completed');
                        indicator.classList.remove('active');
                    } else if (stepNum === currentStep) {
                        indicator.classList.add('active');
                        indicator.classList.remove('completed');
                    } else {
                        indicator.classList.remove('active', 'completed');
                    }
                });

                // Update Step Content
                document.querySelectorAll('.wizard-step-content').forEach(content => {
                    content.classList.remove('active');
                });
                document.getElementById('step' + currentStep).classList.add('active');

                // Update Buttons
                btnPrev.style.display = currentStep === 1 ? 'none' : 'block';
                
                if (currentStep === totalSteps) {
                    btnNext.style.display = 'none';
                    btnSubmit.style.display = 'block';
                    calculateTotalRatePc(); // Ensure calculation is run before review
                } else {
                    btnNext.style.display = 'block';
                    btnSubmit.style.display = 'none';
                }
            }

            function validateCurrentStep() {
                const currentStepContent = document.getElementById('step' + currentStep);
                const inputs = currentStepContent.querySelectorAll('input[required], select[required]');
                let isValid = true;
                
                inputs.forEach(input => {
                    if (!input.value.trim()) {
                        isValid = false;
                        input.style.borderColor = 'var(--danger, #ef4444)';
                    } else {
                        input.style.borderColor = 'var(--input-border)';
                    }
                });
                
                return isValid;
            }
            btnNext.addEventListener('click', () => {
                if (validateCurrentStep()) {
                    if (currentStep < totalSteps) {
                        currentStep++;
                        updateWizardUI();
                    }
                } else {
                    alert('Please fill out all required fields in this step.');
                }
            });

            btnPrev.addEventListener('click', () => {
                if (currentStep > 1) {
                    currentStep--;
                    updateWizardUI();
                }
            });

            // Make step indicators clickable for easier navigation
            document.querySelectorAll('.wizard-step-indicator').forEach(indicator => {
                indicator.addEventListener('click', (e) => {
                    const stepNum = parseInt(indicator.getAttribute('data-step'));
                    if (stepNum < currentStep || validateCurrentStep()) {
                        currentStep = stepNum;
                        updateWizardUI();
                    }
                });
            });
        });
    </script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        <?php if ($isEdit): ?>
        var editData = <?= json_encode($editItem) ?>;
        for (var key in editData) {
            var el = document.getElementById(key);
            if (el && el.tagName === 'SELECT') {
                el.value = editData[key];
            }
        }
        if (typeof updateModuleSections === 'function') updateModuleSections();
        <?php endif; ?>
    });
</script>

    </main>
</div>
</body>
</html>
