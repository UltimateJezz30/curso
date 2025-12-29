<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<div class="content-header">
    <h2><i class="fas fa-tasks"></i> Listado de Trabajos</h2>
    <p>Tu Índice de Trabajos Actuales</p>
</div>

<div class="trabajos-container">
    <?php
    $query_trabajos = "SELECT s.*, f.id_factura, f.medio_de_pago 
                      FROM solicitud s 
                      LEFT JOIN factura f ON s.id_solicitud = f.id_solicitud 
                      WHERE s.documento_identidad = ? 
                      ORDER BY s.fecha DESC, s.hora DESC";
    $stmt_trabajos = $bd->prepare($query_trabajos);
    $stmt_trabajos->execute([$usuario['documento_identidad']]);
    $trabajos = $stmt_trabajos->fetchAll(PDO::FETCH_ASSOC);

    if (count($trabajos) > 0):
        foreach ($trabajos as $trabajo): ?>
            <div class="trabajo-card">
                <div class="trabajo-header">
                    <h3>Solicitud #<?php echo $trabajo['id_solicitud']; ?></h3>
                    <span class="trabajo-status <?php echo strtolower($trabajo['estatus']); ?>">
                        <?php echo $trabajo['estatus']; ?>
                    </span>
                </div>
                <div class="trabajo-body">
                    <p><strong>Fecha:</strong> <?php echo $trabajo['fecha']; ?></p>
                    <p><strong>Hora:</strong> <?php echo $trabajo['hora']; ?></p>
                    <p><strong>Dirección:</strong> <?php echo $trabajo['direccion_obra']; ?></p>
                    <p><strong>Descripción:</strong> <?php echo $trabajo['descripcion']; ?></p>
                    <p><strong>Estado:</strong> <?php echo $trabajo['estatus']; ?></p>
                    <p><strong>ID Factura:</strong> <?php echo isset($trabajo['id_factura']) ? $trabajo['id_factura'] : 'No hay factura'; ?></p>
                    <?php if (!empty($trabajo['id_factura'])): ?>
                        <div class="factura-button">
                            <a href="/curso/generaFactura.php?id_factura=<?php echo $trabajo['id_factura']; ?>" target="_blank" class="btn-ver-factura">
                                <i class="fas fa-file-pdf"></i> Ver PDF
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach;
    else: ?>
        <div class="no-trabajos">
            <p>No tienes trabajos registrados aún.</p>
        </div>
    <?php endif; ?>
</div>

<style>
    .trabajos-container {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 20px;
        padding: 20px 0;
    }

    .trabajo-card {
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        padding: 20px;
        transition: transform 0.2s;
    }

    .trabajo-card:hover {
        transform: translateY(-5px);
    }

    .trabajo-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
        padding-bottom: 10px;
        border-bottom: 1px solid #eee;
    }

    .trabajo-header h3 {
        margin: 0;
        color: #4caf50;
    }

    .trabajo-status {
        padding: 5px 10px;
        border-radius: 15px;
        font-size: 0.9em;
        font-weight: 500;
    }

    .trabajo-status.pendiente {
        background: #fff3cd;
        color: #856404;
    }

    .trabajo-status.completado {
        background: #d4edda;
        color: #155724;
    }

    .trabajo-status.en-proceso {
        background: #cce5ff;
        color: #004085;
    }

    .trabajo-body p {
        margin: 10px 0;
    }

    .trabajo-body strong {
        color: #666;
    }

    .factura-button {
        margin-top: 15px;
        text-align: center;
    }

    .btn-ver-factura {
        display: inline-flex;
        align-items: center;
        padding: 8px 16px;
        background-color: #dc3545;
        color: white;
        text-decoration: none;
        border-radius: 4px;
        transition: background-color 0.3s;
    }

    .btn-ver-factura:hover {
        background-color: #c82333;
    }

    .btn-ver-factura i {
        margin-right: 8px;
    }

    .no-trabajos {
        grid-column: 1 / -1;
        text-align: center;
        padding: 40px;
        background: #f9f9f9;
        border-radius: 8px;
    }

    .no-trabajos p {
        color: #666;
        font-size: 1.1em;
    }
</style>