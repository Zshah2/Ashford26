<?php

declare(strict_types=1);

require_once '../config/database.php';
require_once '../includes/layout.php';
require_once '../includes/functions.php';
require_once '../includes/helpers.php';
require_once '../includes/functions/faculty_operational.php';
require_once '../includes/functions/faculty_teaching_load.php';

require_role(['Faculty']);

$facultyID = (int) $_SESSION['user_id'];
$semesterOptions = [];
$semesterById = [];
$faculty = null;
$departments = [];
$sections = [];
$cancelledSections = [];
$workload = ['teaching_credits' => null, 'assigned_sections' => 0, 'employment_type' => 'Unknown'];
$enrolledStudentCount = 0;
$enrollmentCountsByCRN = [];
$roomsByCRN = [];
$selectedSemesterID = null;
$selectedSemesterName = '';
$scheduleError = false;

try {
	// Resolve the two current semester IDs from their names, not seed values.
	$semesterOptions = semester_sort_order(
		$pdo,
		"semester_Name IN ('Fall 2026', 'Spring 2027')"
	);
	$fallbackSemesterID = 0;
	foreach ($semesterOptions as $option) {
		$optionID = (int) $option['semester_ID'];
		$semesterById[$optionID] = $option;
		if ((string) $option['semester_Name'] === 'Fall 2026') $fallbackSemesterID = $optionID;
	}

	$requestedSemesterID = filter_var(
		$_GET['semester'] ?? null,
		FILTER_VALIDATE_INT
	);
	$selectedSemesterID = is_int($requestedSemesterID)
		&& isset($semesterById[$requestedSemesterID])
		? $requestedSemesterID
		: ($fallbackSemesterID ?: (isset($semesterOptions[0]) ? (int) $semesterOptions[0]['semester_ID'] : null));
	$selectedSemesterName = $selectedSemesterID !== null
		? (string) $semesterById[$selectedSemesterID]['semester_Name']
		: '';

	$faculty = one(
		$pdo,
		"SELECT f.faculty_ID,
		        u.first_Name, u.middle_Name, u.last_Name
		 FROM Faculty f
		 JOIN User u ON u.user_ID = f.faculty_ID
		 WHERE f.faculty_ID = ? AND u.user_Type = 'Faculty'",
		[$facultyID]
	);

	if ($faculty !== null) {
		$operationalFaculty = faculty_operational_information($pdo, $facultyID, (int) $selectedSemesterID);
$departments = $operationalFaculty['departments'] ?? [];
	}

	if ($selectedSemesterID !== null && $faculty !== null) {
		$sections = faculty_teaching_sections($pdo, $facultyID, $selectedSemesterID);

		$workload = faculty_teaching_workload_summary($sections);

		$enrollmentRows = all_rows(
			$pdo,
			"SELECT cs.CRN,
			        COUNT(DISTINCT e.student_ID) AS enrolled_count
			 FROM Course_Section cs
			 LEFT JOIN Enrollment e
			   ON e.CRN = cs.CRN
			  AND e.semester_ID = cs.semester_ID
			 WHERE cs.faculty_ID = ?
			   AND cs.semester_ID = ?
			   AND cs.is_Cancelled = 0
			 GROUP BY cs.CRN",
			[$facultyID, $selectedSemesterID]
		);
		foreach ($enrollmentRows as $row) {
			$enrollmentCountsByCRN[(int) $row['CRN']] = (int) $row['enrolled_count'];
		}

		$studentCountRow = one(
			$pdo,
			"SELECT COUNT(DISTINCT e.student_ID) AS enrolled_students
			 FROM Course_Section cs
			 JOIN Enrollment e
			   ON e.CRN = cs.CRN
			  AND e.semester_ID = cs.semester_ID
			 WHERE cs.faculty_ID = ?
			   AND cs.semester_ID = ?
			   AND cs.is_Cancelled = 0",
			[$facultyID, $selectedSemesterID]
		);
		$enrolledStudentCount = (int) ($studentCountRow['enrolled_students'] ?? 0);

		$roomRows = all_rows(
			$pdo,
			"SELECT cs.CRN,
			        CONCAT_WS(' ', NULLIF(lb.Bldg_Name, ''), NULLIF(lr.room_Number, '')) AS lecture_room,
        lb.Bldg_Name AS lecture_building,
        lr.room_Number AS lecture_number,
        lab_building.Bldg_Name AS lab_building_name,
        lab_room.room_Number AS lab_number,
			        CONCAT_WS(' ', NULLIF(lab_building.Bldg_Name, ''), NULLIF(lab_room.room_Number, '')) AS lab_room
			 FROM Course_Section cs
			 LEFT JOIN Lecture lecture ON lecture.lecture_ID = cs.lecture_ID
			 LEFT JOIN Room lr ON lr.room_ID = lecture.lecture_ID
			 LEFT JOIN Building lb ON lb.Bldg_ID = lr.Bldg_ID
			 LEFT JOIN Lab lab ON lab.lab_ID = cs.lab_ID
			 LEFT JOIN Room lab_room ON lab_room.room_ID = lab.lab_ID
			 LEFT JOIN Building lab_building ON lab_building.Bldg_ID = lab_room.Bldg_ID
			 WHERE cs.faculty_ID = ?
			   AND cs.semester_ID = ?
			   AND cs.is_Cancelled = 0",
			[$facultyID, $selectedSemesterID]
		);
		foreach ($roomRows as $row) {
        $buildingByCRN[(int)$row['CRN']] = array_values(
            array_unique(array_filter([
                $row['lecture_building'] ?? '',
                $row['lab_building_name'] ?? ''
            ]))
        );

        $roomNumberByCRN[(int)$row['CRN']] = array_values(
            array_unique(array_filter([
                $row['lecture_number'] ?? '',
                $row['lab_number'] ?? ''
            ]))
        );

			$locations = [];
			$lectureRoom = trim((string) ($row['lecture_room'] ?? ''));
			$labRoom = trim((string) ($row['lab_room'] ?? ''));
			if ($lectureRoom !== '') {
				$locations[] = 'Lecture: ' . $lectureRoom;
			}
			if ($labRoom !== '') {
				$locations[] = 'Lab: ' . $labRoom;
			}
			$roomsByCRN[(int) $row['CRN']] = $locations
				? implode(' · ', array_unique($locations))
				: 'Not listed';
		}
	}
} catch (Throwable $error) {
	$scheduleError = true;
	error_log('Faculty My Schedule load failed: ' . $error->getMessage());
}

