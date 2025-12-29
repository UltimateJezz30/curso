<?php
session_start();
require_once '../modelo/conexion.php';
require_once 'oauth_config.php';

// Función para obtener datos del usuario desde Yahoo API
function getUserDataFromYahoo($accessToken) {
    $url = YAHOO_USER_INFO_URL;
    $headers = [
        'Authorization: Bearer ' . $accessToken,
        'Content-Type: application/json'
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        return json_decode($response, true);
    }
    return false;
}

// Función para registrar usuario Yahoo en la base de datos
function registrarUsuarioYahoo($userData, $bd) {
    try {
        // Verificar si el usuario ya existe (verificación doble para mayor seguridad)
        $query = "SELECT correo, nombres, apellidos FROM usuario WHERE correo = ? LIMIT 1";
        $stmt = $bd->prepare($query);
        $stmt->execute([$userData['email']]);
        $existingUser = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existingUser) {
            // El usuario ya existe, no permitir registro duplicado
            return [
                'success' => false, 
                'message' => 'Este correo electrónico ya está registrado. Por favor, inicia sesión en lugar de registrarte.',
                'existing_user' => true
            ];
        }
        
        // Preparar datos para inserción
        $nombres = $userData['given_name'] ?? $userData['name'] ?? '';
        $apellidos = $userData['family_name'] ?? '';
        $correo = $userData['email'] ?? '';
        $telefono = ''; // Yahoo no proporciona teléfono por defecto
        $direccion = ''; // Yahoo no proporciona dirección por defecto
        // Yahoo no proporciona fecha de nacimiento por defecto, usar fecha por defecto
        $fecha_nacimiento = '1900-01-01'; // Fecha por defecto que indica que debe completarse
        
        // Generar documento_identidad temporal único basado en el correo y timestamp
        // El usuario deberá actualizar esto en su perfil
        // Verificar que no exista ya en la base de datos
        do {
            $documento_temporal = 'YAHOO-' . substr(md5($correo . time() . rand()), 0, 15);
            $checkQuery = "SELECT COUNT(*) as count FROM usuario WHERE documento_identidad = ?";
            $checkStmt = $bd->prepare($checkQuery);
            $checkStmt->execute([$documento_temporal]);
            $checkResult = $checkStmt->fetch(PDO::FETCH_ASSOC);
        } while ($checkResult['count'] > 0);
        
        $tipo_documento = 'V'; // Temporal, el usuario deberá actualizarlo
        
        // Generar contraseña temporal (el usuario deberá cambiarla)
        $clave_temporal = bin2hex(random_bytes(8));
        
        // Insertar usuario
        $query = "INSERT INTO usuario (
            documento_identidad, tipo_documento, nombres, apellidos, correo, clave, telefono, 
            fecha_nacimiento, direccion_completa,
            estatus, id_rol, fecha_registro
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $bd->prepare($query);
        $result = $stmt->execute([
            $documento_temporal,
            $tipo_documento,
            $nombres,
            $apellidos,
            $correo,
            password_hash($clave_temporal, PASSWORD_DEFAULT),
            $telefono,
            $fecha_nacimiento,
            $direccion,
            'Activo',
            3
        ]);
        
        if ($result) {
            // Crear sesión para el usuario
            $_SESSION['user_email'] = $correo;
            $_SESSION['user_name'] = $nombres . ' ' . $apellidos;
            
            return [
                'success' => true, 
                'message' => 'Usuario registrado exitosamente',
                'clave_temporal' => $clave_temporal
            ];
        } else {
            return ['success' => false, 'message' => 'Error al registrar usuario'];
        }
        
    } catch (PDOException $e) {
        // Verificar si es un error de duplicado (código 23000 para violación de restricción única)
        if ($e->getCode() == 23000 || strpos($e->getMessage(), 'Duplicate entry') !== false || 
            strpos($e->getMessage(), 'correo') !== false) {
            return [
                'success' => false, 
                'message' => 'Este correo electrónico ya está registrado. Por favor, inicia sesión en lugar de registrarte.',
                'existing_user' => true
            ];
        }
        return ['success' => false, 'message' => 'Error de base de datos: ' . $e->getMessage()];
    }
}

