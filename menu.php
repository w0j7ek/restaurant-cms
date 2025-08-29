<?php
session_start();
include "db.php";
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit(); }
$user = $_SESSION['user'];
$isManager = $user['role'] === 'manager';
$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? 0;
$categories = ["Przystawki", "Zupy", "Dania główne", "Desery", "Napoje", "inne"];

if ($action === 'delete' && $id && $isManager) {
    $stmt = $pdo->prepare("SELECT * FROM menu WHERE id=?");
    $stmt->execute([$id]);
    $m = $stmt->fetch();
    if ($m && $m['photo'] && file_exists($m['photo'])) { unlink($m['photo']); }
    $pdo->prepare("DELETE FROM menu WHERE id=?")->execute([$id]);
    header('Location: menu.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name'], $_POST['form_type']) && $_POST['form_type'] === 'add') {
    $name = $_POST['name'];
    $desc = $_POST['description'];
    $price = $_POST['price'];
    $special = isset($_POST['is_special']) ? 1 : 0;
    $category = $_POST['category'] ?? 'inne';
    if (!in_array($category, $categories)) $category = 'inne';
    $photo = '';
    if (isset($_FILES['photo']) && $_FILES['photo']['tmp_name']) {
        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $photo = "menu_" . time() . "." . $ext;
        move_uploaded_file($_FILES['photo']['tmp_name'], $photo);
    }
    $stmt = $pdo->prepare("INSERT INTO menu (name, description, price, is_special, photo, category) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$name, $desc, $price, $special, $photo, $category]);
    header('Location: menu.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_id'], $_POST['form_type']) && $_POST['form_type'] === 'edit' && $isManager) {
    $edit_id = intval($_POST['edit_id']);
    $name = $_POST['edit_name'];
    $desc = $_POST['edit_description'];
    $price = $_POST['edit_price'];
    $special = isset($_POST['edit_is_special']) ? 1 : 0;
    $category = $_POST['edit_category'] ?? 'inne';
    if (!in_array($category, $categories)) $category = 'inne';
    $photo = $_POST['edit_old_photo'] ?? '';
    if (isset($_FILES['edit_photo']) && $_FILES['edit_photo']['tmp_name']) {
        if ($photo && file_exists($photo)) { unlink($photo); }
        $ext = pathinfo($_FILES['edit_photo']['name'], PATHINFO_EXTENSION);
        $photo = "menu_" . time() . "." . $ext;
        move_uploaded_file($_FILES['edit_photo']['tmp_name'], $photo);
    }
    $stmt = $pdo->prepare("UPDATE menu SET name=?, description=?, price=?, is_special=?, photo=?, category=? WHERE id=?");
    $stmt->execute([$name, $desc, $price, $special, $photo, $category, $edit_id]);
    header('Location: menu.php');
    exit();
}

$stmt = $pdo->query("SELECT * FROM menu ORDER BY is_special DESC, name ASC");
$menu = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Menu restauracji</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/lux/bootstrap.min.css">
    <script>
        function openEditModal(id, name, description, price, is_special, photo, category) {
            document.getElementById('edit-modal').style.display = 'block';
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_description').value = description;
            document.getElementById('edit_price').value = price;
            document.getElementById('edit_is_special').checked = (is_special == 1);
            document.getElementById('edit_old_photo').value = photo;
            document.getElementById('edit_category').value = category;
            document.getElementById('edit_photo_preview').src = photo ? photo : '';
            document.getElementById('edit_photo_preview').style.display = photo ? 'block' : 'none';
        }
        function closeEditModal() {
            document.getElementById('edit-modal').style.display = 'none';
        }
    </script>
    <style>
        #edit-modal { display:none; position:fixed; left:0;top:0; width:100vw; height:100vh; background:rgba(0,0,0,.25); z-index:99; align-items:center; justify-content:center;}
        #edit-modal-box { background:#fff; padding:32px; border-radius:16px; max-width:400px; margin:auto;}
        #edit_photo_preview {max-width:100%;max-height:140px;display:none;margin-bottom:12px;}
    </style>
