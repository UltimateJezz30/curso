<?php
session_start();
require_once('modelo/conexion.php');

if (!isset($_SESSION['user_email'])) {
    header("Location: login.php");
    exit();
}
$email = $_SESSION['user_email'];

$query = "SELECT * FROM usuario WHERE correo = ?";
$stmt = $bd->prepare($query);
$stmt->execute([$email]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);
$mensaje = '';
$tipo_mensaje = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['actualizar_perfil'])) {
    $nombres = $_POST['nombres'] ?? $usuario['nombres'];
    $apellidos = $_POST['apellidos'] ?? $usuario['apellidos'];
    $tipo_documento = $_POST['tipo_documento'] ?? $usuario['tipo_documento'];
    $documento_identidad = $_POST['documento_identidad'] ?? $usuario['documento_identidad'];
    $correo = $_POST['correo'];
    $prefijo_movil = trim($_POST['prefijo_movil'] ?? '');
    $telefono_numero = trim($_POST['telefono']);
    
    // Lista de prefijos posibles para verificar y remover si están en el número
    $prefijos_posibles = ['0412', '0422', '0414', '0424', '0416', '0426', '0212'];
    
    // Remover cualquier prefijo existente del número (verificar todos los prefijos)
    $numero_limpio = $telefono_numero;
    foreach ($prefijos_posibles as $prefijo) {
        if (strpos($numero_limpio, $prefijo) === 0) {
            $numero_limpio = substr($numero_limpio, strlen($prefijo));
            break; // Solo remover el primer prefijo encontrado
        }
    }
    
    // Guardar solo los últimos 7 dígitos del número (sin el prefijo)
    // El prefijo se guarda por separado en la columna prefijo_movil
    if (!empty($prefijo_movil)) {
        // Asegurar que el número tenga máximo 7 dígitos
        $telefono = substr($numero_limpio, -7); // Tomar solo los últimos 7 dígitos
    } else {
        // Si no hay prefijo seleccionado, usar el número limpio (máximo 7 dígitos)
        $telefono = substr($numero_limpio, -7); // Tomar solo los últimos 7 dígitos
        $prefijo_movil = null; // Asegurar que prefijo_movil sea null si no se selecciona
    }
    
    $direccion_completa = $_POST['direccion_completa'];
    $fecha_nacimiento = $_POST['fecha_nacimiento'] ?? $usuario['fecha_nacimiento'];
    $actualizar_clave = false;
    $foto_perfil = null;
    
    // Validar cambio de contraseña (opcional)
    if (!empty($_POST['nueva_clave']) || !empty($_POST['contrasena_actual']) || !empty($_POST['confirmar_clave'])) {
        // Si algún campo de contraseña está lleno, todos deben estar llenos
        if (empty($_POST['contrasena_actual']) || empty($_POST['nueva_clave']) || empty($_POST['confirmar_clave'])) {
            $mensaje = "Para cambiar la contraseña, debe completar todos los campos de contraseña. Si no desea cambiar la contraseña, deje todos los campos vacíos.";
            $tipo_mensaje = "error";
        } else {
            // Validar contraseña actual
            if (!password_verify($_POST['contrasena_actual'], $usuario['clave'])) {
                $mensaje = "La contraseña actual no es correcta";
                $tipo_mensaje = "error";
            } elseif ($_POST['nueva_clave'] !== $_POST['confirmar_clave']) {
                $mensaje = "Las contraseñas no coinciden";
                $tipo_mensaje = "error";
            } else {
                $nueva_clave = password_hash($_POST['nueva_clave'], PASSWORD_DEFAULT);
                $actualizar_clave = true;
            }
        }
    }
    
    if (empty($mensaje) && isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../img/perfiles/';
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $max_size = 2 * 1024 * 1024;
        
        // Crear el directorio si no existe
        if (!is_dir($upload_dir)) {
            if (!mkdir($upload_dir, 0755, true)) {
                $mensaje = "Error al crear el directorio para las fotos de perfil";
                $tipo_mensaje = "error";
            }
        }
        
        if (empty($mensaje)) {
            $file_type = $_FILES['foto_perfil']['type'];
            $file_size = $_FILES['foto_perfil']['size'];
            
            if (!in_array($file_type, $allowed_types)) {
                $mensaje = "Tipo de archivo no permitido. Solo se permiten JPG, PNG y GIF";
                $tipo_mensaje = "error";
            } elseif ($file_size > $max_size) {
                $mensaje = "El archivo es demasiado grande. El tamaño máximo es 2MB";
                $tipo_mensaje = "error";
            } else {
                
                $file_extension = pathinfo($_FILES['foto_perfil']['name'], PATHINFO_EXTENSION);
                $new_filename = 'perfil_' . $usuario['documento_identidad'] . '_' . time() . '.' . $file_extension;
                $upload_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['foto_perfil']['tmp_name'], $upload_path)) {
                    $foto_perfil = 'img/perfiles/' . $new_filename;
                    
                    if (!empty($usuario['foto_perfil']) && $usuario['foto_perfil'] !== 'img/perfiles/default-avatar.png') {
                        $old_photo_path = '../' . $usuario['foto_perfil'];
                        if (file_exists($old_photo_path)) {
                            unlink($old_photo_path);
                        }
                    }
                } else {
                    $mensaje = "Error al subir la imagen";
                    $tipo_mensaje = "error";
                }
            }
        }
    }
    
    if (empty($mensaje)) {
        try {
            $correo_cambiado = $correo !== $email;
            if ($correo_cambiado) {
                $verificar_correo = "SELECT COUNT(*) as total FROM usuario WHERE correo = ? AND correo != ?";
                $stmt_verificar = $bd->prepare($verificar_correo);
                $stmt_verificar->execute([$correo, $email]);
                $resultado = $stmt_verificar->fetch(PDO::FETCH_ASSOC);
                
                if ($resultado['total'] > 0) {
                    $mensaje = "El correo electrónico ya está en uso por otro usuario";
                    $tipo_mensaje = "error";
                    throw new Exception("Correo duplicado");
                }
            }
            // Construir la consulta SQL dinámicamente según qué campos se actualizan
            $campos = [];
            $params = [];
            
            // Campos siempre actualizables
            $campos[] = "nombres = ?";
            $params[] = $nombres;
            $campos[] = "apellidos = ?";
            $params[] = $apellidos;
            $campos[] = "tipo_documento = ?";
            $params[] = $tipo_documento;
            $campos[] = "documento_identidad = ?";
            $params[] = $documento_identidad;
            $campos[] = "correo = ?";
            $params[] = $correo;
            $campos[] = "telefono = ?";
            $params[] = $telefono;
            $campos[] = "prefijo_movil = ?";
            $params[] = $prefijo_movil;
            $campos[] = "direccion_completa = ?";
            $params[] = $direccion_completa;
            $campos[] = "fecha_nacimiento = ?";
            $params[] = $fecha_nacimiento;
            
            // Campos opcionales
            if ($actualizar_clave) {
                $campos[] = "clave = ?";
                $params[] = $nueva_clave;
            }
            if ($foto_perfil) {
                $campos[] = "foto_perfil = ?";
                $params[] = $foto_perfil;
            }
            
            // Agregar WHERE
            $params[] = $email;
            
            $sql = "UPDATE usuario SET " . implode(", ", $campos) . " WHERE correo = ?";
            $stmt = $bd->prepare($sql);
            $stmt->execute($params);
            
            $mensaje = "Perfil actualizado correctamente";
            $tipo_mensaje = "success";

            if ($correo_cambiado) {
                $_SESSION['user_email'] = $correo;

                $email = $correo;
            }
            $stmt = $bd->prepare($query);
            $stmt->execute([$email]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            if ($e->getMessage() !== "Correo duplicado") {
                $mensaje = "Error al actualizar el perfil: " . $e->getMessage();
                $tipo_mensaje = "error";
            }
        }
    }
}

