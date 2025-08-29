<?php
session_start();
include "db.php";
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'manager') {
    header('Location: login.php'); exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_table'])) {
    $nr = intval($_POST['table_number']);
    $seats = intval($_POST['seats']);
    $x = intval($_POST['grid_x']);
    $y = intval($_POST['grid_y']);
    if ($nr && $seats) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tables WHERE grid_x=? AND grid_y=?");
        $stmt->execute([$x, $y]);
        if ($stmt->fetchColumn() == 0) {
            $pdo->prepare("INSERT INTO tables (table_number, seats, grid_x, grid_y, enabled) VALUES (?, ?, ?, ?, 1)")->execute([$nr, $seats, $x, $y]);
        }
    }
    header("Location: tables.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_table'])) {
    $id = intval($_POST['edit_id']);
    $nr = intval($_POST['edit_table_number']);
    $seats = intval($_POST['edit_seats']);
    $enabled = isset($_POST['edit_enabled']) ? 1 : 0;
    if ($id && $nr && $seats) {
        $pdo->prepare("UPDATE tables SET table_number=?, seats=?, enabled=? WHERE id=?")->execute([$nr, $seats, $enabled, $id]);
    }
    header("Location: tables.php");
    exit();
}

if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    $pdo->prepare("DELETE FROM tables WHERE id=?")->execute([$del_id]);
    header("Location: tables.php");
    exit();
}

$tables = [];
foreach ($pdo->query("SELECT * FROM tables") as $row) {
    $tables[$row['grid_x'] . '-' . $row['grid_y']] = $row;
}

