<?php
include "db.php";
session_start();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $service = isset($_POST['service_rating']) ? intval($_POST['service_rating']) : 0;
    $food = isset($_POST['food_rating']) ? intval($_POST['food_rating']) : 0;
    $comment = trim($_POST['comment'] ?? '');
    if ($service >= 0 && $service <= 5 && $food >= 0 && $food <= 5) {
        $stmt = $pdo->prepare("INSERT INTO opinions (service_rating, food_rating, comment, approved) VALUES (?, ?, ?, 1)");
        $stmt->execute([$service, $food, $comment]);
        $success = "Dziękujemy za opinię!";
    } else {
        $error = "Wypełnij poprawnie oceny!";
    }
}


$stmt = $pdo->query("SELECT * FROM opinions WHERE approved=1 ORDER BY created_at DESC LIMIT 30");
$opinions = $stmt->fetchAll();


$stmt_avg = $pdo->query("SELECT AVG(service_rating) AS svc, AVG(food_rating) AS food FROM opinions WHERE approved=1");
$avg = $stmt_avg->fetch();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Opinie gości</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/lux/bootstrap.min.css">
    <style>
        .star { color: #fbc02d; font-size:1.6em; margin-right:2px; }
        .opinion { background:#f7f7f9; border-radius:10px; padding:16px 18px; margin-bottom:20px;}
        .rating-stars { user-select:none; }
        .star.selected { color: #ffa000; }
        .star:hover, .star:focus { color: #ffd54f; }
    </style>
</head>
<body>
<?php include "navbar.php"; ?>
<div class="container mt-4">
    <h2>Opinie gości</h2>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    <div class="mb-4">
        <h5>Wystaw opinię</h5>
        <form method="post" class="row g-2">
            <div class="col-md-3">
                <label>Obsługa: </label>
                <div id="service-stars" class="rating-stars" data-for="service_rating" aria-label="Ocena obsługi"></div>
                <input type="hidden" name="service_rating" id="service_rating" value="0">
            </div>
            <div class="col-md-3">
                <label>Jakość dań: </label>
                <div id="food-stars" class="rating-stars" data-for="food_rating" aria-label="Ocena jakości dań"></div>
                <input type="hidden" name="food_rating" id="food_rating" value="0">
            </div>
            <div class="col-md-6">
                <label>Komentarz (opcjonalnie):</label>
                <input type="text" name="comment" class="form-control" maxlength="256">
            </div>
            <div class="col-12 mt-2">
                <button class="btn btn-success">Wyślij opinię</button>
            </div>
        </form>
    </div>
    <div class="mb-4">
        <h5>Średnie oceny:</h5>
        <p>
            Obsługa: <span class="star"><?=number_format($avg['svc'], 2)?></span> / 5
            &nbsp; | &nbsp;
            Jakość dań: <span class="star"><?=number_format($avg['food'], 2)?></span> / 5
        </p>
    </div>
    <div>
        <h5>Ostatnie opinie:</h5>
        <?php foreach ($opinions as $op): ?>
            <div class="opinion">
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
            </div>
        <?php endforeach; ?>
        <?php if (count($opinions) == 0): ?>
            <div class="alert alert-info">Brak opinii do wyświetlenia.</div>
        <?php endif; ?>
    </div>
</div>
<script>
function createStars(containerId, inputId) {
    const container = document.getElementById(containerId);
    container.innerHTML = '';
    for (let i=1; i<=5; i++) {
        let star = document.createElement('span');
        star.textContent = '☆';
        star.className = 'star';
        star.style.cursor = 'pointer';
        star.setAttribute('tabindex', '0');
        star.setAttribute('role', 'button');
        star.setAttribute('aria-label', i + ' gwiazdek');
        star.dataset.value = i;
        star.onclick = function() {
            document.getElementById(inputId).value = i;
            [...container.children].forEach((s, idx) => {
                s.textContent = (idx < i) ? '★' : '☆';
                if (idx < i) {
                    s.classList.add('selected');
                } else {
                    s.classList.remove('selected');
                }
            });
        };
        star.onkeydown = function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                star.onclick();
            }
        };
        container.appendChild(star);
    }
    container.ondblclick = function() {
        document.getElementById(inputId).value = 0;
        [...container.children].forEach(s => {
            s.textContent = '☆';
            s.classList.remove('selected');
        });
    };
}
createStars('service-stars', 'service_rating');
createStars('food-stars', 'food_rating');
</script>
</body>
</html>