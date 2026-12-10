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

// Include the current terms and terms with this faculty member's historical
// assignments. Historical rosters are displayed read-only below.
$semesterOptions = semester_sort_order(
    $pdo,
    "semester_Name IN ('Fall 2026', 'Spring 2027')
     OR (semester_Name IN ('Fall 2024', 'Spring 2025')
         AND EXISTS (SELECT 1 FROM Faculty_Roster_History fh
                     WHERE fh.faculty_ID=? AND fh.semester_ID=Semester.semester_ID))",
    [$facultyID]
);
$semesterOptionsById = [];
foreach ($semesterOptions as $option) {
    $semesterOptionsById[(int)$option['semester_ID']] = $option;
}

$termParam = trim((string)($_GET['term'] ?? ''));
$legacyTermNames = [
    'fall' => 'Fall 2026',
    'spring' => 'Spring 2027',
];
$semesterId = 0;
if (ctype_digit($termParam) && isset($semesterOptionsById[(int)$termParam])) {
    $semesterId = (int)$termParam;
} elseif (isset($legacyTermNames[strtolower($termParam)])) {
    $legacyName = $legacyTermNames[strtolower($termParam)];
    foreach ($semesterOptions as $option) {
        if ($option['semester_Name'] === $legacyName) {
            $semesterId = (int)$option['semester_ID'];
            break;
        }
    }
}
if ($semesterId === 0 && $semesterOptions) {
    // Retain Fall 2026 as the original default when it is assigned here.
    foreach ($semesterOptions as $option) {
        if ($option['semester_Name'] === 'Fall 2026') {
            $semesterId = (int)$option['semester_ID'];
            break;
        }
    }
    $semesterId = $semesterId ?: (int)$semesterOptions[0]['semester_ID'];
}
$semesterName = $semesterOptionsById[$semesterId]['semester_Name'] ?? '';
$semester = (string)$semesterId;
$isHistoricalSemester = $semesterName !== ''
    && !in_array($semesterName, ['Fall 2026', 'Spring 2027'], true);
$rosterWorkload = null;
if (in_array($semesterName, ['Fall 2026', 'Spring 2027'], true)) {
    $rosterSectionsForWorkload = faculty_teaching_sections($pdo, $facultyID, $semesterId);
    $rosterWorkload = faculty_teaching_workload_summary($rosterSectionsForWorkload);
}
$operationalFaculty = faculty_operational_information($pdo, $facultyID, (int) $semesterId);
$rosterFacultyStatus = $operationalFaculty['faculty_Type'] ?? 'Unknown';

$sections = [];
$roster = [];
$attendanceHistory = [];
$crn = 0;
$selectedSection = null;

if ($isHistoricalSemester) {
	$sections = faculty_teaching_history_sections($pdo, $facultyID, $semesterId, true);
} else {
	$sections = faculty_teaching_sections($pdo, $facultyID, $semesterId);
}

$allowedCRNs = array_map(
    static fn(array $s): int => (int)$s['CRN'],
    $sections
);

$requested = filter_input(INPUT_GET, 'crn', FILTER_VALIDATE_INT);
$crn = $requested && in_array($requested, $allowedCRNs, true)
    ? $requested : ($allowedCRNs[0] ?? 0);

foreach ($sections as $section) {
    if ((int)$section['CRN'] === $crn) {
        $selectedSection = $section;
        break;
    }
}

