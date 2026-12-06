<?php
require_once 'inc/auth.php';
requireLogin();
require_once(__DIR__ . '/inc/config/db.php');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (ob_get_length()) ob_clean(); // Ensure no prior output breaks JSON
    $item_name = isset($_POST['item_name']) ? trim($_POST['item_name']) : '';
    $jc_no = isset($_POST['jc_no']) ? trim($_POST['jc_no']) : '';
    $batch_qty = isset($_POST['batch_qty']) && $_POST['batch_qty'] !== '' ? (int)trim($_POST['batch_qty']) : null;

    if (empty($item_name) || empty($jc_no)) {
        echo json_encode(['success' => false, 'message' => 'Item name and Job card no are required.']);
        exit;
    }

    try {
        $db = getDBConnection();
        if ($batch_qty !== null) {
            $sql = "SELECT * FROM state_wise_status WHERE item = ? AND jc_no = ? AND batch_qty = ? ORDER BY id DESC LIMIT 1";
            $stmt = executeQuery($sql, [$item_name, $jc_no, $batch_qty], "ssi");
        } else {
            $sql = "SELECT * FROM state_wise_status WHERE item = ? AND jc_no = ? ORDER BY id DESC LIMIT 1";
            $stmt = executeQuery($sql, [$item_name, $jc_no], "ss");
        }
        $results = fetchResults($stmt);

        if ($results && count($results) > 0) {
            $data = $results[0];
            
            // Extract rejection data
            $rejections = [];
            for ($i = 1; $i <= 4; $i++) {
                if (!empty($data["cnc{$i}_reject"]) || !empty($data["cnc{$i}_qty"])) {
                    $rejections[] = [
                        'machine' => "CNC {$i}",
                        'processed_qty' => $data["cnc{$i}_qty"],
                        'reject_qty' => $data["cnc{$i}_reject"],
                        'reason' => $data["cnc{$i}_reason"]
                    ];
                }
            }
            for ($i = 1; $i <= 3; $i++) {
                if (!empty($data["vmc{$i}_reject"]) || !empty($data["vmc{$i}_qty"])) {
                    $rejections[] = [
                        'machine' => "VMC {$i}",
                        'processed_qty' => $data["vmc{$i}_qty"],
                        'reject_qty' => $data["vmc{$i}_reject"],
                        'reason' => $data["vmc{$i}_reason"]
                    ];
                }
            }

            echo json_encode(['success' => true, 'rejections' => $rejections, 'data' => $data]);
        } else {
            echo json_encode(['success' => false, 'message' => 'No data found for this item.']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}
