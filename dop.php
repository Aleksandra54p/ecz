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

// ============ УДАЛЕНИЕ ============
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_item'])) {
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
        $error = 'Неверный ID';
    } else {
        $stmt = $conn->prepare("DELETE FROM items WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $success = 'Запись удалена!';
        } else {
            $error = 'Ошибка удаления: ' . $stmt->error;
        }
    }
}

// ============ ДОБАВЛЕНИЕ ============
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_item'])) {
    $name         = trim($_POST['name'] ?? '');
    $price        = trim($_POST['price'] ?? '');
    $categoria    = trim($_POST['categoria'] ?? '');
    $proizvoditel = trim($_POST['proizvoditel'] ?? '');
    $dlitelnost   = trim($_POST['dlitelnost'] ?? '');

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

// ============ ИЗМЕНЕНИЕ ============
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_item'])) {
    $id           = (int)($_POST['id'] ?? 0);
    $name         = trim($_POST['name'] ?? '');
    $price        = trim($_POST['price'] ?? '');
    $categoria    = trim($_POST['categoria'] ?? '');
    $proizvoditel = trim($_POST['proizvoditel'] ?? '');
    $dlitelnost   = trim($_POST['dlitelnost'] ?? '');

    if ($id <= 0) {
        $error = 'Неверный ID';
    } elseif ($name === '' || $price === '' || $categoria === '' || $proizvoditel === '' || $dlitelnost === '') {
        $error = 'Заполните все поля';
    } elseif (!is_numeric($price) || $price < 0) {
        $error = 'Цена должна быть числом ≥ 0';
    } elseif (!ctype_digit($dlitelnost)) {
        $error = 'Длительность — целое число';
    } else {
        $sql = "UPDATE items
                SET name = ?, price = ?, categoria = ?, proizvoditel = ?, dlitelnost = ?
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sdssii", $name, $price, $categoria, $proizvoditel, $dlitelnost, $id);
        if ($stmt->execute()) {
            $success = 'Запись обновлена!';
        } else {
            $error = 'Ошибка: ' . $stmt->error;
        }
    }
}

// ============ ПОЛУЧЕНИЕ ДАННЫХ ============
$items = $conn->query("SELECT id, name, price, categoria, proizvoditel, dlitelnost FROM items ORDER BY id ASC");

// Режим редактирования (GET ?edit=ID)
$editItem = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT id, name, price, categoria, proizvoditel, dlitelnost FROM items WHERE id = ?");
    $stmt->bind_param("i", $editId);
    $stmt->execute();
    $res = $stmt->get_result();
    $editItem = $res->fetch_assoc();
    if (!$editItem) {
        $error = 'Запись не найдена';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ — Товары/Услуги</title>
    <style>
        body { background: #f0f2f5; margin: 0; padding: 20px; font-family: Arial, sans-serif; }
        .container { max-width: 1100px; margin: 0 auto; }
        .header { display: flex; justify-content: space-between; align-items: center; padding: 15px 20px; border-radius: 8px; margin-bottom: 20px; background: #fff; }
        .card { background: #fff; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: left; }
        input, select { width: 100%; padding: 8px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; margin-bottom: 10px; }
        button { padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        .btn-add { background: #28a745; color: #fff; }
        .btn-edit { background: #ffc107; color: #000; padding: 6px 12px; font-size: 13px; }
        .btn-delete { background: #dc3545; color: #fff; padding: 6px 12px; font-size: 13px; }
        .btn-cancel { background: #6c757d; color: #fff; }
        .error { color: #dc3545; margin-bottom: 10px; }
        .success { color: #28a745; margin-bottom: 10px; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .form-grid .full { grid-column: span 2; }
        label { font-size: 13px; color: #555; }
        .actions { display: flex; gap: 6px; }
        .actions form { display: inline; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <div><a href="?logout=1">Выйти</a></div>
    </div>

    <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

    <!-- ============ ФОРМА ДОБАВЛЕНИЯ / РЕДАКТИРОВАНИЯ ============ -->
    <div class="card">
        <h2><?= $editItem ? 'Редактировать запись #' . (int)$editItem['id'] : 'Добавить товар/услугу' ?></h2>

        <form method="post">
            <?php if ($editItem): ?>
                <input type="hidden" name="edit_item" value="1">
                <input type="hidden" name="id" value="<?= (int)$editItem['id'] ?>">
            <?php else: ?>
                <input type="hidden" name="add_item" value="1">
            <?php endif; ?>

            <div class="form-grid">
                <div class="full">
                    <label>Название *</label>
                    <input type="text" name="name" required maxlength="50"
                           value="<?= htmlspecialchars($editItem['name'] ?? '') ?>">
                </div>
                <div>
                    <label>Цена *</label>
                    <input type="number" step="0.01" name="price" required min="0"
                           value="<?= htmlspecialchars($editItem['price'] ?? '') ?>">
                </div>
                <div>
                    <label>Длительность (мин) *</label>
                    <input type="number" name="dlitelnost" required min="1"
                           value="<?= htmlspecialchars($editItem['dlitelnost'] ?? '') ?>">
                </div>
                <div>
                    <label>Категория *</label>
                    <input type="text" name="categoria" required maxlength="50"
                           value="<?= htmlspecialchars($editItem['categoria'] ?? '') ?>">
                </div>
                <div>
                    <label>Производитель *</label>
                    <input type="text" name="proizvoditel" required maxlength="50"
                           value="<?= htmlspecialchars($editItem['proizvoditel'] ?? '') ?>">
                </div>
                <div class="full">
                    <?php if ($editItem): ?>
                        <button type="submit" class="btn-add">Сохранить изменения</button>
                        <a href="admin.php" style="margin-left:10px;">Отмена</a>
                    <?php else: ?>
                        <button type="submit" class="btn-add">Добавить</button>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <!-- ============ СПИСОК ============ -->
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
                        <th>Действия</th>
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
                        <td>
                            <div class="actions">
                                <a href="?edit=<?= (int)$s['id'] ?>" class="btn-edit">Изменить</a>
                                <form method="post" onsubmit="return confirm('Удалить запись «<?= htmlspecialchars($s['name'], ENT_QUOTES) ?>»?');">
                                    <input type="hidden" name="delete_item" value="1">
                                    <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                    <button type="submit" class="btn-delete">Удалить</button>
                                </form>
                            </div>
                        </td>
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