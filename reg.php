<?php
session_start();
require_once 'db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: auto.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $familiya  = trim($_POST['familiya'] ?? '');
    $name      = trim($_POST['name'] ?? '');
    $otchectvo = trim($_POST['otchectvo'] ?? '');
    $login     = trim($_POST['login'] ?? '');
    $password  = trim($_POST['password'] ?? '');
    $password2 = trim($_POST['password2'] ?? '');

    if ($familiya === '' || $name === '' || $login === '' || $password === '') {
        $error = 'Заполните обязательные поля';
    } elseif ($password !== $password2) {
        $error = 'Пароли не совпадают';
    } elseif (mb_strlen($password) > 25) {
        $error = 'Пароль слишком длинный (макс. 25)';
    } else {
        $check = $conn->prepare("SELECT id FROM user WHERE login = ?");
        $check->bind_param("s", $login);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error = 'Такой логин уже занят';
        } else {
            $rol = 'user';
            $sql = "INSERT INTO user (familiya, name, otchectvo, login, password, rol)
                    VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssss", $familiya, $name, $otchectvo, $login, $password, $rol);

            if ($stmt->execute()) {
                header("Refresh: 1.5; url=auto.php");
                $success = 'Регистрация успешна! Перенаправляем...';
            } else {
                $error = 'Ошибка: ' . $stmt->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Регистрация</title>
    <style>
        body { display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; background: #f0f2f5; }
        .box { background: #fff; padding: 30px; border-radius: 8px; width: 320px; }
        input { width: 100%; padding: 10px; margin: 8px 0; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
        button { width: 100%; padding: 10px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; margin-top: 8px; }
        .error { color: #dc3545; margin-bottom: 10px; }
        .success { color: #28a745; margin-bottom: 10px; }
    </style>
</head>
<body>
<div class="box">
    <h2 style="text-align:center;">Регистрация</h2>
    <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

    <form method="post">
        <input type="text" name="familiya" placeholder="Фамилия *" required maxlength="50">
        <input type="text" name="name" placeholder="Имя *" required maxlength="50">
        <input type="text" name="otchectvo" placeholder="Отчество" maxlength="50">
        <input type="text" name="login" placeholder="Логин *" required maxlength="50">
        <input type="password" name="password" placeholder="Пароль *" required maxlength="25">
        <input type="password" name="password2" placeholder="Повторите пароль *" required maxlength="25">
        <button type="submit">Зарегистрироваться</button>
    </form>

    <p style="text-align:center; margin-top:15px; font-size:14px;">
        Уже есть аккаунт? <a href="auto.php">Войти</a>
    </p>
</div>
</body>
</html>