</head>
<body>
<?php include "navbar.php"; ?>
<div class="container mt-4">
    <a href="dashboard.php" class="btn btn-secondary mb-3">Panel główny</a>
    <h2>Menu restauracji</h2>
    <?php if ($isManager): ?>
    <form method="post" enctype="multipart/form-data" class="mb-4 mt-3">
        <input type="hidden" name="form_type" value="add">
        <div class="mb-2">
            <input type="text" name="name" required class="form-control" placeholder="Nazwa dania">
        </div>
        <div class="mb-2">
            <textarea name="description" required class="form-control" rows="2" placeholder="Opis"></textarea>
        </div>
        <div class="row mb-2">
            <div class="col">
                <input type="number" name="price" required step="0.01" min="0" class="form-control" placeholder="Cena [PLN]">
            </div>
            <div class="col">
                <label><input type="checkbox" name="is_special"> Danie dnia</label>
            </div>
        </div>
        <div class="mb-2">
            <select name="category" required class="form-select">
                <?php foreach($categories as $cat): ?>
                    <option value="<?=$cat?>"><?=$cat?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-2">
            <label>Zdjęcie (opcjonalnie): <input type="file" name="photo" accept="image/*"></label>
        </div>
        <button class="btn btn-primary">Dodaj pozycję</button>
    </form>
    <?php endif; ?>
    <div class="row">
    <?php foreach ($menu as $m): ?>
        <div class="col-md-4 mb-3">
            <div class="card">
                <?php if ($m['photo']): ?>
                    <img src="<?=$m['photo']?>" alt="Zdjęcie" class="card-img-top" style="max-height:180px;object-fit:cover;">
                <?php endif; ?>
                <div class="card-body">
                    <h5 class="card-title"><?=$m['name']?> <?=($m['is_special']?' <span class="badge bg-warning">Danie dnia</span>':'')?></h5>
                    <p class="card-text"><?=nl2br(htmlspecialchars($m['description']))?></p>
                    <p class="fw-bold"><?=$m['price']?> PLN</p>
                    <p class="text-muted small"><?=$m['category']?></p>
                    <?php if ($isManager): ?>
                        <a href="javascript:void(0)" class="btn btn-info btn-sm"
                            onclick="openEditModal('<?=$m['id']?>','<?=htmlspecialchars($m['name'], ENT_QUOTES)?>','<?=htmlspecialchars($m['description'], ENT_QUOTES)?>','<?=$m['price']?>','<?=$m['is_special']?>','<?=$m['photo']?>','<?=htmlspecialchars($m['category'], ENT_QUOTES)?>')">Edytuj</a>
                        <a href="menu.php?action=delete&id=<?=$m['id']?>" class="btn btn-danger btn-sm" onclick="return confirm('Usunąć pozycję?')">Usuń</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    </div>
</div>
<div id="edit-modal">
    <div id="edit-modal-box">
        <button class="btn btn-sm btn-secondary mb-2 float-end" onclick="closeEditModal()">Zamknij</button>
        <h5>Edytuj pozycję</h5>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="form_type" value="edit">
            <input type="hidden" name="edit_id" id="edit_id">
            <input type="hidden" name="edit_old_photo" id="edit_old_photo">
            <div class="mb-2">
                <input type="text" name="edit_name" id="edit_name" required class="form-control" placeholder="Nazwa dania">
            </div>
            <div class="mb-2">
                <textarea name="edit_description" id="edit_description" required class="form-control" rows="2" placeholder="Opis"></textarea>
            </div>
            <div class="row mb-2">
                <div class="col">
                    <input type="number" name="edit_price" id="edit_price" required step="0.01" min="0" class="form-control" placeholder="Cena [PLN]">
                </div>
                <div class="col">
                    <label><input type="checkbox" name="edit_is_special" id="edit_is_special"> Danie dnia</label>
                </div>
            </div>
            <div class="mb-2">
                <select name="edit_category" id="edit_category" required class="form-select">
                    <?php foreach($categories as $cat): ?>
                        <option value="<?=$cat?>"><?=$cat?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-2">
                <img id="edit_photo_preview" alt="Zdjęcie">
                <label>Nowe zdjęcie: <input type="file" name="edit_photo" accept="image/*"></label>
            </div>
            <button class="btn btn-success w-100">Zapisz zmiany</button>
        </form>
    </div>
</div>
</body>
</html>