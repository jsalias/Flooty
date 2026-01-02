<?php
require_once __DIR__ . '/../api/bootstrap.php';

$error = null;

if (is_post()) {
  only_post_with_csrf();

  $email = trim($_POST['email'] ?? '');
  $pass  = (string)($_POST['password'] ?? '');

  if ($email === '' || $pass === '') {
    $error = 'Completá email y contraseña.';
  } else {
    if (!login($email, $pass)) {
      $error = 'Email o contraseña incorrectos.';
    } else {
      $go = $_SESSION['redirect_after_login'] ?? base_url('index.php');
      unset($_SESSION['redirect_after_login']);
      redirect($go);
    }
  }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Iniciar sesión — Flooty</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php include __DIR__ . '/partials_nav_login.php'; ?>

<main class="container" style="max-width:520px;margin:24px auto;padding:16px">
  <h1>Iniciar sesión</h1>

  <?php if ($error): ?>
    <div class="alert error">⚠️ <?= sanitize($error) ?></div>
  <?php endif; ?>

  <form method="post" action="<?= base_url('login.php') ?>">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

    <label class="label">Email</label>
    <input class="input" name="email" type="email" required>

    <label class="label">Contraseña</label>
    <input class="input" name="password" type="password" required>

    <button class="btn" style="margin-top:10px" type="submit">Entrar</button>
    <a class="btn ghost" style="margin-top:10px" href="<?= base_url('index.php') ?>">Cancelar</a>

    <p class="muted" style="margin-top:14px">
      ¿No tenés cuenta? <a href="<?= base_url('register.php') ?>">Registrate acá</a>
    </p>
  </form>
</main>
</body>
</html>
