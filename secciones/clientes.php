<?php
if (!isset($_SESSION['user_email'])) {
    header("Location: dashboard/login.php");
    exit();
}
if (!isset($bd)) {
    require_once('modelo/conexion.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['id_agenda']) && isset($_POST['estatus'])) {
        $response = array();
        
        try {
            $id_agenda = intval($_POST['id_agenda']);
            $nuevo_estatus = $_POST['estatus'];

            $estatus_validos = ['Pendiente', 'Confirmada', 'Cancelada', 'Completada'];
            if (!in_array($nuevo_estatus, $estatus_validos)) {
                throw new Exception('Estado no válido');
            }
            $query = "UPDATE agenda SET estatus = ? WHERE id_agenda = ?";
            $stmt = $bd->prepare($query);
            
            if ($stmt->execute([$nuevo_estatus, $id_agenda])) {
                $response['success'] = true;
                $response['message'] = 'Estado actualizado correctamente';
            } else {
                throw new Exception('Error al actualizar el estado');
            }
            
        } catch (Exception $e) {
            $response['success'] = false;
            $response['message'] = $e->getMessage();
        }
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }
}
?>

<div class="content-header">
    <h2><i class="fas fa-users"></i> Gestión de Clientes</h2>
    <p>Administración de Listado y Registros</p>
</div>

<div id="descripcionModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h3 id="modalTitle"></h3>
        <p id="modalDescription"></p>
    </div>
</div>

<style>
    .users-container {
        margin: 20px 0;
    }
    .user-card {
        margin-bottom: 20px;
    }
    .registros-container {
        display: flex;
        gap: 20px;
        flex-wrap: wrap;
    }
    .registros-section {
        flex: 0 1 48%;
        min-width: 400px;
        max-width: none;
    }
    .registro-item {
        position: relative;
        padding: 15px;
        margin-bottom: 10px;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        display: flex;
        justify-content: space-between;
        align-items: center;
        cursor: pointer;
        transition: all 0.3s ease;
        gap: 15px;
        width: 100%;
    }
    .registro-item:hover {
        background: #f0f0f0;
        transform: translateY(-2px);
    }
    .registro-info {
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 5px;
        cursor: pointer;
    }
    .registro-info p {
        margin: 0;
        color: #666;
    }
    .acciones-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px;
        background-color: #f8f9fa;
        border-radius: 4px;
        width: 100%;
    }
    .acciones-izquierda,
    .acciones-derecha {
        display: flex;
        align-items: center;
    }
    .acciones-derecha {
        margin-left: auto;
    }
    .btn-factura {
        display: inline-flex;
        align-items: center;
        padding: 8px 15px;
        background-color: #ecddab;
        color: white;
        text-decoration: none;
        border-radius: 4px;
        transition: background-color 0.3s;
        white-space: nowrap;
    }
    .btn-factura:hover {
        background-color: #ecddab;
        color: white;
        text-decoration: none;
    }
    .btn-factura i {
        margin-right: 8px;
    }
    .ver-detalles {
        display: flex;
        align-items: center;
        gap: 3px;
        color: #6c757d;
        font-size: 0.9em;
        cursor: pointer;
        margin-top: 10px;
    }
    .ver-detalles i {
        font-size: 1.1em;
        margin-right: 2px;
    }
    .ver-detalles:hover,
    .ver-detalles:hover i {
        color: #ecddab;
    }
    .registros-section h4 {
        color: #2c3e50;
        margin-bottom: 10px;
        padding-bottom: 5px;
        border-bottom: 2px solid #ecddab;
    }
    .registros-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .estatus-select {
        padding: 8px;
        border-radius: 4px;
        border: 1px solid #ddd;
        font-size: 14px;
    }
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.5);
    }
    .modal-content {
        background-color: #fefefe;
        margin: 15% auto;
        padding: 20px;
        border: 1px solid #888;
        width: 80%;
        max-width: 600px;
        border-radius: 8px;
        position: relative;
    }
    .close {
        color: #aaa;
        float: right;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
    }
    .close:hover {
        color: #000;
    }
    #modalTitle {
        color: #2c3e50;
        margin-bottom: 15px;
        padding-bottom: 10px;
        border-bottom: 2px solid #ecddab;
    }
    #modalDescription {
        color: #333;
        line-height: 1.6;
        white-space: pre-wrap;
        font-size: 1.1em;
        padding: 10px 0;
    }
    .no-users {
        text-align: center;
        padding: 40px;
        background: #f9f9f9;
        border-radius: 8px;
        margin: 20px 0;
    }
    .no-users p {
        color: #666;
        font-size: 1.1em;
    }
    .factura-existente {
        display: inline-flex;
        align-items: center;
        padding: 8px 15px;
        background-color: #6c757d;
        color: white;
        border-radius: 4px;
        font-size: 0.9em;
    }
    .factura-existente i {
        margin-right: 8px;
    }
    .loading-indicator {
        margin-left: 10px;
    }
    .success-msg {
        margin-left: 10px;
        color: #ecddab;
    }
    .btn-transparente {
        padding: 8px 15px;
        background-color: transparent;
        border: none;
        font-size: 0.9em;
    }
    .user-header {
        display: flex;
        align-items: center;
        gap: 15px;
        margin-bottom: 15px;
    }
    .user-photo {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid #ecddab;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    .user-icon-fallback {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        border: 3px solid #ecddab;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        background-color: #f0f0f0;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .user-icon-fallback i {
        font-size: 2.5rem;
        color: #ecddab;
    }
    .user-header h3 {
        margin: 0;
        color: #2c3e50;
    }
