<?php

declare(strict_types=1);

// Grade conversion helpers.

// Convert a letter grade to grade points (null for non-grade values)
function grade_points(?string $grade): ?float
{
	$grade = strtoupper(trim((string) $grade));
	$points = grade_point_scale();
	return $points[$grade] ?? null;
}

// Existing grade scale shared by roster editing and academic calculations.
function grade_point_scale(): array
{
	return [
		'A'  => 4.0,
		'A-' => 3.7,
		'B+' => 3.3,
		'B'  => 3.0,
		'B-' => 2.7,
		'C+' => 2.3,
		'C'  => 2.0,
		'C-' => 1.7,
		'D+' => 1.3,
		'D'  => 1.0,
		'F'  => 0.0,
	];
}

/**
 * Convert published component letters to the nearest existing letter value
 * after applying the roster's 40/60 weighting. Missing or non-point grades
 * do not become zero. On an exact midpoint the lower grade point is retained.
 */
function weighted_overall_letter_grade(?string $midterm, ?string $final): ?string
{
	$midtermPoints = grade_points($midterm);
	$finalPoints = grade_points($final);
	if ($midtermPoints === null || $finalPoints === null) {
		return null;
	}

	$weightedPoints = ($midtermPoints * 0.40) + ($finalPoints * 0.60);
	$nearestGrade = null;
	$nearestPoints = null;
	$nearestDistance = INF;
	foreach (grade_point_scale() as $grade => $points) {
		$distance = abs($weightedPoints - $points);
		if ($distance < $nearestDistance - 0.0000001
			|| (abs($distance - $nearestDistance) <= 0.0000001
				&& ($nearestPoints === null || $points < $nearestPoints))) {
			$nearestGrade = $grade;
			$nearestPoints = $points;
			$nearestDistance = $distance;
		}
	}

	return $nearestGrade;
}

/**
 * Resolve a student-facing course status without treating registrations as
 * completed history. Spring 2027 stays Registered because future Enrollment
 * grade values are not transcript results.
 */
function student_course_status(?string $grade, string $semesterName, bool $isEnrollment): string
{
	if ($isEnrollment && $semesterName === 'Spring 2027') {
		return 'Registered';
	}

	$normalizedGrade = strtoupper(trim((string) $grade));
	if ($normalizedGrade === '') {
		if ($isEnrollment && $semesterName === 'Fall 2026') {
			return 'In Progress';
		}

		return $isEnrollment ? 'Registered' : 'Not Started';
	}

	if (in_array($normalizedGrade, ['W', 'WD', 'WITHDRAWN'], true)) {
		return 'Withdrawn';
	}

	$points = grade_points($normalizedGrade);
	if ($points === null) {
		// Incomplete or other non-final grade codes do not become a pass/fail.
		return 'In Progress';
	}

	return $points >= 1.0 ? 'Completed' : 'Failed';
}


// Does a recorded grade satisfy a minimum grade requirement?
function grade_meets(?string $grade, string $minGrade): bool
{
	$earned = grade_points($grade);
	$required = grade_points($minGrade);

	if ($earned === null || $required === null) {
		return false;
	}

	return $earned >= $required;
}

/**
 * Count credits from passing courses once, even when the official ledger
 * contains multiple historical attempts for the same course.
 *
 * @param array<int, array<string, mixed>> $officialRecords
 */
function student_earned_credits_from_records(array $officialRecords): int
{
	$earnedByCourse = [];
	foreach ($officialRecords as $record) {
		$points = grade_points((string) ($record['Grade'] ?? ''));
		if ($points === null || $points < 1.0) {
			continue;
		}
		$courseID = (string) ($record['course_ID'] ?? $record['course_Code'] ?? '');
		if ($courseID === '' || isset($earnedByCourse[$courseID])) continue;
		$earnedByCourse[$courseID] = max(0, (int) ($record['course_Credits'] ?? 0));
	}
	return array_sum($earnedByCourse);
}

/** Map official undergraduate earned credits to the user's published year bands. */
function undergraduate_classification_from_earned_credits(int $earnedCredits): array
{
	$year = match (true) {
		$earnedCredits < 30 => 1,
		$earnedCredits < 60 => 2,
		$earnedCredits < 90 => 3,
		default => 4,
	};
	$classification = [1 => 'Freshman', 2 => 'Sophomore', 3 => 'Junior', 4 => 'Senior'][$year];
	return ['year' => $year, 'classification' => $classification];
}

/**
 * Shared academic progress for all student-facing and Admin student views.
 * Earned credits come only from the official grade ledger. Graduate level and
 * FT/PT enrollment classification are returned independently from class year.
 *
 * @param array<int, array<string, mixed>>|null $officialRecords
 */
