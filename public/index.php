<?php


require_once __DIR__ . '/../api/bootstrap.php';
$u = current_user();
require_once __DIR__ . '/../api/listings.php';

// 1. Traer categorías
$cats = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll(PDO::FETCH_ASSOC) ?: [];

// 2. Ver categoría seleccionada
$cat_selected = isset($_GET['cat']) && $_GET['cat'] !== '' ? (int)$_GET['cat'] : null;

// 3. Buscar productos filtrando por categoría si corresponde
$items = search_listings(null, $cat_selected, null);

/* =========================================================
   FIX HOME: SOLO ACTIVE (filtro defensivo)
========================================================= */
if (!empty($items)) {
  $items = array_values(array_filter($items, function ($x) {
    return (($x['status'] ?? '') === 'active');
  }));
}

// 4. Cargar portadas de productos filtrados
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

// 5. Ruta de uploads
$config = require __DIR__ . '/../config/config.php';
$uploadsUrl = $config['app']['uploads_url'];
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Flooty — Alquila, comparte, reutiliza</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/flooty.css">
</head>


<body>

<header class="flooty-nav">
  <div class="flooty-nav-inner">
    <!-- Logo Flooty -->
    <a href="index.php" class="flooty-logo">
      <img class="flooty-logo-img" src="assets/img/logo-blanco.png" alt="">
      <strong>Flooty</strong>
    </a>

    <!-- Buscador -->
    <form class="flooty-search" method="get" action="<?= base_url('listings.php') ?>">
      <input id="q" name="q" class="input-f" type="search" placeholder="¿Qué buscás? "/>
      <button class="lupa" type="submit">
        <img class="lupa" src="assets/img/search.png" alt="Lupa">
      </button>
    </form>

    <!-- Publicar/Mi cuenta si está logueado -->
    <?php if ($u): ?>
      <span class="flooty-user">Hola, <?= sanitize($u['name']) ?></span>
      <a class="flooty-btn" href="<?= base_url('create-listing.php') ?>"><span>＋</span> Publicar</a>
      <a class="flooty-btn" href="<?= base_url('profile.php') ?>">Mi Cuenta</a>
      <?php if (is_admin()): ?>
        <a class="btn ghost" href="<?= base_url('admin/index.php') ?>">Admin</a>
      <?php endif; ?>
    <?php endif; ?>

    <!-- Acciones de usuario -->
    <?php if ($u): ?>
      <a class="flooty-btn" href="<?= base_url('logout.php') ?>">Salir</a>
    <?php else: ?>
      <a class="flooty-btn-outline" href="<?= base_url('login.php') ?>">Regístrate o inicia sesión</a>
    <?php endif; ?>
  </div>

  <!-- Selector de categorías -->
  <nav class="flooty-cats" style="margin-bottom:10px;">
    <form method="get" action="index.php" class="flooty-select-cat-form" style="margin:0;">
      <select name="cat" class="flooty-select-cat" onchange="this.form.submit()">
        <option value="">Todas las categorías</option>
        <?php foreach($cats as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= $cat_selected === (int)$c['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($c['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <noscript><button type="submit">Ir</button></noscript>
    </form>
  </nav>
</header>

<main class="container">
  <h2>
    <?php
      if ($cat_selected) {
        $cat_name = '';
        foreach($cats as $c) {
          if ((int)$c['id'] === $cat_selected) $cat_name = htmlspecialchars($c['name']);
        }
        echo "Anuncios en <span style='color:var(--flooty-green)'>" . $cat_name . "</span>";
      } else {
        echo "Últimos anuncios";
      }
    ?>
  </h2>

  <div class="grid cards">
    <?php if (empty($items)): ?>
      <div class="alert" style="grid-column:1/-1">No hay productos para esta categoría.</div>
    <?php else: ?>

      <?php foreach ($items as $it): ?>
        <?php
          // BLINDAJE FINAL: si no es active, NO se renderiza
          if (($it['status'] ?? '') !== 'active') {
            continue;
          }

          $lid = (int)$it['id'];
          $path = $coversMap[$lid] ?? null;
          $imgUrl = $path
            ? ((strpos($path, 'http') === 0) ? $path : $uploadsUrl . '/' . $path)
            : 'https://picsum.photos/seed/' . $lid . '/600/400';
        ?>
        <article class="card">
          <img src="<?= sanitize($imgUrl) ?>" alt="<?= sanitize($it['title']) ?>">
          <div class="p">
            <h3 style="margin:0 0 6px"><?= sanitize($it['title']) ?></h3>
            <p class="badge">€<?= number_format((float)$it['price_per_day'], 2) ?>/día · <?= sanitize($it['city'] ?? '') ?></p>
            <p>
              <a class="btn ghost" href="<?= base_url('listing.php?id=' . $lid) ?>">Ver</a>
            </p>
          </div>
        </article>
      <?php endforeach; ?>

    <?php endif; ?>
  </div>
</main>

<footer class="footer">
  <div class="container">© <?= date('Y') ?> Flooty — Hecho con ♻️</div>
</footer>
<?php include __DIR__ . '/partials_footer.php'; ?>

<script>
function handleSearchSubmit(e){
  try {
    const qEl = document.querySelector('#q');
    const cityEl = document.querySelector('#city');
    const q = qEl ? qEl.value.trim() : '';
    const city = cityEl ? cityEl.value.trim() : '';
    const baseDir = window.location.origin + window.location.pathname.replace(/[^/]*$/, '/');
    const url = new URL('listings.php', baseDir);
    if (q) url.searchParams.set('q', q);
    if (city) url.searchParams.set('city', city);
    window.location.href = url.toString();
    e.preventDefault();
    return false;
  } catch(err){
    return true;
  }
}
</script>

<script src="assets/js/app.js"></script>
</body>
</html>
