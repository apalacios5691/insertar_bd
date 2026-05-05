(function () {
    'use strict';

    const dropZone = document.getElementById('drop-zone');
    const fileInput = document.getElementById('file-input');
    const loading = document.getElementById('loading');
    const previewContainer = document.getElementById('preview-container');
    const tableHead = document.getElementById('table-head');
    const tableBody = document.getElementById('table-body');
    const tipoSelect = document.getElementById('tipo-select');
    const resultContainer = document.getElementById('result-container');
    const resultSummary = document.getElementById('result-summary');
    const resultErrors = document.getElementById('result-errors');
    const errorList = document.getElementById('error-list');

    dropZone.addEventListener('click', () => {
        if (!tipoSelect.value) {
            alert('Primero selecciona un tipo de vehículo');
            tipoSelect.focus();
            return;
        }
        fileInput.click();
    });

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
        if (!tipoSelect.value) {
            alert('Primero selecciona un tipo de vehículo');
            tipoSelect.focus();
            return;
        }
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            handleFile(files[0]);
        }
    });

    fileInput.addEventListener('change', () => {
        if (fileInput.files.length > 0) {
            handleFile(fileInput.files[0]);
        }
    });

    function handleFile(file) {
        const tipo = tipoSelect.value;
        const extension = file.name.split('.').pop().toLowerCase();
        const validExtensions = ['xlsx', 'xls', 'csv'];

        if (!validExtensions.includes(extension)) {
            alert('Tipo de archivo no válido. Solo se aceptan archivos Excel (.xlsx, .xls) o CSV.');
            return;
        }

        const formData = new FormData();
        formData.append('file', file);
        formData.append('tipo', tipo);

        loading.style.display = 'block';
        previewContainer.style.display = 'none';
        resultContainer.style.display = 'none';

        fetch('process_excel.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Error del servidor: ' + response.status);
            }
            return response.json();
        })
        .then(data => {
            loading.style.display = 'none';
            if (!data.success) {
                alert(data.message);
                return;
            }
            if (data.data.tipo === 'preview') {
                renderTable(data.data);
            } else if (data.data.tipo === 'resultado') {
                renderResultado(data.data);
            }
        })
        .catch(error => {
            loading.style.display = 'none';
            alert('Error al procesar el archivo: ' + error.message);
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

    function renderResultado(data) {
        const hayErrores = data.errores && data.errores.length > 0;
        const clase = hayErrores ? 'alert-warning' : 'alert-success';

        resultSummary.className = 'alert ' + clase;
        resultSummary.textContent =
            'Total procesados: ' + data.total +
            ' | Insertados: ' + data.insertados +
            ' | Errores: ' + (data.errores ? data.errores.length : 0);

        if (hayErrores) {
            errorList.innerHTML = '';
            data.errores.forEach(err => {
                const li = document.createElement('li');
                li.className = 'list-group-item list-group-item-danger';
                li.textContent = err;
                errorList.appendChild(li);
            });
            resultErrors.style.display = 'block';
        } else {
            resultErrors.style.display = 'none';
        }

        resultContainer.style.display = 'block';
    }
})();
