<?php

declare(strict_types=1);
require_once __DIR__ . '/../internal_access_guard.php';
admin_block_direct_include(__FILE__);


// Audit log view: filters, entries, pagination.

?>

<div class="card">

	<div class="dashboard-section-heading">
		<div>
			<p class="dashboard-eyebrow">Compliance</p>
			<h2>Audit log</h2>
		</div>
		<span class="badge">Archivable history</span>
	</div>

	<form method="get" class="filters" style="margin-top: 16px;">
		<div>
			<label for="action">Action</label>
			<select name="action" id="action">
				<option value="">All actions</option>
				<?php foreach ($actionFilters as $row): ?>
					<option value="<?= e($row['action']) ?>" <?= $action === $row['action'] ? 'selected' : '' ?>>
						<?= e($row['action']) ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>

		<div>
			<label for="entity">Record type</label>
			<select name="entity" id="entity">
				<option value="">All record types</option>
				<?php foreach ($entityFilters as $row): ?>
					<option value="<?= e($row['entity_Type']) ?>" <?= $entityType === $row['entity_Type'] ? 'selected' : '' ?>>
						<?= e($row['entity_Type']) ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>
		<div>
			<label for="include_archived">Archived entries</label>
			<select name="include_archived" id="include_archived">
				<option value="0" <?= !$includeArchived ? 'selected' : '' ?>>Hide archived</option>
				<option value="1" <?= $includeArchived ? 'selected' : '' ?>>Include archived</option>
			</select>
		</div>

		<div style="align-self: end;">
			<button type="submit" class="btn">Filter</button>
			<a href="audit.php" class="btn light">Clear</a>
		</div>
	</form>
</div>


<div class="table-wrap">

	<table>
		<tr>
			<th>ID</th>
			<th>When</th>
			<th>Actor</th>
			<th>Action</th>
			<th>Record</th>
			<th>Details</th>
			<th>Status</th>
			<?php if ($isFullAccess): ?><th>Actions</th><?php endif; ?>
		</tr>

		<?php foreach ($entries as $entry): ?>
			<tr>
				<td><?= e($entry['log_ID']) ?></td>
				<td><?= e($entry['created_At']) ?></td>
				<td>
					<?= e($entry['actor_Name'] ?? 'System') ?>
					<?php if (!empty($entry['actor_User_ID'])): ?>
						<br><span class="muted">ID <?= e($entry['actor_User_ID']) ?></span>
					<?php endif; ?>
				</td>
				<td><?= e($entry['action']) ?></td>
				<td>
					<?= e($entry['entity_Type']) ?>
					<?php if ($entry['entity_ID'] !== null): ?>
						#<?= e($entry['entity_ID']) ?>
					<?php endif; ?>
				</td>
				<td><?= e($entry['details'] ?? '') ?></td>
				<td>
					<?php if ($entry['archived_At'] !== null): ?>
						Archived <?= e($entry['archived_At']) ?>
						<?php if (!empty($entry['archived_By_Name'])): ?><br><span class="muted">by <?= e($entry['archived_By_Name']) ?></span><?php endif; ?>
					<?php else: ?>Active<?php endif; ?>
				</td>
				<?php if ($isFullAccess): ?>
					<td>
						<?php if ($entry['archived_At'] === null && $entry['action'] !== 'Archive'): ?>
							<form method="post" action="audit.php" onsubmit="return confirm('Archive this audit entry? It will remain preserved and available under Include archived.');">
								<?= csrf_field() ?>
								<input type="hidden" name="action" value="archive">
								<input type="hidden" name="log_id" value="<?= (int) $entry['log_ID'] ?>">
								<input type="hidden" name="filter_action" value="<?= e($action) ?>">
								<input type="hidden" name="filter_entity" value="<?= e($entityType) ?>">
								<input type="hidden" name="page" value="<?= (int) $page ?>">
								<input type="hidden" name="include_archived" value="<?= $includeArchived ? '1' : '0' ?>">
								<button class="btn danger small" type="submit">Archive</button>
							</form>
						<?php else: ?><span class="muted">—</span><?php endif; ?>
					</td>
				<?php endif; ?>
			</tr>
		<?php endforeach; ?>
		<?php if (!$entries): ?><tr><td colspan="<?= $isFullAccess ? 8 : 7 ?>" class="muted">No audit entries match these filters.</td></tr><?php endif; ?>

	</table>

</div>


<div class="card">
	<p class="muted">
		<?= e((string) $total) ?> matching entries.
		Page <?= e((string) $page) ?> of <?= e((string) $totalPages) ?>.
	</p>

	<?php if ($page > 1): ?>
		<a class="btn light" href="audit.php?<?= e(http_build_query(['page' => $page - 1, 'action' => $action, 'entity' => $entityType, 'include_archived' => $includeArchived ? 1 : null])) ?>">
			Previous
		</a>
	<?php endif; ?>

	<?php if ($page < $totalPages): ?>
		<a class="btn" href="audit.php?<?= e(http_build_query(['page' => $page + 1, 'action' => $action, 'entity' => $entityType, 'include_archived' => $includeArchived ? 1 : null])) ?>">
			Next
		</a>
	<?php endif; ?>
</div>
