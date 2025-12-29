<?php
session_start();
require_once '../modelo/conexion.php';
require_once 'oauth_config.php';

function getUserDataFromMicrosoft($accessToken) {
    $url = MICROSOFT_GRAPH_BASE_URL . '/me';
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
    $curlError = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        return json_decode($response, true);
    } else {
        // Log del error para debugging
        error_log('Error al obtener datos del usuario desde Microsoft Graph API - HTTP Code: ' . $httpCode . ', Response: ' . $response . ', cURL Error: ' . ($curlError ?? ''));
        return false;
    }
}

function normalizarCorreoMicrosoft($correo) {
    // Si el correo contiene #EXT#@, es un correo invitado externo de Microsoft
    // Formato: usuario_outlook.es#EXT#@tenant.onmicrosoft.com -> usuario@outlook.es
    if (strpos($correo, '#EXT#@') !== false) {
        // Extraer la parte antes del #EXT#@
        $partes = explode('#EXT#@', $correo);
        $parte_usuario = $partes[0];
        
        // Patrones de dominios de Microsoft comunes
        $patrones = [
            '_outlook.es' => '@outlook.es',
            '_outlook.com' => '@outlook.com',
            '_hotmail.es' => '@hotmail.es',
            '_hotmail.com' => '@hotmail.com',
            '_live.com' => '@live.com',
            '_live.es' => '@live.es',
            '_msn.com' => '@msn.com',
        ];
        
        // Buscar y reemplazar el patrón
        foreach ($patrones as $patron => $reemplazo) {
            if (strpos($parte_usuario, $patron) !== false) {
                $correo_normalizado = str_replace($patron, $reemplazo, $parte_usuario);
                return $correo_normalizado;
            }
        }
        
        // Si no coincide con ningún patrón conocido, intentar extraer el dominio
        // Buscar el último punto antes de un dominio conocido
        if (preg_match('/^(.+?)_([a-z0-9]+\.(com|es|net|org))$/', $parte_usuario, $matches)) {
            return $matches[1] . '@' . $matches[2];
        }
        
        // Si no se puede normalizar, devolver el original (mejor que nada)
        return $parte_usuario;
    }
    
    // Si no tiene el formato especial, devolver el correo original
    return $correo;
}

