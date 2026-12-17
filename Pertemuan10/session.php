<?php
if (PHP_SAPI === 'cli-server') {
    session_save_path(sys_get_temp_dir());
}
session_name('PERPUS10');
session_start([
    'use_strict_mode' => true,
    'use_only_cookies' => true,
    'cookie_httponly' => true,
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'cookie_samesite' => 'Lax',
]);

function redirect(string $page): void
{
    header('Location: ' . $page, true, 303);
    exit;
}

$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

function csrfField(): void
{
    echo '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function checkCsrf(): void
{
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
        http_response_code(403);
        exit('Formulir sudah tidak berlaku. Muat ulang halaman dan coba lagi.');
    }
}
