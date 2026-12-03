<?php

declare(strict_types=1);
require_once __DIR__ . '/../internal_access_guard.php';
admin_block_direct_include(__FILE__);


?>

<div class="sections-table-wrap table-wrap">

	<table class="sections-table" data-sections-table data-as-ui-ready="1">
		<thead><tr>
			<?php
			$headingQuery = ['semester' => $filterSemester, 'dept' => $filterDept, 'search' => $search];
			foreach (['crn' => 'CRN', 'course' => 'Course', 'section' => 'Section', 'instructor' => 'Instructor', 'meeting' => 'Meeting time', 'location' => 'Location', 'semester' => 'Semester', 'enrolled' => 'Enrolled', 'seats' => 'Seats Remaining'] as $sortKey => $label):
				$nextDirection = $sectionSort === $sortKey && $sectionDirection === 'ASC' ? 'desc' : 'asc';
				$headingQuery['sort'] = $sortKey;
				$headingQuery['direction'] = $nextDirection;
				$activeArrow = $sectionSort === $sortKey ? ($sectionDirection === 'ASC' ? ' ↑' : ' ↓') : '';
			?>
			<th scope="col" <?= $sectionSort === $sortKey ? 'aria-sort="' . e(strtolower($sectionDirection) === 'desc' ? 'descending' : 'ascending') . '"' : '' ?>><a class="sections-sort-link" href="sections.php?<?= e(http_build_query($headingQuery)) ?>#sections-panel-list"><?= e($label . $activeArrow) ?></a></th>
			<?php endforeach; unset($headingQuery,$nextDirection,$activeArrow,$sortKey,$label); ?>
			<?php if ($isFullAccess): ?>
				<th scope="col">Actions</th>
			<?php endif; ?>
		</tr></thead><tbody>

		<?php foreach ($sections as $section): ?>

			<tr>
				<td data-sort-value="<?= e((string) $section['CRN']) ?>">
					<?= e($section['CRN']) ?>
					<?php if ((int) $section['is_Cancelled'] === 1): ?>
						<br><span class="badge">Cancelled</span>
					<?php endif; ?>
				</td>
				<td data-sort-value="<?= e((string) $section['course_ID']) ?>"><?= e($section['course_ID']) ?> - <?= e($section['course_Name']) ?></td>
				<td><?= e($section['section_No']) ?></td>
				<td>
					<?= e($section['instructor']) ?><br>
					<small class="muted">
						Teaching classification (<?= e($section['semester_Name']) ?>):
						<?= e($section['calculated_employment_type']) ?> ·
						<?= $section['calculated_teaching_credits'] === null ? 'credits unknown' : (int) $section['calculated_teaching_credits'] . ' credits' ?>
					</small>
				</td>
				<td>
					<?= e(time_slot_label($pdo, (int) $section['time_Slot_ID'])) ?>
					<?php if ((int) ($section['time_Slot_ID_2'] ?? 0) > 0): ?><br><small>Second session: <?= e(time_slot_label($pdo, (int) $section['time_Slot_ID_2'])) ?></small><?php endif; ?>
				</td>
				<td>
					<?= e(section_room_label(
						$pdo,
						$section['lecture_ID'] !== null ? (int) $section['lecture_ID'] : null,
						$section['lab_ID'] !== null ? (int) $section['lab_ID'] : null
					)) ?>
				</td>
				<td><?= e($section['semester_Name']) ?></td>
				<td><?= e((int) $section['enrolled']) ?></td>
				<td><?= e((int) $section['available_Seats']) ?></td>

				<?php if ($isFullAccess && (string) $section['semester_Name'] !== 'Fall 2026'): ?>

					<td>
                        <button type="button" class="section-manage-button" aria-label="Manage section <?= e((string) $section['CRN']) ?>" onclick="document.getElementById('section-manage-<?= (int) $section['CRN'] ?>').showModal()">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a8 8 0 0 1-1.5.9l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.6-.9l-1.6.7-1.4-2.4 1.4-1.1a7 7 0 0 1 0-1.9L6.3 12l1.4-2.4 1.7.7a8 8 0 0 1 1.5-.9l.3-1.8H14l.3 1.8a8 8 0 0 1 1.6.9l1.6-.7 1.4 2.4-1.4 1.1a7 7 0 0 1 0 1.9Z" transform="translate(-1 -1)"/></svg><span>Manage</span>
                        </button>
                    </td>
				<?php elseif ($isFullAccess): ?>
					<td><span class="sections-row-locked" title="Fall 2026 section management is locked">Locked</span></td>

				<?php endif; ?>
			</tr>

		<?php endforeach; ?>
		<?php if (!$sections): ?><tr data-empty-row><td colspan="<?= $isFullAccess ? 10 : 9 ?>" class="sections-empty-cell">No course sections match these filters.</td></tr><?php endif; ?>

		</tbody>
	</table>

