<?php

declare(strict_types=1);

// All queries in this file are scoped to the authenticated Student session ID.
$studentAuditCalculusRenumbered = (bool) one($pdo, "SELECT course_ID FROM Course WHERE course_ID = 'MA2010'");
$studentAuditCurriculumTables = array_fill_keys(array_column(all_rows($pdo,
    "SELECT TABLE_NAME FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME IN ('Academic_Course_Equivalency', 'Academic_Approved_GE_Overlap')"
), 'TABLE_NAME'), true);
$studentAuditCourseEquivalencies = isset($studentAuditCurriculumTables['Academic_Course_Equivalency'])
    ? array_column(all_rows($pdo, 'SELECT alias_course_ID, canonical_course_ID FROM Academic_Course_Equivalency'), 'canonical_course_ID', 'alias_course_ID')
    : [];
$studentAuditCanonicalCourseID = static function (string $id) use ($studentAuditCourseEquivalencies, $studentAuditCalculusRenumbered): string {
    $id = $studentAuditCourseEquivalencies[$id] ?? $id;
    return $studentAuditCalculusRenumbered ? calculus_ii_canonical_course_id($id) : $id;
};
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
	"SELECT COALESCE(NULLIF(TRIM(CONCAT_WS(' ',u.first_Name,u.last_Name)),''),CONCAT('Faculty ',a.faculty_ID)) AS advisor_Name,
	        a.faculty_ID AS advisor_ID, l.user_Email AS advisor_Email
	 FROM Advisor a LEFT JOIN User u ON u.user_ID = a.faculty_ID
	 LEFT JOIN Login l ON l.user_ID = a.faculty_ID AND l.user_Type = 'Faculty'
	 WHERE a.student_ID = ?
	 ORDER BY a.date_Of_Appnt DESC, a.faculty_ID
	 LIMIT 1",
	[$studentID]
);
$studentAuditAdvisorName = trim((string) ($studentAuditAdvisor['advisor_Name'] ?? '')) ?: 'Not assigned';

$studentAuditHistory = $studentAuditProfile
	? student_official_grade_records($pdo, $studentID)
	: [];

// Limit the term picker while keeping the full record for cumulative totals.
$studentAuditCutoff = (string)(one($pdo,
	"SELECT semester_Start FROM Semester WHERE semester_Name='Fall 2023'"
)['semester_Start'] ?? '2023-08-01');
$studentAuditPortalSemesters = student_portal_semesters($pdo);
$studentAuditPortalTermIDs = array_fill_keys(array_column($studentAuditPortalSemesters, 'semester_ID'), true);
$studentAuditVisibleTermIDs = $studentAuditPortalTermIDs;
foreach ($studentAuditHistory as $record) {
	if (empty($record['is_transfer_credit'])) $studentAuditVisibleTermIDs[(int)$record['semester_ID']] = true;
}
$studentAuditSemesters = array_values(array_filter(
	semester_sort_order($pdo, 'semester_Start >= ?', [$studentAuditCutoff]),
	static fn(array $term): bool => isset($studentAuditVisibleTermIDs[(int)$term['semester_ID']])
));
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
		$studentAuditCurrentCourseStatusByCourse[$studentAuditCanonicalCourseID((string) $registeredCourse['course_ID'])][] = [
			'status' => $status,
			'grade' => trim((string) ($grade ?? '')),
			'term' => (string) $currentRow['semester_Name'],
			'CRN' => $crn,
			'course_Credits' => (int) $registeredCourse['course_Credits'],
		];
	}
}
if ($studentAuditSemesterID !== null && !isset($studentAuditPortalTermIDs[$studentAuditSemesterID])) {
	foreach ($studentAuditHistory as $record) {
		if ((int)$record['semester_ID'] !== $studentAuditSemesterID || !empty($record['is_transfer_credit'])) continue;
		$record['status'] = student_course_status($record['Grade'], $studentAuditSemesterName, false);
		$studentAuditCurrentCourseStatuses[] = $record;
	}
}
$studentAuditMathCatalogIDs = array_column(all_rows($pdo,
    "SELECT course_ID, alternative_course_ID FROM Academic_Course_Offering_Restriction
     WHERE is_active = 1 AND ((course_ID = 'MA2008' AND alternative_course_ID = 'MA1000')
         OR (course_ID = 'MA1002' AND alternative_course_ID = 'MA2010'))"
), 'alternative_course_ID', 'course_ID');

