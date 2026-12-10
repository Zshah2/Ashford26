<?php
declare(strict_types=1);

require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/helpers.php';
require_once __DIR__ . '/attendance-support.php';

require_role(['Faculty']);
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
	http_response_code(405);
	header('Allow: POST');
	exit('Method not allowed.');
}
csrf_verify();

$facultyID = (int) ($_SESSION['user_id'] ?? 0);
$studentID = filter_var($_POST['student_id'] ?? null, FILTER_VALIDATE_INT);
$crn = filter_var($_POST['crn'] ?? null, FILTER_VALIDATE_INT);
$semesterID = filter_var($_POST['semester_id'] ?? null, FILTER_VALIDATE_INT);
$date = trim((string) ($_POST['attendance_date'] ?? ''));
$requestedStatus = trim((string) ($_POST['requested_status'] ?? ''));
$attendanceSource = trim((string) ($_POST['attendance_source'] ?? 'Demo'));
$reason = trim((string) ($_POST['reason'] ?? ''));
$returnURL = url('faculty/attendance-history.php?semester_ID=' . max(0, (int) $semesterID) . '&crn=' . max(0, (int) $crn));
$finish = static function (string $type, string $message) use ($returnURL): never {
	redirect_with_flash($returnURL, $type, $message);
};

if ($studentID === false || $studentID <= 0 || $crn === false || $crn <= 0
	|| $semesterID === false || $semesterID <= 0
	|| !faculty_attendance_date_is_valid($date)
	|| !in_array($requestedStatus, ['Present', 'Absent', 'Late', 'Excused'], true)) {
	$finish('error', 'Choose a valid archived attendance record and replacement status.');
}
if ($reason === '' || mb_strlen($reason) > 500) {
	$finish('error', 'Enter a reason of 1 to 500 characters.');
}

try {
	$pdo->beginTransaction();
	if (!in_array($attendanceSource, ['Demo', 'Official'], true)) {
		throw new DomainException('Choose a valid attendance record.');
	}
	if ($attendanceSource === 'Official') {
        $officialTerm = one($pdo, 'SELECT semester_Name FROM Semester WHERE semester_ID=?', [(int) $semesterID]);
        if (!$officialTerm || (string) $officialTerm['semester_Name'] !== 'Fall 2026') {
            throw new DomainException('Request not submitted: official attendance corrections are only available for Fall 2026. This past-term record is read-only here; no attendance was changed.');
        }
		$record = one($pdo,
				"SELECT a.Present_Absent
				 FROM Attendance a
				 JOIN Course_Section cs ON cs.CRN=a.CRN
				 JOIN Semester s ON s.semester_ID=cs.semester_ID
				 WHERE a.student_ID=? AND a.CRN=? AND cs.semester_ID=?
				   AND a.attendance_Date=? AND s.semester_Name='Fall 2026'
				   AND (cs.faculty_ID=? OR EXISTS (
				     SELECT 1 FROM Faculty_Roster_History fh
				     WHERE fh.CRN=cs.CRN AND fh.semester_ID=cs.semester_ID AND fh.faculty_ID=?
				   ) OR EXISTS (
				     SELECT 1 FROM Academic_Faculty_Assignment_Repair_Archive ar
				     WHERE ar.CRN=cs.CRN AND ar.semester_ID=cs.semester_ID
				       AND ar.course_ID COLLATE utf8mb4_unicode_ci=cs.course_ID
				       AND TRIM(ar.reason)<>'' AND ar.prior_faculty_ID=?
				   ))
				   AND EXISTS (SELECT 1 FROM Attendance_Submission sub
				     WHERE sub.CRN=cs.CRN AND sub.semester_ID=cs.semester_ID
				       AND sub.attendance_Date=a.attendance_Date)
				 FOR UPDATE",
				[(int)$studentID,(int)$crn,(int)$semesterID,$date,$facultyID,$facultyID,$facultyID]
			);
	} else {
		$record = one($pdo,
		"SELECT a.Present_Absent
		 FROM Archived_Demo_Attendance a
		 JOIN Student_History h ON h.student_ID=a.student_ID AND h.CRN=a.CRN
		  AND h.semester_ID=a.semester_ID AND h.course_ID=a.course_ID
		 JOIN Faculty_Roster_History fh ON fh.CRN=a.CRN AND fh.semester_ID=a.semester_ID
		  AND fh.course_ID=a.course_ID AND fh.faculty_ID=?
		 WHERE a.student_ID=? AND a.CRN=? AND a.semester_ID=? AND a.attendance_Date=?
		 FOR UPDATE",
				[$facultyID, (int) $studentID, (int) $crn, (int) $semesterID, $date]
		);
	}
	if (!$record) throw new DomainException('Request not submitted: that past attendance record is not available for correction from your assigned roster. No attendance was changed.');
	$currentStatus = (string) $record['Present_Absent'];
	if ($currentStatus === $requestedStatus) throw new DomainException('Choose a status different from the current attendance status.');
	$pending = one($pdo,
		"SELECT request_ID FROM Archived_Demo_Attendance_Correction_Request
		 WHERE student_ID=? AND CRN=? AND semester_ID=? AND attendance_Date=?
		   AND attendance_Source=? AND status='Pending'
		 FOR UPDATE",
		[(int) $studentID, (int) $crn, (int) $semesterID, $date, $attendanceSource]
	);
	if ($pending) throw new DomainException('An attendance change request is already pending for this record.');
	$pdo->prepare("INSERT INTO Archived_Demo_Attendance_Correction_Request
		(faculty_ID,student_ID,CRN,semester_ID,attendance_Date,original_status,requested_status,reason,attendance_Source)
		 VALUES (?,?,?,?,?,?,?,?,?)")
		->execute([$facultyID, (int) $studentID, (int) $crn, (int) $semesterID, $date, $currentStatus, $requestedStatus, $reason, $attendanceSource]);
	$requestID = (int) $pdo->lastInsertId();
	$pdo->prepare("INSERT INTO Audit_Log (actor_User_ID,action,entity_Type,entity_ID,details,ip_Address)
		 VALUES (?,'Request','Attendance_Correction',?,?,?)")
		->execute([$facultyID, (string) $requestID, sprintf('Faculty %d requested %s attendance correction for student %d, CRN %d, %s: %s → %s. Reason: %s', $facultyID, strtolower($attendanceSource), (int) $studentID, (int) $crn, $date, $currentStatus, $requestedStatus, $reason), (string) ($_SERVER['REMOTE_ADDR'] ?? '')]);
	$pdo->commit();
	$finish('success', 'Attendance change request sent to Admin for review.');
} catch (Throwable $error) {
	if ($pdo->inTransaction()) $pdo->rollBack();
	if (!$error instanceof DomainException) error_log('Archived attendance correction request failed: ' . $error->getMessage());
	$finish('error', $error instanceof DomainException ? $error->getMessage() : 'The request could not be sent. Attendance was not changed.');
}