$facultyName = $faculty !== null
	? trim(implode(' ', array_filter([
		(string) ($faculty['first_Name'] ?? ''),
		(string) ($faculty['middle_Name'] ?? ''),
		(string) ($faculty['last_Name'] ?? ''),
	], static fn(string $part): bool => $part !== '')))
	: '';
$operationalFaculty = faculty_operational_information($pdo, $facultyID, (int) $selectedSemesterID);
$facultyStatus = $operationalFaculty['faculty_Type'] ?? 'Unknown';


page_start('My Schedule', 'Faculty', 'schedule.php');

require_once __DIR__ . '/../includes/demo_schedule_notice.php';
demo_schedule_notice((int) ($selectedSemesterID ?? 0));
?>

<style>
.content:has(.faculty-my-schedule) > h1 {
    display: none;
}

.faculty-my-schedule {
    width: 100%;
    min-width: 0;
    color: #142e50;
}

.fms-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 14px;
    flex-wrap: wrap;
}

.fms-header h1 {
    margin: 0;
    font-size: 26px;
    color: #142e50;
}

.fms-semester {
    display: flex;
    align-items: center;
    gap: 10px;
}

.fms-semester select {
    min-width: 190px;
    height: 36px;
    padding: 5px 10px;
    border: 1px solid #b8c8db;
    border-radius: 6px;
    background: white;
}

.fms-summary {
    display: grid;
    grid-template-columns: repeat(4,minmax(0,1fr));
    background: white;
    border: 1px solid #cbd8e7;
    border-radius: 8px;
    margin-bottom: 14px;
    padding: 12px 0;
}

.fms-stat {
    padding: 2px 18px;
    border-right: 1px solid #dce5ef;
}

.fms-stat:last-child {
    border-right: 0;
}

.fms-label {
    color: #596b81;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 5px;
}

.fms-value {
    font-size: 21px;
    font-weight: 750;
    color: #142e50;
}

.fms-panel {
    background: white;
    border: 1px solid #cbd8e7;
    border-radius: 8px;
    overflow: hidden;
}

