<?php
session_start();
include "db.php";

$today = date('Y-m-d');
$selected_date = isset($_GET['date']) ? $_GET['date'] : $today;

$tables = [];
$table_index = [];
foreach ($pdo->query("SELECT * FROM tables") as $row) {
    $tables[$row['grid_x'] . '-' . $row['grid_y']] = $row;
    $table_index[$row['table_number']] = $row;
}

// UWAGA: pobieraj rezerwacje dla $selected_date z POST jeśli wysyłamy rezerwację AJAX lub POST!
$reservation_query_date = $selected_date;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['date'])) {
        $reservation_query_date = $_POST['date'];
    }
}

$reservations = [];
$stmt = $pdo->prepare("SELECT table_number, TIME(date) as time, guests, date, id FROM reservations WHERE DATE(date)=?");
$stmt->execute([$reservation_query_date]);
foreach ($stmt->fetchAll() as $r) {
    $tid = $r['table_number'];
    if (!isset($reservations[$tid])) $reservations[$tid] = [];
    $reservations[$tid][] = $r;
}

$room_grid = [
    [1,1,0,0,0,0,1,1],
    [1,1,0,0,0,0,1,1],
    [1,1,1,1,1,1,1,1],
    [1,1,1,1,1,1,1,1],
    [1,1,1,1,1,1,1,1],
];

$info = '';

