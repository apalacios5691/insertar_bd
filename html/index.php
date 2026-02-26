<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Importar Excel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .drop-zone {
            border: 2px dashed #6c757d;
            border-radius: 8px;
            padding: 40px;
            text-align: center;
            background-color: #f8f9fa;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .drop-zone:hover, .drop-zone.dragover {
            border-color: #0d6efd;
            background-color: #e7f1ff;
        }
        .drop-zone p {
            margin: 0;
            color: #6c757d;
        }
        .drop-zone .icon {
            font-size: 48px;
            margin-bottom: 10px;
        }
        #preview-container {
            margin-top: 30px;
            display: none;
        }
        .loading {
            display: none;
            text-align: center;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <h2 class="mb-4">Importar Archivo Excel</h2>
        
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
            <div class="row mt-3">
                <div class="col-md-4">
                    <select class="form-select" id="tipo-select">
                        <option value="">Selecciona tipo...</option>
                        <option value="ligeros">Ligeros</option>
                        <option value="motos">Motos</option>
                        <option value="ep">EP</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <button class="btn btn-primary" id="btn-procesar">Procesar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const dropZone = document.getElementById('drop-zone');
        const fileInput = document.getElementById('file-input');
        const loading = document.getElementById('loading');
        const previewContainer = document.getElementById('preview-container');
        const tableHead = document.getElementById('table-head');
        const tableBody = document.getElementById('table-body');
        const tipoSelect = document.getElementById('tipo-select');
        const btnProcesar = document.getElementById('btn-procesar');

        let currentFile = null;

        dropZone.addEventListener('click', () => fileInput.click());

        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('dragover');
        });

        dropZone.addEventListener('dragleave', () => {
            dropZone.classList.remove('dragover');
        });

        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('dragover');
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                currentFile = files[0];
                handleFile(currentFile);
            }
        });

        fileInput.addEventListener('change', (e) => {
            if (fileInput.files.length > 0) {
                currentFile = fileInput.files[0];
                handleFile(currentFile);
            }
        });

        btnProcesar.addEventListener('click', () => {
            const tipo = tipoSelect.value;
            if (!tipo) {
                alert('Por favor selecciona un tipo de vehículo');
                return;
            }
            if (!currentFile) {
                alert('No hay archivo para procesar');
                return;
            }
            processFile(currentFile, tipo);
        });

        function handleFile(file) {
            const extension = file.name.split('.').pop().toLowerCase();
            const validExtensions = ['xlsx', 'xls', 'csv'];

            if (!validExtensions.includes(extension)) {
                alert('Tipo de archivo no válido. Solo se aceptan archivos Excel (.xlsx, .xls) o CSV.');
                return;
            }

            const formData = new FormData();
            formData.append('file', file);

            loading.style.display = 'block';
            previewContainer.style.display = 'none';

            fetch('process_excel.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                loading.style.display = 'none';
                if (data.success) {
                    renderTable(data.data);
                } else {
                    alert(data.message);
                }
            })
            .catch(error => {
                loading.style.display = 'none';
                alert('Error al procesar el archivo: ' + error.message);
            });
        }

        function processFile(file, tipo) {
            const formData = new FormData();
            formData.append('file', file);
            formData.append('tipo', tipo);

            loading.style.display = 'block';

            fetch('process_excel.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                loading.style.display = 'none';
                if (data.success) {
                    alert('Archivo procesado correctamente como: ' + tipo);
                } else {
                    alert(data.message);
                }
            })
            .catch(error => {
                loading.style.display = 'none';
                alert('Error al procesar: ' + error.message);
            });
        }

        function renderTable(data) {
            tableHead.innerHTML = '';
            tableBody.innerHTML = '';

            if (data.headers.length > 0) {
                const tr = document.createElement('tr');
                data.headers.forEach(header => {
                    const th = document.createElement('th');
                    th.textContent = header;
                    tr.appendChild(th);
                });
                tableHead.appendChild(tr);
            }

            data.rows.forEach(row => {
                const tr = document.createElement('tr');
                row.forEach(cell => {
                    const td = document.createElement('td');
                    td.textContent = cell;
                    tr.appendChild(td);
                });
                tableBody.appendChild(tr);
            });

            previewContainer.style.display = 'block';
        }
    </script>
</body>
</html>