</style>

<div class="users-container">
    <?php
    $query_clientes = "SELECT DISTINCT u.nombres, u.apellidos, u.correo, u.clave, u.telefono, u.prefijo_movil, u.direccion_completa, u.documento_identidad, u.tipo_documento, u.foto_perfil,
        (SELECT COUNT(*) FROM solicitud s WHERE s.documento_identidad = u.documento_identidad) as total_solicitudes,
        (SELECT COUNT(*) FROM agenda a WHERE a.documento_identidad = u.documento_identidad) as total_agendas
        FROM usuario u 
        WHERE u.id_rol = 3 
        ORDER BY u.nombres ASC";
    $stmt_clientes = $bd->prepare($query_clientes);
    $stmt_clientes->execute();
    $clientes = $stmt_clientes->fetchAll(PDO::FETCH_ASSOC);

    if (count($clientes) > 0):
        foreach ($clientes as $cliente): 
            $query_solicitudes = "SELECT s.id_solicitud, s.fecha, s.hora, s.descripcion, s.estatus, s.direccion_obra,
                               (SELECT COUNT(*) FROM factura f WHERE f.id_solicitud = s.id_solicitud) as factura_existente 
                               FROM solicitud s
                               WHERE s.documento_identidad = (
                                   SELECT documento_identidad 
                                   FROM usuario 
                                   WHERE correo = ? AND id_rol = 3
                               )
                               ORDER BY s.fecha DESC";
            $stmt_solicitudes = $bd->prepare($query_solicitudes);
            $stmt_solicitudes->execute([$cliente['correo']]);
            $solicitudes = $stmt_solicitudes->fetchAll(PDO::FETCH_ASSOC);

            $query_agendas = "SELECT id_agenda, fecha, hora, descripcion, estatus, direccion_reunion
                           FROM agenda 
                           WHERE documento_identidad = (
                               SELECT documento_identidad 
                               FROM usuario 
                               WHERE correo = ? AND id_rol = 3
                           )
                           ORDER BY fecha DESC";
            $stmt_agendas = $bd->prepare($query_agendas);
            $stmt_agendas->execute([$cliente['correo']]);
            $agendas = $stmt_agendas->fetchAll(PDO::FETCH_ASSOC);
            ?>
            <div class="user-card">
                <div class="user-info">
                    <div class="user-header">
                        <?php 
                        
                        $foto_perfil_path = isset($cliente['foto_perfil']) && !empty($cliente['foto_perfil']) && $cliente['foto_perfil'] !== 'img/perfiles/default-avatar.png'
                            ? $cliente['foto_perfil'] 
                            : null;
                        
                        if ($foto_perfil_path) {
                            
                            if (strpos($foto_perfil_path, 'http://') !== 0 && strpos($foto_perfil_path, 'https://') !== 0) {
                                if (strpos($foto_perfil_path, '') !== 0) {
                                    $foto_perfil_path = '' . $foto_perfil_path;
                                }
                            }
                        }
                        ?>
                        <?php if ($foto_perfil_path): ?>
                            <img src="<?php echo $foto_perfil_path; ?>" alt="Foto de perfil" class="user-photo" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <div class="user-icon-fallback" style="display: none;">
                                <i class="fas fa-user"></i>
                            </div>
                        <?php else: ?>
                            <div class="user-icon-fallback">
                                <i class="fas fa-user"></i>
                            </div>
                        <?php endif; ?>
                        <h3><?php echo $cliente['nombres'] . ' ' . $cliente['apellidos']; ?></h3>
                    </div>
                    <div class="user-body">
                        <p><strong>Cédula/RIF:</strong> <?php echo $cliente['tipo_documento'] . '-' . $cliente['documento_identidad']; ?></p>
                        <p><strong>Teléfono:</strong> <?php echo (!empty($cliente['prefijo_movil']) ? $cliente['prefijo_movil'] . ' ' : '') . $cliente['telefono']; ?></p>
                        <p><strong>Dirección:</strong> <?php echo $cliente['direccion_completa']; ?></p>
                        <p><strong>Correo:</strong> <?php echo $cliente['correo']; ?></p>
                        <p><strong>Historial de Trabajos:</strong> <?php echo $cliente['total_solicitudes']; ?></p>
                        <p><strong>Reuniones Agendadas:</strong> <?php echo $cliente['total_agendas']; ?></p>
                    </div>
                </div>
                
                <div class="registros-container">
                    <?php if (count($solicitudes) > 0): ?>
                        <div class="registros-section">
                            <h4>Trabajos:</h4>
                            <div class="registros-list">
                                <?php foreach ($solicitudes as $solicitud): ?>
                                    <div class="registro">
                                        <div class="registro-info">
                                            <p><strong>ID:</strong> <?php echo $solicitud['id_solicitud']; ?></p>
                                            <p><strong>Fecha:</strong> <?php echo $solicitud['fecha']; ?></p>
                                            <p><strong>Hora:</strong> <?php echo $solicitud['hora']; ?></p>
                                            <p><strong>Dirección:</strong> <?php echo $solicitud['direccion_obra']; ?></p>
                                            <p><strong>Estado:</strong>
                                                <select class="estatus-select" id="select-<?php echo $solicitud['id_solicitud']; ?>" data-id="<?php echo $solicitud['id_solicitud']; ?>">
                                                    <option value="Pendiente" <?php echo $solicitud['estatus'] == 'Pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                                                    <option value="Confirmada" <?php echo $solicitud['estatus'] == 'Confirmada' ? 'selected' : ''; ?>>Confirmada</option>
                                                    <option value="Cancelada" <?php echo $solicitud['estatus'] == 'Cancelada' ? 'selected' : ''; ?>>Cancelada</option>
                                                    <option value="Completada" <?php echo $solicitud['estatus'] == 'Completada' ? 'selected' : ''; ?>>Completada</option>
                                                </select>
                                            </p>
                                        </div>
                                        <div class="acciones-container">
                                            <div class="acciones-izquierda" onclick="mostrarDescripcion('Detalles del Trabajo #<?php echo $solicitud['id_solicitud']; ?>', '<?php echo addslashes($solicitud['descripcion']); ?>')">
                                                <p class="ver-detalles">
                                                    <i class="fas fa-info-circle"></i> Haz click para ver los detalles
                                                </p>
                                            </div>
                                            <div class="acciones-derecha">
                                                <?php if ($solicitud['factura_existente'] > 0): ?>
                                                    <span class="factura-existente">
                                                        <i class="fas fa-check-circle"></i> Factura generada
                                                    </span>
                                                    <?php else: ?>
                                                    <a href="?seccion=nuevaFactura&solicitud_id=<?php echo $solicitud['id_solicitud']; ?>&cliente=<?php echo urlencode($cliente['nombres'] . ' ' . $cliente['apellidos']); ?>" 
                                                       class="factura-btn" 
                                                       onclick="event.stopPropagation();">
                                                        <i class="fas fa-file-invoice"></i> Generar Factura
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (count($agendas) > 0): ?>
                        <div class="registros-section">
                            <h4>Reuniones:</h4>
                            <div class="registros-list">
                                <?php foreach ($agendas as $agenda): ?>
                                    <div class="registro">
                                        <div class="registro-info">
                                            <p><strong>ID:</strong> <?php echo $agenda['id_agenda']; ?></p>
                                            <p><strong>Fecha:</strong> <?php echo $agenda['fecha']; ?></p>
                                            <p><strong>Hora:</strong> <?php echo $agenda['hora']; ?></p>
                                            <p><strong>Dirección:</strong> <?php echo $agenda['direccion_reunion']; ?></p>
                                            <p><strong>Estado:</strong>
                                                <select class="estatus-select" id="select-<?php echo $agenda['id_agenda']; ?>" data-id="<?php echo $agenda['id_agenda']; ?>">
                                                    <option value="Pendiente" <?php echo $agenda['estatus'] == 'Pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                                                    <option value="Confirmada" <?php echo $agenda['estatus'] == 'Confirmada' ? 'selected' : ''; ?>>Confirmada</option>
                                                    <option value="Cancelada" <?php echo $agenda['estatus'] == 'Cancelada' ? 'selected' : ''; ?>>Cancelada</option>
                                                    <option value="Completada" <?php echo $agenda['estatus'] == 'Completada' ? 'selected' : ''; ?>>Completada</option>
                                                </select>
                                            </p>
                                        </div>
                                        <div class="acciones-container">
                                            <div class="acciones-izquierda" onclick="mostrarDescripcion('Detalles de la Cita #<?php echo $agenda['id_agenda']; ?>', '<?php echo addslashes($agenda['descripcion']); ?>')">
                                                <p class="ver-detalles">
                                                    <i class="fas fa-info-circle"></i> Haz click para ver los detalles
                                                </p>
                                            </div>
                                            <div class="acciones-derecha">
                                                <span class="btn-transparente">
                                                    &nbsp;
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach;
    else: ?>
        <div class="no-users">
            <p>No hay clientes registrados.</p>
        </div>
    <?php endif; ?>