function validate_reservation($table_nr, $date, $time, $duration, $table_index, $reservations) {
    if ($date < date('Y-m-d')) {
        return [true, 'Nie można rezerwować dat wstecznych!'];
    }
    $start = strtotime($date.' '.$time);
    $end = $start + $duration*3600;
    $allowed_start = strtotime($date.' 10:00');
    $allowed_end = strtotime($date.' 22:00');
    $conflict = false;
    $info = '';

    if (!isset($table_index[$table_nr]) || $table_index[$table_nr]['enabled'] != 1) {
        $conflict = true;
        $info = 'Stolik jest wyłączony z rezerwacji!';
    } else if ($start < $allowed_start || $end > $allowed_end) {
        $conflict = true;
        $info = 'Rezerwacja możliwa tylko w godzinach otwarcia (10:00-22:00)!';
    } else {
        if (isset($reservations[$table_nr])) {
            foreach($reservations[$table_nr] as $res) {
                $res_start = strtotime($date.' '.$res['time']);
                $duration_res = $res['guests'] ? intval($res['guests']) : 1;
                $res_end = $res_start + $duration_res*3600;
                if ($start < $res_end && $end > $res_start) {
                    $conflict = true;
                    $info = 'Wybrany stolik jest już zajęty w tym czasie!';
                    break;
                }
            }
        }
    }
    return [$conflict, $info];
}

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['ajax']) && $_POST['ajax']=='1') {
    $table_nr = intval($_POST['table_number']);
    $date = $_POST['date'];
    $time = $_POST['time'];
    $duration = intval($_POST['duration']);
    // pobierz rezerwacje dla wybranego dnia!
    $current_reservations = [];
    $stmt = $GLOBALS['pdo']->prepare("SELECT table_number, TIME(date) as time, guests, date, id FROM reservations WHERE DATE(date)=?");
    $stmt->execute([$date]);
    foreach ($stmt->fetchAll() as $r) {
        $tid = $r['table_number'];
        if (!isset($current_reservations[$tid])) $current_reservations[$tid] = [];
        $current_reservations[$tid][] = $r;
    }
    list($conflict, $info) = validate_reservation($table_nr, $date, $time, $duration, $table_index, $current_reservations);
    if (!$conflict) {
        $phone = isset($_POST['phone']) ? $_POST['phone'] : '';
        $stmt = $pdo->prepare("INSERT INTO reservations (name, date, table_number, guests, comment, user_id, phone) VALUES (?, ?, ?, ?, ?, NULL, ?)");
        $stmt->execute([$_POST['name'], $date.' '.$time, $_POST['table_number'], $duration, $_POST['comment'], $phone]);
        echo json_encode(['ok'=>true, 'info'=>'Rezerwacja wysłana! Dziękujemy.']);
    } else {
        echo json_encode(['ok'=>false, 'info'=>$info]);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['table_number'],$_POST['name'],$_POST['phone'],$_POST['date'],$_POST['time'],$_POST['duration'])) {
    $table_nr = intval($_POST['table_number']);
    $date = $_POST['date'];
    $time = $_POST['time'];
    $duration = intval($_POST['duration']);
    // pobierz rezerwacje dla wybranego dnia!
    $current_reservations = [];
    $stmt = $GLOBALS['pdo']->prepare("SELECT table_number, TIME(date) as time, guests, date, id FROM reservations WHERE DATE(date)=?");
    $stmt->execute([$date]);
    foreach ($stmt->fetchAll() as $r) {
        $tid = $r['table_number'];
        if (!isset($current_reservations[$tid])) $current_reservations[$tid] = [];
        $current_reservations[$tid][] = $r;
    }
    list($conflict, $info) = validate_reservation($table_nr, $date, $time, $duration, $table_index, $current_reservations);
    if (!$conflict) {
        $stmt = $pdo->prepare("INSERT INTO reservations (name, date, table_number, guests, comment, user_id, phone) VALUES (?, ?, ?, ?, ?, NULL, ?)");
        $stmt->execute([$_POST['name'], $date.' '.$time, $_POST['table_number'], $duration, $_POST['comment'], $_POST['phone']]);
        $info = 'Rezerwacja wysłana! Dziękujemy.';
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Rezerwacje stolików</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/lux/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        .main-title { font-weight:700; font-size:2em; letter-spacing:1px; text-align:center; margin-bottom:10px;}
        .subtitle { color:#1976d2; font-weight:500; text-align:center; margin-bottom:30px;}
        .grid-room { 
            display:grid;
            grid-template-columns: repeat(8,80px);
            grid-template-rows: repeat(5,80px);
            gap:22px;
            background:#fff;
            border-radius:36px;
            padding:40px 30px 30px 30px;
            width:max-content;
            margin:auto;
            box-shadow:0 8px 40px rgba(0,0,0,.08);
        }
        .grid-cell { 
            border-radius:18px;
            background:transparent;
            display:flex; align-items:center; justify-content:center; height:80px; position:relative; 
        }
        .grid-cell.room { background:#eaf1fa; }
        .stolik {
            border-radius: 50%;
            width: 68px; height: 68px;
            background: #1976d2;
            color: #fff;
            display:flex; flex-direction:column; align-items:center; justify-content:center;
            font-size: 1em;
            box-shadow: 0 3px 12px rgba(0,0,0,.10);
            cursor: pointer;
            transition: transform .13s, box-shadow .13s, background .13s;
            border: 3px solid #e3eaf3;
            position:relative;
        }
        .stolik:hover { transform: scale(1.10); box-shadow: 0 6px 18px rgba(0,0,0,.14);}
        .stolik.zajety { background:#bfc9d7 !important; color:#666; cursor:not-allowed; border:3px solid #dde4ee;}
        .stolik.niedostepny {
            background: #f44336 !important;
            color: #fff !important;
            cursor: not-allowed !important;
            border:3px solid #e3eaf3 !important;
            opacity: 0.90;
            pointer-events: none;
        }
        .stolik .nr {
            font-size: 2em;
            font-weight: 700;
            line-height: 1;
            margin-bottom: 0;
            margin-top: 0;
            text-align: center;
            letter-spacing: 1px;
        }
        .stolik .desc {
            font-size: 1em;
            font-weight: 500;
            margin-top: 2px;
            text-align: center;
        }
        .modal-bg { position:fixed; left:0;top:0; width:100vw; height:100vh; background:rgba(0,0,0,.27); display:none; align-items:center; justify-content:center; z-index:99;}
        .modal-box { background:#fff; padding:36px 30px 26px 30px; border-radius:22px; box-shadow:0 8px 40px rgba(0,0,0,.18); max-width:400px; width:100%; position:relative;}
        .modal-close { position:absolute; top:13px; right:18px; background:transparent; border:none; font-size:1.8em; color:#666; }
        .modal-box h4 { font-size:1.25em; font-weight:600; margin-top:10px;}
        .modal-box .mb-2 {margin-bottom:14px;}
        .hours-list { background:#f5f5f8; border-radius:10px; padding:8px 12px; margin-bottom:15px; font-size:.97em;}
        .hours-list li {margin-bottom:2px;}
        .btn-primary { background:#1976d2; border:none;}
        .btn-primary:hover { background:#11599e;}
        .btn-success { background:#43a047; border:none;}
        .btn-success:hover { background:#336d34;}
        #toast {
            position: fixed;
            top: 30px;
            left: 50%;
            transform: translateX(-50%);
            min-width: 320px;
            max-width: 90vw;
            z-index: 99999;
            display: none;
            padding: 18px 26px;
            border-radius: 14px;
            font-size: 1.07em;
            font-weight: 500;
            box-shadow: 0 6px 24px rgba(0,0,0,.14);
            background: #fff;
            color: #333;
        }
        #toast.success { border: 2px solid #43a047; color:#43a047;}
        #toast.error { border: 2px solid #d32f2f; color:#d32f2f;}
        @media (max-width: 900px) {
            .grid-room {grid-template-columns: repeat(8,40px);grid-template-rows: repeat(5,40px);gap:10px;padding:10px;}
            .stolik {width:36px;height:36px;}
            #toast {font-size:1em;}
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
</head>
<body>
<?php include "navbar.php"; ?>
<div class="container mt-4">
    <div class="main-title">Rezerwacja stolika</div>
    <div class="subtitle">Wybierz dzień oraz stolik, aby sprawdzić godziny dostępności.</div>
    <form method="get" id="dateForm" class="d-flex justify-content-center align-items-center mb-3 gap-2">
        <label for="date" class="me-2">Wybierz dzień:</label>
        <input type="date" name="date" id="date" value="<?=htmlspecialchars($selected_date)?>" class="form-control" style="max-width:180px;" min="<?=htmlspecialchars($today)?>" onchange="this.form.submit()">
    </form>
    <div class="grid-room mb-4">
    <?php for ($y=0;$y<5;$y++): for ($x=0;$x<8;$x++):
        $key = $x.'-'.$y;
        $is_room = $room_grid[$y][$x];
        ?>
        <div class="grid-cell <?= $is_room ? 'room' : '' ?>">
            <?php
            if ($is_room && isset($tables[$key])):
                $t = $tables[$key];
                $is_niedostepny = false;
                if (!isset($t['enabled']) || $t['enabled'] != 1) {
                    $is_niedostepny = true;
                } else {
                    $can_book = false;
                    foreach ([1,2,3] as $dur) {
                        for ($h=10; $h <= 22 - $dur; $h++) {
                            $slot_free = true;
                            if (isset($reservations[$t['table_number']])) {
                                foreach($reservations[$t['table_number']] as $res) {
                                    $start = strtotime($reservation_query_date.' '.$res['time']);
                                    $duration_res = $res['guests'] ? intval($res['guests']) : 1;
                                    $end = $start + $duration_res*3600;
                                    $slot_start = strtotime($reservation_query_date.' '.str_pad($h,2,'0',STR_PAD_LEFT).':00');
                                    $slot_end = $slot_start + $dur*3600;
                                    if ($slot_start < $end && $slot_end > $start) {
                                        $slot_free = false;
                                        break;
                                    }
                                }
                            }
                            if ($slot_free) {
                                $can_book = true;
                                break 2;
                            }
                        }
                    }
                    if (!$can_book) $is_niedostepny = true;
                }
            ?>
            <div class="stolik<?= $is_niedostepny ? ' niedostepny' : '' ?>"
                title="<?= $t['table_number'] . ', ' . $t['seats'] . ' os.' ?>"
                <?php if (!$is_niedostepny): ?>
                onclick="openModal(<?=$x?>,<?=$y?>,<?=$t['table_number']?>,<?=$t['seats']?>)"
                <?php endif; ?>>
                <div class="nr"><?=$t['table_number']?></div>
                <div class="desc"><?=$t['seats']?>&nbsp;os.</div>
            </div>
            <?php endif; ?>
        </div>
    <?php endfor; endfor; ?>
    </div>
    <?php if ($info): ?>
        <div class="alert alert-info"><?=$info?></div>
    <?php endif; ?>
</div>
<div id="modal-bg" class="modal-bg">
    <div class="modal-box">
        <button class="modal-close" onclick="closeModal()">&times;</button>
        <h4>Rezerwacja stolika</h4>
        <div class="mb-2">Stolik nr <b id="modal-table-nr"></b> (<span id="modal-table-os"></span> os.)</div>
        <div class="mb-2">
            <b>Zajęte godziny tego dnia:</b>
            <ul id="modal-busy-hours" class="hours-list"></ul>
        </div>
        <form method="post" autocomplete="off">
            <input type="hidden" name="table_number" id="modal-table_number">
            <input type="hidden" name="x" id="modal-x">
            <input type="hidden" name="y" id="modal-y">
            <input type="hidden" name="date" id="modal-date">
            <div class="mb-2">
                <label for="modal-time">Godzina rozpoczęcia:</label>
                <input type="text" name="time" id="modal-time" required class="form-control" value="10:00">
            </div>
            <div class="mb-2">
                <label for="modal-duration">Czas pobytu:</label>
                <select name="duration" id="modal-duration" required class="form-control">
                    <option value="1">1 godzina</option>
                    <option value="2">2 godziny</option>
                    <option value="3">3 godziny</option>
                </select>
            </div>
            <div class="mb-2"><input type="text" name="name" required placeholder="Imię i nazwisko" class="form-control"></div>
            <div class="mb-2"><input type="text" name="phone" required placeholder="Telefon" class="form-control"></div>
            <div class="mb-2"><textarea name="comment" placeholder="Uwagi" class="form-control"></textarea></div>
            <button class="btn btn-success w-100">Zarezerwuj</button>
        </form>
    </div>
</div>
<div id="toast"></div>
<script>
    let reservations = <?=json_encode($reservations)?>;
    let selected_date = "<?=htmlspecialchars($selected_date)?>";
    function openModal(x,y, nr, os) {
        document.getElementById("modal-bg").style.display = "flex";
        document.getElementById("modal-table-nr").textContent = nr;
        document.getElementById("modal-table-os").textContent = os;
        document.getElementById("modal-x").value = x;
        document.getElementById("modal-y").value = y;
        document.getElementById("modal-table_number").value = nr;
        document.getElementById("modal-date").value = selected_date;
        showBusyHours(nr);
        setTimeout(() => {
            flatpickr("#modal-time", {
                enableTime: true,
                noCalendar: true,
                dateFormat: "H:i",
                time_24hr: true,
                minTime: "10:00",
                maxTime: "22:00",
                defaultHour: 10
            });
        }, 100);
    }
    function closeModal() {
        document.getElementById("modal-bg").style.display = "none";
    }
    function showBusyHours(tableNr) {
        let list = document.getElementById("modal-busy-hours");
        list.innerHTML = "";
        if(reservations[tableNr]) {
            let busy = reservations[tableNr];
            busy.sort((a,b)=>a.time.localeCompare(b.time));
            busy.forEach(res => {
                let start = res.time.substring(0,5);
                let duration = res.guests ? parseInt(res.guests) : 1;
                let startHour = parseInt(start.split(':')[0]);
                let startMin = parseInt(start.split(':')[1]);
                let endDate = new Date(0,0,0,startHour+duration,startMin);
                let end = endDate.getHours().toString().padStart(2,"0") + ":" + endDate.getMinutes().toString().padStart(2,"0");
                let li = document.createElement("li");
                li.textContent = start + " - " + end;
                list.appendChild(li);
            });
        } else {
            list.innerHTML = "<li>Brak rezerwacji na ten dzień.</li>";
        }
    }
    document.getElementById("modal-bg").addEventListener('click', function(e){
        if(e.target === this) closeModal();
    });
    function showToast(text, type) {
        let toast = document.getElementById('toast');
        toast.textContent = text;
        toast.className = '';
        toast.classList.add(type === 'success' ? 'success' : 'error');
        toast.style.display = 'block';
        setTimeout(() => { toast.style.display = 'none'; }, 3500);
    }
    document.querySelector('#modal-bg form').onsubmit = function(e) {
        e.preventDefault();
        let form = this;
        let fd = new FormData(form);
        fd.append('ajax', '1');
        fetch('reservations_public.php', {
            method: 'POST',
            body: fd
        })
        .then(r => r.json())
        .then(res => {
            if (res.ok) {
                closeModal();
                showToast(res.info, 'success');
                setTimeout(()=>{location.reload();}, 1200);
            } else {
                showToast(res.info, 'error');
            }
        });
    };
</script>
</body>
</html>