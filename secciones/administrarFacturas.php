<?php

if (!isset($_SESSION['user_email'])) {
    header("Location: login.php");
    exit();
}

if (!isset($bd)) {
    require_once('modelo/conexion.php');
}

$query = "SELECT f.*, u.nombres, u.apellidos, u.tipo_documento, u.documento_identidad, s.descripcion as descripcion_solicitud
          FROM factura f
          JOIN usuario u ON f.documento_identidad = u.documento_identidad
          JOIN solicitud s ON f.id_solicitud = s.id_solicitud
          ORDER BY f.fecha DESC";
$stmt = $bd->query($query);
$facturas = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="content-header">
    <h2><i class="fas fa-file-invoice-dollar"></i> Gestión de Archivo</h2>
    <p>Resguardo de Extractos</p>
</div>

<style>
    .facturas-container {
        padding: 20px;
    }
    .facturas-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 20px;
    }
    .factura-card {
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        padding: 15px;
        position: relative;
    }
    .factura-header {
        border-bottom: 2px solid #ecddab;
        margin-bottom: 10px;
        padding-bottom: 10px;
    }
    .factura-header h3 {
        margin: 0;
        color: #2c3e50;
        font-size: 1.2em;
    }
    .factura-body p {
        margin: 5px 0;
        font-size: 0.9em;
    }
    .factura-footer {
        margin-top: 15px;
        padding-top: 10px;
        border-top: 1px solid #eee;
    }
    .descripcion-toggle {
        color: #ecddab;
        cursor: pointer;
        text-decoration: underline;
        font-size: 0.9em;
    }
    .descripcion-completa {
        display: none;
        margin-top: 10px;
        padding: 10px;
        background: #f9f9f9;
        border-radius: 4px;
        font-size: 0.9em;
    }
    .btn-ver-pdf {
        display: inline-block;
        background-color: #dc3545;
        color: white;
        padding: 8px 15px;
        border-radius: 4px;
        text-decoration: none;
        width: 100%;
        text-align: center;
        transition: background-color 0.3s ease;
    }
    .btn-ver-pdf:hover {
        background-color: #c82333;
        color: white;
    }
    .btn-ver-pdf i {
        margin-right: 8px;
    }
    .btn-eliminar {
        display: inline-block;
        background-color: #dc3545;
        color: white;
        padding: 8px 15px;
        border-radius: 4px;
        border: none;
        cursor: pointer;
        margin-top: 10px;
        width: 100%;
        text-align: center;
        transition: background-color 0.3s ease;
    }
    .mensaje {
        padding: 10px;
        margin-bottom: 20px;
        border-radius: 4px;
        text-align: center;
    }
    .mensaje.success {
        background-color: rgba(236, 221, 171, 0.2);
        color: #ecddab;
        border: 1px solid #ecddab;
    }
    .mensaje.error {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }
</style>

<div class="facturas-container">
    <?php if (isset($mensaje)): ?>
        <div class="mensaje <?php echo $tipo_mensaje; ?>">
            <?php echo $mensaje; ?>
        </div>
    <?php endif; ?>

    <div class="facturas-grid">
        <?php foreach ($facturas as $factura): ?>
            <div class="factura-card">
                <div class="factura-header">
                    <h3>Factura: <?php echo $factura['id_factura']; ?></h3>
                </div>
                <div class="factura-body">
                    <p><strong>Cliente:</strong> <?php echo $factura['nombres'] . ' ' . $factura['apellidos']; ?></p>
                    <p><strong>Documento:</strong> <?php echo $factura['tipo_documento'] . '-' . $factura['documento_identidad']; ?></p>
                    <p><strong>Monto:</strong> $<?php echo number_format($factura['costo_total'], 2); ?> USD</p>
                    <p><strong>Método de Pago:</strong> <?php echo $factura['medio_de_pago']; ?></p>
                    <p><strong>Fecha:</strong> <?php echo $factura['fecha']; ?></p>
                    <p>
                        <span class="descripcion-toggle" onclick="toggleDescripcion('desc-<?php echo $factura['id_factura']; ?>')">
                            Ver descripción completa
                        </span>
                    </p>
                    <div id="desc-<?php echo $factura['id_factura']; ?>" class="descripcion-completa">
                        <?php echo $factura['descripcion_solicitud']; ?>
                    </div>
                </div>
                <div class="factura-footer">
                    <a href="factura/generaFactura.php?id_factura=<?php echo $factura['id_factura']; ?>" target="_blank" class="btn-ver-pdf">
                        <i class="fas fa-file-pdf"></i> Ver PDF
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
function toggleDescripcion(id) {
    const descripcion = document.getElementById(id);
    const esVisible = descripcion.style.display === 'block';
    descripcion.style.display = esVisible ? 'none' : 'block';
    
    // Cambiar el texto del botón
    const toggle = descripcion.previousElementSibling.querySelector('.descripcion-toggle');
    toggle.textContent = esVisible ? 'Ver descripción completa' : 'Ocultar descripción';
}

function confirmarEliminacion() {
    return confirm('¿Está seguro que desea eliminar esta factura? Esta acción no se puede deshacer.');
}
</script>