$room_grid = [
    [1,1,0,0,0,0,1,1],
    [1,1,0,0,0,0,1,1],
    [1,1,1,1,1,1,1,1],
    [1,1,1,1,1,1,1,1],
    [1,1,1,1,1,1,1,1],
];
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Zarządzanie stolikami</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/lux/bootstrap.min.css">
    <style>
        .main-title { font-weight:700; font-size:2em; text-align:center; margin-bottom:10px;}
        .subtitle { color:#1976d2; font-weight:500; text-align:center; margin-bottom:30px;}
        .grid-room { display:grid; grid-template-columns: repeat(8,80px); grid-template-rows: repeat(5,80px); gap:22px; background:#fff; border-radius:36px; padding:40px 30px 30px 30px; width:max-content; margin:auto; box-shadow:0 8px 40px rgba(0,0,0,.08);}
        .grid-cell { border-radius:18px; background:transparent; display:flex; align-items:center; justify-content:center; height:80px; position:relative;}
        .grid-cell.room { background:#eaf1fa; }
        .stolik { border-radius: 50%; width: 68px; height: 68px; background: #1976d2; color: #fff; display:flex; flex-direction:column; align-items:center; justify-content:center; font-size: 1em; box-shadow: 0 3px 12px rgba(0,0,0,.10); cursor: pointer; transition: transform .13s, box-shadow .13s, background .13s; border: 3px solid #e3eaf3; position:relative;}
        .stolik:hover { transform: scale(1.10); box-shadow: 0 6px 18px rgba(0,0,0,.14);}
        .stolik.niedostepny { background: #f44336 !important; color: #fff !important; border:3px solid #e3eaf3 !important; opacity: 0.90;}
        .stolik .nr { font-size: 2em; font-weight: 700; margin-bottom: 0; margin-top: 0; text-align: center;}
        .stolik .desc { font-size: 1em; font-weight: 500; margin-top: 2px; text-align: center;}
        .del-btn { position:absolute; top:-8px; right:-8px; font-size:1em; color:#c00; background:#fff; border-radius:50%; border:1px solid #eee; width:24px; height:24px; display:flex; align-items:center; justify-content:center; cursor:pointer;}
        .del-btn:hover { background:#ffc9c9; color:#a00; }
        .add-cell-link { display:flex; align-items:center; justify-content:center; width:60px; height:60px; border-radius:50%; background:rgba(25,118,210,0.08); color:#1976d2; font-size:2em; cursor:pointer; border:2px dashed #bcd9f7; transition:background .11s;}
        .add-cell-link:hover { background:#eaf1fa; color:#11599e; }
        .modal-bg { position:fixed; left:0;top:0; width:100vw; height:100vh; background:rgba(0,0,0,.27); display:none; align-items:center; justify-content:center; z-index:99;}
        .modal-box { background:#fff; padding:36px 30px 26px 30px; border-radius:22px; box-shadow:0 8px 40px rgba(0,0,0,.18); max-width:400px; width:100%; position:relative;}
        .modal-close { position:absolute; top:13px; right:18px; background:transparent; border:none; font-size:1.8em; color:#666; }
        .modal-box h4 { font-size:1.20em; font-weight:600; margin-top:10px;}
        .modal-box .mb-2 {margin-bottom:14px;}
        @media (max-width: 900px) {
            .grid-room {grid-template-columns: repeat(8,40px);grid-template-rows: repeat(5,40px);gap:10px;padding:10px;}
            .stolik {width:36px;height:36px;}
            .add-cell-link {width:32px;height:32px;}
        }
        #qr-edit-box img {max-width:180px;}
        #qr-edit-box {text-align:center;}
    </style>
    <script>
        function openAddModal(x, y) {
            document.getElementById("modal-bg-add").style.display = "flex";
            document.getElementById("modal-x").value = x;
            document.getElementById("modal-y").value = y;
            document.getElementById("modal-pos").innerText = "X: " + x + " Y: " + y;
        }
        function closeAddModal() {
            document.getElementById("modal-bg-add").style.display = "none";
        }
        function openEditModal(id, nr, seats, enabled) {
            document.getElementById("modal-bg-edit").style.display = "flex";
            document.getElementById("edit-id").value = id;
            document.getElementById("edit-table_number").value = nr;
            document.getElementById("edit-seats").value = seats;
            document.getElementById("edit-enabled").checked = (enabled == 1);
            document.getElementById("edit-info").innerText = "ID: " + id + ", Nr: " + nr + ", Miejsc: " + seats;
            showQrEditBox(nr);
        }
        function closeEditModal() {
            document.getElementById("modal-bg-edit").style.display = "none";
        }
        function showQrEditBox(nr) {
            let url = location.origin + '/zamowienia_stolik.php?table=' + nr;
            document.getElementById("qr-link-edit").value = url;
            let qrimg = document.createElement('img');
            qrimg.src = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' + encodeURIComponent(url);
            qrimg.alt = "QR code";
            qrimg.style.maxWidth = "180px";
            let qrbox = document.getElementById("qr-edit-box");
            qrbox.innerHTML = "";
            qrbox.appendChild(qrimg);
            document.getElementById("qr-download-btn").href = qrimg.src;
        }
    </script>
</head>
<body>
<?php include "navbar.php"; ?>
<div class="container mt-4">
    <div class="main-title">Zarządzanie stolikami</div>
    <div class="subtitle">Układ sali – kliknij w <span style="color:#1976d2;font-weight:bold;">+</span> aby dodać stolik lub w stolik, aby edytować. Możesz także wyłączyć stolik z rezerwacji.<br>
    <b>Każdy stolik posiada swój kod QR do zamówień – podgląd dostępny w oknie edycji stolika.</b></div>
    <div class="grid-room mb-4">
    <?php for ($y=0;$y<5;$y++): for ($x=0;$x<8;$x++):
        $key = $x.'-'.$y;
        $is_room = $room_grid[$y][$x];
        ?>
        <div class="grid-cell <?= $is_room ? 'room' : '' ?>">
            <?php if ($is_room): ?>
                <?php if (isset($tables[$key])): $t=$tables[$key]; ?>
                    <div class="stolik<?= ($t['enabled'] == 0 ? ' niedostepny' : '') ?>"
                        title="<?=($t['enabled']?'Edytuj':'Wyłączony')?> stolik <?=$t['table_number']?>, <?=$t['seats']?> os."
                        onclick="openEditModal('<?=$t['id']?>','<?=$t['table_number']?>','<?=$t['seats']?>','<?=$t['enabled']?>')">
                        <div class="nr"><?=$t['table_number']?></div>
                        <div class="desc"><?=$t['seats']?>&nbsp;os.</div>
                        <form method="get" style="display:inline;">
                            <input type="hidden" name="delete" value="<?=$t['id']?>">
                            <button type="submit" class="del-btn" onclick="return confirm('Usunąć stolik?')">&times;</button>
                        </form>
                    </div>
                <?php else: ?>
                    <button class="add-cell-link" onclick="openAddModal(<?=$x?>,<?=$y?>)" title="Dodaj stolik">+</button>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php endfor; endfor; ?>
    </div>
</div>

<div id="modal-bg-add" class="modal-bg">
    <div class="modal-box">
        <button class="modal-close" onclick="closeAddModal()">&times;</button>
        <h4 class="mb-2">Dodaj stolik</h4>
        <div class="mb-2" style="font-size:.95em;">Pozycja: <span id="modal-pos"></span></div>
        <form method="post">
            <input type="hidden" name="add_table" value="1">
            <input type="hidden" name="grid_x" id="modal-x">
            <input type="hidden" name="grid_y" id="modal-y">
            <div class="mb-2"><input type="number" name="table_number" required min="1" placeholder="Numer stolika" class="form-control"></div>
            <div class="mb-2"><input type="number" name="seats" required min="1" placeholder="Liczba miejsc" class="form-control"></div>
            <button class="btn btn-primary w-100">Dodaj</button>
        </form>
    </div>
</div>

<div id="modal-bg-edit" class="modal-bg">
    <div class="modal-box">
        <button class="modal-close" onclick="closeEditModal()">&times;</button>
        <h4>Edytuj stolik</h4>
        <div class="mb-2" id="edit-info" style="font-size:.95em;"></div>
        <form method="post">
            <input type="hidden" name="edit_table" value="1">
            <input type="hidden" name="edit_id" id="edit-id">
            <div class="mb-2"><input type="number" name="edit_table_number" id="edit-table_number" required min="1" placeholder="Numer stolika" class="form-control"></div>
            <div class="mb-2"><input type="number" name="edit_seats" id="edit-seats" required min="1" placeholder="Liczba miejsc" class="form-control"></div>
            <div class="mb-2 form-check">
                <input type="checkbox" name="edit_enabled" id="edit-enabled" class="form-check-input">
                <label for="edit-enabled" class="form-check-label">Stolik aktywny (włączony do rezerwacji)</label>
            </div>
            <div class="mb-2">
                <label>Kod QR do zamówień przy tym stoliku:</label><br>
                <div id="qr-edit-box"></div>
                <input type="text" id="qr-link-edit" readonly class="form-control mt-2 mb-1">
                <a id="qr-download-btn" class="btn btn-sm btn-outline-primary" download="qr_stolik.png" target="_blank">Pobierz QR</a>
            </div>
            <button class="btn btn-success w-100">Zapisz zmiany</button>
        </form>
    </div>
</div>
<script>
    document.getElementById("modal-bg-add").addEventListener('click', function(e){
        if(e.target === this) closeAddModal();
    });
    document.getElementById("modal-bg-edit").addEventListener('click', function(e){
        if(e.target === this) closeEditModal();
    });
</script>
</body>
</html>