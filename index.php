<?php
session_start();
include "db.php";
$stmt = $pdo->query("SELECT * FROM posts ORDER BY created_at DESC");
$posts = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Restauracja - Aktualności</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/lux/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        .news-card { border-radius: 1rem; box-shadow: 0 2px 12px rgba(0,0,0,0.07); overflow: hidden; }
        .news-photo { max-height: 260px; object-fit: cover; width: 100%; border-bottom: 1px solid #eee; }
        .news-date { font-size: 0.95em; color: #777; }
        .news-short { font-size: 1.05em; }
    </style>
</head>
<body>
<?php include "navbar.php"; ?>
<div class="container mt-5">
    <h1 class="mb-4">Aktualności restauracji</h1>
    <?php foreach ($posts as $p): 
        $maxLen = 300;
        $content = strip_tags($p['content']);
        if(mb_strlen($content) > $maxLen) {
            $short = mb_substr($content, 0, $maxLen);
            $lastSpace = mb_strrpos($short, ' ');
            if($lastSpace !== false) $short = mb_substr($short, 0, $lastSpace);
            $short .= '...';
            $showMore = true;
        } else {
            $short = $content;
            $showMore = false;
        }
    ?>
        <div class="card news-card mb-4">
            <?php if ($p['photo']): ?>
                <img src="<?=$p['photo']?>" alt="Zdjęcie wpisu" class="news-photo">
            <?php endif; ?>
            <div class="card-body">
                <h3 class="card-title"><?=$p['title']?></h3>
                <div class="news-date mb-2">
                    <i class="bi bi-calendar3"></i>
                    <?=date('d.m.Y', strtotime($p['created_at']))?>
                </div>
                <div class="news-short mb-2"><?=$short?></div>
                <?php if ($showMore): ?>
                    <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalPost<?=$p['id']?>">
                        Czytaj więcej <i class="bi bi-chevron-right"></i>
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <div class="modal fade" id="modalPost<?=$p['id']?>" tabindex="-1" aria-labelledby="modalLabel<?=$p['id']?>" aria-hidden="true">
          <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
              <div class="modal-header">
                <h4 class="modal-title" id="modalLabel<?=$p['id']?>"><?=$p['title']?></h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zamknij"></button>
              </div>
              <div class="modal-body">
                <?php if ($p['photo']): ?>
                    <img src="<?=$p['photo']?>" alt="Zdjęcie wpisu" class="img-fluid mb-3" style="max-height:300px; object-fit:cover;">
                <?php endif; ?>
                <div class="news-date mb-3">
                    <i class="bi bi-calendar3"></i>
                    <?=date('d.m.Y', strtotime($p['created_at']))?>
                </div>
                <div class="fs-5"><?=nl2br(htmlspecialchars($p['content']))?></div>
              </div>
            </div>
          </div>
        </div>
    <?php endforeach; ?>
    <hr>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>