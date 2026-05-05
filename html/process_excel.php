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
    $spreadsheet = IOFactory::load($inputFileName);
    $sheet = $spreadsheet->getActiveSheet();
    $data = $sheet->toArray(null, true, true);

    if (count($data) === 0) {
        $response['message'] = 'El archivo está vacío';
        echo json_encode($response);
        exit;
    }

    $headers = array_values($data[0]);
    $allRows = array_slice($data, 1);
    $tipo = isset($_POST['tipo']) ? $_POST['tipo'] : '';

    // Si viene tipo → procesar con reglas y guardar en BD
    if ($tipo !== '') {
        $dataRows = [];
        foreach ($allRows as $row) {
            $dataRows[] = array_values($row);
        }

        switch ($tipo) {
            case 'ligeros':
                require_once 'reglas_ligeros.php';
                $resultados = aplicarReglasLigeros($headers, $dataRows);

                // Error de columnas faltantes
                if (isset($resultados['error_columnas']) && $resultados['error_columnas']) {
                    $response['message'] = 'Columnas faltantes en el Excel: ' . implode(', ', $resultados['faltantes']);
                    echo json_encode($response);
                    exit;
                }

                // Error de conexión BD
                if (isset($resultados['error_bd'])) {
                    $response['message'] = 'Error de base de datos: ' . $resultados['error_bd'];
                    echo json_encode($response);
                    exit;
                }

                require_once 'guardar_bd.php';
                $resGuardado = guardarResultadosCatalogo($resultados);

                $response['success'] = true;
                $response['data'] = [
                    'tipo' => 'resultado',
                    'total' => count($resultados),
                    'insertados' => $resGuardado['insertados'],
                    'errores' => $resGuardado['errores'],
                    'mockup_log' => $resGuardado['mockup_log']
                ];
                break;

            case 'motos':
                require_once 'reglas_motos.php';
                $resultados = aplicarReglasMotos($dataRows);
                $response['success'] = true;
                $response['message'] = 'Reglas de motos aún no implementadas';
                break;

            case 'ep':
                require_once 'reglas_ep.php';
                $resultados = aplicarReglasEp($dataRows);
                $response['success'] = true;
                $response['message'] = 'Reglas de EP aún no implementadas';
                break;

            default:
                $response['message'] = 'Tipo de vehículo no válido';
                break;
        }

    } else {
        // Sin tipo → preview de 10 filas
        $previewRows = array_slice($allRows, 0, 10);
        $rows = [];
        foreach ($previewRows as $row) {
            $rows[] = array_values($row);
        }

        $response['success'] = true;
        $response['data'] = [
            'tipo' => 'preview',
            'headers' => $headers,
            'rows' => $rows
        ];
    }

} catch (Exception $e) {
    $response['message'] = 'Error al procesar el archivo: ' . $e->getMessage();
}

echo json_encode($response);
