<?php

declare(strict_types=1);

// All queries in this file are scoped to the authenticated Student session ID.
$studentAuditProfile = one(
	$pdo,
	"SELECT u.user_ID, u.first_Name, u.middle_Name, u.last_Name,
			st.student_Type, st.student_Year, st.major_ID, m.major_Name,
			gs.Program AS graduate_Program, gs.dept_ID AS graduate_department_ID
	 FROM Student st
	 JOIN User u ON u.user_ID = st.student_ID AND u.user_Type = 'Student'
	 LEFT JOIN Major m ON m.major_ID = st.major_ID
	 LEFT JOIN Graduate_Student gs ON gs.student_ID = st.student_ID
	 WHERE st.student_ID = ?",
	[$studentID]
);

$studentAuditFullName = trim(implode(' ', array_filter([
	(string) ($studentAuditProfile['first_Name'] ?? ''),
	(string) ($studentAuditProfile['middle_Name'] ?? ''),
	(string) ($studentAuditProfile['last_Name'] ?? ''),
], static fn(string $part): bool => $part !== '')));

$studentAcademicProgram = resolve_student_academic_program($pdo, $studentID);
$studentAuditPrimaryMajorID = $studentAcademicProgram['primary_major_ID'];
$studentAuditProfile['major_ID'] = $studentAuditPrimaryMajorID;
$studentAuditProfile['major_Name'] = $studentAcademicProgram['major_display'];
$studentAuditDegreeProgram = (string) $studentAcademicProgram['degree_program_display'];
$studentAuditDeclaredMajors = $studentAcademicProgram['additional_major_names'];
$studentAuditDeclaredMinors = $studentAcademicProgram['minor_names'];
$studentAuditAdvisor = one(
	$pdo,
	"SELECT COALESCE(NULLIF(TRIM(CONCAT_WS(' ',u.first_Name,u.last_Name)),''),CONCAT('Faculty ',a.faculty_ID)) AS advisor_Name
	 FROM Advisor a LEFT JOIN User u ON u.user_ID = a.faculty_ID
	 WHERE a.student_ID = ?
	 ORDER BY a.date_Of_Appnt DESC, a.faculty_ID
	 LIMIT 1",
	[$studentID]
);
$studentAuditAdvisorName = trim((string) ($studentAuditAdvisor['advisor_Name'] ?? '')) ?: 'Not assigned';

$studentAuditSemesters = student_portal_semesters($pdo);
$studentAuditRequestedSemesterID = filter_input(INPUT_GET, 'semester', FILTER_VALIDATE_INT);
if ($studentAuditRequestedSemesterID === null && isset($_GET['semester']) && is_scalar($_GET['semester'])) {
	$studentAuditRequestedSemesterID = filter_var($_GET['semester'], FILTER_VALIDATE_INT);
}
$studentAuditSemesterID = student_portal_selected_semester_id(
	$studentAuditSemesters,
	is_int($studentAuditRequestedSemesterID) ? $studentAuditRequestedSemesterID : null
);
$studentAuditSemesterName = '';
foreach ($studentAuditSemesters as $term) {
	if ((int)$term['semester_ID'] === (int)$studentAuditSemesterID) {
		$studentAuditSemesterName = (string)$term['semester_Name'];
		break;
	}
}
$studentAuditRegisteredCourses = $studentAuditSemesterID !== null
	? student_semester_registered_courses($pdo, $studentID, $studentAuditSemesterID)
	: [];
$studentAuditSemesterStatus = $studentAuditSemesterID !== null
	? student_semester_enrollment_status($pdo, $studentID, $studentAuditSemesterID)
	: null;
