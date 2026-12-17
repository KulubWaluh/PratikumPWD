<?php
if (!isset($register)) {
    header('Location: login.php');
    exit;
}
$title = $register ? 'Buat akun' : 'Masuk';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $title ?> | Perpustakaan</title>
  <link rel="stylesheet" href="style.css">
</head>
<body class="auth">
  <main class="panel">
    <div class="brand">
      <svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
        <path d="M12 6Q7 3 2 5V19Q7 17 12 20Q17 17 22 19V5Q17 3 12 6V20"/>
      </svg>
      Perpustakaan
    </div>
    <h1><?= $title ?></h1>
    <?php if ($message): ?>
      <div role="status" class="alert alert-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div role="alert" class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form class="form" method="post">
      <?php csrfField(); ?>
      <div class="field">
        <label for="username">Nama pengguna</label>
        <input id="username" type="text" name="username" value="<?= htmlspecialchars($username) ?>" autocomplete="username" maxlength="30" required>
      </div>
      <div class="field">
        <label for="password">Kata sandi</label>
        <input id="password" type="password" name="password" autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" required>
        <?php if ($register): ?><small>Minimal 8 karakter</small><?php endif; ?>
      </div>
      <?php if ($register): ?>
        <div class="field">
          <label for="confirm">Konfirmasi kata sandi</label>
          <input id="confirm" type="password" name="confirm" autocomplete="new-password" required>
        </div>
      <?php endif; ?>
      <button class="btn btn-primary"><?= $title ?></button>
    </form>
    <p><?= $register ? 'Sudah punya akun? <a href="login.php">Masuk</a>' : 'Belum punya akun? <a href="register.php">Daftar</a>' ?></p>
  </main>
</body>
</html>
