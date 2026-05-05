<?php

require_once 'guardar_bd.php';

// Columnas que deben existir en el Excel para ligeros
define('LIGEROS_COLUMNAS_REQUERIDAS', [
    'CATEGORIA', 'SESA', 'OCRA', 'ID_MARCA_AMIS', 'ID_TRANSPORTE',
    'PRECIO_AUT', 'id_clase', 'id_marca', 'id_modelo', 'id_version', 'id_ano'
]);

// Campos que se rellenan con 0 si están vacíos (Regla 1)
define('LIGEROS_CAMPOS_DEFAULT_CERO', [
    'CATEGORIA', 'SESA', 'OCRA', 'ID_MARCA_AMIS', 'ID_TRANSPORTE'
]);

// Campos que deben quedar siempre vacíos (Regla 4)
define('LIGEROS_CAMPOS_VACIOS', [
    'id_clase', 'id_marca', 'id_modelo', 'id_version', 'id_ano'
]);

/**
 * Valida que las columnas requeridas existan en los headers del Excel.
 * Retorna array de columnas faltantes (vacío si todo OK).
 */
function validarColumnasLigeros($headers) {
    $headersNorm = array_map('trim', $headers);
    $faltantes = [];
    foreach (LIGEROS_COLUMNAS_REQUERIDAS as $col) {
        if (!in_array($col, $headersNorm)) {
            $faltantes[] = $col;
        }
    }
    return $faltantes;
}

/**
 * Aplica las reglas de negocio para vehículos ligeros.
 *
 * @param array $headers  Fila de encabezados del Excel
 * @param array $data     Filas de datos (sin encabezado)
 * @return array          Resultados con estructura [original, valido, errores, datos]
 */
function aplicarReglasLigeros($headers, $data) {
    $headersNorm = array_map('trim', $headers);

    // Validar columnas requeridas
    $faltantes = validarColumnasLigeros($headersNorm);
    if (!empty($faltantes)) {
        return [
            'error_columnas' => true,
            'faltantes' => $faltantes
        ];
    }

    // Regla 3: obtener siguiente id_catalogo desde BD
    try {
        $conn = conectarVinplus();
        $siguienteId = obtenerSiguienteIdCatalogo($conn);
        $conn->close();
    } catch (Exception $e) {
        return [
            'error_columnas' => false,
            'error_bd' => $e->getMessage()
        ];
    }

    // Crear mapa header → índice
    $headerIndex = array_flip($headersNorm);

    $resultados = [];

    foreach ($data as $rowNum => $row) {
        $procesado = [
            'original' => $row,
            'valido' => true,
            'errores' => [],
            'datos' => []
        ];

        // Mapear cada columna del catálogo al valor del Excel
        foreach (CATALOGO_COLUMNAS as $col) {
            if ($col === 'id_catalogo') {
                continue; // Se asigna aparte
            }
            if (isset($headerIndex[$col])) {
                $procesado['datos'][$col] = $row[$headerIndex[$col]] ?? '';
            } else {
                $procesado['datos'][$col] = '';
            }
        }

        // Regla 1: Campos vacíos → rellenar con 0
        foreach (LIGEROS_CAMPOS_DEFAULT_CERO as $campo) {
            $val = trim((string)$procesado['datos'][$campo]);
            if ($val === '' || $val === null) {
                $procesado['datos'][$campo] = 0;
            }
        }

        // Regla 2: PRECIO_AUT debe ser "NU"
        $procesado['datos']['PRECIO_AUT'] = 'NU';

        // Regla 3: Asignar id_catalogo consecutivo
        $procesado['datos']['id_catalogo'] = $siguienteId;
        $siguienteId++;

        // Regla 4: Estos campos siempre vacíos
        foreach (LIGEROS_CAMPOS_VACIOS as $campo) {
            $procesado['datos'][$campo] = '';
        }

        $resultados[] = $procesado;
    }

    return $resultados;
}
