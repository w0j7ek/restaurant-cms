<?php
include "db.php";
session_start();

$error = '';
$success = '';
$stmt = $pdo->query("SELECT * FROM menu ORDER BY category ASC, name ASC");
$menu = $stmt->fetchAll();

$category_order = ["Przystawki", "Zupy", "Dania główne", "Desery", "Napoje", "Inne"];
$categories = [];
foreach ($menu as $m) {
    $cat = $m['category'] ?: 'Inne';
    if (!isset($categories[$cat])) $categories[$cat] = [];
    $categories[$cat][] = $m;
}
$sorted_categories = [];
foreach ($category_order as $cat) {
    if (isset($categories[$cat])) $sorted_categories[$cat] = $categories[$cat];
}
foreach ($categories as $cat => $items) {
    if (!isset($sorted_categories[$cat])) $sorted_categories[$cat] = $items;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_order'])) {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $pickup_time = trim($_POST['pickup_time'] ?? '');
    $items = [];
    if (isset($_POST['cart']) && $_POST['cart']) {
        $items = json_decode($_POST['cart'], true);
    }
    if (!$name || !$items || !$pickup_time) {
        $error = "Podaj imię, godzinę odbioru i wybierz dania!";
    } else if (strtotime($pickup_time) < time()) {
        $error = "Nie można zamówić na czas wstecz!";
    } else {
        $stmt = $pdo->prepare("INSERT INTO orders (order_type, items, name, phone, pickup_time) VALUES ('takeaway', ?, ?, ?, ?)");
        $stmt->execute([json_encode($items), $name, $phone, $pickup_time]);
        $success = "Zamówienie wysłane! Dziękujemy.";
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Zamówienie na wynos</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/lux/bootstrap.min.css">
    <style>
        .menu-tile {cursor:pointer;transition:box-shadow .15s;}
        .menu-tile:hover {box-shadow:0 4px 16px #bcd9f7;}
        #dish-modal {display:none;position:fixed;z-index:100;left:0;top:0;width:100vw;height:100vh;align-items:center;justify-content:center;background:rgba(0,0,0,.18);}
        #dish-modal .modal-box {background:#fff;padding:30px;border-radius:16px;max-width:400px;width:96vw;}
        .category-title {font-size:1.15em;font-weight:600;margin-top:30px;margin-bottom:8px;}
    </style>
</head>
<body>
<?php include "navbar.php"; ?>
<div class="container mt-4 mb-5">
    <h2>Zamówienie na wynos</h2>
    <?php if ($error): ?><div class="alert alert-danger"><?=$error?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?=$success?></div><?php endif; ?>
    <?php if (!$success): ?>
    <form id="takeaway-form" method="post" autocomplete="off">
        <div class="mb-2"><input type="text" name="name" required class="form-control" placeholder="Imię"></div>
        <div class="mb-2"><input type="text" name="phone" class="form-control" placeholder="Telefon (opcjonalnie)"></div>
        <div class="mb-2"><input type="datetime-local" name="pickup_time" required class="form-control" placeholder="Godzina odbioru" min="<?=date('Y-m-d\TH:i')?>" ></div>
        <?php foreach ($sorted_categories as $cat => $items): ?>
            <div class="category-title"><?=htmlspecialchars($cat)?></div>
            <div class="row" id="menu-tiles-<?=md5($cat)?>">
                <?php foreach ($items as $m): ?>
                    <div class="col-md-4 mb-3">
                        <div class="card menu-tile" data-id="<?=$m['id']?>" data-name="<?=htmlspecialchars($m['name'])?>" data-price="<?=$m['price']?>">
                            <?php if ($m['photo']): ?>
                              <img src="<?=$m['photo']?>" alt="Zdjęcie" class="card-img-top" style="max-height:140px;object-fit:cover;">
                            <?php endif; ?>
                            <div class="card-body">
                              <h5 class="card-title"><?=$m['name']?></h5>
                              <p class="card-text"><?=$m['price']?> PLN</p>
                              <button type="button" class="btn btn-primary add-to-cart-btn">Dodaj</button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
        <div id="dish-modal">
            <div class="modal-box">
                <h4 id="modal-dish-name"></h4>
                <p>Cena: <span id="modal-dish-price"></span> PLN</p>
                <input type="number" id="modal-dish-qty" min="1" value="1" class="form-control mb-2" style="width:100px;">
                <textarea id="modal-dish-comment" class="form-control mb-2" placeholder="Uwagi"></textarea>
                <button type="button" class="btn btn-success" id="modal-add-cart">Dodaj do koszyka</button>
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Anuluj</button>
            </div>
        </div>
        <div class="mt-4"></div>
        <div id="cart" class="mt-4">
            <h5>Koszyk</h5>
            <div id="cart-items"></div>
            <div class="mt-2"><strong>Suma: <span id="cart-total">0</span> PLN</strong></div>
            <button type="button" class="btn btn-success mt-2" id="order-btn">Zamów</button>
        </div>
        <input type="hidden" name="cart" id="cart-hidden-input">
        <button type="submit" name="submit_order" style="display:none" id="submit-raw"></button>
    </form>
    <?php endif; ?>
</div>
<script>
let cart = [];
let menu = <?php echo json_encode($menu); ?>;
function openModal(dish) {
  document.getElementById('dish-modal').style.display = 'flex';
  document.getElementById('modal-dish-name').textContent = dish.name;
  document.getElementById('modal-dish-price').textContent = dish.price;
  document.getElementById('modal-dish-qty').value = 1;
  document.getElementById('modal-dish-comment').value = '';
  document.getElementById('modal-add-cart').onclick = function() {
    const qty = parseInt(document.getElementById('modal-dish-qty').value);
    const comment = document.getElementById('modal-dish-comment').value;
    addToCart(dish.id, dish.name, dish.price, qty, comment);
    closeModal();
  };
}
function closeModal() {
  document.getElementById('dish-modal').style.display = 'none';
}
document.querySelectorAll('.add-to-cart-btn').forEach(btn => {
  btn.onclick = function() {
    const card = btn.closest('.menu-tile');
    openModal({
      id: card.dataset.id,
      name: card.dataset.name,
      price: card.dataset.price
    });
  };
});
function addToCart(id, name, price, qty, comment) {
  const idx = cart.findIndex(item => item.id == id && item.comment == comment);
  if (idx >= 0) {
    cart[idx].qty += qty;
  } else {
    cart.push({id, name, price: parseFloat(price), qty, comment});
  }
  renderCart();
}
function renderCart() {
  let html = '';
  let total = 0;
  cart.forEach((item, i) => {
    html += `<div>${item.name} x${item.qty} (${item.price} PLN) ${item.comment ? '<i>' + item.comment + '</i>' : ''} <button type="button" class="btn btn-sm btn-danger" onclick="removeItem(${i})">Usuń</button></div>`;
    total += item.price * item.qty;
  });
  document.getElementById('cart-items').innerHTML = cart.length ? html : 'Koszyk pusty';
  document.getElementById('cart-total').textContent = total.toFixed(2);
  document.getElementById('cart-hidden-input').value = JSON.stringify(cart);
}
function removeItem(idx) {
  cart.splice(idx, 1);
  renderCart();
}
document.getElementById('order-btn').onclick = function() {
  if (!cart.length) return alert('Koszyk jest pusty!');
  document.getElementById('cart-hidden-input').value = JSON.stringify(cart);
  document.getElementById('submit-raw').click();
};
renderCart();
</script>
</body>
</html>