<?php
if (!isset($_SESSION['user_email'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $documento_identidad = $_POST['documento_identidad'];
    try {
        $stmt = $bd->prepare("DELETE FROM usuario WHERE documento_identidad = ? AND id_rol = 2");
        $result = $stmt->execute([$documento_identidad]);
        if ($result) {
            echo "<script>alert('Trabajador eliminado exitosamente.'); window.location.reload();</script>";
        }
    } catch (PDOException $e) {
        echo "<script>alert('Error al eliminar el trabajador.');</script>";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $documento_identidad = $_POST['documento_identidad'];
    $nombres = $_POST['nombres'];
    $apellidos = $_POST['apellidos'];
    $prefijo_movil = $_POST['prefijo_movil'] ?? '';
    $telefono_numero = trim($_POST['telefono']);

    $prefijos_posibles = ['0412', '0422', '0414', '0424', '0416', '0426', '0212'];
    $numero_limpio = $telefono_numero;
    foreach ($prefijos_posibles as $prefijo) {
        if (strpos($numero_limpio, $prefijo) === 0) {
            $numero_limpio = substr($numero_limpio, strlen($prefijo));
            break;
        }
    }
    
    $telefono = substr($numero_limpio, -7); 
    $correo = $_POST['correo'];
    $direccion_completa = $_POST['direccion_completa'];
    $fecha_nacimiento = $_POST['fecha_nacimiento'];

    try {
        $stmt = $bd->prepare("UPDATE usuario SET nombres = ?, apellidos = ?, telefono = ?, prefijo_movil = ?, correo = ?, direccion_completa = ?, fecha_nacimiento = ? WHERE documento_identidad = ? AND id_rol = 2");
        $result = $stmt->execute([$nombres, $apellidos, $telefono, $prefijo_movil ?: null, $correo, $direccion_completa, $fecha_nacimiento, $documento_identidad]);
        if ($result) {
            echo "<script>alert('Datos actualizados exitosamente.'); window.location.reload();</script>";
        }
    } catch (PDOException $e) {
        echo "<script>alert('Error al actualizar los datos.');</script>";
    }
}
if (!isset($bd)) {
    require_once('modelo/conexion.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_worker'])) {
    $nombres = $_POST['nombres'];
    $apellidos = $_POST['apellidos'];
    $tipo_documento = $_POST['tipo_documento'];
    $documento_identidad = $_POST['documento_identidad'];
    $prefijo_movil = $_POST['prefijo_movil'] ?? '';
    $telefono_numero = trim($_POST['telefono']);
    
    $prefijos_posibles = ['0412', '0422', '0414', '0424', '0416', '0426', '0212'];
    $numero_limpio = $telefono_numero;
    foreach ($prefijos_posibles as $prefijo) {
        if (strpos($numero_limpio, $prefijo) === 0) {
            $numero_limpio = substr($numero_limpio, strlen($prefijo));
            break;
        }
    }
    
    $telefono = substr($numero_limpio, -7);
    $correo = $_POST['correo'];
    $clave = password_hash($_POST['clave'], PASSWORD_DEFAULT);
    $direccion_completa = $_POST['direccion_completa'];
    $fecha_nacimiento = $_POST['fecha_nacimiento'];
    
    try {
        $check_query = "SELECT COUNT(*) FROM usuario WHERE correo = ?";
        $check_stmt = $bd->prepare($check_query);
        $check_stmt->execute([$correo]);
        $email_exists = $check_stmt->fetchColumn() > 0;

        if ($email_exists) {
            $mensaje = "El correo electrónico ya está registrado.";
            $tipo_mensaje = "error";
        } else {
            $query = "INSERT INTO usuario (nombres, apellidos, tipo_documento, documento_identidad, 
                    telefono, prefijo_movil, correo, clave, direccion_completa, fecha_nacimiento, id_rol, estatus) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 2, 'Activo')";
            $stmt = $bd->prepare($query);
            $result = $stmt->execute([
                $nombres, $apellidos, $tipo_documento, $documento_identidad,
                $telefono, $prefijo_movil ?: null, $correo, $clave, $direccion_completa, $fecha_nacimiento
            ]);

            if ($result) {
                $mensaje = "Trabajador registrado exitosamente.";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al registrar el trabajador.";
                $tipo_mensaje = "error";
            }
        }
    } catch (PDOException $e) {
        $mensaje = "Error en la base de datos: " . $e->getMessage();
        $tipo_mensaje = "error";
    }
}
?>

