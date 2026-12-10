<?php

declare(strict_types=1);
require_once __DIR__ . '/../internal_access_guard.php';
admin_block_direct_include(__FILE__);


// Departments table.

?>

<section class="card">
	<h2>Departments</h2>
	<div class="table-wrap">
		<table data-academic-sort-default="0">
			<tr><th>ID</th><th>Department</th><th>Chair</th><th scope="col">Faculty</th><th>Email</th><th>Phone</th><th>Actions</th></tr>
			<?php foreach ($departments as $department): ?>
				<tr>
					<td><?= e($department['dept_ID']) ?></td>
					<td><?= e($department['dept_Name']) ?></td>
					<td><?= e($department['chair_Name']) ?></td>
					<td>
						<?php $affiliatedFaculty = $facultyChairsByDepartment[(int)$department['dept_ID']] ?? []; ?>
						<?php if ($affiliatedFaculty): ?>
							<details class="dept-faculty-details">
					<summary>
						<span><?= count($affiliatedFaculty) ?> faculty</span>
						<span class="dept-faculty-hint">Show list</span>
					</summary>
					<ul class="dept-faculty-list">
					<?php foreach ($affiliatedFaculty as $faculty): ?>
										<?php
										$facultyId = (int)$faculty['faculty_ID'];
										$profileParams = ['role' => 'Faculty', 'search' => $facultyId];
										if ($isFullAccess) $profileParams['edit'] = $facultyId;
										?>
										<li>
							<span><?= e($faculty['name']) ?></span>
							<small>#<?= $facultyId ?></small>
						</li>
									<?php endforeach; ?>
								</ul>
							</details>
						<?php else: ?>
							<span>No faculty assigned</span>
						<?php endif; ?>
					</td>
					<td><?= e($department['Email']) ?></td>
					<td><?= e($department['Phone_No']) ?></td>
					<td>
						<?php if ($isFullAccess): ?>
							<form method="post" class="filters">
								<?= csrf_field() ?>
								<input type="hidden" name="action" value="update_department">
								<input type="hidden" name="dept_id" value="<?= e($department['dept_ID']) ?>">
								<input type="email" name="email" value="<?= e($department['Email']) ?>" size="24" required>
								<input type="text" name="phone" value="<?= e($department['Phone_No']) ?>" size="14" required>
								<?php
    $eligibleChairs = $facultyChairsByDepartment[
        (int)$department['dept_ID']
    ] ?? [];

    $eligibleChairIDs = array_map(
        'intval',
        array_column($eligibleChairs, 'faculty_ID')
    );

    $currentChairEligible = in_array(
        (int)$department['chair_ID'],
        $eligibleChairIDs,
        true
    );
    ?>

    <select name="chair_id" required>
        <option value="" disabled
            <?= !$currentChairEligible ? 'selected' : '' ?>>
            Select eligible faculty chair
        </option>
									<?php foreach ($eligibleChairs as $chair): ?>
										<option
											value="<?= e($chair['faculty_ID']) ?>"
											<?= (int) $department['chair_ID'] === (int) $chair['faculty_ID'] ? 'selected' : '' ?>
										>
											<?= e($chair['faculty_ID']) ?> — <?= e($chair['name']) ?>
										</option>
									<?php endforeach; ?>
								</select>
								<button type="submit" class="btn small">Save</button>
							</form>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</table>
	</div>
</section>

<style id="department-faculty-list-ui">
.dept-faculty-details { min-width:150px; }
.dept-faculty-details > summary { display:flex; align-items:center; justify-content:space-between; gap:10px; cursor:pointer; color:#174d91; font-size:13px; font-weight:700; white-space:nowrap; }
.dept-faculty-hint { color:#64748b; font-size:11px; font-weight:500; }
.dept-faculty-list { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:4px 10px; box-sizing:border-box; width:min(440px,calc(100vw - 48px)); max-height:190px; overflow-y:auto; margin:7px 0 0; padding:8px; border:1px solid #d5dfeb; border-radius:8px; background:#fff; list-style:none; white-space:normal; }
.dept-faculty-list li { display:flex; align-items:baseline; justify-content:space-between; min-width:0; gap:6px; padding:4px 5px; border-radius:5px; background:#f5f8fc; }
.dept-faculty-list li > span { min-width:0; overflow-wrap:anywhere; color:#203754; font-size:12px; }
.dept-faculty-list small { flex:0 0 auto; color:#52677f; font-size:10px; white-space:nowrap; }
@media(max-width:650px) { .dept-faculty-list { grid-template-columns:minmax(0,1fr); width:min(360px,calc(100vw - 48px)); } }
</style>
