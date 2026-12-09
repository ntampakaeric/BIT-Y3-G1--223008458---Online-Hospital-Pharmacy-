<?php use App\Support\Csrf; ?>
<section class="card narrow">
  <h1><?= $id ? 'Edit patient' : 'New patient' ?></h1>
  <form method="post" action="<?= e(url('patient-form')) ?>" data-validate novalidate>
    <?= Csrf::field() ?>
    <input type="hidden" name="id" value="<?= (int)$id ?>">
    <label>Full name
      <input type="text" name="full_name" required minlength="2" maxlength="100" value="<?= old($old, 'full_name') ?>">
      <?= field_error($errors, 'full_name') ?>
    </label>
    <label>Date of birth
      <input type="date" name="dob" required min="1900-01-01" max="<?= e(date('Y-m-d')) ?>" data-no-future value="<?= old($old, 'dob') ?>">
      <?= field_error($errors, 'dob') ?>
    </label>
    <label>Phone (e.g. 0788123456)
      <input type="tel" name="phone" required pattern="\+?[0-9]{9,15}" maxlength="16" value="<?= old($old, 'phone') ?>">
      <?= field_error($errors, 'phone') ?>
    </label>
    <button type="submit" class="btn">Save</button>
    <a class="btn btn-light" href="<?= e(url('patients')) ?>">Cancel</a>
  </form>
</section>