</div>

<script>
    var modal = document.getElementById("descripcionModal");
    var span = document.getElementsByClassName("close")[0];

    span.onclick = function() {
        modal.style.display = "none";
    }
    window.onclick = function(event) {
        if (event.target == modal) {
            modal.style.display = "none";
        }
    }
    function mostrarDescripcion(titulo, descripcion) {
        document.getElementById("modalTitle").textContent = titulo;
        document.getElementById("modalDescription").textContent = descripcion;
        modal.style.display = "block";
    }
    document.querySelectorAll('.estatus-select').forEach(select => {
        select.addEventListener('change', function() {
            const id = this.dataset.id;
            const nuevo_estatus = this.value;

            let isSolicitud = false;
            let section = this.closest('.registros-section');
            
            if (section && section.querySelector('h4')) {
                isSolicitud = section.querySelector('h4').textContent.includes('Trabajos');
            } else {
                isSolicitud = id.startsWith('A') || id.startsWith('I') || id.startsWith('PRO') || 
                             id.startsWith('P') || id.startsWith('DCM') || id.startsWith('AC') || 
                             id.startsWith('AM');
            }
            
            const endpoint = isSolicitud ? 'secciones/actualizar_estatus_solicitud.php' : 'secciones/actualizar_estatus_agenda.php';
            const idParam = isSolicitud ? 'id_solicitud=' : 'id_agenda=';
            
            console.log('Enviando petición a:', endpoint);
            console.log('Datos:', {
                id: id,
                estatus: nuevo_estatus,
                tipo: isSolicitud ? 'solicitud' : 'agenda'
            });
            const parentElement = this.parentElement;
            const loadingIndicator = document.createElement('span');
            loadingIndicator.className = 'loading-indicator';
            loadingIndicator.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            parentElement.appendChild(loadingIndicator);

            fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: idParam + encodeURIComponent(id) + '&estatus=' + encodeURIComponent(nuevo_estatus)
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Error en la respuesta del servidor: ' + response.status);
                }
                return response.text().then(text => {
                    try {
                        return JSON.parse(text);
                    } catch (e) {
                        console.error('Error al parsear JSON:', text);
                        throw new Error('Respuesta no válida del servidor: ' + text);
                    }
                });
            })
            .then(data => {
                console.log('Datos recibidos:', data);

                const loadingIndicator = parentElement.querySelector('.loading-indicator');
                if (loadingIndicator) loadingIndicator.remove();
                
                if (data.success) {
                    const successMsg = document.createElement('span');
                    successMsg.className = 'success-msg';
                    successMsg.innerHTML = ' <i class="fas fa-check-circle"></i>';
                    parentElement.appendChild(successMsg);

                    setTimeout(() => {
                        if (successMsg.parentElement) {
                            successMsg.remove();
                        }
                    }, 2000);
                } else {
                    alert('Error: ' + (data.message || 'Error desconocido'));
                    this.value = this.getAttribute('data-original-value') || 'Pendiente';
                }
            })
            .catch(error => {
                console.error('Error completo:', error);
                alert('Error al actualizar el estado: ' + error.message);

                const loadingIndicator = parentElement.querySelector('.loading-indicator');
                if (loadingIndicator) loadingIndicator.remove();
                
                this.value = this.getAttribute('data-original-value') || 'Pendiente';
            });
            this.setAttribute('data-original-value', this.value);
        });
    });
</script>