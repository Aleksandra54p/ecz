<?php
session_start();
require_once 'db.php';
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: auto.php");
    exit;
}
if (!isset($_SESSION['user_id'])) {
    header("Location: auto.php");
    exit;
}
if (strtolower($_SESSION['role'] ?? '') === 'admin') {
    header("Location: admin.php");
    exit;
}

$items = $conn->query("SELECT id, name, price, categoria, proizvoditel, dlitelnost FROM items ORDER BY id ASC");
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Товары и услуги</title>
    <style>
        body { background: #f0f2f5; margin: 0; padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; }
        .header { display: flex; justify-content: space-between; align-items: center; padding: 15px 20px; border-radius: 8px; margin-bottom: 20px; }
        .card { background: #fff; padding: 20px; border-radius: 8px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: left; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <div><a href="?logout=1">Выйти</a></div>
    </div>
    <div class="card">
        <h2>Товары и услуги</h2>
        <?php if ($items && $items->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Название</th>
                        <th>Цена</th>
                        <th>Категория</th>
                        <th>Производитель</th>
                        <th>Длительность, мин</th>
                    </tr>
                </thead>
                <tbody>
                <?php while($s = $items->fetch_assoc()): ?>
                    <tr>
                        <td><?= (int)$s['id'] ?></td>
                        <td><?= htmlspecialchars($s['name']) ?></td>
                        <td><?= htmlspecialchars(number_format((float)$s['price'], 2, '.', ' ')) ?></td>
                        <td><?= htmlspecialchars($s['categoria']) ?></td>
                        <td><?= htmlspecialchars($s['proizvoditel']) ?></td>
                        <td><?= (int)$s['dlitelnost'] ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Записей пока нет.</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>