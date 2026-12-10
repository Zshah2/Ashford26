<?php
declare(strict_types=1);

require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/helpers.php';

require_role(['Faculty']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	http_response_code(405);
	header('Allow: POST');
	exit('Method not allowed.');
}
csrf_verify();

$facultyID = (int)($_SESSION['user_id'] ?? 0);
$studentID = filter_var($_POST['student_id'] ?? null, FILTER_VALIDATE_INT);
$crn = filter_var($_POST['crn'] ?? null, FILTER_VALIDATE_INT);
$semesterID = filter_var($_POST['semester_id'] ?? null, FILTER_VALIDATE_INT);
$requestedStages = $_POST['requested_grades'] ?? [
    (string)($_POST['grade_stage'] ?? '') => $_POST['requested_grade'] ?? '',
];
$reason = trim((string)($_POST['reason'] ?? ''));
$returnURL = url('faculty/rosters.php?term=' . max(0, (int)$semesterID) . '&crn=' . max(0, (int)$crn));

$finish = static function (string $type, string $message) use ($returnURL): never {
	redirect_with_flash($returnURL, $type, $message);
};

if ($studentID === false || $studentID <= 0 || $crn === false || $crn <= 0
	|| $semesterID === false || $semesterID <= 0) {
	$finish('error', 'Select a valid roster student and grade component.');
}
if ($reason === '' || mb_strlen($reason) > 500) {
	$finish('error', 'Enter a reason of 1 to 500 characters.');
}
if (!is_array($requestedStages) || array_diff(array_keys($requestedStages), ['midterm', 'final'])) {
    $finish('error', 'Select a valid grade component.');
}
if (array_filter($requestedStages, static fn($grade): bool => !is_string($grade))) {
    $finish('error', 'Choose valid grades.');
}
$requestedStages = array_filter(array_map('trim', $requestedStages), static fn(string $grade): bool => $grade !== '');
if (!$requestedStages) $finish('error', 'Choose at least one proposed grade.');
ksort($requestedStages);

