<?php if (!empty($mensaje)): ?>
    <div class="alert alert-<?php echo $tipo_mensaje; ?>">
        <?php echo $mensaje; ?>
    </div>
<?php endif; ?>

<div class="content-header">
    <h2><i class="fas fa-user"></i> Mi Perfil</h2>
    <p>Actualiza tu información personal</p>
</div>

<form class="profile-form" method="POST" action="" enctype="multipart/form-data">
    <div class="form-row">
        <div class="form-col">
            <div class="form-group">
                <label for="nombres">Nombres:</label>
                <input type="text" id="nombres" name="nombres" value="<?php echo $usuario['nombres']; ?>">
            </div>
        </div>
        <div class="form-col">
            <div class="form-group">
                <label for="apellidos">Apellidos:</label>
                <input type="text" id="apellidos" name="apellidos" value="<?php echo $usuario['apellidos']; ?>">
            </div>
        </div>
    </div>

    <div class="form-row">
        <div class="form-col">
            <div class="form-group">
                <label for="tipo_documento">Tipo de Documento:</label>
                <select id="tipo_documento" name="tipo_documento">
                    <option value="V" <?php echo ($usuario['tipo_documento'] == 'V') ? 'selected' : ''; ?>>V</option>
                    <option value="E" <?php echo ($usuario['tipo_documento'] == 'E') ? 'selected' : ''; ?>>E</option>
                    <option value="J" <?php echo ($usuario['tipo_documento'] == 'J') ? 'selected' : ''; ?>>J</option>
                    <option value="G" <?php echo ($usuario['tipo_documento'] == 'G') ? 'selected' : ''; ?>>G</option>
                </select>
            </div>
        </div>
        <div class="form-col">
            <div class="form-group">
                <label for="documento_identidad">Documento de Identidad:</label>
                <input type="text" id="documento_identidad" name="documento_identidad" value="<?php echo $usuario['documento_identidad']; ?>">
            </div>
        </div>
    </div>

    <div class="form-group">
        <label for="correo">Correo Electrónico:</label>
        <input type="email" id="correo" name="correo" value="<?php echo $usuario['correo']; ?>">
    </div>

    <div class="form-group">
        <label for="telefono">Teléfono:</label>
        <div class="telefono-container">
            <select id="prefijo_movil" name="prefijo_movil">
                <option value="">...</option>
                <option value="0412" <?php echo (isset($usuario['prefijo_movil']) && $usuario['prefijo_movil'] == '0412') ? 'selected' : ''; ?>>0412</option>
                <option value="0422" <?php echo (isset($usuario['prefijo_movil']) && $usuario['prefijo_movil'] == '0422') ? 'selected' : ''; ?>>0422</option>
                <option value="0414" <?php echo (isset($usuario['prefijo_movil']) && $usuario['prefijo_movil'] == '0414') ? 'selected' : ''; ?>>0414</option>
                <option value="0424" <?php echo (isset($usuario['prefijo_movil']) && $usuario['prefijo_movil'] == '0424') ? 'selected' : ''; ?>>0424</option>
                <option value="0416" <?php echo (isset($usuario['prefijo_movil']) && $usuario['prefijo_movil'] == '0416') ? 'selected' : ''; ?>>0416</option>
                <option value="0426" <?php echo (isset($usuario['prefijo_movil']) && $usuario['prefijo_movil'] == '0426') ? 'selected' : ''; ?>>0426</option>
                <option value="0212" <?php echo (isset($usuario['prefijo_movil']) && $usuario['prefijo_movil'] == '0212') ? 'selected' : ''; ?>>0212</option>
            </select>
            <?php

            $telefono_numero = $usuario['telefono'];
            if (!empty($usuario['prefijo_movil']) && strpos($telefono_numero, $usuario['prefijo_movil']) === 0) {
                $telefono_numero = substr($telefono_numero, strlen($usuario['prefijo_movil']));
            }
            ?>
            <input type="text" id="telefono" name="telefono" value="<?php echo $telefono_numero; ?>" 
                pattern="[0-9]+" 
                onkeypress="return validatePhoneInput(event)"
                placeholder="Solo el número (sin prefijo)"
                maxlength="7">
        </div>
    </div>

    <div class="form-group">
        <label for="direccion_completa">Dirección:</label>
        <input type="text" id="direccion_completa" name="direccion_completa" value="<?php echo $usuario['direccion_completa']; ?>">
    </div>

    <div class="form-group">
        <label for="fecha_nacimiento">Fecha de Nacimiento:</label>
        <input type="date" id="fecha_nacimiento" name="fecha_nacimiento" value="<?php echo $usuario['fecha_nacimiento']; ?>">
    </div>

    <h3>Cambiar Contraseña <small style="font-weight: normal; color: #6c757d;">(Opcional)</small></h3>
    <div class="password-container">
        <input type="password" name="contrasena_actual" id="contrasena_actual" class="password-input" placeholder="Contraseña Actual">
        <button type="button" class="toggle-password" onclick="togglePassword('contrasena_actual', 'eye-actual')">
            <i id="eye-actual" class="fas fa-eye"></i>
        </button>
    </div>

    <div class="password-container">
        <input type="password" name="nueva_clave" id="nueva_clave" class="password-input" placeholder="Nueva Contraseña">
        <button type="button" class="toggle-password" onclick="togglePassword('nueva_clave', 'eye-nueva')">
            <i id="eye-nueva" class="fas fa-eye"></i>
        </button>
    </div>

    <div class="password-container">
        <input type="password" name="confirmar_clave" id="confirmar_clave" class="password-input" placeholder="Confirmar Nueva Contraseña">
        <button type="button" class="toggle-password" onclick="togglePassword('confirmar_clave', 'eye-confirmar')">
            <i id="eye-confirmar" class="fas fa-eye"></i>
        </button>
    </div>

    <div class="form-group">
        <button type="submit" class="btn btn-primary" name="actualizar_perfil">Guardar Cambios</button>
    </div>