$studentAuditInProgressCourseIDs = [];
foreach ($studentAuditCurrentCourseStatuses as $currentCourse) {
	if (in_array((string) $currentCourse['status'], ['In Progress', 'Registered'], true)) {
		$studentAuditInProgressCourseIDs[$studentAuditCanonicalCourseID((string) $currentCourse['course_ID'])] = true;
	}
}

// Student_History is the sole completed-course source. Keep the existing
// best-grade behavior and preserve history rows regardless of section status.

$studentAuditBestGrades = [];
$studentAuditLatestOutcomes = [];
foreach ($studentAuditHistory as $historyRow) {
	$courseID = $studentAuditCanonicalCourseID((string) $historyRow['course_ID']);
	$grade = trim((string) $historyRow['Grade']);
	$points = grade_points($grade);
	if (!isset($studentAuditLatestOutcomes[$courseID])) {
		$studentAuditLatestOutcomes[$courseID] = [
			'status' => student_course_status($grade, (string) $historyRow['semester_Name'], false),
			'grade' => $grade,
			'term' => !empty($historyRow['semester_Start']) && $historyRow['semester_Start'] < $studentAuditCutoff
				? 'Earlier coursework' : (string)$historyRow['semester_Name'],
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
			'term' => !empty($historyRow['semester_Start']) && $historyRow['semester_Start'] < $studentAuditCutoff
				? 'Earlier coursework' : (string)$historyRow['semester_Name'],
		];
	}
}

$studentAuditEarnedCourses = [];
$studentAuditEarnedTransferCredits = 0;
$studentAuditGpaPoints = 0.0;
$studentAuditGpaCredits = 0;
foreach ($studentAuditHistory as $historyRow) {
	$points = grade_points((string) $historyRow['Grade']);
	$credits = (int) $historyRow['course_Credits'];
	if ($points === null) continue;
	$studentAuditGpaPoints += $points * $credits;
	$studentAuditGpaCredits += $credits;
	$courseID = $studentAuditCanonicalCourseID((string) $historyRow['course_ID']);
	if ($points >= 1.0 && !isset($studentAuditEarnedCourses[$courseID])) {
		$studentAuditEarnedCourses[$courseID] = $credits;
		if (!empty($historyRow['is_transfer_credit'])) $studentAuditEarnedTransferCredits += $credits;
	}
}
// Approved transfer credits satisfy course requirements, but are not new institutional GPA grades.
foreach (all_rows($pdo, "SELECT course_ID, course_Credits, transfer_Grade, source_Term FROM Student_Transfer_Credit WHERE student_ID=? AND is_Approved=1", [$studentID]) as $transfer) {
    $cid = $studentAuditCanonicalCourseID((string) $transfer['course_ID']);
    $grade = (string) $transfer['transfer_Grade'];
    $points = grade_points($grade);
    if ($points === null || $points < 1.0) continue;
    if (!isset($studentAuditEarnedCourses[$cid])) {
        $studentAuditEarnedCourses[$cid] = (int) $transfer['course_Credits'];
        $studentAuditEarnedTransferCredits += $studentAuditEarnedCourses[$cid];
    }
    if (!isset($studentAuditBestGrades[$cid]) || $points > $studentAuditBestGrades[$cid]['points']) {
        $studentAuditBestGrades[$cid] = ['grade'=>$grade, 'points'=>$points, 'term'=>'Approved transfer'];
    }
}
$studentAuditEarnedCredits = array_sum($studentAuditEarnedCourses);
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
	$studentAuditCanonicalCourseID,
	$studentAuditSemesterName
): array {
	$completed = 0;
	$completedCredits = 0;
	$inProgressCredits = 0;
	$outstandingCredits = 0;
	$rows = [];

	foreach ($requirements as $requirement) {
		$courseID = (string) $requirement['course_ID'];
		$canonicalID = $studentAuditCanonicalCourseID($courseID);
		$earned = $studentAuditBestGrades[$canonicalID] ?? null;
		$met = $earned !== null
			&& grade_meets($earned['grade'], (string) $requirement['min_Grade_Req']);
		$currentOutcomes = $studentAuditCurrentCourseStatusByCourse[$canonicalID] ?? [];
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
		$courseOption['in_progress'] = !($grade !== null && grade_meets($grade, 'B')) && isset($studentAuditInProgressCourseIDs[$courseID]);
		$courseOption['status'] = $grade !== null && grade_meets($grade, 'B')
			? 'Completed'
			: ($courseOption['in_progress'] ? 'In Progress' : (in_array($courseOption['program_course_role'], ['CORE_REQUIRED','RESEARCH_REQUIRED','DISSERTATION_REQUIRED'], true) ? 'Outstanding' : 'Program Option'));
	}
	unset($courseOption);
}