try {
	$pdo->beginTransaction();
    foreach ($requestedStages as $stage => $requested) {
$remove = $requested === '__REMOVE__';
$requestedGrade = $remove ? null : strtoupper($requested);
if (!$remove && !array_key_exists((string)$requestedGrade, grade_point_scale())) {
	throw new DomainException('Choose a grade from the existing grading scale or select Remove grade.');
}

$stageConfig = $stage === 'midterm'
	? ['table' => 'Midterm_Grade', 'column' => 'midterm_Grade', 'legacy' => 'midterm_Grade', 'label' => 'Midterm']
	: ['table' => 'Final_Grade', 'column' => 'final_Grade', 'legacy' => 'Grade', 'label' => 'Final'];
    if (($_POST['archived_demo'] ?? '') === '1') {
        $column = $stage === 'midterm' ? 'midterm_grade' : 'final_grade';
        $key = [$studentID, $crn, $semesterID];
        $grade = one($pdo, "SELECT dg.{$column} AS current_grade
            FROM Archived_Demo_Grade dg
            JOIN Student_History h ON h.student_ID=dg.student_ID AND h.CRN=dg.CRN AND h.semester_ID=dg.semester_ID
            JOIN Faculty_Roster_History f ON f.CRN=h.CRN AND f.semester_ID=h.semester_ID AND f.course_ID=h.course_ID
            WHERE dg.student_ID=? AND dg.CRN=? AND dg.semester_ID=? AND f.faculty_ID=? FOR UPDATE",
            [...$key, $facultyID]);
        if (!$grade) {
            throw new DomainException('Request not submitted: this past-term grade has no editable archived record. No grade was changed.');
        }
        if ($remove || $requestedGrade === $grade['current_grade']) {
            throw new DomainException('Choose a different grade for an assigned archived roster student.');
        }
        $label = $stageConfig['label'];
        if (one($pdo, "SELECT request_ID FROM Final_Grade_Correction_Request
            WHERE student_ID=? AND CRN=? AND archived_demo_semester_ID=? AND grade_component=?
            AND status='Pending' FOR UPDATE", [...$key, $label])) {
            throw new DomainException('This grade already has a pending request.');
        }
        $pdo->prepare("INSERT INTO Final_Grade_Correction_Request
            (student_ID, CRN, archived_demo_semester_ID, grade_component, requested_By, original_Grade,
             requested_action, requested_grade, reason, status)
            VALUES (?,?,?,?,?,?,'Change',?,?,'Pending')")
            ->execute([...$key, $label, $facultyID, $grade['current_grade'], $requestedGrade, $reason]);
        $requestID = $pdo->lastInsertId();
        $pdo->prepare("INSERT INTO Audit_Log (actor_User_ID,action,entity_Type,entity_ID,details,ip_Address)
            VALUES (?,'Request','Grade_Correction',?,?,?)")
            ->execute([$facultyID, $requestID, "Archived demo $label request: {$grade['current_grade']} → $requestedGrade", $_SERVER['REMOTE_ADDR'] ?? '']);
        continue;
    }
	$enrollment = one(
		$pdo,
		"SELECT e.student_ID,e.CRN,e.semester_ID,e.Grade,e.midterm_Grade,
		        cs.faculty_ID,cs.is_Cancelled,s.semester_Name
		 FROM Enrollment e
		 JOIN Course_Section cs ON cs.CRN=e.CRN AND cs.semester_ID=e.semester_ID
		 JOIN Semester s ON s.semester_ID=e.semester_ID
		 WHERE e.student_ID=? AND e.CRN=? AND e.semester_ID=? AND cs.faculty_ID=?
		 FOR UPDATE",
		[(int)$studentID, (int)$crn, (int)$semesterID, $facultyID]
	);
	if (!$enrollment || (int)$enrollment['is_Cancelled'] !== 0
		|| !in_array((string)$enrollment['semester_Name'], ['Fall 2026', 'Spring 2027'], true)) {
		throw new DomainException('This student is not enrolled in an active section assigned to you.');
	}
	[$correctionOpen, $correctionMessage] = faculty_grade_request_window_status($pdo, (int) $crn);
	if (!$correctionOpen) throw new DomainException($correctionMessage);

	$grade = one(
		$pdo,
		"SELECT {$stageConfig['column']} AS current_grade,is_Published
		 FROM {$stageConfig['table']} WHERE student_ID=? AND CRN=? FOR UPDATE",
		[(int)$studentID, (int)$crn]
	);
	if (!$grade || trim((string)($grade['current_grade'] ?? '')) === '') {
		throw new DomainException("There is no saved {$stageConfig['label']} grade to request correction for.");
	}
	$legacy = trim((string)($enrollment[$stageConfig['legacy']] ?? '')) !== ''
		|| one($pdo, 'SELECT 1 FROM Student_History WHERE student_ID=? AND CRN=? AND semester_ID=? LIMIT 1 FOR UPDATE', [(int)$studentID, (int)$crn, (int)$semesterID]);
	if ($legacy) {
		throw new DomainException('This grade is linked to a protected legacy or academic-history record and cannot be changed through a request.');
	}
	[$windowOpen] = grade_submission_status($pdo, (int)$studentID, (int)$crn);
	if ((int)$grade['is_Published'] !== 1 && $windowOpen) {
		throw new DomainException('This grade can still be corrected as a draft in Course Rosters; a request is only needed for a published or locked grade.');
	}
	$currentGrade = strtoupper(trim((string)$grade['current_grade']));
	if ((!$remove && $requestedGrade === $currentGrade) || ($remove && $currentGrade === '')) {
		throw new DomainException('The requested grade must differ from the current grade.');
	}
	$pending = one(
		$pdo,
		"SELECT request_ID FROM Final_Grade_Correction_Request
		 WHERE student_ID=? AND CRN=? AND (grade_component=? OR grade_component IS NULL) AND status='Pending' LIMIT 1 FOR UPDATE",
		[(int)$studentID, (int)$crn, $stageConfig['label']]
	);
	if ($pending) {
		throw new DomainException('A grade correction request is already pending for this component.');
	}

	$pdo->prepare(
		"INSERT INTO Final_Grade_Correction_Request
		 (student_ID,CRN,grade_component,requested_By,original_Grade,requested_action,requested_grade,reason,status)
		 VALUES (?,?,?,?,?,?,?,?, 'Pending')"
	)->execute([
		(int)$studentID,(int)$crn,$stageConfig['label'],$facultyID,$currentGrade,
		$remove ? 'Remove' : 'Change',$requestedGrade,$reason,
	]);
	$requestID = (int)$pdo->lastInsertId();
	$audit = $pdo->prepare(
		"INSERT INTO Audit_Log (actor_User_ID,action,entity_Type,entity_ID,details,ip_Address)
		 VALUES (?,?,?,?,?,?)"
	);
	$audit->execute([
		$facultyID,'Request','Grade_Correction',$requestID,
		sprintf('Faculty %d requested %s grade correction for student %d, CRN %d: %s → %s. Reason: %s',
			$facultyID,$stageConfig['label'],(int)$studentID,(int)$crn,$currentGrade,$remove ? 'Remove' : $requestedGrade,$reason),
		(string)($_SERVER['REMOTE_ADDR'] ?? ''),
	]);
	if ($audit->rowCount() !== 1) throw new RuntimeException('Audit log insert failed.');
    }
	$pdo->commit();
    $finish('success', count($requestedStages) === 1
        ? 'Grade change request sent to Admin.'
        : 'Midterm and Final requests sent to Admin.');
} catch (Throwable $error) {
	if ($pdo->inTransaction()) $pdo->rollBack();
	if (!$error instanceof DomainException) error_log('Faculty grade correction request failed: ' . $error->getMessage());
	$finish('error', $error instanceof DomainException ? $error->getMessage() : 'The request could not be sent. No grade was changed.');
}
