<?php use App\Support\{Auth, Csrf}; ?>
<div class="page-head">
  <h1>Patients</h1>
  <?php if (Auth::role() === 'doctor'): ?><a class="btn" href="<?= e(url('patient-form')) ?>">+ New patient</a><?php endif; ?>
</div>
<form method="get" action="index.php" class="filter">
  <input type="hidden" name="route" value="patients">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name or phone" maxlength="100" aria-label="Search patients">
  <button type="submit" class="btn btn-light">Search</button>
</form>
<div class="table-wrap">
<table>
  <thead><tr><th>Name</th><th>Date of birth</th><th>Phone</th><th>Actions</th></tr></thead>
  <tbody>
  <?php if (!$rows): ?>
    <tr><td colspan="4" class="empty">No patients found.</td></tr>
  <?php endif; ?>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= e($r['full_name']) ?></td>
      <td><?= e($r['dob']) ?></td>
      <td><?= e($r['phone']) ?></td>
      <td class="actions">
        <a class="btn btn-small btn-light" href="<?= e(url('patient', ['id' => $r['patient_id']])) ?>">View</a>
        <?php if (Auth::role() === 'doctor'): ?>
          <a class="btn btn-small btn-light" href="<?= e(url('patient-form', ['id' => $r['patient_id']])) ?>">Edit</a>
          <form method="post" action="<?= e(url('patient-delete')) ?>" class="inline-form" data-confirm="Delete patient <?= e($r['full_name']) ?>?">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" value="<?= (int)$r['patient_id'] ?>">
            <button type="submit" class="btn btn-small btn-danger">Delete</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
