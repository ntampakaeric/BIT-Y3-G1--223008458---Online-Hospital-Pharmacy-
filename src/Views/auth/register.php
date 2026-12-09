<?php use App\Support\Csrf; ?>
<section class="card narrow">
  <h1>Create account</h1>
  <form method="post" action="<?= e(url('register')) ?>" data-validate novalidate>
    <?= Csrf::field() ?>
    <label>Username
      <input type="text" name="username" required minlength="3" maxlength="30" pattern="[A-Za-z0-9_.]+" value="<?= old($old, 'username') ?>" autocomplete="username">
      <?= field_error($errors, 'username') ?>
    </label>
    <label>Email
      <input type="email" name="email" required maxlength="120" value="<?= old($old, 'email') ?>" autocomplete="email">
      <?= field_error($errors, 'email') ?>
    </label>
    <label>Role
      <select name="role" required>
        <option value="">-- choose --</option>
        <?php foreach (['doctor' => 'Doctor', 'pharmacist' => 'Pharmacist'] as $v => $l): ?>
          <option value="<?= e($v) ?>" <?= ($old['role'] ?? '') === $v ? 'selected' : '' ?>><?= e($l) ?></option>
        <?php endforeach; ?>
      </select>
      <?= field_error($errors, 'role') ?>
    </label>
    <label>Password (min 8 characters)
      <input type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password">
      <?= field_error($errors, 'password') ?>
    </label>
    <label>Confirm password
      <input type="password" name="password_confirm" required autocomplete="new-password">
      <?= field_error($errors, 'password_confirm') ?>
    </label>
    <button type="submit" class="btn">Register</button>
  </form>
  <p class="muted">Already registered? <a href="<?= e(url('login')) ?>">Login</a></p>
</section>
