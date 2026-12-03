<?php
declare(strict_types=1);

require_once '../config/database.php';
require_once '../includes/layout.php';
require_once '../includes/functions.php';
require_once '../includes/helpers.php';
require_once __DIR__ . '/attendance-support.php';

require_role(['Faculty']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
	http_response_code(405);
	header('Allow: GET');
	exit('Attendance history is read-only.');
}

$facultyID = (int) $_SESSION['user_id'];
$semesterOptions = faculty_attendance_semesters($pdo);
$semesterId = faculty_attendance_selected_semester($semesterOptions, $_GET['semester_ID'] ?? null);
$semesterName = '';
$semesterStart = '';
$semesterEnd = '';
foreach ($semesterOptions as $option) {
	if ((int) $option['semester_ID'] === $semesterId) {
		$semesterName = (string) $option['semester_Name'];
		$semesterStart = (string) $option['semester_Start'];
		$semesterEnd = (string) ($option['semester_End'] ?? '');
		break;
	}
}

$sections = faculty_attendance_history_sections($pdo, $facultyID, $semesterId);
$crnParamPresent = array_key_exists('crn', $_GET);
$rawCrn = trim((string) ($_GET['crn'] ?? ''));
$requestedCrn = filter_var($_GET['crn'] ?? null, FILTER_VALIDATE_INT);
$accessDenied = false;
$crn = 0;
if ($crnParamPresent && $rawCrn !== '' && $requestedCrn !== false && $requestedCrn !== null && (int) $requestedCrn > 0) {
	$crn = (int) $requestedCrn;
	$assignedCrns = array_map(static fn(array $section): int => (int) $section['CRN'], $sections);
	if (!in_array($crn, $assignedCrns, true)) {
		$accessDenied = true;
		http_response_code(403);
	}
} elseif ($crnParamPresent && $rawCrn !== '' && ($requestedCrn === false || (int) $requestedCrn < 0)) {
	$accessDenied = true;
	http_response_code(403);
} elseif ($sections !== []) {
	$crn = (int) $sections[0]['CRN'];
}

$section = null;
foreach ($sections as $assignedSection) {
	if ((int) $assignedSection['CRN'] === $crn) {
		$section = $assignedSection;
		break;
	}
}

$today = new DateTimeImmutable('now', new DateTimeZone('America/New_York'));
$statusNames = ['Present', 'Absent', 'Late', 'Excused'];
$emptyTotals = array_fill_keys($statusNames, 0);
$sessions = $completedSessions = $dateOptions = $historyRows = $selectedRows = $exceptionRows = [];
$overallTotals = $selectedTotals = $emptyTotals;
$studentTotals = [];
$meetingCounts = ['scheduled' => 0, 'completed' => 0, 'recorded' => 0, 'unrecorded' => 0];
$selectedDate = null;
$invalidDateSelection = false;
$selectedRoster = [];
$submission = null;
$monthParam = is_string($_GET['month'] ?? null) ? trim($_GET['month']) : '';
$selectedMonth = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $monthParam) ? $monthParam : '';

