<?php
require_once __DIR__ . '/core.php';
pos_require_admin();
header('Content-Type: application/json; charset=utf-8');

$response = array('success' => false, 'messages' => 'Unable to import brands.');
$tempFile = null;
$transactionStarted = false;

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['brandfile'])) {
        throw new Exception('Select a CSV, XLS or XLSX file.');
    }
    $upload = $_FILES['brandfile'];
    if (!isset($upload['error']) || $upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) {
        throw new Exception('The uploaded file could not be received.');
    }
    if ($upload['size'] <= 0 || $upload['size'] > 10 * 1024 * 1024) {
        throw new Exception('The import file must be smaller than 10 MB.');
    }
    $extension = strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, array('csv', 'xls', 'xlsx'), true)) {
        throw new Exception('Only CSV, XLS and XLSX files are supported.');
    }

    $library = __DIR__ . '/../libraries/phpexcel/PHPExcel.php';
    $ioFactory = __DIR__ . '/../libraries/phpexcel/PHPExcel/IOFactory.php';
    if (!is_file($library) || !is_file($ioFactory)) {
        throw new Exception('The spreadsheet import library is unavailable.');
    }
    require_once $library;
    require_once $ioFactory;

    $tempFile = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'pos-brand-' . bin2hex(random_bytes(16)) . '.' . $extension;
    if (!move_uploaded_file($upload['tmp_name'], $tempFile)) {
        throw new Exception('Could not store the uploaded import file.');
    }

    $workbook = PHPExcel_IOFactory::load($tempFile);
    $sheet = $workbook->getSheet(0);
    $lastRow = (int) $sheet->getHighestRow();
    if ($lastRow < 2) throw new Exception('The import file has no brand rows.');

    $connect->begin_transaction();
    $transactionStarted = true;
    $find = $connect->prepare('SELECT brand_id FROM brands WHERE brand_name = ? LIMIT 1');
    $insert = $connect->prepare('INSERT INTO brands (brand_name, brand_active, brand_status) VALUES (?, ?, 1)');
    if (!$find || !$insert) throw new Exception('Could not prepare brand import statements.');

    $added = 0;
    $skipped = 0;
    for ($rowNumber = 2; $rowNumber <= $lastRow; $rowNumber++) {
        $cells = $sheet->rangeToArray('A' . $rowNumber . ':B' . $rowNumber, null, true, false);
        $brandName = isset($cells[0][0]) ? trim((string) $cells[0][0]) : '';
        $activeValue = isset($cells[0][1]) ? trim((string) $cells[0][1]) : '';
        $active = is_numeric($activeValue) && (float) $activeValue === (float) (int) $activeValue ? (int) $activeValue : false;

        if ($brandName === '' && $activeValue === '') continue;
        if ($brandName === '' || strlen($brandName) > 255 || !in_array($active, array(1, 2), true)) {
            throw new Exception('Invalid brand name or status on spreadsheet row ' . $rowNumber . '. Status must be 1 (Available) or 2 (Not Available).');
        }

        $find->bind_param('s', $brandName);
        if (!$find->execute()) throw new Exception('Could not check for an existing brand.');
        $find->store_result();
        if ($find->num_rows > 0) {
            $skipped++;
            $find->free_result();
            continue;
        }
        $find->free_result();

        $insert->bind_param('si', $brandName, $active);
        if (!$insert->execute()) throw new Exception('Could not import brand on spreadsheet row ' . $rowNumber . '.');
        $added++;
    }

    $find->close();
    $insert->close();
    $connect->commit();
    $transactionStarted = false;
    $response = array(
        'success' => true,
        'messages' => 'Import complete. Added ' . $added . ' brand(s); skipped ' . $skipped . ' existing brand(s).'
    );
} catch (Exception $e) {
    if ($transactionStarted) $connect->rollback();
    error_log('POS brand import failed: ' . $e->getMessage());
    $response = array('success' => false, 'messages' => $e->getMessage());
} catch (Throwable $e) {
    if ($transactionStarted) $connect->rollback();
    error_log('POS brand import failed: ' . $e->getMessage());
    $response = array('success' => false, 'messages' => 'The spreadsheet could not be processed.');
}

if ($tempFile !== null && is_file($tempFile)) @unlink($tempFile);
echo json_encode($response);
?>