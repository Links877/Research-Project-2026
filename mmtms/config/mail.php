<?php
require_once __DIR__ . '/db.php';

$stored = get_app_settings($conn);

function app_setting($stored, $key, $default = null) {
    return isset($stored[$key]) && $stored[$key] !== '' ? $stored[$key] : $default;
}

// SMTP email settings for password reset notifications.
// These values may be managed from the admin Email Settings page.
define('MAIL_FROM', app_setting($stored, 'mail_from', 'no-reply@mmtms.co.ke'));
define('MAIL_FROM_NAME', app_setting($stored, 'mail_from_name', 'MMTMS'));
define('SMTP_HOST', app_setting($stored, 'smtp_host', 'smtp.example.com'));
define('SMTP_PORT', (int) app_setting($stored, 'smtp_port', 587));
define('SMTP_USER', app_setting($stored, 'smtp_user', 'your-smtp-username'));
define('SMTP_PASS', app_setting($stored, 'smtp_pass', 'your-smtp-password'));
define('SMTP_SECURE', app_setting($stored, 'smtp_secure', 'tls')); // valid values: '', 'tls', 'ssl'
define('MAIL_DEBUG', app_setting($stored, 'mail_debug', '0') === '1');

function send_email($to, $subject, $htmlBody, $plainBody = null) {
    if ($plainBody === null) {
        $plainBody = strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $htmlBody));
    }

    if (SMTP_HOST) {
        return send_smtp_email($to, $subject, $htmlBody, $plainBody);
    }

    $headers = [];
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-type: text/html; charset=UTF-8';
    $headers[] = sprintf('From: %s <%s>', MAIL_FROM_NAME, MAIL_FROM);
    $headers[] = 'Reply-To: ' . MAIL_FROM;
    return mail($to, $subject, $htmlBody, implode("\r\n", $headers));
}

function send_smtp_email($to, $subject, $htmlBody, $plainBody) {
    $remote = SMTP_HOST;
    $port = SMTP_PORT;
    $sec = strtolower(SMTP_SECURE);
    $transport = $sec === 'ssl' ? 'ssl://' . $remote : $remote;
    $timeout = 30;

    $socket = fsockopen($transport, $port, $errno, $errstr, $timeout);
    if (!$socket) {
        return false;
    }

    $response = smtp_get_response($socket);
    if (substr($response, 0, 3) !== '220') {
        fclose($socket);
        return false;
    }

    if (smtp_command($socket, 'EHLO ' . gethostname(), 250) === false) {
        fclose($socket);
        return false;
    }

    if ($sec === 'tls') {
        if (smtp_command($socket, 'STARTTLS', 220) === false) {
            fclose($socket);
            return false;
        }
        if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($socket);
            return false;
        }
        if (smtp_command($socket, 'EHLO ' . gethostname(), 250) === false) {
            fclose($socket);
            return false;
        }
    }

    if (smtp_command($socket, 'AUTH LOGIN', 334) === false
        || smtp_command($socket, base64_encode(SMTP_USER), 334) === false
        || smtp_command($socket, base64_encode(SMTP_PASS), 235) === false
        || smtp_command($socket, 'MAIL FROM:<' . MAIL_FROM . '>', 250) === false
        || smtp_command($socket, 'RCPT TO:<' . $to . '>', 250) === false
        || smtp_command($socket, 'DATA', 354) === false) {
        fclose($socket);
        return false;
    }

    $boundary = '----=_Part_' . md5(uniqid('', true));
    $messageHeaders = [];
    $messageHeaders[] = 'From: ' . MAIL_FROM_NAME . ' <' . MAIL_FROM . '>';
    $messageHeaders[] = 'To: ' . $to;
    $messageHeaders[] = 'Subject: ' . $subject;
    $messageHeaders[] = 'MIME-Version: 1.0';
    $messageHeaders[] = 'Content-Type: multipart/alternative; boundary="' . $boundary . '"';
    $messageHeaders[] = '';
    $messageHeaders[] = '--' . $boundary;
    $messageHeaders[] = 'Content-Type: text/plain; charset=UTF-8';
    $messageHeaders[] = 'Content-Transfer-Encoding: 7bit';
    $messageHeaders[] = '';
    $messageHeaders[] = $plainBody;
    $messageHeaders[] = '';
    $messageHeaders[] = '--' . $boundary;
    $messageHeaders[] = 'Content-Type: text/html; charset=UTF-8';
    $messageHeaders[] = 'Content-Transfer-Encoding: 7bit';
    $messageHeaders[] = '';
    $messageHeaders[] = $htmlBody;
    $messageHeaders[] = '';
    $messageHeaders[] = '--' . $boundary . '--';
    $messageHeaders[] = '';
    $messageHeaders[] = '.';

    fwrite($socket, implode("\r\n", $messageHeaders) . "\r\n");
    $response = smtp_get_response($socket);
    if (substr($response, 0, 3) !== '250') {
        fclose($socket);
        return false;
    }

    smtp_command($socket, 'QUIT', 221);
    fclose($socket);
    return true;
}

function smtp_command($socket, $command, $expectedCode = null) {
    fwrite($socket, $command . "\r\n");
    $response = smtp_get_response($socket);
    if ($expectedCode !== null && substr($response, 0, 3) !== (string)$expectedCode) {
        return false;
    }
    return $response;
}

function smtp_get_response($socket) {
    $response = '';
    while (($line = fgets($socket, 515)) !== false) {
        $response .= $line;
        if (isset($line[3]) && $line[3] === ' ') {
            break;
        }
    }
    return trim($response);
}