</form>

<style>
    .content-header {
        margin-bottom: 30px;
    }
    .profile-form {
        max-width: 100%;
        margin: 0 auto;
        padding: 0;
        margin-top: 20px;
    }
    @media (max-width: 768px) {
        .form-row {
            flex-direction: column;
        }
        .form-col {
            width: 100%;
            padding-right: 0;
            padding-left: 0;
        }
    }
    .form-row {
        display: flex;
        flex-wrap: wrap;
        margin-right: -10px;
        margin-left: -10px;
        margin-bottom: 20px;
    }
    .form-col {
        flex: 1;
        padding-right: 10px;
        padding-left: 10px;
        min-width: 200px;
    }
    .form-group {
        margin-bottom: 20px;
        width: 100%;
    }
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #333;
        font-size: 14px;
    }
    .form-group input[type="text"],
    .form-group input[type="email"],
    .form-group input[type="date"],
    .form-group select {
        width: 100%;
        padding: 10px;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 14px;
        box-sizing: border-box;
        font-family: inherit;
        background-color: white;
        color: #333;
        transition: border-color 0.3s ease;
    }
    .form-group input[type="text"]:focus,
    .form-group input[type="email"]:focus,
    .form-group input[type="date"]:focus,
    .form-group select:focus {
        outline: none;
        border-color: #4CAF50;
        box-shadow: 0 0 0 2px rgba(76, 175, 80, 0.1);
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
        padding: 8px;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 14px;
        box-sizing: border-box;
        font-family: inherit;
        background-color: white;
        color: inherit;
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
        -webkit-text-security: none;
    }
    .password-input::-moz-selection {
        background-color: #b4d5fe;
        -webkit-text-security: none;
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
    .profile-form h3 {
        margin: 30px 0 15px 0;
        color: #333;
        font-size: 1.25rem;
        font-weight: 600;
        padding-bottom: 10px;
        border-bottom: 2px solid #e9ecef;
    }
    .btn-primary {
        background-color: #4CAF50;
        color: white;
        padding: 12px 30px;
        border: none;
        border-radius: 4px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.3s ease;
        display: inline-block;
    }
    .btn-primary:hover {
        background-color: #45a049;
    }
    .btn-primary:focus {
        outline: none;
        box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.3);
    }
</style>

<script>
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

    // Remover prefijos automáticamente del campo de teléfono
    document.getElementById('telefono').addEventListener('input', function(e) {
        const telefonoInput = e.target;
        let valor = telefonoInput.value;
        
        // Lista de prefijos posibles
        const prefijos = ['0412', '0422', '0414', '0424', '0416', '0426', '0212'];
        
        // Verificar si el valor comienza con algún prefijo
        for (let prefijo of prefijos) {
            if (valor.startsWith(prefijo)) {
                // Remover el prefijo del valor
                valor = valor.substring(prefijo.length);
                telefonoInput.value = valor;
                break;
            }
        }
    });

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

    document.querySelectorAll('.password-input').forEach(input => {
        input.addEventListener('keydown', function(e) {
            // Detectar Ctrl+C
            if (e.ctrlKey && e.key === 'c') {
                const selectedText = window.getSelection().toString();
                if (selectedText) {
                    navigator.clipboard.writeText(this.value.substring(
                        this.selectionStart,
                        this.selectionEnd
                    )).catch(err => console.error('Error al copiar:', err));
                }
            }
        });
    });

    document.querySelector('form.profile-form').addEventListener('submit', function(e) {
        const contrasenaActual = document.getElementById('contrasena_actual').value.trim();
        const nuevaClave = document.getElementById('nueva_clave').value.trim();
        const confirmarClave = document.getElementById('confirmar_clave').value.trim();
        const todosVacios = !contrasenaActual && !nuevaClave && !confirmarClave;
        
        if (todosVacios) {
            return; 
        }

        if (!contrasenaActual || !nuevaClave || !confirmarClave) {
            e.preventDefault();
            alert('Para cambiar la contraseña, debe completar todos los campos de contraseña. Si no desea cambiar la contraseña, deje todos los campos vacíos.');
            return;
        }

        <?php
        $query = "SELECT clave FROM usuario WHERE correo = ?";
        $stmt = $bd->prepare($query);
        $stmt->execute([$usuario['correo']]);
        $usuario_clave = $stmt->fetch(PDO::FETCH_ASSOC)['clave'];
        ?>
        
        if (nuevaClave !== confirmarClave) {
            e.preventDefault();
            alert('Las nuevas contraseñas no coinciden');
            return;
        }
        
    });

    document.addEventListener('DOMContentLoaded', function() {
        const alertMessage = document.querySelector('.alert');
        if (alertMessage) {
            setTimeout(function() {
                alertMessage.style.transition = 'opacity 0.5s ease-out';
                alertMessage.style.opacity = '0';
                setTimeout(function() {
                    alertMessage.style.display = 'none';
                }, 500);
            }, 3000); 
        }
    });
</script>