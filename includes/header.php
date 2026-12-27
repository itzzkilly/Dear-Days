<?php
$user = $user ?? current_user();
$prefs = ['theme'=>'sunny-meadow','mode'=>'light','accent'=>'#7d9b53','background'=>'#fffbea','font_family'=>'Nunito','font_size'=>16];
if ($user) {
    $prefRow = db()->execute_query('SELECT * FROM user_preferences WHERE user_id = ?', [$user['id']])->fetch_assoc();
    if ($prefRow) $prefs = $prefRow;
}
?>
<!doctype html>
<html lang="en" data-mode="<?= e($prefs['mode']) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Dear Days') ?> | Dear Days</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@500;600&family=Nunito:wght@400;600;700;800&family=Quicksand:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/app.css">
</head>
<body style="--accent: <?= e($prefs['accent']) ?>; --paper: <?= e($prefs['background']) ?>; --site-font: <?= e($prefs['font_family']) ?>;">
<?php if (!empty($_SESSION['flash'])): ?>
  <div class="flash <?= e($_SESSION['flash']['type']) ?>"><?= e($_SESSION['flash']['message']) ?></div>
  <?php unset($_SESSION['flash']); ?>
<?php endif; ?>
