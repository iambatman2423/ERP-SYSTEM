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
    <title>ERP System - Rejection data</title>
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
        <div class="erp-header" style="text-align: center;">
            <h1>Rejection Item Details</h1>
            <p>Enter the basic item details</p>
        </div>

        <form class="erp-form" action="" method="POST">
            <!-- Basic Details -->
            <div class="form-section">
                <div class="section-title">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                    Item Details
                </div>
                <div class="input-grid">
                    <div class="input-group">
                        <label for="item_name">Item name</label>
                        <input type="text" id="item_name" name="item_name" placeholder="Enter Item Name" required>
                    </div>
                    <div class="input-group">
                        <label for="jc_no">Job card no.</label>
                        <input type="text" id="jc_no" name="jc_no" placeholder="Enter Job card no." required>
                    </div>
                    <div class="input-group">
                        <label for="batch_qty">Batch qty</label>
                        <input type="number" id="batch_qty" name="batch_qty" placeholder="Enter Batch Qty" min="0">
                    </div>
                </div>
            </div>

            <div style="display: flex; gap: 1rem; margin-top: 2rem; flex-wrap: wrap;">
                <button type="submit" class="submit-btn" id="fetchDataBtn" style="flex: 1; min-width: 160px;">Check Rejection Data</button>
                <button type="reset" class="submit-btn" style="flex: 1; min-width: 160px; background: #6b7280; box-shadow: 0 10px 20px -5px rgba(107, 114, 128, 0.4);" onclick="document.getElementById('rejectionResults').style.display='none';">Reset Form</button>
            </div>
        </form>

        <!-- Results Section -->
        <div id="rejectionResults" style="display: none; margin-top: 2rem; background: var(--bg-secondary); padding: 1.5rem; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);">
            <div class="section-title" style="margin-bottom: 1rem; color: var(--text-main); font-weight: 600; display: flex; align-items: center; gap: 0.5rem;">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="var(--danger, #ef4444)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                Rejection Data Found
            </div>
            <div id="rejectionContent" style="color: var(--text-muted);">
                <!-- Data will be populated here -->
            </div>
        </div>
    </div>
    
    <script>
        document.querySelector('.erp-form').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const btn = document.getElementById('fetchDataBtn');
            const originalText = btn.innerText;
            btn.innerText = 'Checking...';
            btn.disabled = true;

            const formData = new FormData(this);
            
            fetch('fetch_rejection_data.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                btn.innerText = originalText;
                btn.disabled = false;
                
                const resultsDiv = document.getElementById('rejectionResults');
                const contentDiv = document.getElementById('rejectionContent');
                
                resultsDiv.style.display = 'block';
                
                if (data.success) {
                    let html = '<div style="margin-bottom: 1.5rem;">';
                    html += `<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1rem;">`;
                    
                    // Basic & Stage Status
                    const stages = [
                        {key: 'bandshaw', label: 'Bandshaw'},
                        {key: 'proof_machine', label: 'Proof Machine'},
                        {key: 'wirecut', label: 'Wirecut'},
                        {key: 'ep', label: 'EP'},
                        {key: 'zinc_plating', label: 'Zinc Plating'},
                        {key: 'iceywax', label: 'Iceywax'},
                        {key: 'pp', label: 'PP'},
                        {key: 'deburing', label: 'Deburing'},
                        {key: 'tnsoreily', label: 'Tnsoreily'},
                        {key: 'ready_to_dispatch', label: 'Ready to Dispatch'}
                    ];

                    stages.forEach(s => {
                        if (data.data[s.key]) {
                            html += `<div style="background: var(--bg-main); padding: 0.75rem; border-radius: 8px; border: 1px solid var(--border-color);">
                                        <div style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted);">${s.label}</div>
                                        <div style="font-weight: 500; margin-top: 0.25rem;">${data.data[s.key]}</div>
                                    </div>`;
                        }
                    });
                    html += `</div>`;

                    if (data.rejections.length > 0) {
                        html += '<h4 style="margin: 1.5rem 0 0.5rem 0; color: var(--text-main);">Machine Data (Qty & Rejections)</h4>';
                        html += '<table style="width: 100%; border-collapse: collapse; margin-top: 0.5rem;">';
                        html += '<tr style="border-bottom: 2px solid var(--border-color); text-align: left;">';
                        html += '<th style="padding: 0.75rem; color: var(--text-main);">Machine</th>';
                        html += '<th style="padding: 0.75rem; color: var(--text-main);">Processed Qty</th>';
                        html += '<th style="padding: 0.75rem; color: var(--text-main);">Rejected Qty</th>';
                        html += '<th style="padding: 0.75rem; color: var(--text-main);">Reason</th>';
                        html += '</tr>';
                        
                        let totalRejects = 0;
                        let totalProcessed = 0;
                        data.rejections.forEach(rej => {
                            totalRejects += parseInt(rej.reject_qty || 0);
                            totalProcessed += parseInt(rej.processed_qty || 0);
                            
                            html += '<tr style="border-bottom: 1px solid var(--border-color);">';
                            html += `<td style="padding: 0.75rem;">${rej.machine}</td>`;
                            html += `<td style="padding: 0.75rem; color: var(--success, #10b981); font-weight: 500;">${rej.processed_qty || '-'}</td>`;
                            
                            const rejColor = rej.reject_qty > 0 ? 'var(--danger, #ef4444)' : 'var(--text-main)';
                            html += `<td style="padding: 0.75rem; color: ${rejColor}; font-weight: 500;">${rej.reject_qty || '-'}</td>`;
                            let reasonHtml = '-';
                            if (rej.reason) {
                                reasonHtml = rej.reason.split(',').map(r => {
                                    const val = r.trim();
                                    return val ? `<span style="display: inline-block; background-color: var(--input-bg, #f8fafc); border: 1px solid var(--border-color, #e2e8f0); color: var(--text-main, #0f172a); border-radius: 9999px; padding: 0.25rem 0.75rem; font-size: 0.85rem; margin-right: 0.4rem; margin-bottom: 0.3rem; white-space: nowrap; box-shadow: 0 1px 3px rgba(0,0,0,0.05); font-weight: 500;">${val}</span>` : '';
                                }).join('');
                            }
                            html += `<td style="padding: 0.75rem; line-height: 2;">${reasonHtml}</td>`;
                            html += '</tr>';
                        });
                        html += '</table>';
                        html += `<div style="margin-top: 1rem; padding-top: 1rem; border-top: 2px solid var(--border-color); display: flex; justify-content: space-between; font-weight: 600; color: var(--text-main);">
                                    <span>Total Rejections:</span>
                                    <span style="color: var(--danger, #ef4444);">${totalRejects}</span>
                                </div>`;
                    } else {
                        html += '<div style="padding: 1rem; text-align: center; color: var(--success, #10b981);">No machine operations/rejections recorded for this item yet!</div>';
                    }
                    
                    html += '</div>';
                    contentDiv.innerHTML = html;
                } else {
                    contentDiv.innerHTML = `<div style="padding: 1rem; text-align: center; color: var(--danger, #ef4444);">${data.message}</div>`;
                }
            })
            .catch(err => {
                btn.innerText = originalText;
                btn.disabled = false;
                
                const resultsDiv = document.getElementById('rejectionResults');
                const contentDiv = document.getElementById('rejectionContent');
                resultsDiv.style.display = 'block';
                contentDiv.innerHTML = '<div style="padding: 1rem; text-align: center; color: var(--danger, #ef4444);">An error occurred while fetching data.</div>';
                console.error(err);
            });
        });
    </script>
    </main>
</div>
</body>
</html>
