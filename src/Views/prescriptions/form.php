<?php
use App\Support\Csrf;
$items = is_array($old['items'] ?? null) && $old['items'] ? array_values($old['items']) : [[]];
?>
<section class="card">
  <h1><?= $id ? 'Edit prescription #' . (int)$id : 'New prescription' ?></h1>
  <form method="post" action="<?= e(url('prescription-form')) ?>" data-validate novalidate>
    <?= Csrf::field() ?>
    <input type="hidden" name="id" value="<?= (int)$id ?>">
    <div class="grid-2">
      <label>Patient
        <select name="patient_id" required>
          <option value="">-- select patient --</option>
          <?php foreach ($patients as $p): ?>
            <option value="<?= (int)$p['patient_id'] ?>" <?= (string)($old['patient_id'] ?? '') === (string)$p['patient_id'] ? 'selected' : '' ?>><?= e($p['full_name']) ?></option>
          <?php endforeach; ?>
        </select>
        <?= field_error($errors, 'patient_id') ?>
      </label>
      <label>Issue date
        <input type="date" name="issued_date" required max="<?= e(date('Y-m-d')) ?>" data-no-future value="<?= old($old, 'issued_date') ?>">
        <?= field_error($errors, 'issued_date') ?>
      </label>
    </div>

    <h2>Medicines</h2>
    <?= field_error($errors, 'items') ?>
    <div id="items" data-next="<?= count($items) ?>">
      <?php foreach ($items as $i => $it): $it = is_array($it) ? $it : []; ?>
        <div class="item-row">
          <label>Medicine
            <input type="text" name="items[<?= (int)$i ?>][medicine_name]" required minlength="2" maxlength="100" value="<?= old($it, 'medicine_name') ?>">
            <?= field_error($errors, "items.$i.medicine_name") ?>
          </label>
          <label>Dosage
            <input type="text" name="items[<?= (int)$i ?>][dosage]" required maxlength="100" placeholder="e.g. 500mg, 3x daily" value="<?= old($it, 'dosage') ?>">
            <?= field_error($errors, "items.$i.dosage") ?>
          </label>
          <label>Quantity
            <input type="number" name="items[<?= (int)$i ?>][quantity]" required min="1" max="1000" value="<?= old($it, 'quantity') ?>">
            <?= field_error($errors, "items.$i.quantity") ?>
          </label>
          <button type="button" class="btn btn-small btn-danger remove-item" aria-label="Remove medicine">&times;</button>
        </div>
      <?php endforeach; ?>
    </div>
    <p><button type="button" class="btn btn-light" id="add-item">+ Add medicine</button></p>

    <button type="submit" class="btn">Save prescription</button>
    <a class="btn btn-light" href="<?= e(url('prescriptions')) ?>">Cancel</a>
  </form>
</section>
