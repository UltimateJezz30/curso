<?php
// Verificar si hay una sesión activa y si el usuario tiene permisos
if (!isset($_SESSION['user_email'])) {
    header("Location: login.php");
    exit();
}

// Verificar la conexión a la base de datos
if (!isset($bd)) {
    require_once('modelo/conexion.php');
}
?>

<!-- Sección de Reporte de Facturas -->
<div class="content-header">
    <h2><i class="fas fa-file-invoice"></i> Administración de Trabajos</h2>
    <p>Consulta y Gestión</p>
</div>

<link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
<style>
    .reporte-container {
        background: #fff;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    .filtros {
        display: flex;
        gap: 15px;
        margin-bottom: 20px;
        flex-wrap: wrap;
    }
    
    .filtro-group {
        flex: 1;
        min-width: 200px;
    }
    
    .filtro-group label {
        display: block;
        margin-bottom: 5px;
        color: #333;
        font-weight: 500;
    }
    
    .filtro-group input, .filtro-group select {
        width: 100%;
        padding: 8px;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 14px;
    }
    
    .btn-filtrar {
        background: #ecddab;
        color: white;
        border: none;
        padding: 8px 16px;
        border-radius: 4px;
        cursor: pointer;
        font-size: 14px;
        transition: background 0.3s ease;
        align-self: flex-end;
        margin-top: 24px;
    }
    
    .btn-filtrar:hover {
        background: #ecddab;
    }
    
    .facturas-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
    }
    
    .facturas-table th, .facturas-table td {
        padding: 12px;
        text-align: left;
        border-bottom: 1px solid #ddd;
    }
    
    .facturas-table th {
        background-color: #f5f5f5;
        font-weight: 600;
        color: #333;
    }
    
    .facturas-table tr:hover {
        background-color: #f9f9f9;
    }
    
    .acciones {
        display: flex;
        gap: 10px;
    }
    
    .btn-ver, .btn-imprimir, .btn-editar {
        padding: 6px 12px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-size: 12px;
        transition: background 0.3s ease;
    }
    
    .btn-ver {
        background: #2196f3;
        color: white;
    }
    
    .btn-imprimir {
        background: #ff9800;
        color: white;
    }
    
    .btn-editar {
        background: #03A9F4;
        color: white;
    }
    
    .btn-ver:hover {
        background: #1976d2;
    }
    
    .btn-imprimir:hover {
        background: #f57c00;
    }
    
    .btn-editar:hover {
        background: #039BE5;
    }
    
    .total-section {
        margin-top: 20px;
        padding: 15px;
        background: #f5f5f5;
        border-radius: 4px;
        display: flex;
        justify-content: flex-end;
        gap: 20px;
    }
    
    .total-item {
        text-align: right;
    }
    
    .total-item label {
        display: block;
        font-size: 14px;
        color: #666;
        margin-bottom: 5px;
    }
    
    .total-item span {
        font-size: 18px;
        font-weight: 600;
        color: #333;
    }
    
    .ui-datepicker {
        font-size: 14px;
        z-index: 999 !important;
    }
    .ui-datepicker .ui-datepicker-header {
        background: #ecddab;
        color: white;
        border: none;
    }
    .ui-datepicker .ui-datepicker-calendar .ui-state-active {
        background: #ecddab;
        color: white;
    }
    .ui-datepicker .ui-datepicker-calendar .ui-state-highlight {
        background: rgba(236, 221, 171, 0.2);
        color: #ecddab;
    }
    .filtro-group input[type="text"] {
        cursor: pointer;
        background: #fff url('data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAABgAAAAYCAYAAADgdz34AAAAAXNSR0IArs4c6QAAAARnQU1BAACxjwv8YQUAAAAJcEhZcwAADsMAAA7DAcdvqGQAAAGYSURBVEhL5ZS/SsNQFMa/tLVWqC0WB3EQdHMSFERwc3Bw9wF8AB/CwUfwGRx9A0EQBBcHcRBcFIeC/6hFS0uNbY3f95ETuGlukpsufiHce889537n5J6btCp5xzC4YTfshnp4eBiEq0bV9AwjVeHuYRiGF+HxOJEE8G0Y1Q2j1+v1ut1u0O/3g3a7HTQajaDZbAaNRkN17Xa7QavVUufwK8KP8YwkQFSY0mg0GsHj46M14+3tLbi7uwvu7++DarUaVCoVq7darQYPDw9Bo9EIfj3fBPVyLXh+fg4qlYphP8xvMYKAer0e3N7eBk9PT9YMBMzC5+enCkDc6+u7CpjE29ubCvgLnwJubs6Dy8szw/k5r3OG/cQVYE7FYlFFLJVKwcXFRXB1dWVNZ0wKQFCtVlPFbrVnZ2cqkVxfX6uIEcTz4+OjEnt5eRk8Pz+rCFutlgrwG58CisXf4vr6RHF0dKS4vb0VVldXxebmpjg9PRV7e3tiZ2dHbG1tif39fbG7uyvS6bRYWVkRa2trYnl5WSwtLYmFhQUxPz8vcrmc8M3U1D8+8w5qZnL6kAAAAABJRU5ErkJggg==') no-repeat right center;
        padding-right: 30px;
    }
    
    .hidden-print-frame {
        position: fixed;
        right: 0;
        bottom: 0;
        width: 0;
        height: 0;
        border: 0;
        display: none;
    }
