<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/functions/faculty_operational.php';

require_once __DIR__ . '/../includes/functions/faculty_student_information.php';

require_role(['Faculty']);

$facultyID = (int) $_SESSION['user_id'];

$studentID = filter_input(
    INPUT_GET, 'student_id', FILTER_VALIDATE_INT
) ?: 0;

$facultyAuditRosterCrn = filter_input(
    INPUT_GET, 'crn', FILTER_VALIDATE_INT
) ?: 0;

$semesterID = filter_input(
    INPUT_GET, 'semester_id', FILTER_VALIDATE_INT
) ?: 0;

if (
    $studentID <= 0 ||
    !faculty_can_view_student_information(
        $pdo,
        $facultyID,
        $studentID,
        $facultyAuditRosterCrn,
        $semesterID
    )
) {
    http_response_code(403);
    exit('You are not authorized to view this student.');
}

// Reuse the Student Degree Audit calculations.
// Never change the authenticated faculty session.

require_once __DIR__ .
    '/../student/degree_audit_student_data.php';

page_start('Student Degree Audit', 'Faculty', 'rosters.php');
?>

<div style="margin-bottom:16px;display:flex;
align-items:center;justify-content:space-between;gap:12px;">

    <?php $fromRoster = $facultyAuditRosterCrn > 0; ?>
    <a href="<?= e(url($fromRoster
        ? 'faculty/rosters.php?term=' . $semesterID . '&crn=' . $facultyAuditRosterCrn
        : 'faculty/advisees.php')) ?>"
       style="color:#174d91;font-weight:600;">
        &larr; <?= $fromRoster ? 'Back to Course Roster' : 'Back to Advisees' ?>
    </a>

    <a class="btn light" href="<?= e(url('faculty/student-information.php?' . http_build_query([
        'student_id' => $studentID,
        'crn' => $facultyAuditRosterCrn,
        'semester_id' => $semesterID,
    ]) . '#student-transcript')) ?>">View Transcript</a>
    <span style="color:#52657c;font-size:.9rem;">
        Read-only academic record
    </span>

</div>

<?php
$studentAuditPickerContext = [
    'student_id' => $studentID,
    'crn' => $facultyAuditRosterCrn,
    'semester_id' => $semesterID,
];

require __DIR__ .
    '/../student/partials/degree_audit_view.php';

page_end();
