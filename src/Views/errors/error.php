<section class="card narrow">
  <h1>Error <?= (int)$code ?></h1>
  <p><?= e($message) ?></p>
  <?php if (!empty($ref)): ?><p class="muted">Reference: <?= e($ref) ?></p><?php endif; ?>
  <p><a class="btn" href="<?= e(url('prescriptions')) ?>">Back to home</a></p>
</section>