function student_academic_progress(PDO $pdo, int $studentID, ?array $officialRecords = null): array
{
	$student = one(
		$pdo,
		"SELECT st.student_Type, st.student_Year,
		        ug.undergraduate_student_Type, gs.graduate_Student_Type,
		        fg.year AS graduate_program_year
		 FROM Student st
		 LEFT JOIN Undergraduate ug ON ug.student_ID = st.student_ID
		 LEFT JOIN Graduate_Student gs ON gs.student_ID = st.student_ID
		 LEFT JOIN Full_Time_Graduate fg ON fg.student_ID = st.student_ID
		 WHERE st.student_ID = ?",
		[$studentID]
	);
	$records = $officialRecords ?? student_official_grade_records($pdo, $studentID);
	$earnedCredits = student_earned_credits_from_records($records);
	$type = (string) ($student['student_Type'] ?? '');
	$enrollmentType = $type === 'Graduate'
		? (string) ($student['graduate_Student_Type'] ?? '')
		: (string) ($student['undergraduate_student_Type'] ?? '');
	if (!in_array($enrollmentType, ['Full-Time', 'Part-Time'], true)) {
		$enrollmentType = 'Not recorded';
	}

	if ($type === 'Graduate') {
		$year = (int) ($student['student_Year'] ?? 0);
		return [
			'earned_credits' => $earnedCredits,
			'academic_level' => 'Graduate',
			'classification' => 'Graduate',
			'year' => $year,
			'year_label' => $year > 0 ? 'Year ' . $year : 'Not recorded',
			'enrollment_type' => $enrollmentType,
		];
	}

	$standing = undergraduate_classification_from_earned_credits($earnedCredits);
	return [
		'earned_credits' => $earnedCredits,
		'academic_level' => 'Undergraduate',
		'classification' => $standing['classification'],
		'year' => $standing['year'],
		'year_label' => 'Year ' . $standing['year'],
		'enrollment_type' => $enrollmentType,
	];
}

/** Keep persisted Student.student_Year synchronized after an official grade change. */
function sync_student_academic_year(PDO $pdo, int $studentID): bool
{
	$profile = one($pdo, 'SELECT student_Type FROM Student WHERE student_ID = ? FOR UPDATE', [$studentID]);
	if (!$profile || (string) $profile['student_Type'] !== 'Undergraduate') {
		return false;
	}
	$progress = student_academic_progress($pdo, $studentID);
	$statement = $pdo->prepare('UPDATE Student SET student_Year = ? WHERE student_ID = ? AND student_Year <> ?');
	$statement->execute([$progress['year'], $studentID, $progress['year']]);
	return $statement->rowCount() > 0;
}

/**
 * Return a student's completed-course ledger using the published overall
 * grade as the single current official grade source. Student_History remains
 * the source for pre-existing historical attempts; when an official overall
 * grade exists for the same CRN, that historical row is suppressed so GPA,
 * transcripts, degree audits, and prerequisite checks cannot double-count it.
 */
function student_official_grade_records(PDO $pdo, int $studentID): array
{
	return all_rows(
		$pdo,
		"SELECT sh.CRN, sh.course_ID, sh.semester_ID, sh.Grade,
		        c.course_Name, c.course_Credits,
		        s.semester_Name, s.semester_Start,
		        0 AS is_transfer_credit, NULL AS transfer_source_term, 0 AS is_synthetic_transfer
		 FROM Student_History sh
		 JOIN Course c ON c.course_ID = sh.course_ID
		 JOIN Semester s ON s.semester_ID = sh.semester_ID
		 WHERE sh.student_ID = ?
		   AND NOT EXISTS (
		       SELECT 1 FROM Overall_Grade og
		       WHERE og.student_ID = sh.student_ID
		         AND og.CRN = sh.CRN
		         AND og.is_Published = 1
		   )
		 UNION ALL
		 SELECT og.CRN, cs.course_ID, cs.semester_ID,
		        og.overall_Grade AS Grade,
		        c.course_Name, c.course_Credits,
		        s.semester_Name, s.semester_Start,
		        0 AS is_transfer_credit, NULL AS transfer_source_term, 0 AS is_synthetic_transfer
		 FROM Overall_Grade og
		 JOIN Course_Section cs ON cs.CRN = og.CRN
		 JOIN Course c ON c.course_ID = cs.course_ID
		 JOIN Semester s ON s.semester_ID = cs.semester_ID
		 WHERE og.student_ID = ?
		   AND og.is_Published = 1
		   AND og.overall_Grade IS NOT NULL
		 UNION ALL
		 SELECT NULL AS CRN, tc.course_ID, s.semester_ID,
		        tc.transfer_Grade AS Grade,
		        c.course_Name, tc.course_Credits,
		        s.semester_Name, s.semester_Start,
		        1 AS is_transfer_credit, tc.source_Term AS transfer_source_term, tc.is_Synthetic AS is_synthetic_transfer
		 FROM Student_Transfer_Credit tc
		 JOIN Course c ON c.course_ID = tc.course_ID
		 JOIN Semester s ON s.semester_Name = tc.source_Term
		 WHERE tc.student_ID = ? AND tc.is_Approved = 1
		 ORDER BY semester_Start, is_transfer_credit, CRN",
		[$studentID, $studentID, $studentID]
	);
}

/** GPA from official transcript grades, with an initial display for new freshmen. */
function student_gpa_summary(PDO $pdo, int $studentID): array
{
	$pointsTotal = 0.0;
	$creditsTotal = 0;
	foreach (student_official_grade_records($pdo, $studentID) as $record) {
		if (!empty($record['is_transfer_credit'])) continue;
		$points = grade_points((string) ($record['Grade'] ?? ''));
		$credits = (int) ($record['course_Credits'] ?? 0);
		if ($points === null || $credits <= 0) continue;
		$pointsTotal += $points * $credits;
		$creditsTotal += $credits;
	}
	if ($creditsTotal > 0) return ['gpa' => round($pointsTotal / $creditsTotal, 2), 'is_initial' => false, 'graded_credits' => $creditsTotal];
	$student = one($pdo, 'SELECT student_Year FROM Student WHERE student_ID = ?', [$studentID]);
	if ((int) ($student['student_Year'] ?? 0) === 1) return ['gpa' => 4.0, 'is_initial' => true, 'graded_credits' => 0];
	return ['gpa' => null, 'is_initial' => false, 'graded_credits' => 0];
}
