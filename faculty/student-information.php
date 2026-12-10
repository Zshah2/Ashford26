<?php

declare(strict_types=1);

require_once '../config/database.php';
require_once '../includes/layout.php';
require_once '../includes/functions.php';
require_once '../includes/helpers.php';
require_once __DIR__ . '/../includes/functions/faculty_student_information.php';

require_role(['Faculty']);
$facultyID = (int) $_SESSION['user_id'];
$studentID = filter_input(INPUT_GET, 'student_id', FILTER_VALIDATE_INT) ?: 0;
$crn = filter_input(INPUT_GET, 'crn', FILTER_VALIDATE_INT);
$semesterID = filter_input(INPUT_GET, 'semester_id', FILTER_VALIDATE_INT);
$crn = $crn && $crn > 0 ? (int) $crn : null;
$semesterID = $semesterID && $semesterID > 0 ? (int) $semesterID : null;

if (!faculty_can_view_student_information($pdo, $facultyID, $studentID, $crn, $semesterID)) {
	http_response_code(403);
	page_start('Student Information', 'Faculty', 'rosters.php');
	echo '<main class="container"><section class="card"><h1>Student information unavailable</h1><p>You may view information only for an assigned advisee or a student connected to your course roster.</p><a class="btn" href="' . e(url('faculty/rosters.php')) . '">Return to Course Rosters</a></section></main>';
	page_end();
	exit;
}

$student = one($pdo, "SELECT u.user_ID,u.first_Name,u.middle_Name,u.last_Name,st.student_Type,st.student_Year,st.major_ID,gs.Program AS graduate_Program,gs.dept_ID AS graduate_dept_ID,d.dept_Name AS undergraduate_dept_Name,gd.dept_Name AS graduate_dept_Name,adv.date_Of_Appnt,CONCAT_WS(' ',au.first_Name,au.last_Name) AS advisor_Name,af.faculty_Type AS advisor_employment,ad.dept_Name AS advisor_department FROM Student st JOIN User u ON u.user_ID=st.student_ID LEFT JOIN Graduate_Student gs ON gs.student_ID=st.student_ID LEFT JOIN Major m ON m.major_ID=st.major_ID LEFT JOIN Department d ON d.dept_ID=m.dept_ID LEFT JOIN Department gd ON gd.dept_ID=gs.dept_ID LEFT JOIN Advisor adv ON adv.student_ID=st.student_ID LEFT JOIN User au ON au.user_ID=adv.faculty_ID LEFT JOIN Faculty af ON af.faculty_ID=adv.faculty_ID LEFT JOIN Faculty_Department afd ON afd.faculty_ID=adv.faculty_ID AND afd.dept_ID=COALESCE(gs.dept_ID,m.dept_ID) LEFT JOIN Department ad ON ad.dept_ID=afd.dept_ID WHERE st.student_ID=? AND (adv.faculty_ID=? OR EXISTS (SELECT 1 FROM Enrollment e JOIN Course_Section cs ON cs.CRN=e.CRN AND cs.semester_ID=e.semester_ID WHERE e.student_ID=st.student_ID AND e.CRN=? AND e.semester_ID=? AND cs.faculty_ID=?) OR EXISTS (SELECT 1 FROM Student_History sh JOIN Faculty_Roster_History fh ON fh.CRN=sh.CRN AND fh.semester_ID=sh.semester_ID AND fh.course_ID=sh.course_ID WHERE sh.student_ID=st.student_ID AND sh.CRN=? AND sh.semester_ID=? AND fh.faculty_ID=? AND (fh.is_demo_access=0 OR EXISTS (SELECT 1 FROM Archived_Demo_Grade dg WHERE dg.student_ID=sh.student_ID AND dg.CRN=sh.CRN AND dg.semester_ID=sh.semester_ID)))) LIMIT 1", [$studentID,$facultyID,$crn??0,$semesterID??0,$facultyID,$crn??0,$semesterID??0,$facultyID]);
if (!$student) {
	http_response_code(404);
	page_start('Student Information', 'Faculty', 'rosters.php');
	echo '<main class="container"><section class="card"><h1>Student record not found</h1></section></main>';
	page_end();
	exit;
}

