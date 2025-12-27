<?php
require_once __DIR__.'/../api/bootstrap.php';
require_login();
$u = current_user();

$st = db()->prepare("
  SELECT 
    l.id,
    l.title,
    l.price_per_day,
    l.status,
    (
      SELECT li.path
      FROM listing_images li
      WHERE li.listing_id = l.id
      ORDER BY li.is_cover DESC, li.id ASC
      LIMIT 1
    ) AS image
  FROM listings l
  WHERE l.user_id = ?
  ORDER BY l.id DESC
");
$st->execute([$u['id']]);
$rows = $st->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Mis anuncios</title>
  <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/css/style_prueba.css') ?>">

</head>
<body>

<header class="header">
  <div class="container nav navp">
    <a class="brand" href="<?= base_url('index.php')?>"><span class="logo"></span><strong>Flooty</strong></a>
    <nav class="actions">
      <a class="btn " href="<?= base_url('listings.php')?>">Explorar</a>
      <a class="btn" href="<?= base_url('my-listings.php')?>">Mis anuncios</a>
      <a class="btn " href="<?= base_url('logout.php')?>">Salir</a>
    </nav>
  </div>
</header>

<main class="container">
  <h1>Mis anuncios</h1>
  <p><a class="btn" href="<?= base_url('create-listing.php')?>">Crear anuncio</a></p>

  <?php if(!$rows): ?>
    <div class="alert">Todavía no tenés anuncios. ¡Creá el primero!</div>
  <?php else: ?>

    <table class="table">
      <tr>
        <th>ID</th>
        <th>Imagen</th>
        <th>Título</th>
        <th>Precio/día</th>
        <th>Estado</th>
        <th>Acciones</th>
      </tr>

      <?php foreach($rows as $r): ?>
        <tr>
          <td><?= (int)$r['id'] ?></td>

          <td>
            <?php if(!empty($r['image'])): ?>
              <img
                src="../uploads/<?= rawurlencode($r['image']) ?>"
                alt="<?= sanitize($r['title']) ?>"
                style="width:80px;height:80px;object-fit:cover;border-radius:10px;display:block;"
                loading="lazy"
              >
            <?php else: ?>
              <span style="opacity:.6;">Sin imagen</span>
            <?php endif; ?>
          </td>

          <td><?= sanitize($r['title']) ?></td>
          <td>€<?= number_format((float)$r['price_per_day'], 2) ?></td>
          <td><?= sanitize($r['status']) ?></td>
          <td class="table-actions">
            <a href="my-listing-edit.php?id=<?= (int)$r['id'] ?>">Editar</a>
            <a href="my-listing-delete.php?id=<?= (int)$r['id'] ?>" onclick="return confirm('¿Eliminar anuncio?')">Eliminar</a>
            <a href="listing.php?id=<?= (int)$r['id'] ?>">Ver</a>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>

  <?php endif; ?>
</main>
</body>
</html>
