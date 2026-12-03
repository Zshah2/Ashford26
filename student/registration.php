<?php
declare(strict_types=1);
require_once '../config/database.php';
require_once '../includes/layout.php';
require_once '../includes/functions.php';
require_once '../includes/helpers.php';
require_role(['Student']);
$studentID = (int) $_SESSION['user_id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $crn = (int) ($_POST['crn'] ?? 0);
    require_once __DIR__ . '/registration_actions.php';
}
$semesterOptions = semester_sort_order(
    $pdo,
    "semester_Name IN ('Fall 2026', 'Spring 2027')"
) ?? [];
$semesterByName = [];
foreach ($semesterOptions as $option) {
    $semesterByName[(string) $option['semester_Name']] = (int) $option['semester_ID'];
}
$defaultSemesterID = $semesterByName['Fall 2026'] ?? current_registration_semester($pdo);
$requestedSemesterID = filter_var($_GET['semester'] ?? null, FILTER_VALIDATE_INT);
$validSemesterIDs = array_map(static fn($option) => (int) $option['semester_ID'], $semesterOptions);
$registrationNotice = $requestedSemesterID !== false && $requestedSemesterID !== null
    && in_array((int) $requestedSemesterID, $validSemesterIDs, true)
        ? (int) $requestedSemesterID
        : $defaultSemesterID;
$windowOpen = false;
$windowMessage = 'No registration semester is available.';
$dropWindowOpen = false;
$dropWindowMessage = 'Dropping is unavailable because no registration semester is selected.';
$semesterName = 'No semester available';
if ($registrationNotice !== null) {
    [$windowOpen, , $windowMessage] = registration_window_status($pdo, (int) $registrationNotice);
    [$dropWindowOpen, $dropWindowMessage] = drop_window_status($pdo, (int) $registrationNotice);
    $term = one($pdo, 'SELECT semester_Name FROM Semester WHERE semester_ID = ?', [(int) $registrationNotice]);
    $semesterName = $term['semester_Name'] ?? $semesterName;
}
$search = trim((string) ($_GET['search'] ?? ''));
$search = substr($search, 0, 100);
$department = trim((string) ($_GET['department'] ?? ''));
$department = substr($department, 0, 100);
$departments = all_rows($pdo, 'SELECT dept_ID, dept_Name FROM Department ORDER BY dept_Name') ?? [];

// ASHFORD_REG_FLEX_SEARCH_V1
$crnFilter = trim((string) ($_GET['crn_filter'] ?? ''));
$facultyFilter = trim((string) ($_GET['faculty'] ?? ''));
$seatsFilter = trim((string) ($_GET['seats'] ?? ''));
$levelFilter = trim((string) ($_GET['level'] ?? ''));
$dayFilter = trim((string) ($_GET['day'] ?? ''));
$timeFilter = trim((string) ($_GET['time'] ?? ''));
$eligibleOnlyRaw = $_GET['eligible_only'] ?? null;
$eligibleOnly = !array_key_exists('eligible_filter', $_GET)
	|| in_array(strtolower((string) $eligibleOnlyRaw), ['1', 'true', 'on', 'yes'], true);

$crnFilter = substr($crnFilter, 0, 30);
$facultyFilter = substr($facultyFilter, 0, 30);

if ($crnFilter !== '' && !ctype_digit($crnFilter)) {
    $crnFilter = '0';
}
if ($facultyFilter !== '' && !ctype_digit($facultyFilter)) {
    $facultyFilter = '0';
}
if (!in_array($seatsFilter, ['', 'open', 'full'], true)) {
    $seatsFilter = '';
}
if (!in_array($levelFilter, ['', 'Undergraduate', 'Graduate'], true)) {
    $levelFilter = '';
}
$validDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
if (!in_array($dayFilter, array_merge([''], $validDays), true)) {
    $dayFilter = '';
}
if (!in_array($timeFilter, ['', 'morning', 'afternoon', 'evening'], true)) {
    $timeFilter = '';
}
$dayOptions = all_rows($pdo, 'SELECT day_Of_Week FROM Day ORDER BY day_ID') ?? [];

$facultyOptions = all_rows(
    $pdo,
    'SELECT f.faculty_ID,
            COALESCE(NULLIF(TRIM(CONCAT(u.first_Name, CHAR(32), u.last_Name)),""),CONCAT("Faculty ",f.faculty_ID)) AS faculty_Name
     FROM Faculty f
     LEFT JOIN User u ON u.user_ID = f.faculty_ID
     ORDER BY u.last_Name, u.first_Name, f.faculty_ID'
) ?? [];

