<?php
include "db.php";
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'manager') {
    header('Location: login.php'); exit();
}


$orders = $pdo->query("SELECT * FROM orders WHERE 
    (order_type = 'takeaway' AND pickup_time >= DATE_SUB(NOW(), INTERVAL 30 DAY))
    OR
    (order_type = 'table' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY))
")->fetchAll();

$menu = [];
foreach ($pdo->query("SELECT * FROM menu") as $m) {
    $menu[$m['id']] = $m;
}
$category_order = ["Przystawki", "Zupy", "Dania główne", "Desery", "Napoje", "Inne"];
$category_stats = [];
$top_products = [];
$order_days = [];
$order_values = [];
foreach ($orders as $order) {

    $created = ($order['order_type'] == 'takeaway') ? substr($order['pickup_time'], 0, 10) : substr($order['created_at'], 0, 10);
    $order_days[$created] = ($order_days[$created] ?? 0) + 1;
    $items = json_decode($order['items'], true);
    $sum = 0;
    foreach ($items as $it) {
        $sum += $it['qty'] * ($menu[$it['id']]['price'] ?? 0);
        $cat = $menu[$it['id']]['category'] ?? 'Inne';
        if (!isset($category_stats[$cat][$it['name']])) $category_stats[$cat][$it['name']] = 0;
        $category_stats[$cat][$it['name']] += $it['qty'];
        $top_products[$it['name']] = ($top_products[$it['name']] ?? 0) + $it['qty'];
    }
    $order_values[$created] = ($order_values[$created] ?? 0) + $sum;
}