// Procesar la respuesta de OAuth
if (isset($_GET['code'])) {
    $code = $_GET['code'];
    $state = isset($_GET['state']) ? $_GET['state'] : '';
    
    // Configuración de OAuth desde archivo de configuración
    $client_id = YAHOO_CLIENT_ID;
    $client_secret = YAHOO_CLIENT_SECRET;
    $redirect_uri = YAHOO_REDIRECT_URI;
    
    // Intercambiar código por token de acceso
    // Yahoo requiere Basic Authentication con client_id:client_secret
    $token_url = YAHOO_TOKEN_URL;
    $token_data = [
        'code' => $code,
        'redirect_uri' => $redirect_uri,
        'grant_type' => 'authorization_code'
    ];
    
    // Crear Basic Auth header
    $basic_auth = base64_encode($client_id . ':' . $client_secret);
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $token_url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($token_data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/x-www-form-urlencoded',
        'Accept: application/json',
        'Authorization: Basic ' . $basic_auth
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        $token_data = json_decode($response, true);
        $access_token = $token_data['access_token'];
        
        // Obtener datos del usuario
        $userData = getUserDataFromYahoo($access_token);
        
        if ($userData) {
            // Verificar si es un registro nuevo o un login
            if ($state === 'yahoo_registration') {
                // Verificar primero si el usuario ya existe antes de intentar registrar
                $checkQuery = "SELECT correo, nombres, apellidos FROM usuario WHERE correo = ? LIMIT 1";
                $checkStmt = $bd->prepare($checkQuery);
                $checkStmt->execute([$userData['email']]);
                $existingUser = $checkStmt->fetch(PDO::FETCH_ASSOC);
                
                if ($existingUser) {
                    // El usuario ya existe, mostrar mensaje de error en la ventana popup
                    ?>
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <title>Error de Registro</title>
                        <style>
                            body {
                                font-family: Arial, sans-serif;
                                display: flex;
                                justify-content: center;
                                align-items: center;
                                min-height: 100vh;
                                margin: 0;
                                background: #f5f5f5;
                            }
                            .error-container {
                                background: white;
                                padding: 30px;
                                border-radius: 10px;
                                box-shadow: 0 4px 6px rgba(0,0,0,0.1);
                                text-align: center;
                                max-width: 400px;
                            }
                            .error-icon {
                                font-size: 48px;
                                color: #6001d2;
                                margin-bottom: 20px;
                            }
                            .error-title {
                                color: #6001d2;
                                font-size: 24px;
                                font-weight: bold;
                                margin-bottom: 15px;
                            }
                            .error-message {
                                color: #333;
                                font-size: 16px;
                                line-height: 1.6;
                                margin-bottom: 20px;
                            }
                            .close-button {
                                background: #6001d2;
                                color: white;
                                border: none;
                                padding: 10px 20px;
                                border-radius: 5px;
                                cursor: pointer;
                                font-size: 16px;
                            }
                            .close-button:hover {
                                background: #4d01a8;
                            }
                        </style>
                    </head>
                    <body>
                        <div class="error-container">
                            <div class="error-icon">⚠️</div>
                            <div class="error-title">Correo Ya Registrado</div>
                            <div class="error-message">
                                El correo electrónico <strong><?php echo htmlspecialchars($userData['email']); ?></strong> ya está registrado en nuestro sistema.<br><br>
                                Por favor, inicia sesión en lugar de registrarte nuevamente.
                            </div>
                            <button class="close-button" onclick="window.close()">Cerrar Ventana</button>
                        </div>
                        <script>
                            // Enviar mensaje de error a la ventana principal
                            if (window.opener) {
                                window.opener.postMessage({
                                    type: 'yahoo_registration_error',
                                    message: 'Este correo electrónico ya está registrado. Por favor, inicia sesión.',
                                    email: '<?php echo htmlspecialchars($userData['email']); ?>'
                                }, '*');
                            }
                            // Cerrar automáticamente después de 5 segundos si el usuario no lo hace manualmente
                            setTimeout(function() {
                                window.close();
                            }, 5000);
                        </script>
                    </body>
                    </html>
                    <?php
                    exit;
                }
                
                // Registrar usuario en la base de datos
                $result = registrarUsuarioYahoo($userData, $bd);
                
                if ($result['success']) {
                    // Asegurar que la sesión se guarde antes de enviar el mensaje
                    session_write_close();
                    
                    // Enviar mensaje a la ventana principal y cerrar popup
                    ?>
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <title>Registro Exitoso</title>
                    </head>
                    <body>
                        <script>
                            // Enviar mensaje a la ventana principal
                            if (window.opener) {
                                window.opener.postMessage({
                                    type: 'yahoo_registration_success',
                                    message: 'Registro exitoso con Yahoo'
                                }, '*');
                            }
                            // Cerrar la ventana popup después de un breve delay para asegurar que el mensaje se envíe
                            setTimeout(function() {
                                window.close();
                            }, 100);
                        </script>
                        <p>Registro exitoso. Cerrando ventana...</p>
                    </body>
                    </html>
                    <?php
                    exit;
                } else {
                    // Si falla por duplicado (aunque ya verificamos), mostrar error en popup
                    if (isset($result['existing_user']) && $result['existing_user']) {
                        ?>
                        <!DOCTYPE html>
                        <html>
                        <head>
                            <title>Error de Registro</title>
                            <style>
                                body {
                                    font-family: Arial, sans-serif;
                                    display: flex;
                                    justify-content: center;
                                    align-items: center;
                                    min-height: 100vh;
                                    margin: 0;
                                    background: #f5f5f5;
                                }
                                .error-container {
                                    background: white;
                                    padding: 30px;
                                    border-radius: 10px;
                                    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
                                    text-align: center;
                                    max-width: 400px;
                                }
                                .error-icon {
                                    font-size: 48px;
                                    color: #6001d2;
                                    margin-bottom: 20px;
                                }
                                .error-title {
                                    color: #6001d2;
                                    font-size: 24px;
                                    font-weight: bold;
                                    margin-bottom: 15px;
                                }
                                .error-message {
                                    color: #333;
                                    font-size: 16px;
                                    line-height: 1.6;
                                    margin-bottom: 20px;
                                }
                                .close-button {
                                    background: #6001d2;
                                    color: white;
                                    border: none;
                                    padding: 10px 20px;
                                    border-radius: 5px;
                                    cursor: pointer;
                                    font-size: 16px;
                                }
                                .close-button:hover {
                                    background: #4d01a8;
                                }
                            </style>
                        </head>
                        <body>
                            <div class="error-container">
                                <div class="error-icon">⚠️</div>
                                <div class="error-title">Correo Ya Registrado</div>
                                <div class="error-message">
                                    <?php echo htmlspecialchars($result['message']); ?>
                                </div>
                                <button class="close-button" onclick="window.close()">Cerrar Ventana</button>
                            </div>
                            <script>
                                if (window.opener) {
                                    window.opener.postMessage({
                                        type: 'yahoo_registration_error',
                                        message: '<?php echo htmlspecialchars($result['message']); ?>'
                                    }, '*');
                                }
                                setTimeout(function() {
                                    window.close();
                                }, 5000);
                            </script>
                        </body>
                        </html>
                        <?php
                    } else {
                        // Otro tipo de error, mostrar en popup
                        ?>
                        <!DOCTYPE html>
                        <html>
                        <head>
                            <title>Error de Registro</title>
                            <style>
                                body {
                                    font-family: Arial, sans-serif;
                                    display: flex;
                                    justify-content: center;
                                    align-items: center;
                                    min-height: 100vh;
                                    margin: 0;
                                    background: #f5f5f5;
                                }
                                .error-container {
                                    background: white;
                                    padding: 30px;
                                    border-radius: 10px;
                                    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
                                    text-align: center;
                                    max-width: 400px;
                                }
                                .error-icon {
                                    font-size: 48px;
                                    color: #6001d2;
                                    margin-bottom: 20px;
                                }
                                .error-title {
                                    color: #6001d2;
                                    font-size: 24px;
                                    font-weight: bold;
                                    margin-bottom: 15px;
                                }
                                .error-message {
                                    color: #333;
                                    font-size: 16px;
                                    line-height: 1.6;
                                    margin-bottom: 20px;
                                }
                                .close-button {
                                    background: #6001d2;
                                    color: white;
                                    border: none;
                                    padding: 10px 20px;
                                    border-radius: 5px;
                                    cursor: pointer;
                                    font-size: 16px;
                                }
                                .close-button:hover {
                                    background: #4d01a8;
                                }
                            </style>
                        </head>
                        <body>
                            <div class="error-container">
                                <div class="error-icon">❌</div>
                                <div class="error-title">Error en el Registro</div>
                                <div class="error-message">
                                    <?php echo htmlspecialchars($result['message']); ?>
                                </div>
                                <button class="close-button" onclick="window.close()">Cerrar Ventana</button>
                            </div>
                            <script>
                                if (window.opener) {
                                    window.opener.postMessage({
                                        type: 'yahoo_registration_error',
                                        message: '<?php echo htmlspecialchars($result['message']); ?>'
                                    }, '*');
                                }
                                setTimeout(function() {
                                    window.close();
                                }, 5000);
                            </script>
                        </body>
                        </html>
                        <?php
                    }
                    exit;
                }
            } else if ($state === 'yahoo_login') {
                // Es un login, buscar usuario existente
                $query = "SELECT correo, nombres, apellidos, id_rol FROM usuario WHERE correo = ?";
                $stmt = $bd->prepare($query);
                $stmt->execute([$userData['email']]);
                $existingUser = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($existingUser) {
                    $_SESSION['user_email'] = $existingUser['correo'];
                    $_SESSION['rol'] = $existingUser['id_rol'];
                    $_SESSION['nombres'] = $existingUser['nombres'];
                    $_SESSION['apellidos'] = $existingUser['apellidos'];
                    
                    // Determinar la URL de redirección según el rol
                    $redirectUrl = '../inicio.php';
                    if ($existingUser['id_rol'] == 1 || $existingUser['id_rol'] == 2) {
                        $redirectUrl = '../panelAdmin.php';
                    } else if ($existingUser['id_rol'] == 3) {
                        $redirectUrl = '../inicio.php';
                    }
                    
                    // Asegurar que la sesión se guarde antes de enviar el mensaje
                    session_write_close();
                    
                    ?>
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <title>Login Exitoso</title>
                    </head>
                    <body>
                        <script>
                            if (window.opener) {
                                window.opener.postMessage({
                                    type: 'yahoo_login_success',
                                    message: 'Login exitoso con Yahoo',
                                    email: '<?php echo htmlspecialchars($existingUser['correo']); ?>',
                                    redirectUrl: '<?php echo $redirectUrl; ?>'
                                }, '*');
                            }
                            setTimeout(function() {
                                window.close();
                            }, 50);
                        </script>
                    </body>
                    </html>
                    <?php
                    exit;
                } else {
                    // Usuario no existe, mostrar error
                    ?>
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <title>Error de Login</title>
                    </head>
                    <body>
                        <script>
                            if (window.opener) {
                                window.opener.postMessage({
                                    type: 'yahoo_login_error',
                                    message: 'El correo no está registrado. Por favor, regístrate primero.'
                                }, '*');
                            }
                            setTimeout(function() {
                                window.close();
                            }, 3000);
                        </script>
                        <p>El correo no está registrado. Por favor, regístrate primero.</p>
                    </body>
                    </html>
                    <?php
                    exit;
                }
            } else {
                // Estado desconocido o vacío, redirigir a registro por defecto
                $query = "SELECT correo, nombres, apellidos FROM usuario WHERE correo = ?";
                $stmt = $bd->prepare($query);
                $stmt->execute([$userData['email']]);
                $existingUser = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($existingUser) {
                    $_SESSION['user_email'] = $existingUser['correo'];
                    $_SESSION['user_name'] = $existingUser['nombres'] . ' ' . $existingUser['apellidos'];
                    header('Location: index.php?success=1&message=' . urlencode('Login exitoso con Yahoo'));
                    exit;
                } else {
                    // Usuario no existe, registrar
                    $result = registrarUsuarioYahoo($userData, $bd);
                    if ($result['success']) {
                        header('Location: index.php?success=1&message=' . urlencode('Registro y login exitoso con Yahoo'));
                        exit;
                    } else {
                        header('Location: register.php?error=1&message=' . urlencode($result['message']));
                        exit;
                    }
                }
            }
        } else {
            header('Location: register.php?error=1&message=' . urlencode('Error al obtener datos del usuario'));
            exit;
        }
    } else {
        header('Location: register.php?error=1&message=' . urlencode('Error en la autenticación'));
        exit;
    }
} else {
    header('Location: register.php?error=1&message=' . urlencode('Código de autorización no recibido'));
    exit;
}
?>