</style>

<div class="reporte-container">
    <div class="filtros">
        <div class="filtro-group">
            <label for="fecha_inicio">Fecha Inicio:</label>
            <input type="text" id="fecha_inicio" name="fecha_inicio" placeholder="dd/mm/aaaa" 
                   pattern="\d{2}/\d{2}/\d{4}" title="Formato: dd/mm/aaaa">
        </div>
        
        <div class="filtro-group">
            <label for="fecha_fin">Fecha Fin:</label>
            <input type="text" id="fecha_fin" name="fecha_fin" placeholder="dd/mm/aaaa"
                   pattern="\d{2}/\d{2}/\d{4}" title="Formato: dd/mm/aaaa">
        </div>
        
        <div class="filtro-group">
            <label for="cliente">Cliente:</label>
            <input type="text" id="cliente" name="cliente" placeholder="Buscar por nombre...">
        </div>
        
        <button class="btn-filtrar" onclick="filtrarFacturas()">
            <i class="fas fa-search"></i> Filtrar
        </button>
    </div>

    <div id="resultados-facturas" style="display: none;">
        <table class="facturas-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Fecha</th>
                    <th>Cliente</th>
                    <th>Monto</th>
                    <th>Método de Pago</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody id="tabla-facturas">
                <!-- Los resultados se cargarán aquí -->
            </tbody>
        </table>
        <div id="total-section" class="total-section" style="display: none;">
            <div class="total-item">
                <label>Total Facturas:</label>
                <span id="total-facturas">0</span>
            </div>
            <div class="total-item">
                <label>Monto Total:</label>
                <span id="monto-total">0 Bs.</span>
            </div>
        </div>
    </div>
</div>

<!-- Iframe oculto para impresión -->
<iframe id="printFrame" class="hidden-print-frame"></iframe>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
<script>
// Configuración en español para el datepicker
$.datepicker.regional['es'] = {
    closeText: 'Cerrar',
    prevText: '< Ant',
    nextText: 'Sig >',
    currentText: 'Hoy',
    monthNames: ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'],
    monthNamesShort: ['Ene','Feb','Mar','Abr', 'May','Jun','Jul','Ago','Sep', 'Oct','Nov','Dic'],
    dayNames: ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'],
    dayNamesShort: ['Dom','Lun','Mar','Mié','Juv','Vie','Sáb'],
    dayNamesMin: ['Do','Lu','Ma','Mi','Ju','Vi','Sá'],
    weekHeader: 'Sm',
    dateFormat: 'dd/mm/yy',
    firstDay: 1,
    isRTL: false,
    showMonthAfterYear: false,
    yearSuffix: ''
};
$.datepicker.setDefaults($.datepicker.regional['es']);

function convertirFecha(fecha) {
    if (!fecha) return '';
    const partes = fecha.split('/');
    if (partes.length === 3) {
        // Para la fecha fin, si es el mismo día, agregamos la hora 23:59:59
        return `${partes[2]}-${partes[1]}-${partes[0]}`;
    }
    return fecha;
}

function formatearFecha(fecha) {
    if (!fecha) return '';
    const date = new Date(fecha);
    const dia = String(date.getDate()).padStart(2, '0');
    const mes = String(date.getMonth() + 1).padStart(2, '0');
    const año = date.getFullYear();
    return `${dia}/${mes}/${año}`;
}

