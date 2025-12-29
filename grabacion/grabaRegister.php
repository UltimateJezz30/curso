<?php

require_once('../modelo/conexion.php');
require_once('../includes/recaptcha_config.php');
require_once('../includes/resend_config.php');

// Función para verificar duplicados
function checkDuplicateValue($field, $value, $bd) {
    $query = "SELECT COUNT(*) as count FROM usuario WHERE $field = ?";
    $stmt = $bd->prepare($query);
    $stmt->execute([$value]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['count'] > 0;
}

$documento_identidad = isset($_POST['documento_identidad']) ? $_POST['documento_identidad'] : null;
$tipo_documento = !empty($_POST['tipo_documento']) ? $_POST['tipo_documento'] : null;
$nombres = !empty($_POST['nombres']) ? ucfirst($_POST['nombres']) : null;
$apellidos = !empty($_POST['apellidos']) ? $_POST['apellidos'] : null;
$correo = isset($_POST['correo']) ? $_POST['correo'] : null;
$direccion_completa = isset($_POST['direccion_completa']) ? $_POST['direccion_completa'] : null;
$fecha_nacimiento = !empty($_POST['fecha_nacimiento']) ? $_POST['fecha_nacimiento'] : null;
$prefijo_movil = !empty($_POST['prefijo_movil']) ? trim($_POST['prefijo_movil']) : '';
$telefono_numero = !empty($_POST['telefono']) ? trim($_POST['telefono']) : null;

// Remover cualquier prefijo existente del número
if ($telefono_numero) {
    $prefijos_posibles = ['0412', '0422', '0414', '0424', '0416', '0426', '0212'];
    $numero_limpio = $telefono_numero;
    foreach ($prefijos_posibles as $prefijo) {
        if (strpos($numero_limpio, $prefijo) === 0) {
            $numero_limpio = substr($numero_limpio, strlen($prefijo));
            break;
        }
    }
    // Guardar solo los últimos 7 dígitos (sin el prefijo)
    $telefono = substr($numero_limpio, -7);
} else {
    $telefono = null;
}
$clave = !empty($_POST['clave']) ? $_POST['clave'] : null; // No hashear la clave todavía
$red_social = !empty($_POST['source']) ? $_POST['source'] : null; // Capturar el valor del select source
$id_rol = 3; 
$estatus = 'activo';

// Procesar imagen de perfil
$foto_perfil = null;
if (isset($_FILES['fotoPerfil']) && $_FILES['fotoPerfil']['error'] === UPLOAD_ERR_OK) {
    $fileTmpPath = $_FILES['fotoPerfil']['tmp_name'];
    $fileName = $_FILES['fotoPerfil']['name'];
    $fileSize = $_FILES['fotoPerfil']['size'];
    $fileType = $_FILES['fotoPerfil']['type'];
    $fileNameCmps = explode(".", $fileName);
    $fileExtension = strtolower(end($fileNameCmps));

    $allowedfileExtensions = array('jpg', 'gif', 'png', 'jpeg', 'webp');
    if (in_array($fileExtension, $allowedfileExtensions)) {
        $uploadFileDir = '../img/perfiles/';
        if (!is_dir($uploadFileDir)) {
            mkdir($uploadFileDir, 0755, true);
        }
        $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
        $dest_path = $uploadFileDir . $newFileName;

        if(move_uploaded_file($fileTmpPath, $dest_path)) {
            $foto_perfil = 'img/perfiles/' . $newFileName;
        } else {
            $error_messages[] = "Hubo un error al mover el archivo al directorio de carga.";
        }
    } else {
        $error_messages[] = "Tipo de archivo no permitido. Solo se aceptan: " . implode(',', $allowedfileExtensions);
    }
}

// Array para almacenar mensajes de error
$error_messages = [];

// Verificar Turnstile si está habilitado
if (defined('TURNSTILE_ENABLED') && TURNSTILE_ENABLED) {
    $turnstile_token = $_POST['cf-turnstile-response'] ?? '';
    
    if (empty($turnstile_token)) {
        $error_messages[] = "Por favor, completa la verificación de seguridad.";
    } else {
        $turnstile_response = verifyRecaptcha($turnstile_token, TURNSTILE_SECRET_KEY);
        
        if (!$turnstile_response || !isset($turnstile_response['success']) || !$turnstile_response['success']) {
            $error_messages[] = "Error en la verificación de seguridad. Por favor, inténtalo de nuevo.";
        }
    }
}

// Verificar duplicados
if (checkDuplicateValue('documento_identidad', $documento_identidad, $bd)) {
    $error_messages[] = "Este documento de identidad ya está registrado.";
}

if (checkDuplicateValue('correo', $correo, $bd)) {
    $error_messages[] = "Este correo electrónico ya está registrado.";
}

if (checkDuplicateValue('telefono', $telefono, $bd)) {
    $error_messages[] = "Este número de teléfono ya está registrado.";
}

// Si hay errores, retornar JSON con los mensajes de error
if (!empty($error_messages)) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => implode("\\n", $error_messages)
    ]);
    exit;
}

// Si no hay errores, proceder con el registro
$bd->beginTransaction();

