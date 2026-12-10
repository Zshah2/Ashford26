<?php

declare(strict_types=1);

$majorAudits = array_values(array_filter($studentAuditPrograms, static fn(array $audit): bool => $audit['type'] === 'Major'));
$minorAudits = array_values(array_filter($studentAuditPrograms, static fn(array $audit): bool => $audit['type'] === 'Minor'));
$studentAuditRequirementTotal = array_sum(array_column($studentAuditPrograms, 'total'));
$studentAuditRequirementCompleted = array_sum(array_column($studentAuditPrograms, 'completed'));
$studentAuditCompletedGeneralEducationAreas = count(array_filter($studentAuditGeneralEducationAreas, static fn(array $area): bool => $area['status'] === 'Completed'));
$studentAuditOverallRuleMet = $studentAuditDegreeCreditTarget !== null && $studentAuditAppliedCredits >= $studentAuditDegreeCreditTarget;
if (($studentAuditProfile['student_Type'] ?? '') === 'Graduate') {
	$studentAuditRequirementCompletion = $studentAuditDegreeCreditTarget !== null
		? $studentAuditAppliedCredits . ' / ' . $studentAuditDegreeCreditTarget . ' credits'
		: 'Credit threshold unavailable';
} else {
	$studentAuditRequirementTotal += count($studentAuditGeneralEducationAreas) + count($studentAuditMinorElectiveGroups) + ($studentAuditDegreeCreditTarget !== null ? 1 : 0);
	$studentAuditRequirementCompleted += $studentAuditCompletedGeneralEducationAreas + count(array_filter($studentAuditMinorElectiveGroups, static fn(array $g): bool => $g['met'])) + ($studentAuditOverallRuleMet ? 1 : 0);
	$studentAuditRequirementCompletion = $studentAuditRequirementTotal > 0
		? $studentAuditRequirementCompleted . ' / ' . $studentAuditRequirementTotal . ' requirements'
		: 'Not configured';
}
$studentAuditUnappliedEarnedCourses = array_diff_key($studentAuditEarnedCourses, $studentAuditAppliedCourseIDs);
ksort($studentAuditUnappliedEarnedCourses);
$studentAuditEarnedCourseNames = [];
foreach ($studentAuditHistory as $record) {
    $id = $studentAuditCanonicalCourseID((string) $record['course_ID']);
    $studentAuditEarnedCourseNames[$id] = $record['course_Name'];
}

$statusClass = static fn(string $status): string => match ($status) {
	'Completed' => 'is-complete',
	'In Progress' => 'is-progress',
	'Failed' => 'is-failed',
	'Withdrawn' => 'is-withdrawn',
	'Registered' => 'is-registered',
	'Registered/Planned' => 'is-registered',
	default => 'is-pending',
};

$renderRequirementTable = static function (array $audit, string $caption) use ($statusClass): void { ?>
	<div class="da-table-wrap">
		<table data-as-ui-ready="true" data-ashford-enhanced="true">
			<caption class="visually-hidden"><?= e($caption) ?></caption>
			<thead><tr><th scope="col">Course</th><th scope="col">Title</th><th scope="col">Credits</th><th scope="col">Status</th><th scope="col">Term</th></tr></thead>
			<tbody>
			<?php foreach ($audit['rows'] as $row): ?>
				<tr>
					<td class="da-code"><?= e($row['course_ID']) ?></td>
					<td><?= e($row['course_Name']) ?></td>
					<td class="da-number"><?= e($row['course_Credits']) ?></td>
					<td><span class="da-status <?= e($statusClass((string) $row['status'])) ?>"><?= e($row['status']) ?><?= $row['grade'] ? ' (' . e($row['grade']) . ')' : '' ?><?= $row['minimum_not_met'] ? ' (minimum ' . e($row['min_Grade_Req']) . ' not met)' : '' ?></span></td>
					<td><?= e($row['term']) ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
<?php };
?>

