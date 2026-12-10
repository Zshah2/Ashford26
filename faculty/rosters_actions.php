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

$facultyID = (int) ($_SESSION['user_id'] ?? 0);
$crn = filter_var($_POST['crn'] ?? null, FILTER_VALIDATE_INT);
$semesterID = filter_var($_POST['semester_id'] ?? null, FILTER_VALIDATE_INT);
$action = trim((string) ($_POST['action'] ?? ''));
$returnURL = url('faculty/rosters.php?term=' . max(0, (int) $semesterID) . '&crn=' . max(0, (int) $crn));

if (!$crn || !$semesterID || !in_array($action, ['submit_final_grades'], true)) {
	redirect_with_flash($returnURL, 'error', 'The grade request is invalid. Refresh the roster and try again.');
}

try {
	$pdo->beginTransaction();
	$section = one(
		$pdo,
		"SELECT cs.CRN, cs.semester_ID, cs.faculty_ID, cs.is_Cancelled, s.semester_Name
		 FROM Course_Section cs
		 JOIN Semester s ON s.semester_ID = cs.semester_ID
		 WHERE cs.CRN = ? AND cs.semester_ID = ? AND cs.faculty_ID = ?
		 FOR UPDATE",
		[(int) $crn, (int) $semesterID, $facultyID]
	);
	if (!$section || (int) $section['is_Cancelled'] !== 0
		|| !in_array((string) $section['semester_Name'], ['Fall 2026', 'Spring 2027'], true)) {
		throw new DomainException('Course section not found or not assigned to you.');
	}

	$rosterRows = all_rows(
		$pdo,
		"SELECT e.student_ID, e.Grade AS legacy_Grade,
		        e.midterm_Grade AS legacy_midterm_Grade,
		        sh.Grade AS protected_history_Grade,
	        mg.midterm_Grade, mg.is_Published AS midterm_is_Published,
	        fg.final_Grade, fg.is_Published AS final_is_Published,
	        og.is_Published AS overall_is_Published
		 FROM Enrollment e
		 LEFT JOIN Student_History sh
		   ON sh.student_ID = e.student_ID AND sh.CRN = e.CRN AND sh.semester_ID = e.semester_ID
		 LEFT JOIN Midterm_Grade mg ON mg.student_ID = e.student_ID AND mg.CRN = e.CRN
		 LEFT JOIN Final_Grade fg ON fg.student_ID = e.student_ID AND fg.CRN = e.CRN
		 LEFT JOIN Overall_Grade og ON og.student_ID = e.student_ID AND og.CRN = e.CRN
		 WHERE e.CRN = ? AND e.semester_ID = ?
		 FOR UPDATE",
		[(int) $crn, (int) $semesterID]
	);
	$rosterByStudent = [];
	foreach ($rosterRows as $row) {
		$rosterByStudent[(int) $row['student_ID']] = $row;
	}
	if ($rosterByStudent === []) {
		throw new DomainException('There are no enrolled students in this section.');
	}

	$updated = 0;
	$midtermPublished = 0;
	$finalPublished = 0;
	$withheld = 0;
	$affectedStudents = [];


// V3_FINAL_ROSTER_WORKFLOW

$submittedGrades = $_POST['final_grades'] ?? [];

if (!is_array($submittedGrades)) {
    throw new DomainException('Invalid final grade submission.');
}

$eligibleStudents = [];

foreach ($rosterByStudent as $studentID => $row) {

    // Previously official grades are never replaced.
    if ((int)($row['final_is_Published'] ?? 0) === 1) {
        continue;
    }

    if ((int)($row['overall_is_Published'] ?? 0) === 1) {
        throw new DomainException(
            'An official overall grade already exists.'
        );
    }

    if (
        trim((string)($row['legacy_Grade'] ?? '')) !== '' ||
        trim((string)($row['legacy_midterm_Grade'] ?? '')) !== '' ||
        trim((string)($row['protected_history_Grade'] ?? '')) !== ''
    ) {
        throw new DomainException(
            'A protected academic record requires Admin review.'
        );
    }

    if (
        (int)($row['midterm_is_Published'] ?? 0) !== 1 ||
        !array_key_exists(
            strtoupper(trim((string)($row['midterm_Grade'] ?? ''))),
            grade_point_scale()
        )
    ) {
        throw new DomainException(
            'Every student must have an official midterm grade first.'
        );
    }

    [$gradeOpen, $gradeMessage] =
        grade_component_submission_status(
            $pdo,
            (int)$studentID,
            (int)$crn,
            'final'
        );

    if (!$gradeOpen) {
        throw new DomainException($gradeMessage);
    }

    $eligibleStudents[(int)$studentID] = true;
}

if (!$eligibleStudents) {
    throw new DomainException(
        'Final grades have already been submitted.'
    );
}

if (count($submittedGrades) !== count($eligibleStudents)) {
    throw new DomainException(
        'Enter final grades for all remaining students.'
    );
}

// Validate the entire submission before writing anything.
foreach ($submittedGrades as $studentKey => $rawGrade) {

    $studentID = filter_var(
        (string)$studentKey,
        FILTER_VALIDATE_INT
    );

    if (
        !$studentID ||
        !isset($eligibleStudents[$studentID]) ||
        !is_string($rawGrade)
    ) {
        throw new DomainException(
            'Invalid or previously graded student.'
        );
    }

    $grade = strtoupper(trim($rawGrade));

    if (!array_key_exists($grade, grade_point_scale())) {
        throw new DomainException(
            'Select a supported letter grade.'
        );
    }

    $midterm = (string)$rosterByStudent[$studentID]['midterm_Grade'];

    if (weighted_overall_letter_grade($midterm, $grade) === null) {
        throw new DomainException(
            'The overall grade could not be calculated.'
        );
    }
}

// Save and publish every final grade in the same transaction.
foreach ($submittedGrades as $studentID => $rawGrade) {

    $grade = strtoupper(trim($rawGrade));

    $pdo->prepare(
        "INSERT INTO Final_Grade
            (student_ID, CRN, final_Grade, is_Published, graded_By)
         VALUES (?, ?, ?, 1, ?)
         ON DUPLICATE KEY UPDATE
            final_Grade = VALUES(final_Grade),
            is_Published = 1,
            graded_By = VALUES(graded_By)"
    )->execute([
        (int)$studentID,
        (int)$crn,
        $grade,
        $facultyID
    ]);

    $finalPublished++;
    $affectedStudents[(int)$studentID] = true;
}

// Overall_Grade is the sole official current grade. It is written only
	// after both component grades have been published and both values map to
	// the existing letter-grade point scale. Existing Enrollment and history
	// rows are preserved as read-only legacy records.
	$overallUpdated = 0;
	foreach (array_keys($affectedStudents) as $studentID) {
		$components = one(
			$pdo,
			"SELECT mg.midterm_Grade, mg.is_Published AS midterm_published,
			        fg.final_Grade, fg.is_Published AS final_published
			 FROM Midterm_Grade mg
			 JOIN Final_Grade fg ON fg.student_ID = mg.student_ID AND fg.CRN = mg.CRN
			 WHERE mg.student_ID = ? AND mg.CRN = ?
			 FOR UPDATE",
			[(int) $studentID, (int) $crn]
		);
		if (!$components || (int) $components['midterm_published'] !== 1 || (int) $components['final_published'] !== 1) {
			continue;
		}
		$overall = weighted_overall_letter_grade(
			(string) $components['midterm_Grade'],
			(string) $components['final_Grade']
		);
		if ($overall === null) {
			continue;
		}
		$pdo->prepare(
			'INSERT INTO Overall_Grade (student_ID, CRN, overall_Grade, is_Published, graded_By)
			 VALUES (?, ?, ?, 1, ?)
			 ON DUPLICATE KEY UPDATE overall_Grade = VALUES(overall_Grade), is_Published = 1, graded_By = VALUES(graded_By)'
		)->execute([(int) $studentID, (int) $crn, $overall, $facultyID]);
		$overallUpdated++;
	}


if ($overallUpdated !== $finalPublished) {
    throw new DomainException(
        'Overall grade calculation was incomplete. No grades were saved.'
    );
}

if ($overallUpdated > 0) {
		foreach (array_keys($affectedStudents) as $studentID) {
			sync_student_academic_year($pdo, (int) $studentID);
		}
		audit_log($pdo, 'Publish', 'Overall_Grade', (string) $crn, "Faculty {$facultyID} published {$overallUpdated} official overall grade(s) for semester {$semesterID}.");
	}
	if ($action !== 'save_grade_drafts') {
		$stageName = $action === 'publish_midterm' ? 'Midterm_Grade' : 'Final_Grade';
		$stagePublishedCount = $action === 'publish_midterm' ? $midtermPublished : $finalPublished;
		audit_log($pdo, 'Publish', $stageName, (string) $crn, "Faculty {$facultyID} published {$stagePublishedCount} saved grade(s) for semester {$semesterID}; {$withheld} withheld.");
	}

	$pdo->commit();
	if ($action === 'save_grade_drafts') {
		$message = "Saved {$updated} grade draft field(s).";
	} else {
		$publishedCount = $action === 'publish_midterm' ? $midtermPublished : $finalPublished;
		$stageName = $action === 'publish_midterm' ? 'midterm' : 'final';
		$message = "Published {$publishedCount} {$stageName} grade(s).";
		if ($overallUpdated > 0) $message .= " {$overallUpdated} official Overall grade(s) are now available to students.";
		if ($withheld > 0) $message .= " {$withheld} record(s) were withheld by grading-window or protected-record rules.";
	}
	redirect_with_flash($returnURL, 'success', $message);
} catch (Throwable $error) {
	if ($pdo->inTransaction()) $pdo->rollBack();
	if (!$error instanceof DomainException) {
		error_log('Faculty grade workflow failed: ' . $error->getMessage());
	}
	redirect_with_flash(
		$returnURL,
		'error',
		$error instanceof DomainException ? $error->getMessage() : 'The grade request could not be completed. No grade changes were saved.'
	);
}
