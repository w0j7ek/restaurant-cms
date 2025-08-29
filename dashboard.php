<?php
session_start();
include "db.php";
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit();
}
$user = $_SESSION['user'];
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Panel pracownika</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/lux/bootstrap.min.css">
    <style>
        .sidebar { width: 220px; position: fixed; height: 100vh; background: #f8f9fa; }
        .sidebar .nav-link { color: #333;}
        .photo { width: 50px; height: 50px; object-fit: cover; border-radius: 50%; }
        @media (max-width: 900px) { body {padding-left: 10px;} .sidebar {position: static; height:auto; width:100%;} }
    </style>
</head>
<body>
<?php include "navbar.php"; ?>    
<div class="sidebar p-3">
    <h4>CMS Restauracji</h4>
    <div class="mb-3">
        <img src="<?=($user['photo']??'user.png')?>" alt="avatar" class="photo me-2">
        <span><?=$user['name']?></span>
        <small class="text-muted d-block"><?=$user['role']?></small>
    </div>
    <nav class="nav flex-column mt-3">
        <a href="posts.php" class="nav-link">Aktualności</a>
        <a href="menu.php" class="nav-link">Menu restauracji</a>
        <a href="reservations.php" class="nav-link">Rezerwacje</a>
        <a href="orders_panel.php" class="nav-link">Zamowienia</a>
        <a href="profile.php" class="nav-link">Profil</a>
        <a href="grafik.php" class="nav-link">Grafik</a>
        <?php if ($user['role'] === 'manager'): ?>
            <a href="stats.php" class="nav-link">Raporty</a>
            <a href="opinions_moderate.php" class="nav-link">Opinie</a>
            <a href="users.php" class="nav-link">Pracownicy</a>
            <a href="tables.php" class="nav-link">Stoliki</a>
        <?php endif; ?>
    </nav>
</div>
<div class="container mt-4">
    <h2>Panel pracownika</h2>
    <hr>
</div>
</body>
</html>