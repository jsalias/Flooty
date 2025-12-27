<?php
require_once __DIR__.'/../api/bootstrap.php';
require_login();
$u = current_user();

$msg = null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $title = trim($_POST['title'] ?? '');
  $description = trim($_POST['description'] ?? '');
  $price = floatval($_POST['price_per_day'] ?? 0);
  $city = trim($_POST['city'] ?? '');
  if(!$title || $price<=0){ $msg = 'Título y precio por día son obligatorios'; }
  else{
    $st = db()->prepare("INSERT INTO listings (user_id,title,description,price_per_day,city,status) VALUES (?,?,?,?,?,?)");
    $st->execute([$u['id'],$title,$description,$price,$city,'active']);
    redirect('my-listings.php');
  }
}
?>
<!doctype html><html lang="es"><head>
<meta charset="utf-8"><title>Crear anuncio</title>
<link rel="stylesheet" href="assets/css/style.css">
</head><body>
<main class="container">
  <h1>Crear anuncio</h1>
  <?php if($msg): ?><div class="alert error"><?= sanitize($msg) ?></div><?php endif; ?>
  <form method="post">
    <label>Título *</label>
    <input name="title" required>
    <label>Descripción</label>
    <textarea name="description"></textarea>
    <div class="form-row">
      <div>
        <label>Precio por día (€) *</label>
        <input name="price_per_day" type="number" step="0.01" required>
      </div>
      <div>
        <label>Ciudad</label>
        <input name="city">
      </div>
    </div>
    <button class="btn">Guardar</button>
    <a class="btn ghost" href="my-listings.php">Cancelar</a>
  </form>
</main>
</body></html>
