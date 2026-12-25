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
if (empty($config['to']) || empty($config['from'])) {
    respond(500, 'error');
}

$headers = implode("\r\n", [
    'From: ' . $config['from'],
    'Reply-To: ' . $email,
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=utf-8',
]);
$subject = '=?UTF-8?B?' . base64_encode('Nowa wiadomość ze strony') . '?=';
$sent = mail($config['to'], $subject, "Name: $name\nEmail: $email\n\n$content\n", $headers);

respond($sent ? 200 : 500, $sent ? 'success' : 'error');
