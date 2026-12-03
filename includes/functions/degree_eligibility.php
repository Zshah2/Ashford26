<?php

declare(strict_types=1);

/** Shared Degree Audit and registration eligibility rules. */

function student_official_best_course_grades(PDO $pdo, int $studentID): array
{
	$best = [];
	foreach (student_official_grade_records($pdo, $studentID) as $record) {
		$courseID = (string) ($record['course_ID'] ?? '');
		$grade = strtoupper(trim((string) ($record['Grade'] ?? '')));
		$points = grade_points($grade);
		if ($courseID === '' || $points === null) continue;
		if (!isset($best[$courseID]) || $points > $best[$courseID]['points']) {
			$best[$courseID] = ['grade' => $grade, 'points' => $points];
		}
	}
	return $best;
}

/**
 * Build the student's mapped requirement state once per request. All credit
 * decisions use official transcript/published overall records; midterms and
 * unpublished grades are not completion evidence.
 */
function student_degree_eligibility_context(PDO $pdo, int $studentID): array
{
	$student = one($pdo,
		"SELECT st.student_Type, st.major_ID, gs.Program AS graduate_Program, gs.dept_ID AS graduate_dept_ID
		 FROM Student st LEFT JOIN Graduate_Student gs ON gs.student_ID=st.student_ID
		 WHERE st.student_ID=?", [$studentID]);
	if (!$student) return ['valid' => false, 'reason' => 'Student academic record was not found.'];

	$academicProgram = resolve_student_academic_program($pdo, $studentID);
	$majorIDs = array_values(array_unique(array_map(
		static fn(array $row): int => (int) $row['major_ID'],
		$academicProgram['audit_major_rows'] ?? []
	)));
	if (($student['student_Type'] ?? '') === 'Graduate' && !$majorIDs) {
		$programName = trim((string) ($student['graduate_Program'] ?? ''));
		if ($programName !== '') {
			$mappedMajor = one($pdo, 'SELECT major_ID FROM Major WHERE LOWER(TRIM(major_Name))=LOWER(TRIM(?)) LIMIT 1', [$programName]);
			if ($mappedMajor) $majorIDs[] = (int) $mappedMajor['major_ID'];
		}
	}
	$minorIDs = array_values(array_unique(array_map(
		static fn(array $row): int => (int) $row['minor_ID'],
		$academicProgram['minor_rows'] ?? []
	)));
	$level = (string) $student['student_Type'];
	$courseType = $level === 'Graduate' ? 'Graduate' : 'Undergraduate';
	$bestGrades = student_official_best_course_grades($pdo, $studentID);
	$officialRecords = student_official_grade_records($pdo, $studentID);
	$earnedCredits = student_earned_credits_from_records($officialRecords);
	$officialCRNs = [];
	foreach ($officialRecords as $record) $officialCRNs[(int) $record['CRN']] = true;

	$activeRows = all_rows($pdo,
		"SELECT cs.CRN, cs.course_ID, cs.semester_ID, s.semester_Name, c.course_Credits
		 FROM Enrollment e JOIN Course_Section cs ON cs.CRN=e.CRN AND cs.semester_ID=e.semester_ID
		 JOIN Course c ON c.course_ID=cs.course_ID JOIN Semester s ON s.semester_ID=cs.semester_ID
		 WHERE e.student_ID=? AND cs.is_Cancelled=0 ORDER BY s.semester_Start, cs.CRN", [$studentID]);
	$activeByCourse = [];
	$activeCreditsByCourse = [];
	foreach ($activeRows as $row) {
		if (isset($officialCRNs[(int) $row['CRN']])) continue;
		$courseID = (string) $row['course_ID'];
		$activeByCourse[$courseID][] = $row;
		$activeCreditsByCourse[$courseID] = (int) $row['course_Credits'];
	}
	$plannedCredits = array_sum($activeCreditsByCourse);

	$majorReqs = [];
	if ($majorIDs) {
		$marks = implode(',', array_fill(0, count($majorIDs), '?'));
		foreach (all_rows($pdo,
			"SELECT mr.major_ID, m.major_Name, mr.course_ID, mr.min_Grade_Req
			 FROM Major_Requirement mr JOIN Major m ON m.major_ID=mr.major_ID
			 WHERE mr.major_ID IN ($marks) ORDER BY m.major_Name,mr.course_ID", $majorIDs) as $row) {
			$majorReqs[(string) $row['course_ID']][] = $row;
		}
	}
	$minorReqs = [];
	if ($minorIDs) {
		$marks = implode(',', array_fill(0, count($minorIDs), '?'));
		foreach (all_rows($pdo,
			"SELECT mr.minor_ID, m.minor_Name, mr.course_ID, mr.min_Grade_Req
			 FROM Minor_Requirement mr JOIN Minor m ON m.minor_ID=mr.minor_ID
			 WHERE mr.minor_ID IN ($marks) ORDER BY m.minor_Name,mr.course_ID", $minorIDs) as $row) {
			$minorReqs[(string) $row['course_ID']][] = $row;
		}
	}

	$geAreas = [];
	$geCourseAreas = [];
	if ($level === 'Undergraduate') {
		foreach (all_rows($pdo,
			"SELECT a.area_code,a.area_name,a.minimum_courses,a.minimum_credits,
			        c.course_ID,c.course_Credits,c.course_Name
			 FROM Academic_General_Education_Area a
			 JOIN Academic_General_Education_Course map ON map.area_code=a.area_code
			 JOIN Course c ON c.course_ID=map.course_ID AND c.course_Type='Undergraduate'
			 ORDER BY a.area_code,c.course_ID") as $row) {
			$code = (string) $row['area_code'];
			$geAreas[$code] ??= [
				'code' => $code, 'name' => (string) $row['area_name'],
				'minimum_courses' => (int) $row['minimum_courses'],
				'minimum_credits' => (int) $row['minimum_credits'],
				'courses' => [], 'completed_courses' => [], 'active_courses' => [],
			];
			$courseID = (string) $row['course_ID'];
			$course = ['course_ID' => $courseID, 'course_Name' => (string) $row['course_Name'], 'course_Credits' => (int) $row['course_Credits']];
			$geAreas[$code]['courses'][$courseID] = $course;
			$geCourseAreas[$courseID][] = $code;
		}
		// Allocate a mapped course to one area only, and only while that area
		// still needs a course or credits. Completed records are allocated
		// before active registrations so they retain precedence.
		$areaNeedsCourse = static function (array $area, string $bucket): bool {
			$courses = $area[$bucket];
			return count($courses) < $area['minimum_courses']
				|| array_sum(array_column($courses, 'course_Credits')) < $area['minimum_credits'];
		};
		$geUsed = [];
		foreach (array_keys($bestGrades) as $courseID) {
			if (!grade_meets($bestGrades[$courseID]['grade'], 'C-')) continue;
			foreach ($geCourseAreas[$courseID] ?? [] as $areaCode) {
				if (!$areaNeedsCourse($geAreas[$areaCode], 'completed_courses')) continue;
				$geAreas[$areaCode]['completed_courses'][$courseID] = $geAreas[$areaCode]['courses'][$courseID];
				$geUsed[$courseID] = true;
				break;
			}
		}
		foreach ($activeByCourse as $courseID => $_active) {
			if (isset($geUsed[$courseID])) continue;
			foreach ($geCourseAreas[$courseID] ?? [] as $areaCode) {
				if (!$areaNeedsCourse($geAreas[$areaCode], 'active_courses')) continue;
				$geAreas[$areaCode]['active_courses'][$courseID] = $geAreas[$areaCode]['courses'][$courseID];
				$geUsed[$courseID] = true;
				break;
			}
		}
	}

	$degreeType = $level === 'Graduate' ? 'Graduate' : 'Undergraduate';
	$programCode = $degreeType === 'Undergraduate' ? '' : (stripos((string) $student['graduate_Program'], 'phd') !== false ? 'PhD' : "Master's");
	$targetRow = one($pdo, 'SELECT minimum_credits FROM Academic_Degree_Credit_Requirement WHERE degree_type=? AND program_name=?', [$degreeType, $programCode]);
	$degreeCreditTarget = $targetRow ? (int) $targetRow['minimum_credits'] : null;

	$majorElectives = [];
	if ($majorIDs) {
		$marks = implode(',', array_fill(0, count($majorIDs), '?'));
		foreach (all_rows($pdo, "SELECT course_ID FROM Academic_Major_Elective_Course WHERE major_ID IN ($marks)", $majorIDs) as $row) $majorElectives[(string) $row['course_ID']] = true;
	}
	$minorElectives = [];
	if ($minorIDs) {
		$marks = implode(',', array_fill(0, count($minorIDs), '?'));
		foreach (all_rows($pdo, "SELECT course_ID FROM Academic_Minor_Elective_Course WHERE minor_ID IN ($marks)", $minorIDs) as $row) $minorElectives[(string) $row['course_ID']] = true;
	}
	$freeElectives = [];
	foreach (all_rows($pdo, 'SELECT course_ID FROM Academic_Free_Elective_Course') as $row) $freeElectives[(string) $row['course_ID']] = true;
	$graduateProgramCourses = [];
	if ($level === 'Graduate' && trim((string) $student['graduate_Program']) !== '') {
		foreach (all_rows($pdo,
			"SELECT course_ID,program_course_role FROM Academic_Graduate_Program_Course
			 WHERE BINARY program_name=BINARY ? AND dept_ID=?", [(string) $student['graduate_Program'], (int) ($student['graduate_dept_ID'] ?? 0)]) as $row) {
			$graduateProgramCourses[(string) $row['course_ID']] = (string) $row['program_course_role'];
		}
	}

	return [
		'valid' => true, 'student_ID' => $studentID, 'student_Type' => $level,
		'course_Type' => $courseType, 'major_IDs' => $majorIDs, 'minor_IDs' => $minorIDs,
		'best_grades' => $bestGrades, 'earned_credits' => $earnedCredits,
		'planned_credits' => $plannedCredits, 'active_by_course' => $activeByCourse,
		'major_requirements' => $majorReqs, 'minor_requirements' => $minorReqs,
		'ge_areas' => $geAreas, 'ge_course_areas' => $geCourseAreas,
		'major_electives' => $majorElectives, 'minor_electives' => $minorElectives,
		'free_electives' => $freeElectives, 'graduate_program_courses' => $graduateProgramCourses,
		'degree_credit_target' => $degreeCreditTarget,
	];
}

/** Evaluate one catalog course against its outstanding mapped requirements. */
function student_degree_course_eligibility_from_context(array $context, string $courseID, ?array $course = null): array
{
	if (empty($context['valid'])) return ['eligible' => false, 'label' => '', 'matches' => [], 'reason' => $context['reason'] ?? 'Academic program is unavailable.'];
	if (!$course) return ['eligible' => false, 'label' => '', 'matches' => [], 'reason' => 'Course was not found in the catalog.'];
	if ((string) $course['course_Type'] !== (string) $context['course_Type']) {
		return ['eligible' => false, 'label' => '', 'matches' => [], 'reason' => 'Course level does not match your undergraduate or graduate program.'];
	}
	if (!empty($context['active_by_course'][$courseID])) {
		return ['eligible' => false, 'label' => '', 'matches' => [], 'reason' => 'You already have this course registered in an active term.'];
	}
	$grade = $context['best_grades'][$courseID]['grade'] ?? null;
	$matches = [];
	foreach ($context['major_requirements'][$courseID] ?? [] as $req) {
		if ($grade === null || !grade_meets($grade, (string) $req['min_Grade_Req'])) $matches[] = ['type' => 'Major Requirement', 'program' => (string) $req['major_Name'], 'min_grade' => (string) $req['min_Grade_Req']];
	}
	foreach ($context['minor_requirements'][$courseID] ?? [] as $req) {
		if ($grade === null || !grade_meets($grade, (string) $req['min_Grade_Req'])) $matches[] = ['type' => 'Minor Requirement', 'program' => (string) $req['minor_Name'], 'min_grade' => (string) $req['min_Grade_Req']];
	}
	foreach ($context['ge_course_areas'][$courseID] ?? [] as $areaCode) {
		$area = $context['ge_areas'][$areaCode];
		$completedCount = count($area['completed_courses']);
		$completedCredits = array_sum(array_column($area['completed_courses'], 'course_Credits'));
		$activeCount = count($area['active_courses']);
		$activeCredits = array_sum(array_column($area['active_courses'], 'course_Credits'));
		if ($completedCount + $activeCount < $area['minimum_courses'] || $completedCredits + $activeCredits < $area['minimum_credits']) {
			$matches[] = ['type' => 'General Education', 'program' => (string) $area['name'], 'min_grade' => 'C-'];
		}
	}
	$target = $context['degree_credit_target'];
	$hasDegreeCreditNeed = $target !== null && ($context['earned_credits'] + $context['planned_credits']) < $target;
	$mappedElective = isset($context['free_electives'][$courseID])
		|| isset($context['major_electives'][$courseID])
		|| isset($context['minor_electives'][$courseID]);
	if ($context['student_Type'] === 'Graduate' && isset($context['graduate_program_courses'][$courseID])) $mappedElective = true;
	if ($hasDegreeCreditNeed && $mappedElective && $grade === null) {
		$matches[] = ['type' => 'Elective', 'program' => 'Approved program/free elective', 'min_grade' => 'D'];
	}
	if ($matches) {
		$priority = ['Major Requirement' => 0, 'Minor Requirement' => 1, 'General Education' => 2, 'Elective' => 3];
		usort($matches, static fn(array $a, array $b): int => ($priority[$a['type']] ?? 9) <=> ($priority[$b['type']] ?? 9));
		$label = (string) $matches[0]['type'];
		return ['eligible' => true, 'label' => $label, 'matches' => $matches, 'reason' => 'Eligible for ' . $label . ': ' . (string) $matches[0]['program'] . '.'];
	}
	$alreadySatisfied = $grade !== null;
	return [
		'eligible' => false, 'label' => '', 'matches' => [],
		'reason' => $alreadySatisfied
			? 'This course already has a qualifying official grade or does not contribute to an outstanding requirement.'
			: 'This course is not mapped to an outstanding major, minor, General Education, graduate program, or approved elective requirement.',
	];
}

function student_degree_course_eligibility(PDO $pdo, int $studentID, string $courseID, ?array $course = null): array
{
	if ($course === null) $course = one($pdo, 'SELECT course_ID,course_Name,course_Credits,course_Type FROM Course WHERE course_ID=?', [$courseID]);
	$context = student_degree_eligibility_context($pdo, $studentID);
	return student_degree_course_eligibility_from_context($context, $courseID, $course);
}

function student_degree_course_eligibility_map(PDO $pdo, int $studentID, array $courses): array
{
	$context = student_degree_eligibility_context($pdo, $studentID);
	$result = [];
	foreach ($courses as $course) {
		$id = (string) ($course['course_ID'] ?? '');
		if ($id !== '') $result[$id] = student_degree_course_eligibility_from_context($context, $id, $course);
	}
	return $result;
}
