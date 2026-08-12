<?php

declare(strict_types=1);

require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/csrf.php';
require __DIR__ . '/../includes/db.php';
requireAdmin();

$migrationsDir = __DIR__ . '/../database/migrations';
$pdo           = db();

$applied  = $pdo->query('SELECT migration FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
$allFiles = glob($migrationsDir . '/*.sql') ?: [];
sort($allFiles);
$pending = array_filter($allFiles, fn($f) => !in_array(basename($f), $applied, true));

$log = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    foreach ($pending as $file) {
        $name = basename($file);
        try {
            $sql = file_get_contents($file);
            foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
                $pdo->exec($statement);
            }
            $stmt = $pdo->prepare('INSERT INTO migrations (migration) VALUES (:migration)');
            $stmt->execute(['migration' => $name]);
            $log[] = "تم تنفيذ: {$name}";
        } catch (PDOException $e) {
            $log[] = "فشل تنفيذ {$name}: " . $e->getMessage();
            break;
        }
    }

    $applied = $pdo->query('SELECT migration FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
    $pending = array_filter($allFiles, fn($f) => !in_array(basename($f), $applied, true));
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>تحديث قاعدة البيانات</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="wrap">
<div class="card">
    <div class="admin-header">
        <h1>تحديث قاعدة البيانات</h1>
        <a href="index.php" class="btn btn-outline">رجوع</a>
    </div>

    <?php if ($log): ?>
        <div class="log">
            <?php foreach ($log as $line): ?>
                <div><?= htmlspecialchars($line) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (empty($pending)): ?>
        <p>قاعدة البيانات محدثة، لا توجد تحديثات جديدة.</p>
    <?php else: ?>
        <p>يوجد <?= count($pending) ?> تحديث بانتظار التنفيذ:</p>
        <ul>
            <?php foreach ($pending as $file): ?>
                <li><?= htmlspecialchars(basename($file)) ?></li>
            <?php endforeach; ?>
        </ul>
        <form method="post" action="update_database.php">
            <?= csrf_field() ?>
            <button type="submit" class="btn">تشغيل التحديثات</button>
        </form>
    <?php endif; ?>
</div>
</div>
</body>
</html>
