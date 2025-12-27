<?php
require_once __DIR__ . '/../api/bootstrap.php';
$u = current_user();
require_once __DIR__ . '/../api/listings.php';
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Flooty — Alquila, comparte, reutiliza</title>
<link rel="stylesheet" href="assets/css/style.css">

</head>
<body>

<header class="header">
  <div class="container nav">
  <a class="brand" href="<?= base_url('index.php') ?>">
  <!-- <img src="<?= base_url('assets/img/logo.png') ?>" alt="Logo Flooty" class="logo"> -->
  <strong>Flooty</strong>
</a>


    <nav class="actions">
      <a class="btn ghost" href="<?= base_url('listings.php') ?>">Explorar</a>

      <?php if($u): ?>
        <a class="btn secondary" href="<?= base_url('create-listing.php') ?>">Publicar</a>
        <a class="btn ghost" href="<?= base_url('my-listings.php') ?>">Mis anuncios</a>
        <a class="btn" href="<?= base_url('profile.php') ?>">Mi cuenta</a>
        <a class="btn" href="#">Hola, <?= sanitize($u['name']) ?></a>
        <?php if(is_admin()): ?>
          <a class="btn ghost" href="<?= base_url('admin/index.php') ?>">Dashboard</a>
        <?php endif; ?>
        <a class="btn ghost" href="<?= base_url('logout.php') ?>">Salir</a>
      <?php else: ?>
        <a class="btn" href="<?= base_url('login.php') ?>">Regístrate o inicia seción</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<main class="container">

  <section class="hero">
    <div>
      <h1>Accedé a lo que necesitás sin comprar 🤝</h1>
      <p>Alquilá objetos cerca tuyo y ganá dinero con lo que no usás. Sostenible, seguro y fácil.</p>

      <!-- ✅ Buscador progresivo: funciona con y sin JS -->
      <form class="form-row" method="get" action="<?= base_url('listings.php') ?>" onsubmit="return handleSearchSubmit(event)">
        <input id="q" name="q" class="input" type="search" placeholder="¿Qué buscás? (taladro, bici, cámara...)"/>
        <input id="city" name="city" class="input" type="text" placeholder="Ciudad (p. ej., Málaga)"/>
        <button class="btn" type="submit">Buscar</button>
      </form>

      <p class="badge">Economía circular • Comunidad • Pagos protegidos</p>
    </div>
  </section>

  <h2>Últimos anuncios</h2>

  <div class="grid cards">
    <?php
      // Traemos los items normalmente
      $items = search_listings(null, null, null);

      // Preparamos uploads URL
      $config = require __DIR__ . '/../config/config.php';
      $uploadsUrl = $config['app']['uploads_url'];

      // Portadas en un solo query
      $coversMap = [];
      if (!empty($items)) {
        $ids = array_map(fn($x) => (int)$x['id'], $items);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT listing_id, path 
                FROM listing_images 
                WHERE is_cover = 1 AND listing_id IN ($placeholders)";
        $stCov = db()->prepare($sql);
        $stCov->execute($ids);
        foreach ($stCov->fetchAll(PDO::FETCH_ASSOC) as $row) {
          $coversMap[(int)$row['listing_id']] = $row['path'];
        }
      }

      foreach ($items as $it):
        $lid = (int)$it['id'];
        $path = $coversMap[$lid] ?? null;

        if ($path) {
          $imgUrl = (strpos($path, 'http') === 0) ? $path : $uploadsUrl . '/' . $path;
        } else {
          $imgUrl = 'https://picsum.photos/seed/' . $lid . '/600/400';
        }
    ?>
      <article class="card">
        <img src="<?= sanitize($imgUrl) ?>" alt="<?= sanitize($it['title']) ?>">
        <div class="p">
          <h3 style="margin:0 0 6px"><?= sanitize($it['title']) ?></h3>
          <p class="badge">€<?= number_format($it['price_per_day'], 2) ?>/día · <?= sanitize($it['city'] ?? '') ?></p>
          <p><a class="btn ghost" href="<?= base_url('listing.php?id=' . $lid) ?>">Ver</a></p>
        </div>
      </article>
    <?php endforeach; ?>
  </div>

</main>

<footer class="footer">
  <div class="container">© <?= date('Y') ?> Footy — Hecho con ♻️</div>
</footer>

<script>
// ✅ Si querés mantener la navegación por JS, lo hacemos robusto.
function handleSearchSubmit(e){
  // Si preferís que SIEMPRE haga submit normal, devolvé true aquí y listo.
  // return true;

  // En caso de querer construir la URL por JS (igual que tu app.js):
  try {
    const qEl = document.querySelector('#q');
    const cityEl = document.querySelector('#city');
    const q = qEl ? qEl.value.trim() : '';
    const city = cityEl ? cityEl.value.trim() : '';

    // Base segura: quita el archivo y deja el directorio actual
    const baseDir = window.location.origin + window.location.pathname.replace(/[^/]*$/, '/');
    const url = new URL('listings.php', baseDir);
    if (q) url.searchParams.set('q', q);
    if (city) url.searchParams.set('city', city);

    // Redirección por JS
    window.location.href = url.toString();
    e.preventDefault();
    return false;
  } catch(err){
    // Si algo falla, deja que el form envíe normal
    return true;
  }
}
</script>

<script src="assets/js/app.js"></script>
</body>
</html>