if ($crn > 0) {
    if ($isHistoricalSemester) {
        $roster = all_rows($pdo,
            "SELECT
                h.student_ID,
                dg.midterm_grade AS midterm_Grade,
                h.Grade,
                dg.final_grade AS final_Grade,
                NULL AS overall_Grade,
                NULL AS midterm_is_Published,
                NULL AS final_is_Published,
                NULL AS overall_is_Published,
                NULL AS legacy_midterm_Grade,
                NULL AS legacy_Grade,
                h.Grade AS protected_history_Grade,
                u.first_Name,
                u.last_Name,
                l.user_Email,
                st.major_ID,
                st.student_Year,
                st.student_Type,
                0 AS present_count,
                0 AS absent_count,
                0 AS record_count
             FROM Faculty_Roster_History fh
             JOIN Student_History h
               ON h.CRN = fh.CRN AND h.semester_ID = fh.semester_ID
              AND h.course_ID = fh.course_ID
             LEFT JOIN Archived_Demo_Grade dg ON dg.student_ID=h.student_ID
              AND dg.CRN=h.CRN AND dg.semester_ID=h.semester_ID
             JOIN User u ON u.user_ID = h.student_ID
             LEFT JOIN Login l ON l.user_ID = h.student_ID
             LEFT JOIN Student st ON st.student_ID = h.student_ID
             WHERE fh.faculty_ID = ? AND fh.CRN = ? AND fh.semester_ID = ?
               AND (fh.is_demo_access = 0 OR dg.student_ID IS NOT NULL)
             ORDER BY CAST(h.student_ID AS UNSIGNED) ASC, h.student_ID ASC",
            [$facultyID, $crn, $semesterId]
        );
    } else {
        $roster = all_rows($pdo,
            "SELECT
                e.student_ID,
				 mg.midterm_Grade, mg.is_Published AS midterm_is_Published,
				 fg.final_Grade, fg.is_Published AS final_is_Published,
				 og.overall_Grade, og.is_Published AS overall_is_Published,
				 e.midterm_Grade AS legacy_midterm_Grade, e.Grade AS legacy_Grade,
				 sh.Grade AS protected_history_Grade,
                u.first_Name,
                u.last_Name,
                l.user_Email,
                st.major_ID,
                st.student_Year,
                st.student_Type,
                COALESCE(a.present_count, 0) AS present_count,
                COALESCE(a.absent_count, 0) AS absent_count,
                COALESCE(a.record_count, 0) AS record_count
             FROM Enrollment e
             JOIN User u ON u.user_ID = e.student_ID
             LEFT JOIN Login l ON l.user_ID = e.student_ID
             LEFT JOIN Student st ON st.student_ID = e.student_ID
             JOIN Course_Section cs
               ON cs.CRN = e.CRN AND cs.semester_ID = e.semester_ID
             JOIN Semester sem ON sem.semester_ID = cs.semester_ID
             LEFT JOIN Midterm_Grade mg ON mg.student_ID=e.student_ID AND mg.CRN=e.CRN
             LEFT JOIN Final_Grade fg ON fg.student_ID=e.student_ID AND fg.CRN=e.CRN
             LEFT JOIN Overall_Grade og ON og.student_ID=e.student_ID AND og.CRN=e.CRN
             LEFT JOIN Student_History sh ON sh.student_ID=e.student_ID AND sh.CRN=e.CRN AND sh.semester_ID=e.semester_ID
             LEFT JOIN (
                SELECT student_ID, CRN,
                    SUM(CASE WHEN Present_Absent = 'Present' THEN 1 ELSE 0 END)
                        AS present_count,
                    SUM(CASE WHEN Present_Absent = 'Absent' THEN 1 ELSE 0 END)
                        AS absent_count,
                    COUNT(*) AS record_count
                FROM Attendance
                WHERE attendance_Date <= CURDATE()
                GROUP BY student_ID, CRN
             ) a ON a.student_ID = e.student_ID AND a.CRN = e.CRN
             WHERE e.CRN = ?
               AND cs.faculty_ID = ?
               AND sem.semester_ID = ?
               AND e.semester_ID = cs.semester_ID
               AND cs.is_Cancelled = 0
             ORDER BY e.student_ID ASC",
            [$crn, $facultyID, $semesterId]
        );
    }

    $historyRows = $isHistoricalSemester ? [] : all_rows($pdo,
            "SELECT a.student_ID, a.attendance_Date, a.Present_Absent
             FROM Attendance a
             JOIN Enrollment e
               ON e.student_ID = a.student_ID AND e.CRN = a.CRN
             JOIN Course_Section cs
               ON cs.CRN = e.CRN AND cs.semester_ID = e.semester_ID
             JOIN Semester s ON s.semester_ID = cs.semester_ID
             WHERE a.CRN = ?
               AND cs.faculty_ID = ?
               AND s.semester_ID = ?
               AND cs.is_Cancelled = 0
               AND a.attendance_Date <= CURDATE()
             ORDER BY a.attendance_Date DESC",
            [$crn, $facultyID, $semesterId]
        );

    foreach ($historyRows as $entry) {
        $attendanceHistory[(int)$entry['student_ID']][] = $entry;
    }
}

$totalStudents = count($roster);
$gradesPosted = 0;
$midtermPosted = 0;
$totalPresent = 0;
$totalRecorded = 0;
$gradeWindowByStudent = [];
$gradeRequestsByStudent = [];
$pendingGradeComponents = [];
$gradeWindowOpenForAny = false;
$midtermPublishAvailable = false;
$finalPublishAvailable = false;
$correctionWindow = $isHistoricalSemester
	? [false, 'Historical grade records are read-only.']
	: faculty_grade_request_window_status($pdo, $crn);
