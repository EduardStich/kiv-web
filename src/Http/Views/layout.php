<!doctype html>
<html lang="cs">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | OBJ</title>
    <link rel="stylesheet" href="/assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="/css/site.css">
</head>
<body class="bg-light">
    <header class="site-header bg-white border-bottom">
        <div class="container py-3">
            <p class="site-brand mb-2"><a class="navbar-brand" href="/vstup/index">OBJ – Instantní kaše</a></p>
            <?php require __DIR__ . '/navbar.php'; ?>
        </div>
    </header>
    <main class="container site-main py-4">
        <?php require $content; ?>
    </main>
    <div class="container">
        <?php require __DIR__ . '/popup.php'; ?>
    </div>
    <script src="/assets/js/app.js" defer></script>
</body>
</html>