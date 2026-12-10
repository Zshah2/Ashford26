<?php
declare(strict_types=1);

require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/helpers.php';
require_once '../../includes/admin_security.php';

require_role(['Admin']);
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
	http_response_code(405);
	header('Allow: POST');
	exit('Method not allowed.');
}
csrf_verify();
ashford_admin_require_level($pdo, 1);

$adminID = (int) ($_SESSION['user_id'] ?? 0);
$requestID = filter_var($_POST['request_id'] ?? null, FILTER_VALIDATE_INT);
$decision = trim((string) ($_POST['decision'] ?? ''));
$reviewNotes = trim((string) ($_POST['review_notes'] ?? ''));
$finish = static function (string $type, string $message): never {
	redirect_with_flash(url('admin/dashboard.php'), $type, $message);
};
if ($requestID === false || $requestID <= 0 || !in_array($decision, ['approve', 'reject'], true)) {
	$finish('error', 'Select a valid attendance request decision.');
}
if (mb_strlen($reviewNotes) > 500 || ($decision === 'reject' && $reviewNotes === '')) {
	$finish('error', 'Enter a rejection explanation of 1 to 500 characters.');
}

try {
	$pdo->beginTransaction();
	$request = one($pdo,
		"SELECT r.*,cs.course_ID,c.course_Name,s.semester_Name
		 FROM Archived_Demo_Attendance_Correction_Request r
		 JOIN Course_Section cs ON cs.CRN=r.CRN AND cs.semester_ID=r.semester_ID
		 JOIN Course c ON c.course_ID=cs.course_ID
		 JOIN Semester s ON s.semester_ID=r.semester_ID
		 WHERE r.request_ID=? FOR UPDATE",
		[(int) $requestID]
	);
	if (!$request || $request['status'] !== 'Pending') throw new DomainException('This attendance request is no longer pending.');
	if ($decision === 'reject') {
		$pdo->prepare("UPDATE Archived_Demo_Attendance_Correction_Request
			SET status='Rejected',reviewed_By=?,reviewed_At=NOW(),review_notes=?
			WHERE request_ID=? AND status='Pending'")
			->execute([$adminID, $reviewNotes, (int) $requestID]);
	} else {
		if ((string)($request['attendance_Source'] ?? 'Demo') === 'Official') {
			$attendance = one($pdo,
				"SELECT a.Present_Absent FROM Attendance a
				 JOIN Course_Section cs ON cs.CRN=a.CRN
				 JOIN Semester s ON s.semester_ID=cs.semester_ID
				 WHERE a.student_ID=? AND a.CRN=? AND a.attendance_Date=?
				   AND cs.semester_ID=? AND s.semester_Name='Fall 2026' FOR UPDATE",
				[(int)$request['student_ID'],(int)$request['CRN'],(string)$request['attendance_Date'],(int)$request['semester_ID']]
			);
		} else {
			$attendance = one($pdo,
			"SELECT Present_Absent FROM Archived_Demo_Attendance
			 WHERE student_ID=? AND CRN=? AND semester_ID=? AND attendance_Date=? FOR UPDATE",
			[(int) $request['student_ID'], (int) $request['CRN'], (int) $request['semester_ID'], (string) $request['attendance_Date']]
			);
		}
		if (!$attendance || (string) $attendance['Present_Absent'] !== (string) $request['original_status']) {
			throw new DomainException('The attendance status changed after submission. The request remains pending for review.');
		}
		if ((string)($request['attendance_Source'] ?? 'Demo') === 'Official') {
			$pdo->prepare("UPDATE Attendance SET Present_Absent=?
				WHERE student_ID=? AND CRN=? AND attendance_Date=?")
				->execute([(string)$request['requested_status'],(int)$request['student_ID'],(int)$request['CRN'],(string)$request['attendance_Date']]);
		} else {
			$pdo->prepare("UPDATE Archived_Demo_Attendance SET Present_Absent=?
				WHERE student_ID=? AND CRN=? AND semester_ID=? AND attendance_Date=?")
				->execute([(string)$request['requested_status'],(int)$request['student_ID'],(int)$request['CRN'],(int)$request['semester_ID'],(string)$request['attendance_Date']]);
		}
		$pdo->prepare("UPDATE Archived_Demo_Attendance_Correction_Request
			SET status='Approved',reviewed_By=?,reviewed_At=NOW(),review_notes=?
			WHERE request_ID=? AND status='Pending'")
			->execute([$adminID, $reviewNotes !== '' ? $reviewNotes : null, (int) $requestID]);
	}
	$details = sprintf('Admin %d %s %s attendance correction request %d for student %d, CRN %d (%s — %s, %s), %s → %s.%s',
		$adminID, $decision === 'approve' ? 'approved' : 'rejected',
		strtolower((string)($request['attendance_Source'] ?? 'Demo')), (int) $requestID,
		(int) $request['student_ID'], (int) $request['CRN'], (string) $request['course_ID'],
		(string) $request['course_Name'], (string) $request['semester_Name'],
		(string) $request['original_status'], (string) $request['requested_status'],
		$reviewNotes !== '' ? ' Admin note: ' . $reviewNotes : '');
	$pdo->prepare("INSERT INTO Audit_Log (actor_User_ID,action,entity_Type,entity_ID,details,ip_Address)
		VALUES (?,?,?,?,?,?)")
		->execute([$adminID, ucfirst($decision), 'Attendance_Correction_Request', (string) $requestID, $details, (string) ($_SERVER['REMOTE_ADDR'] ?? '')]);
	$pdo->commit();
	$finish('success', $decision === 'approve' ? 'Attendance correction approved.' : 'Attendance correction request rejected.');
} catch (Throwable $error) {
	if ($pdo->inTransaction()) $pdo->rollBack();
	if (!$error instanceof DomainException) error_log('Archived attendance review failed: ' . $error->getMessage());
	$finish('error', $error instanceof DomainException ? $error->getMessage() : 'The attendance decision was not saved.');
}
