<?php
require_once __DIR__ . '/../api/bootstrap.php';
require_login();

$u = current_user();
$userId = (int)$u['id'];

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect(base_url('profile.php?tab=reservas'));

// Obtener reserva (solo pending y del usuario)
$st = db()->prepare("
  SELECT b.*, l.title, l.price_per_day
  FROM bookings b
  JOIN listings l ON l.id = b.listing_id
  WHERE b.id=? AND b.renter_id=? AND b.status='pending'
  LIMIT 1
");
$st->execute([$id, $userId]);
$booking = $st->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
  redirect(base_url('profile.php?tab=reservas'));
}

$msg = '';
$err = '';

if (is_post()) {
  if (!csrf_check($_POST['csrf'] ?? '')) {
    $err = 'CSRF inválido';
  } else {
    $start = $_POST['start_date'] ?? '';
    $end   = $_POST['end_date'] ?? '';

    if (!$start || !$end) {
      $err = 'Fechas obligatorias.';
    } else {
      $d1 = new DateTime($start);
      $d2 = new DateTime($end);

      if ($d2 <= $d1) {
        $err = 'La fecha final debe ser posterior.';
      } else {
        $days = (int)$d1->diff($d2)->days;
        $total = $days * (float)$booking['price_per_day'];

        db()->prepare("
          UPDATE bookings
          SET start_date=?, end_date=?, days=?, total_amount=?
          WHERE id=? AND renter_id=? AND status='pending'
        ")->execute([$start,$end,$days,$total,$id,$userId]);

        redirect(base_url('profile.php?tab=reservas'));
      }
    }
  }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Modificar reserva</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    .wrap{max-width:600px;margin:24px auto;padding:16px}
    .card{border:1px solid #ddd;border-radius:12px;padding:16px}
  </style>
</head>
<body>

<?php include __DIR__.'/partials_nav.php'; ?>

<main class="wrap">
  <h1>Modificar reserva</h1>
  <p><strong><?= sanitize($booking['title']) ?></strong></p>

  <?php if($err): ?><div class="alert err"><?= sanitize($err) ?></div><?php endif; ?>

  <div class="card">
    <form method="post">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

      <label>Desde</label>
      <input type="date" name="start_date"
             value="<?= sanitize($booking['start_date']) ?>" required>

      <label>Hasta</label>
      <input type="date" name="end_date"
             value="<?= sanitize($booking['end_date']) ?>" required>

      <p class="muted" style="margin-top:10px">
        Precio por día: €<?= number_format((float)$booking['price_per_day'],2) ?>
      </p>

      <div style="margin-top:12px;display:flex;gap:10px">
        <button class="btn">Guardar cambios</button>
        <a class="btn ghost" href="<?= base_url('profile.php?tab=reservas') ?>">
          Cancelar
        </a>
      </div>
    </form>
  </div>
</main>

</body>
</html>
