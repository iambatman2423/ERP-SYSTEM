<?php
require_once 'inc/auth.php';
requireLogin();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ERP System - Production Planning (Remaining Workload)</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="erp-styles.css?v=<?php echo time(); ?>">
    <script>
        const savedTheme = localStorage.getItem('erp-theme') || 'light';
        document.documentElement.setAttribute('data-theme', savedTheme);
    </script>
    <link href="https://cdn.jsdelivr.net/npm/simple-datatables@latest/dist/style.css" rel="stylesheet" type="text/css">
    <script src="https://cdn.jsdelivr.net/npm/simple-datatables@latest" type="text/javascript"></script>
    <script src="erp-scripts.js?v=<?php echo time(); ?>"></script>
    <style>
        .kpi-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .kpi-card {
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }
        .kpi-title {
            font-size: 0.875rem;
            color: var(--text-muted);
            font-weight: 600;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .kpi-value {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--text-main);
        }
        
        .filters-container {
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1rem;
            align-items: end;
        }
        
        .btn-primary {
            background-color: var(--primary);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        .btn-primary:hover {
            background-color: var(--primary-hover);
        }
        
        .status-running {
            color: #10B981;
            font-weight: 600;
        }
        .status-pending {
            color: #F59E0B;
            font-weight: 600;
        }
        .status-completed {
            color: #3B82F6;
            font-weight: 600;
        }
        .status-idle {
            color: #9CA3AF;
            font-weight: 500;
        }
        
        .badge-remaining {
            background-color: rgba(59, 130, 246, 0.12);
            color: #2563EB;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: 700;
        }
        .badge-done {
            background-color: rgba(16, 185, 129, 0.12);
            color: #059669;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: 600;
        }

        .table-section-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: var(--text-main);
        }
        .erp-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            margin-top: 0.5rem;
        }
        .erp-table th, .erp-table td {
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-main);
        }
        .erp-table th {
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.05em;
            background-color: var(--input-bg);
        }
        .erp-table tbody tr:hover {
            background-color: var(--input-bg);
            opacity: 0.9;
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
                
                <a href="casting_forging_orders.php" class="sidebar-link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                    Casting &amp; Forging Orders
                </a>
                <a href="production_planning.php" class="sidebar-link active">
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
                    <div>
                        <h1>Production Planning</h1>
                        <p>Remaining workload and estimated working time for pending parts</p>
                    </div>
                </div>

                <!-- Filters -->
                <div class="filters-container">
                    <form id="filterForm" onsubmit="event.preventDefault(); loadData();" class="filters-grid">
                        <div class="input-group">
                            <label for="machine_type">Machine Type</label>
                            <select id="machine_type" name="machine_type" onchange="loadData()">
                                <option value="cnc" selected>All CNC Machines</option>
                                <option value="LYNX220">1. LYNX220</option>
                                <option value="ACE08">2. ACE08</option>
                                <option value="ACE500">3. ACE500</option>
                                <option value="ACE800">4. ACE800</option>
                                <option value="PUMA400">5. PUMA400</option>
                                <option value="PUMA280">6. PUMA280</option>
                                <option value="vmc">VMC</option>
                            </select>
                        </div>
                        <div class="input-group">
                            <label for="date_from">Date From</label>
                            <input type="date" id="date_from" name="date_from">
                        </div>
                        <div class="input-group">
                            <label for="date_to">Date To</label>
                            <input type="date" id="date_to" name="date_to">
                        </div>
                        <div class="input-group">
                            <label for="jc_no">JC No.</label>
                            <input type="text" id="jc_no" name="jc_no" placeholder="All">
                        </div>
                        <div class="input-group">
                            <label for="part_no">Part No.</label>
                            <input type="text" id="part_no" name="part_no" placeholder="All">
                        </div>
                        <div class="input-group" style="display: flex; align-items: center; gap: 0.5rem; padding-bottom: 0.5rem;">
                            <input type="checkbox" id="hide_completed" name="hide_completed" style="width: 18px; height: 18px; accent-color: var(--primary); cursor: pointer;" onchange="loadData()">
                            <label for="hide_completed" style="margin-bottom: 0; cursor: pointer; font-size: 0.9rem; user-select: none;">Hide Completed</label>
                        </div>
                        <div>
                            <button type="submit" class="btn-primary" style="width: 100%;">Search / Calculate</button>
                        </div>
                    </form>
                </div>

                <!-- KPIs -->
                <div class="kpi-container">
                    <div class="kpi-card">
                        <div class="kpi-title" id="kpi_title_qty">Total CNC Remaining Qty</div>
                        <div class="kpi-value" id="kpi_total_qty" style="color: var(--primary);">0</div>
                    </div>
                    <div class="kpi-card">
                        <div class="kpi-title">Completed (Good)</div>
                        <div class="kpi-value" id="kpi_good_qty">0</div>
                    </div>
                    <div class="kpi-card">
                        <div class="kpi-title">Rejection</div>
                        <div class="kpi-value" id="kpi_rejection" style="color: var(--danger, #ef4444);">0</div>
                    </div>
                    <div class="kpi-card">
                        <div class="kpi-title">Est. Remaining Time</div>
                        <div class="kpi-value" id="kpi_est_time">0 hrs</div>
                    </div>
                    <div class="kpi-card">
                        <div class="kpi-title">Est. Working Days</div>
                        <div class="kpi-value" id="kpi_working_days">0 days</div>
                    </div>
                </div>

                <!-- Machine Breakdown -->
                <div class="form-section" style="margin-bottom: 2rem;">
                    <div class="table-section-title" id="machine_table_title">CNC Machine Breakdown</div>
                    <div class="table-responsive">
                        <table class="erp-table">
                            <thead>
                                <tr>
                                    <th>Machine</th>
                                    <th>Remaining Qty</th>
                                    <th>Shift Capacity (36,000s)</th>
                                    <th>Completed (Good)</th>
                                    <th>Reject</th>
                                    <th>Avg Cycle Time</th>
                                    <th>Est. Remaining Time</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="machineBreakdownBody">
                                <!-- Populated by JS -->
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Item Breakdown -->
                <div class="form-section">
                    <div class="table-section-title">Item-wise Remaining Workload</div>
                    <div class="table-responsive">
                        <table class="erp-table" id="itemTable">
                            <thead>
                                <tr>
                                    <th>Part No.</th>
                                    <th>Item</th>
                                    <th>JC</th>
                                    <th id="th_machine_col">Machine &amp; Op</th>
                                    <th>Batch Qty</th>
                                    <th>Completed</th>
                                    <th>Remaining Qty &amp; %</th>
                                    <th>Cycle Time</th>
                                    <th>Shift Capacity (36,000s)</th>
                                    <th>Est. Remaining Time</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="itemBreakdownBody">
                                <!-- Populated by JS -->
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </main>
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

        // DataTable instance
        let itemDataTable = null;

        // Fetch Data
        async function loadData() {
            const dateFrom = document.getElementById('date_from').value;
            const dateTo = document.getElementById('date_to').value;
            const jcNo = document.getElementById('jc_no').value;
            const partNo = document.getElementById('part_no').value;
            const machineType = document.getElementById('machine_type').value;
            const hideCompleted = document.getElementById('hide_completed').checked ? '1' : '0';

            const url = `api/machine_production_data.php?machine_type=${encodeURIComponent(machineType)}&date_from=${dateFrom}&date_to=${dateTo}&jc_no=${encodeURIComponent(jcNo)}&part_no=${encodeURIComponent(partNo)}&hide_completed=${hideCompleted}`;
            
            try {
                const response = await fetch(url);
                const result = await response.json();
                
                if (result.success) {
                    const mType = result.machine_type || 'CNC';
                    const isSpecific = result.is_specific;

                    document.getElementById('kpi_title_qty').textContent = 'Total ' + mType + ' Remaining Qty';
                    document.getElementById('machine_table_title').textContent = isSpecific
                        ? mType + ' Operations Breakdown'
                        : mType + ' Machine Models Breakdown';
                    document.getElementById('th_machine_col').textContent = 'Machine & Op';

                    // Update KPIs
                    document.getElementById('kpi_total_qty').textContent = (result.summary.total_remaining_qty ?? result.summary.total_qty).toLocaleString();
                    document.getElementById('kpi_good_qty').textContent = result.summary.total_good_qty.toLocaleString();
                    document.getElementById('kpi_rejection').textContent = result.summary.total_rejection.toLocaleString();
                    document.getElementById('kpi_est_time').textContent = result.summary.total_estimated_hours + ' hrs';
                    document.getElementById('kpi_working_days').textContent = result.summary.estimated_working_days + ' days';
                    
                    // Update Machine Breakdown
                    const mbBody = document.getElementById('machineBreakdownBody');
                    mbBody.innerHTML = '';
                    
                    const entries = Object.entries(result.machine_summary || {});
                    if (entries.length === 0) {
                        mbBody.innerHTML = '<tr><td colspan="7" style="text-align: center; color: var(--text-muted); padding: 1.5rem;">No machine data available</td></tr>';
                    } else {
                        for (const [machine, data] of entries) {
                            let status = data.status || 'Pending';
                            let statusClass = 'status-pending';
                            if (status === 'Running') statusClass = 'status-running';
                            else if (status === 'Completed') statusClass = 'status-completed';
                            else if (status === 'Idle') statusClass = 'status-idle';
                            
                            // Check if this row can be clicked to drill down into a specific machine
                            const canDrillDown = !isSpecific && data.machine_model && document.querySelector(`#machine_type option[value="${data.machine_model}"]`);
                            const machineNameHtml = canDrillDown
                                ? `<a href="javascript:void(0)" onclick="selectMachine('${data.machine_model}')" style="color: var(--primary); text-decoration: underline; font-weight: 700; cursor: pointer;" title="Click to view ${data.machine_model} details">${machine} 🔍</a>`
                                : `<strong>${machine}</strong>`;

                            const row = `
                                <tr>
                                    <td>${machineNameHtml}</td>
                                    <td><span class="badge-remaining">${(data.planned_qty || 0).toLocaleString()} <span style="font-size:0.75rem; opacity:0.85;">(${data.remaining_pct || 0}%)</span></span></td>
                                    <td><strong style="color: #4338ca;">${data.shift_capacity > 0 ? (data.shift_capacity.toLocaleString() + ' pcs/shift') : '-'}</strong></td>
                                    <td><span class="badge-done">${(data.good_qty || 0).toLocaleString()}</span></td>
                                    <td>${(data.reject || 0).toLocaleString()}</td>
                                    <td>${data.cycle_time > 0 ? data.cycle_time + ' sec' : '-'}</td>
                                    <td><strong style="color: #4f46e5;">${(data.estimated_hours || 0).toFixed(2)} hr</strong></td>
                                    <td class="${statusClass}">${status}</td>
                                </tr>
                            `;
                            mbBody.innerHTML += row;
                        }
                    }

                    // Update Item Breakdown
                    if (itemDataTable) {
                        itemDataTable.destroy();
                        itemDataTable = null;
                    }
                    
                    const ibBody = document.getElementById('itemBreakdownBody');
                    ibBody.innerHTML = '';
                    
                    if (!result.item_breakdown || result.item_breakdown.length === 0) {
                        ibBody.innerHTML = `<tr><td colspan="11" style="text-align: center; color: var(--text-muted); padding: 2rem; font-size: 0.95rem;">No active or pending production jobs found for <strong>${mType}</strong>.</td></tr>`;
                    } else {
                        result.item_breakdown.forEach(item => {
                            let status = item.status || 'Pending';
                            let statusClass = 'status-pending';
                            if (status === 'Running') statusClass = 'status-running';
                            else if (status === 'Completed') statusClass = 'status-completed';
                            
                            const row = `
                                <tr>
                                    <td><strong>${item.part_no}</strong></td>
                                    <td>${item.item}</td>
                                    <td>${item.jc}</td>
                                    <td><span style="background: rgba(99, 102, 241, 0.1); color: var(--primary); padding: 3px 8px; border-radius: 4px; font-weight: 600; font-size: 0.85rem; white-space: nowrap;">${item.machine}</span></td>
                                    <td>${item.batch_qty.toLocaleString()}</td>
                                    <td><span class="badge-done">${item.good.toLocaleString()}</span></td>
                                    <td><span class="badge-remaining">${item.remaining_qty.toLocaleString()} <span style="font-size:0.75rem; opacity:0.85;">(${item.remaining_pct || 0}%)</span></span></td>
                                    <td><strong>${item.cycle_time > 0 ? item.cycle_time + ' sec' : '-'}</strong></td>
                                    <td><strong style="color: #4338ca;">${item.shift_capacity > 0 ? item.shift_capacity.toLocaleString() + ' pcs/shift' : '-'}</strong></td>
                                    <td><strong style="color: #4f46e5;">${item.est_hours > 0 ? item.est_hours + ' hr' : '-'}</strong></td>
                                    <td class="${statusClass}">${status}</td>
                                </tr>
                            `;
                            ibBody.innerHTML += row;
                        });
                        
                        // Initialize DataTable
                        itemDataTable = new simpleDatatables.DataTable("#itemTable", {
                            searchable: true,
                            fixedHeight: false,
                            perPage: 10,
                            perPageSelect: [10, 25, 50, 100]
                        });
                    }

                } else {
                    console.error('API Error:', result.error);
                    alert('Error loading data: ' + result.error);
                }
            } catch (err) {
                console.error('Fetch error:', err);
            }
        }

        // Drill down helper
        function selectMachine(machineName) {
            const sel = document.getElementById('machine_type');
            if (sel) {
                sel.value = machineName;
                loadData();
            }
        }

        // Initial load
        document.addEventListener('DOMContentLoaded', loadData);
    </script>
</body>
</html>
