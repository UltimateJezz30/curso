<?php
session_start();
require_once '../modelo/conexion.php';
require_once 'oauth_config.php';

// Función para obtener datos del usuario desde LinkedIn API
function getUserDataFromLinkedIn($accessToken) {
    // Obtener información básica del perfil
    $profileUrl = 'https://api.linkedin.com/v2/me?projection=(id,firstName,lastName)';
    $headers = [
        'Authorization: Bearer ' . $accessToken,
        'Content-Type: application/json'
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $profileUrl);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $profileResponse = curl_exec($ch);
    $profileHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($profileHttpCode !== 200) {
        return false;
    }
    
    $profileData = json_decode($profileResponse, true);
    
    // Obtener email
    $emailUrl = 'https://api.linkedin.com/v2/emailAddress?q=members&projection=(elements*(handle~))';
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $emailUrl);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $emailResponse = curl_exec($ch);
    $emailHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    // Combinar datos
    $userData = [
        'given_name' => $profileData['firstName']['localized']['en_US'] ?? $profileData['firstName']['preferredLocale']['language'] ?? '',
        'family_name' => $profileData['lastName']['localized']['en_US'] ?? $profileData['lastName']['preferredLocale']['language'] ?? '',
        'email' => ''
    ];
    
    if ($emailHttpCode === 200) {
        $emailData = json_decode($emailResponse, true);
        if (isset($emailData['elements'][0]['handle~']['emailAddress'])) {
            $userData['email'] = $emailData['elements'][0]['handle~']['emailAddress'];
        }
    }
    
    // Si no se obtuvo email, intentar con el endpoint OpenID Connect
    if (empty($userData['email'])) {
        $userInfoUrl = LINKEDIN_USER_INFO_URL;
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $userInfoUrl);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $userInfoResponse = curl_exec($ch);
        $userInfoHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($userInfoHttpCode === 200) {
            $userInfoData = json_decode($userInfoResponse, true);
            if (isset($userInfoData['email'])) {
                $userData['email'] = $userInfoData['email'];
            }
            if (empty($userData['given_name']) && isset($userInfoData['given_name'])) {
                $userData['given_name'] = $userInfoData['given_name'];
            }
            if (empty($userData['family_name']) && isset($userInfoData['family_name'])) {
                $userData['family_name'] = $userInfoData['family_name'];
            }
        }
    }
    
    // Si aún no hay email, no podemos continuar
    if (empty($userData['email'])) {
        return false;
    }
    
    return $userData;
}

