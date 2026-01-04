<?php
require_once __DIR__ . '/../api/bootstrap.php';
require_once __DIR__ . '/../api/listings.php';

$u = current_user();
if (!$u) {
  header("Location: login.php");
  exit;
}

// Traer IDs favoritos del usuario
$stFav = db()->prepare("SELECT listing_id FROM user_favorites WHERE user_id = ?");
$stFav->execute([$u['id']]);
$favIds = array_map('intval', array_column($stFav->fetchAll(PDO::FETCH_ASSOC), 'listing_id'));

// Traer productos favoritos
$items = [];
if (!empty($favIds)) {
  $placeholders = implode(',', array_fill(0, count($favIds), '?'));
  $sql = "
    SELECT
      l.id, l.title, l.price_per_day, l.city,
      cov.path AS cover_path
    FROM listings l
    LEFT JOIN (
      SELECT listing_id, path
      FROM listing_images
      WHERE is_cover = 1
      GROUP BY listing_id
    ) cov ON cov.listing_id = l.id
    WHERE l.id IN ($placeholders)
    ORDER BY l.id DESC
  ";
  $st = db()->prepare($sql);
  $st->execute($favIds);
  $items = $st->fetchAll(PDO::FETCH_ASSOC);
}

// uploads
$config = require __DIR__ . '/../config/config.php';
$uploadsUrl = rtrim((string)($config['app']['uploads_url'] ?? ''), '/');
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Mis favoritos | Flooty</title>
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
  
  </div>
</header>

<main class="container">
  <h2>Mis productos favoritos</h2>

  <div class="grid cards" id="favorites-list">
    <?php if (empty($items)): ?>
      <div class="alert" style="grid-column:1/-1">
        Todavía no marcaste ningún favorito.
      </div>
    <?php else: ?>
      <?php foreach ($items as $it):
        $lid = (int)$it['id'];
        $img = $it['cover_path']
          ? (strpos($it['cover_path'], 'http') === 0
              ? $it['cover_path']
              : $uploadsUrl . '/' . ltrim($it['cover_path'], '/'))
          : 'https://picsum.photos/seed/' . $lid . '/600/400';
      ?>
      <article class="card" data-lid="<?= $lid ?>">
        <div class="card-img-wrap"
             onclick="window.location.href='listing.php?id=<?= $lid ?>'"
             style="cursor:pointer;">
          <img loading="lazy" decoding="async"
               src="<?= htmlspecialchars($img) ?>"
               alt="<?= htmlspecialchars($it['title']) ?>">
        </div>

        <div class="card-body">
          <h3 class="card-title"><?= htmlspecialchars($it['title']) ?></h3>
          <div class="badge">
            €<?= number_format((float)$it['price_per_day'], 2) ?>/día
            <?= $it['city'] ? ' · ' . htmlspecialchars($it['city']) : '' ?>
          </div>

          <div class="card-actions" style="justify-content:flex-end;">
            <button class="card-like liked" type="button" aria-label="Quitar favorito">
              <img src="assets/img/liked.png" class="like-icon" alt="Favorito">
            </button>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
    <a href="index.php" class="flooty-btn ghost">← Volver</a>
</main>

<script>
/* ===== QUITAR FAVORITOS DESDE favoritos.php ===== */
document.querySelectorAll('.card-like').forEach(btn => {
  btn.addEventListener('click', function (e) {
    e.stopPropagation();

    const card = this.closest('.card');
    const listingId = card.dataset.lid;

    fetch('../api/favorites.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'listing_id=' + encodeURIComponent(listingId) + '&action=remove'
    })
    .then(r => r.json())
    .then(data => {
      if (data.ok) {
        // quitar card del DOM
        card.remove();

        // si no quedan cards, mostrar mensaje
        if (!document.querySelector('.card')) {
          document.getElementById('favorites-list').innerHTML =
            `<div class="alert" style="grid-column:1/-1">
              Todavía no marcaste ningún favorito.
            </div>`;
        }
      } else {
        alert(data.error || 'Error al quitar favorito');
      }
    });
  });
});
</script>

</body>
</html>
