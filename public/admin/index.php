<?php
require_once __DIR__ . '/../../api/bootstrap.php';
require_admin();
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Admin — Footy</title>
<link rel="stylesheet" href="assets/admin.css">
</head>
<body>
  
<?php include __DIR__.'/partials_admin_nav.php'; ?>
<main class="container">
  <h2>Panel administrador</h2>
  <div class="grid" style="grid-template-columns:1fr 1fr 1fr">
    <a class="card" href="users.php"><div class="p"><strong>Usuarios</strong></div></a>
    <a class="card" href="listings.php"><div class="p"><strong>Anuncios</strong></div></a>
    <a class="card" href="bookings.php"><div class="p"><strong>Reservas</strong></div></a>
    <a class="card" href="categories.php"><div class="p"><strong>Categorias</strong></div></a>
  </div>
</main>
</body>
</html>