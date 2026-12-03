<?php

declare(strict_types=1);

/**
 * Archive a section's roster and grade snapshots, then remove its live
 * enrollment rows. Call inside the same transaction that marks the section
 * cancelled. Attendance and Student_History remain in their source tables.
 */
function archive_and_remove_section_enrollments(
	PDO $pdo,
	int $crn,
	int $semesterId,
	string $reason,
	?int $cancelledBy
): int {
	if (!$pdo->inTransaction()) {
		throw new LogicException('Section cancellation must run inside a transaction.');
	}

	$archive = $pdo->prepare(
		'INSERT INTO Cancelled_Enrollment_Archive
		 (student_ID, CRN, semester_ID, course_ID, course_Credits,
		  enrollment_Grade, enrollment_Midterm_Grade, midterm_Submitted_At,
		  midterm_Grade, midterm_is_Published, midterm_graded_By,
		  final_Grade, final_is_Published, final_graded_By,
		  overall_Grade, overall_is_Published, overall_graded_By,
		  cancellation_Reason, cancelled_By_User_ID)
		 SELECT e.student_ID, e.CRN, e.semester_ID, cs.course_ID, c.course_Credits,
		        e.Grade, e.midterm_Grade, e.midterm_Submitted_At,
		        mg.midterm_Grade, mg.is_Published, mg.graded_By,
		        fg.final_Grade, fg.is_Published, fg.graded_By,
		        og.overall_Grade, og.is_Published, og.graded_By,
		        ?, ?
		 FROM Enrollment e
		 JOIN Course_Section cs ON cs.CRN = e.CRN AND cs.semester_ID = e.semester_ID
		 JOIN Course c ON c.course_ID = cs.course_ID
		 LEFT JOIN Midterm_Grade mg ON mg.student_ID = e.student_ID AND mg.CRN = e.CRN
		 LEFT JOIN Final_Grade fg ON fg.student_ID = e.student_ID AND fg.CRN = e.CRN
		 LEFT JOIN Overall_Grade og ON og.student_ID = e.student_ID AND og.CRN = e.CRN
		 WHERE e.CRN = ? AND e.semester_ID = ?'
	);
	$archive->execute([$reason, $cancelledBy, $crn, $semesterId]);

	$delete = $pdo->prepare('DELETE FROM Enrollment WHERE CRN = ? AND semester_ID = ?');
	$delete->execute([$crn, $semesterId]);
	$removed = $delete->rowCount();
	if ($removed !== $archive->rowCount()) {
		throw new RuntimeException('The archived roster count did not match the removed roster count.');
	}

	return $removed;
}

/**
 * Reclassify the affected student's term status from the remaining active
 * roster and keep the matching student subtype row in sync.
 */