$studentAuditCurrentCourseStatuses = [];
$studentAuditCurrentCourseStatusByCourse = [];
if ($studentAuditSemesterID !== null) {
	$currentEnrollmentRows = all_rows(
		$pdo,
		"SELECT e.CRN, og.overall_Grade AS official_Grade,
				c.course_ID, sem.semester_Name
		 FROM Enrollment e
		 JOIN Course_Section cs
			ON cs.CRN = e.CRN
			AND cs.semester_ID = e.semester_ID
			AND cs.is_Cancelled = 0
		 JOIN Course c ON c.course_ID = cs.course_ID
		 JOIN Semester sem ON sem.semester_ID = e.semester_ID
		 LEFT JOIN Overall_Grade og
			ON og.student_ID = e.student_ID AND og.CRN = e.CRN AND og.is_Published = 1
		 WHERE e.student_ID = ? AND e.semester_ID = ?
		 ORDER BY c.course_ID, e.CRN",
		[$studentID, $studentAuditSemesterID]
	);
	$currentRowsByCRN = [];
	foreach ($currentEnrollmentRows as $row) {
		$currentRowsByCRN[(int) $row['CRN']] = $row;
	}
	foreach ($studentAuditRegisteredCourses as $registeredCourse) {
		$crn = (int) $registeredCourse['CRN'];
		$currentRow = $currentRowsByCRN[$crn] ?? null;
		if ($currentRow === null) continue;
		$officialGrade = trim((string) ($currentRow['official_Grade'] ?? ''));
		// The selected current/upcoming semester displays only a published
		// Overall_Grade. Draft component grades and legacy Enrollment values
		// are not official grades for this view.
		$grade = $officialGrade !== '' ? $officialGrade : null;
		$gradeIsOfficial = $officialGrade !== '';
		$status = student_course_status(
			$grade,
			(string) $currentRow['semester_Name'],
			!$gradeIsOfficial
		);
		$registeredCourse['Grade'] = $grade;
		$registeredCourse['grade_is_official'] = $gradeIsOfficial;
		$registeredCourse['status'] = $status;
		$studentAuditCurrentCourseStatuses[] = $registeredCourse;
		$studentAuditCurrentCourseStatusByCourse[(string) $registeredCourse['course_ID']][] = [
			'status' => $status,
			'grade' => trim((string) ($grade ?? '')),
			'term' => (string) $currentRow['semester_Name'],
			'CRN' => $crn,
			'course_Credits' => (int) $registeredCourse['course_Credits'],
		];
	}
}
$studentAuditInProgressCourseIDs = [];
foreach ($studentAuditCurrentCourseStatuses as $currentCourse) {
	if (in_array((string) $currentCourse['status'], ['In Progress', 'Registered'], true)) {
		$studentAuditInProgressCourseIDs[(string) $currentCourse['course_ID']] = true;
	}
}

// Student_History is the sole completed-course source. Keep the existing
// best-grade behavior and preserve history rows regardless of section status.
$studentAuditHistory = $studentAuditProfile
	? student_official_grade_records($pdo, $studentID)
	: [];

$studentAuditBestGrades = [];
$studentAuditLatestOutcomes = [];
foreach ($studentAuditHistory as $historyRow) {
	$courseID = (string) $historyRow['course_ID'];
	$grade = trim((string) $historyRow['Grade']);
	$points = grade_points($grade);
	if (!isset($studentAuditLatestOutcomes[$courseID])) {
		$studentAuditLatestOutcomes[$courseID] = [
			'status' => student_course_status($grade, (string) $historyRow['semester_Name'], false),
			'grade' => $grade,
			'term' => (string) $historyRow['semester_Name'],
			'semester_Start' => (string) ($historyRow['semester_Start'] ?? ''),
		];
	}

	if (
		$points !== null
		&& (
			!isset($studentAuditBestGrades[$courseID])
			|| $points > $studentAuditBestGrades[$courseID]['points']
		)
	) {
		$studentAuditBestGrades[$courseID] = [
			'grade' => (string) $historyRow['Grade'],
			'points' => $points,
			'term' => (string) $historyRow['semester_Name'],
		];
	}
}