function registrarUsuarioHotmail($userData, $bd) {
    try {
        // Obtener el correo del usuario (puede estar en diferentes campos según el tipo de cuenta)
        $correo_raw = $userData['mail'] ?? $userData['userPrincipalName'] ?? $userData['email'] ?? '';
        
        // Verificar que se obtuvo un correo válido
        if (empty($correo_raw)) {
            // Log para debugging
            error_log('Error: No se pudo obtener el correo de Microsoft. Datos recibidos: ' . json_encode($userData));
            return ['success' => false, 'message' => 'No se pudo obtener el correo electrónico de la cuenta de Microsoft.'];
        }
        
        // Normalizar el correo (convertir formato de Microsoft invitado externo a formato normal)
        $correo = normalizarCorreoMicrosoft($correo_raw);
        
        // Verificar si el usuario ya existe
        $query = "SELECT COUNT(*) as count FROM usuario WHERE correo = ?";
        $stmt = $bd->prepare($query);
        $stmt->execute([$correo]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            return ['success' => false, 'message' => 'Este correo ya está registrado'];
        }

        // Obtener datos del usuario
        $nombres = $userData['givenName'] ?? $userData['displayName'] ?? '';
        $apellidos = $userData['surname'] ?? '';
        $telefono = $userData['mobilePhone'] ?? '';
        $direccion = $userData['streetAddress'] ?? '';
        // Microsoft no proporciona fecha de nacimiento por defecto, usar fecha por defecto
        $fecha_nacimiento = '1900-01-01'; // Fecha por defecto que indica que debe completarse
        
        // Generar documento_identidad temporal único basado en el correo y timestamp
        // El usuario deberá actualizar esto en su perfil
        // Verificar que no exista ya en la base de datos
        do {
            $documento_temporal = 'MSFT-' . substr(md5($correo . time() . rand()), 0, 15);
            $checkQuery = "SELECT COUNT(*) as count FROM usuario WHERE documento_identidad = ?";
            $checkStmt = $bd->prepare($checkQuery);
            $checkStmt->execute([$documento_temporal]);
            $checkResult = $checkStmt->fetch(PDO::FETCH_ASSOC);
        } while ($checkResult['count'] > 0);
        
        $tipo_documento = 'V'; // Temporal, el usuario deberá actualizarlo
        $documento_identidad = $documento_temporal;

        $clave_temporal = bin2hex(random_bytes(8));

        $query = "INSERT INTO usuario (
            nombres, apellidos, tipo_documento, documento_identidad, correo, clave, telefono, 
            fecha_nacimiento, direccion_completa, estatus, id_rol, fecha_registro
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $bd->prepare($query);
        $result = $stmt->execute([
            $nombres,
            $apellidos,
            $tipo_documento,
            $documento_identidad,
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
        return ['success' => false, 'message' => 'Error de base de datos: ' . $e->getMessage()];
    }
}

if (isset($_GET['code'])) {
    $code = $_GET['code'];
    $state = isset($_GET['state']) ? $_GET['state'] : '';

    $client_id = MICROSOFT_CLIENT_ID;
    $client_secret = MICROSOFT_CLIENT_SECRET;
    $redirect_uri = MICROSOFT_REDIRECT_URI;

    $token_url = MICROSOFT_TOKEN_URL;
    $token_data = [
        'client_id' => $client_id,
        'client_secret' => $client_secret,
        'code' => $code,
        'redirect_uri' => $redirect_uri,
        'grant_type' => 'authorization_code'
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $token_url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($token_data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $curlError = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        $token_data = json_decode($response, true);
        
        // Verificar que se obtuvo el access_token
        if (!isset($token_data['access_token'])) {
            $errorMessage = 'Error: No se pudo obtener el token de acceso de Microsoft.';
            if (isset($token_data['error'])) {
                $errorMessage .= ' Error: ' . htmlspecialchars($token_data['error']);
                if (isset($token_data['error_description'])) {
                    $errorMessage .= ' - ' . htmlspecialchars($token_data['error_description']);
                }
            }
            
            $redirectPage = (strpos($state, 'login') !== false) ? 'login.php' : 'register.php';
            $errorType = (strpos($state, 'login') !== false) ? 'hotmail_login_error' : 'hotmail_registration_error';
            
            echo '<!DOCTYPE html><html><head><title>Error de Autenticación</title></head><body>';
            echo '<script>';
            echo 'if (window.opener) {';
            echo '  window.opener.postMessage({';
            echo '    type: "' . $errorType . '",';
            echo '    message: ' . json_encode($errorMessage) . '';
            echo '  }, "*");';
            echo '  setTimeout(function() { window.close(); }, 3000);';
            echo '} else {';
            echo '  window.location.href = "' . $redirectPage . '?error=1&message=' . urlencode($errorMessage) . '";';
            echo '}';
            echo '</script>';
            echo '<p>' . htmlspecialchars($errorMessage) . '</p>';
            echo '</body></html>';
            exit;
        }
        
        $access_token = $token_data['access_token'];
        
        $userData = getUserDataFromMicrosoft($access_token);
        
        if ($userData) {
            if ($state === 'hotmail_registration') {
                $result = registrarUsuarioHotmail($userData, $bd);
                
                if ($result['success']) {
                    // Asegurar que la sesión se guarde antes de enviar el mensaje
                    session_write_close();
                    
                    // Enviar mensaje a la ventana padre y cerrar inmediatamente
                    echo '<!DOCTYPE html><html><head><title>Registro Exitoso</title></head><body>';
                    echo '<script>';
                    echo 'if (window.opener) {';
                    echo '  window.opener.postMessage({';
                    echo '    type: "hotmail_registration_success",';
                    echo '    message: "Registro exitoso con Hotmail"';
                    echo '  }, "*");';
                    echo '  setTimeout(function() { window.close(); }, 50);';
                    echo '} else {';
                    echo '  window.location.href = "../inicio.php";';
                    echo '}';
                    echo '</script>';
                    echo '</body></html>';
                    exit;
                } else {
                    // Enviar mensaje de error a la ventana padre
                    echo '<!DOCTYPE html><html><head><title>Error de Registro</title></head><body>';
                    echo '<script>';
                    echo 'if (window.opener) {';
                    echo '  window.opener.postMessage({';
                    echo '    type: "hotmail_registration_error",';
                    echo '    message: ' . json_encode($result['message']) . '';
                    echo '  }, "*");';
                    echo '  window.close();';
                    echo '} else {';
                    echo '  window.location.href = "register.php?error=1&message=' . urlencode($result['message']) . '";';
                    echo '}';
                    echo '</script>';
                    echo '<p>Error: ' . htmlspecialchars($result['message']) . '</p>';
                    echo '</body></html>';
                    exit;
                }
            } else if ($state === 'hotmail_login') {
                // Modo login: solo permitir login si el usuario existe, no permitir registro
                $correo_raw = $userData['mail'] ?? $userData['userPrincipalName'] ?? '';
                $correo = normalizarCorreoMicrosoft($correo_raw);
                $query = "SELECT * FROM usuario WHERE correo = ?";
                $stmt = $bd->prepare($query);
                $stmt->execute([$correo]);
                $existingUser = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($existingUser) {
                    // Usuario existe, iniciar sesión
                    $_SESSION['user_email'] = $existingUser['correo'];
                    $_SESSION['rol'] = $existingUser['id_rol'];
                    $_SESSION['nombres'] = $existingUser['nombres'];
                    $_SESSION['apellidos'] = $existingUser['apellidos'];
                    
                    // Determinar la URL de redirección según el rol
                    $redirectUrl = '../inicio.php'; // Por defecto
                    if ($existingUser['id_rol'] == 1 || $existingUser['id_rol'] == 2) {
                        $redirectUrl = '../panelAdmin.php';
                    } else if ($existingUser['id_rol'] == 3) {
                        $redirectUrl = '../inicio.php';
                    }
                    
                    // Asegurar que la sesión se guarde antes de enviar el mensaje
                    session_write_close();
                    
                    // Enviar mensaje de login exitoso a la ventana padre y cerrar inmediatamente
                    echo '<!DOCTYPE html><html><head><title>Login Exitoso</title></head><body>';
                    echo '<script>';
                    echo 'if (window.opener) {';
                    echo '  window.opener.postMessage({';
                    echo '    type: "hotmail_login_success",';
                    echo '    message: "Login exitoso con Microsoft",';
                    echo '    email: "' . htmlspecialchars($existingUser['correo']) . '",';
                    echo '    redirectUrl: "' . $redirectUrl . '"';
                    echo '  }, "*");';
                    echo '  setTimeout(function() { window.close(); }, 50);';
                    echo '} else {';
                    echo '  window.location.href = "../inicio.php";';
                    echo '}';
                    echo '</script>';
                    echo '</body></html>';
                    exit;
                } else {
                    // Usuario no existe, no permitir login
                    echo '<!DOCTYPE html><html><head><title>Error de Login</title></head><body>';
                    echo '<script>';
                    echo 'if (window.opener) {';
                    echo '  window.opener.postMessage({';
                    echo '    type: "hotmail_login_error",';
                    echo '    message: "El correo no está registrado. Por favor, regístrate primero."';
                    echo '  }, "*");';
                    echo '  window.close();';
                    echo '} else {';
                    echo '  window.location.href = "login.php?error=1&message=' . urlencode('El correo no está registrado. Por favor, regístrate primero.') . '";';
                    echo '}';
                    echo '</script>';
                    echo '<p>El correo no está registrado. Por favor, regístrate primero.</p>';
                    echo '</body></html>';
                    exit;
                }
            } else {
                // Estado no reconocido o vacío - comportamiento por defecto (intento de registro)
                $correo_raw = $userData['mail'] ?? $userData['userPrincipalName'] ?? '';
                $correo = normalizarCorreoMicrosoft($correo_raw);
                $query = "SELECT correo, nombres, apellidos FROM usuario WHERE correo = ?";
                $stmt = $bd->prepare($query);
                $stmt->execute([$correo]);
                $existingUser = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($existingUser) {
                    $_SESSION['user_email'] = $existingUser['correo'];
                    $_SESSION['user_name'] = $existingUser['nombres'] . ' ' . $existingUser['apellidos'];
                    // Enviar mensaje de login exitoso a la ventana padre
                    echo '<!DOCTYPE html><html><head><title>Login Exitoso</title></head><body>';
                    echo '<script>';
                    echo 'if (window.opener) {';
                    echo '  window.opener.postMessage({';
                    echo '    type: "hotmail_registration_success",';
                    echo '    message: "Login exitoso con Hotmail"';
                    echo '  }, "*");';
                    echo '  window.close();';
                    echo '} else {';
                    echo '  window.location.href = "../inicio.php";';
                    echo '}';
                    echo '</script>';
                    echo '<p>Login exitoso. Cerrando ventana...</p>';
                    echo '</body></html>';
                    exit;
                } else {
                    $result = registrarUsuarioHotmail($userData, $bd);
                    if ($result['success']) {
                        // Enviar mensaje de registro y login exitoso a la ventana padre
                        echo '<!DOCTYPE html><html><head><title>Registro Exitoso</title></head><body>';
                        echo '<script>';
                        echo 'if (window.opener) {';
                        echo '  window.opener.postMessage({';
                        echo '    type: "hotmail_registration_success",';
                        echo '    message: "Registro y login exitoso con Hotmail"';
                        echo '  }, "*");';
                        echo '  window.close();';
                        echo '} else {';
                        echo '  window.location.href = "../inicio.php";';
                        echo '}';
                        echo '</script>';
                        echo '<p>Registro exitoso. Cerrando ventana...</p>';
                        echo '</body></html>';
                        exit;
                    } else {
                        // Enviar mensaje de error a la ventana padre
                        echo '<!DOCTYPE html><html><head><title>Error de Registro</title></head><body>';
                        echo '<script>';
                        echo 'if (window.opener) {';
                        echo '  window.opener.postMessage({';
                        echo '    type: "hotmail_registration_error",';
                        echo '    message: ' . json_encode($result['message']) . '';
                        echo '  }, "*");';
                        echo '  window.close();';
                        echo '} else {';
                        echo '  window.location.href = "register.php?error=1&message=' . urlencode($result['message']) . '";';
                        echo '}';
                        echo '</script>';
                        echo '<p>Error: ' . htmlspecialchars($result['message']) . '</p>';
                        echo '</body></html>';
                        exit;
                    }
                }
            }
        } else {
            // Error al obtener datos del usuario desde Microsoft Graph API
            $redirectPage = (strpos($state, 'login') !== false) ? 'login.php' : 'register.php';
            $errorType = (strpos($state, 'login') !== false) ? 'hotmail_login_error' : 'hotmail_registration_error';
            $errorMessage = 'Error al obtener los datos del usuario desde Microsoft. Por favor, inténtalo de nuevo.';
            
            // Log del error para debugging
            error_log('Error al obtener datos de usuario desde Microsoft Graph API - HTTP Code: ' . $httpCode . ', Response: ' . $response);
            
            echo '<!DOCTYPE html><html><head><title>Error de Autenticación</title></head><body>';
            echo '<script>';
            echo 'if (window.opener) {';
            echo '  window.opener.postMessage({';
            echo '    type: "' . $errorType . '",';
            echo '    message: ' . json_encode($errorMessage) . '';
            echo '  }, "*");';
            echo '  setTimeout(function() { window.close(); }, 3000);';
            echo '} else {';
            echo '  window.location.href = "' . $redirectPage . '?error=1&message=' . urlencode($errorMessage) . '";';
            echo '}';
            echo '</script>';
            echo '<p>' . htmlspecialchars($errorMessage) . '</p>';
            echo '</body></html>';
            exit;
        }
    } else {
        // Error en la autenticación - determinar si es login o registro
        $redirectPage = (strpos($state, 'login') !== false) ? 'login.php' : 'register.php';
        $errorType = (strpos($state, 'login') !== false) ? 'hotmail_login_error' : 'hotmail_registration_error';
        
        // Obtener información detallada del error
        $errorData = json_decode($response, true);
        $microsoftError = isset($errorData['error']) ? $errorData['error'] : '';
        $microsoftErrorDescription = isset($errorData['error_description']) ? $errorData['error_description'] : '';
        
        // Log del error para debugging
        error_log('Error en autenticación Microsoft OAuth - HTTP Code: ' . $httpCode . ', Response: ' . $response . ', cURL Error: ' . ($curlError ?? ''));
        
        // Crear mensaje de error más detallado
        $errorMessage = 'Error en la autenticación';
        if ($curlError) {
            $errorMessage = 'Error de conexión: ' . htmlspecialchars($curlError);
        } elseif ($microsoftError) {
            $errorMessage = 'Error: ' . htmlspecialchars($microsoftError);
            if ($microsoftErrorDescription) {
                $errorMessage .= ' - ' . htmlspecialchars($microsoftErrorDescription);
            }
        }
        
        // Si es una ventana popup, enviar mensaje a la ventana padre
        echo '<!DOCTYPE html><html><head><title>Error de Autenticación</title>';
        echo '<style>';
        echo 'body { font-family: Arial, sans-serif; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; background: #f5f5f5; }';
        echo '.error-container { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); text-align: center; max-width: 400px; }';
        echo '.error-icon { font-size: 48px; color: #0078d4; margin-bottom: 20px; }';
        echo '.error-title { color: #0078d4; font-size: 24px; font-weight: bold; margin-bottom: 15px; }';
        echo '.error-message { color: #333; font-size: 16px; line-height: 1.6; margin-bottom: 20px; }';
        echo '.close-button { background: #0078d4; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; font-size: 16px; }';
        echo '.close-button:hover { background: #0063b1; }';
        echo '</style>';
        echo '</head><body>';
        echo '<div class="error-container">';
        echo '<div class="error-icon">❌</div>';
        echo '<div class="error-title">Error en la Autenticación</div>';
        echo '<div class="error-message">' . htmlspecialchars($errorMessage) . '</div>';
        echo '<button class="close-button" onclick="window.close()">Cerrar Ventana</button>';
        echo '</div>';
        echo '<script>';
        echo 'if (window.opener) {';
        echo '  window.opener.postMessage({';
        echo '    type: "' . $errorType . '",';
        echo '    message: "' . addslashes($errorMessage) . '"';
        echo '  }, "*");';
        echo '  setTimeout(function() { window.close(); }, 3000);';
        echo '} else {';
        echo '  window.location.href = "' . $redirectPage . '?error=1&message=' . urlencode($errorMessage) . '";';
        echo '}';
        echo '</script>';
        echo '</body></html>';
        exit;
    }
} else {
    // Código de autorización no recibido - determinar si es login o registro
    $redirectPage = (strpos($state, 'login') !== false) ? 'login.php' : 'register.php';
    $errorType = (strpos($state, 'login') !== false) ? 'hotmail_login_error' : 'hotmail_registration_error';
    $errorMessage = 'Código de autorización no recibido';
    
    // Si es una ventana popup, enviar mensaje a la ventana padre
    echo '<!DOCTYPE html><html><head><title>Error</title></head><body>';
    echo '<script>';
    echo 'if (window.opener) {';
    echo '  window.opener.postMessage({';
    echo '    type: "' . $errorType . '",';
    echo '    message: "' . addslashes($errorMessage) . '"';
    echo '  }, "*");';
    echo '  window.close();';
    echo '} else {';
    echo '  window.location.href = "' . $redirectPage . '?error=1&message=' . urlencode($errorMessage) . '";';
    echo '}';
    echo '</script>';
    echo '<p>Error: ' . htmlspecialchars($errorMessage) . '</p>';
    echo '</body></html>';
    exit;
}
?>
