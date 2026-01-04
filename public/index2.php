<?php
require_once __DIR__ . '/../api/bootstrap.php';
require_once __DIR__ . '/../api/listings.php';

// Cargar configuración y definir $uploadsUrl *antes de usarla*
$config = require __DIR__ . '/../config/config.php';
$uploadsUrl = rtrim((string)($config['app']['uploads_url'] ?? ''), '/');

$u = current_user();

// 1) Categorías
$cats = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll(PDO::FETCH_ASSOC) ?: [];

// 1.1) IDs favoritos del usuario logueado
$favIds = [];
if ($u) {
  $stFav = db()->prepare("SELECT listing_id FROM user_favorites WHERE user_id = ?");
  $stFav->execute([$u['id']]);
  $favIds = array_map('intval', array_column($stFav->fetchAll(PDO::FETCH_ASSOC), 'listing_id'));
}

// 2) Obtener filtros de GET (de los inputs)
$q         = isset($_GET['q'])         ? trim($_GET['q'])         : null;
$cat       = isset($_GET['cat'])       && ctype_digit((string)$_GET['cat']) && (int)$_GET['cat'] > 0 ? (int)$_GET['cat'] : null;
$city      = isset($_GET['city'])      ? trim($_GET['city'])      : null;
$max_price = isset($_GET['max_price']) && is_numeric($_GET['max_price']) && $_GET['max_price'] !== '' ? (float)$_GET['max_price'] : null;

// 3) Traer anuncios activos usando los filtros
$items = search_listings($q, $cat, $city, $max_price);

