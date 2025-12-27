<?php
require_once __DIR__.'/../api/bootstrap.php';
require_login();
$u = current_user();

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect('my-listings.php');

$st = db()->prepare("SELECT * FROM listings WHERE id=? AND user_id=? LIMIT 1");
$st->execute([$id, $u['id']]);
$it = $st->fetch(PDO::FETCH_ASSOC);
if (!$it) redirect('my-listings.php');

$config     = require __DIR__.'/../config/config.php';
$uploadsUrl = $config['app']['uploads_url'];

function img_url(string $path, string $uploadsUrl): string {
  if (strpos($path, 'http') === 0) return $path;
  return rtrim($uploadsUrl,'/').'/'.ltrim($path,'/');
}

$msg = null;

/* =========================
   ACCIÓN RÁPIDA: PAUSAR / ACTIVAR
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['quick_action'] ?? '') === 'toggle_status') {
  if (!csrf_check($_POST['csrf'] ?? '')) {
    $msg = 'CSRF inválido';
  } else {
    $newStatus = ($it['status'] === 'active') ? 'paused' : 'active';
    $up = db()->prepare("UPDATE listings SET status=? WHERE id=? AND user_id=?");
    $up->execute([$newStatus, $id, $u['id']]);
    redirect(base_url('my-listing-edit.php?id='.$id));
  }
}

/* =========================
   ACCIONES SOBRE IMÁGENES
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['img_action'])) {
  if (!csrf_check($_POST['csrf'] ?? '')) {
    $msg = 'CSRF inválido';
  } else {
    $img_id = (int)($_POST['image_id'] ?? 0);
    $action = $_POST['img_action'] ?? '';

    $chk = db()->prepare("
      SELECT li.id
      FROM listing_images li
      JOIN listings l ON l.id = li.listing_id
      WHERE li.id=? AND li.listing_id=? AND l.user_id=?
      LIMIT 1
    ");
    $chk->execute([$img_id, $id, $u['id']]);
    if (!$chk->fetch()) {
      $msg = 'Imagen no válida.';
    } else {
      if ($action === 'set_cover') {
        db()->beginTransaction();
        db()->prepare("UPDATE listing_images SET is_cover=0 WHERE listing_id=?")->execute([$id]);
        db()->prepare("UPDATE listing_images SET is_cover=1 WHERE id=?")->execute([$img_id]);
        db()->commit();
        redirect(base_url('my-listing-edit.php?id='.$id));
      }

      if ($action === 'delete') {
        db()->prepare("DELETE FROM listing_images WHERE id=?")->execute([$img_id]);
        redirect(base_url('my-listing-edit.php?id='.$id));
      }
    }
  }
}

/* =========================
   GUARDAR EDICIÓN
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && !isset($_POST['img_action'])
    && !isset($_POST['quick_action'])) {

  if (!csrf_check($_POST['csrf'] ?? '')) {
    $msg = 'CSRF inválido';
  } else {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price_per_day'] ?? 0);
    $city = trim($_POST['city'] ?? '');
    $status = in_array($_POST['status'] ?? 'active', ['active','paused','deleted'])
      ? $_POST['status']
      : 'active';

    if (!$title || $price <= 0) {
      $msg = 'Título y precio válidos obligatorios';
    } else {
      $up = db()->prepare("
        UPDATE listings
        SET title=?, description=?, price_per_day=?, city=?, status=?
        WHERE id=? AND user_id=?
      ");
      $up->execute([$title,$description,$price,$city,$status,$id,$u['id']]);
      redirect('my-listings.php');
    }
  }
}

/* =========================
   RECARGAR DATOS
========================= */
$st = db()->prepare("SELECT * FROM listings WHERE id=? AND user_id=? LIMIT 1");
$st->execute([$id, $u['id']]);
$it = $st->fetch(PDO::FETCH_ASSOC);

