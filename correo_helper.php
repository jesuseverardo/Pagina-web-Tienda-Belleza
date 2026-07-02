<?php
require_once "correo_config.php";

function codificar_asunto($asunto) {
    return '=?UTF-8?B?' . base64_encode($asunto) . '?=';
}

function crear_mensaje_mime($destino, $asunto, $html, $textoPlano = '') {
    if ($textoPlano === '') {
        $textoPlano = strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $html));
    }

    $limite = 'TB_' . bin2hex(random_bytes(16));
    $asuntoCodificado = codificar_asunto($asunto);

    $headers = "From: " . NOMBRE_REMITENTE . " <" . CORREO_TIENDA . ">\r\n";
    $headers .= "Reply-To: " . CORREO_TIENDA . "\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: multipart/alternative; boundary=\"$limite\"\r\n";

    $body = "--$limite\r\n";
    $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $body .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    $body .= $textoPlano . "\r\n\r\n";
    $body .= "--$limite\r\n";
    $body .= "Content-Type: text/html; charset=UTF-8\r\n";
    $body .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    $body .= $html . "\r\n\r\n";
    $body .= "--$limite--\r\n";

    return [$asuntoCodificado, $headers, $body];
}

function enviar_correo_tienda($destino, $asunto, $html, $textoPlano = '') {
    if (!filter_var($destino, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    if (defined('METODO_CORREO') && METODO_CORREO === 'smtp') {
        $enviadoSMTP = enviar_correo_smtp($destino, $asunto, $html, $textoPlano);
        if ($enviadoSMTP) {
            return true;
        }
        // Si falla SMTP, se intenta mail() como respaldo.
    }

    list($asuntoCodificado, $headers, $body) = crear_mensaje_mime($destino, $asunto, $html, $textoPlano);
    return @mail($destino, $asuntoCodificado, $body, $headers);
}

function smtp_leer($socket) {
    $respuesta = '';
    while ($linea = fgets($socket, 515)) {
        $respuesta .= $linea;
        if (strlen($linea) >= 4 && $linea[3] === ' ') {
            break;
        }
    }
    return $respuesta;
}

function smtp_comando($socket, $comando, $codigosEsperados = []) {
    if ($comando !== null) {
        fwrite($socket, $comando . "\r\n");
    }
    $respuesta = smtp_leer($socket);
    $codigo = intval(substr($respuesta, 0, 3));
    return in_array($codigo, $codigosEsperados, true);
}

function enviar_correo_smtp($destino, $asunto, $html, $textoPlano = '') {
    if (!defined('SMTP_USUARIO') || SMTP_USUARIO === '' || !defined('SMTP_PASSWORD') || SMTP_PASSWORD === '') {
        return false;
    }

    $host = SMTP_HOST;
    $puerto = SMTP_PORT;
    $socketHost = ((defined('SMTP_SECURE') && SMTP_SECURE === 'ssl') ? 'ssl://' : '') . $host;

    $errno = 0;
    $errstr = '';
    $socket = @fsockopen($socketHost, $puerto, $errno, $errstr, 20);
    if (!$socket) {
        return false;
    }

    stream_set_timeout($socket, 20);

    if (!smtp_comando($socket, null, [220])) { fclose($socket); return false; }
    $nombreServidor = isset($_SERVER['SERVER_NAME'])
        ? preg_replace('/[^a-z0-9.-]/i', '', (string) $_SERVER['SERVER_NAME'])
        : 'localhost';
    if ($nombreServidor === '') { $nombreServidor = 'localhost'; }
    if (!smtp_comando($socket, 'EHLO ' . $nombreServidor, [250])) { fclose($socket); return false; }
    if (!smtp_comando($socket, 'AUTH LOGIN', [334])) { fclose($socket); return false; }
    if (!smtp_comando($socket, base64_encode(SMTP_USUARIO), [334])) { fclose($socket); return false; }
    if (!smtp_comando($socket, base64_encode(SMTP_PASSWORD), [235])) { fclose($socket); return false; }
    if (!smtp_comando($socket, 'MAIL FROM:<' . SMTP_USUARIO . '>', [250])) { fclose($socket); return false; }
    if (!smtp_comando($socket, 'RCPT TO:<' . $destino . '>', [250, 251])) { fclose($socket); return false; }
    if (!smtp_comando($socket, 'DATA', [354])) { fclose($socket); return false; }

    list($asuntoCodificado, $headers, $body) = crear_mensaje_mime($destino, $asunto, $html, $textoPlano);

    $mensaje = "To: <$destino>\r\n";
    $mensaje .= "Subject: $asuntoCodificado\r\n";
    $mensaje .= $headers . "\r\n";
    $mensaje .= $body . "\r\n.";

    if (!smtp_comando($socket, $mensaje, [250])) { fclose($socket); return false; }
    smtp_comando($socket, 'QUIT', [221]);
    fclose($socket);
    return true;
}
?>
