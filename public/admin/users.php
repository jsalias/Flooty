<?php
require_once __DIR__ . '/../../api/bootstrap.php';
require_admin();

/* =========================
   Filtros (GET)
========================= */
$search = trim($_GET['q'] ?? '');
$field  = $_GET['field'] ?? 'name'; // id | name | email | role

$allowedFields = [
  'id'    => 'id',
  'name'  => 'name',
  'email' => 'email',
  'role'  => 'role',
];

/* =========================
   Query
========================= */
$sql = "SELECT id, name, email, role FROM users WHERE 1=1";
$params = [];

if ($search !== '' && isset($allowedFields[$field])) {
  if ($field === 'id') {
    $sql .= " AND id = ? ";
    $params[] = (int)$search;
  } else {
    $col = $allowedFields[$field];
    $sql .= " AND {$col} LIKE ? ";
    $params[] = '%' . $search . '%';
  }
}

$sql .= " ORDER BY id DESC";

$st = db()->prepare($sql);
$st->execute($params);
$users = $st->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Usuarios | Admin</title>

  <!-- ✅ ruta correcta -->
  <link rel="stylesheet" href="assets/admin.css">

  <style>
    /* fallback por si admin.css no tiene estilos de filtros */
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
    <h2 style="margin:0">Usuarios</h2>
    <a class="btn" href="<?= base_url('admin/user_create.php') ?>">➕ Crear usuario</a>
  </div>

  <!-- ✅ filtros -->
  <form method="get" action="<?= base_url('admin/users.php') ?>" class="filters">

    <div class="field">
      <label for="field">Filtrar por</label>
      <select id="field" name="field">
        <option value="id"    <?= $field==='id'?'selected':'' ?>>ID</option>
        <option value="name"  <?= $field==='name'?'selected':'' ?>>Nombre</option>
        <option value="email" <?= $field==='email'?'selected':'' ?>>Email</option>
        <option value="role"  <?= $field==='role'?'selected':'' ?>>Rol</option>
      </select>
    </div>

    <div class="field">
      <label for="q">Buscar</label>
      <input id="q" name="q" type="search"
             placeholder="Escribí para buscar…"
             value="<?= sanitize($search) ?>">
    </div>

    <div class="actions">
      <button class="btn" type="submit">Filtrar</button>
      <a class="btn ghost" href="<?= base_url('admin/users.php') ?>">Limpiar</a>
    </div>
  </form>

  <!-- ✅ tabla -->
  <div style="overflow:auto">
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Nombre</th>
          <th>Email</th>
          <th>Rol</th>
          <th>Acciones</th>
        </tr>
      </thead>

      <tbody>
        <?php if (!$users): ?>
          <tr><td colspan="5">No hay usuarios con esos filtros.</td></tr>
        <?php else: ?>
          <?php foreach($users as $u): ?>
          <tr>
            <td><?= (int)$u['id'] ?></td>
            <td><?= sanitize($u['name'] ?? '') ?></td>
            <td><?= sanitize($u['email'] ?? '') ?></td>
            <td><?= sanitize($u['role'] ?? '') ?></td>
            <td>
              <a href="<?= base_url('admin/user_edit.php?id='.(int)$u['id']) ?>">✏ Editar</a>
              &nbsp;|&nbsp;
              <a href="<?= base_url('admin/user_delete.php?id='.(int)$u['id']) ?>"
                 onclick="return confirm('¿Borrar usuario?')">🗑 Borrar</a>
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
