<?php use App\Support\Auth; ?>
<div class="page-head">
  <h1>Prescriptions</h1>
  <?php if (Auth::role() === 'doctor'): ?><a class="btn" href="<?= e(url('prescription-form')) ?>">+ New prescription</a><?php endif; ?>
</div>
<!-- Works without JavaScript (normal GET); JS upgrades it to live JSON search. -->
<form method="get" action="index.php" class="filter" id="rx-filter" data-api="index.php?route=api-prescriptions">
  <input type="hidden" name="route" value="prescriptions">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search patient or medicine" maxlength="100" aria-label="Search prescriptions" autocomplete="off">
  <select name="status" aria-label="Filter by status">
    <option value="">All statuses</option>
    <?php foreach (\App\Models\Prescription::STATUSES as $s): ?>
      <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option>
    <?php endforeach; ?>
  </select>
  <button type="submit" class="btn btn-light">Search</button>
</form>
<p id="rx-status" class="status-line" aria-live="polite"><?= count($rows) ?> prescription(s) found</p>
<div class="table-wrap">
<table id="rx-table">
  <thead><tr><th>#</th><th>Date</th><th>Patient</th><th>Doctor</th><th>Medicines</th><th>Status</th><th></th></tr></thead>
  <tbody id="rx-body">
  <?php if (!$rows): ?><tr><td colspan="7" class="empty">No prescriptions match your search.</td></tr><?php endif; ?>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= (int)$r['prescription_id'] ?></td>
      <td><?= e($r['issued_date']) ?></td>
      <td><?= e($r['patient_name']) ?></td>
      <td><?= e($r['doctor_name']) ?></td>
      <td><?= (int)$r['item_count'] ?></td>
      <td><span class="badge badge-<?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span></td>
      <td><a class="btn btn-small btn-light" href="<?= e(url('prescription', ['id' => $r['prescription_id']])) ?>">View</a></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
