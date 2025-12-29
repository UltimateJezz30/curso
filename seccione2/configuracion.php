<div class="content-header">
    <h2><i class="fas fa-cog"></i> Configuración</h2>
    <p>Administra tus preferencias y configuraciones</p>
</div>

<div class="config-card">
    <h3>Notificaciones</h3>
    <div class="settings-option">
        <div>
            <strong>Notificaciones por correo</strong>
            <p>Recibe notificaciones sobre tu cuenta por correo electrónico</p>
        </div>
        <label class="switch">
            <input type="checkbox" checked>
            <span class="slider"></span>
        </label>
    </div>
    <div class="settings-option">
        <div>
            <strong>Recordatorios de citas</strong>
            <p>Recibe recordatorios sobre tus próximas citas</p>
        </div>
        <label class="switch">
            <input type="checkbox" checked>
            <span class="slider"></span>
        </label>
    </div>
</div>

<div class="config-card">
    <h3>Privacidad</h3>
    <div class="settings-option">
        <div>
            <strong>Perfil visible</strong>
            <p>Permitir que otros usuarios vean tu perfil</p>
        </div>
        <label class="switch">
            <input type="checkbox">
            <span class="slider"></span>
        </label>
    </div>
</div>

<div class="config-card">
    <h3>Preferencias</h3>
    <div class="settings-option">
        <div>
            <strong>Modo oscuro</strong>
            <p>Cambiar el tema de la aplicación</p>
        </div>
        <label class="switch">
            <input type="checkbox" id="darkModeToggle">
            <span class="slider"></span>
        </label>
    </div>
</div>

<style>
    .config-card {
        background: #fff;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .config-card h3 {
        margin: 0 0 20px 0;
        color: #333;
    }

    .settings-option {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
        padding: 15px;
        background: #f8f9fa;
        border-radius: 6px;
    }

    .settings-option:last-child {
        margin-bottom: 0;
    }

    .settings-option div {
        flex: 1;
    }

    .settings-option strong {
        display: block;
        margin-bottom: 5px;
        color: #495057;
    }

    .settings-option p {
        margin: 0;
        color: #6c757d;
        font-size: 0.9rem;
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

    input:checked + .slider {
        background-color: #4caf50;
    }

    input:focus + .slider {
        box-shadow: 0 0 1px #4caf50;
    }

    input:checked + .slider:before {
        transform: translateX(26px);
    }
</style>

<script>
    const darkModeToggle = document.getElementById('darkModeToggle');
    if (darkModeToggle) {
        darkModeToggle.addEventListener('change', function() {
            if (this.checked) {
                document.body.style.background = '#333';
                document.body.style.color = '#f5f5f5';
                document.querySelector('.content').style.background = '#444';
            } else {
                document.body.style.background = '#f8f9fa';
                document.body.style.color = '#333';
                document.querySelector('.content').style.background = '#fff';
            }
        });
    }
</script>