if ($section !== null && !$accessDenied) {
	$sessions = faculty_attendance_session_list($pdo, $section, $today);
	usort($sessions, static fn(array $left, array $right): int => strcmp($right['attendance_Date'], $left['attendance_Date']));
	$meetingCounts['scheduled'] = count($sessions);
	$completedSessions = array_values(array_filter($sessions, static fn(array $session): bool => $session['is_completed']));
	$meetingCounts['completed'] = count($completedSessions);
	$validDates = array_fill_keys(array_map(static fn(array $session): string => $session['attendance_Date'], $completedSessions), true);
	$recordedDateSet = [];
	foreach ($completedSessions as $session) {
		$dateOptions[$session['attendance_Date']] = ['attendance_Date' => $session['attendance_Date'], 'record_count' => 0, 'totals' => $emptyTotals];
	}
	if ($validDates !== []) {
		$allAttendanceRows = all_rows($pdo,
			"SELECT a.student_ID, u.first_Name, u.middle_Name, u.last_Name, a.course_ID, a.attendance_Date, a.Present_Absent
			 FROM Attendance a JOIN User u ON u.user_ID=a.student_ID AND u.user_Type='Student'
			 WHERE a.CRN=?
			 ORDER BY a.attendance_Date DESC,u.last_Name,u.first_Name,a.student_ID",
			[$crn]);
		$validRows = [];
		$calendarClosures = all_rows($pdo, 'SELECT period_Start,period_End,reason FROM Semester_No_Class_Period WHERE semester_ID=?', [$semesterId]);
		foreach ($allAttendanceRows as $row) {
			$date = (string) $row['attendance_Date'];
			$status = (string) $row['Present_Absent'];
			if (!in_array($status, $statusNames, true)) continue;
			if (!isset($validDates[$date])) {
				$reason = $date < $semesterStart || ($semesterEnd !== '' && $date > $semesterEnd)
					? 'Outside the semester dates'
					: ($date > (string) ($section['last_instructional_day'] ?? '') ? 'After the last regular instructional day' : 'No scheduled class meeting on this date');
				foreach ($calendarClosures as $closure) {
					if ($date >= (string) $closure['period_Start'] && $date <= (string) $closure['period_End']) { $reason = (string) $closure['reason']; break; }
				}
				if ((int) ($section['is_Cancelled'] ?? 0) === 1 && !empty($section['cancelled_at']) && new DateTimeImmutable($date . ' 23:59:59', new DateTimeZone('America/New_York')) > new DateTimeImmutable((string) $section['cancelled_at'], new DateTimeZone('America/New_York'))) $reason = 'After section cancellation';
				$exceptionRows[] = $row + ['calendar_exception' => $reason];
				continue;
			}
			$validRows[] = $row;
			$recordedDateSet[$date] = true;
			$dateOptions[$date] ??= ['attendance_Date' => $date, 'record_count' => 0, 'totals' => $emptyTotals];
			$dateOptions[$date]['record_count']++;
			$dateOptions[$date]['totals'][$status]++;
			$overallTotals[$status]++;
			$studentID = (int) $row['student_ID'];
			$studentTotals[$studentID] ??= $emptyTotals;
			$studentTotals[$studentID][$status]++;
		}
		$historyRows = $validRows;
		$submittedDates = all_rows($pdo, 'SELECT attendance_Date FROM Attendance_Submission WHERE CRN=? AND semester_ID=?', [$crn, $semesterId]);
		foreach ($submittedDates as $submitted) if (isset($validDates[(string) $submitted['attendance_Date']])) $recordedDateSet[(string) $submitted['attendance_Date']] = true;
		$meetingCounts['recorded'] = count($recordedDateSet);
		$meetingCounts['unrecorded'] = max(0, $meetingCounts['completed'] - $meetingCounts['recorded']);
	}
}

