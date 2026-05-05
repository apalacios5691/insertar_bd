<?php

function aplicarReglasMotos($data) {
    $resultados = [];
    
    foreach ($data as $row) {
        $procesado = [
            'original' => $row,
            'valido' => true,
            'errores' => [],
            'datos' => []
        ];

        // Ejemplo de reglas para motos:
        // - Validar cilindrada
        // - Validar tipo de licencia
        // - etc.

        // TODO: Define tus reglas aquí
        
        $resultados[] = $procesado;
    }
    
    return $resultados;
}
