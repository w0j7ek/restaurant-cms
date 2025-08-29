<?php
include "db.php";

$phone = $_POST['phone'] ?? $_GET['phone'] ?? '';
$del = $_GET['delete'] ?? '';
$edit_id = $_POST['edit_id'] ?? '';
$info = '';

if ($del && $phone) {
    $stmt = $pdo->prepare("DELETE FROM reservations WHERE id=? AND phone=?");
    $stmt->execute([$del, $phone]);
    $info = "Rezerwacja anulowana.";
}

if ($edit_id && $phone) {
    $stmt = $pdo->prepare("SELECT * FROM reservations WHERE id=? AND phone=?");
    $stmt->execute([$edit_id, $phone]);
    $res = $stmt->fetch();

    if ($res) {
        $new_time = $_POST['edit_time'] ?? '';
        $new_duration = intval($_POST['edit_duration'] ?? 1);
        $table_nr = $res['table_number'];
        $date = date('Y-m-d', strtotime($res['date']));
        $start = strtotime($date.' '.$new_time);
        $end = $start + $new_duration*3600;
        $allowed_start = strtotime($date.' 10:00');
        $allowed_end = strtotime($date.' 22:00');
        $conflict = false;

        $stmt2 = $pdo->prepare("SELECT * FROM reservations WHERE table_number=? AND DATE(date)=? AND id<>?");
        $stmt2->execute([$table_nr, $date, $edit_id]);
        foreach ($stmt2->fetchAll() as $r) {
            $res_start = strtotime($date.' '.date('H:i', strtotime($r['date'])));
            $duration_res = $r['guests'] ? intval($r['guests']) : 1;
            $res_end = $res_start + $duration_res*3600;
            if ($start < $res_end && $end > $res_start) {
                $conflict = true;
                break;
            }
        }
        if ($start < $allowed_start || $end > $allowed_end) $conflict = true;

        if (!$conflict) {
            $stmt3 = $pdo->prepare("UPDATE reservations SET date=?, guests=? WHERE id=? AND phone=?");
            $stmt3->execute([$date.' '.$new_time, $new_duration, $edit_id, $phone]);
            $info = "Rezerwacja zmieniona.";
        } else {
            $info = "Wybrana godzina koliduje z inną rezerwacją lub jest poza godzinami otwarcia!";
        }
    }
}

$reservations = [];
if ($phone) {
    $stmt = $pdo->prepare("SELECT * FROM reservations WHERE phone=? ORDER BY date DESC");
    $stmt->execute([$phone]);
    $reservations = $stmt->fetchAll();
}

$edit_mode = isset($_GET['edit']) && $_GET['edit'] && $phone;
$edit_res = null;
if ($edit_mode) {
    $stmt = $pdo->prepare("SELECT * FROM reservations WHERE id=? AND phone=?");
    $stmt->execute([$_GET['edit'], $phone]);
    $edit_res = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Moje rezerwacje</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/lux/bootstrap.min.css">
</head>
<body>
<?php include "navbar.php"; ?>
<div class="container mt-4">
    <h2>Podgląd rezerwacji</h2>
    <form method="post" class="mb-3 col-md-6">
        <input type="text" name="phone" required class="form-control" placeholder="Wpisz swój numer telefonu" value="<?=htmlspecialchars($phone)?>">
        <button class="btn btn-primary mt-2">Pokaż rezerwacje</button>
    </form>
    <?php if ($info): ?><div class="alert alert-info"><?=$info?></div><?php endif; ?>

    <?php if ($edit_mode && $edit_res): ?>
        <div class="card mb-4 col-md-6">
            <div class="card-body">
                <h5 class="card-title">Edycja rezerwacji nr <?=$edit_res['id']?></h5>
                <form method="post">
                    <input type="hidden" name="phone" value="<?=htmlspecialchars($phone)?>">
                    <input type="hidden" name="edit_id" value="<?=$edit_res['id']?>">
                    <div class="mb-2">
                        <label>Godzina rozpoczęcia:</label>
                        <input type="time" name="edit_time" required class="form-control"
                               value="<?=date('H:i', strtotime($edit_res['date']))?>">
                    </div>
                    <div class="mb-2">
                        <label>Czas pobytu:</label>
                        <select name="edit_duration" required class="form-control">
                            <?php for($i=1;$i<=3;$i++): ?>
                                <option value="<?=$i?>" <?=$edit_res['guests']==$i?'selected':''?>><?=$i?> godzin<?=($i>1?'y':'a')?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <button class="btn btn-success">Zapisz zmiany</button>
                    <a href="moje_rezerwacje.php?phone=<?=urlencode($phone)?>" class="btn btn-secondary ms-2">Anuluj</a>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($phone): ?>
        <?php if (count($reservations)): ?>
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Imię i nazwisko</th>
                        <th>Data</th>
                        <th>Stolik</th>
                        <th>Czas pobytu [h]</th>
                        <th>Uwagi</th>
                        <th>Akcja</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($reservations as $r): ?>
                    <tr>
                        <td><?=htmlspecialchars($r['name'])?></td>
                        <td><?=date('Y-m-d H:i', strtotime($r['date']))?></td>
                        <td><?=$r['table_number']?></td>
                        <td><?=$r['guests']?></td>
                        <td><?=htmlspecialchars($r['comment'])?></td>
                        <td>
                            <a href="?edit=<?=$r['id']?>&phone=<?=urlencode($phone)?>" class="btn btn-info btn-sm">Edytuj</a>
                            <a href="?delete=<?=$r['id']?>&phone=<?=urlencode($phone)?>" class="btn btn-danger btn-sm" onclick="return confirm('Na pewno anulować rezerwację?')">Anuluj</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="alert alert-warning">Brak rezerwacji dla podanego numeru telefonu.</div>
        <?php endif; ?>
    <?php endif; ?>
</div>
</body>
</html>