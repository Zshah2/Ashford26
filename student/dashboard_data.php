<?php

declare(strict_types=1);

// All overview data is scoped to the authenticated Student session.
$student = one(
	$pdo,
	"SELECT u.user_ID, u.first_Name, u.middle_Name, u.last_Name, u.is_active,
			st.student_Type, st.student_Year, st.major_ID, m.major_Name AS stored_major_Name,
			gs.Program AS graduate_Program
	 FROM Student st
	 JOIN User u ON u.user_ID = st.student_ID
	 LEFT JOIN Major m ON m.major_ID = st.major_ID
	 LEFT JOIN Graduate_Student gs ON gs.student_ID = st.student_ID
	 WHERE st.student_ID = ? AND u.user_Type = 'Student'",
	[$studentID]
);

$displayName = trim(implode(' ', array_filter([
	(string) ($student['first_Name'] ?? ''),
	(string) ($student['middle_Name'] ?? ''),
	(string) ($student['last_Name'] ?? ''),
], static fn(string $part): bool => $part !== '')));
$displayName = $displayName !== '' ? $displayName : 'Student';

$studentAcademicProgram = resolve_student_academic_program($pdo, $studentID);
$studentMajorDisplay = (string) $studentAcademicProgram['major_display'];
$studentMinorDisplay = (string) $studentAcademicProgram['minor_display'];
$studentProgramLabel = ($student['student_Type'] ?? '') === 'Graduate' ? 'Degree Program' : 'Major';
$studentProgramDisplay = ($student['student_Type'] ?? '') === 'Graduate'
	? (string) $studentAcademicProgram['degree_program_display']
	: $studentMajorDisplay;
$studentAdditionalMajors = $studentAcademicProgram['additional_major_names'];

// Select only Fall 2026 or Spring 2027, with Fall 2026 as the safe default.
$availableSemesters = student_portal_semesters($pdo);
$requestedSemester = filter_input(INPUT_GET, 'semester', FILTER_VALIDATE_INT);
if ($requestedSemester === null && isset($_GET['semester']) && is_scalar($_GET['semester'])) {
	$requestedSemester = filter_var($_GET['semester'], FILTER_VALIDATE_INT);
}
$currentSemester = student_portal_selected_semester_id(
	$availableSemesters,
	is_int($requestedSemester) ? $requestedSemester : null
);
$semesterLabel = 'Semester unavailable';
$currentSemesterLabel = 'Not available yet';
$upcomingSemesterLabel = 'Not available yet';
foreach ($availableSemesters as $term) {
	if ((int) $term['semester_ID'] === (int) $currentSemester) {
		$semesterLabel = (string) $term['semester_Name'];
	}
	if ($term['semester_Name'] === 'Fall 2026') {
		$currentSemesterLabel = (string) $term['semester_Name'];
	}
	if ($term['semester_Name'] === 'Spring 2027') {
		$upcomingSemesterLabel = (string) $term['semester_Name'];
	}
}
$schedule = $currentSemester !== null
	? student_semester_registered_courses($pdo, $studentID, $currentSemester)
	: [];
if ($schedule !== [] && $currentSemester !== null) {
	$sectionCRNs = array_values(array_unique(array_map(
		static fn(array $course): int => (int) $course['CRN'],
		$schedule
	)));
	$marks = implode(',', array_fill(0, count($sectionCRNs), '?'));
	$sectionRows = all_rows(
		$pdo,
		"SELECT cs.CRN, cs.section_No,
		        NULLIF(TRIM(mg.midterm_Grade), '') AS published_midterm,
		        NULLIF(TRIM(fg.final_Grade), '') AS published_final
		 FROM Course_Section cs
		 LEFT JOIN Midterm_Grade mg
		   ON mg.CRN = cs.CRN AND mg.student_ID = ? AND mg.is_Published = 1
		 LEFT JOIN Final_Grade fg
		   ON fg.CRN = cs.CRN AND fg.student_ID = ? AND fg.is_Published = 1
		 WHERE cs.semester_ID = ? AND cs.is_Cancelled = 0 AND cs.CRN IN ($marks)",
		array_merge([$studentID, $studentID, $currentSemester], $sectionCRNs)
	);
	$sectionsByCRN = array_column($sectionRows, null, 'CRN');
	foreach ($schedule as &$course) {
		$section = $sectionsByCRN[(int) $course['CRN']] ?? [];
		$course['section_No'] = $section['section_No'] ?? null;
		$course['published_midterm'] = $section['published_midterm'] ?? null;
		$course['published_final'] = $section['published_final'] ?? null;
	}
	unset($course);
}
$semesterEnrollmentStatus = $currentSemester !== null
	? student_semester_enrollment_status($pdo, $studentID, $currentSemester)
	: null;

// Advisor has no active flag; show the latest recorded assignment.
$advisor = one(
	$pdo,
	"SELECT COALESCE(NULLIF(TRIM(CONCAT_WS(' ',u.first_Name,u.last_Name)),''),CONCAT('Faculty ',a.faculty_ID)) AS advisor_Name
	 FROM Advisor a
	 LEFT JOIN User u ON u.user_ID = a.faculty_ID
	 WHERE a.student_ID = ?
	 ORDER BY a.date_Of_Appnt DESC, a.faculty_ID
	 LIMIT 1",
	[$studentID]
);
$advisorName = (string) ($advisor['advisor_Name'] ?? 'Not assigned');

// Student_Hold has no status/expiry column, so all linked hold records are
// treated as active until the schema provides a different lifecycle field.
$holds = all_rows(
	$pdo,
	"SELECT h.hold_Type
	 FROM Student_Hold sh
	 JOIN Hold h ON h.hold_ID = sh.hold_ID
	 WHERE sh.student_ID = ?
	 ORDER BY h.hold_Type",
	[$studentID]
);
$holdTypes = array_values(array_unique(array_map(
	static fn(array $hold): string => (string) $hold['hold_Type'],
	$holds
)));
$registrationHoldDisplay = $holdTypes === []
	? 'No Active Holds'
	: count($holdTypes) . ' Active Hold' . (count($holdTypes) === 1 ? '' : 's') . ': ' . implode(', ', $holdTypes);

$gpaSummary = student_gpa_summary($pdo, $studentID);
$gpa = $gpaSummary['gpa'];
$gpaIsInitial = $gpaSummary['is_initial'];
$academicProgress = student_academic_progress($pdo, $studentID);
$academicStanding = $gpa === null ? 'Not available' : ($gpaIsInitial ? 'Initial standing' : ($gpa >= 3.5 ? 'Dean\'s List' : ($gpa >= 2.0 ? 'Good Standing' : 'Academic Probation')));