// Manejar carga de foto desde el sidebar
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['subir_desde_sidebar']) && isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = 'img/perfiles/';
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    $max_size = 2 * 1024 * 1024;
    
    // Crear el directorio si no existe
    if (!is_dir($upload_dir)) {
        if (!mkdir($upload_dir, 0755, true)) {
            $mensaje = "Error al crear el directorio para las fotos de perfil";
            $tipo_mensaje = "error";
        }
    }
    
    if (empty($mensaje)) {
        $file_type = $_FILES['foto_perfil']['type'];
        $file_size = $_FILES['foto_perfil']['size'];
        
        if (!in_array($file_type, $allowed_types)) {
            $mensaje = "Tipo de archivo no permitido. Solo se permiten JPG, PNG y GIF";
            $tipo_mensaje = "error";
        } elseif ($file_size > $max_size) {
            $mensaje = "El archivo es demasiado grande. El tamaño máximo es 2MB";
            $tipo_mensaje = "error";
        } else {
            $file_extension = pathinfo($_FILES['foto_perfil']['name'], PATHINFO_EXTENSION);
            $new_filename = 'perfil_' . $usuario['documento_identidad'] . '_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['foto_perfil']['tmp_name'], $upload_path)) {
                $foto_perfil = 'img/perfiles/' . $new_filename;
                
                // Eliminar foto anterior si existe
                if (!empty($usuario['foto_perfil']) && $usuario['foto_perfil'] !== 'img/perfiles/default-avatar.png') {
                    $old_photo_path = $usuario['foto_perfil'];
                    if (file_exists($old_photo_path)) {
                        unlink($old_photo_path);
                    }
                }
                
                // Actualizar en la base de datos
                try {
                    $sql_update = "UPDATE usuario SET foto_perfil = ? WHERE correo = ?";
                    $stmt_update = $bd->prepare($sql_update);
                    $stmt_update->execute([$foto_perfil, $email]);
                    
                    // Actualizar el array de usuario
                    $usuario['foto_perfil'] = $foto_perfil;
                    $mensaje = "Foto de perfil actualizada correctamente";
                    $tipo_mensaje = "success";
                    
                    // Redirigir para evitar reenvío del formulario
                    header("Location: menu.php?seccion=" . urlencode($_POST['seccion']) . "&foto_actualizada=1");
                    exit();
                } catch (Exception $e) {
                    $mensaje = "Error al actualizar la foto en la base de datos: " . $e->getMessage();
                    $tipo_mensaje = "error";
                }
            } else {
                $mensaje = "Error al subir la imagen";
                $tipo_mensaje = "error";
            }
        }
    }
}

