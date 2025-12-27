<?php
require_once __DIR__ . '/../../api/bootstrap.php';
require_admin();

$id = $_GET['id'] ?? null;
if (!$id) redirect("listings.php");

$stmt = db()->prepare("SELECT * FROM listings WHERE id = ?");
$stmt->execute([$id]);
$l = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$l) redirect("listings.php");

$users = db()->query("SELECT id,name FROM users ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

// UPDATE
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $title = trim($_POST['title'] ?? '');
  $desc  = trim($_POST['description'] ?? '');
  $price = floatval($_POST['price_per_day'] ?? 0);
  $user  = intval($_POST['user_id'] ?? 0);
  $status = $_POST['status'] ?? $l['status'];

  if (!$title || !$price || !$user) {
    $msg = "⚠️ Campos obligatorios: título, dueño, precio";
  } else {
    $st = db()->prepare("UPDATE listings SET title=?,description=?,price_per_day=?,user_id=?,status=? WHERE id=?");
    $st->execute([$title,$desc,$price,$user,$status,$id]);
    redirect("listings.php");
  }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Editar anuncio</title>
  <link rel="stylesheet" href="assets/admin.css">
</head>
<body>

<?php include __DIR__ . '/partials_admin_nav.php'; ?>

<main class="container">
<h2>Editar anuncio</h2>

<?php if(!empty($msg)): ?>
  <p style="color:red"><?= $msg ?></p>
<?php endif; ?>

<form method="post">
  <label>Título</label><br>
  <input name="title" value="<?= htmlspecialchars($l['title']) ?>" required><br><br>

  <label>Descripción</label><br>
  <textarea name="description"><?= htmlspecialchars($l['description']) ?></textarea><br><br>

  <label>Precio por día (€)</label><br>
  <input name="price_per_day" type="number" step="0.01" value="<?= $l['price_per_day'] ?>" required><br><br>

  <label>Dueño</label><br>
  <select name="user_id" required>
    <?php foreach($users as $u): ?>
      <option value="<?= $u['id'] ?>" <?= $l['user_id']==$u['id']?"selected":"" ?>>
        <?= htmlspecialchars($u['name']) ?>
      </option>
    <?php endforeach; ?>
  </select><br><br>

  <label>Estado</label><br>
  <select name="status">
    <option value="active"  <?= $l['status']=="active"?"selected":"" ?>>Activo</option>
    <option value="paused"  <?= $l['status']=="paused"?"selected":"" ?>>Pausado</option>
    <option value="deleted" <?= $l['status']=="deleted"?"selected":"" ?>>Eliminado</option>
  </select><br><br>

  <button>Guardar</button>
</form>
</main>
</body>
</html>
