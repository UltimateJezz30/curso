@echo off
REM Script para configurar la tarea programada en Windows
REM Ejecutar como administrador

echo === CONFIGURACION DE TAREA PROGRAMADA PARA NOTICIAS EAC ===
echo.

REM Obtener la ruta del proyecto
set "PROJECT_PATH=%~dp0.."
set "PROJECT_PATH=%PROJECT_PATH:~0,-1%"

echo Ruta del proyecto: %PROJECT_PATH%
echo.

REM Crear la tarea programada
echo Creando tarea programada...

schtasks /create /tn "EAC Noticias Update" /tr "php %PROJECT_PATH%\scripts\obtener_noticias.php" /sc daily /st 06:00 /f

if %errorlevel% equ 0 (
    echo ✓ Tarea programada creada correctamente
    echo.
    echo La tarea se ejecutará diariamente a las 6:00 AM
    echo.
    echo Para verificar la tarea:
    echo   schtasks /query /tn "EAC Noticias Update"
    echo.
    echo Para ejecutar manualmente:
    echo   schtasks /run /tn "EAC Noticias Update"
    echo.
    echo Para eliminar la tarea:
    echo   schtasks /delete /tn "EAC Noticias Update" /f
) else (
    echo ✗ Error al crear la tarea programada
    echo.
    echo Asegurate de ejecutar este script como administrador
    echo.
    echo Alternativamente, puedes crear la tarea manualmente:
    echo 1. Abre "Programador de tareas" (Task Scheduler)
    echo 2. Crea una tarea basica
    echo 3. Nombre: EAC Noticias Update
    echo 4. Disparador: Diario a las 6:00 AM
    echo 5. Accion: Iniciar programa
    echo    - Programa: php
    echo    - Argumentos: %PROJECT_PATH%\scripts\obtener_noticias.php
    echo    - Directorio de inicio: %PROJECT_PATH%
)

echo.
echo === CONFIGURACION COMPLETADA ===
pause



