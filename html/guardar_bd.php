<?php

// Columnas de la tabla catalogo
define('CATALOGO_COLUMNAS', [
    'id_catalogo', 'id_clase', 'id_marca', 'id_modelo', 'id_version', 'id_ano',
    'SEGMENTO', 'FAMILIA', 'CLAVE', 'MARCA', 'MODELO', 'VERSION', 'VERSION_C',
    'ANO', 'P_LISTA', 'EBC_VENTA', 'CLASE', 'TIPO', 'PUERTAS', 'MOTOR',
    'NO_CILINDRO', 'POTENCIA', 'COMBUSTIBLE', 'TRANSMISION', 'TRACCION',
    'TIPO_DE_DIRECCION', 'INTERIORES', 'BOLSA_DE_AIRE', 'AIRE_ACONDICIONADO',
    'ELEVADORES_ELECTRICOS', 'QUEMACOCOS', 'ESTEREO', 'TIPO_DE_RIN', 'RIN',
    'NEUMATICO', 'FRENOS_DEL', 'FRENOS_TRA', 'SUSPENSION_DELANTERA',
    'SUSPENSION_TRASERA', 'TIPO_DE_CABINA', 'TECHO', 'PASAJEROS', 'COMPLEMENTO',
    'CAMBIO_DE_LINEA', 'VALVULAS', 'ESPEJOS_LATERALES_ELECTRICOS', 'PAQUETE',
    'TAMANO', 'SISTEMAS_ADAS', 'CODIGO_MODELO', 'CODIGO_EQUIPO', 'CATEGORIA',
    'CLAVE_AMIS', 'PESO_VEHICULAR', 'CLAVE_GSEGUROS', 'SESA', 'OCRA',
    'ID_MARCA_AMIS', 'ID_TRANSPORTE', 'CLAVE_MARCA_TIPO', 'CLAVE_VEHICULAR',
    'PRECIO_AUT', 'CLAVE_QUALITAS', 'CLAVE_BXM', 'CLAVE_AGUILA',
    'E_TECHNOLOGY', 'AUTONOMIA_ELECTRICA'
]);

/**
 * Conexión al servidor vinplus (10.0.132.249)
 * TODO: Actualizar credenciales reales
 */
function conectarVinplus() {
    $host = '192.168.1.100';
    $user = 'apalacios';
    $password = '221910938';
    $database = 'basic';

    $conn = new mysqli($host, $user, $password, $database);

    if ($conn->connect_error) {
        throw new Exception("Error conexión vinplus: " . $conn->connect_error);
    }

    $conn->set_charset("utf8mb4");
    return $conn;
}

/**
 * Mockup de conexión al servidor cesvivinplus (10.0.132.58)
 * Retorna un objeto que simula operaciones y las registra en un log.
 */
function conectarCesvivinplus() {
    return new class {
        public $log = [];
        public $connect_error = null;

        public function prepare($sql) {
            $this->log[] = "PREPARE: $sql";
            return new class($this->log) {
                private $log;
                public function __construct(&$log) { $this->log = &$log; }
                public function bind_param($types, &...$params) {
                    $this->log[] = "BIND: types=$types, params=" . count($params);
                    return true;
                }
                public function execute() {
                    $this->log[] = "EXECUTE: OK (mockup)";
                    return true;
                }
                public function close() { return true; }
                public $error = '';
            };
        }

        public function close() {
            $this->log[] = "CLOSE conexión mockup";
        }
    };
}

/**
 * Obtiene el siguiente id_catalogo disponible (MAX + 1)
 */
function obtenerSiguienteIdCatalogo($conn) {
    $result = $conn->query("SELECT MAX(id_catalogo) AS max_id FROM catalogo");
    if ($result && $row = $result->fetch_assoc()) {
        return (int)$row['max_id'] + 1;
    }
    return 1;
}

/**
 * Inserta un registro en la tabla catalogo usando prepared statement.
 * $registro es un array asociativo con las columnas como claves.
 */
function insertarEnCatalogo($conn, $registro) {
    $columnas = CATALOGO_COLUMNAS;
    $valores = [];
    foreach ($columnas as $col) {
        $valores[] = $registro[$col] ?? null;
    }

    $placeholders = implode(', ', array_fill(0, count($columnas), '?'));
    $colStr = implode(', ', $columnas);
    $sql = "INSERT INTO catalogo ($colStr) VALUES ($placeholders)";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Error al preparar INSERT: " . ($conn->error ?? 'mockup'));
    }

    $types = '';
    foreach ($columnas as $col) {
        if (in_array($col, ['id_catalogo', 'PASAJEROS', 'VALVULAS', 'SESA', 'OCRA', 'ID_MARCA_AMIS', 'ID_TRANSPORTE'])) {
            $types .= 'i';
        } else {
            $types .= 's';
        }
    }

    $stmt->bind_param($types, ...$valores);

    if (!$stmt->execute()) {
        $error = $stmt->error;
        $stmt->close();
        throw new Exception("Error al insertar en catalogo: $error");
    }

    $stmt->close();
    return true;
}

/**
 * Guarda resultados validados en ambas tablas catalogo.
 * Retorna resumen con conteo de insertados y errores.
 */
function guardarResultadosCatalogo($resultados) {
    $connVinplus = null;
    // $connCesvi = conectarCesvivinplus();
    $insertados = 0;
    $errores = [];

    try {
        $connVinplus = conectarVinplus();
    } catch (Exception $e) {
        $errores[] = "Conexión vinplus: " . $e->getMessage();
        return ['insertados' => 0, 'errores' => $errores, 'mockup_log' => []];
    }

    foreach ($resultados as $i => $registro) {
        if (!$registro['valido']) {
            $errores[] = "Fila " . ($i + 2) . ": " . implode(', ', $registro['errores']);
            continue;
        }

        try {
            insertarEnCatalogo($connVinplus, $registro['datos']);
            // insertarEnCatalogo($connCesvi, $registro['datos']);
            $insertados++;
        } catch (Exception $e) {
            $errores[] = "Fila " . ($i + 2) . ": " . $e->getMessage();
        }
    }

    $connVinplus->close();
    // $connCesvi->close();

    return [
        'insertados' => $insertados,
        'errores' => $errores,
        'mockup_log' => []
    ];
}
