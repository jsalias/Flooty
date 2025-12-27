<?php
require_once __DIR__ . '/../../api/bootstrap.php';
require_admin();

$TABLE = 'categories';

$rows = db()->query("SELECT id, name, slug, created_at FROM {$TABLE} ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Categorías</title>
  <link rel="stylesheet" href="assets/admin.css">
</head>
<body>
<?php include __DIR__ . '/partials_admin_nav.php'; ?>

<main class="container">
  <h2>Categorías</h2>

  <a class="btn" href="category_create.php">➕ Nueva categoría</a>

  <table>
    <tr>
      <th>ID</th>
      <th>Nombre</th>
      <th>Slug</th>
      <th>Creada</th>
      <th>Acciones</th>
    </tr>
    <?php foreach($rows as $c): ?>
    <tr>
      <td><?= $c['id'] ?></td>
      <td><?= htmlspecialchars($c['name']) ?></td>
      <td><?= htmlspecialchars($c['slug']) ?></td>
      <td><?= $c['created_at'] ?></td>
      <td>
        <a href="category_edit.php?id=<?= $c['id'] ?>">✏ Editar</a>
        <a href="category_delete.php?id=<?= $c['id'] ?>" onclick="return confirm('¿Borrar categoría?')">🗑 Borrar</a>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</main>
</body>
</html>