.fms-heading {
    background: #102b4e;
    color: white !important;
    padding: 10px 14px;
    font-size: 15px;
    font-weight: 700;
    margin: 0;
}

.fms-scroll {
    overflow-x: auto;
    width: 100%;
}

.faculty-my-schedule .fms-table {
    width: 100% !important;
    min-width: 1000px !important;
    table-layout: auto !important;
    border-collapse: collapse;
    font-size: 13px !important;
}

.faculty-my-schedule .fms-table th,
.faculty-my-schedule .fms-table td {
    padding: 7px 8px !important;
    line-height: 1.3 !important;
    vertical-align: middle !important;
    text-align: left;
    border-bottom: 1px solid #dce5ef;
    letter-spacing: normal !important;
    word-break: normal !important;
}

.faculty-my-schedule .fms-table th {
    background: #e8eff7;
    color: #142e50;
    font-size: 12px !important;
    text-transform: none !important;
    white-space: nowrap !important;
}

.fms-table th::after,
.fms-table th::before {
    display: none !important;
    content: none !important;
}

.fms-table tbody tr:nth-child(even) {
    background: #f5f8fc;
}

.fms-table tbody tr:hover {
    background: #edf4fc;
}

.fms-table .fms-number {
    text-align: center !important;
    white-space: nowrap;
}

.fms-table .fms-building {
    min-width: 140px;
    max-width: 210px;
    white-space: normal !important;
}

.fms-table .fms-course-name {
    min-width: 160px;
    white-space: normal !important;
}

.fms-table .fms-time {
    white-space: nowrap !important;
}

.fms-table .fms-days {
    min-width: 120px;
}

.faculty-my-schedule .fms-course-link {
    color: #1758a5 !important;
    text-decoration: none;
    font-weight: 600;
}

.faculty-my-schedule .fms-course-link:hover,
.faculty-my-schedule .fms-course-link:focus-visible {
    text-decoration: underline;
}

.faculty-my-schedule .as-ui-toolbar,
.faculty-my-schedule .as-copy-crn {
    display: none !important;
}

.fms-empty {
    padding: 18px;
    margin: 0;
    color: #596b81;
}

@media (max-width: 700px) {
    .fms-summary {
        grid-template-columns: repeat(2,minmax(0,1fr));
        row-gap: 14px;
    }

    .fms-stat:nth-child(2) {
        border-right: 0;
    }
}
</style>