$finalGradeWindow = $isHistoricalSemester
	? [false, 'Historical grades are read-only.']
	: final_grade_window_status($pdo, $semesterId);

foreach ($roster as $student) {
    if ((int)($student['final_is_Published'] ?? 0) === 1 && trim((string)($student['final_Grade'] ?? '')) !== '') {
        $gradesPosted++;
    }
    if ((int)($student['midterm_is_Published'] ?? 0) === 1 && trim((string)($student['midterm_Grade'] ?? '')) !== '') {
        $midtermPosted++;
    }
    $totalPresent += (int)$student['present_count'];
    $totalRecorded += (int)$student['record_count'];
    if (!$isHistoricalSemester) {
		[$canMidterm, $midtermMessage] = grade_component_submission_status($pdo, (int)$student['student_ID'], $crn, 'midterm');
		[$canFinal, $finalMessage] = grade_component_submission_status($pdo, (int)$student['student_ID'], $crn, 'final');
        $gradeWindowByStudent[(int)$student['student_ID']] = [
			'allowed' => $canMidterm || $canFinal,
			'midterm_allowed' => $canMidterm,
			'midterm_message' => $midtermMessage,
			'final_allowed' => $canFinal,
			'final_message' => $finalMessage,
            'correction_allowed' => $correctionWindow[0],
            'correction_message' => $correctionWindow[1],
        ];
        $hasProtectedLegacy = trim((string)($student['legacy_Grade'] ?? '')) !== ''
            || trim((string)($student['legacy_midterm_Grade'] ?? '')) !== ''
            || trim((string)($student['protected_history_Grade'] ?? '')) !== '';
		$midtermCanEdit = $canMidterm
			&& (int)($student['midterm_is_Published'] ?? 0) !== 1
			&& (!$hasProtectedLegacy || ($student['midterm_Grade'] ?? null) !== null);
		$finalCanEdit = $canFinal
			&& (int)($student['final_is_Published'] ?? 0) !== 1
			&& (!$hasProtectedLegacy || ($student['final_Grade'] ?? null) !== null);
		$gradeWindowOpenForAny = $gradeWindowOpenForAny || $midtermCanEdit || $finalCanEdit;
		if ($canMidterm && (int)($student['midterm_is_Published'] ?? 0) !== 1
			&& (!$hasProtectedLegacy || ($student['midterm_Grade'] ?? null) !== null)
            && trim((string)($student['midterm_Grade'] ?? '')) !== '') $midtermPublishAvailable = true;
		if ($canFinal && (int)($student['final_is_Published'] ?? 0) !== 1
			&& (!$hasProtectedLegacy || ($student['final_Grade'] ?? null) !== null)
            && trim((string)($student['final_Grade'] ?? '')) !== '') $finalPublishAvailable = true;
    }
}

if (!$isHistoricalSemester && $roster) {
    $rosterStudentIDs = array_values(array_unique(array_map(static fn(array $row): int => (int)$row['student_ID'], $roster)));
    $requestMarks = implode(',', array_fill(0, count($rosterStudentIDs), '?'));
    $requestRows = all_rows(
        $pdo,
        "SELECT request_ID,student_ID,grade_component,requested_action,requested_grade,
                original_Grade,reason,status,review_notes,created_At,reviewed_At
         FROM Final_Grade_Correction_Request
         WHERE CRN=? AND student_ID IN ({$requestMarks})
         ORDER BY created_At DESC,request_ID DESC",
        array_merge([$crn], $rosterStudentIDs)
    );
    foreach ($requestRows as $requestRow) {
        $studentKey = (int)$requestRow['student_ID'];
        $component = (string) ($requestRow['grade_component'] ?? 'Legacy');
        if ($requestRow['status'] === 'Pending') $pendingGradeComponents[$studentKey][$component] = true;
        if (!isset($gradeRequestsByStudent[$studentKey])) $gradeRequestsByStudent[$studentKey] = $requestRow;
    }
}

$averageAttendance = $totalRecorded > 0
    ? round(($totalPresent / $totalRecorded) * 100, 1)
    : null;

page_start('Course Rosters', 'Faculty', 'rosters.php');
flash();
require_once __DIR__ . '/../includes/demo_schedule_notice.php';
demo_schedule_notice($semesterId);
require_once __DIR__ . '/partials/rosters_view.php';
page_end();