function filtrarFacturas() {
    // Obtener y convertir las fechas al formato correcto
    let fechaInicio = convertirFecha($('#fecha_inicio').val());
    let fechaFin = convertirFecha($('#fecha_fin').val());
    const cliente = $('#cliente').val();

    // Si no hay filtros, no mostrar nada
    if (!fechaInicio && !fechaFin && !cliente) {
        $('#resultados-facturas').hide();
        return;
    }

    // Ajustar las fechas para incluir el día completo
    if (fechaInicio) {
        fechaInicio += ' 00:00:00';
    }
    if (fechaFin) {
        fechaFin += ' 23:59:59';
    }

    // Validar fechas
    if (fechaInicio && fechaFin) {
        const inicio = new Date(fechaInicio);
        const fin = new Date(fechaFin);
        if (inicio > fin) {
            alert('La fecha de inicio no puede ser mayor que la fecha final');
            return;
        }
    }

    // Mostrar la sección de resultados
    $('#resultados-facturas').show();

    // Mostrar indicador de carga
    $('#tabla-facturas').html('<tr><td colspan="6" style="text-align: center;">Cargando...</td></tr>');

    // Realizar la petición AJAX
    $.ajax({
        url: 'factura/obtener_facturas_filtradas.php',
        type: 'POST',
        data: {
            fecha_inicio: fechaInicio,
            fecha_fin: fechaFin,
            cliente: cliente
        },
        success: function(response) {
            try {
                const facturas = typeof response === 'string' ? JSON.parse(response) : response;
                let html = '';
                let montoTotal = 0;
                
                if (facturas.length === 0) {
                    html = '<tr><td colspan="6" style="text-align: center;">No se encontraron facturas</td></tr>';
                    $('#total-section').hide();
                } else {
                    facturas.forEach(factura => {
                        // Extraer el valor numérico del monto
                        const montoNumerico = parseFloat(factura.monto.split(' ')[0].replace(/\./g, '').replace(',', '.'));
                        montoTotal += montoNumerico;

                        html += `
                            <tr>
                                <td>${factura.id_factura}</td>
                                <td>${formatearFecha(factura.fecha)}</td>
                                <td>${factura.cliente}</td>
                                <td>${factura.monto}</td>
                                <td>${factura.metodo_pago}</td>
                                <td class="acciones">
                                    <a href="panelAdmin.php?seccion=nuevaFactura&id_factura=${factura.id_factura}" class="btn-ver" title="Editar Factura">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <button onclick="imprimirFactura('${factura.id_factura}')" class="btn-imprimir" title="Imprimir Factura">
                                        <i class="fas fa-print"></i>
                                    </button>
                                </td>
                            </tr>
                        `;
                    });

                    // Actualizar totales
                    $('#total-facturas').text(facturas.length);
                    $('#monto-total').text(montoTotal.toFixed(2).replace('.', ',') + ' Bs.');
                    $('#total-section').show();
                }
                
                $('#tabla-facturas').html(html);
            } catch (e) {
                console.error('Error al procesar la respuesta:', e);
                $('#tabla-facturas').html('<tr><td colspan="6" style="text-align: center;">Error al cargar las facturas</td></tr>');
                $('#total-section').hide();
            }
        },
        error: function(xhr, status, error) {
            console.error('Error AJAX:', error);
            $('#tabla-facturas').html('<tr><td colspan="6" style="text-align: center;">Error al cargar las facturas</td></tr>');
            $('#total-section').hide();
        }
    });
}

// Función para imprimir factura
function imprimirFactura(id_factura) {
    const frame = document.getElementById('printFrame');
    
    // Cargar el PDF en el iframe
    frame.src = `generaFactura.php?id_factura=${id_factura}`;
    
    // Cuando el iframe termine de cargar, mostrar el diálogo de impresión
    frame.onload = function() {
        try {
            frame.contentWindow.print();
        } catch (e) {
            console.error('Error al imprimir:', e);
            // Fallback: abrir en nueva ventana si hay error
            const printWindow = window.open(`generaFactura.php?id_factura=${id_factura}`, '_blank');
            if (printWindow) {
                printWindow.onload = function() {
                    printWindow.print();
                };
            }
        }
    };
}

// Inicializar datepicker para los campos de fecha
$(document).ready(function() {
    // Configurar datepicker para ambos campos
    $('#fecha_inicio, #fecha_fin').datepicker({
        maxDate: '0', // No permite seleccionar fechas futuras
        changeMonth: true,
        changeYear: true,
        onSelect: function(selectedDate) {
            // Al seleccionar una fecha en fecha_inicio
            if (this.id === 'fecha_inicio') {
                $('#fecha_fin').datepicker('option', 'minDate', selectedDate);
            }
            // Al seleccionar una fecha en fecha_fin
            else if (this.id === 'fecha_fin') {
                $('#fecha_inicio').datepicker('option', 'maxDate', selectedDate);
            }
        }
    });

    // Remover el evento input del campo cliente
    // Ahora solo se filtrará cuando se haga clic en el botón
    $('#cliente').off('input');

    // Agregar evento para el botón de filtrar
    $('.btn-filtrar').on('click', function(e) {
        e.preventDefault();
        filtrarFacturas();
    });
});
</script>