$program = resolve_student_academic_program($pdo, $studentID);
require_once __DIR__ . '/../student/degree_requirement_progress.php';
$facultyStudentProgress = student_degree_requirement_progress($pdo, $studentID);
$history = student_official_grade_records($pdo, $studentID);
usort($history, static function (array $left, array $right): int {
    return strcmp($left['semester_Start'], $right['semester_Start'])
        ?: ((int)$left['semester_ID'] <=> (int)$right['semester_ID'])
        ?: compare_academic_course_order($left, $right);
});
$gpaSummary = student_gpa_summary($pdo, $studentID); $gpa = $gpaSummary['gpa']; $gpaIsInitial = $gpaSummary['is_initial'];
$earnedCredits = student_earned_credits_from_records($history);
$creditLimit = student_credit_limit($pdo, $studentID);
$semesters = all_rows($pdo, "SELECT semester_ID,semester_Name FROM Semester WHERE semester_Name IN ('Fall 2026','Spring 2027') ORDER BY semester_ID");
$schedules = [];
foreach ($semesters as $term) {
	$sid = (int) $term['semester_ID'];
	$rows = all_rows($pdo, "SELECT e.CRN,e.semester_ID,c.course_ID,c.course_Name,c.course_Credits,sem.semester_Name,sem.semester_Start,CONCAT_WS(' ',fu.first_Name,fu.last_Name) AS instructor_Name,COALESCE((SELECT GROUP_CONCAT(DISTINCT day.day_Of_Week ORDER BY day.day_ID SEPARATOR ', ') FROM Time_Slot_Day tsd JOIN Day day ON day.day_ID=tsd.day_ID WHERE tsd.time_Slot_ID=cs.time_Slot_ID OR tsd.time_Slot_ID=cs.time_Slot_ID_2),'TBA') AS meeting_days,CONCAT_WS(' / ',(SELECT CONCAT(TIME_FORMAT(MIN(p.start_Time),'%h:%i %p'),'–',TIME_FORMAT(MAX(p.end_Time),'%h:%i %p')) FROM Time_Slot_Period tsp JOIN Period p ON p.period_ID=tsp.period_ID WHERE tsp.time_Slot_ID=cs.time_Slot_ID),(SELECT CONCAT(TIME_FORMAT(MIN(p.start_Time),'%h:%i %p'),'–',TIME_FORMAT(MAX(p.end_Time),'%h:%i %p')) FROM Time_Slot_Period tsp JOIN Period p ON p.period_ID=tsp.period_ID WHERE tsp.time_Slot_ID=cs.time_Slot_ID_2)) AS meeting_time FROM Enrollment e JOIN Course_Section cs ON cs.CRN=e.CRN AND cs.semester_ID=e.semester_ID AND cs.is_Cancelled=0 JOIN Course c ON c.course_ID=cs.course_ID JOIN Semester sem ON sem.semester_ID=e.semester_ID LEFT JOIN Faculty f ON f.faculty_ID=cs.faculty_ID LEFT JOIN User fu ON fu.user_ID=f.faculty_ID WHERE e.student_ID=? AND e.semester_ID=? ORDER BY c.course_ID,e.CRN", [$studentID,$sid]);
	if ($rows) $schedules[$term['semester_Name']] = $rows;
}
// Display pending registrations alongside official history without changing earned credits or GPA.
$transcriptRows = $history;
$officialTranscriptCRNs = [];
foreach ($history as $record) {
    if (!empty($record['CRN'])) {
        $officialTranscriptCRNs[(int) $record['semester_ID']][(int) $record['CRN']] = true;
    }
}
foreach ($schedules as $termName => $rows) {
    foreach ($rows as $record) {
        if (isset($officialTranscriptCRNs[(int) $record['semester_ID']][(int) $record['CRN']])) continue;
        $record['Grade'] = $termName === 'Fall 2026' ? 'In Progress' : 'Registered';
        $transcriptRows[] = $record;
    }
}
usort($transcriptRows, static fn(array $a, array $b): int =>
    strcmp((string) $b['semester_Start'], (string) $a['semester_Start'])
    ?: compare_academic_course_order($a, $b)
);
$studentAuditSemesters = student_portal_semesters($pdo);
$studentAuditSemesterID = student_portal_selected_semester_id($studentAuditSemesters, null);
$studentAuditSemesterName = '';
foreach ($studentAuditSemesters as $term) if ((int)$term['semester_ID'] === (int)$studentAuditSemesterID) $studentAuditSemesterName = (string)$term['semester_Name'];
$studentAuditSemesterStatus = $studentAuditSemesterID !== null
	? student_semester_enrollment_status($pdo, $studentID, (int)$studentAuditSemesterID)
	: null;
