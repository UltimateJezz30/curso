<?php
/**
 * Script para verificar y agregar campos de verificación de email
 * a la tabla usuario si no existen
 */

require_once('../modelo/conexion.php');

echo "<!DOCTYPE html>\n";
echo "<html lang='es'>\n";
echo "<head>\n";
echo "    <meta charset='UTF-8'>\n";
echo "    <meta name='viewport' content='width=device-width, initial-scale=1.0'>\n";
echo "    <title>Verificación de Base de Datos - Email Verification</title>\n";
echo "    <style>\n";
echo "        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }\n";
echo "        h1 { color: #D4AF37; }\n";
echo "        .success { color: green; background: #d4edda; padding: 10px; border-radius: 5px; margin: 10px 0; }\n";
echo "        .error { color: red; background: #f8d7da; padding: 10px; border-radius: 5px; margin: 10px 0; }\n";
echo "        .info { color: blue; background: #d1ecf1; padding: 10px; border-radius: 5px; margin: 10px 0; }\n";
echo "        .warning { color: orange; background: #fff3cd; padding: 10px; border-radius: 5px; margin: 10px 0; }\n";
echo "        table { width: 100%; border-collapse: collapse; margin: 20px 0; }\n";
echo "        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }\n";
echo "        th { background-color: #D4AF37; color: white; }\n";
echo "        code { background: #f4f4f4; padding: 2px 5px; border-radius: 3px; }\n";
echo "    </style>\n";
echo "</head>\n";
echo "<body>\n";
echo "<h1>Verificación de Sistema de Email Verification</h1>\n";

