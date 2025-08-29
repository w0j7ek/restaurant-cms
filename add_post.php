<?php
include 'db.php';
$title = $_POST['title'] ?? '';
$content = $_POST['content'] ?? '';
if ($title && $content) {
    $stmt = $pdo->prepare("INSERT INTO posts (title, content, created_at) VALUES (?, ?, NOW())");
    $stmt->execute([$title, $content]);
    echo 'OK';
} else {
    echo 'Błąd: Brak danych!';
}
?>