</div>
<?php
$firstSectionRecord = $totalSections > 0 ? $sectionsOffset + 1 : 0;
$lastSectionRecord = min($sectionsOffset + $sectionsPerPage, $totalSections);
$paginationQuery = ['semester' => $filterSemester, 'dept' => $filterDept, 'search' => $search];
if ($sectionSort !== '') { $paginationQuery['sort'] = $sectionSort; $paginationQuery['direction'] = strtolower($sectionDirection); }
$pageNumbers = range(max(1, $sectionsPage - 2), min($sectionsTotalPages, $sectionsPage + 2));
?>
<div class="sections-pagination"><span aria-live="polite">Showing <?= $firstSectionRecord ?>–<?= $lastSectionRecord ?> of <?= $totalSections ?> sections</span><nav class="sections-page-buttons" aria-label="Course section pages">
  <?php $paginationQuery['page'] = max(1, $sectionsPage - 1); ?><a href="sections.php?<?= e(http_build_query($paginationQuery)) ?>#sections-panel-list" aria-label="Previous page" <?= $sectionsPage <= 1 ? 'aria-disabled="true" tabindex="-1"' : '' ?>>‹</a>
  <?php if ($pageNumbers && $pageNumbers[0] > 1): ?><?php $paginationQuery['page'] = 1; ?><a href="sections.php?<?= e(http_build_query($paginationQuery)) ?>#sections-panel-list">1</a><?php if ($pageNumbers[0] > 2): ?><span aria-hidden="true">…</span><?php endif; ?><?php endif; ?>
  <?php foreach ($pageNumbers as $pageNumber): $paginationQuery['page'] = $pageNumber; ?><a href="sections.php?<?= e(http_build_query($paginationQuery)) ?>#sections-panel-list" class="<?= $pageNumber === $sectionsPage ? 'current' : '' ?>" <?= $pageNumber === $sectionsPage ? 'aria-current="page"' : '' ?>><?= $pageNumber ?></a><?php endforeach; ?>
  <?php if ($pageNumbers && end($pageNumbers) < $sectionsTotalPages): ?><?php if (end($pageNumbers) < $sectionsTotalPages - 1): ?><span aria-hidden="true">…</span><?php endif; ?><?php $paginationQuery['page'] = $sectionsTotalPages; ?><a href="sections.php?<?= e(http_build_query($paginationQuery)) ?>#sections-panel-list"><?= $sectionsTotalPages ?></a><?php endif; ?>
  <?php $paginationQuery['page'] = min($sectionsTotalPages, $sectionsPage + 1); ?><a href="sections.php?<?= e(http_build_query($paginationQuery)) ?>#sections-panel-list" aria-label="Next page" <?= $sectionsPage >= $sectionsTotalPages ? 'aria-disabled="true" tabindex="-1"' : '' ?>>›</a>
</nav></div>


