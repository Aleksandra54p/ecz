<?php
session_start();
require_once 'db.php';

if (isset($_SESSION['user_id'])) {
    if (strtolower($_SESSION['role'] ?? '') === 'admin') {
        header("Location: admin.php");
    } else {
        header("Location: user.php");
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $pass  = trim($_POST['password'] ?? '');

    if ($login === '' || $pass === '') {
        $error = 'Заполните все поля';
    } else {
        $sql = "SELECT id, familiya, name, rol FROM user WHERE login = ? AND password = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $login, $pass);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($row = $res->fetch_assoc()) {
            $_SESSION['user_id']   = $row['id'];
            $_SESSION['user_name'] = $row['name'] . ' ' . $row['familiya'];
            $_SESSION['role']      = $row['rol'];

            if (strtolower($row['rol']) === 'admin') {
                header("Location: admin.php");
            } else {
                header("Location: user.php");
            }
            exit;
        } else {
            $error = 'Неверный логин или пароль';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Вход</title>
    <style>
        body { display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; background: #f0f2f5; }
        .box { background: #fff; padding: 30px; border-radius: 8px; width: 300px; }
        input { width: 100%; padding: 10px; margin: 8px 0; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
        button { width: 100%; padding: 10px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
        .error { color: red; margin-bottom: 10px; font-size: 14px; }
    </style>
</head>
<body>
<div class="box">
    <h2 style="text-align:center;">Авторизация</h2>
    <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="post">
        <input type="text" name="login" placeholder="Логин" required>
        <input type="password" name="password" placeholder="Пароль" required>
        <button type="submit">Войти</button>
    </form>
    <p style="text-align:center; margin-top:15px; font-size:14px;">
        Нет аккаунта? <a href="reg.php">Зарегистрироваться</a>
    </p>
</div>
</body>
</html>