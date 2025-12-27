<?php
require_once __DIR__ . '/../api/bootstrap.php';
require_once __DIR__ . '/../api/listings.php';
require_once __DIR__ . '/../api/bookings.php';

$listing_id = (int)($_GET['listing_id'] ?? $_POST['listing_id'] ?? 0);
if (!$listing_id) redirect('index.php');

$item = get_listing($listing_id);
if (!$item) redirect('index.php');

/**
 * ✅ EXIGIR LOGIN SIEMPRE
 * Si no está logueado, lo mandamos a login y guardamos a dónde volver.
 */
if (!current_user()) {
  $_SESSION['redirect_after_login'] = base_url('booking.php?listing_id='.(int)$item['id']);
  redirect(base_url('login.php'));
}

$error = null;
$ok = false;
$booking_id = null;

$today    = (new DateTime('today'))->format('Y-m-d');
$tomorrow = (new DateTime('tomorrow'))->format('Y-m-d');

if (is_post()) {
  // Protegemos contra CSRF
  only_post_with_csrf();

  $start = trim($_POST['start_date'] ?? '');
  $end   = trim($_POST['end_date'] ?? '');

  if ($start === '') $start = $today;
  if ($end   === '') $end   = $tomorrow;

  $res = create_booking($listing_id, $start, $end);

  if (!empty($res['ok'])) {
    $ok = true;
    $booking_id = $res['id'] ?? null;
  } else {
    $error = $res['error'] ?? 'No se pudo crear la reserva.';
  }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Reservar - <?= sanitize($item['title']) ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    .container{max-width:920px;margin:24px auto;padding:16px}
    .card{border:1px solid #ddd;border-radius:12px;padding:16px;margin-top:12px}
    .row{display:flex;gap:16px;flex-wrap:wrap}
    .row > *{flex:1 1 260px}
    .error{background:#ffecec;border:1px solid #f5aca6;padding:12px;border-radius:8px;margin:8px 0}
    .ok{background:#e6ffed;border:1px solid #a6f3a6;padding:12px;border-radius:8px;margin:8px 0}
    label{display:block;font-weight:600;margin-bottom:6px}
    input[type=date]{width:100%;padding:10px;border:1px solid #ccc;border-radius:8px}
    .btn{display:inline-block;padding:10px 16px;border-radius:8px;text-decoration:none;border:0;background:#111;color:#fff;cursor:pointer}
    .btn.ghost{background:#fff;color:#111;border:1px solid #111}
  </style>
</head>
<body>
  <?php include __DIR__ . '/partials_nav.php'; ?>

  <main class="container">
    <h1>Reservar: <?= sanitize($item['title']) ?></h1>

    <div class="card">
      <p><strong>Precio por día:</strong> €<?= number_format((float)$item['price_per_day'], 2) ?></p>

      <?php if ($ok): ?>
        <div class="ok">
          ✅ Reserva creada correctamente<?php if ($booking_id): ?> (ID: <?= (int)$booking_id ?>)<?php endif; ?>.
          <div style="margin-top:8px">
            <a class="btn" href="<?= base_url('index.php') ?>">Volver al inicio</a>
            <a class="btn ghost" href="<?= base_url('listing.php?id='.(int)$item['id']) ?>">Volver al anuncio</a>
          </div>
        </div>
      <?php else: ?>
        <?php if ($error): ?>
          <div class="error">⚠️ <?= sanitize($error) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= base_url('booking.php?listing_id='.(int)$item['id']) ?>" class="row">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
          <input type="hidden" name="listing_id" value="<?= (int)$item['id'] ?>">

          <div>
            <label for="start_date">Desde</label>
            <input type="date" id="start_date" name="start_date" min="<?= sanitize($today) ?>" required>
          </div>

          <div>
            <label for="end_date">Hasta</label>
            <input type="date" id="end_date" name="end_date" min="<?= sanitize($today) ?>" required>
          </div>

          <div style="align-self:flex-end">
            <button class="btn" type="submit">Confirmar reserva</button>
            <a class="btn ghost" href="<?= base_url('listing.php?id='.(int)$item['id']) ?>">Cancelar</a>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </main>

  <script src="assets/js/app.js"></script>
</body>
</html>
