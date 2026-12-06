<?php
require_once(__DIR__ . '/inc/auth.php');
requireLogin();

require_once(__DIR__ . '/inc/config/constants.php');
require_once(__DIR__ . '/inc/config/db.php');

$requestMethod = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : (isset($_POST) ? 'POST' : 'GET');

if ($requestMethod === 'POST') {
    $id = isset($_POST['id']) && !empty($_POST['id']) ? (int)$_POST['id'] : null;
    $module = isset($_POST['module']) ? htmlentities($_POST['module']) : 'forging';
    $itemId = isset($_POST['item_id']) ? htmlentities($_POST['item_id']) : '';
    $itemName = isset($_POST['item_name']) ? htmlentities($_POST['item_name']) : '';
    $itemPartNo = isset($_POST['item_part_no']) ? htmlentities($_POST['item_part_no']) : '';
    $customerCode = isset($_POST['customer_code']) ? htmlentities($_POST['customer_code']) : null;
    $materialGrade = isset($_POST['material_grade']) ? htmlentities($_POST['material_grade']) : null;
    $inputWeight = isset($_POST['input_weight']) ? $_POST['input_weight'] : null;
    $finishWeight = isset($_POST['finish_weight']) ? $_POST['finish_weight'] : null;
    $scraperPc = isset($_POST['scraper_pc']) ? $_POST['scraper_pc'] : null;
    $lynxRate = isset($_POST['lynx_rate']) ? $_POST['lynx_rate'] : null;
    $pumaRate = isset($_POST['puma_rate']) ? $_POST['puma_rate'] : null;
    $sl10Rate = isset($_POST['sl10_rate']) ? $_POST['sl10_rate'] : null;
    $ace520Rate = isset($_POST['ace520_rate']) ? $_POST['ace520_rate'] : null;
    $ace800Rate = isset($_POST['ace800_rate']) ? $_POST['ace800_rate'] : null;
    $ace450Rate = isset($_POST['ace450_rate']) ? $_POST['ace450_rate'] : null;
    $vmcRate = isset($_POST['vmc_rate']) ? $_POST['vmc_rate'] : null;
    $bandshawRate = isset($_POST['bandshaw_rate']) ? $_POST['bandshaw_rate'] : null;
    $bandshawMachine = isset($_POST['bandshaw_machine']) ? htmlentities($_POST['bandshaw_machine']) : null;
    $bandshawTime = isset($_POST['bandshaw_time']) ? htmlentities($_POST['bandshaw_time']) : null;
    $cnc1Time = isset($_POST['cnc1_time']) ? htmlentities($_POST['cnc1_time']) : null;
    $cnc2Time = isset($_POST['cnc2_time']) ? htmlentities($_POST['cnc2_time']) : null;
    $cnc3Time = isset($_POST['cnc3_time']) ? htmlentities($_POST['cnc3_time']) : null;
    $cnc4Time = isset($_POST['cnc4_time']) ? htmlentities($_POST['cnc4_time']) : null;
    $vmc1Time = isset($_POST['vmc1_time']) ? htmlentities($_POST['vmc1_time']) : null;
    $vmc2Time = isset($_POST['vmc2_time']) ? htmlentities($_POST['vmc2_time']) : null;
    $vmc3Time = isset($_POST['vmc3_time']) ? htmlentities($_POST['vmc3_time']) : null;
    $vmc4Time = isset($_POST['vmc4_time']) ? htmlentities($_POST['vmc4_time']) : null;
    $cutRate = isset($_POST['cut_rate']) ? $_POST['cut_rate'] : null;
    $heatTreatmentRate = isset($_POST['heat_treatment_rate']) ? $_POST['heat_treatment_rate'] : null;
    $blackOxideRate = isset($_POST['black_oxide_rate']) ? $_POST['black_oxide_rate'] : null;
    $zincPlatingRate = isset($_POST['zinc_plating_rate']) ? $_POST['zinc_plating_rate'] : null;
    $blastingRate = isset($_POST['blasting_rate']) ? $_POST['blasting_rate'] : null;
    $epRate = isset($_POST['ep_rate']) ? $_POST['ep_rate'] : null;
    $castingRate = isset($_POST['casting_rate']) ? $_POST['casting_rate'] : null;
    $castingDieNo = isset($_POST['casting_die_no']) ? htmlentities($_POST['casting_die_no']) : null;
    $forgingRate = isset($_POST['forging_rate']) ? $_POST['forging_rate'] : null;
    $cncMachine = isset($_POST['cnc_machine']) ? htmlentities($_POST['cnc_machine']) : null;
    $vmcMachine = isset($_POST['vmc_machine']) ? htmlentities($_POST['vmc_machine']) : null;
    $forgingMachine = isset($_POST['forging_machine']) ? htmlentities($_POST['forging_machine']) : null;
    $rawMaterialType = isset($_POST['raw_material_type']) ? htmlentities($_POST['raw_material_type']) : null;
    $rawMaterialSupplier = isset($_POST['raw_material_supplier']) ? htmlentities($_POST['raw_material_supplier']) : null;
    $rawMaterialSource = isset($_POST['raw_material_source']) ? htmlentities($_POST['raw_material_source']) : null;
    $rawMaterialRate = isset($_POST['raw_material_rate']) ? $_POST['raw_material_rate'] : null;
    $castingProcess = isset($_POST['casting_process']) ? htmlentities($_POST['casting_process']) : null;
    $castingMoldType = isset($_POST['casting_mold_type']) ? htmlentities($_POST['casting_mold_type']) : null;
    $ringRollingDiameter = isset($_POST['ring_rolling_diameter']) ? $_POST['ring_rolling_diameter'] : null;
    $ringRollingThickness = isset($_POST['ring_rolling_thickness']) ? $_POST['ring_rolling_thickness'] : null;
    $ringRollingSpeed = isset($_POST['ring_rolling_speed']) ? $_POST['ring_rolling_speed'] : null;
    $ringRollingRate = isset($_POST['ring_rolling_rate']) ? $_POST['ring_rolling_rate'] : null;
    $specialRate = isset($_POST['special_rate']) ? $_POST['special_rate'] : null;
    $additionalRate = isset($_POST['additional_rate']) ? $_POST['additional_rate'] : null;
    $totalRatePc = isset($_POST['total_rate_pc']) ? $_POST['total_rate_pc'] : null;

    if (!empty($itemName) && !empty($itemPartNo)) {
        try {
            if ($id) {
                $checkSql = 'SELECT id FROM erp_item_input WHERE item_part_no = ? AND item_name = ? AND module = ? AND id != ?';
                $checkStmt = executeQuery($checkSql, [$itemPartNo, $itemName, $module, $id], 'sssi');
            } else {
                $checkSql = 'SELECT id FROM erp_item_input WHERE item_part_no = ? AND item_name = ? AND module = ?';
                $checkStmt = executeQuery($checkSql, [$itemPartNo, $itemName, $module], 'sss');
            }
            $existingRows = fetchResults($checkStmt);
            
            if (count($existingRows) > 0) {
                header('Location: erp_item_input.php?status=error&message=' . urlencode('Item is already exist'));
                exit();
            }

            if ($id) {
                $sql = 'UPDATE erp_item_input SET 
                    module=?, item_id=?, item_name=?, item_part_no=?, customer_code=?, material_grade=?, input_weight=?, finish_weight=?, scraper_pc=?,
                    lynx_rate=?, puma_rate=?, sl10_rate=?, ace520_rate=?, ace800_rate=?, ace450_rate=?, vmc_rate=?, bandshaw_rate=?, bandshaw_machine=?, bandshaw_time=?,
                    cnc1_time=?, cnc2_time=?, cnc3_time=?, cnc4_time=?,
                    vmc1_time=?, vmc2_time=?, vmc3_time=?, vmc4_time=?,
                    cut_rate=?, heat_treatment_rate=?, black_oxide_rate=?, zinc_plating_rate=?, blasting_rate=?, ep_rate=?, casting_rate=?, casting_die_no=?, forging_rate=?, cnc_machine=?, vmc_machine=?, forging_machine=?,
                    raw_material_type=?, raw_material_supplier=?, raw_material_source=?, raw_material_rate=?,
                    casting_process=?, casting_mold_type=?,
                    ring_rolling_diameter=?, ring_rolling_thickness=?, ring_rolling_speed=?, ring_rolling_rate=?,
                    special_rate=?, additional_rate=?, total_rate_pc=?
                    WHERE id = ?';
            } else {
                $sql = 'INSERT INTO erp_item_input (
                    module, item_id, item_name, item_part_no, customer_code, material_grade, input_weight, finish_weight, scraper_pc,
                    lynx_rate, puma_rate, sl10_rate, ace520_rate, ace800_rate, ace450_rate, vmc_rate, bandshaw_rate, bandshaw_machine, bandshaw_time,
                    cnc1_time, cnc2_time, cnc3_time, cnc4_time,
                    vmc1_time, vmc2_time, vmc3_time, vmc4_time,
                    cut_rate, heat_treatment_rate, black_oxide_rate, zinc_plating_rate, blasting_rate, ep_rate, casting_rate, casting_die_no, forging_rate, cnc_machine, vmc_machine, forging_machine,
                    raw_material_type, raw_material_supplier, raw_material_source, raw_material_rate,
                    casting_process, casting_mold_type,
                    ring_rolling_diameter, ring_rolling_thickness, ring_rolling_speed, ring_rolling_rate,
                    special_rate, additional_rate, total_rate_pc
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?,
                    ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?,
                    ?, ?,
                    ?, ?, ?, ?,
                    ?, ?, ?
                )';
            }

            $params = [
                $module, $itemId, $itemName, $itemPartNo, $customerCode, $materialGrade, $inputWeight, $finishWeight, $scraperPc,
                $lynxRate, $pumaRate, $sl10Rate, $ace520Rate, $ace800Rate, $ace450Rate, $vmcRate, $bandshawRate, $bandshawMachine, $bandshawTime,
                $cnc1Time, $cnc2Time, $cnc3Time, $cnc4Time,
                $vmc1Time, $vmc2Time, $vmc3Time, $vmc4Time,
                $cutRate, $heatTreatmentRate, $blackOxideRate, $zincPlatingRate, $blastingRate, $epRate, $castingRate, $castingDieNo, $forgingRate, $cncMachine, $vmcMachine, $forgingMachine,
                $rawMaterialType, $rawMaterialSupplier, $rawMaterialSource, $rawMaterialRate,
                $castingProcess, $castingMoldType,
                $ringRollingDiameter, $ringRollingThickness, $ringRollingSpeed, $ringRollingRate,
                $specialRate, $additionalRate, $totalRatePc
            ];

            $types = 'ssssssdddddddddddssssssssssdddddddsdssssssdssddddddd';

            if ($id) {
                $params[] = $id;
                $types .= 'i';
            }

            $stmt = executeQuery($sql, $params, $types);
            
            header('Location: erp_item_list.php?status=success');
            exit();
        } catch (Exception $e) {
            $msg = (defined('DEBUG_MODE') && DEBUG_MODE) ? 'Error: ' . $e->getMessage() : 'An error occurred while saving the record. Please try again.';
            header('Location: erp_item_input.php?status=error&message=' . urlencode($msg));
            exit();
        }
    } else {
        header('Location: erp_item_input.php?status=error&message=' . urlencode('Please enter the required item fields.'));
        exit();
    }
}
