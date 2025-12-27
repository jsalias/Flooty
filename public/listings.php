<?php
require_once __DIR__ . '/../api/bootstrap.php';
require_once __DIR__ . '/../api/listings.php';

/**
 * Página de resultados (lista/búsqueda)
 * Soporta ?q= (texto) y ?city= (ciudad).
 * No requiere id; nunca redirige a index.
 */

$q    = trim($_GET['q']    ?? '');
$city = trim($_GET['city'] ?? '');

$params = [];
$where  = ["l.status = 'active'"];

if ($q !== '') {
  $where[] = "(l.title LIKE ? OR l.description LIKE ?)";
  $like = "%$q%";
  $params[] = $like; 
  $params[] = $like;
}

if ($city !== '') {
  $where[] = "l.city LIKE ?";
  $params[] = "%$city%";
}

$sql = "
  SELECT 
    l.id, l.title, l.description, l.price_per_day, l.city,
    cov.path AS cover_path
  FROM listings l
  LEFT JOIN (
    SELECT listing_id, path
    FROM listing_images
    WHERE is_cover = 1
    GROUP BY listing_id
  ) AS cov ON cov.listing_id = l.id
  " . (count($where) ? " WHERE " . implode(' AND ', $where) : "") . "
  ORDER BY l.id DESC
  LIMIT 60
";

$st = db()->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll(PDO::FETCH_ASSOC);

$config     = require __DIR__ . '/../config/config.php';
$uploadsUrl = $config['app']['uploads_url'];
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

  <!-- Buscador (funciona sin JS) -->
  <form class="row" method="get" action="<?= base_url('listings.php') ?>" style="margin:12px 0 20px">
    <input class="input" type="search" name="q"    placeholder="¿Qué buscás?" value="<?= sanitize($q) ?>">
    <input class="input" type="text"   name="city" placeholder="Ciudad"       value="<?= sanitize($city) ?>">
    <button class="btn" type="submit">Buscar</button>
    <a class="btn ghost" href="<?= base_url('listings.php') ?>">Limpiar</a>
  </form>

  <?php if (!$rows): ?>
    <p class="muted">No encontramos resultados<?= ($q||$city) ? " para tu búsqueda." : "." ?></p>
  <?php else: ?>
    <div class="grid">
      <?php foreach ($rows as $r):
        $cover = $r['cover_path'] ?? null;
        $coverUrl = $cover
          ? ((strpos($cover,'http')===0) ? $cover : ($uploadsUrl.'/'.$cover))
          : "https://picsum.photos/seed/".$r['id']."/600/400";
      ?>
      <article class="card">
        <img src="<?= sanitize($coverUrl) ?>" alt="<?= sanitize($r['title']) ?>">
        <div class="b">
          <h3 style="margin:0 0 6px"><?= sanitize($r['title']) ?></h3>
          <p class="muted" style="margin:0 0 8px">
            €<?= number_format((float)$r['price_per_day'],2) ?>/día<?= $r['city'] ? " · ".sanitize($r['city']) : "" ?>
          </p>
          <p class="muted" style="min-height:42px">
            <?= nl2br(sanitize(mb_strimwidth($r['description'] ?? '', 0, 120, '…'))) ?>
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
