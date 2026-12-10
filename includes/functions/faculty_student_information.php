<?php

declare(strict_types=1);

/** Return whether this faculty member has a current/historical course relationship or advising assignment. */
function faculty_can_view_student_information(PDO $pdo, int $facultyID, int $studentID, ?int $crn = null, ?int $semesterID = null): bool
{
	if ($facultyID <= 0 || $studentID <= 0) return false;
	if ($crn !== null && $semesterID !== null) {
		$active = one($pdo, 'SELECT 1 AS allowed FROM Enrollment e JOIN Course_Section cs ON cs.CRN=e.CRN AND cs.semester_ID=e.semester_ID WHERE e.student_ID=? AND e.CRN=? AND e.semester_ID=? AND cs.faculty_ID=? LIMIT 1', [$studentID, $crn, $semesterID, $facultyID]);
		if ($active !== null) return true;
		$historical = one($pdo, 'SELECT 1 AS allowed FROM Faculty_Roster_History fh JOIN Student_History sh ON sh.CRN=fh.CRN AND sh.semester_ID=fh.semester_ID AND sh.course_ID=fh.course_ID WHERE sh.student_ID=? AND fh.CRN=? AND fh.semester_ID=? AND fh.faculty_ID=? AND (fh.is_demo_access=0 OR EXISTS (SELECT 1 FROM Archived_Demo_Grade dg WHERE dg.student_ID=sh.student_ID AND dg.CRN=sh.CRN AND dg.semester_ID=sh.semester_ID)) LIMIT 1', [$studentID, $crn, $semesterID, $facultyID]);
		return $historical !== null || one($pdo, 'SELECT 1 AS allowed FROM Advisor WHERE faculty_ID = ? AND student_ID = ? LIMIT 1', [$facultyID, $studentID]) !== null;
	}
	if (one($pdo, 'SELECT 1 AS allowed FROM Advisor WHERE faculty_ID = ? AND student_ID = ? LIMIT 1', [$facultyID, $studentID]) !== null) return true;
	return one($pdo, 'SELECT 1 AS allowed FROM Enrollment e JOIN Course_Section cs ON cs.CRN=e.CRN AND cs.semester_ID=e.semester_ID WHERE e.student_ID=? AND cs.faculty_ID=? LIMIT 1', [$studentID, $facultyID]) !== null
		|| one($pdo, 'SELECT 1 AS allowed FROM Faculty_History fh JOIN Student_History sh ON sh.CRN=fh.CRN AND sh.semester_ID=fh.semester_ID AND sh.course_ID=fh.course_ID WHERE sh.student_ID=? AND fh.faculty_ID=? LIMIT 1', [$studentID, $facultyID]) !== null;
}
