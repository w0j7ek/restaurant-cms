<?php
session_start();
include "db.php";
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit(); }
$user = $_SESSION['user'];
$isManager = $user['role'] === 'manager';
$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? 0;

if ($action === 'delete' && $id) {
    $stmt = $pdo->prepare("SELECT * FROM reservations WHERE id=?");
    $stmt->execute([$id]);
    $r = $stmt->fetch();
    if ($r && ($isManager || $r['user_id'] == $user['id'])) {
        $pdo->prepare("DELETE FROM reservations WHERE id=?")->execute([$id]);
        header('Location: reservations.php');
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $date = $_POST['date'] ?? '';
    $table = $_POST['table_number'] ?? '';
    $guests = $_POST['guests'] ?? '';
    $comment = $_POST['comment'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $stmt = $pdo->prepare("INSERT INTO reservations (name, date, table_number, guests, comment, user_id, phone) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$name, $date, $table, $guests, $comment, $user['id'], $phone]);
    header('Location: reservations.php');
    exit();
}

$stmt = $pdo->query("SELECT r.*, u.name AS uname FROM reservations r LEFT JOIN users u ON r.user_id=u.id ORDER BY r.date DESC");
$reservations = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Rezerwacje</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/lux/bootstrap.min.css">
</head>
<body>
<?php include "navbar.php"; ?>
<div class="container mt-4">
    <a href="dashboard.php" class="btn btn-secondary mb-3">Panel główny</a>
    <h2>Rezerwacje stolików</h2>
    <form method="post" class="mb-4 mt-3">
        <div class="mb-2">
            <input type="text" name="name" required class="form-control" placeholder="Imię i nazwisko rezerwującego">
        </div>
        <div class="mb-2">
            <input type="datetime-local" name="date" required class="form-control" placeholder="Data i godzina">
        </div>
        <div class="mb-2">
            <input type="number" name="table_number" required class="form-control" placeholder="Numer stolika">
        </div>
        <div class="mb-2">
            <input type="number" name="guests" required min="1" class="form-control" placeholder="Liczba osób">
        </div>
        <div class="mb-2">
            <input type="text" name="phone" required class="form-control" placeholder="Telefon">
        </div>
        <div class="mb-2">
            <textarea name="comment" class="form-control" rows="2" placeholder="Uwagi (opcjonalnie)"></textarea>
        </div>
        <button class="btn btn-primary">Dodaj rezerwację</button>
    </form>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Rezerwujący</th>
                <th>Data</th>
                <th>Stolik</th>
                <th>Osoby</th>
                <th>Telefon</th>
                <th>Uwagi</th>
                <th>Pracownik</th>
                <th>Akcja</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($reservations as $r): ?>
            <tr>
                <td><?=htmlspecialchars($r['name'])?></td>
                <td><?=$r['date']?></td>
                <td><?=$r['table_number']?></td>
                <td><?=$r['guests']?></td>
                <td><?=htmlspecialchars($r['phone'])?></td>
                <td><?=htmlspecialchars($r['comment'])?></td>
                <td><?=$r['uname']?></td>
                <td>
                    <?php if ($isManager || $r['user_id'] == $user['id']): ?>
                        <a href="reservations.php?action=delete&id=<?=$r['id']?>" class="btn btn-danger btn-sm" onclick="return confirm('Usunąć rezerwację?')">Usuń</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>