$seccion = isset($_GET['seccion']) ? $_GET['seccion'] : 'perfil';

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menú - Perfil de Usuario</title>
    <?php include 'dashboard/loader-assets.php'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/sidebar.css">
    <style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }
    body {
        font-family: 'Roboto', sans-serif;
        line-height: 1.6;
        color: #333;
        background: #f5f5f5;
    }
    .container {
        display: flex;
        min-height: 100vh;
    }
    .sidebar {
        width: 250px;
        background: #D4AF37;
        color: white;
        padding: 20px 0;
    }
    .photo-container {
        position: relative;
        width: 100%;
        text-align: center;
        padding: 20px 0 45px 0;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        min-height: 185px;
        cursor: pointer;
    }
    .photo-container:hover {
        opacity: 0.9;
    }
    .sidebar-profile-image {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid white;
        box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        position: relative;
        z-index: 1;
        display: block;
        margin: 0 auto;
        transition: opacity 0.3s ease, border-color 0.3s ease;
        will-change: opacity;
        backface-visibility: hidden;
        -webkit-backface-visibility: hidden;
        transform: translateZ(0);
    }
    .profile-emoji-placeholder {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        border: 3px solid white;
        box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        position: relative;
        z-index: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background-color: rgba(255, 255, 255, 0.1);
        margin: 0 auto;
        font-size: 75px;
        padding: 0;
        text-align: center;
        overflow: hidden;
        vertical-align: middle;
        transition: border-color 0.3s ease;
    }
    .profile-emoji-placeholder span {
        display: flex;
        align-items: center;
        justify-content: center;
        line-height: 1;
        transform: translateY(0);
        margin-left: 7px;
        width: 84%;
        height: 75%;
    }
    .photo-container:hover .sidebar-profile-image,
    .photo-container:hover .profile-emoji-placeholder {
        opacity: 0.7;
        transition: opacity 0.3s ease;
        border-color: #D4AF37 !important;
    }
    .photo-container::after {
        content: '\f030';
        font-family: 'Font Awesome 6 Free';
        font-weight: 900;
        position: absolute;
        top: 20px;
        left: 50%;
        margin-left: -60px;
        transform: translateZ(0);
        background: white;
        color: #D4AF37;
        width: 120px;
        height: 120px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 32px;
        z-index: 10;
        pointer-events: none;
        opacity: 0;
        transition: opacity 0.3s ease;
        will-change: opacity;
        backface-visibility: hidden;
        -webkit-backface-visibility: hidden;
    }
    .photo-container:hover::after {
        opacity: 1;
    }
    .photo-container::before {
        content: 'Click para cambiar foto';
        position: absolute;
        bottom: 5px;
        left: 50%;
        transform: translateX(-50%) translateZ(0);
        background: rgba(0, 0, 0, 0.8);
        color: white;
        padding: 5px 10px;
        border-radius: 4px;
        font-size: 11px;
        white-space: nowrap;
        opacity: 0;
        transition: opacity 0.3s ease;
        z-index: 11;
        pointer-events: none;
        will-change: opacity;
        backface-visibility: hidden;
        -webkit-backface-visibility: hidden;
    }
    .photo-container:hover::before {
        opacity: 1;
    }
    .photo-container input[type="file"] {
        display: none;
    }
    .sidebar-upload-form {
        display: none;
    }
    .sidebar-header {
        text-align: center;
        padding: 0 20px 20px 20px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        margin-top: 0;
    }
    .sidebar-header h2 {
        font-size: 1.5rem;
        margin-bottom: 5px;
    }
    .user-info {
        font-size: 0.9rem;
        margin-bottom: 20px;
    }
    .menu-items {
        list-style: none;
        padding: 0;
    }
    .menu-items li {
        padding: 15px 20px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        cursor: pointer;
        transition: all 0.3s;
    }
    .menu-items li:hover,
    .menu-items li.active {
        background: rgba(255, 255, 255, 0.1);
    }
    .menu-items li a {
        color: white;
        text-decoration: none;
        display: flex;
        align-items: center;
    }
    .menu-items li i {
        margin-right: 10px;
        width: 10px;
        text-align: center;
    }
    .content {
        flex: 1;
        padding: 30px;
        background: white;
    }
    .content-header {
        margin-bottom: 30px;
        border-bottom: 1px solid #eee;
        padding-bottom: 20px;
    }
    .content-header h2 {
        font-size: 1.8rem;
        color: black;
    }
    .profile-form {
        max-width: 800px;
    }
    .form-group {
        margin-bottom: 20px;
    }
    label {
        display: block;
        margin-bottom: 5px;
        font-weight: 600;
    }
    input[type="text"],
    input[type="email"],
    input[type="password"],
    input[type="tel"],
    input[type="date"],
    select {
        width: 100%;
        padding: 10px;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 1rem;
    }
    .btn {
        padding: 10px 20px;
        border: none;
        border-radius: 4px;
        font-size: 1rem;
        cursor: pointer;
        transition: background 0.3s;
    }
    .btn-primary {
        background: #D4AF37;
        color: white;
    }
    .btn-primary:hover {
        background: #D4AF37;
    }
    .btn-danger {
        background: #f44336;
        color: white;
    }
    .btn-danger:hover {
        background: #d32f2f;
    }
    .alert {
        padding: 15px;
        margin-bottom: 20px;
        border-radius: 4px;
    }
    .alert-success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }
    .alert-error {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }
    .form-row {
        display: flex;
        margin: 0 -10px;
    }
    .form-col {
        flex: 1;
        padding: 0 10px;
    }
    .config-card {
        background: #f9f9f9;
        border: 1px solid #eee;
        border-radius: 5px;
        padding: 20px;
        margin-bottom: 20px;
    }
    .config-card h3 {
        margin-bottom: 15px;
        color: #D4AF37;
    }
    .settings-option {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px 0;
        border-bottom: 1px solid #eee;
    }
    .settings-option:last-child {
        border-bottom: none;
    }
    .switch {
        position: relative;
        display: inline-block;
        width: 60px;
        height: 34px;
    }
    .switch input {
        opacity: 0;
        width: 0;
        height: 0;
    }
    .slider {
        position: absolute;
        cursor: pointer;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: #ccc;
        transition: .4s;
        border-radius: 34px;
    }
    .slider:before {
        position: absolute;
        content: "";
        height: 26px;
        width: 26px;
        left: 4px;
        bottom: 4px;
        background-color: white;
        transition: .4s;
        border-radius: 50%;
    }
    input:checked+.slider {
        background-color: #D4AF37;
    }
    input:checked+.slider:before {
        transform: translateX(26px);
    }
    .password-toggle {
        position: absolute !important;
        right: 10px !important;
        top: 72% !important;
        transform: translateY(-50%) !important;
        background: none !important;
        border: none !important;
        cursor: pointer !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        padding: 0 !important;
        z-index: 2 !important;
    }
    .password-toggle i {
        font-size: 16px !important;
        color: #666 !important;
    }
    .form-group {
        position: relative !important;
    }
    input[type="password"] {
        padding-right: 40px !important;
    }
    .password-container {
        position: relative;
        margin-bottom: 15px;
        width: 100%;
    }
    .password-input {
        width: 100%;
        padding: 10px;
        padding-right: 40px;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 1rem;
        -webkit-text-security: disc;
    }
    .password-input::selection {
        background-color: #b4d5fe;
        -webkit-text-security: disc;
    }
    .password-input::-moz-selection {
        background-color: #b4d5fe;
        -webkit-text-security: disc;
    }
    .toggle-password {
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        cursor: pointer;
        color: #666;
        padding: 5px;
        z-index: 1;
    }
    .toggle-password:hover {
        color: #333;
    }
    .toggle-password:focus {
        outline: none;
    }
    </style>
