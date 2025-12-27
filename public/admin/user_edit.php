<?php
require_once __DIR__ . '/../../api/bootstrap.php';
require_admin();

$id = $_GET['id'] ?? null;
if (!$id) redirect("users.php");

$stmt = db()->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) redirect("users.php");

// UPDATE
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $name  = trim($_POST['name'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $role  = $_POST['role'] ?? $user['role'];
  $pass  = $_POST['password'] ?? '';

  if (!$name || !$email) {
    $msg = "⚠️ Nombre y email obligatorios";
  } else {
    // Si hay clave nueva
    if ($pass) {
      $hash = password_hash($pass, PASSWORD_DEFAULT);
      $st = db()->prepare("UPDATE users SET name=?, email=?, role=?, password_hash=? WHERE id=?");
      $st->execute([$name,$email,$role,$hash,$id]);
    } else {
      $st = db()->prepare("UPDATE users SET name=?, email=?, role=? WHERE id=?");
      $st->execute([$name,$email,$role,$id]);
    }

    redirect("users.php");
  }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Editar usuario</title>
  <link rel="stylesheet" href="assets/admin.css">
</head>
<body>

<?php include __DIR__ . '/partials_admin_nav.php'; ?>

<main class="container">
<h2>Editar usuario (ID <?= $id ?>)</h2>

<?php if(!empty($msg)): ?>
  <p style="color:red"><?= $msg ?></p>
<?php endif; ?>

<form method="post">
  <label>Nombre</label><br>
  <input name="name" value="<?= htmlspecialchars($user['name']) ?>" required><br><br>

  <label>Email</label><br>
  <input name="email" type="email" value="<?= htmlspecialchars($user['email']) ?>" required><br><br>

  <label>Rol</label><br>
  <select name="role">
    <option value="user"     <?= $user['role']=="user" ? "selected":""?>>Usuario</option>
    <option value="business" <?= $user['role']=="business" ? "selected":""?>>Empresa</option>
    <option value="admin"    <?= $user['role']=="admin" ? "selected":""?>>Admin</option>
  </select><br><br>

  <label>Nueva contraseña (opcional)</label><br>
  <input name="password" type="password"><br><br>

  <button>Actualizar</button>
</form>
</main>
</body>
</html>
