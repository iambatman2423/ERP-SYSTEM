<?php
require_once 'inc/auth.php';
requireLogin();

require_once 'inc/config/constants.php';
require_once 'inc/config/db.php';

$editItem = null;
$prefilledReasons = [];

if (isset($_GET['edit_id'])) {
    $editId = (int)$_GET['edit_id'];
    $sql = "SELECT * FROM state_wise_status WHERE id = ?";
    $stmt = executeQuery($sql, [$editId], 'i');
    $results = fetchResults($stmt);
    if (!empty($results)) {
        $editItem = $results[0];
        
        foreach (['cnc1', 'cnc2', 'cnc3', 'cnc4', 'vmc1', 'vmc2', 'vmc3'] as $prefix) {
            $reasonStr = $editItem[$prefix . '_reason'] ?? '';
            if ($reasonStr) {
                $parts = array_map('trim', explode(',', $reasonStr));
                foreach ($parts as $part) {
                    if (preg_match('/^(.*?)\s*\((\d+)\)$/', $part, $matches)) {
                        $reason = trim($matches[1]);
                        $qty = (int)$matches[2];
                        $prefilledReasons[] = [
                            'prefix' => $prefix,
                            'reason' => $reason,
                            'qty' => $qty
                        ];
                    }
                }
            }
        }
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
    <title>ERP System - State Wise Status Input</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="erp-styles.css?v=<?php echo time(); ?>">
    <style>
        /* Force override to ensure dropdowns are never clipped, even if CSS is cached */
        .form-section, .kpi-card, .form-section:hover, .kpi-card:hover {
            overflow: visible !important;
            z-index: 100 !important; /* Ensure the hovered section stays on top of subsequent sections */
        }
        
        /* Ensure the dropdown wrapper establishes a stacking context that beats siblings */
        .input-group {
            position: relative;
            z-index: 10;
        }

        @media (max-width: 768px) {
            .erp-header-action-row {
                flex-direction: column !important;
                align-items: flex-start !important;
                gap: 0.75rem !important;
                text-align: left !important;
            }
            .erp-header-action-row .nav-btn {
                position: static !important;
                width: 100%;
                justify-content: center;
            }
        }
    </style>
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
                <a href="erp_item_input.php" class="sidebar-link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                    Item Master
                </a>
                <a href="erp_item_list.php" class="sidebar-link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line><line x1="3" y1="6" x2="3.01" y2="6"></line><line x1="3" y1="12" x2="3.01" y2="12"></line><line x1="3" y1="18" x2="3.01" y2="18"></line></svg>
                    Inventory
                </a>
                <a href="state_wise_status_input.php" class="sidebar-link active">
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
        <div class="erp-header erp-header-action-row" style="display: flex; justify-content: center; align-items: center; position: relative; text-align: center;">
            <div>
                <h1>State Wise Status Input</h1>
                <p>Track production status across all stages</p>
            </div>
            <a href="add_basic_item.php" class="nav-btn" style="background-color: var(--primary); color: white; position: absolute; right: 0;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 6px;"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                Rejection Data
            </a>
        </div>

        <?php if (isset($_GET['status']) && $_GET['status'] === 'success'): ?>
            <div id="statusAlert" class="alert alert-success">
                Status details have been successfully saved!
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
        
        <form class="erp-form" action="insert_state_wise_status.php" method="POST" novalidate>
            <?php if ($editItem): ?>
                <input type="hidden" name="edit_id" value="<?php echo htmlspecialchars($editItem['id']); ?>">
            <?php endif; ?>
            <!-- Wizard Progress -->
            <div class="wizard-progress">
                <div class="wizard-progress-bar" id="wizardProgress" style="width: 0%;"></div>
                <div class="wizard-step-indicator active" id="indicator1" data-step="1">
                    <div class="wizard-step-circle">1</div>
                    <div class="wizard-step-label">Basic Details</div>
                </div>
                <div class="wizard-step-indicator" id="indicator2" data-step="2">
                    <div class="wizard-step-circle">2</div>
                    <div class="wizard-step-label">CNC</div>
                </div>
                <div class="wizard-step-indicator" id="indicator3" data-step="3">
                    <div class="wizard-step-circle">3</div>
                    <div class="wizard-step-label">VMC</div>
                </div>
                <div class="wizard-step-indicator" id="indicator4" data-step="4">
                    <div class="wizard-step-circle">4</div>
                    <div class="wizard-step-label">Final Stages</div>
                </div>
            </div>
            <!-- Live Balance Overview -->
            <div id="liveBalanceCard" class="kpi-container" style="margin-top: 1.5rem; margin-bottom: 1.5rem; display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 1rem;">
                <div class="kpi-card" style="padding: 1rem; border-left: 4px solid var(--primary);">
                    <div class="kpi-title" style="font-size: 0.75rem;">Batch Qty</div>
                    <div class="kpi-value" id="disp_batch_qty" style="font-size: 1.35rem; color: var(--text-main);">0</div>
                </div>
                <div class="kpi-card" style="padding: 1rem; border-left: 4px solid #10B981;">
                    <div class="kpi-title" style="font-size: 0.75rem;">CNC Processed</div>
                    <div class="kpi-value" id="disp_cnc_done" style="font-size: 1.35rem; color: #10B981;">0</div>
                </div>
                <div class="kpi-card" style="padding: 1rem; border-left: 4px solid #10B981;">
                    <div class="kpi-title" style="font-size: 0.75rem;">VMC Processed</div>
                    <div class="kpi-value" id="disp_vmc_done" style="font-size: 1.35rem; color: #10B981;">0</div>
                </div>
                <div class="kpi-card" style="padding: 1rem; border-left: 4px solid #3B82F6;">
                    <div class="kpi-title" style="font-size: 0.75rem;">Remaining Total</div>
                    <div class="kpi-value" id="disp_rem_total" style="font-size: 1.35rem; color: #3B82F6;">0</div>
                </div>
                <div class="kpi-card" style="padding: 1rem; border-left: 4px solid #8B5CF6;">
                    <div class="kpi-title" style="font-size: 0.75rem;">Remaining %</div>
                    <div class="kpi-value" id="disp_rem_pct" style="font-size: 1.35rem; color: #8B5CF6;">0.0%</div>
                </div>
            </div>

            <!-- STEP 1: Basic Details -->
            <div class="wizard-step-content active" id="step1">
            <!-- Basic Details -->
            <div class="form-section">
                <div class="section-title">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                    Basic Details
                </div>
                <div class="input-grid">
                    <div class="input-group">
                        <label for="item">Item</label>
                        <input type="text" id="item" name="item" placeholder="Enter Item Name" value="<?php echo htmlspecialchars($editItem['item'] ?? ''); ?>" required>
                    </div>
                    <div class="input-group">
                        <label for="jc_no">JC No.</label>
                        <input type="text" id="jc_no" name="jc_no" placeholder="Enter JC No." value="<?php echo htmlspecialchars($editItem['jc_no'] ?? ''); ?>" required>
                    </div>
                    <div class="input-group">
                        <label for="batch_qty">Batch Qty</label>
                        <input type="number" id="batch_qty" name="batch_qty" placeholder="Enter Batch Qty" min="0" value="<?php echo htmlspecialchars($editItem['batch_qty'] ?? ''); ?>">
                    </div>
                    <div class="input-group">
                        <label for="bandshaw">Bandshaw</label>
                        <input type="text" id="bandshaw" name="bandshaw" placeholder="Enter Bandshaw" value="<?php echo htmlspecialchars($editItem['bandshaw'] ?? ''); ?>">
                    </div>
                    <div class="input-group">
                        <label for="proof_machine">Proof machine</label>
                        <input type="text" id="proof_machine" name="proof_machine" placeholder="Enter Proof machine" value="<?php echo htmlspecialchars($editItem['proof_machine'] ?? ''); ?>">
                    </div>
                </div>
            </div>

            <?php
            function renderMachineSection($machineName, $prefix) {
                global $editItem;
                $qtyVal = isset($editItem[$prefix . '_qty']) ? htmlspecialchars($editItem[$prefix . '_qty']) : '';
                $rejectVal = isset($editItem[$prefix . '_reject']) ? htmlspecialchars($editItem[$prefix . '_reject']) : '';
                $reasonVal = isset($editItem[$prefix . '_reason']) ? $editItem[$prefix . '_reason'] : '';
                $qtyNum = ($qtyVal !== '') ? (int)$qtyVal : 0;
                $rejectNum = ($rejectVal !== '') ? (int)$rejectVal : 0;
                $inputVal = ($qtyVal !== '') ? ($qtyNum + $rejectNum) : '';

                $reasons = ["OD", "ID", "Damage", "Thread", "Slop", "Drilled", "Length", "Depth", "Casting", "Forging", "Others"];

                echo '<div class="form-section">';
                echo '<div class="section-title">' . htmlspecialchars($machineName) . '</div>';
                echo '<div class="input-grid" style="position: relative; z-index: 20; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">';
                echo '    <div class="input-group">';
                echo '        <label for="' . $prefix . '_input">Product Input (Gross Parts)</label>';
                echo '        <input type="number" id="' . $prefix . '_input" placeholder="Gross parts fed" min="0" value="' . $inputVal . '" oninput="syncProductInputLive(\'' . $prefix . '\')">';
                echo '    </div>';
                echo '    <div class="input-group">';
                echo '        <label for="' . $prefix . '_qty">Good Qty (Product Input - Rejection)</label>';
                echo '        <input type="number" id="' . $prefix . '_qty" name="' . $prefix . '_qty" placeholder="Enter Good Qty" min="0" value="' . $qtyVal . '" oninput="syncProductGoodLive(\'' . $prefix . '\')">';
                echo '    </div>';
                
                // Multi-select dropdown for Reasons
                echo '    <div class="input-group" style="position: relative; z-index: 10;">';
                echo '        <label>Reject Reasons</label>';
                echo '        <button type="button" class="nav-btn" style="background-color: var(--card-bg); color: var(--text-main); border: 2px solid var(--danger); border-radius: 8px; padding: 0.75rem 1rem; text-align: left; width: 100%; display: flex; justify-content: space-between; align-items: center; font-size: 0.95rem; cursor: pointer; transition: all 0.2s; font-weight: bold;" onclick="';
                echo '            const dropdown = document.getElementById(\'' . $prefix . '_dropdown\');';
                echo '            const isHidden = dropdown.style.display === \'none\';';
                echo '            dropdown.style.display = isHidden ? \'block\' : \'none\';';
                echo '            this.style.borderColor = isHidden ? \'var(--primary)\' : \'var(--danger)\';';
                echo '        ">';
                echo '            <span style="color: var(--danger);">+ Add Reject Reasons</span>';
                echo '            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="opacity: 0.6;"><polyline points="6 9 12 15 18 9"></polyline></svg>';
                echo '        </button>';
                echo '        <div id="' . $prefix . '_dropdown" style="display: none; position: absolute; top: calc(100% + 4px); left: 0; right: 0; background: var(--card-bg); border: 1px solid var(--input-border); border-radius: 8px; max-height: 250px; overflow-y: auto; z-index: 50; padding: 0.5rem; box-shadow: 0 10px 25px rgba(0,0,0,0.15);">';
                foreach ($reasons as $r) {
                    echo '            <label style="display: flex; align-items: center; gap: 0.75rem; padding: 0.5rem; cursor: pointer; border-radius: 6px; transition: background-color 0.2s;" onmouseover="this.style.backgroundColor=\'var(--input-bg)\'" onmouseout="this.style.backgroundColor=\'transparent\'">';
                    echo '                <input type="checkbox" style="width: 18px; height: 18px; accent-color: var(--primary); cursor: pointer;" value="' . htmlspecialchars($r) . '" onchange="handleReasonCheck(\'' . $prefix . '\', this)"> <span style="font-size: 0.95rem; color: var(--text-main);">' . htmlspecialchars($r) . '</span>';
                    echo '            </label>';
                }
                echo '        </div>';
                echo '    </div>';
                
                echo '</div>'; // close input-grid
                
                // Container for dynamic quantity inputs
                echo '<div id="' . $prefix . '_qty_container" style="margin-top: 1rem; border-left: 3px solid var(--primary); padding-left: 1.25rem; display: flex; flex-direction: column; gap: 0.75rem;"></div>';
                
                echo '</div>'; // close form-section
            }
            ?>
            </div> <!-- CLOSE STEP 1 -->

            <!-- STEP 2: CNC Machines -->
            <div class="wizard-step-content" id="step2">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 1.5rem; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 0.75rem; border-bottom: 2px solid var(--accent); padding-bottom: 0.5rem;">
                <h2 style="margin: 0; color: var(--text-primary);">CNC Machines</h2>
                <div style="display: flex; gap: 0.75rem; font-size: 0.9rem;">
                    <span style="background: var(--input-bg); padding: 4px 12px; border-radius: 6px; border: 1px solid var(--input-border);">CNC Processed: <strong id="step2_cnc_done" style="color: #10B981;">0</strong></span>
                    <span style="background: var(--input-bg); padding: 4px 12px; border-radius: 6px; border: 1px solid var(--input-border);">Remaining Total: <strong id="step2_rem_total" style="color: #3B82F6;">0 (0.0%)</strong></span>
                </div>
            </div>
            <?php
            for ($i = 1; $i <= 4; $i++) {
                renderMachineSection("CNC $i", "cnc$i");
            }
            ?>
            </div>

            <!-- STEP 3: VMC Machines -->
            <div class="wizard-step-content" id="step3">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 1.5rem; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 0.75rem; border-bottom: 2px solid var(--accent); padding-bottom: 0.5rem;">
                <h2 style="margin: 0; color: var(--text-primary);">VMC Machines</h2>
                <div style="display: flex; gap: 0.75rem; font-size: 0.9rem;">
                    <span style="background: var(--input-bg); padding: 4px 12px; border-radius: 6px; border: 1px solid var(--input-border);">VMC Processed: <strong id="step3_vmc_done" style="color: #F59E0B;">0</strong></span>
                    <span style="background: var(--input-bg); padding: 4px 12px; border-radius: 6px; border: 1px solid var(--input-border);">Remaining Total: <strong id="step3_rem_total" style="color: #3B82F6;">0 (0.0%)</strong></span>
                </div>
            </div>
            <?php
            for ($i = 1; $i <= 3; $i++) {
                renderMachineSection("VMC $i", "vmc$i");
            }
            ?>
            </div>

            <!-- STEP 4: Final Stages -->
            <div class="wizard-step-content" id="step4">
            <!-- Final Stages -->
            <div class="form-section">
                <div class="section-title">
                    Final Stages
                </div>
                <div class="input-grid">
                    <div class="input-group">
                        <label for="wirecut">Wirecut</label>
                        <input type="text" id="wirecut" name="wirecut" placeholder="Status / Details" value="<?php echo htmlspecialchars($editItem['wirecut'] ?? ''); ?>">
                    </div>
                    <div class="input-group">
                        <label for="ep">EP</label>
                        <input type="text" id="ep" name="ep" placeholder="Status / Details" value="<?php echo htmlspecialchars($editItem['ep'] ?? ''); ?>">
                    </div>
                    <div class="input-group">
                        <label for="zinc_plating">Zinc plating</label>
                        <input type="text" id="zinc_plating" name="zinc_plating" placeholder="Status / Details" value="<?php echo htmlspecialchars($editItem['zinc_plating'] ?? ''); ?>">
                    </div>
                    <div class="input-group">
                        <label for="iceywax">Iceywax</label>
                        <input type="text" id="iceywax" name="iceywax" placeholder="Status / Details" value="<?php echo htmlspecialchars($editItem['iceywax'] ?? ''); ?>">
                    </div>
                    <div class="input-group">
                        <label for="pp">Pp</label>
                        <input type="text" id="pp" name="pp" placeholder="Status / Details" value="<?php echo htmlspecialchars($editItem['pp'] ?? ''); ?>">
                    </div>
                    <div class="input-group">
                        <label for="deburing">Deburing</label>
                        <input type="text" id="deburing" name="deburing" placeholder="Status / Details" value="<?php echo htmlspecialchars($editItem['deburing'] ?? ''); ?>">
                    </div>
                    <div class="input-group">
                        <label for="tnsoreily">Tnsoreily</label>
                        <input type="text" id="tnsoreily" name="tnsoreily" placeholder="Status / Details" value="<?php echo htmlspecialchars($editItem['tnsoreily'] ?? ''); ?>">
                    </div>
                    <div class="input-group">
                        <label for="ready_to_dispatch">Ready to dispatch</label>
                        <input type="text" id="ready_to_dispatch" name="ready_to_dispatch" placeholder="Status / Details" value="<?php echo htmlspecialchars($editItem['ready_to_dispatch'] ?? ''); ?>">
                    </div>
                </div>
            </div>
            </div> <!-- CLOSE STEP 4 -->

            <div class="wizard-footer">
                <button type="button" class="btn-secondary" id="btnPrev" style="display: none;">Previous</button>
                <div style="flex-grow: 1;"></div>
                <button type="button" class="btn-primary" id="btnNext">Next</button>
                
                <div id="btnSubmitContainer" style="display: none; gap: 1rem;">
                    <button type="submit" class="btn-primary"><?php echo $editItem ? 'Update Status Details' : 'Save Status Details'; ?></button>
                    <?php if (!$editItem): ?>
                    <button type="reset" class="btn-secondary">Reset Form</button>
                    <?php else: ?>
                    <a href="erp_item_list.php?datatype=state_wise_status" class="btn-secondary" style="text-align: center; text-decoration: none; box-sizing: border-box; display: inline-flex; align-items: center; justify-content: center;">Cancel</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>
    <script>
        function handleReasonCheck(prefix, checkbox) {
            const container = document.getElementById(prefix + '_qty_container');
            const reasonValue = checkbox.value;
            const reasonSafeId = prefix + '_' + reasonValue.replace(/[^a-zA-Z0-9]/g, '_');
            
            if (checkbox.checked) {
                // Add the quantity input box
                const html = `
                    <div id="${reasonSafeId}_group" style="background: var(--card-bg); border: 1px solid var(--input-border); border-radius: 8px; padding: 1rem; position: relative; animation: slideDown 0.3s ease-out;">
                        <div class="input-group" style="margin: 0;">
                            <label style="color: var(--text-muted); font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 0.5rem; display: block;">${reasonValue} Quantity</label>
                            <input type="number" name="${prefix}_rejects[]" class="reason-qty-input" placeholder="Enter ${reasonValue} Quantity" min="1" required style="width: 100%; padding: 0.75rem 1rem; border: 1px solid var(--input-border); border-radius: 8px; background: var(--input-bg); color: var(--text-main); font-size: 1rem; transition: border-color 0.2s;" onfocus="this.style.borderColor='var(--primary)'" onblur="this.style.borderColor='var(--input-border)'" oninput="syncProductInputLive('${prefix}')">
                            <input type="hidden" name="${prefix}_reasons[]" value="${reasonValue}">
                        </div>
                    </div>
                `;
                container.insertAdjacentHTML('beforeend', html);
            } else {
                // Remove the input box if unchecked
                const el = document.getElementById(reasonSafeId + '_group');
                if (el) {
                    el.remove();
                }
            }
            syncProductInputLive(prefix);
        }

        // gold.docx Formulas: Good qty = product input - rejection
        function syncProductInputLive(prefix) {
            const inputEl = document.getElementById(prefix + '_input');
            const goodEl = document.getElementById(prefix + '_qty');
            
            let totalRej = 0;
            const container = document.getElementById(prefix + '_qty_container');
            if (container) {
                const inputs = container.querySelectorAll('.reason-qty-input, input[name="' + prefix + '_rejects[]"]');
                inputs.forEach(inp => totalRej += parseInt(inp.value) || 0);
            }
            
            const pInput = parseInt(inputEl ? inputEl.value : 0) || 0;
            const goodQty = Math.max(0, pInput - totalRej);
            if (goodEl) goodEl.value = goodQty;
            
            updateLiveBalances();
        }

        function syncProductGoodLive(prefix) {
            const inputEl = document.getElementById(prefix + '_input');
            const goodEl = document.getElementById(prefix + '_qty');
            
            let totalRej = 0;
            const container = document.getElementById(prefix + '_qty_container');
            if (container) {
                const inputs = container.querySelectorAll('.reason-qty-input, input[name="' + prefix + '_rejects[]"]');
                inputs.forEach(inp => totalRej += parseInt(inp.value) || 0);
            }
            
            const goodQty = parseInt(goodEl ? goodEl.value : 0) || 0;
            if (inputEl) inputEl.value = goodQty + totalRej;
            
            updateLiveBalances();
        }

        // Close dropdowns when clicking outside
        document.addEventListener('click', function(event) {
            const dropdowns = document.querySelectorAll('[id$="_dropdown"]');
            dropdowns.forEach(dropdown => {
                if (dropdown.style.display === 'block') {
                    // Check if the click was outside the dropdown and outside its toggle button
                    const button = dropdown.previousElementSibling;
                    if (!dropdown.contains(event.target) && !button.contains(event.target)) {
                        dropdown.style.display = 'none';
                    }
                }
            });
        });

        // Pre-fill reasons for edit mode
        const prefilledReasons = <?php echo json_encode($prefilledReasons ?? []); ?>;
        prefilledReasons.forEach(item => {
            const dropdown = document.getElementById(item.prefix + '_dropdown');
            if (dropdown) {
                const checkboxes = dropdown.querySelectorAll('input[type="checkbox"]');
                checkboxes.forEach(cb => {
                    if (cb.value === item.reason) {
                        cb.checked = true;
                        handleReasonCheck(item.prefix, cb);
                        // Now find the newly created input and set its value
                        const safeId = item.prefix + '_' + item.reason.replace(/[^a-zA-Z0-9]/g, '_');
                        const input = document.querySelector(`#${safeId}_group input[type="number"]`);
                        if (input) {
                            input.value = item.qty;
                        }
                    }
                });
            }
        });

        // Simple Wizard Logic
            let currentStep = 1;
            const totalSteps = 4;
            const wizardProgress = document.getElementById('wizardProgress');
            const btnPrev = document.getElementById('btnPrev');
            const btnNext = document.getElementById('btnNext');
            const btnSubmitContainer = document.getElementById('btnSubmitContainer');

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
                    btnSubmitContainer.style.display = 'flex';
                } else {
                    btnNext.style.display = 'block';
                    btnSubmitContainer.style.display = 'none';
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

            // Real-time Remaining Balance Calculator (gold.docx: Remaining total = Batch Qty - CNC or VMC)
            function updateLiveBalances() {
                const batchInput = document.getElementById('batch_qty');
                const batchQty = parseInt(batchInput ? batchInput.value : 0) || 0;
                
                let cncTotal = 0;
                for (let i = 1; i <= 4; i++) {
                    const el = document.getElementById('cnc' + i + '_qty');
                    if (el) cncTotal += parseInt(el.value) || 0;
                }
                
                let vmcTotal = 0;
                for (let i = 1; i <= 3; i++) {
                    const el = document.getElementById('vmc' + i + '_qty');
                    if (el) vmcTotal += parseInt(el.value) || 0;
                }
                
                const totalProcessed = cncTotal + vmcTotal;
                // gold.docx: Remaining qty = total qty - good qty
                const remainingTotal = Math.max(0, batchQty - totalProcessed);
                // gold.docx: Remaining % = (Remaining qty / total qty) * 100
                const remainingPct = batchQty > 0 ? ((remainingTotal / batchQty) * 100).toFixed(1) : '0.0';
                
                // Update live balance card
                const elBatch = document.getElementById('disp_batch_qty');
                if (elBatch) elBatch.textContent = batchQty.toLocaleString();
                
                const elCncDone = document.getElementById('disp_cnc_done');
                if (elCncDone) elCncDone.textContent = cncTotal.toLocaleString();
                
                const elVmcDone = document.getElementById('disp_vmc_done');
                if (elVmcDone) elVmcDone.textContent = vmcTotal.toLocaleString();
                
                const elRemTotal = document.getElementById('disp_rem_total');
                if (elRemTotal) {
                    elRemTotal.textContent = remainingTotal.toLocaleString();
                    elRemTotal.style.color = (totalProcessed > batchQty && batchQty > 0) ? 'var(--danger, #ef4444)' : '#3B82F6';
                }

                const elRemPct = document.getElementById('disp_rem_pct');
                if (elRemPct) {
                    elRemPct.textContent = remainingPct + '%';
                    elRemPct.style.color = remainingTotal === 0 ? '#10B981' : '#8B5CF6';
                }
                
                // Update Step 2 Badges
                const s2Done = document.getElementById('step2_cnc_done');
                if (s2Done) s2Done.textContent = cncTotal.toLocaleString();
                const s2Rem = document.getElementById('step2_rem_total');
                if (s2Rem) s2Rem.textContent = `${remainingTotal.toLocaleString()} (${remainingPct}%)`;
                
                // Update Step 3 Badges
                const s3Done = document.getElementById('step3_vmc_done');
                if (s3Done) s3Done.textContent = vmcTotal.toLocaleString();
                const s3Rem = document.getElementById('step3_rem_total');
                if (s3Rem) s3Rem.textContent = `${remainingTotal.toLocaleString()} (${remainingPct}%)`;
            }

            const batchEl = document.getElementById('batch_qty');
            if (batchEl) batchEl.addEventListener('input', updateLiveBalances);
            
            for (let i = 1; i <= 4; i++) {
                const el = document.getElementById('cnc' + i + '_qty');
                if (el) el.addEventListener('input', updateLiveBalances);
            }
            for (let i = 1; i <= 3; i++) {
                const el = document.getElementById('vmc' + i + '_qty');
                if (el) el.addEventListener('input', updateLiveBalances);
            }

            // Initial calculation
            updateLiveBalances();

            // Prevent silent HTML5 validation failures on hidden steps
            document.querySelector('.erp-form').addEventListener('submit', function(e) {
                let allValid = true;
                const requiredInputs = this.querySelectorAll('input[required], select[required]');
                
                for (let input of requiredInputs) {
                    if (!input.value.trim()) {
                        allValid = false;
                        input.style.borderColor = 'var(--danger, #ef4444)';
                        
                        // Find which step this is in
                        const step = input.closest('.wizard-step-content');
                        if (step) {
                            const stepId = step.id.replace('step', '');
                            currentStep = parseInt(stepId);
                            updateWizardUI();
                        }
                        
                        // Only jump to the first invalid step
                        break;
                    } else {
                        input.style.borderColor = 'var(--input-border)';
                    }
                }
                
                if (!allValid) {
                    e.preventDefault();
                    alert('Please fill out all required fields.');
                }
            });
    </script>
        </main>
    </div>
</body>
</html>