<head>
    <style>
.register-worker-card {
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    padding: 20px;
    margin-bottom: 30px;
}
.register-worker-header {
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 2px solid #ecddab;
}
.register-worker-header h3 {
    color: #2c3e50;
    margin: 0;
}
.register-form {
    display: flex;
    flex-direction: column;
    gap: 20px;
    width: 100%;
}
.form-group {
    display: flex;
    flex-direction: column;
    gap: 5px;
    width: 100%;
}
.form-groups-container {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    width: 100%;
}
.form-group label {
    font-weight: bold;
    color: #555;
}
.form-group input, 
.form-group select {
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
    width: 100%;
    box-sizing: border-box;
    font-family: inherit;
    background-color: white;
    color: inherit;
}
.telefono-container {
    display: flex;
    align-items: center;
    width: 100%;
    gap: 10px;
    box-sizing: border-box;
}
.telefono-container select {
    height: 33.4px;
    width: 100px;
    flex-shrink: 0;
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
    box-sizing: border-box;
    font-family: inherit;
    background-color: white;
    color: inherit;
}
.telefono-container input {
    flex: 1;
    min-width: 0;
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
    box-sizing: border-box;
    font-family: inherit;
    background-color: white;
    color: inherit;
}
.button-container {
    display: flex;
    justify-content: center;
    width: 100%;
    margin-top: 20px;
    padding: 0;
}
.register-btn {
    background-color: #ecddab;
    color: white;
    padding: 12px 40px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 16px;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: background-color 0.3s;
    min-width: 200px;
    justify-content: center;
}
.register-btn:hover {
    background-color: #ecddab;
}
.register-btn i {
    font-size: 16px;
}
.success-message {
    background: rgba(236, 221, 171, 0.2);
    color: #ecddab;
    padding: 10px;
    border-radius: 4px;
    margin-bottom: 20px;
}
.error-message {
    background: #ffebee;
    color: #c62828;
    padding: 10px;
    border-radius: 4px;
    margin-bottom: 20px;
}
.users-container {
    display: flex;
    flex-direction: column;
    gap: 15px;
    margin-top: 30px;
    align-items: stretch;
}
.user-card {
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    padding: 15px;
    width: 100%;
    margin: 0;
    border: 1px solid #e0e0e0;
}
.user-header {
    margin-bottom: 15px;
    padding-bottom: 10px;
    border-bottom: 1px solid #eee;
}
.user-header h3 {
    color: #2c3e50;
    margin: 0 0 8px 0;
    font-size: 1.2em;
    font-weight: 600;
}
.user-header .documento {
    margin: 0;
    font-size: 0.95em;
    color: #666;
}
.user-details {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.user-details p {
    margin: 5px 0;
    padding: 8px 12px;
    background: #f8f9fa;
    border-radius: 4px;
    display: flex;
    align-items: center;
    gap: 10px;
}
.user-details strong {
    color: #2c3e50;
    min-width: 150px;
    display: inline-block;
    font-weight: 600;
}
.user-details span {
    color: #555;
}
.password-field {
    display: flex;
    align-items: center;
    gap: 10px;
}
.password-container {
    position: relative;
    display: flex;
    align-items: center;
}
.password-container input {
    flex: 1;
}
.toggle-password {
    position: absolute;
    right: 10px;
    background: none;
    border: none;
    cursor: pointer;
    color: #666;
    padding: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    height: 100%;
}
.toggle-password:hover {
    color: #333;
}
.reset-password-btn {
    background-color: #2196F3;
    color: white;
    border: none;
    padding: 5px 10px;
    border-radius: 4px;
    cursor: pointer;
    font-size: 0.9em;
    transition: background-color 0.3s;
}
.reset-password-btn:hover {
    background-color: #1976D2;
}
.reset-password-btn i {
    margin-right: 5px;
}
.no-users {
    text-align: center;
    padding: 20px;
    background: white;
    border-radius: 8px;
    color: #666;
}
.worker-details {
    padding: 15px;
}
.worker-details p {
    margin: 10px 0;
    padding: 8px;
    background: #f8f9fa;
    border-radius: 4px;
}
.worker-details strong {
    color: #2c3e50;
    min-width: 150px;
    display: inline-block;
}
    </style>
</head>

<div class="content-header">
    <h2><i class="fas fa-user-tie"></i> Gestión de Trabajadores</h2>
    <p>Listado de Trabajadores y sus Registros</p>
</div>

<div class="register-worker-card">
    <div class="register-worker-header">
        <h3><i class="fas fa-user-plus"></i> Registrar Nuevo Trabajador</h3>
    </div>
    <form class="register-form" method="POST">
        <div class="form-groups-container">
            <div class="form-group">
                <label for="nombres">Nombres:</label>
                <input type="text" id="nombres" name="nombres" required placeholder="Ingrese su nombre"
                    pattern="[A-Za-zÁáÉéÍíÓóÚúÑñ\s\.,'-]+" 
                    onkeypress="return validateNameInput(event)">
            </div>
            
            <div class="form-group">
                <label for="apellidos">Apellidos:</label>
                <input type="text" id="apellidos" name="apellidos" required placeholder="Ingrese su apellido"
                    pattern="[A-Za-zÁáÉéÍíÓóÚúÑñ\s\.,'-]+" 
                    onkeypress="return validateNameInput(event)">
            </div>
            
            <div class="form-group tipo-documento">
                <label for="tipo_documento">Tipo:</label>
                <select id="tipo_documento" name="tipo_documento" required>
                    <option value="">-</option>
                    <option value="V">V</option>
                    <option value="E">E</option>
                    <option value="J">J</option>
                    <option value="G">G</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="documento_identidad">Documento de Identidad:</label>
                <input type="text" id="documento_identidad" name="documento_identidad" required placeholder="Ingrese Documento">
            </div>
            
            <div class="form-group">
                <label for="telefono">Número de Teléfono:</label>
                <div class="telefono-container">
                    <select id="prefijo_movil" name="prefijo_movil" required>
                        <option value="">...</option>
                        <option value="0412">0412</option>
                        <option value="0422">0422</option>
                        <option value="0414">0414</option>
                        <option value="0424">0424</option>
                        <option value="0416">0416</option>
                        <option value="0426">0426</option>
                        <option value="0212">0212</option>
                    </select>
                    <input type="text" id="telefono" name="telefono" required placeholder="Ingrese su Número"
                        pattern="[0-9]+" 
                        onkeypress="return validatePhoneInput(event)">
                </div>
            </div>
            
            <div class="form-group">
                <label for="correo">Correo Electrónico:</label>
                <input type="email" id="correo" name="correo" required placeholder="Ingrese Correo">
            </div>
            
            <div class="form-group">
                <label for="clave">Contraseña:</label>
                <div class="password-container">
                    <input type="password" id="clave" name="clave" required placeholder="Ingrese Contraseña">
                    <button type="button" onclick="togglePassword('clave', this)" class="toggle-password">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>
            
            <div class="form-group">
                <label for="direccion_completa">Dirección Completa:</label>
                <input type="text" id="direccion_completa" name="direccion_completa" required placeholder="Ingrese Dirección">
            </div>
            
            <div class="form-group">
                <label for="fecha_nacimiento">Fecha de Nacimiento:</label>
                <input type="date" id="fecha_nacimiento" name="fecha_nacimiento" required placeholder="Ingrese Fecha de Nacimiento">
            </div>
        </div>

        <div class="button-container">
            <button type="submit" name="register_worker" class="register-btn">
                <i class="fas fa-user-plus"></i> Registrar Trabajador
            </button>
        </div>
    </form>
</div>

<div class="users-container">
    <?php
    $query_trabajadores = "SELECT DISTINCT 
        u.nombres, 
        u.apellidos, 
        u.tipo_documento,
        u.documento_identidad, 
        u.telefono,
        u.prefijo_movil, 
        u.correo,
        u.clave,
        u.direccion_completa,
        u.fecha_nacimiento,
        u.estatus
        FROM usuario u 
        WHERE u.id_rol = 2
        ORDER BY u.nombres ASC";
    $stmt_trabajadores = $bd->prepare($query_trabajadores);
    $stmt_trabajadores->execute();
    $trabajadores = $stmt_trabajadores->fetchAll(PDO::FETCH_ASSOC);

    error_log("Datos de trabajadores recuperados: " . print_r($trabajadores, true));

    if (count($trabajadores) > 0):
        foreach ($trabajadores as $trabajador): 
            $query_solicitudes = "SELECT id_solicitud, fecha, hora, descripcion, estatus 
                               FROM solicitud 
                               WHERE documento_identidad = (
                                   SELECT documento_identidad 
                                   FROM usuario 
                                   WHERE correo = ? AND id_rol = 2
                               )
                               ORDER BY fecha DESC";
            $stmt_solicitudes = $bd->prepare($query_solicitudes);
            $stmt_solicitudes->execute([$trabajador['correo']]);
            $solicitudes = $stmt_solicitudes->fetchAll(PDO::FETCH_ASSOC);

            $query_agendas = "SELECT id_agenda, fecha, hora, descripcion, estatus 
                           FROM agenda 
                           WHERE documento_identidad = (
                               SELECT documento_identidad 
                               FROM usuario 
                               WHERE correo = ? AND id_rol = 2
                           )
                           ORDER BY fecha DESC";
            $stmt_agendas = $bd->prepare($query_agendas);
            $stmt_agendas->execute([$trabajador['correo']]);
            $agendas = $stmt_agendas->fetchAll(PDO::FETCH_ASSOC);
            ?>
            <div class="user-card">
                <div class="user-header">
                    <h3><?php echo $trabajador['nombres'] . ' ' . $trabajador['apellidos']; ?></h3>
                    <p class="documento">
                        <strong><?php echo $trabajador['tipo_documento']; ?> - <?php echo $trabajador['documento_identidad']; ?></strong>
                    </p>
                </div>
                <div class="user-details">
                    <p><strong>Dirección:</strong> <span><?php echo htmlspecialchars($trabajador['direccion_completa']); ?></span></p>
                    <p><strong>Teléfono:</strong> <span><?php echo (!empty($trabajador['prefijo_movil']) ? $trabajador['prefijo_movil'] . ' ' : '') . $trabajador['telefono']; ?></span></p>
                    <p><strong>Correo:</strong> <span><?php echo $trabajador['correo']; ?></span></p>
                    <p><strong>Fecha de Nacimiento:</strong> <span><?php echo $trabajador['fecha_nacimiento']; ?></span></p>
                    <p><strong>Estado:</strong> <span><?php echo $trabajador['estatus']; ?></span></p>
                    <div class="action-buttons" style="margin-top: 15px;">
                        <button type="button" class="edit-btn" onclick="editarTrabajador(<?php 
                            echo htmlspecialchars(json_encode([
                                'nombres' => $trabajador['nombres'],
                                'apellidos' => $trabajador['apellidos'],
                                'tipo_documento' => $trabajador['tipo_documento'],
                                'documento_identidad' => $trabajador['documento_identidad'],
                                'telefono' => $trabajador['telefono'],
                                'prefijo_movil' => $trabajador['prefijo_movil'] ?? '',
                                'correo' => $trabajador['correo'],
                                'direccion_completa' => $trabajador['direccion_completa'],
                                'fecha_nacimiento' => $trabajador['fecha_nacimiento']
                            ])); 
                        ?>)" style="background-color: #ecddab; color: white; padding: 8px 16px; border: none; border-radius: 4px; margin-right: 10px; cursor: pointer;">
                            <i class="fas fa-edit"></i> Editar
                        </button>
                        <button type="button" class="delete-btn" onclick="eliminarTrabajador('<?php echo $trabajador['documento_identidad']; ?>')" style="background-color: #f44336; color: white; padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer;">
                            <i class="fas fa-trash"></i> Eliminar
                        </button>
                    </div>
                </div>
            </div>
        <?php endforeach;
    else: ?>
        <div class="no-users">
            <p>No hay trabajadores registrados.</p>
        </div>
    <?php endif; ?>
