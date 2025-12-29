<?php
session_start();
require_once('modelo/conexion.php');

if (!isset($_SESSION['user_email'])) {
    header("Location: dashboard/login.php");
    exit();
}

$email = $_SESSION['user_email'];

$query = "SELECT * FROM usuario WHERE correo = ? AND (id_rol = 1 OR id_rol = 2)";
$stmt = $bd->prepare($query);
$stmt->execute([$email]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$usuario) {
    header("Location: inicio.php");
    exit();
}

$mensaje = '';
$tipo_mensaje = '';

// Procesar actualización de perfil para trabajadores
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['actualizar_perfil']) && $usuario['id_rol'] == 2) {
    $nombres = trim($_POST['nombres']);
    $apellidos = trim($_POST['apellidos']);
    $tipo_documento = $_POST['tipo_documento'];
    $documento_identidad = trim($_POST['documento_identidad']);
    $correo = trim($_POST['correo']);
    $prefijo_movil = isset($_POST['prefijo_movil']) ? $_POST['prefijo_movil'] : '';
    $telefono_numero = trim($_POST['telefono']);
    $direccion_completa = trim($_POST['direccion_completa']);
    $fecha_nacimiento = $_POST['fecha_nacimiento'];
    
    // Limpiar prefijo del teléfono si está incluido
    $prefijos_posibles = ['0412', '0422', '0414', '0424', '0416', '0426', '0212'];
    $numero_limpio = $telefono_numero;
    foreach ($prefijos_posibles as $prefijo) {
        if (strpos($numero_limpio, $prefijo) === 0) {
            $numero_limpio = substr($numero_limpio, strlen($prefijo));
            break;
        }
    }
    $telefono = substr($numero_limpio, -7);
    
    // Manejar cambio de contraseña si se proporcionó
    $clave_actual = trim($_POST['contrasena_actual'] ?? '');
    $nueva_clave = trim($_POST['nueva_clave'] ?? '');
    $confirmar_clave = trim($_POST['confirmar_clave'] ?? '');
    
    try {
        // Verificar contraseña actual si se quiere cambiar la contraseña
        if (!empty($clave_actual) || !empty($nueva_clave) || !empty($confirmar_clave)) {
            if (empty($clave_actual) || empty($nueva_clave) || empty($confirmar_clave)) {
                $mensaje = "Para cambiar la contraseña, debe completar todos los campos de contraseña.";
                $tipo_mensaje = "error";
            } else {
                // Verificar contraseña actual
                $query_clave = "SELECT clave FROM usuario WHERE correo = ?";
                $stmt_clave = $bd->prepare($query_clave);
                $stmt_clave->execute([$usuario['correo']]);
                $usuario_clave = $stmt_clave->fetch(PDO::FETCH_ASSOC);
                
                if (!password_verify($clave_actual, $usuario_clave['clave'])) {
                    $mensaje = "La contraseña actual es incorrecta.";
                    $tipo_mensaje = "error";
                } elseif ($nueva_clave !== $confirmar_clave) {
                    $mensaje = "Las nuevas contraseñas no coinciden.";
                    $tipo_mensaje = "error";
                } else {
                    // Actualizar con nueva contraseña
                    $clave_hash = password_hash($nueva_clave, PASSWORD_DEFAULT);
                    $query_update = "UPDATE usuario SET nombres = ?, apellidos = ?, tipo_documento = ?, documento_identidad = ?, correo = ?, telefono = ?, prefijo_movil = ?, direccion_completa = ?, fecha_nacimiento = ?, clave = ? WHERE correo = ? AND id_rol = 2";
                    $stmt_update = $bd->prepare($query_update);
                    $result = $stmt_update->execute([$nombres, $apellidos, $tipo_documento, $documento_identidad, $correo, $telefono, $prefijo_movil ?: null, $direccion_completa, $fecha_nacimiento, $clave_hash, $usuario['correo']]);
                    
                    if ($result) {
                        // Actualizar variable $usuario
                        $query = "SELECT * FROM usuario WHERE correo = ? AND id_rol = 2";
                        $stmt = $bd->prepare($query);
                        $stmt->execute([$correo]);
                        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
                        $_SESSION['user_email'] = $correo;
                        $mensaje = "Perfil actualizado exitosamente.";
                        $tipo_mensaje = "success";
                    } else {
                        $mensaje = "Error al actualizar el perfil.";
                        $tipo_mensaje = "error";
                    }
                }
            }
        } else {
            // Actualizar sin cambiar contraseña
            $query_update = "UPDATE usuario SET nombres = ?, apellidos = ?, tipo_documento = ?, documento_identidad = ?, correo = ?, telefono = ?, prefijo_movil = ?, direccion_completa = ?, fecha_nacimiento = ? WHERE correo = ? AND id_rol = 2";
            $stmt_update = $bd->prepare($query_update);
            $result = $stmt_update->execute([$nombres, $apellidos, $tipo_documento, $documento_identidad, $correo, $telefono, $prefijo_movil ?: null, $direccion_completa, $fecha_nacimiento, $usuario['correo']]);
            
            if ($result) {
                // Actualizar variable $usuario
                $query = "SELECT * FROM usuario WHERE correo = ? AND id_rol = 2";
                $stmt = $bd->prepare($query);
                $stmt->execute([$correo]);
                $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
                $_SESSION['user_email'] = $correo;
                $mensaje = "Perfil actualizado exitosamente.";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al actualizar el perfil.";
                $tipo_mensaje = "error";
            }
        }
    } catch (PDOException $e) {
        $mensaje = "Error al actualizar el perfil: " . $e->getMessage();
        $tipo_mensaje = "error";
    }
}

