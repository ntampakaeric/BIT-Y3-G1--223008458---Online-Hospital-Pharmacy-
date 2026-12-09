<?php use App\Support\{Auth, Csrf};
$role = Auth::role();
$canEdit = $role === 'doctor' && $rx['status'] === 'pending';
function status_form(int $id, string $to, string $label, string $class): string {
    return '<form method="post" action="' . e(url('prescription-status')) . '" class="inline-form">'
        . Csrf::field()
        . '<input type="hidden" name="id" value="' . $id . '">'
        . '<input type="hidden" name="to" value="' . e($to) . '">'
        . '<button type="submit" class="btn ' . e($class) . '">' . e($label) . '</button></form>';
}
?>
<div class="page-head">
  <h1>Prescription #<?= (int)$rx['prescription_id'] ?></h1>
  <span class="badge badge-<?= e($rx['status']) ?> badge-big"><?= e(ucfirst($rx['status'])) ?></span>
</div>
<section class="card">
  <dl class="details">
    <dt>Patient</dt><dd><a href="<?= e(url('patient', ['id' => $rx['patient_id']])) ?>"><?= e($rx['patient_name']) ?></a> (<?= e($rx['patient_phone']) ?>)</dd>
    <dt>Doctor</dt><dd><?= e($rx['doctor_name']) ?></dd>
    <dt>Issued</dt><dd><?= e($rx['issued_date']) ?></dd>
  </dl>
</section>
<h2>Medicines</h2>
<div class="table-wrap">
<table>
  <thead><tr><th>Medicine</th><th>Dosage</th><th>Quantity</th><th>Dispensed</th></tr></thead>
  <tbody>
  <?php foreach ($items as $it): ?>
    <tr>
      <td><?= e($it['medicine_name']) ?></td>
      <td><?= e($it['dosage']) ?></td>
      <td><?= (int)$it['quantity'] ?></td>
      <td><?= (int)$it['quantity_dispensed'] ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<div class="button-row">
  <a class="btn btn-light" href="<?= e(url('prescriptions')) ?>">Back</a>
  <?php if ($canEdit): ?>
    <a class="btn" href="<?= e(url('prescription-form', ['id' => $rx['prescription_id']])) ?>">Edit</a>
    <form method="post" action="<?= e(url('prescription-delete')) ?>" class="inline-form" data-confirm="Delete prescription #<?= (int)$rx['prescription_id'] ?>?">
      <?= Csrf::field() ?>
      <input type="hidden" name="id" value="<?= (int)$rx['prescription_id'] ?>">
      <button type="submit" class="btn btn-danger">Delete</button>
    </form>
  <?php endif; ?>
  <?php if ($role === 'pharmacist' && $rx['status'] === 'pending'): ?>
    <?= status_form((int)$rx['prescription_id'], 'verified', 'Verify', '') ?>
    <?= status_form((int)$rx['prescription_id'], 'rejected', 'Reject', 'btn-danger') ?>
  <?php endif; ?>
  <?php if ($role === 'pharmacist' && $rx['status'] === 'verified'): ?>
    <?= status_form((int)$rx['prescription_id'], 'dispensed', 'Dispense', '') ?>
  <?php endif; ?>
</div>
