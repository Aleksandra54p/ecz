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
if (strtolower($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: user.php");
    exit;
}
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_item'])) {
    $name        = trim($_POST['name'] ?? '');
    $price       = trim($_POST['price'] ?? '');
    $categoria   = trim($_POST['categoria'] ?? '');
    $proizvoditel = trim($_POST['proizvoditel'] ?? '');
    $dlitelnost  = trim($_POST['dlitelnost'] ?? '');

    if ($name === '' || $price === '' || $categoria === '' || $proizvoditel === '' || $dlitelnost === '') {
        $error = 'Заполните все поля';
    } elseif (!is_numeric($price) || $price < 0) {
        $error = 'Цена должна быть числом ≥ 0';
    } elseif (!ctype_digit($dlitelnost)) {
        $error = 'Длительность — целое число';
    } else {
        $sql = "INSERT INTO items (name, price, categoria, proizvoditel, dlitelnost)
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sdssi", $name, $price, $categoria, $proizvoditel, $dlitelnost);

        if ($stmt->execute()) {
            $success = 'Товар/услуга добавлена!';
        } else {
            $error = 'Ошибка: ' . $stmt->error;
        }
    }
}

$items = $conn->query("SELECT id, name, price, categoria, proizvoditel, dlitelnost FROM items ORDER BY id ASC");
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ — Товары/Услуги</title>
    <style>
        body { background: #f0f2f5; margin: 0; padding: 20px; }
        .container { max-width: 1100px; margin: 0 auto; }
        .header { display: flex; justify-content: space-between; align-items: center; padding: 15px 20px; border-radius: 8px; margin-bottom: 20px; }
        .card { background: #fff; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: left; }
        input, select { width: 100%; padding: 8px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; margin-bottom: 10px; }
        button { padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        .error { color: #dc3545; margin-bottom: 10px; }
        .success { color: #28a745; margin-bottom: 10px; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .form-grid .full { grid-column: span 2; }
        label { font-size: 13px; color: #555; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <div><a href="?logout=1">Выйти</a></div>
    </div>

    <div class="card">
        <h2>Добавить товар/услугу</h2>
        <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

        <form method="post">
            <input type="hidden" name="add_item" value="1">
            <div class="form-grid">
                <div class="full">
                    <label>Название *</label>
                    <input type="text" name="name" required maxlength="50">
                </div>
                <div>
                    <label>Цена *</label>
                    <input type="number" step="0.01" name="price" required min="0">
                </div>
                <div>
                    <label>Длительность (мин) *</label>
                    <input type="number" name="dlitelnost" required min="1">
                </div>
                <div>
                    <label>Категория *</label>
                    <input type="text" name="categoria" required maxlength="50">
                </div>
                <div>
                    <label>Производитель *</label>
                    <input type="text" name="proizvoditel" required maxlength="50">
                </div>
                <div class="full">
                    <button type="submit">Добавить</button>
                </div>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Список товаров/услуг</h2>
        <?php if ($items && $items->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Название</th>
                        <th>Цена</th>
                        <th>Категория</th>
                        <th>Производитель</th>
                        <th>Длительность</th>
                    </tr>
                </thead>
                <tbody>
                <?php while($s = $items->fetch_assoc()): ?>
                    <tr>
                        <td><?= (int)$s['id'] ?></td>
                        <td><?= htmlspecialchars($s['name']) ?></td>
                        <td><?= number_format((float)$s['price'], 2, '.', ' ') ?></td>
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