// Manejar subida de foto de perfil (solo para trabajadores - id_rol == 2)
// Funciona tanto desde el sidebar como desde la sección de perfil
if ($_SERVER["REQUEST_METHOD"] == "POST" && $usuario['id_rol'] == 2) {
    // Verificar si viene desde el sidebar o desde el perfil
    $subir_desde_sidebar = (isset($_POST['subir_desde_sidebar']) || (isset($_FILES['foto_perfil']) && !isset($_POST['subir_foto_perfil'])));
    $subir_desde_perfil = isset($_POST['subir_foto_perfil']) && isset($_FILES['foto_perfil']);
    
    if (($subir_desde_sidebar || $subir_desde_perfil) && isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'img/perfiles/';
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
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
                        $update_query = "UPDATE usuario SET foto_perfil = ? WHERE correo = ?";
                        $update_stmt = $bd->prepare($update_query);
                        $update_stmt->execute([$foto_perfil, $email]);
                        
                        // Recargar los datos del usuario desde la base de datos
                        $query_reload = "SELECT * FROM usuario WHERE correo = ? AND (id_rol = 1 OR id_rol = 2)";
                        $stmt_reload = $bd->prepare($query_reload);
                        $stmt_reload->execute([$email]);
                        $usuario = $stmt_reload->fetch(PDO::FETCH_ASSOC);
                        
                        $mensaje = "Foto de perfil actualizada correctamente";
                        $tipo_mensaje = "success";
                    } catch (PDOException $e) {
                        $mensaje = "Error al guardar la foto en la base de datos";
                        $tipo_mensaje = "error";
                        error_log('Error al actualizar foto_perfil: ' . $e->getMessage());
                    }
                } else {
                    $mensaje = "Error al subir la imagen";
                    $tipo_mensaje = "error";
                }
            }
        }
    } else {
        $mensaje = "No se seleccionó ninguna imagen o hubo un error al subirla";
        $tipo_mensaje = "error";
    }
}

$seccion = isset($_GET['seccion']) ? $_GET['seccion'] : 'adminProfile';

$tasa_dolar = 66.55;
$tasa_euro = 72.39;
$fecha_dolar = date('Y-m-d');
$fecha_euro = date('Y-m-d');

$query_tasas = "SELECT * FROM tasa WHERE id_tasa IN ('BCVdolar1', 'BCVeuro1')";
$stmt_tasas = $bd->prepare($query_tasas);
$stmt_tasas->execute();
$tasas = $stmt_tasas->fetchAll(PDO::FETCH_ASSOC);