foreach ($studentAuditPrograms as &$programAudit) {
    usort($programAudit['rows'], 'compare_academic_course_order');
}
unset($programAudit);

$studentAuditCoreCourseIDs = [];
foreach ($studentAcademicProgram['audit_major_rows'] as $major) {
	foreach (all_rows($pdo, 'SELECT course_ID FROM Major_Requirement WHERE major_ID=?', [(int) $major['major_ID']]) as $row) $studentAuditCoreCourseIDs[$studentAuditCanonicalCourseID((string) $row['course_ID'])] = true;
}
foreach ($studentAcademicProgram['minor_rows'] as $minor) {
	foreach (all_rows($pdo, 'SELECT course_ID FROM Minor_Requirement WHERE minor_ID=?', [(int) $minor['minor_ID']]) as $row) $studentAuditCoreCourseIDs[$studentAuditCanonicalCourseID((string) $row['course_ID'])] = true;
}
$studentAuditPurposes = [];
foreach ($studentAuditPrograms as $program) {
    foreach ($program['rows'] as $row) {
        $studentAuditPurposes[$row['course_ID']][] = ($program['type'] === 'Minor' ? 'Minor' : ($program['primary'] ? 'Primary major' : 'Secondary major')) . ' — ' . $program['name'];
    }
}
// Evaluate General Education from the current published course mappings.
$studentAuditGeneralEducationAreas = [];
if (($studentAuditProfile['student_Type'] ?? null) === 'Undergraduate') {
	$approvedOverlaps = [];
	$majorIDs = array_unique(array_map('intval', array_column($studentAcademicProgram['audit_major_rows'], 'major_ID')));
	if (count($majorIDs) === 2 && !$studentAcademicProgram['minor_rows']
		&& isset($studentAuditCurriculumTables['Academic_Approved_GE_Overlap'])) {
		sort($majorIDs, SORT_NUMERIC);
		foreach (all_rows($pdo,
			'SELECT area_code, course_ID FROM Academic_Approved_GE_Overlap WHERE major_ID_low = ? AND major_ID_high = ?',
			$majorIDs
		) as $overlap) {
			$approvedOverlaps[$overlap['area_code']][$overlap['course_ID']] = true;
		}
	}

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
		// Prefer separately earned General Education credit when both choices qualify.
		foreach ([false, true] as $useCoreOverlap) {
			foreach ($area['options'] as $courseID => $course) {
				$canonicalID = $studentAuditCanonicalCourseID($courseID);
				$isCore = isset($studentAuditCoreCourseIDs[$canonicalID]);
				if ($isCore !== $useCoreOverlap || isset($usedGeneralEducationCourses[$canonicalID])) continue;
				if ($isCore && !isset($approvedOverlaps[$area['code']][$courseID])) continue;
				$grade = $studentAuditBestGrades[$canonicalID]['grade'] ?? null;
				$completedCreditsSoFar = array_sum(array_column($completedCourses, 'course_Credits'));
				$areaStillNeedsCompleted = count($completedCourses) < $area['minimum_courses']
					|| $completedCreditsSoFar < $area['minimum_credits'];
				if ($areaStillNeedsCompleted && $grade !== null && grade_meets($grade, 'C-')) {
					$completedCourses[$courseID] = $course;
					$usedGeneralEducationCourses[$canonicalID] = true;
				} elseif ($areaStillNeedsCompleted && isset($studentAuditInProgressCourseIDs[$canonicalID])) {
					$inProgressCourses[$canonicalID] ??= $course;
				}
			}
		}
		$completedCount = count($completedCourses);
		$completedCredits = array_sum(array_column($completedCourses, 'course_Credits'));
		$progressCount = 0;
		$inProgressCredits = 0;
		$progressCourseIDs = [];
		foreach ($inProgressCourses as $canonicalID => $course) {
			if (isset($usedGeneralEducationCourses[$canonicalID])) continue;
			if ($completedCount + $progressCount >= $area['minimum_courses']
				&& $completedCredits + $inProgressCredits >= $area['minimum_credits']) break;
			$progressCourseIDs[] = $canonicalID;
			$progressCount++;
			$inProgressCredits += (int) $course['course_Credits'];
		}
		$completedMeetsArea = $completedCount >= $area['minimum_courses'] && $completedCredits >= $area['minimum_credits'];
		$inProgressMeetsArea = $completedCount + $progressCount >= $area['minimum_courses'] && $completedCredits + $inProgressCredits >= $area['minimum_credits'];
		foreach ($progressCourseIDs as $courseID) $usedGeneralEducationCourses[$courseID] = true;
		foreach (array_keys($completedCourses) as $cid) $studentAuditPurposes[$cid][] = 'General Education — ' . $area['name'];
        foreach ($progressCourseIDs as $cid) $studentAuditPurposes[$inProgressCourses[$cid]['course_ID']][] = 'General Education — ' . $area['name'];
        $studentAuditGeneralEducationAreas[] = array_replace($area, [
			'options' => array_values($area['options']),
			'completed_courses' => array_values($completedCourses),
			'in_progress_courses' => array_values(array_intersect_key($inProgressCourses, array_fill_keys($progressCourseIDs, true))),
			'completed_count' => $completedCount,
			'completed_credits' => $completedCredits,
			'in_progress_count' => $progressCount,
			'in_progress_credits' => $inProgressCredits,
			'outstanding_credits' => $completedMeetsArea || $inProgressMeetsArea ? 0 : max(0, $area['minimum_credits'] - $completedCredits - $inProgressCredits),
			'remaining_courses' => max(0, $area['minimum_courses'] - $completedCount - $progressCount),
			'status' => $completedMeetsArea ? 'Completed' : ($inProgressMeetsArea ? 'In Progress' : 'Outstanding'),
		]);
	}
}