<style>
.degree-audit { --da-navy:#173456; --da-ink:#132b49; --da-muted:#61748b; --da-line:#d7e1ec; --da-bluewash:#edf4fc; color:var(--da-ink); }
.degree-audit * { box-sizing:border-box; }
.degree-audit .da-intro { margin:-.4rem 0 1rem; color:#263b55; font-size:1rem; }
.degree-audit .da-summary { overflow:hidden; margin:0 0 1.1rem; border:1px solid var(--da-line); border-radius:12px; background:#fff; box-shadow:0 2px 7px rgba(18,45,76,.05); }
.degree-audit .da-summary-head { display:flex; justify-content:space-between; align-items:center; gap:1rem; padding:.8rem 1rem; border-bottom:1px solid var(--da-line); }
.degree-audit h2 { margin:0; font-size:1.2rem; line-height:1.3; color:var(--da-ink); }
.degree-audit .da-picker { display:flex; align-items:center; gap:.45rem; }
.degree-audit .da-picker label { position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); white-space:nowrap; border:0; }
.degree-audit .da-picker select { min-height:40px; padding:.4rem .7rem; border:1px solid #bdcad8; border-left:3px solid #d4a329; border-radius:7px; background:#fff; color:var(--da-ink); font:inherit; }
.degree-audit .da-summary-identity { display:grid; grid-template-columns:1fr 1.25fr 1.15fr 1fr; padding:.85rem 1rem; }
.degree-audit .da-identity-item { min-width:0; padding:.15rem .85rem; border-right:1px solid var(--da-line); }
.degree-audit .da-identity-item:first-child { padding-left:.2rem; }
.degree-audit .da-identity-item:last-child { border-right:0; }
.degree-audit .da-label { display:block; margin:0 0 .22rem; color:var(--da-muted); font-size:.79rem; }
.degree-audit .da-value { display:block; color:var(--da-ink); font-size:1rem; font-weight:750; overflow-wrap:anywhere; }
.degree-audit .da-subvalue { display:block; margin-top:.18rem; color:#4f637a; font-size:.84rem; }
.degree-audit .da-standing { color:#21633d; }
.degree-audit .da-metrics { display:grid; grid-template-columns:repeat(6,minmax(0,1fr)); gap:.75rem; padding:.25rem 1rem 1rem; }
.degree-audit .da-metric { display:flex; align-items:center; gap:.7rem; min-width:0; min-height:72px; padding:.7rem .8rem; border-radius:9px; background:var(--da-bluewash); }
.degree-audit .da-metric-mark { display:grid; width:38px; height:38px; flex:0 0 38px; place-items:center; border-radius:50%; background:#dceafb; color:#234c79; font-weight:800; }
.degree-audit .da-metric strong { display:block; font-size:1.18rem; line-height:1.15; font-variant-numeric:tabular-nums; }
.degree-audit .da-metric .da-label { margin-bottom:.18rem; }
.degree-audit .da-requirement { overflow:hidden; margin:1rem 0; border:1px solid var(--da-line); border-radius:10px; background:#fff; }
.degree-audit .da-requirement-head { display:flex; justify-content:space-between; align-items:center; gap:.75rem; min-height:40px; padding:.55rem .9rem; background:var(--da-navy); color:#fff; }
.degree-audit .da-requirement-head h2 { min-width:0; flex:1 1 180px; color:#fff; font-size:1.02rem; overflow-wrap:anywhere; }
.degree-audit .da-count { padding:.18rem .65rem; border-radius:999px; background:#fff; color:#173456; font-size:.77rem; font-weight:750; white-space:nowrap; }
.degree-audit .da-table-wrap { overflow-x:auto; -webkit-overflow-scrolling:touch; }
.degree-audit table { width:100%; min-width:600px; border-collapse:collapse; }
.degree-audit th,.degree-audit td { padding:.56rem .75rem; border-bottom:1px solid #e3eaf1; text-align:left; vertical-align:middle; }
.degree-audit th { background:#f2f6fa; color:#334d6a; font-size:.75rem; font-weight:750; }
.degree-audit td { font-size:.88rem; }
.degree-audit tbody tr:last-child td { border-bottom:0; }
.degree-audit .da-code { font-weight:750; white-space:nowrap; }
.degree-audit .da-number { font-variant-numeric:tabular-nums; }
.degree-audit .da-status { font-weight:700; white-space:nowrap; }
.degree-audit .da-course-notes {
    padding: .75rem 1rem;
    border-top: 1px solid var(--da-line);
    background: var(--da-bluewash);
}
.degree-audit .da-course-notes h3 { margin: 0 0 .3rem; font-size: .9rem; }
.degree-audit .da-course-notes ul { margin: 0; padding-left: 1.1rem; font-size: .875rem; }
.degree-audit .da-ge-intro { margin: 0; padding: .65rem 1rem; color: var(--da-muted); font-size: .875rem; }
.degree-audit .da-ge-minimum { display: block; color: var(--da-muted); }
.degree-audit .da-ge-courses summary { cursor: pointer; }
.degree-audit .da-ge-courses p { margin: .5rem 0 .2rem; }
.degree-audit .da-ge-courses ul { margin: 0; padding-left: 1.1rem; }
.degree-audit .is-complete { color:#176236; }
.degree-audit .is-progress { color:#825c08; }
.degree-audit .is-failed { color:#9b2636; }
.degree-audit .is-withdrawn { color:#596a7e; }
.degree-audit .is-registered { color:#24598b; }
.degree-audit .is-pending { color:#314b68; }
.degree-audit .da-notice { display:flex; align-items:flex-start; gap:.6rem; margin:.7rem .85rem; padding:.65rem .75rem; border-radius:7px; background:#eaf2fc; color:#193a60; font-size:.88rem; }
.degree-audit .da-empty { padding:.8rem .9rem; color:var(--da-muted); }
.degree-audit .visually-hidden { position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); white-space:nowrap; border:0; }
@media(max-width:900px) { .degree-audit .da-summary-identity { grid-template-columns:repeat(2,minmax(0,1fr)); row-gap:.8rem; } .degree-audit .da-identity-item:nth-child(2) { border-right:0; } .degree-audit .da-metrics { grid-template-columns:repeat(3,minmax(0,1fr)); } }
@media(max-width:560px) { .degree-audit .da-requirement-head { flex-wrap:wrap; } .degree-audit .da-summary-head { align-items:flex-start; } .degree-audit .da-summary-identity { grid-template-columns:1fr; gap:.65rem; } .degree-audit .da-identity-item,.degree-audit .da-identity-item:first-child { padding:0 0 .6rem; border-right:0; border-bottom:1px solid var(--da-line); } .degree-audit .da-identity-item:last-child { padding-bottom:0; border-bottom:0; } .degree-audit .da-metrics { grid-template-columns:repeat(2,minmax(0,1fr)); gap:.5rem; padding:.2rem .65rem .75rem; } .degree-audit .da-metric { min-height:66px; gap:.45rem; padding:.55rem; } .degree-audit .da-metric-mark { width:30px; height:30px; flex-basis:30px; } .degree-audit .da-metric strong { font-size:1rem; } .degree-audit .da-requirement-head { align-items:flex-start; } }
</style>


<style>
.degree-audit .simple-identity {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 20px 24px;
    padding: 18px 20px;
}

.degree-audit .simple-identity .da-identity-item {
    padding: 0;
    border: none;
    min-width: 0;
}

.degree-audit .simple-metrics {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
    padding: 0 20px 18px;
}

.degree-audit .simple-metrics .da-metric {
    min-height: 76px;
    padding: 14px 16px;
    border-radius: 8px;
    background: #edf4fc;
}

.degree-audit .simple-metrics .da-label {
    font-size: 13px;
    margin-bottom: 6px;
}

.degree-audit .simple-metrics strong {
    font-size: 24px;
    line-height: 1.2;
    font-weight: 750;
}

@media (max-width: 800px) {
    .degree-audit .simple-identity {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .degree-audit .simple-metrics {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 480px) {
    .degree-audit .simple-identity {
        grid-template-columns: 1fr;
    }
}
</style>

<style>
/* ASHFORD_COMPACT_AUDIT_SECTIONS */

.degree-audit .da-requirement > h3.da-empty {
    background: #e3edf9;
    color: #111 !important;
    margin: 0 !important;
    padding: 10px 14px 4px !important;
    font-size: 15px;
    font-weight: 700;
    line-height: 1.4;
}

.degree-audit .da-requirement > p.da-empty {
    background: #e3edf9;
    color: #111 !important;
    margin: 0 !important;
    padding: 8px 14px !important;
    font-size: 13px;
    line-height: 1.5;
}

.degree-audit .da-requirement > h3.da-empty + p.da-empty {
    padding-top: 0 !important;
    padding-bottom: 10px !important;
}

.degree-audit .da-requirement {
    margin: 12px 0;
}

.degree-audit .da-table-wrap {
    margin: 0 !important;
}

.degree-audit th,
.degree-audit td {
    padding: 8px 12px;
}
</style>

<div class="degree-audit">
	<p class="da-intro">Track your program requirements and completed coursework.</p>

	<?php if (!$studentAuditProfile): ?>
		<section class="da-summary"><div class="da-summary-head"><h2>Academic Summary</h2></div><p class="da-empty">Student record unavailable. Please contact the Registrar’s Office.</p></section>
	<?php else: ?>
		<section class="da-summary" aria-labelledby="academic-summary-title">
			<div class="da-summary-head">
				<h2 id="academic-summary-title">Academic Summary</h2>
				<form class="da-picker" method="get" action="degree-audit.php">
                    <?php foreach (($studentAuditPickerContext ?? []) as $name => $value): ?>
                        <input type="hidden" name="<?= e($name) ?>" value="<?= (int)$value ?>">
                    <?php endforeach; ?>
					<label for="audit-semester">Select audit semester</label>
					<select id="audit-semester" name="semester" onchange="this.form.submit()">
						<?php foreach ($studentAuditSemesters as $term): ?><option value="<?= (int)$term['semester_ID'] ?>" <?= (int)$studentAuditSemesterID === (int)$term['semester_ID'] ? 'selected' : '' ?>><?= e($term['semester_Name']) ?></option><?php endforeach; ?>
					</select>
					<noscript><button type="submit" class="btn">View</button></noscript>
				</form>
			</div>

<div class="da-summary-identity simple-identity">

    <div class="da-identity-item">
        <span class="da-label">Student</span>
        <strong class="da-value"><?= e($studentAuditFullName) ?></strong>
        <span class="da-subvalue">ID: <?= e($studentID) ?></span>
    </div>

    <div class="da-identity-item">
        <span class="da-label">Program</span>
        <strong class="da-value"><?= e(
            ($studentAuditProfile['student_Type'] ?? '') === 'Graduate'
            ? $studentAuditDegreeProgram
            : ($studentAuditProfile['major_Name'] ?? 'Not recorded')
        ) ?></strong>

        <?php if ($studentAuditDeclaredMajors): ?>
            <span class="da-subvalue">
                Additional Major: <?= e(implode(', ', $studentAuditDeclaredMajors)) ?>
            </span>
        <?php endif; ?>

        <?php if ($studentAuditDeclaredMinors): ?>
            <span class="da-subvalue">
                Minor: <?= e(implode(', ', $studentAuditDeclaredMinors)) ?>
            </span>
        <?php endif; ?>
    </div>

    <div class="da-identity-item">
        <span class="da-label">Academic Advisor</span>
        <?php
        $advisorID = (int) ($studentAuditAdvisor['advisor_ID'] ?? 0);
        $advisorEmail = trim((string) ($studentAuditAdvisor['advisor_Email'] ?? ''));
        $advisorHref = '';
        if (($_SESSION['user_type'] ?? '') === 'Faculty' && $advisorID > 0) {
            $advisorHref = url('faculty/directory.php?faculty_id=' . $advisorID);
        } elseif (filter_var($advisorEmail, FILTER_VALIDATE_EMAIL)
            && str_ends_with(strtolower($advisorEmail), '@ashford.edu')) {
            $advisorHref = 'mailto:' . $advisorEmail;
        }
        ?>
        <strong class="da-value">
            <?php if ($advisorHref !== ''): ?>
                <a href="<?= e($advisorHref) ?>"><?= e($studentAuditAdvisorName) ?></a>
            <?php else: ?>
                <?= e($studentAuditAdvisorName) ?>
            <?php endif; ?>
        </strong>
    </div>

    <div class="da-identity-item">
        <span class="da-label">Classification</span>
        <strong class="da-value"><?= e($studentAuditAcademicProgress['classification']) ?></strong>
    </div>

    <div class="da-identity-item">
        <span class="da-label">Enrollment Status</span>
        <strong class="da-value"><?= e($studentAuditSemesterStatus['status'] ?? 'Unavailable') ?></strong>
    </div>

    <div class="da-identity-item">
        <span class="da-label">Academic Standing</span>
        <strong class="da-value <?= $studentAuditAcademicStanding === 'Academic Probation' ? 'is-failed' : '' ?>">
            <?= e(
                $studentAuditGpa === null ||
                !empty($studentAuditGpaIsInitial)
                ? 'Good Standing'
                : (
                    trim((string) $studentAuditAcademicStanding)
                    ?: 'Not Yet Evaluated'
                )
            ) ?>
        </strong>
    </div>

</div>

<div class="da-metrics simple-metrics">

    <div class="da-metric">
        <div>
            <span class="da-label">Required Credits</span>
            <strong><?= e($studentAuditDegreeCreditTarget ?? '—') ?></strong>
        </div>
    </div>
    <div class="da-metric">
        <div>
            <span class="da-label">Applied to Degree Requirements</span>
            <strong><?= e($studentAuditAppliedCredits) ?></strong>
        </div>
    </div>

    <div class="da-metric">
        <div>
            <span class="da-label">Registered Credits</span>
            <strong><?= e($studentAuditSemesterStatus['registered_credits'] ?? 0) ?></strong>
        </div>
    </div>

    <div class="da-metric">
        <div>
            <span class="da-label">Credits Remaining to Reach Minimum</span>
            <strong><?= e($studentAuditDegreeCreditsRemaining ?? '—') ?></strong>
        </div>
    </div>

    <div class="da-metric">
        <div>
            <?php $hasGradedAshfordCredits = (int) ($studentAuditGpaSummary['graded_credits'] ?? 0) > 0; ?>
            <span class="da-label"><?= $hasGradedAshfordCredits ? 'Cumulative GPA' : 'Initial GPA' ?></span>
            <strong><?= $hasGradedAshfordCredits ? e(number_format($studentAuditGpa, 2)) : '4.00' ?></strong>
            <?php if (!$hasGradedAshfordCredits): ?>
                <small class="da-subvalue">Starting display · No graded Ashford coursework yet</small>
            <?php endif; ?>
        </div>
    </div>

</div>

</section>

		<section class="da-requirement" aria-labelledby="semester-course-status-title">
			<div class="da-requirement-head"><h2 id="semester-course-status-title"><?= e($studentAuditSemesterName ?: 'Selected Semester') ?> — Course Status</h2><span class="da-count"><?= count($studentAuditCurrentCourseStatuses) ?> Courses</span></div>
			<?php if ($studentAuditCurrentCourseStatuses === []): ?>
				<p class="da-empty">No courses registered for <?= e($studentAuditSemesterName ?: 'this semester') ?>.</p>
			<?php else: ?>
				<div class="da-table-wrap" role="region" aria-label="<?= e($studentAuditSemesterName) ?> course statuses" tabindex="0">
					<table data-as-ui-ready="true" data-ashford-enhanced="true">
						<thead><tr><th scope="col">Course</th><th scope="col">Title</th><th scope="col">Credits</th><th scope="col">Official Overall</th><th scope="col">Status</th></tr></thead>
						<tbody>
						<?php foreach ($studentAuditCurrentCourseStatuses as $course): ?>
							<?php $gradeDisplay = trim((string) ($course['Grade'] ?? '')); ?>
							<tr>
								<td class="da-code"><?= e($course['course_ID']) ?>
                                    <?php if (isset($studentAuditMathCatalogIDs[$course['course_ID']])): ?>
                                        <br><small>Current catalog: <?= e($studentAuditMathCatalogIDs[$course['course_ID']]) ?></small>
                                    <?php endif; ?>
                                </td>
								<td><?= e($course['course_Name']) ?></td>
								<td class="da-number"><?= e($course['course_Credits']) ?></td>
								<td><?= e($gradeDisplay !== '' ? $gradeDisplay : 'Not published') ?></td>
								<td><span class="da-status <?= e($statusClass((string) $course['status'])) ?>"><?= e($course['status']) ?></span></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>

			<?php endif; ?>
		</section>

		<?php if (($studentAuditProfile['student_Type'] ?? '') === 'Undergraduate'): ?><section class="da-requirement" aria-labelledby="major-requirements-title">
			<div class="da-requirement-head"><h2 id="major-requirements-title">Major Requirements<?= $majorAudits ? ' — ' . e(implode(', ', array_column($majorAudits, 'name'))) : '' ?></h2><?php if ($majorAudits): ?><span class="da-count"><?= array_sum(array_column($majorAudits, 'completed')) ?> / <?= array_sum(array_column($majorAudits, 'total')) ?> Complete</span><?php endif; ?></div>
			<?php if ($studentAuditGraduateMessage !== null): ?><p class="da-empty"><?= e($studentAuditGraduateMessage) ?></p><?php elseif (!$majorAudits && ($studentAuditProfile['student_Type'] ?? '') === 'Graduate'): ?><p class="da-empty">Graduate program courses are listed in the department-specific section below; overall degree credits are tracked separately.</p><?php elseif (!$majorAudits): ?><p class="da-empty">No primary or declared major is recorded.</p><?php else: foreach ($majorAudits as $audit): ?>
				<?php if ($audit['total'] === 0): ?><p class="da-empty"><?= e($audit['name']) ?>: Requirements Not Published.</p><?php else: ?><h3 class="da-empty"><?= e($audit['name']) ?><?= $audit['primary'] ? ' (Primary Major)' : '' ?></h3><p class="da-empty"><?= e($audit['completed_credits']) ?> completed credits · <?= e($audit['in_progress_credits']) ?> in progress · <?= e($audit['outstanding_credits']) ?> outstanding</p><?php $renderRequirementTable($audit, $audit['name'] . ' major requirements'); ?><?php endif; ?>
			<?php endforeach; endif; ?>
		</section>

		<?php endif; ?>
		<?php if (($studentAuditProfile['student_Type'] ?? '') === 'Graduate'): ?><section class="da-requirement" aria-labelledby="graduate-program-options-title">
			<div class="da-requirement-head"><h2 id="graduate-program-options-title">Graduate Program Requirements &amp; Options</h2><span class="da-count"><?= count($studentAuditGraduateProgramCourses) ?> Mapped</span></div>
			<?php if ($studentAuditGraduateProgramCourses === []): ?><p class="da-empty">No graduate course options are mapped for this program and department.</p><?php else: ?><p class="da-empty"><?= e($studentAuditGraduateMessage ?? 'Courses are grouped by their stored program roles.') ?> Explicit required courses completed: <?= (int)$studentAuditGraduateRequiredCompleted ?> / <?= (int)$studentAuditGraduateRequiredCount ?>. Foundation and advanced mappings are shown separately from explicitly required courses.</p><div class="da-table-wrap" role="region" aria-label="Graduate program course options" tabindex="0"><table data-as-ui-ready="true" data-ashford-enhanced="true"><caption class="visually-hidden">Graduate program course options and academic history</caption><thead><tr><th scope="col">Course</th><th scope="col">Title</th><th scope="col">Role</th><th scope="col">Status</th></tr></thead><tbody><?php foreach ($studentAuditGraduateProgramCourses as $option): ?><tr><td class="da-code"><?= e($option['course_ID']) ?></td><td><?= e($option['course_Name']) ?> · <?= e($option['course_Credits']) ?> credits</td><td><?= e(ucwords(strtolower(str_replace('_',' ',$option['program_course_role'])))) ?></td><td><span class="da-status <?= e($statusClass((string) $option['status'])) ?>"><?= e($option['status']) ?><?= $option['grade'] ? ' (' . e($option['grade']) . ')' : '' ?></span></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
		</section><?php endif; ?>

		<?php if (($studentAuditProfile['student_Type'] ?? '') === 'Undergraduate' && $studentAuditDeclaredMinors): ?><section class="da-requirement" aria-labelledby="minor-requirements-title">
			<div class="da-requirement-head"><h2 id="minor-requirements-title">Minor Requirements<?= $minorAudits ? ' — ' . e(implode(', ', array_column($minorAudits, 'name'))) : '' ?></h2><?php if ($minorAudits): ?><span class="da-count"><?= array_sum(array_column($minorAudits, 'completed')) ?> / <?= array_sum(array_column($minorAudits, 'total')) ?> Complete</span><?php endif; ?></div>
			<?php if (!$studentAuditDeclaredMinors): ?><p class="da-empty">No minor declared.</p><?php else: foreach ($minorAudits as $audit): ?>
				<?php if ($audit['total'] === 0): ?><p class="da-empty"><?= e($audit['name']) ?>: Requirements Not Published.</p><?php else: ?><h3 class="da-empty"><?= e($audit['name']) ?> minor requirements</h3><p class="da-empty"><?= e($audit['completed_credits']) ?> completed credits · <?= e($audit['in_progress_credits']) ?> in progress · <?= e($audit['outstanding_credits']) ?> outstanding</p><?php $renderRequirementTable($audit, $audit['name'] . ' minor requirements'); ?><?php endif; ?>
			<?php endforeach; endif; ?>
		</section>

        <?php foreach ($studentAuditMinorElectiveGroups as $group): ?>
        <section class="da-requirement"><div class="da-requirement-head"><h2><?= e($group['name']) ?> — Minor Elective Requirement</h2><span class="da-count"><?= $group['met'] ? 'Completed' : 'Outstanding' ?></span></div>
        <p class="da-empty">Required: <?= (int)$group['minimum_courses'] ?> courses and <?= (int)$group['minimum_credits'] ?> credits (minimum <?= e($group['min_grade']) ?>). Earned: <?= (int)$group['completed_credits'] ?> credits; in progress: <?= (int)$group['in_progress_credits'] ?> credits.</p>
        <div class="da-table-wrap"><table data-as-ui-ready="true" data-ashford-enhanced="true"><thead><tr><th>Course</th><th>Title</th><th>Credits</th><th>Status</th></tr></thead><tbody><?php foreach ($group['rows'] as $row): ?><tr><td><?= e($row['course_ID']) ?></td><td><?= e($row['course_Name']) ?></td><td><?= e($row['course_Credits']) ?></td><td><?= e($row['status']) ?><?= $row['grade'] ? ' (' . e($row['grade']) . ')' : '' ?></td></tr><?php endforeach; ?></tbody></table></div></section>
        <?php endforeach; endif; ?>
        <?php if (($studentAuditProfile['student_Type'] ?? '') === 'Undergraduate'): ?>
		<section class="da-requirement" aria-labelledby="general-education-title">
			<div class="da-requirement-head"><h2 id="general-education-title">General Education Requirements</h2></div>
			<?php if ($studentAuditGeneralEducationAreas === []): ?>
				<p class="da-empty">No General Education areas are mapped for this degree.</p>
			<?php else: ?>
				<p class="da-ge-intro">Remaining requirements assume you pass the courses shown as in progress.</p>
				<div class="da-table-wrap" role="region" aria-label="General Education progress" tabindex="0">
					<table data-as-ui-ready="true" data-ashford-enhanced="true">
						<thead><tr>
							<th scope="col">Area</th>
							<th scope="col">Completed</th>
							<th scope="col">In progress</th>
							<th scope="col">Still needed</th>
							<th scope="col">Courses</th>
						</tr></thead>
						<tbody>
						<?php foreach ($studentAuditGeneralEducationAreas as $area): ?>
							<tr>
								<td>
									<strong><?= e($area['name']) ?></strong>
									<small class="da-ge-minimum"><?= (int)$area['minimum_courses'] ?> courses · <?= (int)$area['minimum_credits'] ?> credits required</small>
								</td>
								<td><?= (int)$area['completed_credits'] ?> credits</td>
								<td><?= (int)$area['in_progress_credits'] ?> credits</td>
								<td>
									<?php if ($area['status'] === 'Completed'): ?>
										<span class="da-status is-complete">Complete</span>
									<?php elseif ($area['status'] === 'In Progress'): ?>
										<span class="da-status is-progress">Covered by current courses</span>
									<?php else: ?>
										<?= (int)$area['outstanding_credits'] ?> credits
										<?php if ((int)$area['remaining_courses'] > 0): ?>
											<small class="da-ge-minimum"><?= (int)$area['remaining_courses'] ?> <?= (int)$area['remaining_courses'] === 1 ? 'course' : 'courses' ?></small>
										<?php endif; ?>
									<?php endif; ?>
								</td>
								<td>
									<details class="da-ge-courses">
										<summary>View courses</summary>
										<?php foreach (['completed_courses' => 'Completed', 'in_progress_courses' => 'In progress', 'options' => 'Approved options'] as $key => $label): ?>
											<?php if ($area[$key]): ?>
												<p><strong><?= e($label) ?></strong></p>
												<ul>
													<?php foreach ($area[$key] as $course): ?>
														<li><?= e($course['course_ID']) ?> · <?= e($course['course_Name']) ?></li>
													<?php endforeach; ?>
												</ul>
											<?php endif; ?>
										<?php endforeach; ?>
									</details>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</section>

        <section class="da-requirement" aria-labelledby="electives-title">
            <div class="da-requirement-head"><h2 id="electives-title">Elective Requirements</h2><span class="da-count"><?= (int)$studentAuditEligibleElectiveCourseCount ?> Options</span></div>
            <p class="da-empty"><?= (int)$studentAuditCompletedElectiveCredits ?> earned elective credits · <?= (int)$studentAuditInProgressElectiveCredits ?> in progress.</p>
            <div class="da-table-wrap"><table data-as-ui-ready="true" data-ashford-enhanced="true"><thead><tr><th>Course</th><th>Title</th><th>Credits</th><th>Status</th></tr></thead><tbody>
            <?php foreach ($studentAuditElectiveRows as $row): if ($row['status']==='Approved option') continue; ?><tr><td class="da-code"><?= e($row['course_ID']) ?></td><td><?= e($row['course_Name']) ?></td><td><?= e($row['course_Credits']) ?></td><td><span class="da-status <?= e($statusClass($row['status'])) ?>"><?= e($row['status']) ?><?= $row['grade'] ? ' (' . e($row['grade']) . ')' : '' ?></span></td></tr><?php endforeach; ?>
            </tbody></table></div>
            <details class="da-empty"><summary>View other approved elective options</summary><ul><?php foreach ($studentAuditElectiveRows as $row): if ($row['status']!=='Approved option') continue; ?><li><?= e($row['course_ID']) ?> — <?= e($row['course_Name']) ?> (<?= e($row['course_Credits']) ?> credits)</li><?php endforeach; ?></ul></details>
        </section><?php endif; ?>

		<section class="da-requirement" aria-labelledby="overall-degree-title">
			<div class="da-requirement-head"><h2 id="overall-degree-title">Overall Degree Credits</h2><span class="da-count"><?= e($studentAuditDegreeCreditTarget ?? '—') ?> Required</span></div>
			<?php if ($studentAuditDegreeCreditTarget === null): ?><p class="da-empty">The required credit threshold is unavailable for this degree type.</p><?php else: ?><p class="da-empty">
                <?= e($studentAuditAppliedCredits) ?> credits applied to the current degree plan.
                <?= e($studentAuditDegreeCreditsRemaining) ?> more applicable credits are needed to reach the degree credit minimum.
                Check the requirement sections above for the specific courses and categories still outstanding.
            </p><?php endif; ?>
            <details class="da-empty">
                <summary>View credit breakdown</summary>
                <p><?= e($studentAuditAppliedCredits) ?> earned credits applied to configured requirements.
                    <?= e(array_sum($studentAuditUnappliedEarnedCourses)) ?> earned credits haven’t been applied.</p>
                <?php if ($studentAuditUnappliedEarnedCourses): ?>
                    <div class="da-table-wrap">
                        <table>
                            <caption>Earned courses without an applied requirement</caption>
                            <thead><tr><th scope="col">Course</th><th scope="col">Credits</th><th scope="col">Reason</th></tr></thead>
                            <tbody>
                            <?php foreach ($studentAuditUnappliedEarnedCourses as $id => $credits): ?>
                                <tr>
                                    <td><?= e($id) ?> <?= e($studentAuditEarnedCourseNames[$id] ?? '') ?></td>
                                    <td><?= e($credits) ?></td>
                                    <td><?= e(implode(' · ', array_unique($studentAuditCreditReasons[$id] ?? ['No matching requirement applied in this audit']))) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </details>
		</section>

		<?php if (!empty($studentAuditCurrentCourseEquivalencies)): ?>
			<section class="da-requirement" aria-labelledby="course-equivalencies-title">
				<div class="da-course-notes">
					<h3 id="course-equivalencies-title">Course Equivalencies</h3>
					<ul>
						<?php foreach ($studentAuditCurrentCourseEquivalencies as $code => $equivalentCode): ?>
							<li><strong><?= e($code) ?></strong> can satisfy the same degree requirement as <strong><?= e($equivalentCode) ?></strong>. Credit counts once.</li>
						<?php endforeach; ?>
					</ul>
				</div>
			</section>
		<?php endif; ?>
	<?php endif; ?>
</div>
