<?php
session_start();
include "db.php";
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'manager') {
    header("Location: login.php"); exit();
}
$error = '';
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $pdo->prepare("DELETE FROM opinions WHERE id=?")->execute([$id]);
    header("Location: opinions_moderate.php");
    exit();
}
if (isset($_GET['approve'])) {
    $id = intval($_GET['approve']);
    $pdo->prepare("UPDATE opinions SET approved=1 WHERE id=?")->execute([$id]);
    header("Location: opinions_moderate.php");
    exit();
}
if (isset($_GET['block'])) {
    $id = intval($_GET['block']);
    $pdo->prepare("UPDATE opinions SET approved=0 WHERE id=?")->execute([$id]);
    header("Location: opinions_moderate.php");
    exit();
}

$stmt = $pdo->query("SELECT * FROM opinions ORDER BY created_at DESC");
$opinions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Moderacja opinii</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/lux/bootstrap.min.css">
    <style>
        .star { color: #fbc02d; font-size:1.1em; }
        .opinion { background:#f7f7f9; border-radius:10px; padding:14px 16px; margin-bottom:16px;}
        .blocked { background:#ffeaea !important;}
    </style>
</head>
<body>
<?php include "navbar.php"; ?>
<div class="container mt-4">
    <h2>Moderacja opinii gości</h2>
    <div>
        <?php foreach ($opinions as $op): ?>
            <div class="opinion<?=($op['approved']==0?' blocked':'')?>">
                <div>
                    Obsługa:
                    <?php for ($i=1; $i<=5; $i++): ?>
                        <span class="star"><?=($i<=$op['service_rating']?'★':'☆')?></span>
                    <?php endfor; ?>
                    &nbsp;|&nbsp; Jakość dań:
                    <?php for ($i=1; $i<=5; $i++): ?>
                        <span class="star"><?=($i<=$op['food_rating']?'★':'☆')?></span>
                    <?php endfor; ?>
                </div>
                <?php if ($op['comment']): ?>
                    <div class="mt-1"><?=htmlspecialchars($op['comment'])?></div>
                <?php endif; ?>
                <div class="text-muted small mt-1">Dodano: <?=date('Y-m-d H:i', strtotime($op['created_at']))?></div>
                <div class="mt-2">
                    <?php if ($op['approved'] == 1): ?>
                        <a href="?block=<?=$op['id']?>" class="btn btn-warning btn-sm">Zablokuj</a>
                    <?php else: ?>
                        <a href="?approve=<?=$op['id']?>" class="btn btn-success btn-sm">Zatwierdź</a>
                    <?php endif; ?>
                    <a href="?delete=<?=$op['id']?>" class="btn btn-danger btn-sm" onclick="return confirm('Usunąć opinię?')">Usuń</a>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (count($opinions) == 0): ?>
            <div class="alert alert-info">Brak opinii do wyświetlenia.</div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>