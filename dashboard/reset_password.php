<?php
session_start();
require_once('../modelo/conexion.php');

$mensaje = '';
$tipo_mensaje = '';
$token_valido = false;

if (isset($_GET['token'])) {
    $token = $_GET['token'];
    
    // Verificar si el token es válido y no ha expirado
    $query = "SELECT * FROM usuario WHERE reset_token = ? AND reset_expira > NOW()";
    $stmt = $bd->prepare($query);
    $stmt->execute([$token]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($usuario) {
        $token_valido = true;
    } else {
        $mensaje = "El enlace ha expirado o no es válido";
        $tipo_mensaje = "error";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $token_valido) {
    $nueva_clave = $_POST['nueva_clave'];
    $confirmar_clave = $_POST['confirmar_clave'];
    
    if ($nueva_clave === $confirmar_clave) {
        try {
            // Actualizar la contraseña y limpiar el token
            $clave_hash = password_hash($nueva_clave, PASSWORD_DEFAULT);
            $query = "UPDATE usuario SET clave = ?, reset_token = NULL, reset_expira = NULL WHERE reset_token = ?";
            $stmt = $bd->prepare($query);
            $stmt->execute([$clave_hash, $token]);
            
            $mensaje = "Tu contraseña ha sido actualizada correctamente";
            $tipo_mensaje = "success";
            
            // Redirigir después de 3 segundos
            header("refresh:3;url=login.php");
        } catch (Exception $e) {
            $mensaje = "Error al actualizar la contraseña: " . $e->getMessage();
            $tipo_mensaje = "error";
        }
    } else {
        $mensaje = "Las contraseñas no coinciden";
        $tipo_mensaje = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecer Contraseña - EAC</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .header {
            background-color: #D4AF37;
            color: white;
            text-align: center;
            padding: 1rem;
            position: relative;
        }

        .header img {
            max-width: 150px;
            height: auto;
        }

        .main-content {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 2rem;
            margin-top: 8rem;
            background-color: #f4f4f4;
        }

        .reset-container {
            background-color: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
        }

        .content-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .content-header h1 {
            color: #D4AF37;
            margin-bottom: 0.5rem;
        }

        .content-header p {
            color: #666;
            margin-top: 0;
        }

        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
        }

        input[type="password"] {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
            padding-right: 40px;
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
        }

        .btn-submit {
            background-color: #D4AF37;
            color: white;
            padding: 0.8rem;
            border: none;
            border-radius: 4px;
            width: 100%;
            font-size: 1rem;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .btn-submit:hover {
            background-color: #C4A137;
        }

        .alert {
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .icon {
            font-size: 3rem;
            color: #D4AF37;
            margin-bottom: 1rem;
        }

        footer {
            background-color: #333;
            color: white;
            text-align: center;
            padding: 1rem;
            margin-top: auto;
        }

        footer p {
            margin: 0;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <header class="header">
        <img src="https://i.imgur.com/81P96p3.jpg" alt="Logo EAC">
    </header>

    <div class="main-content">
        <div class="reset-container">
            <div class="content-header">
                <i class="fas fa-key icon"></i>
                <h1>Restablecer Contraseña</h1>
                <p>Ingresa tu nueva contraseña</p>
            </div>

            <?php if (!empty($mensaje)): ?>
                <div class="alert alert-<?php echo $tipo_mensaje; ?>">
                    <?php echo $mensaje; ?>
                </div>
            <?php endif; ?>

            <?php if ($token_valido): ?>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="nueva_clave">Nueva Contraseña:</label>
                        <input type="password" id="nueva_clave" name="nueva_clave" required>
                        <button type="button" class="toggle-password" onclick="togglePassword('nueva_clave')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>

                    <div class="form-group">
                        <label for="confirmar_clave">Confirmar Contraseña:</label>
                        <input type="password" id="confirmar_clave" name="confirmar_clave" required>
                        <button type="button" class="toggle-password" onclick="togglePassword('confirmar_clave')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>

                    <button type="submit" class="btn-submit">
                        Cambiar Contraseña
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        <p>&copy; <?php echo date('Y'); ?> EAC. Todos los derechos reservados.</p>
    </footer>

    <script>
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const button = input.nextElementSibling;
            const icon = button.querySelector('i');

            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'fas fa-eye-slash';
            } else {
                input.type = 'password';
                icon.className = 'fas fa-eye';
            }
        }
    </script>
</body>
</html> 