$reservations = $pdo->query("SELECT * FROM reservations WHERE date >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetchAll();
$res_days = [];
$res_hours = [];
foreach ($reservations as $r) {
    $day = substr($r['date'], 0, 10);
    $hour = substr($r['date'], 11, 5); // HH:MM
    $res_days[$day] = ($res_days[$day] ?? 0) + 1;
    $res_hours[$hour] = ($res_hours[$hour] ?? 0) + 1;
}


$week_start = date('Y-m-d', strtotime('-7 days'));
$stoliki = [];
foreach ($pdo->query("SELECT * FROM tables") as $t) $stoliki[$t['table_number']] = 0;
foreach ($reservations as $r) {
    if ($r['date'] >= $week_start && isset($stoliki[$r['table_number']]))
        $stoliki[$r['table_number']]++;
}
foreach ($orders as $o) {
    if ($o['order_type'] == 'table' && $o['created_at'] >= $week_start && isset($stoliki[$o['table_number']]))
        $stoliki[$o['table_number']]++;
}


arsort($top_products);
$top_products = array_slice($top_products, 0, 10, true);

$total_orders = count($orders);
$total_sum = array_sum($order_values);
$avg_order = $total_orders ? ($total_sum / $total_orders) : 0;
$takeaway_sum = 0; $table_sum = 0;
foreach ($orders as $o) {
    $sum = 0;
    $items = json_decode($o['items'], true);
    foreach ($items as $it) $sum += $it['qty'] * ($menu[$it['id']]['price'] ?? 0);
    if ($o['order_type'] == 'takeaway') $takeaway_sum += $sum;
    else $table_sum += $sum;
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Statystyki i raporty</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/lux/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .chart-container {max-width:680px;margin:auto;}
        .stat-box {background:#f7f7fa;padding:16px 30px;border-radius:18px;box-shadow:0 2px 18px #eee;margin-bottom:32px;}
        .stat-box h4 {margin-bottom:18px;font-size:1.15em;font-weight:700;}
        .stat-box .row {align-items:center;}
        @media (max-width:800px) { .chart-container {max-width:98vw;} }
    </style>
</head>
<body>
<?php include "navbar.php"; ?>
<div class="container mt-4 mb-5">
    <div class="stat-box">
        <h4>Podsumowanie finansowe</h4>
        <div class="row">
            <div class="col-md-6">Liczba zamówień: <b><?=$total_orders?></b></div>
            <div class="col-md-6">Suma zamówień: <b><?=number_format($total_sum,2)?> PLN</b></div>
            <div class="col-md-6 mt-3">Średnia wartość zamówienia: <b><?=number_format($avg_order,2)?> PLN</b></div>
            <div class="col-md-6 mt-3">Na wynos: <b><?=number_format($takeaway_sum,2)?> PLN</b> &nbsp;|&nbsp; Przy stoliku: <b><?=number_format($table_sum,2)?> PLN</b></div>
        </div>
    </div>
    <div class="stat-box">
        <h4>Liczba zamówień w ostatnich 30 dniach</h4>
        <div class="chart-container"><canvas id="ordersBar"></canvas></div>
    </div>
    <div class="stat-box">
        <h4>Wartość zamówień w ostatnich 30 dniach</h4>
        <div class="chart-container"><canvas id="ordersValueLine"></canvas></div>
    </div>
    <div class="stat-box">
        <h4>Liczba rezerwacji w ostatnich 30 dniach</h4>
        <div class="chart-container"><canvas id="reservationsBar"></canvas></div>
    </div>
    <div class="stat-box">
        <h4>Godziny największego obłożenia (rezerwacje)</h4>
        <div class="chart-container"><canvas id="reservationsHourBar"></canvas></div>
    </div>
    <div class="stat-box">
        <h4>Obłożenie stolików w ostatnim tygodniu</h4>
        <div class="chart-container"><canvas id="tableHeat"></canvas></div>
    </div>
    <div class="stat-box">
        <h4>Top 10 najczęściej zamawianych produktów</h4>
        <div class="chart-container"><canvas id="topProductsBar"></canvas></div>
    </div>
    <?php foreach ($category_order as $cat): if (!isset($category_stats[$cat])) continue; ?>
        <div class="stat-box">
            <h4>Najczęściej zamawiane w kategorii: <?=htmlspecialchars($cat)?></h4>
            <div class="chart-container"><canvas id="pie_<?=md5($cat)?>"></canvas></div>
        </div>
    <?php endforeach; ?>
</div>
<script>
const ordersDays = <?=json_encode(array_keys($order_days))?>;
const ordersDaysVals = <?=json_encode(array_values($order_days))?>;
const ordersValuesVals = <?=json_encode(array_values($order_values))?>;
const resDays = <?=json_encode(array_keys($res_days))?>;
const resDaysVals = <?=json_encode(array_values($res_days))?>;
const resHourLabels = <?=json_encode(array_keys($res_hours))?>;
const resHourVals = <?=json_encode(array_values($res_hours))?>;
const tableLabels = <?=json_encode(array_keys($stoliki))?>;
const tableVals = <?=json_encode(array_values($stoliki))?>;
const topProdNames = <?=json_encode(array_keys($top_products))?>;
const topProdVals = <?=json_encode(array_values($top_products))?>;
<?php foreach ($category_order as $cat): if (!isset($category_stats[$cat])) continue; ?>
const pie_labels_<?=md5($cat)?> = <?=json_encode(array_keys($category_stats[$cat]))?>;
const pie_data_<?=md5($cat)?> = <?=json_encode(array_values($category_stats[$cat]))?>;
<?php endforeach; ?>
new Chart(document.getElementById('ordersBar'), {
    type: 'bar', data: {labels: ordersDays, datasets: [{label: 'Zamówienia', data: ordersDaysVals, backgroundColor:'#1976d2'}]},
    options: {responsive:true, plugins:{legend:{display:false}}}
});
new Chart(document.getElementById('ordersValueLine'), {
    type: 'line', data: {labels: ordersDays, datasets: [{label: 'Wartość [PLN]', data: ordersValuesVals, borderColor:'#388e3c', backgroundColor:'rgba(56,142,60,0.1)', fill:true}]},
    options: {responsive:true}
});
new Chart(document.getElementById('reservationsBar'), {
    type: 'bar', data: {labels: resDays, datasets: [{label: 'Rezerwacje', data: resDaysVals, backgroundColor:'#e67c30'}]},
    options: {responsive:true, plugins:{legend:{display:false}}}
});
new Chart(document.getElementById('reservationsHourBar'), {
    type: 'bar', data: {labels: resHourLabels, datasets: [{label: 'Rezerwacje', data: resHourVals, backgroundColor:'#b7c5e2'}]},
    options: {responsive:true, plugins:{legend:{display:false}}}
});
new Chart(document.getElementById('tableHeat'), {
    type: 'bar', data: {labels: tableLabels, datasets: [{label: 'Obłożenie', data: tableVals, backgroundColor:'#1976d2'}]},
    options: {responsive:true, plugins:{legend:{display:false}}}
});
new Chart(document.getElementById('topProductsBar'), {
    type: 'bar', data: {labels: topProdNames, datasets: [{label: 'Sztuk', data: topProdVals, backgroundColor:'#e67c30'}]},
    options: {responsive:true, plugins:{legend:{display:false}}}
});
<?php foreach ($category_order as $cat): if (!isset($category_stats[$cat])) continue; ?>
new Chart(document.getElementById('pie_<?=md5($cat)?>'), {
    type: 'pie', data: {labels: pie_labels_<?=md5($cat)?>, datasets: [{data: pie_data_<?=md5($cat)?>}]},
    options:{responsive:true}
});
<?php endforeach; ?>
</script>
</body>
</html>