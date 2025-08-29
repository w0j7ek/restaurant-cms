<?php
session_start();
include "db.php";
if (!isset($_SESSION['user'])) {
    header("Location: login.php"); exit();
}
$user = $_SESSION['user'];
$is_manager = $user['role'] === 'manager';

$status_map = [
    "new" => "Nowe",
    "in_progress" => "W realizacji",
    "ready" => "Gotowe",
    "done" => "Zrealizowane"
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['status']) && $is_manager) {
    $id = intval($_POST['order_id']);
    $status = $_POST['status'];
    if (array_key_exists($status, $status_map)) {
        $pdo->prepare("UPDATE orders SET status=? WHERE id=?")->execute([$status, $id]);
    }
    header("Location: orders_panel.php");
    exit();
}

$q = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 100");
$orders = $q->fetchAll();

function render_items($items_json) {
    $items = json_decode($items_json,true);
    if (!$items) return '';
    $out = '<ul class="mb-0">';
    foreach ($items as $i) {
        $out .= '<li>'.htmlspecialchars($i['name']).' x'.$i['qty'];
        if (!empty($i['comment'])) $out .= ' <span class="text-muted">('.htmlspecialchars($i['comment']).')</span>';
        $out .= '</li>';
    }
    $out .= '</ul>';
    return $out;
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Zamówienia – panel obsługi</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/lux/bootstrap.min.css">
    <style>
        .order-row.new {background:#e3f1ff;}
        .order-row.ready {background:#e2ffe3;}
        .order-row.done {background:#f6f6f6;}
    </style>
</head>
<body>
<?php include "navbar.php"; ?>
<div class="container mt-4">
    <h2>Panel zamówień</h2>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>ID</th>
                <th>Typ</th>
                <th>Stolik</th>
                <th>Dania</th>
                <th>Imię</th>
                <th>Telefon</th>
                <th>Odbiór</th>
                <th>Status</th>
                <?php if ($is_manager): ?><th>Akcja</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
            <tr class="order-row <?=$o['status']?>">
                <td><?=$o['id']?></td>
                <td><?=$o['order_type']=='table'?'Stolik':'Na wynos'?></td>
                <td><?=$o['order_type']=='table'?($o['table_number']??''):''?></td>
                <td><?=render_items($o['items'])?></td>
                <td><?=htmlspecialchars($o['name'])?></td>
                <td><?=htmlspecialchars($o['phone'])?></td>
                <td><?=$o['order_type']=='takeaway'?htmlspecialchars($o['pickup_time']):''?></td>
                <td><?=$status_map[$o['status']]?></td>
                <?php if ($is_manager): ?>
                <td>
                    <form method="post" class="d-flex gap-2">
                        <input type="hidden" name="order_id" value="<?=$o['id']?>">
                        <select name="status" class="form-select form-select-sm">
                            <?php foreach ($status_map as $k=>$v): ?>
                                <option value="<?=$k?>" <?=$o['status']==$k?'selected':''?>><?=$v?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-sm btn-primary">Zmień</button>
                    </form>
                </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>