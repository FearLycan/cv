<?php

header('Content-Type: application/json; charset=utf-8');

function respond($code, $status)
{
    http_response_code($code);
    echo json_encode(['status' => $status]);
    exit;
}

function field($key)
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, 'error');
}

// honeypot: people never see this field
if (field('url') !== '') {
    respond(200, 'success');
}

$name = preg_replace('/[\r\n]+/', ' ', field('name'));
$email = filter_var(field('email'), FILTER_VALIDATE_EMAIL);
$content = field('content');

if (strlen($name) < 2 || strlen($name) > 400 || !$email || strlen($content) < 10 || strlen($content) > 20000) {
    respond(422, 'invalid');
}

// config.local.php is not in the repository, see config.example.php
$configFile = __DIR__ . '/config.local.php';
$config = is_file($configFile) ? require $configFile : [];
foreach (['to', 'from', 'host', 'password'] as $key) {
    if (!is_array($config) || empty($config[$key])) {
        error_log("Contact form: \"$key\" is not set in config.local.php");
        respond(500, 'not_configured');
    }
}

try {
    send_smtp($config, $email, 'Nowa wiadomość ze strony', "Name: $name\nEmail: $email\n\n$content\n");
} catch (RuntimeException $e) {
    error_log('Contact form: ' . $e->getMessage());
    respond(500, 'mail_failed');
}

respond(200, 'success');

// Sends one plain-text message through an authenticated mailbox (SMTP over TLS).
function send_smtp(array $config, $replyTo, $subject, $text)
{
    $port = isset($config['port']) ? (int) $config['port'] : 465;
    $socket = @stream_socket_client("ssl://{$config['host']}:$port", $errno, $error, 15);
    if (!$socket) {
        throw new RuntimeException("cannot connect to the mail server: $error");
    }
    stream_set_timeout($socket, 15);

    $command = function ($line, $expected, $label) use ($socket) {
        if ($line !== null) {
            fwrite($socket, $line . "\r\n");
        }
        do {
            $reply = fgets($socket, 1024);
        } while ($reply !== false && isset($reply[3]) && $reply[3] === '-');
        if ($reply === false || (int) $reply !== $expected) {
            throw new RuntimeException("$label refused: " . trim((string) $reply));
        }
    };

    $headers = [
        'Date: ' . date('r'),
        'From: <' . $config['from'] . '>',
        'To: <' . $config['to'] . '>',
        'Reply-To: <' . $replyTo . '>',
        'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . substr(strrchr($config['from'], '@'), 1) . '>',
        'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=utf-8',
        'Content-Transfer-Encoding: base64',
    ];
    $body = implode("\r\n", $headers) . "\r\n\r\n" . rtrim(chunk_split(base64_encode($text)));

    $command(null, 220, 'connection');
    $command('EHLO bronczyk.pl', 250, 'EHLO');
    $command('AUTH LOGIN', 334, 'login');
    $command(base64_encode($config['from']), 334, 'login');
    $command(base64_encode($config['password']), 235, 'login');
    $command("MAIL FROM:<{$config['from']}>", 250, 'sender');
    $command("RCPT TO:<{$config['to']}>", 250, 'recipient');
    $command('DATA', 354, 'message');
    $command($body . "\r\n.", 250, 'message');
    fwrite($socket, "QUIT\r\n");
    fclose($socket);
}