$imgSt = db()->prepare("
  SELECT id, path, is_cover
  FROM listing_images
  WHERE listing_id=?
  ORDER BY is_cover DESC, id ASC
");
$imgSt->execute([$id]);
$images = $imgSt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Editar anuncio</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
.page{max-width:980px;margin:24px auto;padding:16px}
.top{display:flex;gap:12px;justify-content:space-between;flex-wrap:wrap}
.actions{display:flex;gap:10px;flex-wrap:wrap}
.card{border:1px solid #ddd;border-radius:12px;padding:16px;margin-top:16px}
.gallery{display:grid;grid-template-columns:repeat(4,1fr);gap:10px}
@media(max-width:900px){.gallery{grid-template-columns:repeat(2,1fr)}}
.thumb img{width:100%;height:150px;object-fit:cover}
.btn.warn{background:#c07a00; font-family: Poppins, system-ui, -apple-system, sans-; font-size: medium;}
.btn.danger{background:#b11a1a}
.badge{background:#111;color:#fff;font-size:12px;padding:4px 8px;border-radius:999px}
.bot{display: flex; height: 44px; background-color: green; justify-content: center; align-items: center; margin: auto; margin-top: 0px; color: white; }
.bot-guardar{display: inline-blockblock; height: 44px; background-color: green; justify-content: start; align-items: center;  color: white;font-family: Poppins, system-ui, -apple-system, sans-; font-size: medium; }


</style>
</head>
<body>

<?php include __DIR__.'/partials_nav.php'; ?>

<main class="page">
  <div class="top">
    <div>
      <h1>Editar anuncio</h1>
      <p>Estado: <strong><?= sanitize($it['status']) ?></strong></p>
    </div>

    <div class="actions">
      <form method="post" action="<?= base_url('my-listing-edit.php?id='.$id) ?>">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="quick_action" value="toggle_status">
        <?php if($it['status']==='active'): ?>
          <button type="submit" class="btn warn" onclick="return confirm('¿Pausar publicación?')">Pausar</button>
        <?php else: ?>
          <button type="submit" class="btn">Activar</button>
        <?php endif; ?>
      </form>

      <a class="bot" href="<?= base_url('my-listing-images.php?listing_id='.$id) ?>">Imágenes</a>
      <a class="bot" href="<?= base_url('listing.php?id='.$id) ?>">Ver</a>
    </div>
  </div>

  <?php if($msg): ?><div class="alert error"><?= sanitize($msg) ?></div><?php endif; ?>

  <div class="card">
    <h3>Imágenes</h3>
    <?php if($images): ?>
      <div class="gallery">
        <?php foreach($images as $im): ?>
          <div class="thumb">
            <img src="<?= sanitize(img_url($im['path'],$uploadsUrl)) ?>" alt="">
            <?php if($im['is_cover']): ?><span class="badge">Portada</span><?php endif; ?>
            <div style="margin-top:8px;display:flex;gap:8px;flex-wrap:wrap">
              <?php if(!$im['is_cover']): ?>
                <form method="post" action="<?= base_url('my-listing-edit.php?id='.$id) ?>">
                  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                  <input type="hidden" name="img_action" value="set_cover">
                  <input type="hidden" name="image_id" value="<?= (int)$im['id'] ?>">
                  <button type="submit" class="btn small">Portada</button>
                </form>
              <?php endif; ?>

              <form method="post" action="<?= base_url('my-listing-edit.php?id='.$id) ?>" onsubmit="return confirm('¿Eliminar imagen?')">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <input type="hidden" name="img_action" value="delete">
                <input type="hidden" name="image_id" value="<?= (int)$im['id'] ?>">
                <button type="submit" class="btn small danger">Eliminar</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p>No hay imágenes.</p>
    <?php endif; ?>
  </div>

  <div class="card">
    <h3>Datos del anuncio</h3>
    <form method="post" action="<?= base_url('my-listing-edit.php?id='.$id) ?>">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

      <label>Título</label>
      <input name="title" value="<?= sanitize($it['title']) ?>" required>

      <label>Descripción</label>
      <textarea name="description"><?= sanitize($it['description']) ?></textarea>

      <label>Precio por día (€)</label>
      <input type="number" step="0.01" name="price_per_day" value="<?= $it['price_per_day'] ?>" required>

      <label>Ciudad</label>
      <input name="city" value="<?= sanitize($it['city']) ?>">

      <label>Estado</label>
      <select name="status">
        <option value="active" <?= $it['status']==='active'?'selected':'' ?>>Activo</option>
        <option value="paused" <?= $it['status']==='paused'?'selected':'' ?>>Pausado</option>
        <option value="deleted" <?= $it['status']==='deleted'?'selected':'' ?>>Eliminado</option>
      </select>

      <p style="margin-top:12px">
        <button type="submit" class="btn bot-guardar">Guardar</button>
        <a class="btn ghost" href="<?= base_url('my-listings.php') ?>">Cancelar</a>
      </p>
    </form>
  </div>
</main>
</body>
</html>
