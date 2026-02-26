<?php

header('Content-Type: application/json');

require 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$response = ['success' => false, 'data' => null, 'message' => ''];

if (!isset($_FILES['file'])) {
    $response['message'] = 'No se ha subido ningún archivo';
    echo json_encode($response);
    exit;
}

$file = $_FILES['file'];
$extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

$allowedExtensions = ['xlsx', 'xls', 'csv'];

if (!in_array($extension, $allowedExtensions)) {
    $response['message'] = 'Tipo de archivo no válido';
    echo json_encode($response);
    exit;
}

try {
    $inputFileName = $file['tmp_name'];
    
    if ($extension === 'csv') {
        $spreadsheet = IOFactory::load($inputFileName);
        $sheet = $spreadsheet->getActiveSheet();
        $data = $sheet->toArray(null, true, true);
    } else {
        $spreadsheet = IOFactory::load($inputFileName);
        $sheet = $spreadsheet->getActiveSheet();
        $data = $sheet->toArray(null, true, true);
    }

    $headers = [];
    $rows = [];

    if (count($data) > 0) {
        $headers = array_values($data[0]);
        $dataRows = array_slice($data, 1, 10);
        
        foreach ($dataRows as $row) {
            $rows[] = array_values($row);
        }
    }

    $response['success'] = true;
    $response['data'] = [
        'headers' => $headers,
        'rows' => $rows
    ];

} catch (Exception $e) {
    $response['message'] = 'Error al procesar el archivo: ' . $e->getMessage();
}

echo json_encode($response);
