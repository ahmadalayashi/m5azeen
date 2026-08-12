<?php

declare(strict_types=1);

require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/csrf.php';

if (!file_exists(__DIR__ . '/../install.lock')) {
    header('Location: ../install.php');
    exit;
}

if (isAdminLoggedIn()) {
    header('Location: index.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    require __DIR__ . '/../includes/db.php';
    $stmt = db()->prepare('SELECT id, password_hash FROM admins WHERE username = :username');
    $stmt->execute(['username' => $username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id']       = $admin['id'];
        $_SESSION['admin_username'] = $username;
        header('Location: index.php');
        exit;
    }

    $errors[] = 'بيانات الدخول غير صحيحة.';
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>تسجيل الدخول - لوحة التحكم</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="wrap">
<div class="card">
    <h1>تسجيل الدخول</h1>

    <?php foreach ($errors as $error): ?>
        <div class="alert"><?= htmlspecialchars($error) ?></div>
    <?php endforeach; ?>

    <form method="post" action="login.php">
        <?= csrf_field() ?>
        <label>اسم المستخدم
            <input type="text" name="username" required autofocus>
        </label>
        <label>كلمة المرور
            <input type="password" name="password" required>
        </label>
        <button type="submit" class="btn">دخول</button>
    </form>
</div>
</div>
</body>
</html>