<div class="faculty-my-schedule">

    <header class="fms-header">
        <h1>My Schedule</h1>

        <?php if ($semesterOptions): ?>
        <form method="get"
              class="fms-semester"
              action="<?= e(url('faculty/schedule.php')) ?>">

            <label for="fms-semester">
                <strong>Semester</strong>
            </label>

            <select id="fms-semester"
                    name="semester"
                    onchange="this.form.submit()">

                <?php foreach ($semesterOptions as $option): ?>

                <option
                    value="<?= (int)$option['semester_ID'] ?>"
                    <?= (int)$option['semester_ID'] === $selectedSemesterID ? 'selected' : '' ?>>

                    <?= e($option['semester_Name']) ?>

                </option>

                <?php endforeach; ?>

            </select>
        </form>
        <?php endif; ?>
    </header>

    <?php if ($scheduleError): ?>

        <section class="fms-panel" role="alert">
            <p class="fms-empty">
                Your schedule could not be loaded.
                Please refresh the page.
            </p>
        </section>

    <?php elseif ($faculty === null || $selectedSemesterID === null): ?>

        <section class="fms-panel">
            <p class="fms-empty">
                Faculty schedule information is unavailable.
            </p>
        </section>

    <?php else: ?>

    <section class="fms-summary"
             aria-label="Semester teaching summary">

        <div class="fms-stat">
            <div class="fms-label">Faculty Status</div>
            <div class="fms-value"><?= e($facultyStatus) ?></div>
        </div>

        <div class="fms-stat">
            <div class="fms-label">Teaching Credits</div>
            <div class="fms-value">
                <?= $workload['teaching_credits'] === null
                    ? 'Unknown'
                    : (int)$workload['teaching_credits'] ?>
            </div>
        </div>

        <div class="fms-stat">
            <div class="fms-label">Active Sections</div>
            <div class="fms-value">
                <?= (int)$workload['assigned_sections'] ?>
            </div>
        </div>

        <div class="fms-stat">
            <div class="fms-label">Enrolled Students</div>
            <div class="fms-value">
                <?= (int)$enrolledStudentCount ?>
            </div>
        </div>

    </section>

    <section class="fms-panel">

        <h2 class="fms-heading">
            My Active Sections — <?= e($selectedSemesterName) ?>
        </h2>

        <?php if ($sections): ?>

        <div class="fms-scroll">

            <table class="fms-table"
                   data-as-ui-ready="1"
                   data-ashford-enhanced="1">

                <thead>
                    <tr>
                        <th scope="col">CRN</th>
                        <th scope="col">Course ID</th>
                        <th scope="col">Course Name</th>
                        <th scope="col" class="fms-number">Section</th>
                        <th scope="col" class="fms-number">Credits</th>
                        <th scope="col">Building</th>
                        <th scope="col" class="fms-number">Room</th>
                        <th scope="col">Days</th>
                        <th scope="col">Meeting Time</th>
                        <th scope="col" class="fms-number">Enrolled</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($sections as $section): ?>

                    <?php
                    $crn = (int)$section['CRN'];

                    $rosterUrl = url(
                        'faculty/rosters.php?term=' .
                        $selectedSemesterID .
                        '&crn=' . $crn
                    );

                    $meeting = (string)(
                        $section['meeting_Schedule'] ?? ''
                    );

                    $dayNames = [
                        'Mon' => 'Monday',
                        'Tue' => 'Tuesday',
                        'Wed' => 'Wednesday',
                        'Thu' => 'Thursday',
                        'Fri' => 'Friday',
                        'Sat' => 'Saturday',
                        'Sun' => 'Sunday'
                    ];

                    $meeting = preg_replace_callback(
                        '/\b(Mon|Tue|Wed|Thu|Fri|Sat|Sun)\b/i',
                        static function ($m) use ($dayNames) {
                            return $dayNames[ucfirst(strtolower($m[0]))];
                        },
                        $meeting
                    );

                    $days = '—';
                    $time = $meeting ?: 'To be announced';

                    // Separate days and time for a single meeting.
                    // Preserve combined schedules with multiple intervals.
                    if (preg_match(
                        '/^([A-Za-z,\s\/]+)\s+(\d.*)$/u',
                        $meeting,
                        $matches
                    ) && !preg_match(
                        '/\b(Monday|Tuesday|Wednesday|Thursday|Friday|Saturday|Sunday)\b/',
                        $matches[2]
                    )) {
                        $days = preg_replace(
                            '/\s*[,\/]\s*/',
                            ' / ',
                            trim($matches[1])
                        );

                        $time = trim($matches[2]);
                    }

                    $building = implode(
                        ' / ',
                        $buildingByCRN[$crn] ?? []
                    ) ?: 'Not listed';

                    $room = implode(
                        ' / ',
                        $roomNumberByCRN[$crn] ?? []
                    ) ?: '—';
                    ?>

                    <tr>
                        <td>
                            <a class="fms-course-link"
                               href="<?= e($rosterUrl) ?>">
                                <?= $crn ?>
                            </a>
                        </td>

                        <td>
                            <a class="fms-course-link"
                               href="<?= e($rosterUrl) ?>">
                                <?= e($section['course_ID']) ?>
                            </a>
                        </td>

                        <td class="fms-course-name">
                            <a class="fms-course-link"
                               href="<?= e($rosterUrl) ?>">
                                <?= e($section['course_Name']) ?>
                            </a>
                        </td>

                        <td class="fms-number">
                            <?= e($section['section_No']) ?>
                        </td>

                        <td class="fms-number">
                            <?= (int)$section['course_Credits'] ?>
                        </td>

                        <td class="fms-building">
                            <?= e($building) ?>
                        </td>

                        <td class="fms-number">
                            <?= e($room) ?>
                        </td>

                        <td class="fms-days">
                            <?= e($days) ?>
                        </td>

                        <td class="fms-time">
                            <?= e($time) ?>
                        </td>

                        <td class="fms-number">
                            <?= (int)($enrollmentCountsByCRN[$crn] ?? 0) ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

                </tbody>
            </table>
        </div>

        <?php else: ?>

            <p class="fms-empty">
                No active teaching sections assigned for this semester.
            </p>

        <?php endif; ?>

    </section>

    <?php endif; ?>

</div>

<?php page_end(); ?>
