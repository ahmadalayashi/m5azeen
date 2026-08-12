<?php

declare(strict_types=1);

require __DIR__ . '/../includes/auth.php';
requireAdmin();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>لوحة التحكم</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="wrap">
<div class="card card-wide">
    <div class="admin-header">
        <h1>لوحة التحكم</h1>
        <a href="logout.php" class="btn btn-outline">تسجيل الخروج</a>
    </div>
    <p>مرحباً، <?= htmlspecialchars($_SESSION['admin_username'] ?? '') ?></p>

    <div class="grid">
        <a href="update_database.php" class="tile">
            <strong>تحديث قاعدة البيانات</strong>
            <span>تشغيل أي تحديثات جديدة على قاعدة البيانات</span>
        </a>
        <a href="add_admin.php" class="tile">
            <strong>إضافة يوزر أدمن</strong>
            <span>إنشاء حساب أدمن جديد للوحة التحكم</span>
        </a>
    </div>
</div>
</div>
</body>
</html>
