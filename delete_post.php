<?php
include 'db.php';
$id = $_POST['id'] ?? 0;
if ($id) {
    $stmt = $pdo->prepare("DELETE FROM posts WHERE id = ?");
    $stmt->execute([$id]);
    echo 'OK';
} else {
    echo 'Błąd: Brak ID!';
}
?>