<?php

function aplicarReglasEp($data) {
    $resultados = [];
    
    foreach ($data as $row) {
        $procesado = [
            'original' => $row,
            'valido' => true,
            'errores' => [],
            'datos' => []
        ];

        // Ejemplo de reglas para EP (Equipo de Protección):
        // - Validar código de equipo
        // - Validar fecha de vigencia
        // - etc.

        // TODO: Define tus reglas aquí
        
        $resultados[] = $procesado;
    }
    
    return $resultados;
}
