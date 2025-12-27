<?php
require_once __DIR__ . '/../../api/bootstrap.php';
require_admin();

/* =========================
   Filtros (GET)
========================= */
$search = trim($_GET['q'] ?? '');
$field  = $_GET['field'] ?? 'title'; // id | title | price | owner | status

$allowedFields = [
  'id'     => 'l.id',
  'title'  => 'l.title',
  'price'  => 'l.price_per_day',
  'owner'  => 'u.name',
  'status' => 'l.status',
];

/* =========================
   Query principal
========================= */
$sql = "
  SELECT 
    l.id,
    l.title,
    l.price_per_day,
    l.status,
    u.name AS owner
  FROM listings l
  LEFT JOIN users u ON l.user_id = u.id
  WHERE 1=1
";

$params = [];

if ($search !== '' && isset($allowedFields[$field])) {
  if ($field === 'id') {
    $sql .= " AND l.id = ? ";
    $params[] = (int)$search;
  } elseif ($field === 'price') {
    $sql .= " AND l.price_per_day = ? ";
    $params[] = (float)$search;
  } else {
    $col = $allowedFields[$field];
    $sql .= " AND {$col} LIKE ? ";
    $params[] = '%' . $search . '%';
  }
}

$sql .= " ORDER BY l.id DESC";

$st = db()->prepare($sql);
$st->execute($params);
$listings = $st->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Anuncios | Admin</title>

  <!-- ✅ CSS correcto -->
  <link rel="stylesheet" href="assets/admin.css">

  <style>
    /* fallback si admin.css no tiene estilos de filtros */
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
    <h2 style="margin:0">Anuncios</h2>
    <a class="btn" href="<?= base_url('admin/listing_create.php') ?>">➕ Crear anuncio</a>
  </div>

  <!-- ===================== Filtros ===================== -->
  <form method="get" action="<?= base_url('admin/listings.php') ?>" class="filters">

    <div class="field">
      <label for="field">Filtrar por</label>
      <select id="field" name="field">
        <option value="id"     <?= $field==='id'?'selected':'' ?>>ID</option>
        <option value="title"  <?= $field==='title'?'selected':'' ?>>Título</option>
        <option value="price"  <?= $field==='price'?'selected':'' ?>>Precio por día</option>
        <option value="owner"  <?= $field==='owner'?'selected':'' ?>>Dueño</option>
        <option value="status" <?= $field==='status'?'selected':'' ?>>Estado</option>
      </select>
    </div>

    <div class="field">
      <label for="q">Buscar</label>
      <input
        id="q"
        name="q"
        type="search"
        placeholder="Escribí para buscar…"
        value="<?= sanitize($search) ?>"
      >
    </div>

    <div class="actions">
      <button class="btn" type="submit">Filtrar</button>
      <a class="btn ghost" href="<?= base_url('admin/listings.php') ?>">Limpiar</a>
    </div>
  </form>

  <!-- ===================== Tabla ===================== -->
  <div style="overflow:auto">
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Título</th>
          <th>Precio/día</th>
          <th>Dueño</th>
          <th>Estado</th>
          <th>Acciones</th>
        </tr>
      </thead>

      <tbody>
        <?php if (!$listings): ?>
          <tr>
            <td colspan="6">No hay anuncios con esos filtros.</td>
          </tr>
        <?php else: ?>
          <?php foreach($listings as $l): ?>
          <tr>
            <td><?= (int)$l['id'] ?></td>
            <td><?= sanitize($l['title'] ?? '') ?></td>
            <td>€<?= number_format((float)$l['price_per_day'], 2) ?></td>
            <td><?= sanitize($l['owner'] ?? '') ?></td>
            <td><?= sanitize($l['status'] ?? '') ?></td>
            <td>
              <a href="<?= base_url('admin/listing_edit.php?id='.(int)$l['id']) ?>">✏ Editar</a>
              &nbsp;|&nbsp;
              <a href="<?= base_url('admin/listing_delete.php?id='.(int)$l['id']) ?>"
                 onclick="return confirm('¿Borrar anuncio?')">🗑 Borrar</a>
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
