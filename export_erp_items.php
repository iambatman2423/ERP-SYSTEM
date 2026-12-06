<?php
require_once(__DIR__ . '/inc/auth.php');
requireLogin();

require_once(__DIR__ . '/inc/config/constants.php');
require_once(__DIR__ . '/inc/config/db.php');

$datatype = isset($_GET['datatype']) ? $_GET['datatype'] : 'item_input';
$selectedModule = isset($_GET['module']) ? $_GET['module'] : 'all';
$allowedModules = ['forging', 'raw_material', 'casting', 'ring_rolling'];
if (!in_array($selectedModule, $allowedModules, true)) {
    $selectedModule = 'all';
}

$params = [];
$types = '';
$searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';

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
    $sql .= ' ORDER BY id DESC';
}

if (count($params) > 0) {
    $stmt = executeQuery($sql, $params, $types);
} else {
    $stmt = executeQuery($sql);
}
$rows = fetchResults($stmt);

if ($datatype === 'state_wise_status') {
    $columns = [
        'item' => 'Item',
        'jc_no' => 'JC No',
        'batch_qty' => 'Batch Qty',
        'bandshaw' => 'Bandshaw',
        'proof_machine' => 'Proof machine',
        'cnc1_qty' => 'CNC1 Qty',
        'cnc1_reject' => 'CNC1 Reject',
        'cnc1_reason' => 'CNC1 Reason',
        'cnc2_qty' => 'CNC2 Qty',
        'cnc2_reject' => 'CNC2 Reject',
        'cnc2_reason' => 'CNC2 Reason',
        'cnc3_qty' => 'CNC3 Qty',
        'cnc3_reject' => 'CNC3 Reject',
        'cnc3_reason' => 'CNC3 Reason',
        'cnc4_qty' => 'CNC4 Qty',
        'cnc4_reject' => 'CNC4 Reject',
        'cnc4_reason' => 'CNC4 Reason',
        'vmc1_qty' => 'VMC1 Qty',
        'vmc1_reject' => 'VMC1 Reject',
        'vmc1_reason' => 'VMC1 Reason',
        'vmc2_qty' => 'VMC2 Qty',
        'vmc2_reject' => 'VMC2 Reject',
        'vmc2_reason' => 'VMC2 Reason',
        'vmc3_qty' => 'VMC3 Qty',
        'vmc3_reject' => 'VMC3 Reject',
        'vmc3_reason' => 'VMC3 Reason',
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
} else {
    $commonColumns = [
        'item_id' => 'Item ID',
        'module' => 'Module',
        'item_name' => 'Item Name',
        'item_part_no' => 'Part No',
        'customer_code' => 'Customer Code',
        'material_grade' => 'Material Grade'
    ];

    $moduleColumns = [
        'forging' => [
            'forging_rate' => 'Forging Rate'
        ],
        'raw_material' => [
            'raw_material_rate' => 'Raw Material Rate'
        ],
        'casting' => [
            'casting_die_no' => 'Die No.',
            'casting_rate' => 'Casting Rate',
        ],
        'ring_rolling' => [
            'ring_rolling_rate' => 'Ring Rolling Rate'
        ]
    ];

    $sharedColumns = [
        'input_weight' => 'Input Weight',
        'finish_weight' => 'Finish Weight',
        'scraper_pc' => 'Scraper per pc',
        'lynx_rate' => 'LYNC220 Rate',
        'puma_rate' => 'PUMA Rate',
        'vmc_rate' => 'VMC Rate'
    ];

    if ($selectedModule !== 'casting') {
        $sharedColumns['bandshaw_rate'] = 'Bandshaw Rate';
        $sharedColumns['bandshaw_machine'] = 'Bandshaw Machine';
        $sharedColumns['bandshaw_time'] = 'Bandshaw Time';
    }

    $sharedColumns = array_merge($sharedColumns, [
        'cnc_machine' => 'CNC Machine',
        'cnc1_time' => 'CNC1 Time',
        'cnc2_time' => 'CNC2 Time',
        'cnc3_time' => 'CNC3 Time',
        'cnc4_time' => 'CNC4 Time',
        'vmc_machine' => 'VMC Machine',
        'vmc1_time' => 'VMC1 Time',
        'vmc2_time' => 'VMC2 Time',
        'vmc3_time' => 'VMC3 Time',
        'vmc4_time' => 'VMC4 Time',
        'cut_rate' => 'Cut Rate',
        'heat_treatment_rate' => 'Heat Treatment Rate',
        'black_oxide_rate' => 'Black Oxide Rate',
        'zinc_plating_rate' => 'Zinc Plating Rate',
        'blasting_rate' => 'Blasting Rate',
        'ep_rate' => 'EP Rate',
        'special_rate' => 'Special Rate',
        'additional_rate' => 'Additional Rate',
        'total_rate_pc' => 'Total Rate /pc',
        'created_at' => 'Created At'
    ]);

    if ($selectedModule !== 'all') {
        $columns = array_merge($commonColumns, $moduleColumns[$selectedModule] ?? [], $sharedColumns);
    } else {
        $columns = array_merge(
            $commonColumns,
            $sharedColumns
        );
    }
}

$columnKeys = array_keys($columns);

// Send headers for Excel/CSV
header('Content-Type: application/vnd.ms-excel');
$filename = $datatype === 'state_wise_status' 
    ? 'state_wise_status_records.xls' 
    : 'erp_item_records' . ($selectedModule !== 'all' ? '_' . $selectedModule : '') . '.xls';
header('Content-Disposition: attachment; filename="' . $filename . '"');

$fp = fopen('php://output', 'w');
if ($fp) {
    // Header row
    fputcsv($fp, array_values($columns), "\t");

    foreach ($rows as $row) {
        $outputRow = [];
        foreach ($columnKeys as $key) {
            $val = $row[$key] ?? '';
            if ($key === 'jc_no' && $val !== '') {
                $val = '="' . str_replace('"', '""', $val) . '"';
            }
            $outputRow[] = $val;
        }
        fputcsv($fp, $outputRow, "\t");
    }
    fclose($fp);
}
