<?php

declare(strict_types=1);

require_once '../config/database.php';
require_once '../includes/layout.php';
require_once '../includes/functions.php';
require_once '../includes/helpers.php';
require_once '../includes/functions/faculty_teaching_load.php';

require_role(['Faculty']);

$facultyID = (int) $_SESSION['user_id'];
$faculty = one(
	$pdo,
	"SELECT f.faculty_ID, u.first_Name, u.middle_Name, u.last_Name
	 FROM Faculty f
	 JOIN User u ON u.user_ID = f.faculty_ID
	 WHERE f.faculty_ID = ? AND u.user_Type = 'Faculty'",
	[$facultyID]
);


page_start('Faculty Overview', 'Faculty', 'dashboard.php');
?>
<style>
.faculty-overview {
	--fo-navy: #102b4e;
	--fo-ink: #172b45;
	--fo-muted: #52657c;
	--fo-border: #d5dfeb;
	--fo-wash: #f5f8fc;
	--fo-section-gap: clamp(14px, 1.5vw, 20px);
	width: 100%;
	max-width: 1380px;
	margin: 0 auto;
	padding: 0 0 12px;
	display: flex;
	flex-direction: column;
	gap: var(--fo-section-gap);
	color: var(--fo-ink);
}
.faculty-overview *,
.faculty-overview *::before,
.faculty-overview *::after { box-sizing: border-box; }
.faculty-overview h2,
.faculty-overview p { margin-top: 0; }
.content > h1 {
	margin: 0 0 18px;
	color: #102b4e;
	font-size: clamp(1.65rem, 2.7vw, 2.15rem);
	line-height: 1.2;
	letter-spacing: -.025em;
}
.faculty-overview .fo-card {
	min-width: 0;
	border: 1px solid var(--fo-border);
	border-radius: 10px;
	background: #fff;
}
.faculty-overview .fo-information {
	display: grid;
	grid-template-columns: minmax(220px, .85fr) minmax(0, 1.6fr);
	gap: clamp(18px, 2vw, 28px);
	align-items: center;
	padding: clamp(18px, 2vw, 24px);
}
.faculty-overview .fo-identity {
	min-width: 0;
	padding-right: 20px;
	border-right: 1px solid var(--fo-border);
}
.faculty-overview .fo-identity h2 {
	margin: 0 0 8px;
	color: var(--fo-navy);
	font-size: clamp(1.25rem, 2vw, 1.75rem);
	line-height: 1.25;
	font-weight: 700;
	overflow-wrap: anywhere;
}
.faculty-overview .fo-identity p { margin: 0; color: var(--fo-muted); }
.faculty-overview .fo-details {
	display: grid;
	grid-template-columns: repeat(2, minmax(0, 1fr));
	gap: 14px clamp(16px, 2vw, 24px);
	margin: 0;
}
.faculty-overview .fo-detail { min-width: 0; }
.faculty-overview .fo-detail dt {
	margin-bottom: 3px;
	color: var(--fo-muted);
	font-size: .82rem;
	font-weight: 600;
}
.faculty-overview .fo-detail dd {
	margin: 0;
	color: var(--fo-ink);
	font-weight: 650;
	line-height: 1.4;
	overflow-wrap: anywhere;
}
.faculty-overview .fo-departments {
	display: flex;
	flex-wrap: wrap;
	align-items: flex-start;
	gap: 6px 8px;
	max-width: 100%;
}
.faculty-overview .fo-department {
	display: inline-block;
	max-width: 100%;
	padding: 4px 9px;
	border: 1px solid #d8e2ef;
	border-radius: 5px;
	background: var(--fo-wash);
	font-size: .9rem;
	font-weight: 600;
	line-height: 1.3;
	white-space: normal;
	overflow-wrap: anywhere;
}
.faculty-overview .fo-semester-form {
	display: flex;
	align-items: center;
	justify-content: flex-end;
	gap: 9px;
	margin: 0;
}
.faculty-overview .fo-semester-form label {
	color: var(--fo-ink);
	font-size: .88rem;
	font-weight: 700;
}
.faculty-overview .fo-semester-form select {
	min-width: 200px;
	min-height: 40px;
	padding: 7px 32px 7px 10px;
	border: 1px solid #b8c8db;
	border-radius: 7px;
	background: #fff;
	color: var(--fo-ink);
	font: inherit;
}
.faculty-overview .fo-semester-form select:focus-visible {
	outline: 3px solid #73a7e0;
	outline-offset: 2px;
}
.faculty-overview .fo-semester-form a,
.faculty-overview .fo-historical-summary {
	min-height: 40px;
	display: inline-flex;
	align-items: center;
	padding: 7px 12px;
	border: 1px solid #b8c8db;
	border-radius: 7px;
	background: #fff;
	color: #173b66;
	font: inherit;
	font-size: .88rem;
	font-weight: 700;
	text-decoration: none;
}
.faculty-overview .fo-semester-form a[aria-current="page"] {
	border-color: #173b66;
	background: #173b66;
	color: #fff;
}
.faculty-overview .fo-semester-form a:focus-visible,
.faculty-overview .fo-historical-summary:focus-visible {
	outline: 3px solid #73a7e0;
	outline-offset: 2px;
}
.faculty-overview .fo-historical-menu { position: relative; }
.faculty-overview .fo-historical-menu[open] { z-index: 4; }
.faculty-overview .fo-historical-options {
	position: absolute;
	right: 0;
	top: calc(100% + 5px);
	min-width: 210px;
	max-height: 260px;
	overflow: auto;
	padding: 5px;
	border: 1px solid var(--fo-border);
	border-radius: 8px;
	background: #fff;
	box-shadow: 0 5px 18px rgba(18,39,70,.12);
}
.faculty-overview .fo-historical-options a {
	display: block;
	min-height: 38px;
	padding: 9px 10px;
	border: 0;
	background: transparent;
	color: var(--fo-ink);
}
.faculty-overview .fo-historical-options a:hover,
.faculty-overview .fo-historical-options a[aria-current="page"] {
	background: var(--fo-wash);
	color: var(--fo-navy);
}
.faculty-overview .fo-section-status {
	display: inline-block;
	padding: 3px 6px;
	border-radius: 999px;
	background: #edf2f8;
	color: #324c6b;
	font-size: .72rem;
	font-weight: 700;
	line-height: 1.15;
	white-space: normal;
	text-align: center;
	max-width: 100%;
}
.faculty-overview .fo-section-status.is-qualified { background: #e4f4e9; color: #195a35; }
.faculty-overview .fo-section-status.is-underfilled { background: #fff4dc; color: #75520a; }
.faculty-overview .fo-section-status.is-over-capacity { background: #fde8e7; color: #8b241d; }
.faculty-overview .fo-status {
	display: inline-block;
	padding: 4px 9px;
	border-radius: 5px;
	background: #e8f2fb;
	color: #17446e;
	font-size: .9rem;
	font-weight: 700;
}
.faculty-overview .fo-summary {
	display: grid;
	grid-template-columns: repeat(3, minmax(0, 1fr));
	align-items: stretch;
	gap: var(--fo-section-gap);
}
.faculty-overview .fo-metric {
	min-height: 112px;
	align-self: stretch;
	display: flex;
	flex-direction: column;
	align-items: flex-start;
	gap: 12px;
	padding: 17px 19px;
	border-top: 3px solid var(--fo-navy);
}
.faculty-overview .fo-metric h2 {
	margin: 0;
	color: var(--fo-muted);
	font-size: .9rem;
	font-weight: 650;
	line-height: 1.35;
}
.faculty-overview .fo-metric p {
	margin: 0;
	margin-top: auto;
	color: var(--fo-navy);
	font-size: 1.8rem;
	font-weight: 750;
	font-variant-numeric: tabular-nums;
	line-height: 1;
}
.faculty-overview .fo-schedule { overflow: hidden; }
.faculty-overview .fo-schedule-heading {
	padding: 14px clamp(16px, 1.7vw, 22px);
	background: var(--fo-navy);
	color: #fff;
}
.faculty-overview .fo-schedule-heading h2 {
	margin: 0;
	color: #fff;
	font-size: 1.12rem;
	line-height: 1.35;
	font-weight: 700;
}
.faculty-overview .fo-table-scroll {
	width: 100%;
	overflow-x: auto;
	overscroll-behavior-inline: contain;
	padding: 0 clamp(10px, 1.1vw, 15px) 14px;
}
.faculty-overview .fo-table-scroll .as-ui-toolbar {
	width: 100%;
	min-width: 0;
	margin: 0;
	padding: 10px 0;
	gap: 8px;
	flex-wrap: nowrap;
	border: 0;
	border-bottom: 1px solid var(--fo-border);
	border-radius: 0;
	background: #fff;
}
.faculty-overview .fo-table-scroll .as-ui-toolbar input {
	flex: 1 1 auto;
	width: 1%;
	min-width: 180px;
	min-height: 38px;
	padding: 8px 11px;
}
.faculty-overview .fo-table-scroll .as-ui-toolbar select {
	flex: 0 0 auto;
	min-width: 108px;
	min-height: 38px;
}
.faculty-overview .fo-table-scroll .as-ui-toolbar button {
	min-height: 38px;
	padding: 7px 10px;
	white-space: nowrap;
}
.faculty-overview .fo-table-scroll .as-ui-count { margin-left: 4px; white-space:nowrap; }
.faculty-overview table {
	width: 100%;
	min-width: 1188px;
	table-layout: fixed;
	border-collapse: collapse;
	font-size: .81rem;
}
.faculty-overview table th:nth-child(1),.faculty-overview table td:nth-child(1) { width:104px; }
.faculty-overview table th:nth-child(2),.faculty-overview table td:nth-child(2) { width:80px; }
.faculty-overview table th:nth-child(3),.faculty-overview table td:nth-child(3) { width:66px; }
.faculty-overview table th:nth-child(4),.faculty-overview table td:nth-child(4) { width:250px; }
.faculty-overview table th:nth-child(5),.faculty-overview table td:nth-child(5) { width:88px; }
.faculty-overview table th:nth-child(6),.faculty-overview table td:nth-child(6) { width:150px; }
.faculty-overview table th:nth-child(7),.faculty-overview table td:nth-child(7) { width:156px; }
.faculty-overview table th:nth-child(8),.faculty-overview table td:nth-child(8) { width:96px; }
.faculty-overview table th:nth-child(9),.faculty-overview table td:nth-child(9) { width:104px; }
.faculty-overview table th:nth-child(10),.faculty-overview table td:nth-child(10) { width:175px; }
.faculty-overview caption.sr-only {
	position: absolute;
	width: 1px;
	height: 1px;
	padding: 0;
	margin: -1px;
	overflow: hidden;
	clip: rect(0, 0, 0, 0);
	white-space: nowrap;
	border: 0;
}
.content .faculty-overview table th,
.content .faculty-overview table td {
	padding: 7px 7px;
	border-bottom: 1px solid #e5ebf2;
	text-align: left;
	vertical-align: middle;
	line-height: 1.3;
}
body.faculty-portal-shell .content .faculty-overview table th {
	background: #edf3f9;
	color: #263d58;
	font-size: .82rem;
	font-weight: 700;
	white-space: normal;
	overflow-wrap: normal;
	word-break: normal;
}
.faculty-overview th:nth-child(1),.faculty-overview th:nth-child(3),.faculty-overview th:nth-child(5),.faculty-overview th:nth-child(8),.faculty-overview th:nth-child(9),
.faculty-overview td:nth-child(1),.faculty-overview td:nth-child(3),.faculty-overview td:nth-child(5),.faculty-overview td:nth-child(8),.faculty-overview td:nth-child(9) { text-align:center; }
.faculty-overview td:nth-child(4) { overflow-wrap:anywhere; }
.faculty-overview td:nth-child(6),.faculty-overview td:nth-child(7) { white-space:nowrap; }
.faculty-overview .as-copy-crn { display:inline-block; margin-left:5px; padding:3px 6px; border:1px solid #91a7c3; border-radius:6px; background:#fff; color:#102b4e; font-size:.74rem; line-height:1.2; vertical-align:middle; }
.faculty-overview tbody tr { height:44px; }
.faculty-overview tbody tr:last-child td { border-bottom: 0; }
.faculty-overview tbody tr:nth-child(even) { background: #fafbfd; }
.faculty-overview td.fo-number { font-variant-numeric: tabular-nums; white-space: nowrap; }
.faculty-overview .fo-empty,
.faculty-overview .fo-error {
	margin: 0;
	padding: 20px;
	color: var(--fo-muted);
	line-height: 1.5;
}
.faculty-overview .fo-error {
	border: 1px solid #e8c1bc;
	border-radius: 8px;
	background: #fff7f5;
	color: #762c25;
}
.faculty-overview .fo-table-scroll:focus-visible {
	outline: 3px solid #2463a0;
	outline-offset: -3px;
}
@media (max-width: 767px) {
	.faculty-overview { --fo-section-gap: 14px; }
	.faculty-overview .fo-semester-form { justify-content: flex-start; }
	.faculty-overview .fo-information { grid-template-columns: minmax(0, 1fr); gap: 15px; padding: 17px; }
	.faculty-overview .fo-identity { padding: 0 0 14px; border-right: 0; border-bottom: 1px solid var(--fo-border); }
	.faculty-overview .fo-details { gap: 12px 14px; }
	.faculty-overview .fo-summary { grid-template-columns: minmax(0, 1fr); gap: 10px; }
	.faculty-overview .fo-metric { min-height: 82px; padding: 13px 15px; gap: 8px; }
	.faculty-overview .fo-metric p { font-size: 1.55rem; }
	.faculty-overview .fo-table-scroll .as-ui-toolbar { flex-wrap:wrap; }
	.faculty-overview .fo-table-scroll .as-ui-toolbar input { flex:1 1 100%; width:100%; min-width:0; }
	.faculty-overview .fo-table-scroll .as-ui-toolbar button { flex:1 1 auto; }
	.faculty-overview .fo-table-scroll .as-ui-count { flex:1 0 100%; margin:0; }
	.faculty-overview table { min-width:1188px; }
}
@media (max-width: 420px) {
	.faculty-overview .fo-details { grid-template-columns: minmax(0, 1fr); }
	.faculty-overview .fo-schedule-heading { padding: 12px 14px; }
	.faculty-overview .fo-table-scroll { padding-right: 10px; padding-left: 10px; }
	.faculty-overview .fo-schedule-heading h2 { font-size: 1rem; }
	.faculty-overview .fo-table-scroll .as-ui-toolbar { align-items:stretch; }
	.faculty-overview .fo-table-scroll .as-ui-toolbar button { min-height:40px; }
}
@media (prefers-reduced-motion: reduce) {
	.faculty-overview *, .faculty-overview *::before, .faculty-overview *::after { scroll-behavior: auto !important; }
}

/* V3 compact faculty affiliations and roster navigation */
.faculty-overview .fo-departments {
    display: inline;
    line-height: 1.6;
    font-size: .92rem;
    font-weight: 600;
}

.faculty-overview .fo-details > .fo-detail:first-child {
    grid-column: 1 / -1;
}

.faculty-overview .fo-information {
    padding: 16px 20px;
}

.faculty-overview .fo-roster-link {
    color: #174d91;
    text-decoration: none;
    font-weight: 600;
}

.faculty-overview .fo-roster-link:hover,
.faculty-overview .fo-roster-link:focus-visible {
    text-decoration: underline;
}


/* V3 compact faculty overview */

.faculty-overview .fo-information {
    padding: 20px 24px;
    gap: 16px 24px;
}

.faculty-overview .fo-merged-summary {
    grid-column: 1 / -1;
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 0;
    border-top: 1px solid var(--fo-border);
    padding-top: 16px;
    margin: 0;
}

.faculty-overview .fo-merged-summary .fo-metric {
    background: transparent;
    border: 0;
    border-radius: 0;
    box-shadow: none;
    padding: 4px 20px;
    min-height: 0;
    height: auto;
}

.faculty-overview .fo-merged-summary .fo-metric:first-child {
    padding-left: 0;
}

.faculty-overview .fo-merged-summary .fo-metric
+ .fo-metric {
    border-left: 1px solid var(--fo-border);
}

.faculty-overview .fo-merged-summary .fo-metric h2 {
    font-size: .85rem;
    font-weight: 600;
    color: var(--fo-muted);
    margin: 0 0 5px;
}

.faculty-overview .fo-merged-summary .fo-metric p {
    font-size: 1.65rem;
    line-height: 1.2;
    font-weight: 700;
    color: var(--fo-navy);
    margin: 0;
}

.faculty-overview .fo-schedule table {
    width: 100%;
    min-width: 0 !important;
    table-layout: auto;
}

.faculty-overview .fo-schedule th,
.faculty-overview .fo-schedule td {
    padding: 10px 8px;
    font-size: .82rem;
    white-space: normal;
    overflow-wrap: normal;
}

.faculty-overview .fo-schedule th {
    letter-spacing: 0;
}

.faculty-overview .fo-crn-cell {
    white-space: nowrap;
}

@media (max-width: 700px) {
    .faculty-overview .fo-information {
        padding: 16px;
    }

    .faculty-overview .fo-merged-summary
    .fo-metric {
        padding: 4px 10px;
    }

    .faculty-overview .fo-merged-summary
    .fo-metric h2 {
        font-size: .75rem;
    }

    .faculty-overview .fo-table-scroll {
        overflow-x: auto;
    }

    .faculty-overview .fo-schedule table {
        min-width: 850px !important;
    }
}


.fo-request-overview{padding:16px 20px}
.fo-request-overview h2{margin:0 0 8px}
.fo-request-overview h3{margin:10px 0 4px;font-size:1rem}
.fo-request-overview summary{cursor:pointer;font-weight:600;color:var(--fo-navy)}
.fo-request-list{list-style:none;margin:0 0 8px;padding:0}
.fo-request-list li{padding:7px 0;border-bottom:1px solid var(--fo-border);overflow-wrap:anywhere}
.fo-request-list small{color:var(--fo-muted)}
.fo-request-list p{margin:4px 0 0;white-space:pre-line}
.fo-request-heading{display:flex;justify-content:space-between;align-items:baseline;gap:8px;flex-wrap:wrap}
.fo-request-status{padding:2px 8px;border-radius:10px;background:var(--fo-wash);color:var(--fo-navy);font-weight:600}
</style>

<section class="faculty-overview" aria-label="Faculty overview information">
	<?php if (!$faculty): ?>
		<div class="fo-error" role="alert">Faculty profile information is unavailable for this account. Contact an administrator for help.</div>
	<?php else: ?>
		<?php
		$loadError = false;
		$semester = null;
		$overviewSemesters = [];
		$semesterById = [];
		$semesterID = 0;
		$isHistoricalOverview = false;
		$overviewSemesterName = 'Fall 2026';
		$sections = [];
		$workload = [
			'assigned_sections' => 0,
			'teaching_credits' => 0,
			'employment_type' => 'Unassigned',
			'status' => 'Unknown',
		];
		$enrolledStudentCount = 0;
		$enrollmentCountByCRN = [];
		$meetingByTimeSlot = [];

		try {
			$overviewSemesters = semester_sort_order(
				$pdo,
				"semester_Name IN ('Fall 2026', 'Spring 2027')
				    OR EXISTS (SELECT 1 FROM Faculty_History fh
				               WHERE fh.faculty_ID = ? AND fh.semester_ID = Semester.semester_ID)",
				[$facultyID]
			);
			$fallbackSemesterID = 0;
			$currentSemesterID = 0;
			$today = date('Y-m-d');
			foreach ($overviewSemesters as $semesterOption) {
				$optionID = (int) $semesterOption['semester_ID'];
				$semesterById[$optionID] = $semesterOption;
                if (in_array($semesterOption['semester_Name'], ['Fall 2026', 'Spring 2027'], true)
                    && $semesterOption['semester_Start'] && $semesterOption['semester_End']
                    && $semesterOption['semester_Start'] <= $today && $today <= $semesterOption['semester_End']) {
                    $currentSemesterID = $optionID;
                }
				if ((string) $semesterOption['semester_Name'] === 'Fall 2026') $fallbackSemesterID = $optionID;
			}
			$requestedSemesterID = filter_var($_GET['semester'] ?? null, FILTER_VALIDATE_INT);
			$semesterID = $requestedSemesterID !== false && isset($semesterById[(int) $requestedSemesterID])
				? (int) $requestedSemesterID
				: ($currentSemesterID ?: $fallbackSemesterID ?: (int) ($overviewSemesters[0]['semester_ID'] ?? 0));
			$semester = $semesterById[$semesterID] ?? null;
			$overviewSemesterName = (string) ($semester['semester_Name'] ?? 'Semester unavailable');
			if ($semester) {
				$isHistoricalOverview = !in_array($overviewSemesterName, ['Fall 2026', 'Spring 2027'], true);
				$sections = $isHistoricalOverview
					? faculty_teaching_history_sections($pdo, $facultyID, $semesterID)
					: faculty_teaching_sections($pdo, $facultyID, $semesterID);
				$workload = faculty_teaching_workload_summary($sections);
				$studentCount = $isHistoricalOverview
					? one(
						$pdo,
						"SELECT COUNT(DISTINCT sh.student_ID) AS total
						 FROM Faculty_History fh
						 JOIN Student_History sh
						   ON sh.CRN = fh.CRN AND sh.course_ID = fh.course_ID
						  AND sh.semester_ID = fh.semester_ID
						 WHERE fh.faculty_ID = ? AND fh.semester_ID = ?",
						[$facultyID, $semesterID]
					)
					: one(
						$pdo,
						"SELECT COUNT(DISTINCT e.student_ID) AS total
						 FROM Course_Section cs
						 JOIN Enrollment e
						   ON e.CRN = cs.CRN AND e.semester_ID = cs.semester_ID
						 WHERE cs.faculty_ID = ? AND cs.semester_ID = ? AND cs.is_Cancelled = 0",
						[$facultyID, $semesterID]
					);
				$enrolledStudentCount = (int) ($studentCount['total'] ?? 0);

				if ($sections) {
					foreach ($sections as $section) {
						$enrollmentCountByCRN[(int) $section['CRN']] = (int) ($section['actual_enrollment'] ?? 0);
					}
					$slots = array_values(array_unique(array_filter(
						array_map(static fn(array $section): int => (int) ($section['time_Slot_ID'] ?? 0), $sections),
						static fn(int $slot): bool => $slot > 0
					)));

					$slotMarks = $slots ? implode(',', array_fill(0, count($slots), '?')) : '';
					$meetingRows = $slots ? all_rows(
						$pdo,
						" SELECT tsd.time_Slot_ID, d.day_ID, d.day_Of_Week,
						        p.start_Time, p.end_Time
						  FROM Time_Slot_Day tsd
						  JOIN Day d ON d.day_ID = tsd.day_ID
						  JOIN Time_Slot_Period tsp ON tsp.time_Slot_ID = tsd.time_Slot_ID
						  JOIN Period p ON p.period_ID = tsp.period_ID
						  WHERE tsd.time_Slot_ID IN ($slotMarks)
						  ORDER BY tsd.time_Slot_ID, d.day_ID, p.start_Time, p.end_Time",
						$slots
					) : [];

					$rowsBySlot = [];
					foreach ($meetingRows as $meetingRow) {
						$slotID = (int) $meetingRow['time_Slot_ID'];
						$rowsBySlot[$slotID][] = $meetingRow;
					}
					foreach ($slots as $slotID) {
						$slotRows = $rowsBySlot[$slotID] ?? [];
						$days = [];
						$periodsByRange = [];
						foreach ($slotRows as $meetingRow) {
							$days[(int) $meetingRow['day_ID']] = (string) $meetingRow['day_Of_Week'];
							$start = (string) $meetingRow['start_Time'];
							$end = (string) $meetingRow['end_Time'];
							$periodsByRange[$start . '|' . $end] = ['start' => $start, 'end' => $end];
						}
						ksort($days);
						$periods = array_values($periodsByRange);
						usort($periods, static fn(array $left, array $right): int => strcmp($left['start'], $right['start']));
						$intervals = [];
						foreach ($periods as $period) {
							$last = count($intervals) - 1;
							if ($last >= 0 && $intervals[$last]['end'] === $period['start']) {
								$intervals[$last]['end'] = $period['end'];
							} else {
								$intervals[] = $period;
							}
						}
						$meetingByTimeSlot[$slotID] = [
							'days' => $days ? implode(', ', array_values($days)) : 'To be announced',
							'times' => $intervals
								? implode('; ', array_map(static fn(array $interval): string => format_time_range($interval['start'], $interval['end']), $intervals))
								: 'To be announced',
						];
					}
				}
			}
		} catch (Throwable $error) {
			$loadError = true;
			error_log('Faculty Overview data could not be loaded.');
		}
		$facultyStatus = !$semester ? 'Unknown' : match ((int) $workload['assigned_sections']) {
            0 => 'Unassigned',
            1 => 'Part-Time',
            default => 'Full-Time',
        };
		$departmentCredits = [];
		$countedSections = [];
		foreach ($sections as $section) {
			$crn = (int) ($section['CRN'] ?? 0);
			if ($crn <= 0 || isset($countedSections[$crn]) || !empty($section['is_Cancelled'])) continue;
			$countedSections[$crn] = true;
			$name = trim((string) ($section['course_Department'] ?? '')) ?: 'Department unavailable';
			$departmentCredits[$name] = ($departmentCredits[$name] ?? 0) + (int) ($section['course_Credits'] ?? 0);
		}
		arsort($departmentCredits);
		$departmentLabels = [];
		$totalCredits = $workload['teaching_credits'];
		foreach ($departmentCredits as $name => $credits) {
			$departmentLabels[] = $totalCredits > 0
				? $name . ' (' . round(100 * $credits / $totalCredits, 1) . '%)'
				: $name;
		}

		$facultyName = trim(implode(' ', array_filter([
			(string) ($faculty['first_Name'] ?? ''),
			(string) ($faculty['middle_Name'] ?? ''),
			(string) ($faculty['last_Name'] ?? ''),
		], static fn(string $part): bool => $part !== '')));
		?>

		<?php if ($loadError): ?>
			<div class="fo-error" role="alert">Faculty Overview data could not be loaded. Refresh the page or contact support if the problem continues.</div>
		<?php else: ?>
			<?php if ($overviewSemesters): ?>
			<nav class="fo-semester-form" aria-label="Select faculty overview semester">
				<span class="fo-semester-label">Semester</span>
				<?php foreach ($overviewSemesters as $semesterOption): ?>
					<?php if (in_array($semesterOption['semester_Name'], ['Fall 2026', 'Spring 2027'], true)): ?>
						<a href="dashboard.php?semester=<?= (int) $semesterOption['semester_ID'] ?>" <?= (int) $semesterOption['semester_ID'] === $semesterID ? 'aria-current="page"' : '' ?>><?= e($semesterOption['semester_Name']) ?></a>
					<?php endif; ?>
				<?php endforeach; ?>
				<?php $historicalOptions = array_values(array_filter($overviewSemesters, static fn(array $option): bool => !in_array($option['semester_Name'], ['Fall 2026', 'Spring 2027'], true))); ?>
				<?php if ($historicalOptions): ?>
					<details class="fo-historical-menu">
						<summary class="fo-historical-summary"><?= e($isHistoricalOverview ? $overviewSemesterName : 'Historical Semesters') ?></summary>
						<div class="fo-historical-options">
							<?php foreach ($historicalOptions as $semesterOption): ?>
								<a href="dashboard.php?semester=<?= (int) $semesterOption['semester_ID'] ?>" <?= (int) $semesterOption['semester_ID'] === $semesterID ? 'aria-current="page"' : '' ?>><?= e($semesterOption['semester_Name']) ?></a>
							<?php endforeach; ?>
						</div>
					</details>
				<?php endif; ?>
			</nav>
			<?php endif; ?>
			<section class="fo-card fo-information" aria-labelledby="fo-information-title">
				<div class="fo-identity">
					<h2 id="fo-information-title"><?= e($facultyName !== '' ? $facultyName : 'Name not recorded') ?></h2>
					<p>Faculty ID: <strong><?= (int) $faculty['faculty_ID'] ?></strong></p>
				</div>
				<dl class="fo-details">
					<div class="fo-detail">
						<dt>Teaching departments</dt>
                        <dd>
                            <?= e($departmentLabels ? implode(' · ', $departmentLabels) : 'No teaching assignments this semester') ?>
                        </dd>
					</div>
					<div class="fo-detail">
						<dt>Teaching status for selected semester</dt>
						<dd><span class="fo-status"><?= e($facultyStatus) ?></span></dd>
					</div>
					<div class="fo-detail">
						<dt>Selected semester</dt>
						<dd><?= e($semester['semester_Name'] ?? 'Fall 2026 unavailable') ?></dd>
					</div>
				</dl>

<div class="fo-summary fo-merged-summary">
				<article class="fo-metric">
					<h2>Teaching Credits</h2>
					<p><?= $workload['teaching_credits'] === null ? 'Unknown' : (int) $workload['teaching_credits'] ?></p>
				</article>
				<article class="fo-metric">
					<h2>Active Sections</h2>
					<p><?= (int) $workload['assigned_sections'] ?></p>
				</article>
				<article class="fo-metric">
					<h2>Unique Enrolled Students</h2>
					<p><?= $semester ? $enrolledStudentCount : 0 ?></p>
				</article>
			</div>
</section>

			<?php require_once __DIR__ . '/../includes/demo_schedule_notice.php'; demo_schedule_notice((int) ($semesterID ?? 0)); ?>
			<?php
			$recentGradeRequests = all_rows($pdo, "
				SELECT r.request_ID, r.grade_component, r.CRN, r.status, r.review_notes,
				       r.reviewed_At, r.created_At, cs.course_ID, cs.semester_ID
				FROM Final_Grade_Correction_Request r
				LEFT JOIN Course_Section cs ON cs.CRN = r.CRN
				WHERE r.requested_By = ?
				ORDER BY COALESCE(r.reviewed_At, r.created_At) DESC, r.request_ID DESC
				LIMIT 5", [$facultyID]);
			$recentAdvisingRequests = all_rows($pdo, "
				SELECT a.requested_DateTime, a.status, a.advisor_Response,
				       CONCAT_WS(' ', u.first_Name, u.last_Name) AS student_name
				FROM Advising_Appointment a
				LEFT JOIN User u ON u.user_ID = a.student_ID
				WHERE a.faculty_ID = ?
				ORDER BY a.requested_DateTime DESC, a.appointment_ID DESC
				LIMIT 3", [$facultyID]);
			?>
			<section class="fo-card fo-request-overview" aria-labelledby="fo-requests-title">
				<h2 id="fo-requests-title">Request Updates</h2>
				<?php if (!$recentGradeRequests && !$recentAdvisingRequests): ?>
					<p>No grade requests or advising appointments yet.</p>
				<?php endif; ?>
				<?php if ($recentGradeRequests): ?>
					<h3>Grade change requests</h3>
					<ul class="fo-request-list">
						<?php foreach ($recentGradeRequests as $request): ?>
							<li>
								<div class="fo-request-heading">
									<strong><?= e($request['grade_component'] ?: 'Grade') ?> correction #<?= (int)$request['request_ID'] ?></strong>
									<span class="fo-request-status"><?= e($request['status'] === 'Rejected' ? 'Denied' : $request['status']) ?></span>
								</div>
								<small><?= e($request['course_ID'] ?? '') ?> · CRN <?= (int)$request['CRN'] ?> · <?= e($request['reviewed_At'] ?: $request['created_At']) ?></small>
								<?php if (trim((string)$request['review_notes']) !== ''): ?>
									<p>Admin note: <?= e($request['review_notes']) ?></p>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<?php if ($recentAdvisingRequests): ?>
					<details>
						<summary>Recent advising appointments</summary>
						<ul class="fo-request-list">
							<?php foreach ($recentAdvisingRequests as $appointment): ?>
								<li>
									<div class="fo-request-heading">
										<strong><?= e($appointment['student_name'] ?: 'Student appointment') ?></strong>
										<span class="fo-request-status"><?= e($appointment['status']) ?></span>
									</div>
									<small><?= e($appointment['requested_DateTime']) ?></small>
									<?php if (trim((string)$appointment['advisor_Response']) !== ''): ?>
										<p><?= e($appointment['advisor_Response']) ?></p>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ul>
						<a href="<?= e(url('faculty/advising_appointments.php')) ?>">View advising appointments</a>
					</details>
				<?php endif; ?>
			</section>

			<section class="fo-card fo-schedule" aria-labelledby="fo-schedule-title">
				<header class="fo-schedule-heading">
					<h2 id="fo-schedule-title">My Teaching Schedule — <?= e($overviewSemesterName) ?></h2>
				</header>
				<?php if ($sections): ?>
					<div class="fo-table-scroll" role="region" aria-label="<?= e($overviewSemesterName) ?> teaching schedule; scroll horizontally to view all columns" tabindex="0">
						<table>
							<caption class="sr-only">Sections assigned to the authenticated faculty member for <?= e($overviewSemesterName) ?></caption>
							<thead>
								<tr>
									<th scope="col">CRN</th>
									<th scope="col">Course Code</th>
									<th scope="col">Section</th>
									<th scope="col">Course Title</th>
									<th scope="col">Teaching Credits</th>
									<th scope="col">Meeting Days</th>
									<th scope="col">Meeting Time</th>
									<th scope="col">Enrolled Students</th>
									<th scope="col">Maximum Capacity</th>
									<th scope="col">Enrollment Status</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($sections as $section): ?>
									<?php $meeting = $meetingByTimeSlot[(int) $section['time_Slot_ID']] ?? ['days' => 'To be announced', 'times' => 'To be announced']; ?>
									<tr>
										<td class="fo-number fo-crn-cell"><a class="fo-roster-link" href="rosters.php?term=<?= (int) $semesterID ?>&amp;crn=<?= (int) $section['CRN'] ?>"><?= (int) $section['CRN'] ?></a></td>
										<td><a class="fo-roster-link" href="rosters.php?term=<?= (int) $semesterID ?>&amp;crn=<?= (int) $section['CRN'] ?>"><?= e($section['course_ID']) ?></a></td>
										<td class="fo-number"><?= e($section['section_No']) ?></td>
										<td><a class="fo-roster-link" href="rosters.php?term=<?= (int) $semesterID ?>&amp;crn=<?= (int) $section['CRN'] ?>"><?= e($section['course_Name']) ?></a></td>
										<td class="fo-number"><?= (int) ($section['course_Credits'] ?? 0) ?></td>
										<td><?= e($meeting['days']) ?></td>
										<td><?= e($meeting['times']) ?></td>
										<td class="fo-number"><?= (int) ($enrollmentCountByCRN[(int) $section['CRN']] ?? 0) ?></td>
										<td class="fo-number"><?= (int) ($section['maximum_capacity'] ?? 0) ?></td>
										<?php $sectionStatus = (string) ($section['enrollment_status'] ?? 'Unknown'); ?>
										<?php $facultyStatusLabel = $sectionStatus === 'Enrollment-qualified active' ? 'Active' : $sectionStatus; ?>
										<td><span class="fo-section-status <?= $facultyStatusLabel === 'Active' ? 'is-qualified' : ($facultyStatusLabel === 'Below minimum' || $facultyStatusLabel === 'Empty' ? 'is-underfilled' : ($facultyStatusLabel === 'Over capacity' ? 'is-over-capacity' : '')) ?>"><?= e($facultyStatusLabel) ?></span></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php else: ?>
					<p class="fo-empty">No active <?= e($overviewSemesterName) ?> sections are assigned to your Faculty account.</p>
				<?php endif; ?>
			</section>
		<?php endif; ?>
	<?php endif; ?>
</section>

<script>
(function () {
    function cleanOverview() {
        const schedule = document.querySelector(
            '.faculty-overview .fo-schedule'
        );

        if (!schedule) return;

        schedule.querySelectorAll('button').forEach(button => {
            const label = button.textContent.trim();

            if (/^(Copy|Reset|Export CSV)$/i.test(label)) {
                button.style.display = 'none';
            }
        });

        schedule.querySelectorAll('input').forEach(input => {
            const placeholder = input.placeholder || '';

            if (/search displayed rows/i.test(placeholder)) {
                input.style.display = 'none';

                const parent = input.parentElement;

                if (parent && !parent.querySelector('table')) {
                    const buttons = [...parent.querySelectorAll('button')];

                    if (buttons.length && buttons.every(button =>
                        /^(Reset|Export CSV)$/i.test(
                            button.textContent.trim()
                        )
                    )) {
                        parent.style.display = 'none';
                    }
                }
            }
        });
    }

    function initialize() {
        cleanOverview();

        const schedule = document.querySelector(
            '.faculty-overview .fo-schedule'
        );

        if (schedule) {
            new MutationObserver(cleanOverview).observe(
                schedule,
                {childList: true, subtree: true}
            );
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialize);
    } else {
        initialize();
    }

    window.addEventListener('load', cleanOverview);
})();
</script>

<?php page_end(); ?>
