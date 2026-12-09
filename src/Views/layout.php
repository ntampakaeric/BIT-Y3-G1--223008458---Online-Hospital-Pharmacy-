<?php use App\Support\{Auth, Csrf, Flash}; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Hospital Pharmacy') ?> · Hospital Pharmacy</title>
<link rel="stylesheet" href="assets/css/style.css">
<script src="assets/js/app.js" defer></script>
</head>
<body>
<header class="site-header">
  <a class="brand" href="<?= e(url('prescriptions')) ?>">&#10010; Hospital Pharmacy</a>
  <button type="button" class="nav-toggle" id="navToggle" aria-expanded="false" aria-controls="mainNav">Menu</button>
  <nav id="mainNav" class="main-nav" aria-label="Main">
    <?php if (Auth::check()): ?>
      <a href="<?= e(url('prescriptions')) ?>">Prescriptions</a>
      <a href="<?= e(url('patients')) ?>">Patients</a>
      <span class="who"><?= e(Auth::user()['username']) ?> (<?= e(Auth::role()) ?>)</span>
      <form method="post" action="<?= e(url('logout')) ?>" class="inline-form">
        <?= Csrf::field() ?>
        <button type="submit" class="btn btn-small btn-light">Logout</button>
      </form>
    <?php else: ?>
      <a href="<?= e(url('login')) ?>">Login</a>
      <a href="<?= e(url('register')) ?>">Register</a>
    <?php endif; ?>
  </nav>
</header>
<main class="container">
  <?php foreach (Flash::pull() as $f): ?>
    <div class="flash flash-<?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div>
  <?php endforeach; ?>
  <?= $content ?>
</main>
<footer class="site-footer">Online Hospital Pharmacy Prescription · University of Rwanda, BIT · Web Programming</footer>
</body>
</html>
