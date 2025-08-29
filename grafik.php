<?php
session_start();
include "db.php";
if (!isset($_SESSION['user'])) {
    header('Location: login.php'); exit();
}
$user = $_SESSION['user'];
$is_manager = $user['role'] === 'manager';

$users = $pdo->query("SELECT * FROM users ORDER BY name ASC")->fetchAll();

$week_start = isset($_GET['week']) ? $_GET['week'] : date('Y-m-d', strtotime('monday this week'));
$week_start_time = strtotime($week_start);
$days = [];
for ($i=0;$i<7;$i++) {
    $days[] = date('Y-m-d', strtotime("+$i day", $week_start_time));
}
$slots = [
    ['08:00', '15:00'],
    ['15:00', '22:00']
];

if ($is_manager && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_shift'])) {
    $user_id = intval($_POST['user_id']);
    $date = $_POST['date'];
    $start_hour = $_POST['start_hour'];
    $end_hour = $_POST['end_hour'];
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM schedule WHERE user_id=? AND date=? AND ((start_hour < ? AND end_hour > ?) OR (start_hour < ? AND end_hour > ?))");
    $stmt->execute([$user_id, $date, $end_hour, $start_hour, $start_hour, $end_hour]);
    if ($stmt->fetchColumn() == 0) {
        $stmt = $pdo->prepare("INSERT INTO schedule (user_id, date, start_hour, end_hour) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $date, $start_hour, $end_hour]);
    }
    header("Location: grafik.php?week=".urlencode($week_start));
    exit();
}

if ($is_manager && isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    $pdo->prepare("DELETE FROM schedule WHERE id=?")->execute([$del_id]);
    header("Location: grafik.php?week=".urlencode($week_start));
    exit();
}

$stmt = $pdo->prepare("SELECT s.*, u.name FROM schedule s JOIN users u ON u.id=s.user_id WHERE s.date BETWEEN ? AND ?");
$stmt->execute([$days[0], $days[6]]);
$rows = $stmt->fetchAll();

$grafik = [];
foreach ($rows as $row) {
    $start = date('H:i', strtotime($row['start_hour']));
    $end = date('H:i', strtotime($row['end_hour']));
    $slot_key = $start . '-' . $end;
    $grafik[$row['date']][$slot_key][$row['user_id']] = $row;
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Grafik pracy</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/lux/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        body { background:#f8fafc; }
        .grafik-table th, .grafik-table td { text-align:center; vertical-align:middle; }
        .grafik-table thead th { background:#e9edf5; font-weight:700; }
        .grafik-table { border-radius:20px; overflow:hidden; box-shadow:0 2px 12px #dee1e8; }
        .user-draggable { cursor:grab; background:#eaf1fa; border-radius:10px; margin-bottom:10px; padding:10px 18px; font-weight:600; color:#1d3557; font-size:1.08em; transition:box-shadow .2s; box-shadow:0 1px 6px #d1e6f7; }
        .user-draggable:active { box-shadow:0 1px 3px #d1e6f7;}
        .slot-droppable { min-height: 58px; border:2px dashed #bcd9f7; border-radius:12px; background:#f8fafc; transition:background .15s; display:flex; flex-direction:column; align-items:center; justify-content:center; padding:5px 0; }
        .assigned { background:#d4f3e5; border-radius:8px; margin:3px 0; padding:8px 12px; font-weight:500; color:#15664d; box-shadow:0 2px 8px #b7e4c7; display:flex; align-items:center; justify-content:space-between; font-size:1.04em; }
        .slot-droppable.drag-over { background:#e2f9f0; }
        .delete-btn { margin-left:5px; }
        .table th.bg-light { background:#f1f1f1 !important; font-weight:600;}
        .grafik-table td { background:#f9fbfd; }
        .grafik-table td .slot-droppable { background:transparent; }
        .grafik-table td { border:1px solid #dee2e6;}
        .row.mb-3 { margin-bottom:2.8rem!important; }
        .shadow-sm { box-shadow:0 2px 10px #e0e4ea; }
        .card-header { background:#eaf1fa !important; }
        .sticky-header { position:sticky; top:0; z-index:10; }
        @media (max-width: 900px) {
            .grafik-table th, .grafik-table td { font-size:.90em; }
            .user-draggable { padding:8px 12px; font-size:.98em;}
            .assigned { padding:7px 10px; font-size:.97em; }
        }
        .panel-workers { max-width:270px; min-width:170px; }
    </style>
</head>
<body>
<?php include "navbar.php"; ?>
<div class="container py-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h2 class="mb-0 fw-bold">Grafik pracy</h2>
        <form method="get" class="d-flex align-items-center gap-2">
            <label for="week" class="fw-bold fs-6 text-secondary mb-0">Tydzień od:</label>
            <input type="date" name="week" value="<?=htmlspecialchars($week_start)?>" id="week" class="form-control" style="max-width:160px;">
            <button class="btn btn-primary px-3">Pokaż</button>
        </form>
    </div>
    <div class="row mb-3">
        <?php if ($is_manager): ?>
        <div class="col-lg-2 col-md-3 panel-workers">
            <div class="card shadow-sm mb-4">
                <div class="card-header fw-bold">
                    Pracownicy
                </div>
                <div class="card-body p-3" style="background:#f7fbff;">
                    <div id="users-list">
                        <?php foreach ($users as $u): ?>
                            <div class="user-draggable" draggable="true" data-user-id="<?=$u['id']?>">
                                <i class="bi bi-person-fill me-1"></i> <?=htmlspecialchars($u['name'])?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-10 col-md-9">
        <?php else: ?>
        <div class="col-12">
        <?php endif; ?>
            <div class="table-responsive">
                <table class="table table-bordered grafik-table mb-0 shadow-sm">
                    <thead>
                        <tr>
                            <th class="bg-light" style="width:130px;">Dzień</th>
                            <?php foreach ($slots as $slot): ?>
                                <?php $start = $slot[0]; $end = $slot[1]; ?>
                                <th class="bg-light">
                                    <i class="bi bi-clock me-1"></i>
                                    <?=$start?>–<?=$end?>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($days as $d): ?>
                            <tr>
                                <th class="bg-light text-nowrap">
                                    <i class="bi bi-calendar-week me-1"></i><?=date('D', strtotime($d))?><br>
                                    <span class="text-secondary"><?=date('Y-m-d', strtotime($d))?></span>
                                </th>
                                <?php foreach ($slots as $slot): ?>
                                    <?php
                                    $start = $slot[0];
                                    $end = $slot[1];
                                    $slot_key = $start.'-'.$end;
                                    ?>
                                    <td>
                                        <div class="slot-droppable"
                                             <?php if($is_manager): ?>
                                             data-date="<?=$d?>" data-start="<?=$start?>" data-end="<?=$end?>"
                                             <?php endif; ?>>
                                            <?php if (isset($grafik[$d][$slot_key])): ?>
                                                <?php foreach ($grafik[$d][$slot_key] as $uid => $row): ?>
                                                    <div class="assigned">
                                                        <span class="<?=($user['id'] == $row['user_id'] ? 'text-success fw-bold' : '')?>">
                                                            <i class="bi bi-person-badge me-1"></i>
                                                            <?=$row['name']?> (<?=$start?>–<?=$end?>)
                                                        </span>
                                                        <?php if ($is_manager): ?>
                                                        <span>
                                                            <form method="get" style="display:inline;">
                                                                <input type="hidden" name="week" value="<?=htmlspecialchars($week_start)?>">
                                                                <input type="hidden" name="delete" value="<?=$row['id']?>">
                                                                <button class="btn btn-sm btn-outline-danger delete-btn" title="Usuń" onclick="return confirm('Usunąć zmianę?')">
                                                                    <i class="bi bi-trash"></i>
                                                                </button>
                                                            </form>
                                                        </span>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php if ($is_manager): ?>
    <form method="post" id="assign-form" style="display:none;">
        <input type="hidden" name="assign_shift" value="1">
        <input type="hidden" name="user_id" id="assign-user-id">
        <input type="hidden" name="date" id="assign-date">
        <input type="hidden" name="start_hour" id="assign-start-hour">
        <input type="hidden" name="end_hour" id="assign-end-hour">
    </form>
    <?php endif; ?>
</div>
<?php if ($is_manager): ?>
<script>
    document.querySelectorAll('.user-draggable').forEach(function(el){
        el.addEventListener('dragstart', function(e){
            e.dataTransfer.setData('user-id', el.getAttribute('data-user-id'));
        });
    });
    document.querySelectorAll('.slot-droppable').forEach(function(slot){
        slot.addEventListener('dragover', function(e){
            e.preventDefault();
            slot.classList.add('drag-over');
        });
        slot.addEventListener('dragleave', function(e){
            slot.classList.remove('drag-over');
        });
        slot.addEventListener('drop', function(e){
            e.preventDefault();
            slot.classList.remove('drag-over');
            var userId = e.dataTransfer.getData('user-id');
            if (!userId) return;
            var date = slot.getAttribute('data-date');
            var start = slot.getAttribute('data-start');
            var end = slot.getAttribute('data-end');
            document.getElementById('assign-user-id').value = userId;
            document.getElementById('assign-date').value = date;
            document.getElementById('assign-start-hour').value = start;
            document.getElementById('assign-end-hour').value = end;
            document.getElementById('assign-form').submit();
        });
    });
</script>
<?php endif; ?>
<style>
    .drag-over { background:#e2f9f0!important; border-color:#19b47c!important; }
</style>
</body>
</html>