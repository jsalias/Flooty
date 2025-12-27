<?php
require_once __DIR__.'/../api/bootstrap.php';
require_login();
$u = current_user();

$listing_id = intval($_GET['listing_id'] ?? 0);
if (!$listing_id) redirect('my-listings.php');

// Verifico propiedad del anuncio
$st = db()->prepare("SELECT id, title FROM listings WHERE id=? AND user_id=?");
$st->execute([$listing_id, $u['id']]);
$listing = $st->fetch(PDO::FETCH_ASSOC);
if(!$listing) redirect('my-listings.php');

// Obtener imágenes
$imgs = db()->prepare("SELECT id, path, is_cover FROM listing_images WHERE listing_id=? ORDER BY is_cover DESC, id DESC");
$imgs->execute([$listing_id]);
$images = $imgs->fetchAll(PDO::FETCH_ASSOC);

$config = require __DIR__ . '/../config/config.php';
$uploadsUrl = $config['app']['uploads_url'];

// Mensajes que devuelve el upload
$msg = $_GET['msg'] ?? '';
$err = $_GET['err'] ?? '';
?>
<!doctype html><html lang="es"><head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Imágenes — <?= sanitize($listing['title']) ?></title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
.gallery{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:12px}
.thumb{border:1px solid #eee;border-radius:10px;background:#fff;overflow:hidden}
.thumb img{width:100%;height:140px;object-fit:cover;display:block}
.thumb .actions{display:flex;gap:8px;justify-content:space-between;padding:8px;flex-wrap:wrap}
.cover{display:inline-block;font-size:12px;background:#eef6ff;border:1px solid #cfe3ff;color:#0f4da2;padding:4px 8px;border-radius:999px}
.alert{padding:10px;border-radius:10px;border:1px solid #ddd;background:#fff;margin:10px 0}
.alert.error{background:#ffecec;border-color:#f5aca6}
</style>
</head><body>
<header class="header"><div class="container nav">
  <a class="brand" href="<?= base_url('index.php')?>"><span class="logo"></span><strong>Flooty</strong></a>
  <nav class="actions">
    <a class="btn ghost" href="<?= base_url('my-listings.php')?>">Mis anuncios</a>
    <a class="btn ghost" href="<?= base_url('logout.php')?>">Salir</a>
  </nav>
</div></header>

<main class="container">
  <h1>Imágenes — <?= sanitize($listing['title']) ?></h1>

  <div class="alert">Formatos permitidos: JPG/PNG/WebP. Máx 5 MB por archivo.</div>

  <?php if($err): ?>
    <div class="alert error">⚠️ <?= sanitize($err) ?></div>
  <?php elseif($msg): ?>
    <div class="alert">✅ <?= sanitize($msg) ?></div>
  <?php endif; ?>

  <!-- Subida -->
  <form method="post" action="my-listing-image-upload.php" enctype="multipart/form-data" class="mb-3">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="listing_id" value="<?= (int)$listing_id ?>">

    <label class="label">Añadir imágenes</label>
    <input type="file" name="images[]" accept="image/*" multiple required>

    <p class="mt-2">
      <button class="btn" type="submit">Subir</button>
      <a class="btn ghost" href="my-listings.php">Volver</a>
    </p>
  </form>

  <!-- Galería -->
  <?php if(!$images): ?>
    <div class="alert">No hay imágenes para este anuncio.</div>
  <?php else: ?>
  <div class="gallery">
    <?php foreach($images as $im):
      $url = (strpos($im['path'],'http')===0) ? $im['path'] : $uploadsUrl.'/'.$im['path'];
    ?>
      <div class="thumb">
        <img src="<?= sanitize($url) ?>" alt="">
        <div class="actions">
          <?php if($im['is_cover']): ?>
            <span class="cover">Portada</span>
          <?php else: ?>
            <a class="btn ghost" href="my-listing-image-cover.php?id=<?= (int)$im['id'] ?>&listing_id=<?= (int)$listing_id ?>">Hacer portada</a>
          <?php endif; ?>
          <a class="btn danger" href="my-listing-image-delete.php?id=<?= (int)$im['id'] ?>&listing_id=<?= (int)$listing_id ?>" onclick="return confirm('¿Eliminar imagen?')">Eliminar</a>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</main>
</body></html>