// Función para registrar usuario LinkedIn en la base de datos
function registrarUsuarioLinkedIn($userData, $bd) {
    try {
        // Verificar si el usuario ya existe
        $query = "SELECT correo, nombres, apellidos FROM usuario WHERE correo = ? LIMIT 1";
        $stmt = $bd->prepare($query);
        $stmt->execute([$userData['email']]);
        $existingUser = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existingUser) {
            return [
                'success' => false, 
                'message' => 'Este correo electrónico ya está registrado. Por favor, inicia sesión en lugar de registrarte.',
                'existing_user' => true
            ];
        }
        
        // Preparar datos para inserción
        $nombres = $userData['given_name'] ?? '';
        $apellidos = $userData['family_name'] ?? '';
        $correo = $userData['email'] ?? '';
        $telefono = '';
        $direccion = '';
        $fecha_nacimiento = '1900-01-01';
        
        // Generar documento_identidad temporal único
        do {
            $documento_temporal = 'LINKEDIN-' . substr(md5($correo . time() . rand()), 0, 15);
            $checkQuery = "SELECT COUNT(*) as count FROM usuario WHERE documento_identidad = ?";
            $checkStmt = $bd->prepare($checkQuery);
            $checkStmt->execute([$documento_temporal]);
            $checkResult = $checkStmt->fetch(PDO::FETCH_ASSOC);
        } while ($checkResult['count'] > 0);
        
        $tipo_documento = 'V';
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
    
    $client_id = LINKEDIN_CLIENT_ID;
    $client_secret = LINKEDIN_CLIENT_SECRET;
    $redirect_uri = LINKEDIN_REDIRECT_URI;
    
    // Intercambiar código por token de acceso
    $token_url = LINKEDIN_TOKEN_URL;
    $token_data = [
        'grant_type' => 'authorization_code',
        'code' => $code,
        'redirect_uri' => $redirect_uri,
        'client_id' => $client_id,
        'client_secret' => $client_secret
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $token_url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($token_data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/x-www-form-urlencoded'
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        $token_data = json_decode($response, true);
        $access_token = $token_data['access_token'];
        
        // Obtener datos del usuario
        $userData = getUserDataFromLinkedIn($access_token);
        
        if ($userData) {
            if ($state === 'linkedin_registration') {
                // Verificar primero si el usuario ya existe
                $checkQuery = "SELECT correo, nombres, apellidos FROM usuario WHERE correo = ? LIMIT 1";
                $checkStmt = $bd->prepare($checkQuery);
                $checkStmt->execute([$userData['email']]);
                $existingUser = $checkStmt->fetch(PDO::FETCH_ASSOC);
                
                if ($existingUser) {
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
                                color: #0072b1;
                                margin-bottom: 20px;
                            }
                            .error-title {
                                color: #0072b1;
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
                                background: #0072b1;
                                color: white;
                                border: none;
                                padding: 10px 20px;
                                border-radius: 5px;
                                cursor: pointer;
                                font-size: 16px;
                            }
                            .close-button:hover {
                                background: #005885;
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
                            if (window.opener) {
                                window.opener.postMessage({
                                    type: 'linkedin_registration_error',
                                    message: 'Este correo electrónico ya está registrado. Por favor, inicia sesión.',
                                    email: '<?php echo htmlspecialchars($userData['email']); ?>'
                                }, '*');
                            }
                            setTimeout(function() {
                                window.close();
                            }, 5000);
                        </script>
                    </body>
                    </html>
                    <?php
                    exit;
                }
                
                // Registrar usuario
                $result = registrarUsuarioLinkedIn($userData, $bd);
                
                if ($result['success']) {
                    session_write_close();
                    ?>
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <title>Registro Exitoso</title>
                    </head>
                    <body>
                        <script>
                            if (window.opener) {
                                window.opener.postMessage({
                                    type: 'linkedin_registration_success',
                                    message: 'Registro exitoso con LinkedIn'
                                }, '*');
                            }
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
                                    color: #0072b1;
                                    margin-bottom: 20px;
                                }
                                .error-title {
                                    color: #0072b1;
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
                                    background: #0072b1;
                                    color: white;
                                    border: none;
                                    padding: 10px 20px;
                                    border-radius: 5px;
                                    cursor: pointer;
                                    font-size: 16px;
                                }
                                .close-button:hover {
                                    background: #005885;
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
                                        type: 'linkedin_registration_error',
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
                                    color: #0072b1;
                                    margin-bottom: 20px;
                                }
                                .error-title {
                                    color: #0072b1;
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
                                    background: #0072b1;
                                    color: white;
                                    border: none;
                                    padding: 10px 20px;
                                    border-radius: 5px;
                                    cursor: pointer;
                                    font-size: 16px;
                                }
                                .close-button:hover {
                                    background: #005885;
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
                                        type: 'linkedin_registration_error',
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
            } else if ($state === 'linkedin_login') {
                // Es un login, verificar si el correo existe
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
                                    type: 'linkedin_login_success',
                                    message: 'Login exitoso con LinkedIn',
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
                    ?>
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <title>Error de Login</title>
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
                                color: #0072b1;
                                margin-bottom: 20px;
                            }
                            .error-title {
                                color: #0072b1;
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
                                background: #0072b1;
                                color: white;
                                border: none;
                                padding: 10px 20px;
                                border-radius: 5px;
                                cursor: pointer;
                                font-size: 16px;
                            }
                            .close-button:hover {
                                background: #005885;
                            }
                        </style>
                    </head>
                    <body>
                        <div class="error-container">
                            <div class="error-icon">⚠️</div>
                            <div class="error-title">Correo No Registrado</div>
                            <div class="error-message">
                                El correo electrónico <strong><?php echo htmlspecialchars($userData['email']); ?></strong> no está registrado en nuestro sistema.<br><br>
                                Por favor, regístrate primero antes de intentar iniciar sesión.
                            </div>
                            <button class="close-button" onclick="window.close()">Cerrar Ventana</button>
                        </div>
                        <script>
                            if (window.opener) {
                                window.opener.postMessage({
                                    type: 'linkedin_login_error',
                                    message: 'El correo no está registrado en el sistema. Por favor, regístrate primero.',
                                    email: '<?php echo htmlspecialchars($userData['email']); ?>'
                                }, '*');
                            }
                            setTimeout(function() {
                                window.close();
                            }, 5000);
                        </script>
                    </body>
                    </html>
                    <?php
                    exit;
                }
            } else {
                // Estado no reconocido, buscar usuario existente
                $query = "SELECT correo, nombres, apellidos, id_rol FROM usuario WHERE correo = ?";
                $stmt = $bd->prepare($query);
                $stmt->execute([$userData['email']]);
                $existingUser = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($existingUser) {
                    $_SESSION['user_email'] = $existingUser['correo'];
                    $_SESSION['rol'] = $existingUser['id_rol'];
                    $_SESSION['nombres'] = $existingUser['nombres'];
                    $_SESSION['apellidos'] = $existingUser['apellidos'];
                    header('Location: ../inicio.php');
                    exit;
                } else {
                    header('Location: login.php?error=1&message=' . urlencode('El correo no está registrado. Por favor, regístrate primero.'));
                    exit;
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