$degreeAuditURL = url('faculty/degree-audit.php?' . http_build_query([
	'student_id' => $studentID,
	'crn' => $crn ?? 0,
	'semester_id' => $semesterID ?? 0,
]));

page_start('Student Information', 'Faculty', 'rosters.php');
?>
<main class="container faculty-student-information">
	<style>
	.faculty-student-information{max-width:1180px;margin:24px auto;padding:0 16px}.fsi-header{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap}.fsi-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr));gap:12px}.fsi-item{padding:13px;border:1px solid #d9e1eb;border-radius:8px;background:#fff}.fsi-item span{display:block;color:#52637b;font-size:.86rem}.fsi-item strong{display:block;margin-top:4px;overflow-wrap:anywhere}.fsi-section{margin:18px 0;padding:18px;border:1px solid #d9e1eb;border-radius:12px;background:#fff}.fsi-scroll{overflow:auto}.fsi-scroll table{width:100%;border-collapse:collapse}.fsi-scroll th,.fsi-scroll td{text-align:left;padding:9px;border-bottom:1px solid #e4e9f0;vertical-align:top}.fsi-scroll th{background:#f5f7fa}.fsi-status{font-weight:700}.fsi-back{display:inline-flex;margin:0 0 12px}@media(max-width:640px){.fsi-section{padding:12px}.fsi-scroll th,.fsi-scroll td{padding:7px}}
	</style>
	<a class="btn fsi-back" href="<?= e(url('faculty/rosters.php')) ?>">Back to Faculty Portal</a>
	<header class="fsi-header"><div><p class="muted">Read-only academic record</p><h1><?= e($student['first_Name'].' '.trim(($student['middle_Name'] ?? '').' '.$student['last_Name'])) ?></h1><p>Student ID <?= (int)$studentID ?></p></div><p>Course and advisee access is restricted to your assigned academic relationships.</p></header>
	<section class="fsi-section" aria-labelledby="fsi-summary">
		<h2 id="fsi-summary">Academic Information</h2>
		<?php $activeHoldCount = (int) (one($pdo, 'SELECT COUNT(*) AS total FROM Student_Hold WHERE student_ID=?', [$studentID])['total'] ?? 0); ?>
		<div class="fsi-grid">
			<div class="fsi-item"><span>Academic level / year</span><strong><?= e($student['student_Type']) ?> · <?= e($facultyStudentProgress['classification']) ?></strong></div>
			<div class="fsi-item"><span>Primary program</span><strong><?= e($program['major_display']) ?></strong></div>
			<div class="fsi-item"><span>Cumulative GPA</span><strong><?= $gpa === null || $gpaIsInitial ? 'Not yet calculated' : e(number_format($gpa, 2)) ?></strong></div>
			<div class="fsi-item"><span>Earned credits</span><strong><?= (int) $earnedCredits ?></strong></div>
			<div class="fsi-item"><span>Registered credits · <?= e($studentAuditSemesterName ?: 'current term') ?></span><strong><?= (int) ($studentAuditSemesterStatus['registered_credits'] ?? 0) ?></strong></div>
			<div class="fsi-item"><span>Advisor</span><strong><?= e(trim((string) ($student['advisor_Name'] ?? '')) ?: 'Not assigned') ?></strong></div>
			<?php if ($activeHoldCount > 0): ?>
				<div class="fsi-item"><span>Active holds</span><strong><?= $activeHoldCount ?></strong></div>
			<?php endif; ?>
			<?php if ($program['additional_major_names']): ?>
				<div class="fsi-item"><span>Additional majors</span><strong><?= e(implode(', ', $program['additional_major_names'])) ?></strong></div>
			<?php endif; ?>
			<?php if ($program['minor_names']): ?>
				<div class="fsi-item"><span>Minors</span><strong><?= e(implode(', ', $program['minor_names'])) ?></strong></div>
			<?php endif; ?>
		</div>
		<details>
			<summary>More academic details</summary>
			<dl>
				<dt>Department</dt><dd><?= e($student['student_Type'] === 'Graduate' ? ($student['graduate_dept_Name'] ?? 'Not recorded') : ($student['undergraduate_dept_Name'] ?? 'Not recorded')) ?></dd>
				<?php if ($student['student_Type'] === 'Graduate'): ?>
					<dt>Graduate degree / program</dt><dd><?= e($program['degree_program_display']) ?></dd>
				<?php endif; ?>
				<dt>Permitted term credit maximum</dt><dd><?= (int) $creditLimit ?></dd>
			</dl>
		</details>
	</section>
	<section class="fsi-section"><h2>Registered Schedule</h2><?php if (!$schedules): ?><p>No current Fall 2026 or Spring 2027 schedule.</p><?php else: foreach($schedules as $term=>$rows): ?><h3><?= e($term) ?></h3><div class="fsi-scroll"><table><thead><tr><th>CRN</th><th>Course</th><th>Credits</th><th>Instructor</th><th>Meeting</th><th>Published overall</th></tr></thead><tbody><?php foreach($rows as $row): $grade=one($pdo,'SELECT overall_Grade FROM Overall_Grade WHERE student_ID=? AND CRN=? AND is_Published=1',[$studentID,(int)$row['CRN']]); ?><tr><td><?= (int)$row['CRN'] ?></td><td><?= e($row['course_ID'].' · '.$row['course_Name']) ?></td><td><?= (int)$row['course_Credits'] ?></td><td><?= e($row['instructor_Name'] ?: 'Not assigned') ?></td><td><?= e($row['meeting_days'].' '.$row['meeting_time']) ?></td><td><?= e($grade['overall_Grade'] ?? 'Not published') ?></td></tr><?php endforeach; ?></tbody></table></div><?php endforeach; endif; ?></section>
	<section class="fsi-section" id="student-transcript"><h2>Unofficial Transcript</h2><?php if (array_filter($history, static fn(array $row): bool => !empty($row['is_transfer_credit']))): ?><p class="muted">Grades marked * are from approved transfer coursework and are excluded from Ashford GPA.</p><?php endif; ?><?php if (!$transcriptRows): ?><p>No course history or current registrations are available.</p><?php else: ?><div class="fsi-scroll"><table><thead><tr><th>Term</th><th>Course</th><th>Credits</th><th>Grade / Status</th></tr></thead><tbody><?php foreach($transcriptRows as $row): ?><tr><td><?= e($row['semester_Name']) ?></td><td><?= e($row['course_ID'].' · '.$row['course_Name']) ?></td><td><?= (int)$row['course_Credits'] ?></td><td><?= e(($row['Grade'] ?? 'Not graded').(!empty($row['is_transfer_credit']) ? ' *' : '')) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
	<section class="fsi-section">
		<h2>Degree Audit</h2>
		<a class="btn" href="<?= e($degreeAuditURL) ?>">View degree requirements and applied credits</a>
	</section>
</main>
<?php page_end(); ?>