$studentAuditDegreeCreditTarget = null;
if (($studentAuditProfile['student_Type'] ?? null) === 'Undergraduate') {
	$targetRow = one($pdo, "SELECT minimum_credits FROM Academic_Degree_Credit_Requirement WHERE degree_type='Undergraduate' AND program_name=''");
	$studentAuditDegreeCreditTarget = $targetRow ? (int) $targetRow['minimum_credits'] : 120;
} elseif (($studentAuditProfile['student_Type'] ?? null) === 'Graduate') {
    $targetRow = one($pdo, "SELECT minimum_credits, degree_level, is_active FROM Academic_Graduate_Program WHERE BINARY program_name=BINARY ? AND dept_ID=?", [(string) ($studentAuditProfile['graduate_Program'] ?? ''), (int) ($studentAuditProfile['graduate_department_ID'] ?? 0)]);
    $studentAuditDegreeCreditTarget = $targetRow ? (int) $targetRow['minimum_credits'] : null;
    $studentAuditGraduateMessage = !$targetRow ? 'Program requirements are not configured.' : (!$targetRow['is_active'] ? 'Mapped curriculum is pending activation; this audit is provisional.' : null);
}
if ($studentAuditDegreeCreditTarget !== null) {
}

$studentAuditElectiveRows = [];
$studentAuditMinorElectiveGroups = [];
$studentAuditCompletedElectiveCredits = 0;
$studentAuditInProgressElectiveCredits = 0;
$studentAuditEligibleElectiveCourseCount = 0;
$studentAuditGraduateRequiredCount = 0;
$studentAuditGraduateRequiredCompleted = 0;
$studentAuditGEApplied = $usedGeneralEducationCourses ?? [];
if (($studentAuditProfile['student_Type'] ?? '') === 'Undergraduate') {
    $electiveMap = [];
    $addElectives = static function(array $rows, string $label) use (&$electiveMap, $studentAuditCanonicalCourseID): void {
        foreach ($rows as $row) {
            $cid = $studentAuditCanonicalCourseID((string) $row['course_ID']);
            $electiveMap[$cid] ??= $row + ['purposes'=>[]];
            $electiveMap[$cid]['purposes'][] = $label;
        }
    };
    foreach ($studentAcademicProgram['audit_major_rows'] as $major) {
        $addElectives(all_rows($pdo, "SELECT c.course_ID,c.course_Name,c.course_Credits FROM Academic_Major_Elective_Course x JOIN Course c ON c.course_ID=x.course_ID WHERE x.major_ID=? AND c.course_Type='Undergraduate' ORDER BY c.course_ID", [(int)$major['major_ID']]), 'Major elective — '.$major['major_Name']);
    }
    $minorAllocated = [];
    foreach ($studentAcademicProgram['minor_rows'] as $minor) {
        $options = all_rows($pdo, "SELECT c.course_ID,c.course_Name,c.course_Credits FROM Academic_Minor_Elective_Course x JOIN Course c ON c.course_ID=x.course_ID WHERE x.minor_ID=? AND c.course_Type='Undergraduate' ORDER BY c.course_ID", [(int)$minor['minor_ID']]);
        $rule = one($pdo, 'SELECT minimum_courses,minimum_credits,min_Grade_Req FROM Academic_Minor_Elective_Requirement WHERE minor_ID=?', [(int)$minor['minor_ID']]);
        $addElectives($options, 'Minor elective — '.$minor['minor_Name']);
        if (!$rule) continue;
        $group = ['name'=>$minor['minor_Name'], 'minimum_courses'=>(int)$rule['minimum_courses'], 'minimum_credits'=>(int)$rule['minimum_credits'], 'min_grade'=>(string)$rule['min_Grade_Req'], 'completed'=>0,'completed_credits'=>0,'in_progress'=>0,'in_progress_credits'=>0,'rows'=>[]];
        foreach (['Completed','In Progress'] as $status) {
            foreach ($options as $row) {
                $cid=$studentAuditCanonicalCourseID((string)$row['course_ID']); $grade=$studentAuditBestGrades[$cid]['grade'] ?? null;
                if (isset($studentAuditCoreCourseIDs[$cid]) || isset($studentAuditGEApplied[$cid]) || isset($minorAllocated[$cid])) continue;
                if ($group['completed']+$group['in_progress'] >= $group['minimum_courses'] && $group['completed_credits']+$group['in_progress_credits'] >= $group['minimum_credits']) break;
                $met=$grade!==null && grade_meets($grade,$group['min_grade']);
                if ($status==='Completed' ? !$met : ($met || !isset($studentAuditInProgressCourseIDs[$cid]))) continue;
                $bucket=$status==='Completed' ? 'completed' : 'in_progress';
                $group[$bucket]++; $group[$bucket.'_credits']+=(int)$row['course_Credits'];
                $group['rows'][]=$row+['status'=>$status,'grade'=>$status==='Completed'?$grade:null];
                $minorAllocated[$cid]=true;
                $studentAuditPurposes[$row['course_ID']][]='Minor elective — '.$minor['minor_Name'];
            }
        }
        $group['met']=$group['completed'] >= $group['minimum_courses'] && $group['completed_credits'] >= $group['minimum_credits'];
        $studentAuditMinorElectiveGroups[]=$group;
    }
    foreach ($electiveMap as $cid=>$row) {
        if (isset($studentAuditCoreCourseIDs[$cid]) || isset($studentAuditGEApplied[$cid]) || isset($minorAllocated[$cid])) continue;
        $grade=$studentAuditBestGrades[$cid]['grade'] ?? null;
        $met=$grade!==null && grade_meets($grade,'D');
        $active=!$met && isset($studentAuditInProgressCourseIDs[$cid]);
        $studentAuditEligibleElectiveCourseCount++;
        if ($met) $studentAuditCompletedElectiveCredits+=(int)$row['course_Credits'];
        if ($active) $studentAuditInProgressElectiveCredits+=(int)$row['course_Credits'];
        if ($met || $active) $studentAuditPurposes[$row['course_ID']]=array_merge($studentAuditPurposes[$row['course_ID']] ?? [],$row['purposes']);
        $studentAuditElectiveRows[]=$row+['status'=>$met?'Completed':($active?'In Progress':'Approved option'),'grade'=>$grade];
    }
} else {
    foreach ($studentAuditGraduateProgramCourses as $row) {
        $role=(string)$row['program_course_role'];
        $studentAuditPurposes[$row['course_ID']][] = ucwords(strtolower(str_replace('_',' ',$role)));
        if (in_array($role,['CORE_REQUIRED','RESEARCH_REQUIRED','DISSERTATION_REQUIRED'],true)) {
            $studentAuditGraduateRequiredCount++;
            if ($row['status']==='Completed') $studentAuditGraduateRequiredCompleted++;
        }
    }
}
// Show mappings even if an area is already satisfied; never count that extra course twice.
foreach ($studentAuditGeneralEducationAreas as $area) {
    foreach ($area['options'] as $row) {
        $cid=(string)$row['course_ID'];
        if (!isset($studentAuditPurposes[$cid])) $studentAuditPurposes[$cid]=['General Education option — '.$area['name'].' (not allocated)'];
    }
}

