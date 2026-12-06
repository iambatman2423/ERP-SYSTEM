<?php
require_once 'inc/auth.php';
requireLogin();
require_once 'inc/config/db.php';
$db = getDBConnection();
$part_numbers = [];
$res = $db->query("SELECT item_part_no, item_name FROM erp_item_input ORDER BY item_part_no ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $part_numbers[] = $row;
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
    <title>ERP System - Pending Work Calculator</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="erp-styles.css?v=<?php echo time(); ?>">
    <script>
        const savedTheme = localStorage.getItem('erp-theme') || 'light';
        document.documentElement.setAttribute('data-theme', savedTheme);
    </script>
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
                <a href="pending_work.php" class="sidebar-link active">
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
            <h1>Pending Work Calculator</h1>
            <p>Calculate pending work hours and days based on cycle times</p>
        </div>

        <form>
            <!-- Item Details Section -->
            <div class="form-section">
                <div class="section-title">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                    Item Details
                </div>
                <div class="input-grid">
                    <div class="input-group">
                        <label for="item_part_no">Item Part No.</label>
                        <input type="text" id="item_part_no" list="part_numbers_list" placeholder="Enter Part No. (e.g. PT-8992)" onchange="fetchItemData()">
                        <datalist id="part_numbers_list">
                            <?php foreach ($part_numbers as $pn): ?>
                                <option value="<?php echo htmlspecialchars($pn['item_part_no']); ?>">
                                    <?php echo htmlspecialchars($pn['item_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    <div class="input-group">
                        <label for="item_name">Item Name</label>
                        <input type="text" id="item_name" placeholder="Auto-filled Item Name" readonly style="background-color: var(--input-bg); border-color: var(--border-color); color: var(--text-main); opacity: 0.8;">
                    </div>
                    <div class="input-group">
                        <label for="jc_no">JC No.</label>
                        <input type="text" id="jc_no" placeholder="Enter JC No.">
                    </div>
                </div>
            </div>

            <!-- Quantities Section -->
            <div class="form-section">
                <div class="section-title">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                    Quantities
                </div>
                <div class="input-grid">
                    <div class="input-group">
                        <label for="batch_qty">Batch Qty</label>
                        <input type="number" id="batch_qty" step="any" placeholder="Enter Batch Qty">
                    </div>
                    <div class="input-group">
                        <label for="completed_qty">Completed Qty</label>
                        <input type="number" id="completed_qty" step="any" placeholder="Enter Completed Qty">
                    </div>
                    <div class="input-group">
                        <label for="pending_qty">Pending Qty</label>
                        <input type="number" id="pending_qty" readonly style="background-color: var(--input-bg); cursor: not-allowed; border-color: var(--border-color); color: var(--text-main); opacity: 0.8;">
                    </div>
                </div>
            </div>
            <!-- Cycle Times Section -->
            <div class="form-section">
                <div class="section-title">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    Cycle Times (in seconds)
                </div>
                <div class="input-grid">
                    <div class="input-group">
                        <label for="cnc_cycle_time">CNC Cycle Time</label>
                        <input type="number" id="cnc_cycle_time" step="any" placeholder="0">
                    </div>
                    <div class="input-group">
                        <label for="vmc_cycle_time">VMC Cycle Time</label>
                        <input type="number" id="vmc_cycle_time" step="any" placeholder="0">
                    </div>
                    <div class="input-group">
                        <label for="bandsaw_cycle_time">Bandsaw Cycle Time</label>
                        <input type="number" id="bandsaw_cycle_time" step="any" placeholder="0">
                    </div>
                    <div class="input-group">
                        <label for="total_cycle_time">Total Cycle Time</label>
                        <input type="number" id="total_cycle_time" readonly style="background-color: var(--input-bg); cursor: not-allowed; border-color: var(--border-color); color: var(--text-main); opacity: 0.8;">
                    </div>
                </div>
            </div>

            <!-- Results Section -->
            <div class="form-section">
                <div class="section-title">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>
                    Final Calculation
                </div>
                <div class="input-grid">
                    <div class="input-group">
                        <label for="pending_hr">Pending Hours</label>
                        <input type="text" id="pending_hr" readonly style="background-color: var(--input-bg); cursor: not-allowed; border-color: var(--border-color); color: var(--text-main); opacity: 0.8; font-weight: 700;">
                    </div>
                    <div class="input-group">
                        <label for="pending_days">Pending Days (10-hr workday)</label>
                        <input type="text" id="pending_days" readonly style="background-color: var(--input-bg); cursor: not-allowed; border-color: var(--border-color); color: var(--text-main); opacity: 0.8; font-weight: 700;">
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script>
        // Theme toggling functionality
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

        // Calculation logic
        const inputs = [
            'batch_qty', 'completed_qty', 
            'cnc_cycle_time', 'vmc_cycle_time', 'bandsaw_cycle_time'
        ];

        inputs.forEach(id => {
            document.getElementById(id).addEventListener('input', calculateResults);
        });

        function calculateResults() {
            const batchQty = parseFloat(document.getElementById('batch_qty').value) || 0;
            const completedQty = parseFloat(document.getElementById('completed_qty').value) || 0;
            
            const cncCycle = parseFloat(document.getElementById('cnc_cycle_time').value) || 0;
            const vmcCycle = parseFloat(document.getElementById('vmc_cycle_time').value) || 0;
            const bandsawCycle = parseFloat(document.getElementById('bandsaw_cycle_time').value) || 0;

            // First calculation: Pending qty = Batch qty - Completed qty
            let pendingQty = batchQty - completedQty;
            document.getElementById('pending_qty').value = pendingQty;

            // Second calculation: Total cycle time
            const totalCycleTime = cncCycle + vmcCycle + bandsawCycle;
            document.getElementById('total_cycle_time').value = totalCycleTime;

            // Final calculation: Pending hr = Pending qty * Total cycle time / 3600
            const pendingHr = (pendingQty * totalCycleTime) / 3600;
            document.getElementById('pending_hr').value = pendingHr.toFixed(2);

            // Convert into days: Days = Pending hr / 10
            const pendingDays = pendingHr / 10;
            document.getElementById('pending_days').value = pendingDays.toFixed(2);
        }

        // Fetch item data by part no
        async function fetchItemData() {
            const partNo = document.getElementById('item_part_no').value.trim();
            if (!partNo) return;

            try {
                const response = await fetch('api/fetch_item_times.php?part_no=' + encodeURIComponent(partNo));
                const result = await response.json();
                
                if (result.success && result.data) {
                    document.getElementById('item_name').value = result.data.item_name || '';
                    document.getElementById('cnc_cycle_time').value = result.data.cnc_cycle_time || 0;
                    document.getElementById('vmc_cycle_time').value = result.data.vmc_cycle_time || 0;
                    document.getElementById('bandsaw_cycle_time').value = result.data.bandsaw_cycle_time || 0;
                    calculateResults();
                } else {
                    alert(result.error || 'Item not found in Item Master.');
                    document.getElementById('item_name').value = '';
                    document.getElementById('cnc_cycle_time').value = 0;
                    document.getElementById('vmc_cycle_time').value = 0;
                    document.getElementById('bandsaw_cycle_time').value = 0;
                    calculateResults();
                }
            } catch (err) {
                console.error('Error fetching item data:', err);
            }
        }
    </script>
    </main>
</div>
</body>
</html>
