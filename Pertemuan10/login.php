<?php
require_once 'session.php';
if (isset($_SESSION['user_id'])) {
    redirect('index.php');
}

$register = false;
$error = '';
$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);
$username = trim(filter_input(INPUT_POST, 'username') ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    require_once 'koneksi.php';
    $password = filter_input(INPUT_POST, 'password') ?? '';
    $stmt = $conn->prepare('SELECT id, username, password_hash FROM pengguna WHERE username = ?');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION = [
            'user_id' => $user['id'],
            'username' => $user['username'],
        ];
        redirect('index.php');
    }
    $error = 'Nama pengguna atau kata sandi salah.';
}

require 'form-akun.php';