foreach ($tasas as $tasa) {
    if ($tasa['id_tasa'] === 'BCVdolar1') {
        $tasa_dolar = $tasa['BCV'];
        $fecha_dolar = $tasa['fecha'];
    } elseif ($tasa['id_tasa'] === 'BCVeuro1') {
        $tasa_euro = $tasa['BCV'];
        $fecha_euro = $tasa['fecha'];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de <?php echo $usuario['id_rol'] == 1 ? 'Administración' : 'Trabajador'; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/base.css">
    <link rel="stylesheet" href="css/sidebar.css">
    <link rel="stylesheet" href="css/tasas.css">
    <link rel="stylesheet" href="css/servicios.css">
    <link rel="stylesheet" href="css/clientes.css">
    <link rel="stylesheet" href="css/trabajadores.css">
    <link rel="stylesheet" href="css/facturas.css">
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
            margin-left: 250px;
            padding: 20px;
            min-height: 100vh;
            background: #f4f6f9;
        }
        .content {
            flex: 1;
            padding: 30px;
            background: white;
        }
        .card {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 20px;
            margin-bottom: 20px;
        }
        .btn {
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            border: none;
            transition: opacity 0.3s;
        }
        .btn:hover { opacity: 0.9; }
        .btn-primary { background: #ecddab; color: #333; }
        .btn-danger { background: #f44336; color: white; }
        .btn-info { background: #2196F3; color: white; }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .alert-warning {
            background-color: #fff3e0;
            color: #ff9800;
            border: 1px solid #ffe0b2;
        }
        .alert-success {
            background-color: rgba(236, 221, 171, 0.2);
            color: #ecddab;
            border: 1px solid #ecddab;
        }
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .sidebar {
            width: 250px;
            background-color: #2c3e50;
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
            transform: translateZ(0);
        }
        .admin-image-container {
            position: relative;
            overflow: visible;
        }
        .admin-image-container.clickable {
            cursor: pointer;
        }
        .sidebar-profile-image {
            transition: opacity 0.3s ease;
            will-change: opacity;
            backface-visibility: hidden;
            -webkit-backface-visibility: hidden;
            transform: translateZ(0);
        }
        .profile-emoji-placeholder {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 3px solid #ecddab;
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
        }
        .profile-emoji-placeholder span {
            display: flex;
            align-items: center;
            justify-content: center;
            line-height: 1;
            transform: translateY(0);
            width: 84%;
            height: 75%;
        }
        .admin-image-container.clickable:hover .sidebar-profile-image,
        .admin-image-container.clickable:hover .profile-emoji-placeholder {
            opacity: 0.7;
            transition: opacity 0.3s ease;
        }
        .admin-image-container.clickable::after {
            content: '\f030';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            top: 20px;
            left: 50%;
            margin-left: -60px;
            transform: translateZ(0);
            background: rgba(236, 221, 171, 0.9);
            color: white;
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
        .admin-image-container.clickable:hover::after {
            opacity: 1;
        }
        .admin-image-container.clickable::before {
            content: 'Click para cambiar foto';
            position: absolute;
            bottom: -30px;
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
        .admin-image-container.clickable:hover::before {
            opacity: 1;
        }
        .admin-image-container input[type="file"] {
            display: none;
        }
        .sidebar-upload-form {
            display: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="sidebar">
            <div class="admin-image-container <?php echo $usuario['id_rol'] == 2 ? 'clickable' : ''; ?>" 
                 style="text-align: center; padding: 20px 0 45px 0; border-bottom: 1px solid rgba(255,255,255,0.1); min-height: 185px; position: relative;"
                 <?php if ($usuario['id_rol'] == 2): ?>onclick="document.getElementById('sidebar-foto-perfil-input').click();"<?php endif; ?>>
                <?php
                // Determinar qué foto mostrar según el rol
                if ($usuario['id_rol'] == 1) {
                    // Administrador: foto fija
                    $foto_src = "https://i.imgur.com/ytyGQmd.jpg";
                    $foto_alt = "Administrador";
                    $mostrar_imagen = true;
                } else {
                    // Trabajador: su foto de perfil o emoji si no tiene
                    if (!empty($usuario['foto_perfil'])) {
                        $foto_src = $usuario['foto_perfil'];
                        // Si es una URL completa, usar directamente
                        if (strpos($usuario['foto_perfil'], 'http://') !== 0 && strpos($usuario['foto_perfil'], 'https://') !== 0) {
                            // Si es una ruta relativa, usar directamente sin ../
                            $foto_src = $usuario['foto_perfil'];
                        }
                        $mostrar_imagen = true;
                    } else {
                        $mostrar_imagen = false;
                    }
                    $foto_alt = "Trabajador";
                }
                ?>
                <?php if ($mostrar_imagen): ?>
                <img id="sidebar-profile-image" class="sidebar-profile-image" src="<?php echo htmlspecialchars($foto_src); ?>" 
                     alt="<?php echo htmlspecialchars($foto_alt); ?>" 
                     style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 3px solid #ecddab; box-shadow: 0 2px 8px rgba(0,0,0,0.2); position: relative; z-index: 1; display: block; margin: 0 auto;"
                     onerror="this.style.display='none'; const emoji = document.getElementById('profile-emoji-placeholder'); if(emoji) { emoji.style.display='inline-flex'; emoji.querySelector('span').style.display='block'; }">
                <?php endif; ?>
                <div id="profile-emoji-placeholder" class="profile-emoji-placeholder" <?php echo $mostrar_imagen ? 'style="display: none;"' : ''; ?>><span>👤</span></div>
                <?php if ($usuario['id_rol'] == 2): ?>
                <form method="POST" enctype="multipart/form-data" class="sidebar-upload-form" id="sidebar-upload-form">
                    <input type="hidden" name="seccion" value="<?php echo htmlspecialchars($seccion); ?>">
                    <input type="hidden" name="subir_desde_sidebar" value="1">
                    <input type="file" id="sidebar-foto-perfil-input" name="foto_perfil" accept="image/jpeg,image/jpg,image/png,image/gif" onchange="handleSidebarPhotoUpload(this);">
                </form>
                <?php endif; ?>
            </div>
            <div class="sidebar-header">
                <h2>Panel de <?php echo $usuario['id_rol'] == 1 ? 'Administración' : 'Trabajador'; ?></h2>
                <div class="admin-info">
                    <?php echo $usuario['nombres'] . ' ' . $usuario['apellidos']; ?>
                </div>
            </div>
            <ul class="menu-items">
                <li class="<?php echo $seccion === 'adminProfile' ? 'active' : ''; ?>">
                    <a href="?seccion=adminProfile">
                        <i class="fas fa-user"></i> Perfil
                    </a>
                </li>
                <li class="<?php echo $seccion === 'TasaBCV' ? 'active' : ''; ?>">
                    <a href="?seccion=TasaBCV">
                        <i class="fas fa-dollar-sign"></i> Tasa BCV
                    </a>
                </li>
                <li class="<?php echo $seccion === 'administrarFacturas' ? 'active' : ''; ?>">
                    <a href="?seccion=administrarFacturas">
                        <i class="fas fa-file-archive"></i> Gestión de Archivo
                    </a>
                </li>
                <li class="<?php echo $seccion === 'reporteFacturas' ? 'active' : ''; ?>">
                    <a href="?seccion=reporteFacturas">
                        <i class="fas fa-chart-bar"></i> Administración de Trabajos
                    </a>
                </li>
                <?php if ($usuario['id_rol'] != 2): ?>
                <li class="<?php echo $seccion === 'EACServices' ? 'active' : ''; ?>">
                    <a href="?seccion=EACServices"><i class="fas fa-briefcase"></i> EACServices</a>
                </li>
                <li class="<?php echo $seccion === 'clientes' ? 'active' : ''; ?>">
                    <a href="?seccion=clientes"><i class="fas fa-users"></i> Clientes</a>
                </li>
                <?php endif; ?>
                <li class="<?php echo ($seccion === 'trabajadores' || ($seccion === 'trabajadores' && $usuario['id_rol'] == 2)) ? 'active' : ''; ?>">
                    <a href="?seccion=trabajadores">
                        <i class="fas fa-user-tie"></i> <?php echo $usuario['id_rol'] == 2 ? 'Perfil' : 'Trabajadores'; ?>
                    </a>
                </li>
                <?php if ($usuario['id_rol'] == 2): ?>
                <li class="<?php echo $seccion === 'configuracion' ? 'active' : ''; ?>">
                    <a href="?seccion=configuracion">
                        <i class="fas fa-cog"></i> Configuración
                    </a>
                </li>
                <?php endif; ?>
                <li>
                    <a href="dashboard/cerrar.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
                </li>
                <?php if ($usuario['id_rol'] == 2): ?>
                <li>
                    <a href="inicio.php"><i class="fas fa-home"></i> Volver al Inicio</a>
                </li>
                <?php endif; ?>
            </ul>
        </div>

        <div class="content">
            <?php if (!empty($mensaje)): ?>
                <div class="alert alert-<?php echo $tipo_mensaje; ?>">
                    <i class="fas fa-<?php echo $tipo_mensaje === 'success' ? 'check-circle' : ($tipo_mensaje === 'error' ? 'exclamation-circle' : 'exclamation-triangle'); ?>"></i>
                    <?php echo htmlspecialchars($mensaje); ?>
                </div>
            <?php endif; ?>

            <?php
            switch ($seccion) {
                case 'TasaBCV':
                    include('secciones/TasaBCV.php');
                    break;
                case 'nuevaFactura':
                    include('secciones/nuevaFactura.php');
                    break;
                case 'administrarFacturas':
                    include('secciones/administrarFacturas.php');
                    break;
                case 'reporteFacturas':
                    include('secciones/reporteFacturas.php');
                    break;
                case 'EACServices':
                    include('secciones/EACServices.php');
                    break;
                case 'clientes':
                    include('secciones/clientes.php');
                    break;
                case 'trabajadores':
                    if ($usuario['id_rol'] == 2) {
                        // Para trabajadores, mostrar perfil.php
                        include('seccione2/perfil.php');
                    } else {
                        // Para administradores, mostrar trabajadores.php
                        include('secciones/trabajadores.php');
                    }
                    break;
                case 'configuracion':
                    if ($usuario['id_rol'] == 2) {
                        // Para trabajadores, mostrar configuracion.php
                        include('seccione2/configuracion.php');
                    } else {
                        // Si un admin intenta acceder a 'configuracion', redirigir al perfil
                        include('secciones/trabajadores.php');
                    }
                    break;
                case 'adminProfile':
                    ?>
                    <div class="content-header">
                        <h2><i class="fas fa-user-shield"></i> Perfil de <?php echo $usuario['id_rol'] == 1 ? 'Administrador' : 'Trabajador'; ?></h2>
                        <p>Información del <?php echo $usuario['id_rol'] == 1 ? 'Administrador' : 'Trabajador'; ?></p>
                    </div>

                    <style>
                        .admin-profile {
                            margin: 20px;
                            padding: 20px;
                        }
                        .profile-card {
                            background: white;
                            border-radius: 8px;
                            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                            padding: 20px;
                            max-width: 800px;
                            margin: 0 auto;
                            border: 1px solid #ddd;
                        }
                        .profile-header {
                            border-bottom: 2px solid #ecddab;
                            margin-bottom: 20px;
                            padding-bottom: 10px;
                        }
                        .profile-header h3 {
                            color: #2c3e50;
                            margin: 0;
                            font-size: 1.5em;
                        }
                        .profile-body {
                            display: grid;
                            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
                            gap: 15px;
                        }
                        .profile-body p {
                            margin: 10px 0;
                            color: #666;
                            padding: 5px 0;
                        }
                        .profile-body strong {
                            color: #2c3e50;
                            margin-right: 10px;
                        }
                    </style>

                    <div class="admin-profile">
                        <div class="profile-card">
                            <div class="profile-header">
                                <h3>Datos Personales</h3>
                            </div>
                            <div class="profile-body">
                                <p><strong>Nombres:</strong> <?php echo htmlspecialchars($usuario['nombres']); ?></p>
                                <p><strong>Apellidos:</strong> <?php echo htmlspecialchars($usuario['apellidos']); ?></p>
                                <p><strong>Correo:</strong> <?php echo htmlspecialchars($usuario['correo']); ?></p>
                                <p><strong>Teléfono:</strong> <?php echo htmlspecialchars((!empty($usuario['prefijo_movil']) ? $usuario['prefijo_movil'] . ' ' : '') . $usuario['telefono']); ?></p>
                                <p><strong>Dirección:</strong> <?php echo htmlspecialchars($usuario['direccion_completa']); ?></p>
                                <p><strong>Documento:</strong> <?php echo htmlspecialchars($usuario['tipo_documento'] . ': ' . $usuario['documento_identidad']); ?></p>
                            </div>
                        </div>
                    </div>
                <?php
                break;
                default:
                include('secciones/TasaBCV.php');
            }
            ?>
        </div>
    </div>
    <script>
        function handleSidebarPhotoUpload(input) {
            if (input.files && input.files[0]) {
                // Validar tamaño (2MB máximo)
                const maxSize = 2 * 1024 * 1024; // 2MB
                if (input.files[0].size > maxSize) {
                    alert('El archivo es demasiado grande. El tamaño máximo es 2MB');
                    input.value = '';
                    return;
                }
                
                // Validar tipo de archivo
                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                if (!allowedTypes.includes(input.files[0].type)) {
                    alert('Tipo de archivo no permitido. Solo se permiten JPG, PNG y GIF');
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
                        sidebarImage.style.cssText = 'width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 3px solid #ecddab; box-shadow: 0 2px 8px rgba(0,0,0,0.2); position: relative; z-index: 1; display: block; margin: 0 auto;';
                        sidebarImage.alt = 'Trabajador';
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
                    // Enviar el formulario
                    form.submit();
                }
            }
        }
    </script>
</body>
</html>
