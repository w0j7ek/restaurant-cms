<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$user = $_SESSION['user'] ?? null;
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4">
  <div class="container-fluid">
    <a class="navbar-brand" href="index.php">Restauracja</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Menu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNavbar">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link" href="index.php">Aktualności</a></li>
        <li class="nav-item"><a class="nav-link" href="menu_public.php">Menu</a></li>
        <li class="nav-item"><a class="nav-link" href="zamowienia_takeaway.php">Zamów</a></li>
        <li class="nav-item"><a class="nav-link" href="reservations_public.php">Rezerwacje</a></li>
        <li class="nav-item"><a class="nav-link" href="moje_rezerwacje.php">Moje rezerwacje</a></li>
        <li class="nav-item"><a class="nav-link" href="opinions.php">Opinie</a></li>
        <?php if ($user): ?>
          <li class="nav-item"><a class="nav-link" href="dashboard.php">Panel</a></li>
        <?php endif; ?>
      </ul>
      <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
        <?php if ($user): ?>
            <li class="nav-item"><span class="nav-link"><?=$user['name']?> (<?=$user['role']?>)</span></li>
            <li class="nav-item"><a class="nav-link text-danger" href="logout.php">Wyloguj</a></li>
        <?php else: ?>
            <li class="nav-item"><a class="nav-link" href="login.php">Panel pracownika</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>