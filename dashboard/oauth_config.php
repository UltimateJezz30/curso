<?php

if (file_exists(__DIR__ . '/../config_produccion.php')) {
    require_once(__DIR__ . '/../config_produccion.php');
}

// ID de la aplicación registrada en Azure AD
// Si está definido en config_produccion.php, usa ese valor, sino usa el de desarrollo
if (defined('MICROSOFT_CLIENT_ID')) {
    // Ya está definido en config_produccion.php
} else {
    define('MICROSOFT_CLIENT_ID', 'TU_MICROSOFT_CLIENT_ID_AQUI');
}

// Secreto del cliente (debes obtenerlo del portal de Azure)
// Si está definido en config_produccion.php, usa ese valor, sino usa el de desarrollo
if (defined('MICROSOFT_CLIENT_SECRET')) {
    // Ya está definido en config_produccion.php
} else {
    define('MICROSOFT_CLIENT_SECRET', 'TU_MICROSOFT_CLIENT_SECRET_AQUI');
}

// URI de redirección configurada en Azure AD
// Usa la configuración de producción si está disponible, sino usa localhost
if (defined('OAUTH_REDIRECT_MICROSOFT')) {
    define('MICROSOFT_REDIRECT_URI', OAUTH_REDIRECT_MICROSOFT);
} else {
    define('MICROSOFT_REDIRECT_URI', 'http://localhost/curso/dashboard/oauth_callback.php');
}

// Tenant ID (Id. de directorio) - Opcional
// Si está definido, usará el tenant específico, sino usará '/common/' para permitir cuentas personales y corporativas
$microsoft_tenant = defined('MICROSOFT_TENANT_ID') ? MICROSOFT_TENANT_ID : 'common';

define('MICROSOFT_SCOPES', [
    'https://graph.microsoft.com/User.Read',
    'openid',
    'profile',
    'email'
]);

define('MICROSOFT_GRAPH_BASE_URL', 'https://graph.microsoft.com/v1.0');

define('MICROSOFT_AUTH_URL', 'https://login.microsoftonline.com/' . $microsoft_tenant . '/oauth2/v2.0/authorize');

define('MICROSOFT_TOKEN_URL', 'https://login.microsoftonline.com/' . $microsoft_tenant . '/oauth2/v2.0/token');

// ID de la aplicación registrada en Google Cloud Console
// Primero verifica si está definido en config_produccion.php
if (defined('GOOGLE_CLIENT_ID')) {
    // Ya está definido en config_produccion.php
} else {
    define('GOOGLE_CLIENT_ID', 'TU_GOOGLE_CLIENT_ID_AQUI');
}

// Secreto del cliente de Google (debes obtenerlo del Google Cloud Console)
// Primero verifica si está definido en config_produccion.php
if (defined('GOOGLE_CLIENT_SECRET')) {
    // Ya está definido en config_produccion.php
} else {
    define('GOOGLE_CLIENT_SECRET', 'TU_GOOGLE_CLIENT_SECRET_AQUI');
}

// URI de redirección para Google OAuth
// Usa la configuración de producción si está disponible, sino usa localhost
if (defined('OAUTH_REDIRECT_GOOGLE')) {
    define('GOOGLE_REDIRECT_URI', OAUTH_REDIRECT_GOOGLE);
} else {
    define('GOOGLE_REDIRECT_URI', 'http://localhost/curso/dashboard/oauth_callback_google.php');
}

define('GOOGLE_SCOPES', [
    'https://www.googleapis.com/auth/userinfo.profile',
    'https://www.googleapis.com/auth/userinfo.email'
]);

define('GOOGLE_API_BASE_URL', 'https://people.googleapis.com/v1');

define('GOOGLE_AUTH_URL', 'https://accounts.google.com/o/oauth2/v2/auth');

define('GOOGLE_TOKEN_URL', 'https://oauth2.googleapis.com/token');

define('GOOGLE_USER_INFO_URL', 'https://www.googleapis.com/oauth2/v2/userinfo');

// Configuración de OAuth - Yahoo
// Primero verifica si está definido en config_produccion.php
if (defined('YAHOO_CLIENT_ID')) {
    // Ya está definido en config_produccion.php
} else {
    define('YAHOO_CLIENT_ID', 'TU_YAHOO_CLIENT_ID_AQUI');
}

// Secreto del cliente de Yahoo (debes obtenerlo del Yahoo Developer Network)
// Primero verifica si está definido en config_produccion.php
if (defined('YAHOO_CLIENT_SECRET')) {
    // Ya está definido en config_produccion.php
} else {
    define('YAHOO_CLIENT_SECRET', 'TU_YAHOO_CLIENT_SECRET_AQUI');
}

// URI de redirección para Yahoo OAuth
// Usa la configuración de producción si está disponible, sino usa localhost
if (defined('OAUTH_REDIRECT_YAHOO')) {
    define('YAHOO_REDIRECT_URI', OAUTH_REDIRECT_YAHOO);
} else {
    define('YAHOO_REDIRECT_URI', 'http://localhost/curso/dashboard/oauth_callback_yahoo.php');
}

define('YAHOO_SCOPES', [
    'openid',
    'profile',
    'email'
]);

define('YAHOO_AUTH_URL', 'https://api.login.yahoo.com/oauth2/request_auth');

define('YAHOO_TOKEN_URL', 'https://api.login.yahoo.com/oauth2/get_token');

define('YAHOO_USER_INFO_URL', 'https://api.login.yahoo.com/openid/v1/userinfo');

// Configuración de OAuth - LinkedIn
// Primero verifica si está definido en config_produccion.php
if (defined('LINKEDIN_CLIENT_ID')) {
    // Ya está definido en config_produccion.php
} else {
    define('LINKEDIN_CLIENT_ID', 'TU_LINKEDIN_CLIENT_ID_AQUI');
}

// Secreto del cliente de LinkedIn (debes obtenerlo del LinkedIn Developer Portal)
// Primero verifica si está definido en config_produccion.php
if (defined('LINKEDIN_CLIENT_SECRET')) {
    // Ya está definido en config_produccion.php
} else {
    define('LINKEDIN_CLIENT_SECRET', 'TU_LINKEDIN_CLIENT_SECRET_AQUI');
}

// URI de redirección para LinkedIn OAuth
// Usa la configuración de producción si está disponible, sino usa localhost
if (defined('OAUTH_REDIRECT_LINKEDIN')) {
    define('LINKEDIN_REDIRECT_URI', OAUTH_REDIRECT_LINKEDIN);
} else {
    define('LINKEDIN_REDIRECT_URI', 'http://localhost/curso/dashboard/oauth_callback_linkedin.php');
}

define('LINKEDIN_SCOPES', [
    'openid',
    'profile',
    'email'
]);

define('LINKEDIN_AUTH_URL', 'https://www.linkedin.com/oauth/v2/authorization');

define('LINKEDIN_TOKEN_URL', 'https://www.linkedin.com/oauth/v2/accessToken');

define('LINKEDIN_USER_INFO_URL', 'https://api.linkedin.com/v2/userinfo');

?>
