<!-- Sección de Calendario de Encuentros -->
<div class="content-header">
    <h2><i class="fas fa-calendar-alt"></i> Calendario de Juntas</h2>
    <p>Tus Reuniones Programadas</p>
</div>

<div class="agenda-container">
    <?php
    // Consulta para obtener las citas del usuario
    $query_agenda = "SELECT * FROM agenda WHERE documento_identidad = ? ORDER BY fecha DESC, hora DESC";
    $stmt_agenda = $bd->prepare($query_agenda);
    $stmt_agenda->execute([$usuario['documento_identidad']]);
    $citas = $stmt_agenda->fetchAll(PDO::FETCH_ASSOC);

    if (count($citas) > 0):
        foreach ($citas as $cita): ?>
            <div class="agenda-card">
                <div class="agenda-header">
                    <h3>Cita #<?php echo $cita['id_agenda']; ?></h3>
                    <span class="agenda-status <?php echo strtolower($cita['estatus']); ?>">
                        <?php echo $cita['estatus']; ?>
                    </span>
                </div>
                <div class="agenda-body">
                    <p><strong>Fecha:</strong> <?php echo date('d/m/Y', strtotime($cita['fecha'])); ?></p>
                    <p><strong>Hora:</strong> <?php echo date('H:i', strtotime($cita['hora'])); ?></p>
                    <p><strong>Descripción:</strong> <?php echo $cita['descripcion']; ?></p>
                </div>
            </div>
        <?php endforeach;
    else: ?>
        <div class="no-citas">
            <p>No tienes citas programadas.</p>
        </div>
    <?php endif; ?>
</div>

<style>
    .agenda-container {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 20px;
        padding: 20px 0;
    }

    .agenda-card {
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        padding: 20px;
        transition: transform 0.2s;
    }

    .agenda-card:hover {
        transform: translateY(-5px);
    }

    .agenda-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
        padding-bottom: 10px;
        border-bottom: 1px solid #eee;
    }

    .agenda-header h3 {
        margin: 0;
        color: #4caf50;
    }

    .agenda-status {
        padding: 5px 10px;
        border-radius: 15px;
        font-size: 0.9em;
        font-weight: 500;
    }

    .agenda-status.pendiente {
        background: #fff3cd;
        color: #856404;
    }

    .agenda-status.completado {
        background: #d4edda;
        color: #155724;
    }

    .agenda-status.en-proceso {
        background: #cce5ff;
        color: #004085;
    }

    .agenda-body p {
        margin: 10px 0;
    }

    .agenda-body strong {
        color: #666;
    }

    .no-citas {
        grid-column: 1 / -1;
        text-align: center;
        padding: 40px;
        background: #f9f9f9;
        border-radius: 8px;
    }

    .no-citas p {
        color: #666;
        font-size: 1.1em;
    }
</style>