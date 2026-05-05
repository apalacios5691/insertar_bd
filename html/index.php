<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Importar Excel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <div class="container py-5">
        <h2 class="mb-4">Importar Archivo Excel</h2>

        <div class="row mb-4">
            <div class="col-md-4">
                <label for="tipo-select" class="form-label">Tipo de vehículo</label>
                <select class="form-select" id="tipo-select" required>
                    <option value="">Selecciona tipo...</option>
                    <option value="ligeros">Ligeros</option>
                    <option value="motos">Motos</option>
                    <option value="ep">EP</option>
                </select>
            </div>
        </div>

        <div class="drop-zone" id="drop-zone">
            <div class="icon">📁</div>
            <p>Arrastra y suelta tu archivo aquí</p>
            <p class="small text-muted">Formatos aceptados: .xlsx, .xls, .csv</p>
            <input type="file" id="file-input" accept=".xlsx,.xls,.csv" hidden>
        </div>

        <div class="loading" id="loading">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Cargando...</span>
            </div>
            <p class="mt-2">Procesando archivo...</p>
        </div>

        <div id="preview-container">
            <h5 class="mt-4">Vista previa (primeras 10 filas)</h5>
            <div class="table-responsive">
                <table class="table table-striped table-bordered" id="preview-table">
                    <thead id="table-head"></thead>
                    <tbody id="table-body"></tbody>
                </table>
            </div>
        </div>

        <div id="result-container" style="display:none" class="mt-4">
            <div id="result-summary" class="alert"></div>
            <div id="result-errors" style="display:none" class="mt-3">
                <h6>Detalle de errores:</h6>
                <ul id="error-list" class="list-group"></ul>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/app.js" defer></script>
</body>
</html>