$sessionByDate = [];
foreach ($completedSessions as $session) $sessionByDate[$session['attendance_Date']] = $session;
$requestedDate = is_string($_GET['date'] ?? null) ? trim($_GET['date']) : '';
if ($requestedDate !== '') {
	if (isset($sessionByDate[$requestedDate])) $selectedDate = $requestedDate;
	else $invalidDateSelection = true;
}
if ($selectedDate === null) {
	foreach ($completedSessions as $session) {
		if ($selectedMonth === '' || substr($session['attendance_Date'], 0, 7) === $selectedMonth) { $selectedDate = $session['attendance_Date']; break; }
	}
}
if ($selectedDate !== null) {
	$selectedRows = array_values(array_filter($historyRows, static fn(array $row): bool => (string) $row['attendance_Date'] === $selectedDate));
	foreach ($selectedRows as $row) $selectedTotals[(string) $row['Present_Absent']]++;
	$selectedRoster = faculty_attendance_history_roster($pdo, $section, $selectedDate);
	$submission = faculty_attendance_submission($pdo, $crn, $semesterId, $selectedDate);
}
$attendancePercent = static function (array $totals): ?int {
	$denominator = (int) ($totals['Present'] ?? 0) + (int) ($totals['Absent'] ?? 0) + (int) ($totals['Late'] ?? 0);
	return $denominator > 0 ? (int) round(((int) ($totals['Present'] ?? 0) + (int) ($totals['Late'] ?? 0)) / $denominator * 100) : null;
};
$overallPercent = $attendancePercent($overallTotals);
$selectedPercent = $attendancePercent($selectedTotals);
$months = [];
foreach ($completedSessions as $session) $months[substr($session['attendance_Date'], 0, 7)] = true;
foreach ($exceptionRows as $row) $months[substr((string) $row['attendance_Date'], 0, 7)] = true;
$displaySessions = array_values(array_filter($completedSessions, static fn(array $session): bool => $selectedMonth === '' || substr($session['attendance_Date'], 0, 7) === $selectedMonth));
$displayExceptions = array_values(array_filter($exceptionRows, static fn(array $row): bool => $selectedMonth === '' || substr((string) $row['attendance_Date'], 0, 7) === $selectedMonth));
$exceptionGroups = [];
foreach ($displayExceptions as $row) {
	$key = (string) $row['attendance_Date'] . '|' . (string) $row['calendar_exception'];
	$exceptionGroups[$key] ??= ['date' => (string) $row['attendance_Date'], 'reason' => (string) $row['calendar_exception'], 'rows' => []];
	$exceptionGroups[$key]['rows'][] = $row;
}

