<?php

declare(strict_types=1);

require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/csrf.php';
require __DIR__ . '/../includes/db.php';
requireAdmin();

$errors  = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $username        = trim($_POST['username'] ?? '');
    $password        = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    if ($username === '' || $password === '') {
        $errors[] = 'الرجاء تعبئة جميع الحقول.';
    } elseif ($password !== $passwordConfirm) {
        $errors[] = 'كلمتا المرور غير متطابقتين.';
    } elseif (strlen($password) < 8) {
        $errors[] = 'كلمة المرور يجب أن تكون 8 أحرف على الأقل.';
    }

    if (!$errors) {
        try {
            $stmt = db()->prepare('INSERT INTO admins (username, password_hash) VALUES (:username, :password_hash)');
            $stmt->execute([
                'username'      => $username,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
            $success = true;
        } catch (PDOException $e) {
            $errors[] = ($e->getCode() === '23000') ? 'اسم المستخدم موجود مسبقاً.' : ('حدث خطأ: ' . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>إضافة يوزر أدمن</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="wrap">
<div class="card">
    <div class="admin-header">
        <h1>إضافة يوزر أدمن</h1>
        <a href="index.php" class="btn btn-outline">رجوع</a>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success">تم إنشاء حساب الأدمن بنجاح.</div>
    <?php endif; ?>

    <?php foreach ($errors as $error): ?>
        <div class="alert"><?= htmlspecialchars($error) ?></div>
    <?php endforeach; ?>

    <form method="post" action="add_admin.php">
        <?= csrf_field() ?>
        <label>اسم المستخدم
            <input type="text" name="username" required>
        </label>
        <label>كلمة المرور
            <input type="password" name="password" required>
        </label>
        <label>تأكيد كلمة المرور
            <input type="password" name="password_confirm" required>
        </label>
        <button type="submit" class="btn">إضافة</button>
    </form>
</div>
</div>
</body>
</html>
