<?php
require_once 'session.php';
if (isset($_SESSION['user_id'])) {
    redirect('index.php');
}

$register = true;
$error = '';
$message = '';
$username = trim(filter_input(INPUT_POST, 'username') ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $password = filter_input(INPUT_POST, 'password') ?? '';
    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/D', $username)) {
        $error = 'Gunakan 3–30 huruf, angka, atau garis bawah untuk nama pengguna.';
    } elseif (mb_strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
        $error = 'Gunakan minimal 8 karakter dan maksimal 72 byte untuk kata sandi.';
    } elseif ($password !== filter_input(INPUT_POST, 'confirm')) {
        $error = 'Konfirmasi kata sandi tidak cocok.';
    } else {
        require_once 'koneksi.php';
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('INSERT INTO pengguna (username, password_hash) VALUES (?, ?)');
        $stmt->bind_param('ss', $username, $hash);
        try {
            $stmt->execute();
            $_SESSION['message'] = 'Akun berhasil dibuat. Silakan masuk.';
            redirect('login.php');
        } catch (mysqli_sql_exception $exception) {
            if ($exception->getCode() !== 1062) {
                throw $exception;
            }
            $error = 'Nama pengguna sudah terdaftar.';
        }
    }
}

require 'form-akun.php';