</head>

<body>
    <div class="container">
        <div class="sidebar">
            <div class="photo-container" onclick="document.getElementById('sidebar-foto-perfil-input').click();">
                <?php
                // Determinar qué foto mostrar
                $foto_perfil_path = isset($usuario['foto_perfil']) && !empty($usuario['foto_perfil']) 
                    ? $usuario['foto_perfil'] 
                    : null;
                
                $mostrar_imagen = false;
                if ($foto_perfil_path) {
                    // Si es una URL completa, usar directamente
                    if (strpos($foto_perfil_path, 'http://') !== 0 && strpos($foto_perfil_path, 'https://') !== 0) {
                        // Si es una ruta relativa, usar directamente sin ../
                        $foto_perfil_path = $foto_perfil_path;
                    }
                    $mostrar_imagen = true;
                }
                ?>
                <?php if ($mostrar_imagen): ?>
                <img id="sidebar-profile-image" class="sidebar-profile-image" src="<?php echo htmlspecialchars($foto_perfil_path); ?>" 
                     alt="Foto de perfil"
                     style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 3px solid white; box-shadow: 0 2px 8px rgba(0,0,0,0.2); position: relative; z-index: 1; display: block; margin: 0 auto;"
                     onerror="this.style.display='none'; const emoji = document.getElementById('profile-emoji-placeholder'); if(emoji) { emoji.style.display='inline-flex'; }">
                <div id="profile-emoji-placeholder" class="profile-emoji-placeholder" style="display: none;"><span>👤</span></div>
                <?php else: ?>
                <div id="profile-emoji-placeholder" class="profile-emoji-placeholder"><span>👤</span></div>
                <?php endif; ?>
                <form method="POST" enctype="multipart/form-data" class="sidebar-upload-form" id="sidebar-upload-form">
                    <input type="hidden" name="seccion" value="<?php echo htmlspecialchars($seccion); ?>">
                    <input type="hidden" name="subir_desde_sidebar" value="1">
                    <input type="file" id="sidebar-foto-perfil-input" name="foto_perfil" accept="image/jpeg,image/jpg,image/png,image/gif" onchange="handleSidebarPhotoUpload(this);">
                </form>
            </div>
            <div class="sidebar-header">
                <h2>Menú</h2>
                <div class="user-info">
                    <?php echo $usuario['nombres'] . ' ' . $usuario['apellidos']; ?>
                </div>
            </div>
            <ul class="menu-items">
                <li class="<?php echo $seccion === 'perfil' ? 'active' : ''; ?>">
                    <a href="menu.php?seccion=perfil"><i class="fas fa-user"></i> Perfil</a>
                </li>
                <li class="<?php echo $seccion === 'configuracion' ? 'active' : ''; ?>">
                    <a href="menu.php?seccion=configuracion"><i class="fas fa-cog"></i> Configuración</a>
                </li>
                <li class="<?php echo $seccion === 'trabajos' ? 'active' : ''; ?>">
                    <a href="menu.php?seccion=trabajos"><i class="fas fa-tasks"></i> Listado de Trabajos</a>
                </li>
                <li class="<?php echo $seccion === 'calendario' ? 'active' : ''; ?>">
                    <a href="menu.php?seccion=calendario"><i class="fas fa-calendar-alt"></i> Calendario de Juntas</a>
                </li>
                <li>
                    <a href="inicio.php"><i class="fas fa-home"></i> Volver al Inicio</a>
                </li>
                <li>
                    <a href="dashboard/cerrar.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
                </li>
            </ul>
        </div>

        <div class="content">
            <?php
            $archivo_seccion = 'seccione2/' . $seccion . '.php';
            if (file_exists($archivo_seccion)) {
                include $archivo_seccion;
            } else {
                include 'seccione2/perfil.php';
            }
            ?>
        </div>
    </div>

    <script>
    function handleSidebarPhotoUpload(input) {
        if (input.files && input.files[0]) {
            // Validar tipo de archivo
            const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            if (!allowedTypes.includes(input.files[0].type)) {
                alert('Tipo de archivo no permitido. Solo se permiten JPG, PNG y GIF');
                input.value = '';
                return;
            }
            
            // Validar tamaño (2MB)
            const maxSize = 2 * 1024 * 1024;
            if (input.files[0].size > maxSize) {
                alert('El archivo es demasiado grande. El tamaño máximo es 2MB');
                input.value = '';
                return;
            }
            
            // Mostrar vista previa inmediata en el sidebar
            const reader = new FileReader();
            reader.onload = function(e) {
                // Ocultar el emoji placeholder si existe
                const emojiPlaceholder = document.getElementById('profile-emoji-placeholder');
                if (emojiPlaceholder) {
                    emojiPlaceholder.style.display = 'none';
                }
                
                // Obtener o crear la imagen
                let sidebarImage = document.getElementById('sidebar-profile-image');
                if (!sidebarImage) {
                    // Crear la imagen si no existe (porque estaba mostrando el emoji)
                    sidebarImage = document.createElement('img');
                    sidebarImage.id = 'sidebar-profile-image';
                    sidebarImage.className = 'sidebar-profile-image';
                    sidebarImage.alt = 'Foto de perfil';
                    sidebarImage.onerror = function() {
                        if (emojiPlaceholder) {
                            emojiPlaceholder.style.display = 'inline-flex';
                        }
                        this.style.display = 'none';
                    };
                    // Insertar antes del emoji placeholder
                    if (emojiPlaceholder) {
                        emojiPlaceholder.parentNode.insertBefore(sidebarImage, emojiPlaceholder);
                    }
                }
                
                sidebarImage.src = e.target.result;
                sidebarImage.style.display = 'block';
            };
            reader.readAsDataURL(input.files[0]);
            
            // Enviar el formulario automáticamente para subir la imagen
            const form = document.getElementById('sidebar-upload-form');
            if (form) {
                form.submit();
            }
        }
    }
    
    function togglePassword(inputId, eyeId) {
        const input = document.getElementById(inputId);
        const eye = document.getElementById(eyeId);

        if (input.type === "password") {
            input.type = "text";
            input.style.webkitTextSecurity = "none";
            eye.className = "fas fa-eye-slash";
        } else {
            input.type = "password";
            input.style.webkitTextSecurity = "disc";
            eye.className = "fas fa-eye";
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.menu-items a').forEach(link => {
            link.addEventListener('click', function() {
                const loaderContainer = document.getElementById('loaderContainer');
                if (loaderContainer) {
                    loaderContainer.style.display = 'flex';
                }
            });
        });

        const profileForm = document.querySelector('.profile-form');

        if (profileForm) {
            profileForm.addEventListener('submit', function(e) {
                const nuevaClave = document.getElementById('nueva_clave').value;
                const confirmarClave = document.getElementById('confirmar_clave').value;

                if (nuevaClave !== confirmarClave && nuevaClave !== '') {
                    e.preventDefault();
                    alert('Las contraseñas no coinciden');
                }
            });
        }

        const passwordFields = document.querySelectorAll('input[type="password"]');
        passwordFields.forEach(field => {
            const fieldId = field.id;
            const showButton = document.createElement('button');
            showButton.type = 'button';
            showButton.className = 'password-toggle';
            showButton.innerHTML = '<i class="fas fa-eye"></i>';
            showButton.setAttribute('onclick', `togglePassword('${fieldId}', 'eye-${fieldId}')`);

            if (!field.parentNode.classList.contains('password-container')) {
                field.parentNode.appendChild(showButton);
            }
        });

        const darkModeToggle = document.getElementById('darkModeToggle');
        if (darkModeToggle) {
            darkModeToggle.addEventListener('change', function() {
                if (this.checked) {
                    document.body.style.background = '#333';
                    document.body.style.color = '#f5f5f5';
                    document.querySelector('.content').style.background = '#444';
                } else {
                    document.body.style.background = '#f5f5f5';
                    document.body.style.color = '#333';
                    document.querySelector('.content').style.background = 'white';
                }
            });
        }
    });
    </script>
</body>
</html>