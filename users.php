<?php
session_start();
include "db.php";
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'manager') {
    header('Location: login.php'); exit();
}
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $name = $_POST['name'] ?? '';
    $pass = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'worker';
    if ($username && $pass) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username=?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $error = "Login zajęty!";
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO users (username, password, role, name) VALUES (?, ?, ?, ?)")->execute([$username, $hash, $role, $name]);
            header('Location: users.php');
            exit();
        }
    } else {
        $error = "Podaj login i hasło!";
    }
}

if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    if ($id != $_SESSION['user']['id']) {
        $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
    }
    header('Location: users.php');
    exit();
}
$users = $pdo->query("SELECT * FROM users ORDER BY role DESC, name ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Pracownicy</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/lux/bootstrap.min.css">
</head>
<body>
<?php include "navbar.php"; ?>
<div class="container mt-4">
    <a href="dashboard.php" class="btn btn-secondary mb-3">Panel główny</a>
    <h2>Pracownicy</h2>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?=$error?></div>
    <?php endif; ?>
    <form method="post" class="row mb-4">
        <div class="col">
            <input type="text" name="username" required class="form-control" placeholder="Login">
        </div>
        <div class="col">
            <input type="text" name="name" class="form-control" placeholder="Imię">
        </div>
        <div class="col">
            <input type="password" name="password" required class="form-control" placeholder="Hasło">
        </div>
        <div class="col">
            <select name="role" class="form-control">
                <option value="worker">Pracownik</option>
                <option value="manager">Manager</option>
            </select>
        </div>
        <div class="col">
            <button class="btn btn-primary">Dodaj pracownika</button>
        </div>
    </form>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Login</th>
                <th>Imię</th>
                <th>Rola</th>
                <th>Akcja</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?=$u['username']?></td>
                <td><?=$u['name']?></td>
                <td><?=$u['role']?></td>
                <td>
                    <?php if ($u['id'] != $_SESSION['user']['id']): ?>
                        <a href="users.php?delete=<?=$u['id']?>" class="btn btn-danger btn-sm" onclick="return confirm('Usunąć pracownika?')">Usuń</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>