$studentAuditEarnedCourses = [];
$studentAuditGpaPoints = 0.0;
$studentAuditGpaCredits = 0;
foreach ($studentAuditHistory as $historyRow) {
	$points = grade_points((string) $historyRow['Grade']);
	$credits = (int) $historyRow['course_Credits'];
	if ($points === null) continue;
	$studentAuditGpaPoints += $points * $credits;
	$studentAuditGpaCredits += $credits;
	$courseID = (string) $historyRow['course_ID'];
	if ($points >= 1.0 && !isset($studentAuditEarnedCourses[$courseID])) {
		$studentAuditEarnedCourses[$courseID] = $credits;
	}
}
$studentAuditEarnedCredits = student_earned_credits_from_records($studentAuditHistory);
$studentAuditAcademicProgress = student_academic_progress($pdo, $studentID, $studentAuditHistory);
$studentAuditGpaSummary = student_gpa_summary($pdo, $studentID);
$studentAuditGpa = $studentAuditGpaSummary['gpa'];
$studentAuditGpaIsInitial = $studentAuditGpaSummary['is_initial'];
$studentAuditAcademicStanding = $studentAuditGpa === null
	? 'N/A'
	: ($studentAuditGpaIsInitial ? 'Initial standing' : ($studentAuditGpa >= 3.5 ? 'Dean\'s List' : ($studentAuditGpa >= 2.0 ? 'Good Standing' : 'Academic Probation')));

$evaluateStudentAuditRequirements = static function (array $requirements) use (
	$studentAuditBestGrades,
	$studentAuditCurrentCourseStatusByCourse,
	$studentAuditSemesterName
): array {
	$completed = 0;
	$completedCredits = 0;
	$inProgressCredits = 0;
	$outstandingCredits = 0;
	$rows = [];

	foreach ($requirements as $requirement) {
		$courseID = (string) $requirement['course_ID'];
		$earned = $studentAuditBestGrades[$courseID] ?? null;
		$met = $earned !== null
			&& grade_meets($earned['grade'], (string) $requirement['min_Grade_Req']);
		$currentOutcomes = $studentAuditCurrentCourseStatusByCourse[$courseID] ?? [];
		$currentOutcome = null;
		foreach (['In Progress', 'Registered'] as $preferredStatus) {
			foreach ($currentOutcomes as $outcome) {
				if ($outcome['status'] === $preferredStatus) {
					$currentOutcome = $outcome;
					break 2;
				}
			}
		}
		$inProgress = !$met && $currentOutcome !== null;
		$status = $met
			? 'Completed'
			: ($inProgress ? ($studentAuditSemesterName === 'Spring 2027' ? 'Registered/Planned' : 'In Progress') : 'Outstanding');
		$displayGrade = $earned['grade'] ?? ($currentOutcome['grade'] ?? null);
		$displayTerm = $met
			? (string) ($earned['term'] ?? '—')
			: (string) ($currentOutcome['term'] ?? '—');
		$minimumNotMet = $earned !== null && !$met;
		$credits = (int) $requirement['course_Credits'];

		if ($met) {
			$completed++;
			$completedCredits += $credits;
		} elseif ($inProgress) {
			$inProgressCredits += $credits;
		} else {
			$outstandingCredits += $credits;
		}

		$rows[] = [
			'course_ID' => $courseID,
			'course_Name' => (string) $requirement['course_Name'],
			'course_Credits' => (int) $requirement['course_Credits'],
			'min_Grade_Req' => (string) $requirement['min_Grade_Req'],
			'grade' => $displayGrade,
			'term' => $displayTerm,
			'earned_credits' => $met ? $credits : 0,
			'met' => $met,
			'in_progress' => $inProgress,
			'failed' => $status === 'Failed',
			'withdrawn' => $status === 'Withdrawn',
			'minimum_not_met' => $minimumNotMet,
			'status' => $status,
		];
	}

	return [
		'rows' => $rows,
		'completed' => $completed,
		'total' => count($requirements),
		'completed_credits' => $completedCredits,
		'in_progress_credits' => $inProgressCredits,
		'outstanding_credits' => $outstandingCredits,
		'total_credits' => $completedCredits + $inProgressCredits + $outstandingCredits,
	];
};

