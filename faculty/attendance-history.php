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
$semesterOptions = faculty_attendance_semesters($pdo, $facultyID);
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
$attendanceCorrectionRequests = [];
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

if ($section !== null) {
	$attendanceCorrectionRequests = all_rows($pdo,
		"SELECT request_ID,student_ID,attendance_Date,original_status,requested_status,
		        reason,status,review_notes,created_At,reviewed_At,attendance_Source
		 FROM Archived_Demo_Attendance_Correction_Request
		 WHERE faculty_ID=? AND CRN=? AND semester_ID=?
		 ORDER BY created_At DESC,request_ID DESC LIMIT 10",
		[$facultyID,$crn,$semesterId]
	);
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
$isDemoAttendance = false;
$submission = null;
$monthParam = is_string($_GET['month'] ?? null) ? trim($_GET['month']) : '';
$selectedMonth = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $monthParam) ? $monthParam : '';
$isOfficialFall2026 = $section !== null
	&& (string)($section['semester_Name'] ?? '') === 'Fall 2026'
	&& !empty($section['has_official_attendance']);

if ($section !== null && !$accessDenied) {
	$isDemoAttendance = !empty($section['has_demo_attendance']) && !$isOfficialFall2026;
	$demoAttendanceRows = [];
	if ($isDemoAttendance) {
		$demoAttendanceRows = all_rows($pdo,
			"SELECT a.student_ID,u.first_Name,u.middle_Name,u.last_Name,a.course_ID,
			        a.attendance_Date,a.Present_Absent
			 FROM Archived_Demo_Attendance a
			 JOIN User u ON u.user_ID=a.student_ID AND u.user_Type='Student'
			 WHERE a.CRN=? AND a.semester_ID=?
			 ORDER BY a.attendance_Date DESC,u.last_Name,u.first_Name,a.student_ID",
			[$crn,$semesterId]
		);
		$slotIds = array_values(array_filter([
			(int)($section['time_Slot_ID'] ?? 0),
			(int)($section['time_Slot_ID_2'] ?? 0),
		]));
		$startTime = '09:00:00';
		$endTime = '09:50:00';
		if ($slotIds) {
			$slotMarks = implode(',',array_fill(0,count($slotIds),'?'));
			$slotTimes = one($pdo,
				"SELECT MIN(p.start_Time) AS start_Time,MAX(p.end_Time) AS end_Time
				 FROM Time_Slot_Period tsp JOIN Period p ON p.period_ID=tsp.period_ID
				 WHERE tsp.time_Slot_ID IN ($slotMarks)",
				$slotIds
			);
			$startTime = (string)($slotTimes['start_Time'] ?? $startTime);
			$endTime = (string)($slotTimes['end_Time'] ?? $endTime);
		}
		$demoDates = array_values(array_unique(array_map(
			static fn(array $row): string => (string)$row['attendance_Date'],
			$demoAttendanceRows
		)));
		$zone = new DateTimeZone('America/New_York');
		foreach ($demoDates as $date) {
			$sessionStart = new DateTimeImmutable($date.' '.$startTime,$zone);
			$sessionEnd = new DateTimeImmutable($date.' '.$endTime,$zone);
			$sessions[] = [
				'attendance_Date'=>$date,'start'=>$sessionStart,'end'=>$sessionEnd,
				'is_completed'=>true,'is_makeup'=>false,'reason'=>null,
			];
		}
	} else {
		$sessions = faculty_attendance_session_list($pdo, $section, $today);
	}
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
		$allAttendanceRows = $isDemoAttendance ? $demoAttendanceRows : all_rows($pdo,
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
		$submittedDates = $isDemoAttendance ? [] : all_rows($pdo, 'SELECT attendance_Date FROM Attendance_Submission WHERE CRN=? AND semester_ID=?', [$crn, $semesterId]);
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
	$selectedRoster = faculty_attendance_history_roster($pdo, $section, $selectedDate, $isDemoAttendance);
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


$tz = new DateTimeZone('America/New_York');

$availableWeeks = [];
$weeklyDates = [];
$weeklyStudents = [];
$weeklyAttendance = [];

foreach ($completedSessions as $session) {
    $date = (string)$session['attendance_Date'];
    $monday = (new DateTimeImmutable($date, $tz))
        ->modify('Monday this week')
        ->format('Y-m-d');

    $availableWeeks[$monday] = true;
}

$weeks = array_keys($availableWeeks);
sort($weeks);

$requestedWeek = is_string($_GET['week'] ?? null)
    ? $_GET['week'] : '';

// Open the most recent week with actual marks. Unmarked meetings remain
// accessible using the week arrows.
$recordedWeeks = [];
foreach ($historyRows as $record) {
    $monday = (new DateTimeImmutable($record['attendance_Date'], $tz))
        ->modify('Monday this week')->format('Y-m-d');
    $recordedWeeks[$monday] = true;
}
$defaultWeeks = array_values(array_intersect($weeks, array_keys($recordedWeeks)));
$selectedWeek = in_array($requestedWeek, $weeks, true)
    ? $requestedWeek
    : ($defaultWeeks ? end($defaultWeeks) : ($weeks ? end($weeks) : ''));

$previousWeek = null;
$nextWeek = null;
$weekLabel = '';

if ($selectedWeek !== '') {

    $weekIndex = array_search($selectedWeek, $weeks, true);

    $previousWeek = $weeks[$weekIndex - 1] ?? null;
    $nextWeek = $weeks[$weekIndex + 1] ?? null;

    $weekStart = new DateTimeImmutable($selectedWeek, $tz);
    $weekEnd = $weekStart->modify('+6 days');

    $weekLabel = $weekStart->format('M j')
        . ' – ' . $weekEnd->format('M j, Y');

    foreach ($completedSessions as $session) {

        $date = (string)$session['attendance_Date'];

        if ($date >= $weekStart->format('Y-m-d')
            && $date <= $weekEnd->format('Y-m-d')) {

            $weeklyDates[$date] = $session;
        }
    }

    ksort($weeklyDates);

    if ($section !== null && !$accessDenied) {

        foreach ($weeklyDates as $date => $session) {

			$rows = faculty_attendance_history_roster(
				$pdo, $section, $date, $isDemoAttendance
            );

            foreach ($rows as $row) {

                $studentID = (int)$row['student_ID'];

                $studentName = trim(implode(' ', array_filter([
                    (string)$row['first_Name'],
                    (string)($row['middle_Name'] ?? ''),
                    (string)$row['last_Name']
                ], static fn($part) => trim($part) !== '')));

                $weeklyStudents[$studentID] = [
                    'id' => $studentID,
                    'name' => $studentName,
                    'last' => (string)$row['last_Name']
                ];

                $status = (string)($row['Present_Absent'] ?? '');

                $weeklyAttendance[$studentID][$date] =
                    in_array($status, $statusNames, true)
                    ? $status : 'Not Recorded';
            }
        }
    }
}

$currentEnrollmentIDs = null;
if ($section !== null && !$accessDenied && empty($section['is_Cancelled'])
    && in_array($semesterName, ['Fall 2026', 'Spring 2027'], true)) {
    $currentEnrollmentIDs = array_fill_keys(array_column(all_rows(
        $pdo, 'SELECT student_ID FROM Enrollment WHERE CRN=? AND semester_ID=?',
        [$crn, $semesterId]
    ), 'student_ID'), true);
}

uasort($weeklyStudents, static function ($a, $b) {
    return strcasecmp($a['last'], $b['last'])
        ?: strcasecmp($a['name'], $b['name'])
        ?: ($a['id'] <=> $b['id']);
});

$weekUrl = static function ($week) use ($semesterId, $crn) {
    return url('faculty/attendance-history.php?' .
        http_build_query([
            'semester_ID' => $semesterId,
            'crn' => $crn,
            'week' => $week
        ]));
};

page_start(
    'Previous Attendance Records',
    'Faculty',
    'attendance-history.php'
);

flash();

$attendanceTabSemester = $semesterId;
$attendanceTabCrn = $crn;
$activeAttendanceTab = 'history';

require __DIR__ . '/partials/attendance_tabs.php';
?>

<style>
.ah-card {
    background:#fff;
    border:1px solid #dce3ed;
    border-radius:12px;
    padding:20px;
    margin-bottom:20px;
}

.ah-filters {
    display:grid;
    grid-template-columns:1fr 2fr;
    gap:16px;
    margin-bottom:18px;
}

.ah-filters label {
    display:block;
    font-size:13px;
    font-weight:600;
    color:#475569;
    margin-bottom:6px;
}

.ah-filters select {
    width:100%;
    min-width:0;
    height:38px !important;
    padding:7px 10px;
    border:1px solid #cbd5e1;
    border-radius:7px;
    background:#fff;
    font-size:14px;
}

.ah-course {
    border-top:1px solid #e2e8f0;
    padding-top:16px;
}

.ah-course h3 {
    margin:0 0 6px;
    font-size:18px;
    color:#173b66;
}

.ah-meta {
    font-size:13px;
    color:#64748b;
    line-height:1.7;
}

.ah-week {
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    padding:12px;
    margin:16px 0;
    background:#f8fafc;
    border:1px solid #e2e8f0;
    border-radius:8px;
}

.ah-week-title {
    color:#173b66;
    font-size:15px;
    font-weight:700;
    text-align:center;
}

.ah-nav {
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-width:36px;
    height:34px;
    border:1px solid #cbd5e1;
    border-radius:6px;
    background:#fff;
    color:#173b66;
    font-size:20px;
    text-decoration:none;
}

.ah-nav:hover {
    background:#eaf1fa;
}

.ah-nav-disabled {
    opacity:.35;
    cursor:not-allowed;
}

.ah-readonly {
    display:flex !important;
    visibility:visible !important;
    align-items:center;
    gap:8px;
    margin:14px 0;
    color:#475569;
    font-size:13px;
    font-weight:600;
}

.ah-readonly svg {
    width:17px;
    height:17px;
    flex-shrink:0;
}

.ah-scroll {
    overflow-x:auto;
    border:1px solid #dce3ed;
    border-radius:8px;
}

.ah-table {
    width:100%;
    min-width:480px;
    border-collapse:collapse;
}

.ah-table th,
.ah-table td {
    padding:10px 14px !important;
    height:40px !important;
    border-bottom:1px solid #e2e8f0;
    text-align:left;
    vertical-align:middle;
    font-size:14px;
}

.ah-table th {
    background:#f1f5f9;
    color:#334155;
    font-size:13px;
    font-weight:700;
    white-space:nowrap;
}

.ah-table th:first-child {
    width:20%;
}

.ah-table th:nth-child(2) {
    width:36%;
}

.ah-table .ah-date {
    text-align:center;
    white-space:nowrap;
}

.ah-table tbody tr:last-child td {
    border-bottom:0;
}

.ah-table tbody tr:hover {
    background:#f8fafc;
}

.ah-name {
    color:#174d91 !important;
    font-weight:600;
    text-decoration:underline;
}

.ah-value {
    font-weight:600;
    font-size:13px;
}

.ah-present {color:#15803d;}
.ah-absent {color:#dc2626;}
.ah-late {color:#b45309;}
.ah-excused {color:#2563eb;}
.ah-not-recorded {color:#94a3b8;}
.ah-not-applicable {color:#94a3b8;}

.ah-empty {
    padding:18px;
    color:#64748b;
    background:#f8fafc;
    border-radius:8px;
    font-size:14px;
}

.ah-exceptions {
    margin-top:18px;
    font-size:13px;
    color:#64748b;
}

.ah-exceptions summary {
    cursor:pointer;
    font-weight:600;
}

@media(max-width:650px) {
    .ah-card {padding:12px;}
    .ah-filters {grid-template-columns:1fr;}
}
</style>

<section class="ah-card">

    <?php if ($accessDenied): ?>

        <p class="ah-empty" role="alert">
            This section is not assigned to your Faculty account.
        </p>

    <?php else: ?>

        <form class="ah-filters" method="get"
              action="attendance-history.php">

            <div>
                <label for="ah-semester">Semester</label>

                <select id="ah-semester" name="semester_ID"
                    onchange="this.form.elements.crn.value='';
                              this.form.submit();">

                    <?php foreach ($semesterOptions as $option): ?>

                        <option
                            value="<?= (int)$option['semester_ID'] ?>"
                            <?= (int)$option['semester_ID'] === $semesterId
                                ? 'selected' : '' ?>>

                            <?= e($option['semester_Name']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <div>
                <label for="ah-crn">Assigned Course</label>

                <select id="ah-crn" name="crn"
                        onchange="this.form.submit();"
                        <?= !$sections ? 'disabled' : '' ?>>

                    <?php if (!$sections): ?>
                        <option value="">No assigned courses</option>
                    <?php endif; ?>

                    <?php foreach ($sections as $item): ?>

                        <option
                            value="<?= (int)$item['CRN'] ?>"
                            <?= (int)$item['CRN'] === $crn
                                ? 'selected' : '' ?>>

                            <?= e($item['course_ID'] . ' — ' .
                                $item['course_Name'] .
                                ' (CRN ' . $item['CRN'] . ')' .
                                (!empty($item['has_demo_attendance'])
                                    ? ' · Demo attendance' : '') .
                                ((int)($item['is_Cancelled'] ?? 0)
                                    === 1 ? ' · Cancelled' : '')) ?>

                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

        </form>

        <?php if ($section === null): ?>

            <p class="ah-empty">
                No assigned course attendance history is available.
            </p>

        <?php else: ?>

            <div class="ah-course">

                <h3>
                    <?= e($section['course_ID'] . ' — ' .
                          $section['course_Name']) ?>
                </h3>

                <div class="ah-meta">
                    CRN <?= (int)$crn ?>

                    <?php if (isset($section['section_No'])): ?>
                        · Section <?= e((string)$section['section_No']) ?>
                    <?php endif; ?>

                    · <?= e($semesterName) ?>


                </div>

                <?php if (!empty($section['has_demo_attendance'])): ?>
                    <p class="ah-meta">Demo attendance sample · Read-only</p>
                <?php endif; ?>

                <?php if ($weeklyDates): ?>

                    <?php
                    $meetingLabels = [];

                    foreach ($weeklyDates as $meeting) {
                        $meetingLabels[] =
                            $meeting['start']->format('l') . ' ' .
                            $meeting['start']->format('g:i A') .
                            ' – ' .
                            $meeting['end']->format('g:i A') .
                            (!empty($meeting['is_makeup'])
                                ? ' (Make-up)' : '');
                    }
                    ?>

                    <div class="ah-meta">
                        <?= e(implode(' · ', $meetingLabels)) ?>
                    </div>

                <?php endif; ?>

            </div>

            <?php if ($selectedWeek === ''): ?>

                <p class="ah-empty">
                    No completed class meetings are available yet.
                </p>

            <?php else: ?>

                <div class="ah-week">

                    <?php if ($previousWeek !== null): ?>

                        <a class="ah-nav"
                           aria-label="Previous week"
                           href="<?= e($weekUrl($previousWeek)) ?>">
                            &#8249;
                        </a>

                    <?php else: ?>

                        <span class="ah-nav ah-nav-disabled"
                              aria-disabled="true">&#8249;</span>

                    <?php endif; ?>

                    <span class="ah-week-title">
                        <?= e($weekLabel) ?>
                    </span>

                    <?php if ($nextWeek !== null): ?>

                        <a class="ah-nav"
                           aria-label="Next week"
                           href="<?= e($weekUrl($nextWeek)) ?>">
                            &#8250;
                        </a>

                    <?php else: ?>

                        <span class="ah-nav ah-nav-disabled"
                              aria-disabled="true">&#8250;</span>

                    <?php endif; ?>

                </div>



                <div class="ah-scroll">

                    <table class="ah-table" data-as-ui-ready="1" data-ashford-enhanced="1">

                        <thead>
                            <tr>

                                <th scope="col">Student ID</th>
                                <th scope="col">Full Name</th>

                                <?php foreach ($weeklyDates as $date => $meeting): ?>

                                    <th scope="col" class="ah-date">


    <span class="ah-day">
        <?= e((new DateTimeImmutable($date, $tz))->format('l')) ?>
    </span>
    <span class="ah-date-label">
        <?= e((new DateTimeImmutable($date, $tz))->format('M j')) ?>
    </span>
    <span class="ah-date-label">
        <?php $savedCount = (int)($dateOptions[$date]['record_count'] ?? 0); ?>
        <?= $savedCount > 0 ? $savedCount . ' saved marks' : 'No saved marks' ?>
    </span>


                                    </th>

                                <?php endforeach; ?>

                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($weeklyStudents as $student): ?>

                                <?php $studentID = $student['id']; ?>

                                <tr>

                                    <td><?= $studentID ?></td>

                                    <td>

                                        <a class="ah-name"
                                           href="<?= e(url(
                                               'faculty/degree-audit.php?' .
                                               http_build_query([
                                                   'student_id' => $studentID,
                                                   'crn' => $crn,
                                                   'semester_id' => $semesterId
                                               ])
                                           )) ?>">

                                            <?= e($student['name']) ?>

                                        </a>
                                        <?php if ($currentEnrollmentIDs !== null
                                            && !isset($currentEnrollmentIDs[$studentID])
                                            && array_intersect($weeklyAttendance[$studentID] ?? [], $statusNames)): ?>
                                            <div class="ah-meta">No longer enrolled</div>
                                        <?php endif; ?>

                                    </td>

                                    <?php foreach ($weeklyDates as $date => $meeting): ?>

                                        <?php
                                        $status =
                                            $weeklyAttendance[$studentID][$date]
                                            ?? 'Not Applicable';

                                        $statusClass = strtolower(
                                            str_replace(' ', '-', $status)
                                        );
                                        ?>

                                        <td class="ah-date">


<span class="ah-indicator ah-<?= e($statusClass) ?>"
      role="img"
      aria-label="<?= e($status) ?>"
      title="<?= e($status) ?>">

    <?php if ($status === 'Present'): ?>
        <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M5 12l4 4L19 6"/>
        </svg>

    <?php elseif ($status === 'Absent'): ?>
        <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M6 6l12 12M18 6L6 18"/>
        </svg>

    <?php elseif ($status === 'Late'): ?>
        <svg viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="12" cy="12" r="9"/>
            <path d="M12 7v5l4 2"/>
        </svg>

    <?php elseif ($status === 'Excused'): ?>
        <svg viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="12" cy="12" r="9"/>
            <path d="M8 12l3 3 5-6"/>
        </svg>

    <?php else: ?>
        <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M7 12h10"/>
        </svg>
    <?php endif; ?>

</span>



                                        </td>

                                    <?php endforeach; ?>

                                </tr>

                            <?php endforeach; ?>

                            <?php if (!$weeklyStudents): ?>

                                <tr>
                                    <td colspan="<?= 2 + count($weeklyDates) ?>">
                                        No student records are available.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>
<div class="ah-legend">

    <span>
        <i class="ah-legend-icon ah-present">&#10003;</i>
        Present
    </span>

    <span>
        <i class="ah-legend-icon ah-absent">&#10005;</i>
        Absent
    </span>

    <span>
        <i class="ah-legend-icon ah-late">&#9719;</i>
        Late
    </span>

    <span>
        <i class="ah-legend-icon ah-excused">&#10003;</i>
        Excused
    </span>

    <span>
        <i class="ah-legend-icon ah-not-recorded">&#8212;</i>
        Not Recorded / Not Applicable
    </span>

    <span class="ah-legend-lock">
        <svg viewBox="0 0 24 24" aria-hidden="true">
            <rect x="5" y="11" width="14" height="10" rx="2"/>
            <path d="M8 11V7a4 4 0 0 1 8 0v4"/>
        </svg>
        Read-only records
    </span>

</div>

<?php if ($attendanceCorrectionRequests): ?>
    <section class="ah-card" aria-labelledby="attendance-correction-status-title">
        <h3 id="attendance-correction-status-title">Attendance correction requests</h3>
        <div class="ah-scroll"><table class="ah-table">
            <thead><tr><th>Student ID</th><th>Date</th><th>Change</th><th>Status</th><th>Admin note</th></tr></thead>
            <tbody><?php foreach ($attendanceCorrectionRequests as $request): ?>
                <tr>
                    <td><?= (int)$request['student_ID'] ?></td>
                    <td><?= e($request['attendance_Date']) ?></td>
                    <td><?= e($request['original_status']) ?> → <?= e($request['requested_status']) ?></td>
                    <td><?= e($request['status']) ?></td>
                    <td><?= e($request['review_notes'] ?: '—') ?></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    </section>
<?php endif; ?>


                </div>

            <?php endif; ?>

            <?php if ($exceptionRows): ?>

                <details class="ah-exceptions">

                    <summary>
                        Existing attendance calendar exceptions
                        (<?= count($exceptionRows) ?> records)
                    </summary>

                    <p>
                        These saved records are outside the verified
                        meeting calendar and are excluded from the grid.
                    </p>

                    <ul>

                        <?php foreach ($exceptionRows as $row): ?>

                            <li>
                                <?= e((string)$row['attendance_Date']) ?>
                                · ID <?= (int)$row['student_ID'] ?>
                                · <?= e((string)$row['Present_Absent']) ?>
                                · <?= e((string)$row['calendar_exception']) ?>
                            </li>

                        <?php endforeach; ?>

                    </ul>

                </details>

            <?php endif; ?>

        <?php endif; ?>

    <?php endif; ?>

</section>


<style id="attendance-history-simple">

.ah-card {
    padding: 14px !important;
    margin-bottom: 12px !important;
    border-radius: 8px !important;
}

.ah-filters {
    gap: 12px !important;
    margin-bottom: 12px !important;
}

.ah-filters select {
    height: 36px !important;
    font-size: 13px !important;
}

.ah-course {
    padding-top: 12px !important;
}

.ah-course h3 {
    font-size: 17px !important;
    margin-bottom: 4px !important;
}

.ah-meta {
    font-size: 12px !important;
    line-height: 1.5 !important;
}

.ah-week {
    padding: 6px 10px !important;
    margin: 12px 0 !important;
}

.ah-nav {
    height: 30px !important;
    min-width: 32px !important;
}

.ah-week-title {
    font-size: 14px !important;
}

.ah-table {
    width: 100% !important;
    table-layout: auto !important;
    border-collapse: collapse !important;
}

.ah-table th,
.ah-table td {
    padding: 6px 12px !important;
    height: 34px !important;
    font-size: 13px !important;
    line-height: 1.2 !important;
    vertical-align: middle !important;
    letter-spacing: normal !important;
}

.ah-table th {
    background: #eaf0f7 !important;
    color: #173b66 !important;
    text-transform: none !important;
}

.ah-table th::before,
.ah-table th::after {
    display: none !important;
    content: none !important;
}

.ah-table th:first-child {
    width: 15% !important;
}

.ah-table th:nth-child(2) {
    width: 35% !important;
}

.ah-table tbody tr:nth-child(even) {
    background: #f8fafc;
}

.ah-day,
.ah-date-label {
    display: block;
    text-align: center;
}

.ah-day {
    font-weight: 700;
}

.ah-date-label {
    font-size: 11px;
    font-weight: 400;
    margin-top: 3px;
    color: #64748b;
}

.ah-indicator {
    display: inline-flex !important;
    align-items: center;
    justify-content: center;
    width: 27px;
    height: 27px;
    border-radius: 5px;
    vertical-align: middle;
}

.ah-indicator svg,
.ah-legend-lock svg {
    width: 17px;
    height: 17px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2.4;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.ah-present {
    background: #e0f3e7 !important;
    color: #21834c !important;
}

.ah-absent {
    background: #fbe5e5 !important;
    color: #b92d32 !important;
}

.ah-late {
    background: #fff1d6 !important;
    color: #b45309 !important;
}

.ah-excused {
    background: #e0edff !important;
    color: #2563eb !important;
}

.ah-not-recorded,
.ah-not-applicable {
    background: #f1f5f9 !important;
    color: #64748b !important;
}

.ah-legend {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
    padding: 10px 12px;
    border-top: 1px solid #dce3ed;
    font-size: 11px;
    color: #475569;
}

.ah-legend span {
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.ah-legend-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 19px;
    height: 19px;
    border-radius: 4px;
    font-size: 13px;
    font-style: normal;
    font-weight: 700;
}

.ah-legend-lock {
    margin-left: auto;
}

.ah-card .as-ui-toolbar,
.ah-card .as-copy-crn {
    display: none !important;
}

</style>

<?php page_end(); ?>