// 4) Map de portadas (is_cover=1)
$coversMap = [];
if (!empty($items)) {
    $ids = array_map(fn($x) => (int)$x['id'], $items);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stCov = db()->prepare("
        SELECT listing_id, path
        FROM listing_images
        WHERE is_cover = 1 AND listing_id IN ($placeholders)
    ");
    $stCov->execute($ids);
    foreach ($stCov->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $coversMap[(int)$row['listing_id']] = $row['path'];
    }
}

// 5) Solo los primeros 8 productos para mostrar inicialmente
$mostrar = array_slice($items, 0, 8);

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
    <a href="index.php" class="flooty-logo">
      <img class="flooty-logo-img" src="assets/img/logo-blanco.png" alt="">
      <strong>Flooty</strong>
    </a>
    <form class="flooty-search" method="get" action="index.php">
      <input id="q" name="q" class="input-f" type="search" placeholder="¿Qué buscás?" value="<?= htmlspecialchars($q ?? '') ?>"/>
      <button class="lupa" type="submit">
        <img class="lupa" src="assets/img/search.png" alt="Lupa">
      </button>
    </form>
    
    <?php if ($u): ?>
 <span class="flooty-user">
    <?php if (!empty($u['avatar'])): ?>
      <img src="<?= htmlspecialchars($u['avatar']) ?>" alt="Avatar" style="width:32px; height:32px; border-radius:50%; object-fit:cover; vertical-align:middle; margin-right:6px;">
    <?php else: ?>
     <a href="profile.php"><img src="assets/img/avatar.jpg" alt="Avatar" style="width:32px; height:32px; border-radius:50%; object-fit:cover; vertical-align:middle; margin-right:6px;"></a>
    <?php endif; ?>
    <a href="profile.php" style="text-decoration: none;">Hola, <?= sanitize($u['name']) ?></a>
  </span>
      <a class="flooty-btn" href="<?= base_url('create-listing.php') ?>"><span>＋</span> Publicar</a>
 
      <?php if (function_exists('is_admin') && is_admin()): ?>
        <a class="btn ghost salir" href="<?= base_url('admin/index.php') ?>">Admin</a>
      <?php endif; ?>
      <a class="flooty-btn salir" href="<?= base_url('logout.php') ?>">Salir</a>
    <?php else: ?>
      <a class="flooty-btn-outline" href="<?= base_url('login.php') ?>">Regístrate o inicia sesión</a>
    <?php endif; ?>
  </div>
  <nav class="flooty-cats">

  <?php if ($u): ?>
  <div class="user-bar">
    <a href="favoritos.php" class="user-bar-item">
      <svg width="32" height="32" fill="none" stroke="#222" stroke-width="2"><path d="M16 28s-9.14-7.36-12-11.2C1.05 14.12 1 11.45 3.14 9.6 5.68 7.43 9.45 8.03 11.18 10.44L16 17l4.82-6.56C22.55 8.03 26.32 7.43 28.86 9.6 31 11.45 30.95 14.12 28 16.8 25.14 20.64 16 28 16 28z"/></svg>
      <span>Favoritos</span>
    </a>
    <a href="buzon.php" class="user-bar-item">
      <svg width="32" height="32" fill="none" stroke="#222" stroke-width="2"><rect x="4" y="8" width="24" height="16" rx="4"/><path d="M4 8l12 10L28 8"/></svg>
      <span>Buzón</span>
    </a>
    <a href="profile.php" class="user-bar-item">
      <img src="<?= htmlspecialchars($u['avatar'] ?? 'assets/img/avatar.png') ?>" alt="Tu avatar" class="user-avatar">
      <span>Tú</span>
    </a>
  </div>
<?php endif; ?>

    <form method="get" action="index.php" class="flooty-select-cat-form">
      <select name="cat" class="flooty-select-cat" onchange="this.form.submit()">
        <option value="">Todas las categorías</option>
        <?php foreach($cats as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= ($cat === (int)$c['id']) ? 'selected' : '' ?>>
            <?= htmlspecialchars($c['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <noscript><button type="submit">Ir</button></noscript>
    </form>
    <div class="flooty-select-cat-form">
      <h2>
      <?php
        if ($cat) {
          $cat_name = '';
          foreach($cats as $c) {
            if ((int)$c['id'] === $cat) $cat_name = htmlspecialchars($c['name']);
          }
          echo "Anuncios en <span style='color:var(--flooty-green)'>" . $cat_name . "</span>";
        } else {
          echo "Últimos anuncios";
        }
      ?>
      </h2>
    </div>
    
  </nav>
</header>

<main class="main-grid">

<aside class="side-menu">
  <div class="profile">
    <a href="profile.php"><img src="assets/img/avatar.jpg" alt="Usuario"></a>
    
    <div class="profile-info">
      <strong>Juan Ignacio</strong>
      <div class="stars">
        ★ ★ ★ ★ ★ <span>(0)</span>
      </div>
      <small>En Flooty desde 2026</small>
    </div>
  </div>

  <nav class="menu-links">
    <a href="profile.php?tab=reservas" class="active">
      <span class="icon">🤝</span>
      Mis Reservas
    </a>
    <a href="profile.php?tab=anuncios">
      <span class="icon">💰</span>
      Mis Anuncios
    </a>
    <a href="#">
      <span class="icon">🏷️</span>
      Tu catálogo
    </a>
    <a href="#">
      <span class="icon">✉️</span>
      Buzón
    </a>
    <a href="favoritos.php">
      <span class="icon">❤️</span>
      Favoritos
    </a>
  </nav>
</aside>







  <!-- ===== FILTROS (izquierda) ===== -->
<!-- <aside class="main-filters">
  <form method="get" action="index.php" autocomplete="off">
    <h3 style="color: var(--flooty-green-dark); margin-top:0">Filtrar búsqueda</h3>
    <label>Palabra clave</label>
    <input type="text" name="q" class="input" placeholder="Ej: cámara, bici..." value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
    <label>Categoría</label>
    <select name="cat" class="input">
      <option value="">Todas</option>
      <?php foreach($cats as $c): ?>
        <option value="<?= (int)$c['id'] ?>" <?= (isset($_GET['cat']) && (int)$_GET['cat'] === (int)$c['id']) ? 'selected' : '' ?>>
          <?= htmlspecialchars($c['name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <label>Ciudad</label>
    <input type="text" name="city" class="input" placeholder="Ej: Málaga" value="<?= htmlspecialchars($_GET['city'] ?? '') ?>">
    <label>Precio máximo (€)</label>
    <input type="number" name="max_price" class="input" placeholder="Ej: 100" value="<?= htmlspecialchars($_GET['max_price'] ?? '') ?>">
    <div>
    <button class="btn btn-filtro" style="margin-top:14px;width:100%">Filtrar</button>
    <button type="button" class="btn btn-filtro" style="margin-top:10px;width:100%" onclick="window.location.href='index.php'">Limpiar filtros</button>
    </div>
    
  </form>
</aside> -->

  <!-- ===== CARDS DE PRODUCTOS (centro) ===== -->
  <section class="main-cards">
    <div class="grid cards" id="cards-list">
      <?php if (empty($mostrar)): ?>
        <div class="alert" style="grid-column:1/-1">No hay productos para esta búsqueda.</div>
      <?php else: ?>
        <?php foreach ($mostrar as $it):
          $lid = (int)$it['id'];
          $path = $coversMap[$lid] ?? ($it['cover_path'] ?? null);
          $imgUrl = $path
            ? ((strpos($path, 'http') === 0) ? $path : ($uploadsUrl . '/' . ltrim($path, '/')))
            : ('https://picsum.photos/seed/' . $lid . '/600/400');
          $isFav = in_array($lid, $favIds); // <-- FAVORITO O NO
        ?>
         <article class="card" data-lid="<?= $lid ?>">
            <div class="card-img-wrap"
                onclick="window.location.href='<?= base_url('listing.php?id=' . $lid) ?>'"
                style="cursor:pointer;">
                <img loading="lazy" decoding="async"
                    src="<?= sanitize($imgUrl) ?>"
                    alt="<?= sanitize($it['title'] ?? '') ?>">
            </div>
            <div class="card-body">
                <h3 class="card-title"><?= sanitize($it['title'] ?? '') ?></h3>
                <div class="badge">
                  €<?= number_format((float)($it['price_per_day'] ?? 0), 2) ?>/día
                  <?= !empty($it['city']) ? ' · ' . sanitize($it['city']) : '' ?>
                </div>
                <div class="card-actions" style="justify-content: flex-end;">
                  <button class="card-like<?= $isFav ? ' liked' : '' ?>"
                          type="button"
                          aria-label="Me gusta">
                    <img src="assets/img/<?= $isFav ? 'liked' : 'like' ?>.png"
                         alt="Me gusta"
                         class="like-icon">
                  </button>
                </div>
            </div>
         </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- Botón cargar más -->
    <?php if (count($items) > 8): ?>
      <div style="text-align:center;margin:22px 0 0">
        <button class="btn ghost" id="cargar-mas">Cargar más anuncios ↓</button>
      </div>
    <?php endif; ?>
  </section>

  <!-- ===== PUBLICIDAD (derecha) ===== -->
  <div>
    <aside class="aside-col">
      <div class="aside-slider" id="asideSlider">
        <img  src="assets/img/banner1.png" alt="Promo 1" class="slide active">
        <img src="assets/img/banner2.png" alt="Promo 2" class="slide">
        <img src="assets/img/banner3.png" alt="Promo 3" class="slide">
      </div>
    </aside>
       <aside class="aside-col">
      <div class="aside-slider" id="asideSlider">
        <img  src="assets/img/equipoDePlaya.png" alt="Promo 1" class="slide active">
        <img src="assets/img/equipoDeFotografia.png" alt="Promo 2" class="slide">
        <img src="assets/img/Camping.png" alt="Promo 3" class="slide">
      </div>
    </aside>
  </div>
</main>

<?php
$footerPath = __DIR__ . '/partials_footer.php';
if (file_exists($footerPath)) include $footerPath;
?>

<script>
const ALL_ITEMS = <?= json_encode($items) ?>;
const COVERS_MAP = <?= json_encode($coversMap) ?>;
const UPLOADS_URL = <?= json_encode($uploadsUrl) ?>;
const FAV_IDS = <?= json_encode($favIds) ?>;

let mostrados = 8;

document.getElementById('cargar-mas')?.addEventListener('click', function() {
  const cardsList = document.getElementById('cards-list');
  let html = '';
  for (let i = mostrados; i < Math.min(mostrados + 100, ALL_ITEMS.length); i++) {
    const it = ALL_ITEMS[i];
    if (!it) continue;
    const lid = parseInt(it.id);
    let path = COVERS_MAP[lid] ?? it.cover_path ?? null;
    let imgUrl = path
      ? (path.startsWith('http') ? path : (UPLOADS_URL + '/' + path.replace(/^\//, '')))
      : ('https://picsum.photos/seed/' + lid + '/600/400');
    // Chequea si el ID está en favoritos
    const isFav = FAV_IDS.includes(lid);

    html += `
      <article class="card" data-lid="${lid}">
        <div class="card-img-wrap" onclick="window.location.href='listing.php?id=${lid}'" style="cursor:pointer;">
          <img loading="lazy" decoding="async" src="${imgUrl}" alt="${(it.title ?? '').replace(/"/g,'&quot;')}">
        </div>
        <div class="card-body">
          <h3 class="card-title">${(it.title ?? '')}</h3>
          <div class="badge">
            €${Number(it.price_per_day ?? 0).toFixed(2)}/día
            ${(it.city ?? '') ? ' · ' + it.city : ''}
          </div>
          <div class="card-actions" style="justify-content: flex-end;">
            <button class="card-like${isFav ? ' liked' : ''}" type="button" aria-label="Me gusta">
              <img src="assets/img/${isFav ? 'liked' : 'like'}.png" alt="Me gusta" class="like-icon">
            </button>
          </div>
        </div>
      </article>
    `;
  }
  cardsList.insertAdjacentHTML('beforeend', html);
  mostrados += 100;
  if (mostrados >= ALL_ITEMS.length) {
    document.getElementById('cargar-mas').remove();
  }
  // Re-attach like handler para los nuevos cards:
  attachLikeHandlers();
});

// ------ Slider banners ------
document.addEventListener("DOMContentLoaded", () => {
  const sliders = document.querySelectorAll(".aside-slider");
  sliders.forEach(slider => {
    const slides = slider.querySelectorAll(".slide");
    let index = 0;
    if (slides.length === 0) return;
    setInterval(() => {
      slides[index].classList.remove("active");
      index = (index + 1) % slides.length;
      slides[index].classList.add("active");
    }, 3000);
  });
});

// ------ Like Handler, permite marcar y desmarcar favoritos ------
function attachLikeHandlers() {
  document.querySelectorAll('.card-like').forEach(btn => {
    if (btn.dataset.hasHandler) return;
    btn.dataset.hasHandler = "1";
    btn.addEventListener('click', function(e) {
      e.stopPropagation();
      const btn = this;
      const article = btn.closest('.card');
      const listingId = article.dataset.lid; // <- IMPORTANTE que exista data-lid

      const liked = btn.classList.toggle('liked');
      const img = btn.querySelector('.like-icon');
      img.src = liked ? 'assets/img/liked.png' : 'assets/img/like.png';

      fetch('../api/favorites.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'listing_id=' + encodeURIComponent(listingId) + '&action=' + (liked ? 'add' : 'remove')
      })
      .then(res => res.json())
      .then(data => {
        if (!data.ok) {
          btn.classList.toggle('liked');
          img.src = !liked ? 'assets/img/liked.png' : 'assets/img/like.png';
          alert(data.error || 'Error');
        }
      });
    });
  });
}

// Llama al cargar la página
attachLikeHandlers();
</script>
<script src="assets/js/app.js"></script>
</body>
</html>
