<?php use App\Support\Csrf; ?>
<section class="card narrow">
  <h1>Login</h1>
  <?php if (isset($errors['form'])): ?><div class="flash flash-error" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
  <form method="post" action="<?= e(url('login')) ?>" data-validate novalidate>
    <?= Csrf::field() ?>
    <label>Email
      <input type="email" name="email" required maxlength="120" value="<?= old($old, 'email') ?>" autocomplete="username">
      <?= field_error($errors, 'email') ?>
    </label>
    <label>Password
      <input type="password" name="password" required autocomplete="current-password">
      <?= field_error($errors, 'password') ?>
    </label>
    <button type="submit" class="btn">Log in</button>
  </form>
  <p class="muted">No account? <a href="<?= e(url('register')) ?>">Register</a></p>
</section>
