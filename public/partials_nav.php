<?php
require_once __DIR__ . '/../api/bootstrap.php';
$u = current_user();
?>

<style>
  /* ===== NAVBAR ===== */
  .navbar {
    width: 100%;
    background: #111;
    padding: 14px 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    box-sizing: border-box;
  }

  .nav-left,
  .nav-right {
    display: flex;
    gap: 14px;
    align-items: center;
  }

  .nav-left a,
  .nav-right a {
    color: #fff;
    text-decoration: none;
    font-size: 15px;
    padding: 6px 10px;
  }

  .nav-left a:hover,
  .nav-right a:hover {
    background: #fff;
    color: #111;
    border-radius: 6px;
    transition: 0.25s;
  }

  .navbar-logo {
    font-weight: bold;
    font-size: 18px;
    color: #fff;
  }
</style>

<nav class="navbar">

  <div class="nav-left">
    <a href="<?= base_url('index.php') ?>" class="navbar-logo">FLOOTY</a>
    <!-- <a href="<?= base_url('listings.php') ?>">Explorar</a> -->
  </div>

  <div class="nav-right">
    <?php if ($u): ?>
      <a href="<?= base_url('profile.php') ?>">Mi Cuenta</a>
      <a href="<?= base_url('logout.php') ?>">Cerrar sesión</a>
    <?php else: ?>
      <!-- <a href="<?= base_url('login.php') ?>">Iniciar sesión</a>
      <a href="<?= base_url('register.php') ?>">Registrarse</a> -->
      <a  href="<?= base_url('profile.php') ?>">Mi cuenta</a>

    <?php endif; ?>
  </div>

</nav>