// Resolve purpose labels through the existing course equivalencies while
// retaining the original course code on the roster and transcript.
$studentAuditPurposesByCanonicalID = [];
foreach ($studentAuditPurposes as $courseID => $purposes) {
    $id = $studentAuditCanonicalCourseID($courseID);
    foreach ($purposes as $purpose) {
        if (!str_ends_with($purpose, ' (not allocated)')) {
            $studentAuditPurposesByCanonicalID[$id][$purpose] = true;
        }
    }
}
$studentAuditCurrentCourseDegreeNotes = [];
$studentAuditCurrentCourseEquivalencies = [];
foreach ($studentAuditCurrentCourseStatuses as $course) {
    $courseID = (string) $course['course_ID'];
    $canonicalID = $studentAuditCanonicalCourseID($courseID);
    $purposes = array_keys($studentAuditPurposesByCanonicalID[$canonicalID] ?? []);
    if ($purposes !== []) {
        if ($courseID !== $canonicalID) {
            $studentAuditPurposes[$courseID] = $purposes;
            $studentAuditCurrentCourseEquivalencies[$courseID] = $canonicalID;
        }
        continue;
    }
    if (isset($studentAuditPurposes[$courseID])) {
        $studentAuditCurrentCourseDegreeNotes[$courseID] =
            implode(' · ', array_unique($studentAuditPurposes[$courseID]));
    } else {
        $studentAuditCurrentCourseDegreeNotes[$courseID] = 'No matching degree requirement';
    }
}