try {
    // Verificar campos de verificación
    $checkColumns = $bd->query("SHOW COLUMNS FROM usuario LIKE 'verification_token'");
    $hasVerificationToken = $checkColumns->rowCount() > 0;
    
    $checkColumns = $bd->query("SHOW COLUMNS FROM usuario LIKE 'verification_expires'");
    $hasVerificationExpires = $checkColumns->rowCount() > 0;
    
    $checkColumns = $bd->query("SHOW COLUMNS FROM usuario LIKE 'email_verified'");
    $hasEmailVerified = $checkColumns->rowCount() > 0;
    
    $hasAllFields = $hasVerificationToken && $hasVerificationExpires && $hasEmailVerified;
    
    echo "<h2>Estado de Campos de Verificación</h2>\n";
    echo "<table>\n";
    echo "<tr><th>Campo</th><th>Estado</th></tr>\n";
    echo "<tr><td><code>verification_token</code></td><td>" . ($hasVerificationToken ? "✅ Existe" : "❌ No existe") . "</td></tr>\n";
    echo "<tr><td><code>verification_expires</code></td><td>" . ($hasVerificationExpires ? "✅ Existe" : "❌ No existe") . "</td></tr>\n";
    echo "<tr><td><code>email_verified</code></td><td>" . ($hasEmailVerified ? "✅ Existe" : "❌ No existe") . "</td></tr>\n";
    echo "</table>\n";
    
    if ($hasAllFields) {
        echo "<div class='success'>\n";
        echo "<strong>✅ ¡Perfecto!</strong> La tabla <code>usuario</code> tiene todos los campos necesarios para la verificación de email.\n";
        echo "</div>\n";
        
        // Mostrar estructura de los campos
        echo "<h2>Estructura de los Campos</h2>\n";
        $columns = $bd->query("SHOW COLUMNS FROM usuario WHERE Field IN ('verification_token', 'verification_expires', 'email_verified')");
        echo "<table>\n";
        echo "<tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Default</th></tr>\n";
        while ($col = $columns->fetch(PDO::FETCH_ASSOC)) {
            echo "<tr>\n";
            echo "<td><code>" . htmlspecialchars($col['Field']) . "</code></td>\n";
            echo "<td>" . htmlspecialchars($col['Type']) . "</td>\n";
            echo "<td>" . htmlspecialchars($col['Null']) . "</td>\n";
            echo "<td>" . htmlspecialchars($col['Default'] ?? 'NULL') . "</td>\n";
            echo "</tr>\n";
        }
        echo "</table>\n";
        
    } else {
        echo "<div class='warning'>\n";
        echo "<strong>⚠️ Atención:</strong> Faltan campos en la tabla <code>usuario</code>.\n";
        echo "</div>\n";
        
        echo "<h2>Acción Necesaria</h2>\n";
        echo "<p>Para habilitar la verificación de email, necesitas agregar los campos faltantes a la tabla <code>usuario</code>.</p>\n";
        
        echo "<h3>Opción 1: Ejecuta este SQL en phpMyAdmin</h3>\n";
        echo "<div class='info'>\n";
        echo "<pre><code>ALTER TABLE usuario\n";
        if (!$hasVerificationToken) {
            echo "ADD COLUMN verification_token VARCHAR(64) NULL,\n";
        }
        if (!$hasVerificationExpires) {
            echo "ADD COLUMN verification_expires DATETIME NULL,\n";
        }
        if (!$hasEmailVerified) {
            echo "ADD COLUMN email_verified TINYINT(1) DEFAULT 0;\n";
        }
        echo "</code></pre>\n";
        echo "</div>\n";
        
        echo "<h3>Opción 2: Haz clic en el botón para agregar automáticamente</h3>\n";
        echo "<form method='post'>\n";
        echo "<button type='submit' name='add_fields' style='background:#D4AF37; color:white; padding:10px 20px; border:none; border-radius:5px; cursor:pointer;'>Agregar Campos Automáticamente</button>\n";
        echo "</form>\n";
    }
    
    // Si se hace clic en agregar campos
    if (isset($_POST['add_fields'])) {
        echo "<h2>Agregando Campos...</h2>\n";
        
        try {
            $bd->beginTransaction();
            
            if (!$hasVerificationToken) {
                $bd->exec("ALTER TABLE usuario ADD COLUMN verification_token VARCHAR(64) NULL");
                echo "<div class='success'>✅ Campo <code>verification_token</code> agregado exitosamente</div>\n";
            }
            
            if (!$hasVerificationExpires) {
                $bd->exec("ALTER TABLE usuario ADD COLUMN verification_expires DATETIME NULL");
                echo "<div class='success'>✅ Campo <code>verification_expires</code> agregado exitosamente</div>\n";
            }
            
            if (!$hasEmailVerified) {
                $bd->exec("ALTER TABLE usuario ADD COLUMN email_verified TINYINT(1) DEFAULT 0");
                echo "<div class='success'>✅ Campo <code>email_verified</code> agregado exitosamente</div>\n";
            }
            
            $bd->commit();
            
            echo "<div class='success'>\n";
            echo "<strong>✅ ¡Éxito!</strong> Todos los campos han sido agregados. <a href='verify_database.php'>Recarga la página</a> para confirmar.\n";
            echo "</div>\n";
            
        } catch (PDOException $e) {
            $bd->rollBack();
            echo "<div class='error'>\n";
            echo "<strong>❌ Error:</strong> " . htmlspecialchars($e->getMessage()) . "\n";
            echo "</div>\n";
        }
    }
    
    // Información adicional
    echo "<h2>Información del Sistema de Verificación</h2>\n";
    echo "<div class='info'>\n";
    echo "<h3>Archivos Involucrados:</h3>\n";
    echo "<ul>\n";
    echo "<li><code>includes/resend_config.php</code> - Configuración de Resend API</li>\n";
    echo "<li><code>grabacion/grabaRegister.php</code> - Envío de email de verificación</li>\n";
    echo "<li><code>dashboard/login.php</code> - Procesamiento de verificación</li>\n";
    echo "</ul>\n";
    
    echo "<h3>Flujo de Verificación:</h3>\n";
    echo "<ol>\n";
    echo "<li>Usuario se registra en <code>register.php</code></li>\n";
    echo "<li><code>grabaRegister.php</code> genera un token único y envía email</li>\n";
    echo "<li>Usuario recibe email con link de verificación</li>\n";
    echo "<li>Usuario hace clic en el link que lo dirige a <code>login.php?verify=TOKEN</code></li>\n";
    echo "<li><code>login.php</code> verifica el token y marca el email como verificado</li>\n";
    echo "<li>Usuario puede iniciar sesión exitosamente</li>\n";
    echo "</ol>\n";
    echo "</div>\n";
    
} catch (PDOException $e) {
    echo "<div class='error'>\n";
    echo "<strong>❌ Error de Base de Datos:</strong> " . htmlspecialchars($e->getMessage()) . "\n";
    echo "</div>\n";
}

echo "</body>\n";
echo "</html>\n";
?>
