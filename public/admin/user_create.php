<?php
require_once __DIR__ . '/../../api/bootstrap.php';
require_admin();

$msg = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $name  = trim($_POST['name'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $role  = $_POST['role'] ?? 'user';
  $pass  = $_POST['password'] ?? '';

  if (!$name || !$email || !$pass) {
    $msg = "⚠️ Complete todos los campos";
  } else {
    $hash = password_hash($pass, PASSWORD_DEFAULT);
    $st = db()->prepare("INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,?)");
    $st->execute([$name,$email,$hash,$role]);
    redirect("users.php");
  }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Crear usuario</title>
  <link rel="stylesheet" href="assets/admin.css">
</head>
<body>

<?php include __DIR__ . '/partials_admin_nav.php'; ?>

<main class="container">
<h2>Crear usuario</h2>

<?php if($msg): ?>
  <p style="color:red"><?= $msg ?></p>
<?php endif; ?>

<form method="post">
  <label>Nombre</label><br>
  <input type="text" name="name" required><br><br>

  <label>Email</label><br>
  <input name="email" type="email" required><br><br>

  <label>Rol</label><br>
  <select name="role">
    <option value="user">Usuario</option>
    <option value="business">Empresa</option>
    <option value="admin">Admin</option>
  </select><br><br>

  <label>Contraseña</label><br>
  <input name="password" type="password" required><br><br>

  <button class="btn ghost">Guardar</button>
  <a class="btn ghost" href="<?= base_url('admin/users.php') ?>">Cancelar</a>
</form>
</main>
</body>
</html>