function synchronize_student_term_status(PDO $pdo, int $studentId, int $semesterId): ?array
{
	$student = one($pdo, 'SELECT student_Type, student_Year FROM Student WHERE student_ID = ? FOR UPDATE', [$studentId]);
	if ($student === null) return null;

	$row = one(
		$pdo,
		' SELECT COALESCE(SUM(c.course_Credits), 0) AS credits
		  FROM Enrollment e
		  JOIN Course_Section cs ON cs.CRN = e.CRN AND cs.semester_ID = e.semester_ID
		  JOIN Course c ON c.course_ID = cs.course_ID
		  WHERE e.student_ID = ? AND e.semester_ID = ? AND cs.is_Cancelled = 0',
		[$studentId, $semesterId]
	);
	$credits = (int) ($row['credits'] ?? 0);
	$level = (string) $student['student_Type'];
	$isFullTime = $level === 'Graduate' ? $credits >= GRADUATE_SEMESTER_FULL_TIME_CREDITS : $credits >= 12;
	$status = $isFullTime ? 'Full-Time' : 'Part-Time';

	if ($level === 'Undergraduate') {
		$old = one($pdo, 'SELECT Status, credits_Earned FROM Full_Time_Undergraduate WHERE student_ID = ?', [$studentId]);
		if ($old === null) {
			$old = one($pdo, 'SELECT Status, credits_Earned FROM Part_Time_Undergraduate WHERE student_ID = ?', [$studentId]);
		}
		$studentSubtype = one($pdo, 'SELECT dept_ID FROM Undergraduate WHERE student_ID = ? FOR UPDATE', [$studentId]);
		if ($studentSubtype === null) return ['credits' => $credits, 'status' => $status, 'level' => $level, 'subtype_missing' => true];
		$pdo->prepare('UPDATE Undergraduate SET undergraduate_student_Type = ? WHERE student_ID = ?')->execute([$status, $studentId]);
		if ($isFullTime) {
			$pdo->prepare('DELETE FROM Part_Time_Undergraduate WHERE student_ID = ?')->execute([$studentId]);
			$pdo->prepare(
				'INSERT INTO Full_Time_Undergraduate (student_ID, Status, min_Credits, max_Credits, credits_Earned)
				 VALUES (?, ?, 12, 16, ?) ON DUPLICATE KEY UPDATE Status = VALUES(Status), min_Credits = 12, max_Credits = 16'
			)->execute([$studentId, (string) ($old['Status'] ?? 'Continuing'), (int) ($old['credits_Earned'] ?? 0)]);
		} else {
			$pdo->prepare('DELETE FROM Full_Time_Undergraduate WHERE student_ID = ?')->execute([$studentId]);
			$pdo->prepare(
				'INSERT INTO Part_Time_Undergraduate (student_ID, Status, min_Credits, max_Credits, credits_Earned)
				 VALUES (?, ?, 4, 8, ?) ON DUPLICATE KEY UPDATE Status = VALUES(Status), min_Credits = 4, max_Credits = 8'
			)->execute([$studentId, (string) ($old['Status'] ?? 'Continuing'), (int) ($old['credits_Earned'] ?? 0)]);
		}
	} elseif ($level === 'Graduate') {
		$old = one(
			$pdo,
			' SELECT year, credits_Earned, Thesis FROM Full_Time_Graduate WHERE student_ID = ?',
			[$studentId]
		);
		if ($old === null) $old = ['year' => 1, 'credits_Earned' => 0, 'Thesis' => null];
		$graduate = one($pdo, 'SELECT student_ID FROM Graduate_Student WHERE student_ID = ? FOR UPDATE', [$studentId]);
		if ($graduate === null) return ['credits' => $credits, 'status' => $status, 'level' => $level, 'subtype_missing' => true];
		$pdo->prepare('UPDATE Graduate_Student SET graduate_Student_Type = ? WHERE student_ID = ?')->execute([$status, $studentId]);
		if ($isFullTime) {
			$pdo->prepare('DELETE FROM Part_Time_Graduate WHERE student_ID = ?')->execute([$studentId]);
			$pdo->prepare(
				'INSERT INTO Full_Time_Graduate (student_ID, year, credits_Earned, Thesis) VALUES (?, ?, ?, ?)
				 ON DUPLICATE KEY UPDATE year = VALUES(year), credits_Earned = VALUES(credits_Earned), Thesis = VALUES(Thesis)'
			)->execute([$studentId, (int) ($old['year'] ?? $student['student_Year'] ?? 1), (int) ($old['credits_Earned'] ?? 0), $old['Thesis'] ?? null]);
		} else {
			$pdo->prepare('DELETE FROM Full_Time_Graduate WHERE student_ID = ?')->execute([$studentId]);
			$pdo->prepare('INSERT IGNORE INTO Part_Time_Graduate (student_ID) VALUES (?)')->execute([$studentId]);
		}
	}

	return ['credits' => $credits, 'status' => $status, 'level' => $level, 'subtype_missing' => false];
}

/** Keep registration-changing transactions from committing a stale subtype. */
function synchronize_student_term_status_or_fail(PDO $pdo, int $studentId, int $semesterId): array
{
	$result = synchronize_student_term_status($pdo, $studentId, $semesterId);
	if ($result === null || !empty($result['subtype_missing'])) {
		throw new RuntimeException("Student workload classification could not be synchronized for {$studentId}.");
	}
	return $result;
}
