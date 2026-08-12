<?php

declare(strict_types=1);

$configFile = __DIR__ . '/config/config.php';
$lockFile   = __DIR__ . '/install.lock';

if (file_exists($lockFile)) {
    header('Location: index.php');
    exit;
}

require __DIR__ . '/includes/csrf.php';

$step    = (isset($_GET['step']) && $_GET['step'] === '2') ? 2 : 1;
$errors  = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 1) {
    csrf_verify();

    $host = trim($_POST['host'] ?? '');
    $port = trim($_POST['port'] ?? '3306');
    $name = trim($_POST['name'] ?? '');
    $user = trim($_POST['user'] ?? '');
    $pass = $_POST['pass'] ?? '';

    if ($host === '' || $name === '' || $user === '') {
        $errors[] = 'الرجاء تعبئة جميع الحقول المطلوبة.';
    }

    if (!$errors) {
        try {
            $pdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);

            $dbName = str_replace('`', '', $name);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `{$dbName}`");

            $schema = file_get_contents(__DIR__ . '/database/schema.sql');
            foreach (array_filter(array_map('trim', explode(';', $schema))) as $statement) {
                $pdo->exec($statement);
            }

            $configContent = "<?php\n\nreturn [\n"
                . "    'db' => [\n"
                . "        'host'    => " . var_export($host, true) . ",\n"
                . "        'port'    => " . var_export($port, true) . ",\n"
                . "        'name'    => " . var_export($dbName, true) . ",\n"
                . "        'user'    => " . var_export($user, true) . ",\n"
                . "        'pass'    => " . var_export($pass, true) . ",\n"
                . "        'charset' => 'utf8mb4',\n"
                . "    ],\n"
                . "];\n";

            if (file_put_contents($configFile, $configContent) === false) {
                $errors[] = 'تعذر إنشاء ملف الإعدادات، تأكد من صلاحيات الكتابة على مجلد config.';
            } else {
                header('Location: install.php?step=2');
                exit;
            }
        } catch (PDOException $e) {
            $errors[] = 'فشل الاتصال بقاعدة البيانات: ' . $e->getMessage();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 2) {
    csrf_verify();

    if (!file_exists($configFile)) {
        header('Location: install.php?step=1');
        exit;
    }

    $username         = trim($_POST['username'] ?? '');
    $password         = $_POST['password'] ?? '';
    $passwordConfirm  = $_POST['password_confirm'] ?? '';

    if ($username === '' || $password === '') {
        $errors[] = 'الرجاء تعبئة جميع الحقول.';
    } elseif ($password !== $passwordConfirm) {
        $errors[] = 'كلمتا المرور غير متطابقتين.';
    } elseif (strlen($password) < 8) {
        $errors[] = 'كلمة المرور يجب أن تكون 8 أحرف على الأقل.';
    }

    if (!$errors) {
        require __DIR__ . '/includes/db.php';
        try {
            $stmt = db()->prepare('INSERT INTO admins (username, password_hash) VALUES (:username, :password_hash)');
            $stmt->execute([
                'username'       => $username,
                'password_hash'  => password_hash($password, PASSWORD_DEFAULT),
            ]);

            file_put_contents($lockFile, date('Y-m-d H:i:s'));
            $success = true;
        } catch (PDOException $e) {
            $errors[] = 'تعذر إنشاء حساب الأدمن: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>تنصيب المشروع</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="wrap">
<div class="card">

<?php if ($success): ?>
    <h1>تم التنصيب بنجاح</h1>
    <p>تم إنشاء قاعدة البيانات وحساب الأدمن. يمكنك الآن تسجيل الدخول للوحة التحكم.</p>
    <a class="btn" href="admin/login.php">الذهاب لتسجيل الدخول</a>
<?php else: ?>
    <h1>تنصيب المشروع</h1>
    <div class="steps">
        <span class="<?= $step === 1 ? 'active' : 'done' ?>">1. قاعدة البيانات</span>
        <span class="<?= $step === 2 ? 'active' : '' ?>">2. حساب الأدمن</span>
    </div>

    <?php foreach ($errors as $error): ?>
        <div class="alert"><?= htmlspecialchars($error) ?></div>
    <?php endforeach; ?>

    <?php if ($step === 1): ?>
    <form method="post" action="install.php">
        <?= csrf_field() ?>
        <label>المضيف (Host)
            <input type="text" name="host" value="<?= htmlspecialchars($_POST['host'] ?? 'localhost') ?>" required>
        </label>
        <label>المنفذ (Port)
            <input type="text" name="port" value="<?= htmlspecialchars($_POST['port'] ?? '3306') ?>">
        </label>
        <label>اسم قاعدة البيانات
            <input type="text" name="name" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
        </label>
        <label>اسم المستخدم
            <input type="text" name="user" value="<?= htmlspecialchars($_POST['user'] ?? '') ?>" required>
        </label>
        <label>كلمة المرور
            <input type="password" name="pass">
        </label>
        <button type="submit" class="btn">اختبار الاتصال ومتابعة</button>
    </form>
    <?php else: ?>
    <form method="post" action="install.php?step=2">
        <?= csrf_field() ?>
        <label>اسم مستخدم الأدمن
            <input type="text" name="username" required autofocus>
        </label>
        <label>كلمة المرور
            <input type="password" name="password" required>
        </label>
        <label>تأكيد كلمة المرور
            <input type="password" name="password_confirm" required>
        </label>
        <button type="submit" class="btn">إنشاء الحساب وإنهاء التنصيب</button>
    </form>
    <?php endif; ?>
<?php endif; ?>

</div>
</div>
</body>
</html>
