<?php

declare(strict_types=1);

function cargar_configuracion(): array
{
    $configuracion = [
        'DB_HOST' => getenv('DB_HOST') ?: 'localhost',
        'DB_PORT' => getenv('DB_PORT') ?: '3306',
        'DB_NAME' => getenv('DB_NAME') ?: '',
        'DB_USER' => getenv('DB_USER') ?: '',
        'DB_PASSWORD' => getenv('DB_PASSWORD') ?: '',
        'MAIL_METHOD' => getenv('MAIL_METHOD') ?: 'mail',
        'MAIL_FROM' => getenv('MAIL_FROM') ?: 'no-reply@example.com',
        'MAIL_FROM_NAME' => getenv('MAIL_FROM_NAME') ?: 'Tienda de Belleza',
        'SMTP_HOST' => getenv('SMTP_HOST') ?: 'smtp.gmail.com',
        'SMTP_PORT' => getenv('SMTP_PORT') ?: '465',
        'SMTP_SECURE' => getenv('SMTP_SECURE') ?: 'ssl',
        'SMTP_USER' => getenv('SMTP_USER') ?: '',
        'SMTP_PASSWORD' => getenv('SMTP_PASSWORD') ?: '',
    ];

    $archivoLocal = __DIR__ . '/config.local.php';
    if (is_file($archivoLocal)) {
        $configuracionLocal = require $archivoLocal;
        if (!is_array($configuracionLocal)) {
            throw new RuntimeException('config.local.php debe devolver un arreglo.');
        }
        $configuracion = array_merge($configuracion, $configuracionLocal);
    }

    return $configuracion;
}

