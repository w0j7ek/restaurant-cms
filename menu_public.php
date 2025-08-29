<?php
include "db.php";
session_start();
$categories = ["Przystawki", "Zupy", "Dania główne", "Desery", "Napoje", "inne"];
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Menu restauracji</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/lux/bootstrap.min.css">
</head>
<body>
<?php include "navbar.php"; ?>
<div class="container mt-4">
    <h1>Menu restauracji</h1>
    <?php foreach ($categories as $cat): ?>
        <h2 class="mt-4"><?=$cat?></h2>
        <div class="row">
        <?php
        $stmt = $pdo->prepare("SELECT * FROM menu WHERE category=? ORDER BY is_special DESC, name ASC");
        $stmt->execute([$cat]);
        $menu = $stmt->fetchAll();
        foreach ($menu as $m):
        ?>
            <div class="col-md-4 mb-3">
                <div class="card">
                    <?php if ($m['photo']): ?>
                        <img src="<?=$m['photo']?>" alt="Zdjęcie" class="card-img-top" style="max-height:180px;object-fit:cover;">
                    <?php endif; ?>
                    <div class="card-body">
                        <h5 class="card-title"><?=$m['name']?> <?=($m['is_special']?' <span class="badge bg-warning">Danie dnia</span>':'')?></h5>
                        <p class="card-text"><?=nl2br(htmlspecialchars($m['description']))?></p>
                        <p class="fw-bold"><?=$m['price']?> PLN</p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</div>
</body>
</html>