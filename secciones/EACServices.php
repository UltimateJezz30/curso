<?php
if (!isset($_SESSION['user_email'])) {
    header("Location: ../dashboard/login.php");
    exit();
}

if (!isset($bd)) {
    require_once('../modelo/conexion.php');
}
?>

<div class="content-header">
    <h2><i class="fas fa-briefcase"></i> Servicios EAC</h2>
    <p>Gestión de Servicios Arquitectónicos</p>
</div>

<style>
    .services-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 30px;
        padding: 20px;
    }
    .service-card {
        background: white;
        border-radius: 10px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        overflow: hidden;
        transition: transform 0.3s ease;
        position: relative;
    }
    .service-card:hover {
        transform: translateY(-5px);
    }
    .service-header {
        background: #ecddab;
        color: white;
        padding: 20px;
        text-align: center;
        position: relative;
    }
    .service-header.inactive {
        background: #9e9e9e;
    }
    .service-id {
        position: absolute;
        top: 10px;
        left: 10px;
        font-size: 0.9em;
        opacity: 0.8;
    }
    .service-header h3 {
        margin: 0;
        font-size: 1.5em;
    }
    .service-status {
        position: absolute;
        top: 10px;
        right: 10px;
        font-size: 0.9em;
    }
    .toggle-service {
        position: absolute;
        bottom: 20px;
        right: 20px;
        padding: 8px 16px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-weight: bold;
        transition: background 0.3s;
    }
    .toggle-service.activate {
        background: #2196F3;
        color: white;
    }
    .toggle-service.deactivate {
        background: #f44336;
        color: white;
    }
    .toggle-service:hover {
        opacity: 0.9;
    }
</style>

<div class="services-grid">
    <?php
    $query_servicios = "SELECT * FROM servicios ORDER BY id_servicio";
    $stmt_servicios = $bd->prepare($query_servicios);
    $stmt_servicios->execute();
    $servicios = $stmt_servicios->fetchAll(PDO::FETCH_ASSOC);

    foreach ($servicios as $servicio):
        $isActive = $servicio['estatus'] === 'Activo';
    ?>
        <div class="service-card">
            <div class="service-header <?php echo $isActive ? '' : 'inactive'; ?>">
                <span class="service-id"><?php echo htmlspecialchars($servicio['id_servicio']); ?></span>
                <h3><?php echo htmlspecialchars($servicio['nombre_servicio']); ?></h3>
                <span class="service-status">
                    <?php echo $isActive ? 'Activo' : 'Inactivo'; ?>
                </span>
            </div>
            <button onclick="toggleService('<?php echo $servicio['id_servicio']; ?>', '<?php echo $isActive ? 'Inactivo' : 'Activo'; ?>')" 
                    class="toggle-service <?php echo $isActive ? 'deactivate' : 'activate'; ?>">
                <?php echo $isActive ? 'Desactivar' : 'Activar'; ?>
            </button>
        </div>
    <?php endforeach; ?>
</div>

<script>
    function toggleService(serviceId, newStatus) {
        if (confirm('¿Está seguro de que desea ' + (newStatus === 'Activo' ? 'activar' : 'desactivar') + ' este servicio?')) {
            fetch('secciones/toggle_service.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'id_servicio=' + encodeURIComponent(serviceId) + '&nuevo_estatus=' + encodeURIComponent(newStatus)
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Error en la respuesta del servidor: ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error al cambiar el estado del servicio: ' + (data.message || 'Error desconocido'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al procesar la solicitud: ' + error.message);
            });
        }
    }
</script> 