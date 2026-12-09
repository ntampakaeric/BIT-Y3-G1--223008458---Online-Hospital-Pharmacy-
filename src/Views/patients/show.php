<?php use App\Support\Auth; ?>
<div class="page-head">
  <h1><?= e($patient['full_name']) ?></h1>
  <?php if (Auth::role() === 'doctor'): ?>
    <a class="btn" href="<?= e(url('prescription-form', ['patient_id' => $patient['patient_id']])) ?>">+ New prescription</a>
  <?php endif; ?>
</div>
<section class="card">
  <dl class="details">
    <dt>Date of birth</dt><dd><?= e($patient['dob']) ?></dd>
    <dt>Phone</dt><dd><?= e($patient['phone']) ?></dd>
  </dl>
</section>
<h2>Prescriptions</h2>
<div class="table-wrap">
<table>
  <thead><tr><th>#</th><th>Date</th><th>Doctor</th><th>Medicines</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php if (!$rx): ?><tr><td colspan="6" class="empty">No prescriptions for this patient.</td></tr><?php endif; ?>
  <?php foreach ($rx as $r): ?>
    <tr>
      <td><?= (int)$r['prescription_id'] ?></td>
      <td><?= e($r['issued_date']) ?></td>
      <td><?= e($r['doctor_name']) ?></td>
      <td><?= (int)$r['item_count'] ?></td>
      <td><span class="badge badge-<?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span></td>
      <td><a class="btn btn-small btn-light" href="<?= e(url('prescription', ['id' => $r['prescription_id']])) ?>">View</a></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