page_start('Previous Attendance Records', 'Faculty', 'attendance-history.php');
flash();
$attendanceTabSemester = $semesterId;
$attendanceTabCrn = $crn;
$activeAttendanceTab = 'history';
require __DIR__ . '/partials/attendance_tabs.php';
?>
<main class="faculty-attendance-history">
	<style>
	.faculty-attendance-history{--history-navy:#12365f;--history-blue:#155a9b;--history-line:#d5e0ec;max-width:1320px;margin:0 auto 28px;padding:0 18px;color:#172b45}
	.faculty-attendance-history *{box-sizing:border-box}
	.fa-history-heading{margin:4px 0 16px}
	.fa-history-heading h1{margin:0;color:var(--history-navy);font-size:26px;line-height:1.2}
	.fa-history-heading p{margin:7px 0 0;color:#5a6e85;font-size:14px}
	.fa-history-readonly{display:inline-flex;align-items:center;margin-top:12px;padding:5px 9px;border:1px solid #bfd4e9;border-radius:999px;background:#eef5fb;color:#164a7a;font-size:12px;font-weight:750}
	.fa-history-panel{margin:16px 0;padding:18px;border:1px solid var(--history-line);border-radius:12px;background:#fff;box-shadow:0 2px 7px rgba(22,48,78,.045)}
	.fa-history-filters{display:grid;grid-template-columns:minmax(150px,.7fr) minmax(230px,1.2fr) minmax(180px,.8fr) minmax(220px,1fr) auto;gap:12px;align-items:end}
	.fa-history-field{display:grid;gap:6px;min-width:0}
	.fa-history-field label{font-size:13px;font-weight:700;color:#344c68}
	.fa-history-field select{width:100%;min-height:43px;padding:9px 11px;border:1px solid #bdcbd9;border-radius:8px;background:#fff;color:#1c2f46;font:inherit;font-size:14px}
	.fa-history-filters .btn{min-height:43px;padding:9px 16px;white-space:nowrap}
	.fa-history-state{padding:14px 16px;border:1px solid var(--history-line);border-radius:9px;background:#f7f9fc;color:#455c76}
	.fa-history-state.error{border-color:#f0c4c0;background:#fff7f6;color:#873b34}
	.fa-history-toggle{display:inline-flex;align-items:center;gap:7px;min-height:40px;margin:14px 0 0;padding:8px 13px;border:1px solid #9eb8d3;border-radius:8px;background:#f2f7fc;color:#174875;font:inherit;font-size:14px;font-weight:700;cursor:pointer}
	.fa-history-toggle:hover{background:#e7f0fa}
	.fa-history-toggle:focus-visible{outline:3px solid #79a9dc;outline-offset:2px}
	.fa-history-status{margin:0 0 12px;color:#526882;font-size:13px}
	.fa-history-status strong{color:#183e68}
	.fa-history-metrics{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin:14px 0}
	.fa-history-metric{min-width:0;padding:12px;border:1px solid var(--history-line);border-radius:9px;background:#fff}
	.fa-history-metric span{display:block;color:#5d7087;font-size:12px;font-weight:650}
	.fa-history-metric strong{display:block;margin-top:5px;color:#183b63;font-size:21px;line-height:1.15;font-variant-numeric:tabular-nums}
	.fa-history-metric.is-absent strong{color:#9a3333}
	.fa-history-metric.is-late strong{color:#82520a}
	.fa-history-metric.is-excused strong{color:#2d5994}
	.fa-history-section-title{margin:22px 0 8px;color:#173b63;font-size:17px}
	.fa-history-table-wrap{max-width:100%;overflow:auto;border:1px solid var(--history-line);border-radius:9px;background:#fff}
	.fa-history-table{width:100%;min-width:790px;border-collapse:collapse}
	.fa-history-table th,.fa-history-table td{padding:10px 12px;border-bottom:1px solid #e6edf4;text-align:left;vertical-align:top;font-size:13px}
	.fa-history-table th{background:#f1f5f9;color:#344d68;font-size:12px;font-weight:750;white-space:nowrap}
	.fa-history-table th[scope="col"]{position:sticky;top:0;z-index:1}
	.fa-history-table tbody tr:last-child td{border-bottom:0}
	.fa-history-table .number{text-align:center;font-variant-numeric:tabular-nums}
	.fa-history-student{font-weight:700;color:#1c3d63}
	.fa-history-subtle{display:block;margin-top:2px;color:#657991;font-size:12px}
	.fa-history-status-chip{display:inline-flex;padding:4px 8px;border-radius:999px;font-size:12px;font-weight:750}
	.fa-history-status-chip.present{background:#eaf6ee;color:#22623b}
	.fa-history-status-chip.absent{background:#fff0ef;color:#9a3530}
	.fa-history-status-chip.late{background:#fff6df;color:#80540b}
	.fa-history-status-chip.excused{background:#edf4ff;color:#2a5592}
	.fa-history-status-chip.not-recorded{border:1px solid #d5e0ec;background:#f5f7fa;color:#5c6d81}
	.fa-history-rate{font-weight:800;color:#184c7c;font-variant-numeric:tabular-nums}
	.fa-history-footnote{margin:9px 0 0;color:#63778e;font-size:12px}
	@media(max-width:1000px){.fa-history-filters{grid-template-columns:repeat(2,minmax(0,1fr))}.fa-history-metrics{grid-template-columns:repeat(4,minmax(0,1fr))}}
	@media(max-width:560px){.faculty-attendance-history{padding:0 12px}.fa-history-panel{padding:13px}.fa-history-heading h1{font-size:23px}.fa-history-filters{grid-template-columns:minmax(0,1fr)}.fa-history-filters .btn{width:100%}.fa-history-metrics{grid-template-columns:repeat(2,minmax(0,1fr))}}
	@media(prefers-reduced-motion:reduce){.faculty-attendance-history *{scroll-behavior:auto!important;transition:none!important}}
	</style>

	<header class="fa-history-heading">
		<h1>Previous Attendance Records</h1>
		<p>Review saved attendance for earlier scheduled meetings in your assigned sections.</p>
		<span class="fa-history-readonly">Read only · past attendance is locked</span>
	</header>

	<?php if ($accessDenied): ?>
		<p class="fa-history-state error" role="alert">That section is not assigned to your Faculty account.</p>
	<?php else: ?>
		<form class="fa-history-panel fa-history-filters" method="get" action="attendance-history.php">
			<div class="fa-history-field">
				<label for="history-semester">Semester</label>
				<select id="history-semester" name="semester_ID" onchange="this.form.elements['crn'].value='';this.form.elements['date'].value='';this.form.requestSubmit();">
					<?php foreach ($semesterOptions as $option): ?>
						<option value="<?= (int) $option['semester_ID'] ?>" <?= (int) $option['semester_ID'] === $semesterId ? 'selected' : '' ?>><?= e((string) $option['semester_Name']) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="fa-history-field">
				<label for="history-crn">Assigned course section</label>
				<select id="history-crn" name="crn" onchange="this.form.elements['date'].value='';" <?= $sections === [] ? 'disabled' : '' ?>>
					<?php foreach ($sections as $item): ?>
						<option value="<?= (int) $item['CRN'] ?>" <?= (int) $item['CRN'] === $crn ? 'selected' : '' ?>><?= e((string) $item['course_ID'] . ' — ' . $item['course_Name'] . ' (CRN ' . $item['CRN'] . ')' . ((int) ($item['is_Cancelled'] ?? 0) === 1 ? ' · Cancelled history' : '')) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="fa-history-field">
				<label for="history-month">Month</label>
				<select id="history-month" name="month" onchange="this.form.elements['date'].value='';this.form.requestSubmit();">
					<option value="">All months</option>
					<?php foreach (array_keys($months) as $month): ?>
						<option value="<?= e($month) ?>" <?= $selectedMonth === $month ? 'selected' : '' ?>><?= e((new DateTimeImmutable($month . '-01', new DateTimeZone('America/New_York')))->format('F Y')) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="fa-history-field">
				<label for="history-date">Previous class date</label>
				<select id="history-date" name="date" <?= $dateOptions === [] ? 'disabled' : '' ?>>
					<?php foreach ($completedSessions as $session): ?>
						<?php $date = $session['attendance_Date']; $dateLabel = (new DateTimeImmutable($date, new DateTimeZone('America/New_York')))->format('l, F j, Y'); $recordCount = (int) ($dateOptions[$date]['record_count'] ?? 0); ?>
						<option value="<?= e($date) ?>" <?= $date === $selectedDate ? 'selected' : '' ?>><?= e($dateLabel . ' · ' . ($recordCount > 0 ? $recordCount . ' recorded' : 'Not Recorded')) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<button class="btn" type="submit" <?= $sections === [] ? 'disabled' : '' ?>>View Records</button>
		</form>

		<?php if ($invalidDateSelection): ?>
			<p class="fa-history-state error" role="alert">That date is not a completed scheduled meeting for this section. Choose a date from the list.</p>
		<?php endif; ?>

		<?php if ($sections === []): ?>
			<p class="fa-history-state" role="status">No active course sections or saved attendance history are assigned to you for <?= e($semesterName ?: 'this semester') ?>.</p>
		<?php elseif ($section === null): ?>
			<p class="fa-history-state" role="status">Choose one of your assigned sections to view its previous attendance.</p>
		<?php elseif ($completedSessions === []): ?>
			<p class="fa-history-state" role="status">No scheduled class meetings have ended yet for <?= e($section['course_ID'] . ' · CRN ' . $crn) ?>.</p>
		<?php else: ?>
			<p class="fa-history-status"><strong><?= e($section['course_ID'] . ' — ' . $section['course_Name']) ?></strong> · <?= e($semesterName) ?> · CRN <?= $crn ?> · <?= $meetingCounts['completed'] ?> completed of <?= $meetingCounts['scheduled'] ?> scheduled meetings</p>
			<div class="fa-history-metrics" aria-label="Attendance summary">
				<div class="fa-history-metric"><span>Total scheduled meetings</span><strong><?= $meetingCounts['scheduled'] ?></strong></div>
				<div class="fa-history-metric"><span>Completed meetings</span><strong><?= $meetingCounts['completed'] ?></strong></div>
				<div class="fa-history-metric"><span>Recorded meetings</span><strong><?= $meetingCounts['recorded'] ?></strong></div>
				<div class="fa-history-metric"><span>Unrecorded meetings</span><strong><?= $meetingCounts['unrecorded'] ?></strong></div>
				<div class="fa-history-metric"><span>Present records</span><strong><?= (int) $overallTotals['Present'] ?></strong></div>
				<div class="fa-history-metric is-absent"><span>Absent records</span><strong><?= (int) $overallTotals['Absent'] ?></strong></div>
				<div class="fa-history-metric is-late"><span>Late records</span><strong><?= (int) $overallTotals['Late'] ?></strong></div>
				<div class="fa-history-metric"><span>Attendance rate</span><strong><?= $overallPercent === null ? '—' : $overallPercent . '%' ?></strong></div>
			</div>
			<p class="fa-history-footnote">Rate = (Present + Late) ÷ (Present + Absent + Late). Not Recorded and legacy Excused entries are excluded.</p>
			<p class="fa-history-status" role="status">Previous sessions are permanently read only. Missing attendance is shown as Not Recorded and is never treated as Absent.</p>
			<button class="fa-history-toggle" type="button" aria-expanded="false" aria-controls="attendance-records">Show Attendance Records</button>
			<div id="attendance-records" hidden>

			<h2 class="fa-history-section-title">Selected meeting: <?= $selectedDate ? e((new DateTimeImmutable($selectedDate, new DateTimeZone('America/New_York')))->format('l, F j, Y')) : 'None' ?></h2>
			<div class="fa-history-metrics" aria-label="Selected meeting totals">
				<div class="fa-history-metric"><span>Roster</span><strong><?= count($selectedRoster) ?></strong></div>
				<div class="fa-history-metric"><span>Recorded</span><strong><?= count(array_filter($selectedRoster, static fn(array $row): bool => $row['Present_Absent'] !== null)) ?></strong></div>
				<div class="fa-history-metric"><span>Not Recorded</span><strong><?= count(array_filter($selectedRoster, static fn(array $row): bool => $row['Present_Absent'] === null)) ?></strong></div>
				<div class="fa-history-metric"><span>Attendance rate</span><strong><?= $selectedPercent === null ? '—' : $selectedPercent . '%' ?></strong></div>
			</div>
			<div class="fa-history-table-wrap" role="region" aria-label="Selected meeting roster" tabindex="0">
				<table class="fa-history-table"><thead><tr><th scope="col">Student</th><th scope="col">Attendance</th><th scope="col">Present</th><th scope="col">Absent</th><th scope="col">Late</th><th scope="col">Excused</th><th scope="col">Attendance rate</th></tr></thead><tbody>
				<?php foreach ($selectedRoster as $row): ?>
					<?php $studentID=(int)$row['student_ID']; $totals=$studentTotals[$studentID]??$emptyTotals; $studentPercent=$attendancePercent($totals); $status=$row['Present_Absent']===null?'Not Recorded':(string)$row['Present_Absent']; $statusClass=strtolower(str_replace(' ','-',$status)); $studentName=trim(implode(' ',array_filter([(string)$row['first_Name'],(string)($row['middle_Name']??''),(string)$row['last_Name']],static fn(string $part):bool=>trim($part)!==''))); ?>
					<tr><td><span class="fa-history-student"><?= e($studentName) ?></span><span class="fa-history-subtle">ID <?= $studentID ?></span></td><td><span class="fa-history-status-chip <?= e($statusClass) ?>"><?= e($status) ?></span></td><td class="number"><?= (int)$totals['Present'] ?></td><td class="number"><?= (int)$totals['Absent'] ?></td><td class="number"><?= (int)$totals['Late'] ?></td><td class="number"><?= (int)$totals['Excused'] ?></td><td class="number"><span class="fa-history-rate"><?= $studentPercent===null?'—':$studentPercent.'%' ?></span></td></tr>
				<?php endforeach; ?>
				<?php if ($selectedRoster === []): ?><tr><td colspan="7">No roster or historical attendance records are available for this meeting.</td></tr><?php endif; ?>
				</tbody></table>
			</div>

			<h2 class="fa-history-section-title">Completed class meetings</h2>
			<div class="fa-history-table-wrap" role="region" aria-label="All completed class meetings" tabindex="0">
				<table class="fa-history-table"><thead><tr><th scope="col">Meeting date</th><th scope="col">Session</th><th scope="col">Recorded students</th><th scope="col">Present</th><th scope="col">Absent</th><th scope="col">Late</th><th scope="col">Status</th></tr></thead><tbody>
				<?php foreach ($displaySessions as $meeting): $date=$meeting['attendance_Date']; $totals=$dateOptions[$date]['totals']??$emptyTotals; $recordCount=(int)($dateOptions[$date]['record_count']??0); ?>
					<tr><td><a href="?semester_ID=<?= $semesterId ?>&amp;crn=<?= $crn ?>&amp;month=<?= e(substr($date,0,7)) ?>&amp;date=<?= e($date) ?>"><?= e((new DateTimeImmutable($date,new DateTimeZone('America/New_York')))->format('l, F j, Y')) ?></a></td><td><?= e($meeting['start']->format('g:i A') . '–' . $meeting['end']->format('g:i A') . ($meeting['is_makeup'] ? ' · Make-up' : '')) ?></td><td class="number"><?= $recordCount ?></td><td class="number"><?= (int)$totals['Present'] ?></td><td class="number"><?= (int)$totals['Absent'] ?></td><td class="number"><?= (int)$totals['Late'] ?></td><td><?= $recordCount > 0 ? 'Recorded' : 'Not Recorded' ?></td></tr>
				<?php endforeach; ?>
				</tbody></table>
			</div>
			<?php if ($exceptionGroups !== []): ?>
				<h2 class="fa-history-section-title">Existing records outside the verified meeting calendar</h2>
				<p class="fa-history-footnote"><?= count($displayExceptions) ?> saved attendance record(s) are preserved below. They do not count as scheduled meetings or affect the calendar-based attendance percentage.</p>
				<div class="fa-history-table-wrap" role="region" aria-label="Existing attendance records outside the verified calendar" tabindex="0">
					<table class="fa-history-table"><thead><tr><th scope="col">Saved date</th><th scope="col">Calendar note</th><th scope="col">Saved records</th><th scope="col">Details</th></tr></thead><tbody>
					<?php foreach ($exceptionGroups as $group): ?>
						<tr><td><?= e((new DateTimeImmutable($group['date'],new DateTimeZone('America/New_York')))->format('M j, Y')) ?></td><td><?= e($group['reason']) ?></td><td class="number"><?= count($group['rows']) ?></td><td><details><summary>View saved statuses</summary><ul>
							<?php foreach ($group['rows'] as $row): $name=trim(implode(' ',array_filter([(string)$row['first_Name'],(string)($row['middle_Name']??''),(string)$row['last_Name']],static fn(string $part):bool=>trim($part)!==''))); ?>
								<li><?= e($name) ?> (ID <?= (int)$row['student_ID'] ?>): <?= e((string)$row['Present_Absent']) ?></li>
							<?php endforeach; ?>
						</ul></details></td></tr>
					<?php endforeach; ?>
					</tbody></table>
				</div>
			<?php endif; ?>
			</div>
		<?php endif; ?>
	<?php endif; ?>
</main>
<link rel="stylesheet" href="<?= e(url('assets/ashford-enhancements/enhancements.css')) ?>">
<script defer src="<?= e(url('assets/ashford-enhancements/enhancements.js')) ?>"></script>
<script>
document.querySelectorAll('.fa-history-toggle[aria-controls="attendance-records"]').forEach((button) => {
	button.addEventListener('click', () => {
		const records = document.getElementById(button.getAttribute('aria-controls'));
		if (!records) return;
		const show = records.hidden;
		records.hidden = !show;
		button.setAttribute('aria-expanded', show ? 'true' : 'false');
		button.textContent = show ? 'Hide Attendance Records' : 'Show Attendance Records';
	});
});
</script>
<?php page_end(); ?>