$studentAuditPrograms = [];
$studentAuditDeclaredMinors = $studentAcademicProgram['minor_names'];
$studentAuditDeclaredMajors = $studentAcademicProgram['additional_major_names'];
$studentAuditGraduateMessage = null;
$studentAuditGraduateProgramCourses = [];

if (($studentAuditProfile['student_Type'] ?? null) === 'Undergraduate') {
	foreach ($studentAcademicProgram['audit_major_rows'] as $major) {
		$requirements = all_rows(
			$pdo,
			"SELECT mr.course_ID, mr.min_Grade_Req, c.course_Name, c.course_Credits
			 FROM Major_Requirement mr
			 JOIN Course c ON c.course_ID = mr.course_ID
			 WHERE mr.major_ID = ?
			 ORDER BY mr.course_ID",
			[(int) $major['major_ID']]
		);

		$studentAuditPrograms[] = [
			'type' => 'Major',
			'name' => (string) $major['major_Name'],
			'primary' => (bool) $major['primary'],
		] + $evaluateStudentAuditRequirements($requirements);
	}

	foreach ($studentAcademicProgram['minor_rows'] as $minor) {
		$minorID = (int) $minor['minor_ID'];
		$requirements = all_rows(
			$pdo,
			"SELECT mr.course_ID, mr.min_Grade_Req, c.course_Name, c.course_Credits
			 FROM Minor_Requirement mr
			 JOIN Course c ON c.course_ID = mr.course_ID
			 WHERE mr.minor_ID = ?
			 ORDER BY mr.course_ID",
			[$minorID]
		);

		$studentAuditPrograms[] = [
			'type' => 'Minor',
			'name' => (string) $minor['minor_Name'],
			'primary' => false,
		] + $evaluateStudentAuditRequirements($requirements);
	}
} elseif (($studentAuditProfile['student_Type'] ?? null) === 'Graduate') {
	$studentAuditGraduateProgramCourses = all_rows(
		$pdo,
		"SELECT ag.course_ID, ag.program_course_role, c.course_Name, c.course_Credits
		 FROM Academic_Graduate_Program_Course ag
		 JOIN Course c ON c.course_ID = ag.course_ID AND c.course_Type = 'Graduate'
		 WHERE BINARY ag.program_name = BINARY ? AND ag.dept_ID = ?
		 ORDER BY FIELD(ag.program_course_role, 'FOUNDATION', 'ADVANCED'), c.course_level, c.course_ID",
		[(string) ($studentAuditProfile['graduate_Program'] ?? ''), (int) ($studentAuditProfile['graduate_department_ID'] ?? 0)]
	);
	foreach ($studentAuditGraduateProgramCourses as &$courseOption) {
		$courseID = (string) $courseOption['course_ID'];
		$grade = $studentAuditBestGrades[$courseID]['grade'] ?? null;
		$courseOption['grade'] = $grade;
		$courseOption['in_progress'] = $grade === null && isset($studentAuditInProgressCourseIDs[$courseID]);
		$courseOption['status'] = $grade !== null && grade_meets($grade, 'B-')
			? 'Completed'
			: ($courseOption['in_progress'] ? 'In Progress' : 'Program Option');
	}
	unset($courseOption);
}