<?php if ($isFullAccess): ?>
    <style>
        .ashford-section-dialog { border: 0; border-radius: 18px; padding: 0; width: min(460px, calc(100vw - 32px)); max-height: 85vh; color: #172b4d; box-shadow: 0 22px 70px rgba(10,25,55,.28); }
        .ashford-section-dialog::backdrop { background: rgba(14,27,49,.55); }
        .ashford-section-dialog .manage-inner { padding: 24px; }
        .ashford-section-dialog .manage-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
        .ashford-section-dialog h2 { margin: 0 0 6px; font-size: 21px; }
        .ashford-section-dialog .manage-subtitle { margin: 0 0 22px; color: #5b6980; font-size: 14px; }
        .ashford-section-dialog .manage-actions { display: flex; flex-direction: column; gap: 12px; }
        .ashford-section-dialog .manage-actions > a, .ashford-section-dialog .manage-actions > form > button { box-sizing: border-box; width: 100%; text-align: center; justify-content: center; }
        .ashford-section-dialog .manage-divider { border: 0; border-top: 1px solid #e4eaf2; margin: 6px 0; }
        .ashford-section-dialog .manage-close { border: 0; background: transparent; font-size: 25px; line-height: 1; cursor: pointer; color: #5b6980; }
        .ashford-section-dialog .manage-note { margin: 0; font-size: 13px; color: #68758b; }

/* ASHFORD_COMPACT_EDITOR_V2 */
.ashford-edit-dialog .meeting-schedule-card,.ashford-edit-dialog .room-assignment-card{grid-column:1/-1;border:1px solid #e4eaf3;border-radius:14px;padding:15px 17px;background:#fbfcff;min-width:0}
.ashford-edit-dialog .meeting-schedule-card{display:grid;grid-template-columns:minmax(0,1.2fr) minmax(0,1fr);gap:16px;align-items:end}
.ashford-edit-dialog .meeting-preview-row,.ashford-edit-dialog .room-assignment-row{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.ashford-edit-dialog .meeting-preview-row>div{min-width:0}
.ashford-edit-dialog .meeting-preview-label{display:block;color:#62718a;font-size:12px;margin-bottom:8px}
.ashford-edit-dialog .meeting-preview-row strong{display:block;min-height:38px;font-size:13px;line-height:1.5;overflow-wrap:anywhere}
.ashford-edit-dialog .room-assignment-card h3{font-size:15px;margin:0 0 12px}
.ashford-edit-dialog .enrollment-panel{border:1px solid #e4eaf3;border-radius:14px;padding:15px 17px;background:#fbfcff}
.ashford-edit-dialog .enrollment-title{display:flex;align-items:baseline;justify-content:space-between;gap:12px;margin-bottom:12px}
.ashford-edit-dialog .enrollment-title h3{margin:0}
.ashford-edit-dialog .enrollment-title span,.ashford-edit-dialog .enrollment-panel>small{color:#61718a;font-size:12px}
.ashford-edit-dialog .enrollment-panel>small{display:block;margin-top:9px}
.ashford-edit-dialog .form-grid{gap:14px}
@media(max-width:650px){.ashford-edit-dialog .meeting-schedule-card{grid-template-columns:1fr}.ashford-edit-dialog .room-assignment-row,.ashford-edit-dialog .meeting-preview-row,.ashford-edit-dialog .enrollment-panel .enrollment-row{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
    <?php foreach ($sections as $section): if ((string) $section['semester_Name'] === 'Fall 2026') continue; ?>
        <dialog class="ashford-section-dialog" id="section-manage-<?= (int) $section['CRN'] ?>" aria-labelledby="section-title-<?= (int) $section['CRN'] ?>">
            <div class="manage-inner">
                <div class="manage-top">
                    <h2 id="section-title-<?= (int) $section['CRN'] ?>">Manage Course Section</h2>
                    <button type="button" class="manage-close" aria-label="Close" onclick="this.closest('dialog').close()">&times;</button>
                </div>
                <p class="manage-subtitle">
                    <?= e($section['course_ID']) ?> — Section <?= e($section['section_No']) ?> · CRN <?= e($section['CRN']) ?><br>
                    <?= e($section['semester_Name']) ?>
                </p>
                <div class="manage-actions">
                    <button type="button" class="btn" onclick="this.closest('dialog').close(); document.getElementById('section-edit-<?= (int) $section['CRN'] ?>').showModal()">Edit Section Information</button>
                    <?php if ((int) $section['is_Cancelled'] === 0): ?>
                        <hr class="manage-divider">
                        <form method="post" onsubmit="return confirm('Cancel this section? Enrolled students will be notified by email.');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="cancel">
                            <input type="hidden" name="crn" value="<?= e($section['CRN']) ?>">
                            <input type="hidden" name="reason" value="Cancelled by administration">
                            <button type="submit" class="btn danger small">Cancel Section</button>
                        </form>
                        <p class="manage-note">Cancellation is subject to the existing semester and enrollment rules.</p>
                    <?php else: ?>
                        <p class="manage-note">This section is cancelled.</p>
                    <?php endif; ?>
                </div>
            </div>
        </dialog>
    <?php endforeach; ?>
<?php endif; ?>


<p class="muted">
	Showing up to 100 sections. Cancellation is only allowed before the
	semester starts and while fewer than 10 students are enrolled.
</p>

<?php if ($isFullAccess): ?>
<style>
.ashford-edit-dialog {border:0;border-radius:20px;padding:0;width:min(760px,calc(100vw - 28px));max-height:90vh;overflow:auto;color:#172b4d;box-shadow:0 24px 80px rgba(12,30,56,.3)}
.ashford-edit-dialog::backdrop {background:rgba(12,26,50,.58)}
.ashford-edit-dialog .edit-inner {padding:26px}
.ashford-edit-dialog .edit-top {display:flex;justify-content:space-between;gap:12px;align-items:start;margin-bottom:16px}
.ashford-edit-dialog .edit-top h2 {margin:0 0 5px}
.ashford-edit-dialog .edit-close {border:0;background:transparent;font-size:27px;cursor:pointer}
.ashford-edit-dialog .edit-actions {display:flex;justify-content:flex-end;gap:12px;grid-column:1/-1}
.ashford-edit-dialog .edit-note {grid-column:1/-1;color:#52627c;font-size:13px}
.ashford-edit-dialog .form-grid {display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:17px}
.ashford-edit-dialog .form-grid > div {min-width:0}
.ashford-edit-dialog .form-grid label {display:block;margin-bottom:7px}
.ashford-edit-dialog .field-validation {display:block;font-size:12px;margin:6px 2px 0;line-height:1.45}
.ashford-edit-dialog .field-validation.ok,.ashford-edit-dialog .section-validation-summary.ok {color:#147d48}
.ashford-edit-dialog .field-validation.bad,.ashford-edit-dialog .section-validation-summary.bad {color:#b42318}
.ashford-edit-dialog .field-validation.pending {color:#52627c}
.ashford-edit-dialog .section-validation-summary {grid-column:1/-1;padding:12px 16px;border-radius:12px;background:#f5f8fd;font-weight:600}
.ashford-edit-dialog .enrollment-panel {grid-column:1/-1;border-top:1px solid #e3eaf4;padding-top:14px}
.ashford-edit-dialog .enrollment-panel h3 {margin:0 0 10px;font-size:17px}
.ashford-edit-dialog .enrollment-panel .enrollment-row {display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
.ashford-edit-dialog .locked-note {grid-column:1/-1;background:#fff6e8;padding:12px 15px;border-radius:12px;color:#835312}
.ashford-edit-dialog [disabled] {opacity:.72;cursor:not-allowed}
@media(max-width:620px){.ashford-edit-dialog .form-grid,.ashford-edit-dialog .enrollment-panel .enrollment-row {grid-template-columns:1fr}}
@media(max-width:620px){.ashford-edit-dialog .form-grid{display:block}.ashford-edit-dialog .form-grid>div{margin-bottom:12px}}
</style>
<?php // ASHFORD_COMPLETE_SECTION_V1
$ashfordAllSections = $pdo->query('SELECT CRN, course_ID, section_No, faculty_ID, semester_ID, time_Slot_ID, time_Slot_ID_2, lecture_ID, lab_ID FROM Course_Section WHERE is_Cancelled = 0')->fetchAll(PDO::FETCH_ASSOC);
$ashfordNumberReservations = $pdo->query('SELECT CRN, course_ID, section_No, semester_ID FROM Course_Section')->fetchAll(PDO::FETCH_ASSOC);
$ashfordFacultyDepartments = $pdo->query('SELECT fd.faculty_ID, c.course_ID FROM Faculty_Department fd JOIN Course c ON c.dept_ID = fd.dept_ID')->fetchAll(PDO::FETCH_ASSOC);
$ashfordSlotDays = $pdo->query('SELECT tsd.time_Slot_ID, tsd.day_ID, d.day_Of_Week FROM Time_Slot_Day tsd JOIN Day d ON d.day_ID = tsd.day_ID')->fetchAll(PDO::FETCH_ASSOC);
$ashfordSlotPeriods = $pdo->query('SELECT tsp.time_Slot_ID, p.start_Time, p.end_Time FROM Time_Slot_Period tsp JOIN Period p ON p.period_ID = tsp.period_ID')->fetchAll(PDO::FETCH_ASSOC);
$ashfordAvailability = $pdo->query('SELECT faculty_ID, semester_ID, day_ID, start_Time, end_Time, is_active FROM Faculty_Availability WHERE is_active=1')->fetchAll(PDO::FETCH_ASSOC);
?>
<?php foreach ($sections as $row): if ((string) $row['semester_Name'] === 'Fall 2026') continue;
    $editSection = $row;
    $editCRN = (int) $row['CRN'];
    $locked = semester_schedule_locked($pdo, (int) $row['semester_ID']);
    $hasEnrollment = (int) $row['enrolled'] > 0;
    $identityLocked = false;
    $fieldIdPrefix = 'edit-' . $editCRN . '-';
?>
<dialog class="ashford-edit-dialog" data-locked="<?= $locked ? '1' : '0' ?>" data-enrolled="<?= (int) $row['enrolled'] ?>" id="section-edit-<?= $editCRN ?>" aria-labelledby="section-edit-title-<?= $editCRN ?>">
 <div class="edit-inner">
  <div class="edit-top">
   <div><h2 id="section-edit-title-<?= $editCRN ?>">Edit Course Section</h2>
   <p class="muted">CRN <?= $editCRN ?> · <?= e($row['course_ID']) ?> · Section <?= e($row['section_No']) ?> · <?= e($row['semester_Name']) ?></p></div>
   <button type="button" class="edit-close" aria-label="Close" onclick="this.closest('dialog').close()">&times;</button>
  </div>
  <form method="post" class="form-grid" data-workload-preview
    data-original-faculty-id="<?= (int) $row['faculty_ID'] ?>"
    data-original-semester-id="<?= (int) $row['semester_ID'] ?>"
    data-original-active="<?= (int) $row['is_Cancelled'] === 0 ? '1' : '0' ?>"
    data-original-course-credits="<?= $row['course_Credits'] === null ? '' : (int) $row['course_Credits'] ?>">
   <?= csrf_field() ?>
   <input type="hidden" name="action" value="update">
   <input type="hidden" name="crn" value="<?= $editCRN ?>">
   <?php require __DIR__ . '/sections_edit_fields.php'; ?>
    <div class="section-validation-summary" role="status" aria-live="polite"></div>
   <div class="edit-actions"><button type="button" class="btn light" onclick="this.closest('dialog').close()">Close</button><button type="submit" class="btn">Save Changes</button></div>
  </form>
 </div>
</dialog>
<?php endforeach; unset($editSection,$editCRN,$locked,$identityLocked,$fieldIdPrefix,$hasEnrollment); endif; ?>
<script>window.ashfordSectionEditData = <?= json_encode([
  'sections' => $ashfordAllSections ?? [],
  'numberReservations' => $ashfordNumberReservations ?? [],
  'departments' => $ashfordFacultyDepartments ?? [],
  'days' => $ashfordSlotDays ?? [],
  'periods' => $ashfordSlotPeriods ?? [],
  'availability' => $ashfordAvailability ?? [],
  'facultyWorkloads' => $facultyWorkloadLabels,
  'courseCredits' => array_column($courses, 'course_Credits', 'course_ID'),
  'slotLabels' => array_map(static fn(array $slot): array => ['time_Slot_ID'=>(int)$slot['time_Slot_ID'],'label'=>time_slot_label($pdo,(int)$slot['time_Slot_ID'])], $timeSlots),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<script src="../assets/js/admin-section-edit.js" defer></script>
<script src="../assets/js/admin-faculty-workload-preview.js" defer></script>
