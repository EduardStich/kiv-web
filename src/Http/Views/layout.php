<!doctype html>
<html lang="cs">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | OBJ</title>
    <link rel="stylesheet" href="/assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="/css/site.css">
</head>
<body>
    <header class="bg-white border-bottom">
        <div class="container site-header-inner py-3 d-flex align-items-center justify-content-between flex-wrap gap-3">
            <a class="navbar-brand fw-semibold m-0" href="/vstup/index">OBJ – Instantní kaše</a>
            <?php require __DIR__ . '/navbar.php'; ?>
        </div>
    </header>
    <main class="container py-4">
        <?php require __DIR__ . '/popup.php'; ?>
        <?php require $content; ?>
    </main>
    <script src="/assets/js/app.js" defer></script>
</body>
</html>