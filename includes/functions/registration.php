<?php

declare(strict_types=1);

// Student-side registration checks.

// Cancelled sections cannot receive new registrations.
function section_is_cancelled(PDO $pdo, int $crn): bool
{
	$section = one(
		$pdo,
		"SELECT is_Cancelled
		FROM Course_Section
		WHERE CRN = ?",
		[$crn]
	);

	return $section !== null && (int) $section['is_Cancelled'] === 1;
}

// Load a section with its course information for the checks below.
function registration_section(PDO $pdo, int $crn): ?array
{
	return one(
		$pdo,
		"SELECT
			Course_Section.*,
			Course.course_Credits,
			Course.course_Type,
			Course.course_level,
			Course.course_ID
		FROM Course_Section
		JOIN Course
			ON Course.course_ID = Course_Section.course_ID
		WHERE Course_Section.CRN = ?",
		[$crn]
	);
}

// Student holds block registration.
function check_student_holds(PDO $pdo, int $studentID): ?string
{
	$hold = one(
		$pdo,
		"SELECT 1
		FROM Student_Hold
		WHERE student_ID = ?
		LIMIT 1",
		[$studentID]
	);

	return $hold
		? 'Registration blocked: you have a hold.'
		: null;
}

// A section must have seats left.
function check_section_seats(array $section): ?string
{
	return (int) $section['available_Seats'] <= 0
		? 'Registration blocked: no seats are available.'
		: null;
}

// A student cannot register for the same section twice.
function check_already_registered(PDO $pdo, int $studentID, int $crn): ?string
{
	$registered = one(
		$pdo,
		"SELECT 1
		FROM Enrollment
		WHERE student_ID = ?
		AND CRN = ?",
		[$studentID, $crn]
	);

	return $registered
		? 'You are already registered for this section.'
		: null;
}

// A passing course cannot be retaken.
function check_course_already_passed(PDO $pdo, int $studentID, array $section): ?string
{
	$passed = false;
	foreach (student_official_grade_records($pdo, $studentID) as $record) {
		$points = grade_points((string) ($record['Grade'] ?? ''));
		if ((string) $record['course_ID'] === (string) $section['course_ID']
			&& $points !== null && $points >= 1.0) {
			$passed = true;
			break;
		}
	}
	if ($passed) {
		$eligibility = student_degree_course_eligibility($pdo, $studentID, (string) $section['course_ID'], [
			'course_ID' => (string) $section['course_ID'],
			'course_Name' => '',
			'course_Credits' => (int) $section['course_Credits'],
			'course_Type' => (string) $section['course_Type'],
		]);
		// A catalog repeat is permitted only when an official grade failed to
		// meet a still-outstanding mapped program/GE requirement for this course.
		if (!empty($eligibility['eligible'])) return null;
	}

	return $passed
		? 'Registration blocked: you already passed this course.'
		: null;
}

/** Promote the earliest currently eligible waitlisted student when a seat opens. */
function promote_eligible_waitlist_student(PDO $pdo, int $crn, int $semesterID, int $roomCapacity): ?int
{
	$capacity = min(10, max(0, $roomCapacity));
	$enrolled = (int) (one($pdo,
		'SELECT COUNT(*) AS total FROM Enrollment WHERE CRN=? AND semester_ID=?', [$crn, $semesterID]
	)['total'] ?? 0);
	if ($enrolled >= $capacity) return null;

	$candidates = all_rows($pdo,
		'SELECT student_ID FROM Waitlist
		 WHERE CRN=? AND semester_ID=? AND enrolled_At IS NULL
		 ORDER BY position,student_ID FOR UPDATE', [$crn, $semesterID]);
	foreach ($candidates as $candidate) {
		$candidateID = (int) $candidate['student_ID'];
		one($pdo, 'SELECT student_ID FROM Student WHERE student_ID=? FOR UPDATE', [$candidateID]);
		[$eligible] = registration_check($pdo, $candidateID, $crn, false);
		if (!$eligible) continue;
		$pdo->prepare('INSERT INTO Enrollment (student_ID,CRN,semester_ID) VALUES (?,?,?)')
			->execute([$candidateID, $crn, $semesterID]);
		synchronize_student_term_status_or_fail($pdo, $candidateID, $semesterID);
		$updated = $pdo->prepare('UPDATE Waitlist SET enrolled_At=CURRENT_TIMESTAMP WHERE student_ID=? AND CRN=? AND semester_ID=? AND enrolled_At IS NULL');
		$updated->execute([$candidateID, $crn, $semesterID]);
		if ($updated->rowCount() !== 1) {
			throw new RuntimeException('Waitlist entry changed during promotion.');
		}
		return $candidateID;
	}
	return null;
}
