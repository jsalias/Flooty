<?php
require_once __DIR__ . '/../api/bootstrap.php';
require_login();

require_once __DIR__ . '/../api/uploads.php';
require_once __DIR__ . '/../api/listings.php';

$cats = db()->query('SELECT id,name FROM categories ORDER BY name')->fetchAll(PDO::FETCH_ASSOC) ?: [];

$msg = '';
if (is_post()) {
  if (!csrf_check($_POST['csrf'] ?? '')) {
    $msg = 'CSRF inválido';
  } else {
    $res = create_listing($_POST, $_FILES);
    if (!empty($res['ok'])) {
      redirect(base_url('listing.php?id=' . (int)$res['id']));
    } else {
      // Mostrar error real si viene desde create_listing
      $msg = !empty($res['error']) ? $res['error'] : 'Ocurrió un error al crear el anuncio';
    }
  }
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Publicar — Footy</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php include __DIR__.'/partials_nav.php'; ?>

<main class="container">
  <h2>Publicá tu objeto</h2>

  <?php if($msg): ?>
    <p class="alert error"><?= sanitize($msg) ?></p>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

    <label class="label">Título *</label>
    <input class="input" name="title" required>

    <label class="label">Descripción</label>
    <textarea class="input" name="description" rows="4"></textarea>

    <div class="form-row">
      <div>
        <label class="label">Categoría</label>
        <select name="category_id" class="input">
          <option value="">Elegí una</option>
          <?php foreach($cats as $c): ?>
            <option value="<?= (int)$c['id'] ?>"><?= sanitize($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="label">Precio por día (€) *</label>
        <input class="input" type="number" step="0.01" min="0" name="price_per_day" required>
      </div>
    </div>

    <div class="form-row">
      <div>
        <label class="label">Fianza (€)</label>
        <input class="input" type="number" step="0.01" min="0" name="deposit">
      </div>
      <div>
        <label class="label">Ciudad</label>
        <input class="input" name="city" placeholder="Málaga">
      </div>
    </div>

    <label class="label">Dirección (opcional)</label>
    <input class="input" name="address" placeholder="Calle, número, piso...">

    <!-- Si más adelante querés capturar lat/lng, podés agregar inputs hidden -->
    <!--
    <input type="hidden" name="lat" id="lat">
    <input type="hidden" name="lng" id="lng">
    -->

    <label class="label">Imágenes (hasta 5) — JPG/PNG/WebP (máx 5 MB c/u)</label>
    <input class="input" type="file" name="images[]" multiple accept="image/*" onchange="previewImages(this)">
    <div id="preview" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:10px;margin:10px 0"></div>

    <button class="btn">Publicar</button>
    <a class="btn ghost" href="<?= base_url('index.php') ?>">Cancelar</a>
  </form>
</main>

<script>
function previewImages(input){
  const cont = document.getElementById('preview');
  cont.innerHTML = '';
  if(!input.files) return;
  [...input.files].slice(0,5).forEach(file => {
    const okType = ['image/jpeg','image/png','image/webp'].includes(file.type);
    if(!okType) return;
    const url = URL.createObjectURL(file);
    const wrap = document.createElement('div');
    wrap.style.border='1px solid #eee';
    wrap.style.borderRadius='10px';
    wrap.style.overflow='hidden';
    wrap.innerHTML = '<img src="'+url+'" style="width:100%;height:120px;object-fit:cover">';
    cont.appendChild(wrap);
  });
}
</script>

<script src="assets/js/app.js"></script>
</body>
</html>