// Evaluate General Education from the current published course mappings.
$studentAuditGeneralEducationAreas = [];
if (($studentAuditProfile['student_Type'] ?? null) === 'Undergraduate') {
	$generalEducationRows = all_rows(
		$pdo,
		"SELECT a.area_code, a.area_name, a.minimum_courses, a.minimum_credits,
			 c.course_ID, c.course_Name, c.course_Credits
		 FROM Academic_General_Education_Area a
		 JOIN Academic_General_Education_Course map ON map.area_code = a.area_code
		 JOIN Course c ON c.course_ID = map.course_ID AND c.course_Type = 'Undergraduate'
		 ORDER BY a.area_code, c.course_level, c.course_ID"
	);
	$areas = [];
	foreach ($generalEducationRows as $row) {
		$areaCode = (string) $row['area_code'];
		$areas[$areaCode] ??= [
			'code' => $areaCode,
			'name' => (string) $row['area_name'],
			'minimum_courses' => (int) $row['minimum_courses'],
			'minimum_credits' => (int) $row['minimum_credits'],
			'options' => [],
		];
		$courseID = (string) $row['course_ID'];
		$areas[$areaCode]['options'][$courseID] = [
			'course_ID' => $courseID,
			'course_Name' => (string) $row['course_Name'],
			'course_Credits' => (int) $row['course_Credits'],
		];
	}
	$usedGeneralEducationCourses = [];
	foreach ($areas as $area) {
		$completedCourses = [];
		$inProgressCourses = [];
		foreach ($area['options'] as $courseID => $course) {
			if (isset($usedGeneralEducationCourses[$courseID])) continue;
			$grade = $studentAuditBestGrades[$courseID]['grade'] ?? null;
			$completedCreditsSoFar = array_sum(array_column($completedCourses, 'course_Credits'));
			$areaStillNeedsCompleted = count($completedCourses) < $area['minimum_courses']
				|| $completedCreditsSoFar < $area['minimum_credits'];
			if ($areaStillNeedsCompleted && $grade !== null && grade_meets($grade, 'C-')) {
				$completedCourses[$courseID] = $course;
				$usedGeneralEducationCourses[$courseID] = true;
			} elseif ($areaStillNeedsCompleted && isset($studentAuditInProgressCourseIDs[$courseID])) {
				$inProgressCourses[$courseID] = $course;
			}
		}
		$completedCount = count($completedCourses);
		$completedCredits = array_sum(array_column($completedCourses, 'course_Credits'));
		$progressCount = 0;
		$inProgressCredits = 0;
		$progressCourseIDs = [];
		foreach ($inProgressCourses as $courseID => $course) {
			if ($completedCount + $progressCount >= $area['minimum_courses']
				&& $completedCredits + $inProgressCredits >= $area['minimum_credits']) break;
			$progressCourseIDs[] = $courseID;
			$progressCount++;
			$inProgressCredits += (int) $course['course_Credits'];
		}
		$completedMeetsArea = $completedCount >= $area['minimum_courses'] && $completedCredits >= $area['minimum_credits'];
		$inProgressMeetsArea = $completedCount + $progressCount >= $area['minimum_courses'] && $completedCredits + $inProgressCredits >= $area['minimum_credits'];
		foreach ($progressCourseIDs as $courseID) $usedGeneralEducationCourses[$courseID] = true;
		$studentAuditGeneralEducationAreas[] = $area + [
			'options' => array_values($area['options']),
			'completed_courses' => array_values($completedCourses),
			'in_progress_courses' => array_values(array_intersect_key($inProgressCourses, array_fill_keys($progressCourseIDs, true))),
			'completed_count' => $completedCount,
			'completed_credits' => $completedCredits,
			'in_progress_count' => $progressCount,
			'in_progress_credits' => $inProgressCredits,
			'outstanding_credits' => $completedMeetsArea || $inProgressMeetsArea ? 0 : max(0, $area['minimum_credits'] - $completedCredits - $inProgressCredits),
			'remaining_courses' => max(0, $area['minimum_courses'] - $completedCount - $progressCount),
			'status' => $completedMeetsArea ? 'Completed' : ($inProgressMeetsArea ? ($studentAuditSemesterName === 'Spring 2027' ? 'Registered/Planned' : 'In Progress') : 'Outstanding'),
		];
	}
}

