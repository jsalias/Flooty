
<?php
require_once __DIR__ . '/../../api/bootstrap.php';
require_admin();

$msg = null;

/* =========================
   Datos para selects
========================= */
$users = db()->query("
  SELECT id, name, email 
  FROM users 
  ORDER BY name ASC
")->fetchAll(PDO::FETCH_ASSOC);

$listings = db()->query("
  SELECT id, title, price_per_day 
  FROM listings 
  WHERE status='active'
  ORDER BY title ASC
")->fetchAll(PDO::FETCH_ASSOC);

/* =========================
   CREAR RESERVA
========================= */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

  $renter_id  = (int)($_POST['renter_id'] ?? 0);
  $listing_id = (int)($_POST['listing_id'] ?? 0);
  $start      = trim($_POST['start_date'] ?? '');
  $end        = trim($_POST['end_date'] ?? '');
  $status     = $_POST['status'] ?? 'pending';

  $allowedStatus = ['pending','confirmed','paid','cancelled'];
  if (!in_array($status, $allowedStatus, true)) {
    $status = 'pending';
  }

  if (!$renter_id || !$listing_id || !$start || !$end) {
    $msg = "⚠️ Todos los campos son obligatorios";
  } else {
    try {
      $d1 = new DateTime($start);
      $d2 = new DateTime($end);

      if ($d2 <= $d1) {
        $msg = "⚠️ La fecha 'Hasta' debe ser posterior a 'Desde'.";
      } else {
        $st = db()->prepare("SELECT price_per_day FROM listings WHERE id=? LIMIT 1");
        $st->execute([$listing_id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
          $msg = "⚠️ El anuncio no existe.";
        } else {
          $daily = (float)$row['price_per_day'];
          $days  = (int)$d1->diff($d2)->days;
          $total = $days * $daily;

          $ins = db()->prepare("
            INSERT INTO bookings
              (listing_id, renter_id, start_date, end_date, days, total_amount, status)
            VALUES (?,?,?,?,?,?,?)
          ");
          $ins->execute([$listing_id,$renter_id,$start,$end,$days,$total,$status]);

          redirect(base_url('admin/bookings.php'));
        }
      }
    } catch (Throwable $e) {
      $msg = "⚠️ Fechas inválidas.";
    }
  }
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<link rel="stylesheet" href="assets/admin.css">
<title>Crear reserva</title>
<style>
/* ====== ADMIN BASIC CSS ====== */
body{
  font-family: system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
  background:#f5f6f8;
  margin:0;
}
.container{
  max-width:720px;
  margin:32px auto;
  background:#fff;
  padding:24px;
  border-radius:12px;
  box-shadow:0 10px 30px rgba(0,0,0,.06);
}
h2{margin-top:0}
label{font-weight:600}
input, select{
  width:100%;
  padding:10px;
  margin-top:6px;
  border-radius:8px;
  border:1px solid #ccc;
}
.btn{
  background:#111;
  color:#fff;
  padding:10px 16px;
  border-radius:8px;
  border:0;
  cursor:pointer;
  text-decoration:none;
}
.btn.ghost{
  background:#fff;
  color:#111;
  border:1px solid #111;
}
.alert.error{
  background:#ffecec;
  border:1px solid #f5aca6;
  padding:10px;
  border-radius:8px;
  margin-bottom:12px;
}
.actions{
  display:flex;
  gap:10px;
  margin-top:16px;
}
</style>
</head>
<body>

<?php include __DIR__ . '/partials_admin_nav.php'; ?>

<main class="container">
  <h2>Crear reserva</h2>

  <?php if ($msg): ?>
    <div class="alert error"><?= sanitize($msg) ?></div>
  <?php endif; ?>

  <form method="post">
    <label>Usuario</label>
    <select name="renter_id" required>
      <option value="">— Seleccionar usuario —</option>
      <?php foreach ($users as $u): ?>
        <option value="<?= (int)$u['id'] ?>">
          <?= sanitize($u['name']) ?> (<?= sanitize($u['email']) ?>)
        </option>
      <?php endforeach; ?>
    </select>

    <br><br>

    <label>Anuncio</label>
    <select name="listing_id" required>
      <option value="">— Seleccionar anuncio —</option>
      <?php foreach ($listings as $l): ?>
        <option value="<?= (int)$l['id'] ?>">
          <?= sanitize($l['title']) ?> — €<?= number_format($l['price_per_day'],2) ?>/día
        </option>
      <?php endforeach; ?>
    </select>

    <br><br>

    <label>Desde</label>
    <input type="date" name="start_date" required>

    <br><br>

    <label>Hasta</label>
    <input type="date" name="end_date" required>

    <br><br>

    <label>Estado</label>
    <select name="status">
      <option value="pending">Pendiente</option>
      <option value="confirmed">Confirmada</option>
      <option value="paid">Pagada</option>
      <option value="cancelled">Cancelada</option>
    </select>

    <div class="actions">
      <button class="btn">Guardar</button>
      <a class="btn ghost" href="<?= base_url('admin/bookings.php') ?>">Cancelar</a>
    </div>
  </form>
</main>

</body>
</html>
