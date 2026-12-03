<?php

declare(strict_types=1);

require_once '../config/database.php';
require_once '../includes/layout.php';
require_once '../includes/functions.php';
require_once '../includes/helpers.php';

require_role(['Student']);
$studentID = (int) $_SESSION['user_id'];
$today = new DateTimeImmutable('today', new DateTimeZone('America/New_York'));
$recentStart = $today->modify('-10 days')->format('Y-m-d');
$todayString = $today->format('Y-m-d');
$records = all_rows($pdo,
	"SELECT a.CRN,a.course_ID,c.course_Name,a.attendance_Date,a.Present_Absent,
	        sem.semester_Name
	 FROM Attendance a
	 LEFT JOIN Course c ON c.course_ID=a.course_ID
	 LEFT JOIN Course_Section cs ON cs.CRN=a.CRN AND cs.course_ID=a.course_ID
	 LEFT JOIN Semester sem ON sem.semester_ID=cs.semester_ID
	 WHERE a.student_ID=? AND a.attendance_Date<=?
	 ORDER BY a.attendance_Date DESC,a.course_ID,a.CRN",
	[$studentID,$todayString]
);
$totals=['Present'=>0,'Absent'=>0,'Late'=>0,'Excused'=>0];
$recentTotals=['Present'=>0,'Absent'=>0,'Late'=>0,'Excused'=>0];
foreach($records as $record){$status=(string)$record['Present_Absent'];if(isset($totals[$status])){$totals[$status]++;if((string)$record['attendance_Date']>=$recentStart)$recentTotals[$status]++;}}
$recordedCount=$totals['Present']+$totals['Absent']+$totals['Late'];
$attendancePercent=$recordedCount>0?round((($totals['Present']+$totals['Late'])/$recordedCount)*100):null;
$recentCount=$recentTotals['Present']+$recentTotals['Absent']+$recentTotals['Late'];
$recentPercent=$recentCount>0?round((($recentTotals['Present']+$recentTotals['Late'])/$recentCount)*100):null;
page_start('Attendance History','Student','attendance-history.php');
?>
<main class="container student-attendance">
<style>
.student-attendance{max-width:1160px;margin:24px auto;padding:0 16px;color:#142b4d}.attendance-intro{margin:0 0 16px;color:#52647d}.attendance-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:16px}.attendance-metric{padding:13px;border:1px solid #d2deec;border-radius:9px;background:#fff}.attendance-metric span{display:block;color:#52647d;font-size:12px;font-weight:650}.attendance-metric strong{display:block;margin-top:5px;font-size:20px}.attendance-table-wrap{max-width:100%;overflow:auto;border:1px solid #d2deec;border-radius:10px;background:#fff}.attendance-table{width:100%;min-width:680px;border-collapse:collapse}.attendance-table th,.attendance-table td{padding:9px 11px;border-bottom:1px solid #e3eaf2;text-align:left;vertical-align:top}.attendance-table th{background:#edf3fa;color:#17365d;font-size:12px}.attendance-table td{font-size:13px}.attendance-table tr:last-child td{border-bottom:0}.attendance-status{font-weight:700}.attendance-empty{padding:18px;border:1px solid #d2deec;border-radius:9px;background:#fff;color:#52647d}.attendance-note{margin:10px 0 14px;color:#52647d;font-size:12px}@media(max-width:700px){.attendance-summary{grid-template-columns:repeat(2,minmax(0,1fr))}.attendance-metric{padding:10px}.attendance-metric strong{font-size:18px}}
</style>
<h1>Attendance History</h1>
<p class="attendance-intro">Read-only attendance from Faculty records. Unrecorded class dates are not counted as absences.</p>
<section class="attendance-summary" aria-label="Attendance summary">
<div class="attendance-metric"><span>Overall attendance</span><strong><?= $attendancePercent===null?'Not recorded':e((string)$attendancePercent). '%' ?></strong></div>
<div class="attendance-metric"><span>Recorded absences</span><strong><?= (int)$totals['Absent'] ?></strong></div>
<div class="attendance-metric"><span>Past 11 days</span><strong><?= $recentPercent===null?'No records':e((string)$recentPercent). '%' ?></strong></div>
<div class="attendance-metric"><span>Recent absences</span><strong><?= (int)$recentTotals['Absent'] ?></strong></div>
</section>
<p class="attendance-note">Attendance percentage counts Present and Late as attended; Excused entries are excluded from the percentage denominator.</p>
<?php if(!$records): ?><p class="attendance-empty" role="status">No attendance has been recorded for your courses.</p><?php else: ?>
<div class="attendance-table-wrap" role="region" aria-label="Recorded attendance, newest first" tabindex="0"><table class="attendance-table"><thead><tr><th>Date</th><th>Course</th><th>CRN</th><th>Semester</th><th>Status</th></tr></thead><tbody>
<?php foreach($records as $record): ?><tr><td><?= e((new DateTimeImmutable((string)$record['attendance_Date'],new DateTimeZone('America/New_York')))->format('M j, Y')) ?></td><td><?= e(trim((string)$record['course_ID'].' · '.(string)($record['course_Name']??'Course details unavailable'))) ?></td><td><?= (int)$record['CRN'] ?></td><td><?= e((string)($record['semester_Name']??'Historical record')) ?></td><td class="attendance-status"><?= e((string)$record['Present_Absent']) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
</main>
<?php page_end(); ?>
