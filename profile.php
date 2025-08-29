<?php
session_start();
include "db.php";
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit(); }
$user = $_SESSION['user'];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $photo = $user['photo'];
    if (isset($_FILES['photo']) && $_FILES['photo']['tmp_name']) {
        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $photo = "user_" . $user['id'] . "." . $ext;
        move_uploaded_file($_FILES['photo']['tmp_name'], $photo);
    }
    $stmt = $pdo->prepare("UPDATE users SET name=?, photo=? WHERE id=?");
    $stmt->execute([$name, $photo, $user['id']]);
    $_SESSION['user']['name'] = $name;
    $_SESSION['user']['photo'] = $photo;
    header('Location: profile.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Profil pracownika</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/lux/bootstrap.min.css">
</head>
<body>
<?php include "navbar.php"; ?>
<div class="container mt-4">
    <a href="dashboard.php" class="btn btn-secondary mb-3">Panel główny</a>
    <h2>Profil pracownika</h2>
    <form method="post" enctype="multipart/form-data" class="col-md-6">
        <div class="mb-2">
            <label>Imię i nazwisko</label>
            <input type="text" name="name" required class="form-control" value="<?=htmlspecialchars($user['name'])?>">
        </div>
        <div class="mb-2">
            <label>Zdjęcie profilowe</label><br>
            <img src="<?=($user['photo']??'user.png')?>" alt="avatar" style="width:80px;height:80px;object-fit:cover;border-radius:50%;"><br>
            <input type="file" name="photo" accept="image/*" class="form-control">
        </div>
        <button class="btn btn-primary">Zapisz zmiany</button>
    </form>
</div>
</body>
</html>