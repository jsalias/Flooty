<?php
require_once __DIR__ . '/../../api/bootstrap.php';
require_admin();

/* =========================
   Filtros
========================= */
$search     = trim($_GET['q'] ?? '');
$field      = $_GET['field'] ?? 'client';  // id | client | product | status
$listing_id = (int)($_GET['listing_id'] ?? 0); // opcional: filtrar por producto exacto

$allowedFields = [
  'id'      => 'b.id',
  'client'  => 'u.name',
  'product' => 'l.title',
  'status'  => 'b.status',
];

/* =========================
   Items para el select (opcional)
========================= */
$items = db()->query("
  SELECT id, title
  FROM listings
  ORDER BY title ASC
")->fetchAll(PDO::FETCH_ASSOC);

/* =========================
   Query principal
========================= */
$sql = "
  SELECT 
    b.id,
    b.start_date,
    b.end_date,
    b.days,
    b.total_amount,
    b.status,
    u.name AS renter,
    l.title AS item,
    b.listing_id
  FROM bookings b
  LEFT JOIN users u ON b.renter_id = u.id
  LEFT JOIN listings l ON b.listing_id = l.id
  WHERE 1=1
";

$params = [];

// Filtro exacto por producto (opcional)
if ($listing_id > 0) {
  $sql .= " AND b.listing_id = ? ";
  $params[] = $listing_id;
}

// Buscador por campo seleccionado
if ($search !== '' && isset($allowedFields[$field])) {
  if ($field === 'id') {
    $sql .= " AND b.id = ? ";
    $params[] = (int)$search;
  } else {
    $col = $allowedFields[$field];
    $sql .= " AND $col LIKE ? ";
    $params[] = '%' . $search . '%';
  }
}

$sql .= " ORDER BY b.id DESC ";

$st = db()->prepare($sql);
$st->execute($params);
$bookings = $st->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Reservas</title>

  <!-- ✅ Ruta correcta al CSS -->
  <link rel="stylesheet" href="assets/admin.css">

  <style>
    /* fallback básico por si tu admin.css es simple */
    .topbar{display:flex;gap:10px;flex-wrap:wrap;align-items:center;justify-content:space-between;margin:10px 0 14px}
    .filters{display:flex;gap:10px;flex-wrap:wrap;align-items:end;margin:10px 0 16px}
    .filters .field{flex:1 1 220px}
    .filters label{display:block;font-weight:600;margin:0 0 6px}
    .filters input,.filters select{width:100%;padding:10px;border:1px solid #ccc;border-radius:8px}
    .filters .actions{display:flex;gap:10px;flex-wrap:wrap}
    table{width:100%;border-collapse:collapse}
    th,td{padding:10px;border-bottom:1px solid #eee;text-align:left;white-space:nowrap}
    th{font-weight:700}
  </style>
</head>
<body>

<?php include __DIR__ . '/partials_admin_nav.php'; ?>

<main class="container">
  <div class="topbar">
    <h2 style="margin:0">Reservas</h2>
    <a class="btn" href="<?= base_url('admin/booking_create.php') ?>">➕ Crear reserva</a>
  </div>

  <!-- ✅ Filtros -->
  <form method="get" action="<?= base_url('admin/bookings.php') ?>" class="filters">

  

    <!-- Campo a buscar -->
    <div class="field">
      <label for="field">Buscar por</label>
      <select id="field" name="field">
        <option value="id"      <?= $field==='id'?'selected':'' ?>>ID reserva</option>
        <option value="client"  <?= $field==='client'?'selected':'' ?>>Cliente</option>
        <option value="product" <?= $field==='product'?'selected':'' ?>>Producto</option>
        <option value="status"  <?= $field==='status'?'selected':'' ?>>Estado</option>
      </select>
    </div>

    <!-- Texto -->
    <div class="field">
      <label for="q">Texto</label>
      <input id="q" name="q" type="search"
             placeholder="Escribí para filtrar…"
             value="<?= sanitize($search) ?>">
    </div>

    <div class="actions">
      <button class="btn" type="submit">Filtrar</button>
      <a class="btn ghost" href="<?= base_url('admin/bookings.php') ?>">Limpiar</a>
    </div>
  </form>

  <!-- ✅ Tabla -->
  <div style="overflow:auto">
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Cliente</th>
          <th>Producto</th>
          <th>Desde</th>
          <th>Hasta</th>
          <th>Días</th>
          <th>Total</th>
          <th>Estado</th>
          <th>Acciones</th>
        </tr>
      </thead>

      <tbody>
        <?php if (!$bookings): ?>
          <tr><td colspan="9">No hay reservas con esos filtros.</td></tr>
        <?php else: ?>
          <?php foreach($bookings as $b): ?>
          <tr>
            <td><?= (int)$b['id'] ?></td>
            <td><?= sanitize($b['renter'] ?? '') ?></td>
            <td><?= sanitize($b['item'] ?? '') ?></td>
            <td><?= sanitize($b['start_date'] ?? '') ?></td>
            <td><?= sanitize($b['end_date'] ?? '') ?></td>
            <td><?= (int)($b['days'] ?? 0) ?></td>
            <td>€<?= number_format((float)($b['total_amount'] ?? 0), 2) ?></td>
            <td><?= sanitize($b['status'] ?? '') ?></td>
            <td>
              <a href="<?= base_url('admin/booking_edit.php?id='.(int)$b['id']) ?>">✏ Editar</a>
              &nbsp;|&nbsp;
              <a href="<?= base_url('admin/booking_delete.php?id='.(int)$b['id']) ?>"
                 onclick="return confirm('¿Eliminar reserva?')">🗑 Borrar</a>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

</main>
</body>
</html>
