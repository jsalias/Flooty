<?php
require_once __DIR__ . '/../api/bootstrap.php';
require_once __DIR__ . '/../api/listings.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect('index.php');

$item = get_listing($id);
if (!$item) redirect('index.php');

/* =========================================================
   FIX VISIBILIDAD:
   Si el anuncio NO está activo, no lo muestro al público.
   (Esto evita que se vea por URL si está paused o deleted)
========================================================= */
$status = (string)($item['status'] ?? '');
if ($status !== 'active') {
  redirect('index.php');
}

$config     = require __DIR__.'/../config/config.php';
$uploadsUrl = $config['app']['uploads_url'];

/* Imágenes reales desde listing_images */
$st = db()->prepare("
  SELECT id, path, is_cover
  FROM listing_images
  WHERE listing_id=?
  ORDER BY is_cover DESC, id ASC
");
$st->execute([$id]);
$images = $st->fetchAll(PDO::FETCH_ASSOC);

/* Armamos URLs finales */
$imgUrls = [];
foreach ($images as $im) {
  $img = $im['path'];
  $imgUrls[] = (is_string($img) && strpos($img, 'http') === 0) ? $img : $uploadsUrl . '/' . $img;
}

/* Fallback si no hay imágenes */
$coverUrl = $imgUrls[0] ?? "https://picsum.photos/seed/$id/800/600";
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= sanitize($item['title']) ?> — Footy</title>
<link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/flooty.css">

<style>
  .search-box{margin:18px 0;padding:16px;border:1px solid #ddd;border-radius:12px}
  .row{display:flex;gap:12px;flex-wrap:wrap}
  .input{flex:1 1 180px;padding:10px;border:1px solid #ccc;border-radius:8px}
  .btn{display:inline-block;padding:10px 14px;border-radius:8px;background:#111;color:#fff;text-decoration:none;border:0;cursor:pointer}
  .btn.ghost{background:#fff;color:#111;border:1px solid #111}

  /* ===== Layout 50/50 ===== */
 .product-layout {
  display: flex;
  gap: 16px;              /* achicamos separación */
  align-items: flex-start;
  margin-top: 14px;
  max-width: 1000px; 
  height: 430px;  /* 👈 CLAVE */
}

  .product-media,
  .product-info{
    flex:1;
    height: 290px;
  }
  .product-media{
    max-width:50%;
  }
  @media (max-width: 900px){
    .product-layout{flex-direction:column}
    .product-media{max-width:100%}
  }

  /* ===== Carrusel ===== */
  .carousel{margin:0; width:100%}
  .carousel-main{
    position:relative;
    border-radius:12px;
    overflow:hidden;
    background:#f4f4f4;
    width:100%;
    height:min(350px);
  }
  .car-img{
    width:100%;
    height:auto;
    object-fit:cover;
    display:block;
    user-select:none;
    -webkit-user-drag:none;
  }
  .car-btn{
    position:absolute;
    top:50%;
    transform:translateY(-50%);
    border:0;
    width:42px;
    height:42px;
    border-radius:999px;
    cursor:pointer;
    background:rgba(0,0,0,.55);
    color:#fff;
    font-size:28px;
    line-height:42px;
    display:flex;
    align-items:center;
    justify-content:center;
  }
  .car-btn.prev{left:12px}
  .car-btn.next{right:12px}

  .car-thumbs{
    display:flex;
    gap:10px;
    margin-top:10px;
    overflow:auto;
    padding-bottom:6px;
    -webkit-overflow-scrolling:touch;
  }
  .thumb{
    border:2px solid transparent;
    padding:0;
    border-radius:10px;
    cursor:pointer;
    background:transparent;
    flex:0 0 auto;
  }
  .thumb img{
    width:110px;
    height:70px;
    object-fit:cover;
    border-radius:8px;
    display:block;
  }
  .thumb.active{border-color:#111}

  .carousel[data-count="1"] .car-thumbs{display:none}
  .carousel[data-count="1"] .car-btn{display:none}

  .product-info{
    border:1px solid #eee;
    border-radius:12px;
    padding:16px;
    background:#fff;
  }
  .botones{
    display: flex;
    flex-direction: row;
 
  
  }
  .bt{
    margin-right: 15px;
  }
</style>
</head>

<body>
<?php include __DIR__.'/partials_nav.php'; ?>

<main class="container">
  <h1><?= sanitize($item['title']) ?></h1>

  <div class="product-layout">

    <!-- IZQUIERDA: Carrusel / imagen -->
    <div class="product-media">
      <?php if (!empty($imgUrls)): ?>
        <div class="carousel" data-carousel data-count="<?= (int)count($imgUrls) ?>">
          <div class="carousel-main">
            <button class="car-btn prev" type="button" aria-label="Anterior">‹</button>

            <img id="carMain"
                 src="<?= sanitize($imgUrls[0]) ?>"
                 alt="<?= sanitize($item['title']) ?>"
                 class="car-img">

            <button class="car-btn next" type="button" aria-label="Siguiente">›</button>
          </div>

          <div class="car-thumbs" id="carThumbs">
            <?php foreach ($imgUrls as $i => $url): ?>
              <button type="button" class="thumb <?= $i === 0 ? 'active' : '' ?>" data-idx="<?= $i ?>" aria-label="Ver imagen <?= $i+1 ?>">
                <img src="<?= sanitize($url) ?>" alt="Miniatura <?= $i+1 ?>">
              </button>
            <?php endforeach; ?>
          </div>

          <script>
            window.__LISTING_IMAGES__ = <?= json_encode($imgUrls, JSON_UNESCAPED_SLASHES) ?>;
          </script>
        </div>
      <?php else: ?>
        <img src="<?= sanitize($coverUrl) ?>" alt="<?= sanitize($item['title']) ?>"
             style="width:100%;border-radius:12px;max-height:400px;object-fit:cover">
      <?php endif; ?>
    </div>

    <!-- DERECHA: Info del producto -->
    <div class="product-info">
      <p><?= nl2br(sanitize($item['description'] ?? '')) ?></p>

      <p class="badge">€<?= number_format((float)$item['price_per_day'], 2) ?>/día</p>

      <?php if (!empty($item['city'])): ?>
        <p>📍 <?= sanitize($item['city']) ?></p>
      <?php endif; ?>

      <p>Dueño: <?= sanitize($item['owner_name']) ?></p>
        <div class="botones">
      <p style="margin-top:12px">
        <a class="btn bt" href="<?= base_url('booking.php?listing_id='.(int)$item['id']) ?>">
          Reservar
        </a>
      </p>

      <p style="margin-top:12px">
        <a class="btn bt " href="<?= base_url('index.php') ?>">Volver</a>
      </p>
      </div>
    </div>

  </div>

  <!-- Buscador interno: SIEMPRE a listings.php -->
  <div class="search-box">
    <form method="get" action="<?= base_url('listings.php') ?>" class="row">
      <input id="q" name="q" class="input" type="search" placeholder="¿Qué buscás? (bici, cámara...)">
      <input id="city" name="city" class="input" type="text" placeholder="Ciudad (p. ej., Málaga)">
      <button class="btn" type="submit">Buscar</button>
    </form>
  </div>
</main>
<?php
$footerPath = __DIR__ . '/partials_footer.php';
if (file_exists($footerPath)) include $footerPath;
?>

<script>
/* ===== Carrusel JS ===== */
(function(){
  const imgs = window.__LISTING_IMAGES__ || [];
  if (!imgs.length) return;

  const main = document.getElementById('carMain');
  const thumbsWrap = document.getElementById('carThumbs');
  const btnPrev = document.querySelector('.car-btn.prev');
  const btnNext = document.querySelector('.car-btn.next');

  let idx = 0;

  function setActive(i){
    idx = (i + imgs.length) % imgs.length;
    main.src = imgs[idx];

    if (thumbsWrap){
      thumbsWrap.querySelectorAll('.thumb').forEach((b, k) => {
        b.classList.toggle('active', k === idx);
      });

      const activeBtn = thumbsWrap.querySelector(`.thumb[data-idx="${idx}"]`);
      if (activeBtn){
        activeBtn.scrollIntoView({behavior:'smooth', inline:'center', block:'nearest'});
      }
    }
  }

  btnPrev && btnPrev.addEventListener('click', () => setActive(idx - 1));
  btnNext && btnNext.addEventListener('click', () => setActive(idx + 1));

  thumbsWrap && thumbsWrap.addEventListener('click', (e) => {
    const btn = e.target.closest('.thumb');
    if (!btn) return;
    setActive(parseInt(btn.dataset.idx, 10));
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowLeft') setActive(idx - 1);
    if (e.key === 'ArrowRight') setActive(idx + 1);
  });

  let startX = null;
  main.addEventListener('touchstart', (e) => {
    startX = e.touches[0].clientX;
  }, {passive:true});

  main.addEventListener('touchend', (e) => {
    if (startX === null) return;
    const endX = e.changedTouches[0].clientX;
    const diff = endX - startX;
    startX = null;

    if (Math.abs(diff) > 40){
      if (diff < 0) setActive(idx + 1);
      else setActive(idx - 1);
    }
  }, {passive:true});

  setActive(0);
})();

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