</div>

<div id="info-trabajador" class="register-worker-card">
</div>

<script>
function mostrarInformacionTrabajador(nombres, apellidos, tipoDocumento, documentoIdentidad, telefono, correo, direccion, fechaNacimiento, estatus) {
    document.getElementById('info-trabajador').style.display = 'block';
    let infoHTML = `
        <div class="register-worker-header">
            <h3><i class="fas fa-user-circle"></i> Información del Trabajador</h3>
        </div>
        <div class="worker-details">
            <p><strong>Nombres:</strong> ${nombres}</p>
            <p><strong>Apellidos:</strong> ${apellidos}</p>
            <p><strong>Tipo de Documento:</strong> ${tipoDocumento}</p>
            <p><strong>Documento de Identidad:</strong> ${documentoIdentidad}</p>
            <p><strong>Teléfono:</strong> ${telefono}</p>
            <p><strong>Correo Electrónico:</strong> ${correo}</p>
            <p><strong>Contraseña:</strong> ${clave}</p>
            <p><strong>Dirección:</strong> ${direccion}</p>
            <p><strong>Fecha de Nacimiento:</strong> ${fechaNacimiento}</p>
            <p><strong>Estado:</strong> ${estatus}</p>
        </div>
    `;
    document.getElementById('info-trabajador').innerHTML = infoHTML;
}
function resetPassword(documento_identidad) {
    if (confirm('¿Está seguro que desea restablecer la contraseña de este trabajador?')) {
        const nuevaContrasena = Math.random().toString(36).slice(-8);

        fetch('reset_password.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'documento_identidad=' + documento_identidad + '&nueva_clave=' + nuevaContrasena
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Nueva contraseña: ' + nuevaContrasena + '\nPor favor, guárdela en un lugar seguro.');
            } else {
                alert('Error al restablecer la contraseña: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al procesar la solicitud');
        });
    }
}
function togglePassword(inputId, button) {
    const input = document.getElementById(inputId);
    const icon = button.querySelector('i');
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}
function validateNameInput(event) {
    const charCode = event.which || event.keyCode;
    const char = String.fromCharCode(charCode);
    
    const pattern = /^[A-Za-zÁáÉéÍíÓóÚúÑñ\s\.,'-]$/;
    
    if (!pattern.test(char)) {
        event.preventDefault();
        return false;
    }
    return true;
}

function validatePhoneInput(event) {
    const charCode = event.which || event.keyCode;
    const char = String.fromCharCode(charCode);
    
    const pattern = /^[0-9]$/;
    
    if (!pattern.test(char)) {
        event.preventDefault();
        return false;
    }
    return true;
}
function editarTrabajador(datos) {
    
    document.getElementById('nombres').value = datos.nombres;
    document.getElementById('apellidos').value = datos.apellidos;
    document.getElementById('tipo_documento').value = datos.tipo_documento;
    document.getElementById('documento_identidad').value = datos.documento_identidad;
    
    // Usar prefijo_movil si está disponible, sino intentar extraerlo del teléfono
    if (datos.prefijo_movil) {
        document.getElementById('prefijo_movil').value = datos.prefijo_movil;
        document.getElementById('telefono').value = datos.telefono || '';
    } else {
        // Si no hay prefijo_movil, intentar extraerlo del teléfono (compatibilidad con datos antiguos)
        const telefonoCompleto = datos.telefono || '';
        const prefijos = ['0412', '0422', '0414', '0424', '0416', '0426', '0212'];
        let prefijoEncontrado = '';
        let numeroTelefono = telefonoCompleto;
        
        for (let prefijo of prefijos) {
            if (telefonoCompleto.startsWith(prefijo)) {
                prefijoEncontrado = prefijo;
                numeroTelefono = telefonoCompleto.substring(prefijo.length);
                break;
            }
        }
        
        document.getElementById('prefijo_movil').value = prefijoEncontrado;
        document.getElementById('telefono').value = numeroTelefono;
    }
    document.getElementById('correo').value = datos.correo;
    document.getElementById('direccion_completa').value = datos.direccion_completa;
    document.getElementById('fecha_nacimiento').value = datos.fecha_nacimiento;
    
    const form = document.querySelector('.register-form');
    form.onsubmit = function(e) {
        e.preventDefault();
        actualizarTrabajador(datos.documento_identidad);
    };
    
    document.querySelector('.register-worker-card').scrollIntoView({ behavior: 'smooth' });
}

function actualizarTrabajador(documento_identidad) {
    if (confirm('¿Está seguro que desea actualizar los datos de este trabajador?')) {
        const formData = new FormData();
        formData.append('action', 'update');
        formData.append('documento_identidad', documento_identidad);
        formData.append('nombres', document.getElementById('nombres').value);
        formData.append('apellidos', document.getElementById('apellidos').value);
        formData.append('prefijo_movil', document.getElementById('prefijo_movil').value);
        formData.append('telefono', document.getElementById('telefono').value);
        formData.append('correo', document.getElementById('correo').value);
        formData.append('direccion_completa', document.getElementById('direccion_completa').value);
        formData.append('fecha_nacimiento', document.getElementById('fecha_nacimiento').value);

        fetch(window.location.href, {
            method: 'POST',
            body: formData
        }).then(response => {
            window.location.reload();
        });
    }
}

function eliminarTrabajador(documento_identidad) {
    if (confirm('¿Está seguro que desea eliminar este trabajador? Esta acción no se puede deshacer.')) {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('documento_identidad', documento_identidad);

        fetch(window.location.href, {
            method: 'POST',
            body: formData
        }).then(response => {
            window.location.reload();
        });
    }
}
</script>