$sections = [];
if ($registrationNotice !== null) {
	$sql = 'SELECT c.course_ID, c.course_Name, c.course_Credits, c.course_Type, d.dept_Name,
	               cs.CRN, cs.section_No, cs.available_Seats, cs.time_Slot_ID, cs.time_Slot_ID_2,
                   COALESCE(l.avail_Seats, lab.no_Of_Workstations, 0) AS room_capacity,
                   (SELECT COUNT(*) FROM Enrollment seat_e
                    WHERE seat_e.CRN=cs.CRN AND seat_e.semester_ID=cs.semester_ID) AS actual_enrolled,
                   GREATEST(0, LEAST(10, COALESCE(l.avail_Seats, lab.no_Of_Workstations, 0)) -
                    (SELECT COUNT(*) FROM Enrollment seat_e
                     WHERE seat_e.CRN=cs.CRN AND seat_e.semester_ID=cs.semester_ID)) AS effective_seats,
                   cs.lecture_ID, cs.lab_ID,
                   CASE WHEN cs.lecture_ID IS NOT NULL AND cs.lab_ID IS NOT NULL THEN "Lecture / Lab"
                        WHEN cs.lab_ID IS NOT NULL THEN "Lab" ELSE "Lecture" END AS section_Type,
                   (SELECT GROUP_CONCAT(dy.day_Of_Week ORDER BY dy.day_ID SEPARATOR ", ")
                    FROM Time_Slot_Day tsd JOIN Day dy ON dy.day_ID = tsd.day_ID
                    WHERE tsd.time_Slot_ID = cs.time_Slot_ID) AS meeting_Days,
                   (SELECT MIN(p.start_Time) FROM Time_Slot_Period tsp
                    JOIN Period p ON p.period_ID = tsp.period_ID WHERE tsp.time_Slot_ID = cs.time_Slot_ID) AS meeting_Start,
                   (SELECT MAX(p.end_Time) FROM Time_Slot_Period tsp
                    JOIN Period p ON p.period_ID = tsp.period_ID WHERE tsp.time_Slot_ID = cs.time_Slot_ID) AS meeting_End,
	               (SELECT GROUP_CONCAT(dy.day_Of_Week ORDER BY dy.day_ID SEPARATOR ", ")
	                FROM Time_Slot_Day tsd JOIN Day dy ON dy.day_ID = tsd.day_ID
	                WHERE tsd.time_Slot_ID = cs.time_Slot_ID_2) AS meeting_Days_2,
	               (SELECT MIN(p.start_Time) FROM Time_Slot_Period tsp
	                JOIN Period p ON p.period_ID = tsp.period_ID WHERE tsp.time_Slot_ID = cs.time_Slot_ID_2) AS meeting_Start_2,
	               (SELECT MAX(p.end_Time) FROM Time_Slot_Period tsp
	                JOIN Period p ON p.period_ID = tsp.period_ID WHERE tsp.time_Slot_ID = cs.time_Slot_ID_2) AS meeting_End_2,
                   lr.room_Number AS lecture_Room_Number, lb.Bldg_Name AS lecture_Building_Name,
                   labr.room_Number AS lab_Room_Number, labb.Bldg_Name AS lab_Building_Name,
                   COALESCE(NULLIF(TRIM(CONCAT(u.first_Name, CHAR(32), u.last_Name)),""),CONCAT("Faculty ",cs.faculty_ID)) AS faculty_Name
            FROM Course_Section cs
            JOIN Course c ON c.course_ID = cs.course_ID
            JOIN Department d ON d.dept_ID = c.dept_ID
            LEFT JOIN Faculty f ON f.faculty_ID = cs.faculty_ID
            LEFT JOIN User u ON u.user_ID = f.faculty_ID
            LEFT JOIN Lecture l ON l.lecture_ID = cs.lecture_ID
            LEFT JOIN Lab lab ON lab.lab_ID = cs.lab_ID
            LEFT JOIN Room lr ON lr.room_ID = cs.lecture_ID
            LEFT JOIN Building lb ON lb.Bldg_ID = lr.Bldg_ID
            LEFT JOIN Room labr ON labr.room_ID = cs.lab_ID
            LEFT JOIN Building labb ON labb.Bldg_ID = labr.Bldg_ID
            WHERE cs.semester_ID = ? AND cs.is_Cancelled = 0';
    $params = [(int) $registrationNotice];
    if ($search !== '') {
        // Multiple course terms use OR logic.
        $terms = array_values(array_unique(array_filter(
            array_map('trim', explode(',', $search)),
            static fn($value) => $value !== ''
        )));

        $terms = array_slice($terms, 0, 10);
        $conditions = [];

        foreach ($terms as $term) {
            $conditions[] = '(c.course_Name LIKE ? OR c.course_ID LIKE ?)';
            $params[] = '%' . $term . '%';
            $params[] = '%' . $term . '%';
        }

        if ($conditions) {
            $sql .= ' AND (' . implode(' OR ', $conditions) . ')';
        }
    }
    if ($department !== '' && ctype_digit($department)) {
        $sql .= ' AND c.dept_ID = ?';
        $params[] = (int) $department;
    }

    if ($crnFilter !== '') {
        $sql .= ' AND cs.CRN = ?';
        $params[] = (int) $crnFilter;
    }

    if ($facultyFilter !== '') {
        $sql .= ' AND cs.faculty_ID = ?';
        $params[] = (int) $facultyFilter;
    }

    if ($seatsFilter === 'open') {
        $sql .= ' AND GREATEST(0, LEAST(10, COALESCE(l.avail_Seats, lab.no_Of_Workstations, 0)) -
            (SELECT COUNT(*) FROM Enrollment seat_e WHERE seat_e.CRN=cs.CRN AND seat_e.semester_ID=cs.semester_ID)) > 0';
    } elseif ($seatsFilter === 'full') {
        $sql .= ' AND GREATEST(0, LEAST(10, COALESCE(l.avail_Seats, lab.no_Of_Workstations, 0)) -
            (SELECT COUNT(*) FROM Enrollment seat_e WHERE seat_e.CRN=cs.CRN AND seat_e.semester_ID=cs.semester_ID)) <= 0';
    }

    if ($levelFilter !== '') {
        $sql .= ' AND c.course_Type = ?';
        $params[] = $levelFilter;
    }
    if ($dayFilter !== '') {
        $sql .= ' AND EXISTS (
            SELECT 1 FROM Time_Slot_Day filter_day
            JOIN Day filter_day_name ON filter_day_name.day_ID = filter_day.day_ID
		WHERE filter_day.time_Slot_ID IN (cs.time_Slot_ID,cs.time_Slot_ID_2) AND filter_day_name.day_Of_Week = ?
        )';
        $params[] = $dayFilter;
    }
    if ($timeFilter !== '') {
        $timeRange = [
            'morning' => ['00:00:00', '11:59:59'],
            'afternoon' => ['12:00:00', '16:59:59'],
            'evening' => ['17:00:00', '23:59:59'],
        ][$timeFilter];
        $sql .= ' AND EXISTS (
            SELECT 1 FROM Time_Slot_Period filter_period_slot
            JOIN Period filter_period ON filter_period.period_ID = filter_period_slot.period_ID
			WHERE filter_period_slot.time_Slot_ID IN (cs.time_Slot_ID,cs.time_Slot_ID_2)
              AND filter_period.start_Time >= ? AND filter_period.start_Time <= ?
        )';
        array_push($params, $timeRange[0], $timeRange[1]);
    }

    $sql .= ' ORDER BY c.course_ID, cs.section_No';
    $sections = all_rows($pdo, $sql, $params) ?? [];
}
$degreeEligibilityContext = student_degree_eligibility_context($pdo, $studentID);
$degreeEligibilityByCourse = [];
foreach ($sections as $section) {
	$courseID = (string) $section['course_ID'];
	$degreeEligibilityByCourse[$courseID] = student_degree_course_eligibility_from_context(
		$degreeEligibilityContext,
		$courseID,
		$section
	);
}
if ($eligibleOnly) {
	$sections = array_values(array_filter($sections, static function (array $section) use ($degreeEligibilityByCourse): bool {
		return !empty($degreeEligibilityByCourse[(string) $section['course_ID']]['eligible']);
	}));
}
$registrationSort = (string) ($_GET['sort'] ?? 'course');
if (!in_array($registrationSort, ['course', 'title', 'crn'], true)) $registrationSort = 'course';
$registrationDirection = strtolower((string) ($_GET['direction'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';
$registrationSortKeys = ['course' => 'course_ID', 'title' => 'course_Name', 'crn' => 'CRN'];
$sortKey = $registrationSortKeys[$registrationSort];
usort($sections, static function (array $a, array $b) use ($degreeEligibilityByCourse, $sortKey, $registrationDirection): int {
	$eligibleOrder = (int) !empty($degreeEligibilityByCourse[(string) $b['course_ID']]['eligible']) <=> (int) !empty($degreeEligibilityByCourse[(string) $a['course_ID']]['eligible']);
	if ($eligibleOrder !== 0) return $eligibleOrder;
	$comparison = is_numeric($a[$sortKey] ?? null) && is_numeric($b[$sortKey] ?? null)
		? ((float) $a[$sortKey] <=> (float) $b[$sortKey])
		: strnatcasecmp((string) ($a[$sortKey] ?? ''), (string) ($b[$sortKey] ?? ''));
	if ($registrationDirection === 'desc') $comparison *= -1;
	return $comparison !== 0 ? $comparison : ((int) $a['CRN'] <=> (int) $b['CRN']);
});
$totalAvailableSections = count($sections);
$sectionsPerPage = filter_var($_GET['per_page'] ?? 10, FILTER_VALIDATE_INT);
if (!in_array($sectionsPerPage, [10, 25, 50], true)) $sectionsPerPage = 10;
$totalRegistrationPages = max(1, (int) ceil($totalAvailableSections / $sectionsPerPage));
$registrationPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
$registrationPage = max(1, min($totalRegistrationPages, $registrationPage === false ? 1 : (int) $registrationPage));
$registrationPageUrl = static function (int $page) use ($sectionsPerPage): string {
	$query = $_GET;
	$query['page'] = $page;
	$query['per_page'] = $sectionsPerPage;
	return 'registration.php?' . http_build_query($query);
};
$sections = array_slice($sections, ($registrationPage - 1) * $sectionsPerPage, $sectionsPerPage);
$creditRow = $registrationNotice === null ? null : one($pdo,
    'SELECT COALESCE(SUM(c.course_Credits), 0) AS total FROM Enrollment en
     JOIN Course_Section cs ON cs.CRN = en.CRN AND cs.semester_ID = en.semester_ID
     JOIN Course c ON c.course_ID = cs.course_ID
     WHERE en.student_ID = ? AND en.semester_ID = ? AND cs.is_Cancelled = 0',
    [$studentID, (int) $registrationNotice]);
$registeredCredits = (int) ($creditRow['total'] ?? 0);
$creditLimit = student_credit_limit($pdo, $studentID);
$holdRow = one($pdo, 'SELECT COUNT(*) AS total FROM Student_Hold WHERE student_ID = ?', [$studentID]);
$holdCount = (int) ($holdRow['total'] ?? 0);
// ASHFORD_ADD_DROP_V1: Student's enrolled sections for this registration term.
$myRegisteredCourses = [];
if ($registrationNotice !== null) {
    $myRegisteredCourses = all_rows($pdo,
        'SELECT en.CRN, en.Grade, c.course_ID, c.course_Name, c.course_Credits,
				cs.section_No, cs.available_Seats, cs.time_Slot_ID, cs.time_Slot_ID_2, cs.lecture_ID, cs.lab_ID,
                CASE WHEN cs.lecture_ID IS NOT NULL AND cs.lab_ID IS NOT NULL THEN "Lecture / Lab"
                     WHEN cs.lab_ID IS NOT NULL THEN "Lab" ELSE "Lecture" END AS section_Type,
                (SELECT GROUP_CONCAT(dy.day_Of_Week ORDER BY dy.day_ID SEPARATOR ", ")
                 FROM Time_Slot_Day tsd JOIN Day dy ON dy.day_ID = tsd.day_ID
                 WHERE tsd.time_Slot_ID = cs.time_Slot_ID) AS meeting_Days,
                (SELECT MIN(p.start_Time) FROM Time_Slot_Period tsp
                 JOIN Period p ON p.period_ID = tsp.period_ID WHERE tsp.time_Slot_ID = cs.time_Slot_ID) AS meeting_Start,
                (SELECT MAX(p.end_Time) FROM Time_Slot_Period tsp
                 JOIN Period p ON p.period_ID = tsp.period_ID WHERE tsp.time_Slot_ID = cs.time_Slot_ID) AS meeting_End,
				(SELECT GROUP_CONCAT(dy.day_Of_Week ORDER BY dy.day_ID SEPARATOR ", ")
				 FROM Time_Slot_Day tsd JOIN Day dy ON dy.day_ID = tsd.day_ID
				 WHERE tsd.time_Slot_ID = cs.time_Slot_ID_2) AS meeting_Days_2,
				(SELECT MIN(p.start_Time) FROM Time_Slot_Period tsp
				 JOIN Period p ON p.period_ID = tsp.period_ID WHERE tsp.time_Slot_ID = cs.time_Slot_ID_2) AS meeting_Start_2,
				(SELECT MAX(p.end_Time) FROM Time_Slot_Period tsp
				 JOIN Period p ON p.period_ID = tsp.period_ID WHERE tsp.time_Slot_ID = cs.time_Slot_ID_2) AS meeting_End_2,
                lr.room_Number AS lecture_Room_Number, lb.Bldg_Name AS lecture_Building_Name,
                labr.room_Number AS lab_Room_Number, labb.Bldg_Name AS lab_Building_Name
         FROM Enrollment en
         JOIN Course_Section cs ON cs.CRN = en.CRN AND cs.semester_ID = en.semester_ID
         JOIN Course c ON c.course_ID = cs.course_ID
         LEFT JOIN Room lr ON lr.room_ID = cs.lecture_ID
         LEFT JOIN Building lb ON lb.Bldg_ID = lr.Bldg_ID
         LEFT JOIN Room labr ON labr.room_ID = cs.lab_ID
         LEFT JOIN Building labb ON labb.Bldg_ID = labr.Bldg_ID
         WHERE en.student_ID = ? AND en.semester_ID = ? AND cs.is_Cancelled = 0
         ORDER BY c.course_ID, cs.section_No',
        [$studentID, (int) $registrationNotice]) ?? [];
}
$myRegisteredCRNs = array_fill_keys(array_map(
    static fn($row) => (int) $row['CRN'], $myRegisteredCourses
), true);

// Prerequisites use the same configured AND/OR groups as server validation.
$sectionPrereqStatus = [];
if ($registrationNotice !== null && count($sections) > 0) {
	$prerequisiteTargetSemester = one(
		$pdo,
		'SELECT semester_Start, semester_Name FROM Semester WHERE semester_ID = ?',
		[(int) $registrationNotice]
	);
	$prerequisiteCache = [];
    foreach ($sections as $section) {
        $courseID = (string) $section['course_ID'];
		$prerequisiteCache[$courseID] ??= $prerequisiteTargetSemester
			? student_course_prerequisite_status($pdo, $studentID, $courseID, $prerequisiteTargetSemester)
			: ['has_prerequisites' => false, 'eligible' => false, 'unmet' => []];
		$prereqStatus = $prerequisiteCache[$courseID];
		$sectionPrereqStatus[(int) $section['CRN']] = [
			'hasPrereqs' => $prereqStatus['has_prerequisites'],
			'unmet' => $prereqStatus['unmet'],
			'eligible' => $prereqStatus['eligible'],
		];
    }
}

// Precompute overlaps against every registered interval. The UI warning uses
// the same shared-day interval rule as the server validator (not just equal
// time_Slot_ID values).
$registeredTimeSlots = [];
$sectionConflictByCRN = [];
if ($registrationNotice !== null && count($myRegisteredCourses) > 0) {
    $registeredCRNs = array_map(static fn($row) => (int) $row['CRN'], $myRegisteredCourses);
    $regPlaceholders = implode(',', array_fill(0, count($registeredCRNs), '?'));
    $registeredTimeSlots = all_rows(
        $pdo,
		"SELECT
				cs.CRN,
				tsd.time_Slot_ID,
                tsd.day_ID,
                d.day_Of_Week,
                p.start_Time,
                p.end_Time
			FROM Course_Section cs
			JOIN Time_Slot_Day tsd ON tsd.time_Slot_ID IN (cs.time_Slot_ID,cs.time_Slot_ID_2)
            JOIN Day d ON d.day_ID = tsd.day_ID
			JOIN Time_Slot_Period tsp ON tsp.time_Slot_ID = tsd.time_Slot_ID
            JOIN Period p ON p.period_ID = tsp.period_ID
            WHERE cs.CRN IN ($regPlaceholders)
            ORDER BY d.day_ID, p.start_Time",
        $registeredCRNs
    ) ?? [];
}
if ($registeredTimeSlots !== [] && $sections !== []) {
		$timeSlotIDs = [];
		foreach ($sections as $section) foreach ([(int) ($section['time_Slot_ID'] ?? 0), (int) ($section['time_Slot_ID_2'] ?? 0)] as $slotID) if ($slotID > 0) $timeSlotIDs[$slotID] = $slotID;
		$timeSlotIDs = array_values($timeSlotIDs);
	if ($timeSlotIDs !== []) {
		$marks = implode(',', array_fill(0, count($timeSlotIDs), '?'));
		$availableIntervals = all_rows(
			$pdo,
			"SELECT tsd.time_Slot_ID,d.day_Of_Week,p.start_Time,p.end_Time
			 FROM Time_Slot_Day tsd JOIN Day d ON d.day_ID=tsd.day_ID
			 JOIN Time_Slot_Period tsp ON tsp.time_Slot_ID=tsd.time_Slot_ID
			 JOIN Period p ON p.period_ID=tsp.period_ID
			 WHERE tsd.time_Slot_ID IN ($marks)
			 ORDER BY tsd.time_Slot_ID,d.day_ID,p.start_Time",
			$timeSlotIDs
		);
		$intervalsBySlot = [];
		foreach ($availableIntervals as $row) {
			$intervalsBySlot[(int) $row['time_Slot_ID']][] = $row;
		}
		foreach ($sections as $candidate) {
			$targetCRN = (int) $candidate['CRN'];
			$candidateIntervals = array_merge(
				$intervalsBySlot[(int) $candidate['time_Slot_ID']] ?? [],
				$intervalsBySlot[(int) ($candidate['time_Slot_ID_2'] ?? 0)] ?? []
			);
			foreach ($registeredTimeSlots as $registered) {
				if ((int) $registered['CRN'] === $targetCRN) continue;
				foreach ($candidateIntervals as $interval) {
					$sameDay = (string) $interval['day_Of_Week'] === (string) $registered['day_Of_Week'];
					$overlaps = (string) $registered['start_Time'] < (string) $interval['end_Time']
						&& (string) $interval['start_Time'] < (string) $registered['end_Time'];
					if ($sameDay && $overlaps) {
						$sectionConflictByCRN[$targetCRN] = (string) $registered['CRN'];
						break 2;
					}
				}
			}
		}
	}
}

// Waitlist status for each section.
$waitlistStatus = [];
if ($registrationNotice !== null && count($sections) > 0) {
    $crns = array_map(static fn($row) => (int) $row['CRN'], $sections);
    $placeholders = implode(',', array_fill(0, count($crns), '?'));
    $waitlistRows = all_rows(
        $pdo,
        "SELECT
                CRN,
                COUNT(*) AS waitlist_count,
                MAX(position) AS max_position
            FROM Waitlist
            WHERE CRN IN ($placeholders)
                AND semester_ID = ?
                AND enrolled_At IS NULL
            GROUP BY CRN",
        array_merge($crns, [(int) $registrationNotice])
    ) ?? [];
    foreach ($waitlistRows as $row) {
        $waitlistStatus[(int) $row['CRN']] = [
            'count' => (int) $row['waitlist_count'],
            'max_position' => (int) $row['max_position'],
        ];
    }
    // Check if student is already waitlisted for any section
    $studentWaitlist = all_rows(
        $pdo,
        'SELECT CRN,position FROM Waitlist WHERE student_ID = ? AND semester_ID = ? AND enrolled_At IS NULL',
        [$studentID, (int) $registrationNotice]
    ) ?? [];
    $studentWaitlistedCRNs = array_map(static fn($row) => (int) $row['CRN'], $studentWaitlist);
    $studentWaitlistPositions = array_column($studentWaitlist, 'position', 'CRN');
} else {
    $studentWaitlistedCRNs = [];
    $studentWaitlistPositions = [];
}

page_start('Course Registration', 'Student', 'registration.php');
flash();
require_once __DIR__ . '/../includes/demo_schedule_notice.php';
demo_schedule_notice((int) ($registrationNotice ?? 0));
require __DIR__ . '/partials/registration_view.php';
page_end();
