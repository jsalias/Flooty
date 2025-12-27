<?php
require_once __DIR__ . '/../../api/bootstrap.php';
require_admin();

$msg = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $title = trim($_POST['title'] ?? '');
  $desc  = trim($_POST['description'] ?? '');
  $price = floatval($_POST['price_per_day'] ?? 0);
  $user  = intval($_POST['user_id'] ?? 0);

  if (!$title || !$price || !$user) {
    $msg = "⚠️ Complete título, dueño y precio";
  } else {
    $st = db()->prepare("INSERT INTO listings (title,description,price_per_day,user_id,status) VALUES (?,?,?,?,?)");
    $st->execute([$title,$desc,$price,$user,"active"]);
    redirect("listings.php");
  }
}

$users = db()->query("SELECT id,name FROM users ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Crear anuncio</title>
  <link rel="stylesheet" href="assets/admin.css">
</head>
<body>

<?php include __DIR__ . '/partials_admin_nav.php'; ?>

<main class="container">

<h2>Crear anuncio</h2>

<?php if($msg): ?>
  <p style="color:red"><?= $msg ?></p>
<?php endif; ?>

<form method="post">

  <label>Título *</label><br>
  <input name="title" required><br><br>

  <label>Descripción</label><br>
  <textarea name="description"></textarea><br><br>

  <label>Precio por día (€) *</label><br>
  <input name="price_per_day" type="number" step="0.01" required><br><br>

  <label>Dueño *</label><br>
  <select name="user_id" required>
    <option value="">-- Elegir usuario --</option>
    <?php foreach($users as $u): ?>
      <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['name']) ?></option>
    <?php endforeach; ?>
  </select><br><br>

  <button>Guardar</button>

</form>
</main>
</body>
</html>
