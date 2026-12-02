<?php
declare(strict_types=1);
$title = $title ?? 'DIURS Admin';
$description = $description ?? 'Secure account access for DIU Research Society.';
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="<?= h($description) ?>">
  <meta name="theme-color" content="#071c2f">
  <title><?= h($title) ?> | DIU Research Society</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= h(app_url('/public/assets/css/admin.css')) ?>?v=<?= filemtime(DIURS_ROOT . '/public/assets/css/admin.css') ?>">
  <script src="<?= h(app_url('/public/assets/js/flowbite.min.js')) ?>?v=<?= filemtime(DIURS_ROOT . '/public/assets/js/flowbite.min.js') ?>" defer></script>
  <script src="<?= h(app_url('/public/assets/js/admin-messages.js')) ?>?v=<?= filemtime(DIURS_ROOT . '/public/assets/js/admin-messages.js') ?>" defer></script>
</head>
<body class="min-h-screen">
<?= $content ?>
</body>
</html>
