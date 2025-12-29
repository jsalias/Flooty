<?php
require_once __DIR__ . '/../api/bootstrap.php';
require_once __DIR__ . '/../api/listings.php';

$q    = trim($_GET['q'] ?? '');
$city = trim($_GET['city'] ?? '');

$config     = require __DIR__ . '/../config/config.php';
$uploadsUrl = rtrim((string)($config['app']['uploads_url'] ?? ''), '/');

try {
  // search_listings ya filtra status='active'
  $rows = search_listings($q !== '' ? $q : null, null, $city !== '' ? $city : null);
} catch (Throwable $e) {
  // Para que NUNCA quede blanco
  http_response_code(500);
  echo "<pre style='padding:12px;background:#fee;border:1px solid #f99'>";
  echo "Error en listings.php:\n";
  echo htmlspecialchars($e->getMessage()) . "\n\n";
  echo htmlspecialchars($e->getFile()) . ":" . (int)$e->getLine();
  echo "</pre>";
  exit;
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Resultados — Footy</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
  .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:16px}
  .card{border:1px solid #e5e5e5;border-radius:12px;overflow:hidden;background:#fff}
  .card img{width:100%;height:160px;object-fit:cover;display:block}
  .card .b{padding:12px}
  .muted{color:#666;font-size:14px}
  .row{display:flex;gap:8px;align-items:center;margin-bottom:12px}
  .input{flex:1 1 auto;padding:10px;border:1px solid #ccc;border-radius:8px}
  .btn{display:inline-block;padding:10px 14px;border-radius:8px;background:#111;color:#fff;text-decoration:none;border:0;cursor:pointer}
  .btn.ghost{background:#fff;color:#111;border:1px solid #111}
</style>
</head>
<body>
<?php include __DIR__ . '/partials_nav.php'; ?>

<main class="container">
  <h1>Resultados</h1>

  <form class="row" method="get" action="<?= base_url('listings.php') ?>" style="margin:12px 0 20px">
    <input class="input" type="search" name="q" placeholder="¿Qué buscás?" value="<?= sanitize($q) ?>">
    <input class="input" type="text" name="city" placeholder="Ciudad" value="<?= sanitize($city) ?>">
    <button class="btn" type="submit">Buscar</button>
    <a class="btn ghost" href="<?= base_url('listings.php') ?>">Limpiar</a>
  </form>

  <?php if (empty($rows)): ?>
    <p class="muted">No encontramos resultados<?= ($q||$city) ? " para tu búsqueda." : "." ?></p>
  <?php else: ?>
    <div class="grid">
      <?php foreach ($rows as $r):
        $cover = $r['cover_path'] ?? null;

        // URL de portada
        if ($cover) {
          $coverUrl = (strpos($cover, 'http') === 0) ? $cover : ($uploadsUrl . '/' . ltrim($cover, '/'));
        } else {
          $coverUrl = "https://picsum.photos/seed/" . (int)$r['id'] . "/600/400";
        }

        // Recorte de descripción SIN mbstring
        $desc = (string)($r['description'] ?? '');
        if (strlen($desc) > 120) $desc = substr($desc, 0, 120) . '…';
      ?>
        <article class="card">
          <img loading="lazy" decoding="async" src="<?= sanitize($coverUrl) ?>" alt="<?= sanitize($r['title'] ?? '') ?>">
          <div class="b">
            <h3 style="margin:0 0 6px"><?= sanitize($r['title'] ?? '') ?></h3>
            <p class="muted" style="margin:0 0 8px">
              €<?= number_format((float)($r['price_per_day'] ?? 0),2) ?>/día<?= !empty($r['city']) ? " · ".sanitize($r['city']) : "" ?>
            </p>
            <p class="muted" style="min-height:42px">
              <?= nl2br(sanitize($desc)) ?>
            </p>
            <p style="margin-top:10px">
              <a class="btn" href="<?= base_url('listing.php?id='.(int)$r['id']) ?>">Ver</a>
            </p>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>

<script src="assets/js/app.js"></script>
</body>
</html>