$studentAuditAppliedCourseIDs = [];
$studentAuditCreditReasons = [];
foreach ($studentAuditPrograms as $program) {
    foreach ($program['rows'] as $row) {
        if ($row['met']) $studentAuditAppliedCourseIDs[$studentAuditCanonicalCourseID((string) $row['course_ID'])] = true;
        elseif ($row['minimum_not_met']) $studentAuditCreditReasons[$row['course_ID']][] = 'Minimum grade not met for ' . $program['name'];
    }
}
foreach ($studentAuditGeneralEducationAreas as $area) {
    foreach ($area['completed_courses'] as $row) $studentAuditAppliedCourseIDs[$studentAuditCanonicalCourseID((string) $row['course_ID'])] = true;
    if ($area['status'] === 'Completed') {
        foreach ($area['options'] as $option) {
            $studentAuditCreditReasons[$option['course_ID']][] = $area['name'] . ' is already satisfied';
        }
    }
}
foreach ($studentAuditMinorElectiveGroups as $group) {
    foreach ($group['rows'] as $row) {
        if ($row['status'] === 'Completed') $studentAuditAppliedCourseIDs[$studentAuditCanonicalCourseID((string) $row['course_ID'])] = true;
    }
}
foreach (array_merge($studentAuditElectiveRows, $studentAuditGraduateProgramCourses) as $row) {
    if ($row['status'] === 'Completed') $studentAuditAppliedCourseIDs[$studentAuditCanonicalCourseID((string) $row['course_ID'])] = true;
}

$studentAuditAppliedCredits = array_sum(array_intersect_key($studentAuditEarnedCourses, $studentAuditAppliedCourseIDs));
if (($studentAuditProfile['student_Type'] ?? '') === 'Undergraduate') {
    $standing = undergraduate_classification_from_earned_credits($studentAuditAppliedCredits);
    $studentAuditAcademicProgress['classification'] = $standing['classification'];
    $studentAuditAcademicProgress['year'] = $standing['year'];
    $studentAuditAcademicProgress['year_label'] = 'Year ' . $standing['year'];
}
$studentAuditAcademicProgress['applied_credits'] = $studentAuditAppliedCredits;
$studentAuditDegreeCreditsRemaining = $studentAuditDegreeCreditTarget === null
    ? null
    : max(0, $studentAuditDegreeCreditTarget - $studentAuditAppliedCredits);