try {
    // Ahora sí hasheamos la contraseña
    $clave_hash = password_hash($clave, PASSWORD_DEFAULT);
    
    // Generar token de verificación
    $verification_token = generarTokenVerificacion();
    $verification_expires = date('Y-m-d H:i:s', strtotime('+24 hours')); // Token válido por 24 horas
    $email_verified = 0; // No verificado inicialmente
    
    // Verificar si la tabla tiene los campos de verificación
    $checkColumns = $bd->query("SHOW COLUMNS FROM usuario LIKE 'verification_token'");
    $hasVerificationFields = $checkColumns->rowCount() > 0;
    
    if ($hasVerificationFields) {
        // Insertar con campos de verificación
        $stmtUsuario = $bd->prepare('INSERT INTO usuario (documento_identidad, tipo_documento, nombres, apellidos, correo, direccion_completa, telefono, prefijo_movil, clave, id_rol, estatus, fecha_nacimiento, verification_token, verification_expires, email_verified, red_social, foto_perfil) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmtUsuario->execute([$documento_identidad, $tipo_documento, $nombres, $apellidos, $correo, $direccion_completa, $telefono, $prefijo_movil ?: null, $clave_hash, $id_rol, $estatus, $fecha_nacimiento, $verification_token, $verification_expires, $email_verified, $red_social, $foto_perfil]);
    } else {
        // Insertar sin campos de verificación (compatibilidad hacia atrás)
        $stmtUsuario = $bd->prepare('INSERT INTO usuario (documento_identidad, tipo_documento, nombres, apellidos, correo, direccion_completa, telefono, prefijo_movil, clave, id_rol, estatus, fecha_nacimiento, red_social, foto_perfil) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmtUsuario->execute([$documento_identidad, $tipo_documento, $nombres, $apellidos, $correo, $direccion_completa, $telefono, $prefijo_movil ?: null, $clave_hash, $id_rol, $estatus, $fecha_nacimiento, $red_social, $foto_perfil]);
    }

    // Enviar correo de verificación si Resend está configurado
    if ($hasVerificationFields && defined('RESEND_ENABLED') && RESEND_ENABLED) {
        $base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'];
        $verification_link = $base_url . dirname(dirname($_SERVER['PHP_SELF'])) . '/dashboard/login.php?verify=' . urlencode($verification_token);
        
        $nombre_completo = trim($nombres . ' ' . $apellidos);
        $asunto = 'Verifica tu correo electrónico - EAC Construcciones';
        
        $htmlBody = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background-color: #D4AF37; color: white; padding: 20px; text-align: center; border-radius: 5px 5px 0 0; }
                .content { background-color: #f9f9f9; padding: 30px; border-radius: 0 0 5px 5px; }
                .button { display: inline-block; padding: 12px 30px; background-color: #D4AF37; color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
                .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>EAC Construcciones</h1>
                </div>
                <div class="content">
                    <h2>¡Bienvenido, ' . htmlspecialchars($nombre_completo) . '!</h2>
                    <p>Gracias por registrarte en EAC Construcciones. Para completar tu registro, por favor verifica tu correo electrónico haciendo clic en el siguiente enlace:</p>
                    <p style="text-align: center;">
                        <a href="' . htmlspecialchars($verification_link) . '" class="button" target="_blank">Verificar Correo Electrónico</a>
                    </p>
                    <p>O copia y pega este enlace en tu navegador:</p>
                    <p style="word-break: break-all; color: #666; font-size: 12px;">' . htmlspecialchars($verification_link) . '</p>
                    <p><strong>Este enlace expirará en 24 horas.</strong></p>
                    <p>Si no creaste esta cuenta, puedes ignorar este correo.</p>
                </div>
                <div class="footer">
                    <p>© 2014-2025 EAC Construcciones. Valencia - Carabobo, Venezuela.</p>
                </div>
            </div>
        </body>
        </html>';
        
        $email_sent = enviarCorreoResend($correo, $asunto, $htmlBody);
        
        if ($email_sent && isset($email_sent['id'])) {
            // Correo enviado exitosamente
            $bd->commit();
            
            // Retornar JSON para que el frontend muestre el mensaje
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Te hemos enviado un correo de verificación a ' . htmlspecialchars($correo) . '. Por favor, revisa tu bandeja de entrada y haz clic en el enlace de confirmación para verificar tu correo electrónico.',
                'email' => $correo
            ]);
            exit;
        } else {
            // Error al enviar correo, pero el usuario ya está registrado
            $bd->commit();
            
            // Retornar JSON indicando que el registro fue exitoso pero el correo no se pudo enviar
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Registro exitoso. Sin embargo, no pudimos enviar el correo de verificación. Por favor, contacta al administrador.',
                'email' => $correo,
                'email_sent' => false
            ]);
            exit;
        }
    } else {
        // Si Resend no está configurado o no hay campos de verificación, registro normal
        $bd->commit();
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Cliente registrado con éxito',
            'email' => $correo
        ]);
        exit;
    }

} catch (PDOException $e) {
    $bd->rollBack();
    // Mensaje de error más amigable para el usuario
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Error al registrar el usuario. Por favor, inténtelo de nuevo.'
    ]);
    exit;
}
?>