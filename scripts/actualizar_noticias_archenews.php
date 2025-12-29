<?php
/**
 * Script para actualizar noticias de Archenews en segundo plano
 * Este script se ejecuta automáticamente cuando el caché está cerca de expirar
 */

require_once __DIR__ . "/../modelo/conexion.php";
require_once __DIR__ . "/../includes/obtener_noticias_dinamicas.php";

try {
    $noticias_dinamicas = new NoticiasDinamicas();
    // Forzar actualización limpiando el caché primero
    $noticias_dinamicas->limpiarCache();
    // Obtener noticias (esto actualizará el caché)
    $noticias_dinamicas->obtenerNoticiasParaMostrar(20);
    error_log("Noticias de Archenews actualizadas exitosamente");
} catch (Exception $e) {
    error_log("Error al actualizar noticias de Archenews: " . $e->getMessage());
}