$studentAuditDegreeCreditTarget = null;
$studentAuditDegreeCreditsRemaining = null;
if (($studentAuditProfile['student_Type'] ?? null) === 'Undergraduate') {
	$targetRow = one($pdo, "SELECT minimum_credits FROM Academic_Degree_Credit_Requirement WHERE degree_type='Undergraduate' AND program_name=''");
	$studentAuditDegreeCreditTarget = $targetRow ? (int) $targetRow['minimum_credits'] : 120;
} elseif (($studentAuditProfile['student_Type'] ?? null) === 'Graduate') {
	$programCode = stripos((string) ($studentAuditProfile['graduate_Program'] ?? ''), 'phd') !== false ? 'PhD' : "Master's";
	$targetRow = one($pdo, 'SELECT minimum_credits FROM Academic_Degree_Credit_Requirement WHERE degree_type=\'Graduate\' AND program_name=?', [$programCode]);
	$studentAuditDegreeCreditTarget = $targetRow ? (int) $targetRow['minimum_credits'] : ($programCode === 'PhD' ? 60 : 30);
}
if ($studentAuditDegreeCreditTarget !== null) {
	$studentAuditDegreeCreditsRemaining = max(0, $studentAuditDegreeCreditTarget - $studentAuditEarnedCredits);
}

$studentAuditCoreCourseIDs = [];
foreach ($studentAcademicProgram['audit_major_rows'] as $major) {
	foreach (all_rows($pdo, 'SELECT course_ID FROM Major_Requirement WHERE major_ID=?', [(int) $major['major_ID']]) as $row) $studentAuditCoreCourseIDs[(string) $row['course_ID']] = true;
}
foreach ($studentAcademicProgram['minor_rows'] as $minor) {
	foreach (all_rows($pdo, 'SELECT course_ID FROM Minor_Requirement WHERE minor_ID=?', [(int) $minor['minor_ID']]) as $row) $studentAuditCoreCourseIDs[(string) $row['course_ID']] = true;
}
$electiveCourseRows = all_rows(
	$pdo,
	"SELECT DISTINCT c.course_ID, c.course_Credits
	 FROM Academic_Free_Elective_Course e JOIN Course c ON c.course_ID=e.course_ID
	 WHERE c.course_Type=?
	 UNION
	 SELECT DISTINCT c.course_ID, c.course_Credits
	 FROM Academic_Major_Elective_Course e JOIN Course c ON c.course_ID=e.course_ID
	 JOIN Student_Major sm ON sm.major_ID=e.major_ID AND sm.student_ID=?
	 WHERE c.course_Type=?
	 UNION
	 SELECT DISTINCT c.course_ID, c.course_Credits
	 FROM Academic_Minor_Elective_Course e JOIN Course c ON c.course_ID=e.course_ID
	 JOIN Student_Minor sn ON sn.minor_ID=e.minor_ID AND sn.student_ID=?
	 WHERE c.course_Type=?",
	[
		($studentAuditProfile['student_Type'] ?? '') === 'Graduate' ? 'Graduate' : 'Undergraduate',
		$studentID,
		($studentAuditProfile['student_Type'] ?? '') === 'Graduate' ? 'Graduate' : 'Undergraduate',
		$studentID,
		($studentAuditProfile['student_Type'] ?? '') === 'Graduate' ? 'Graduate' : 'Undergraduate',
	]
);
$studentAuditEligibleElectiveCourseIDs = [];
$studentAuditCompletedElectiveCredits = 0;
foreach ($electiveCourseRows as $row) {
	$courseID = (string) $row['course_ID'];
	if (isset($studentAuditCoreCourseIDs[$courseID])) continue;
	$studentAuditEligibleElectiveCourseIDs[$courseID] = (int) $row['course_Credits'];
	if (isset($studentAuditBestGrades[$courseID]) && grade_meets($studentAuditBestGrades[$courseID]['grade'], 'D')) {
		$studentAuditCompletedElectiveCredits += (int) $row['course_Credits'];
	}
}
$studentAuditEligibleElectiveCourseCount = count($studentAuditEligibleElectiveCourseIDs);
