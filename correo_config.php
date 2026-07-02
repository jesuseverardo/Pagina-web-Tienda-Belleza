<?php

require_once __DIR__ . '/config.php';

$configuracionCorreo = cargar_configuracion();

define('CORREO_TIENDA', (string) $configuracionCorreo['MAIL_FROM']);
define('NOMBRE_REMITENTE', (string) $configuracionCorreo['MAIL_FROM_NAME']);
define('METODO_CORREO', strtolower((string) $configuracionCorreo['MAIL_METHOD']));
define('SMTP_HOST', (string) $configuracionCorreo['SMTP_HOST']);
define('SMTP_PORT', (int) $configuracionCorreo['SMTP_PORT']);
define('SMTP_SECURE', strtolower((string) $configuracionCorreo['SMTP_SECURE']));
define('SMTP_USUARIO', (string) $configuracionCorreo['SMTP_USER']);
define('SMTP_PASSWORD', (string) $configuracionCorreo['SMTP_PASSWORD']);

