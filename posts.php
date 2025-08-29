<?php
session_start();
include "db.php";
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit(); }
$user = $_SESSION['user'];
$isManager = $user['role'] === 'manager';
$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? 0;

// Obsługa usuwania
if ($action === 'delete' && $id) {
    $stmt = $pdo->prepare("SELECT * FROM posts WHERE id=?");
    $stmt->execute([$id]);
    $post = $stmt->fetch();
    if ($post && ($isManager || $post['user_id'] == $user['id'])) {
        if ($post['photo'] && file_exists($post['photo'])) { unlink($post['photo']); }
        $pdo->prepare("DELETE FROM posts WHERE id=?")->execute([$id]);
        header('Location: posts.php');
        exit();
    }
}

// Obsługa dodawania
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['mode'] === 'add') {
    $title = $_POST['title'] ?? '';
    $content = $_POST['content'] ?? '';
    $photo = '';
    if (isset($_FILES['photo']) && $_FILES['photo']['tmp_name']) {
        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $photo = "post_" . time() . "." . $ext;
        move_uploaded_file($_FILES['photo']['tmp_name'], $photo);
    }
    $stmt = $pdo->prepare("INSERT INTO posts (title, content, photo, user_id) VALUES (?, ?, ?, ?)");
    $stmt->execute([$title, $content, $photo, $user['id']]);
    header('Location: posts.php');
    exit();
}

// Obsługa edycji
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['mode'] === 'edit' && isset($_POST['edit_id'])) {
    $edit_id = intval($_POST['edit_id']);
    $title = $_POST['edit_title'] ?? '';
    $content = $_POST['edit_content'] ?? '';
    $photo = $_POST['current_photo'] ?? '';
    // Obsługa nowego zdjęcia
    if (isset($_FILES['edit_photo']) && $_FILES['edit_photo']['tmp_name']) {
        // Usuwa stare zdjęcie, jeśli istnieje
        if ($photo && file_exists($photo)) { unlink($photo); }
        $ext = pathinfo($_FILES['edit_photo']['name'], PATHINFO_EXTENSION);
        $photo = "post_" . time() . "." . $ext;
        move_uploaded_file($_FILES['edit_photo']['tmp_name'], $photo);
    }
    $stmt = $pdo->prepare("UPDATE posts SET title=?, content=?, photo=? WHERE id=?");
    $stmt->execute([$title, $content, $photo, $edit_id]);
    header('Location: posts.php');
    exit();
}

$stmt = $pdo->query("SELECT p.*, u.name FROM posts p LEFT JOIN users u ON u.id=p.user_id ORDER BY p.created_at DESC");
$posts = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Aktualności</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/lux/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        .avatar-circle {
            width: 42px; height: 42px; font-size: 1.3rem;
            background: #2979ff; color: #fff;
            border-radius: 50%; display: flex; align-items: center; justify-content: center;
            margin-right: 12px;
        }
        .card-post {
            border-radius: 1rem;
            box-shadow: 0 2px 12px rgba(0,0,0,0.07);
        }
        .post-photo {
            max-height: 260px; object-fit: cover;
            border-radius: 0.8rem;
        }
        .card-footer {
            background: #f8f9fa;
        }
    </style>
</head>
<body>
<?php include "navbar.php"; ?>
<div class="container mt-4">
    <a href="dashboard.php" class="btn btn-secondary mb-3"><i class="bi bi-arrow-left"></i> Panel główny</a>
    <h2 class="mb-4">Aktualności restauracji</h2>
    <!-- Dodaj wpis -->
    <form method="post" enctype="multipart/form-data" class="mb-5 p-4 rounded-3 shadow-sm" style="background:#f3f5fa;">
        <input type="hidden" name="mode" value="add">
        <div class="mb-3">
            <input type="text" name="title" required class="form-control form-control-lg" placeholder="Tytuł wpisu">
        </div>
        <div class="mb-3">
            <textarea name="content" required class="form-control" rows="3" placeholder="Treść wpisu"></textarea>
        </div>
        <div class="mb-3">
            <label class="form-label">Zdjęcie (opcjonalnie):</label>
            <input type="file" name="photo" accept="image/*" class="form-control">
        </div>
        <button class="btn btn-primary btn-lg"><i class="bi bi-plus-circle me-1"></i> Dodaj wpis</button>
    </form>
    <!-- Lista postów -->
    <?php foreach ($posts as $p): ?>
        <div class="card card-post mb-4">
            <div class="row g-0">
                <?php if ($p['photo']): ?>
                    <div class="col-md-4 text-center py-4 px-2">
                        <img src="<?=$p['photo']?>" alt="Zdjęcie wpisu" class="img-fluid post-photo shadow-sm">
                    </div>
                <?php endif; ?>
                <div class="<?= $p['photo'] ? 'col-md-8' : 'col-md-12' ?>">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-2">
                            <div class="avatar-circle"><?=mb_strtoupper(mb_substr($p['name'],0,1))?></div>
                            <h5 class="card-title mb-0"><?=$p['title']?></h5>
                        </div>
                        <p class="card-text"><?=nl2br(htmlspecialchars($p['content']))?></p>
                    </div>
                    <div class="card-footer d-flex justify-content-between align-items-center">
                        <small class="text-muted">
                            <i class="bi bi-calendar3 me-1"></i><?=date('d.m.Y H:i', strtotime($p['created_at']))?>
                            &nbsp;•&nbsp;<i class="bi bi-person-circle me-1"></i><?=$p['name']?>
                        </small>
                        <?php if ($isManager || $p['user_id'] == $user['id']): ?>
                            <div>
                                <button class="btn btn-outline-primary btn-sm me-2" data-bs-toggle="modal" data-bs-target="#editModal<?=$p['id']?>">
                                    <i class="bi bi-pencil"></i> Edytuj
                                </button>
                                <a href="posts.php?action=delete&id=<?=$p['id']?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Usunąć wpis?')">
                                    <i class="bi bi-trash"></i> Usuń
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <!-- Modal edycji -->
        <div class="modal fade" id="editModal<?=$p['id']?>" tabindex="-1" aria-labelledby="editModalLabel<?=$p['id']?>" aria-hidden="true">
          <div class="modal-dialog">
            <form class="modal-content" method="post" enctype="multipart/form-data">
                <input type="hidden" name="mode" value="edit">
                <input type="hidden" name="edit_id" value="<?=$p['id']?>">
                <input type="hidden" name="current_photo" value="<?=$p['photo']?>">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel<?=$p['id']?>">Edytuj wpis</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zamknij"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <input type="text" name="edit_title" required class="form-control form-control-lg" value="<?=htmlspecialchars($p['title'])?>" placeholder="Tytuł wpisu">
                    </div>
                    <div class="mb-3">
                        <textarea name="edit_content" required class="form-control" rows="4" placeholder="Treść wpisu"><?=htmlspecialchars($p['content'])?></textarea>
                    </div>
                    <div class="mb-3">
                        <?php if ($p['photo']): ?>
                            <div class="mb-2">
                                <img src="<?=$p['photo']?>" alt="Zdjęcie wpisu" class="img-fluid rounded shadow-sm" style="max-width:120px;">
                            </div>
                        <?php endif; ?>
                        <label class="form-label">Nowe zdjęcie (opcjonalnie):</label>
                        <input type="file" name="edit_photo" accept="image/*" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Anuluj</button>
                    <button class="btn btn-success"><i class="bi bi-save me-1"></i> Zapisz zmiany</button>
                </div>
            </form>
          </div>
        </div>
    <?php endforeach; ?>
</div>
<!-- Bootstrap JS dla modali -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>