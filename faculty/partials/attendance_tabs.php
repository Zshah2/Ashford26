<?php
declare(strict_types=1);

$tabSemester = (int) ($attendanceTabSemester ?? 0);
$tabCrn = (int) ($attendanceTabCrn ?? 0);
$tabQuery = ['semester_ID' => $tabSemester];
if ($tabCrn > 0) {
	$tabQuery['crn'] = $tabCrn;
}
$todayTabUrl = url('faculty/attendance-weekly.php?' . http_build_query($tabQuery));
$historyTabUrl = url('faculty/attendance-history.php?' . http_build_query($tabQuery));
$activeAttendanceTab = (string) ($activeAttendanceTab ?? 'today');
?>
<style>
.faculty-attendance-tabs{display:flex;gap:4px;overflow-x:auto;margin:0 0 18px;padding:4px;border:1px solid #d5e0ef;border-radius:11px;background:#f1f5fa}
.faculty-attendance-tabs a{display:inline-flex;min-height:42px;align-items:center;justify-content:center;padding:9px 15px;border:1px solid transparent;border-radius:8px;color:#31506f;font-size:14px;font-weight:700;text-decoration:none;white-space:nowrap}
.faculty-attendance-tabs a:hover{background:#e4edf7;color:#143d6c}
.faculty-attendance-tabs a:focus-visible{outline:3px solid #78aee0;outline-offset:2px}
.faculty-attendance-tabs a[aria-current="page"]{border-color:#c5d7ea;background:#fff;color:#124e88;box-shadow:0 1px 3px rgba(16,45,83,.08)}
@media(max-width:480px){.faculty-attendance-tabs a{flex:1;padding-inline:9px;font-size:13px}}
</style>
<nav class="faculty-attendance-tabs" aria-label="Attendance views">
	<a href="<?= e($todayTabUrl) ?>" <?= $activeAttendanceTab === 'today' ? 'aria-current="page"' : '' ?>>Today’s Attendance</a>
	<a href="<?= e($historyTabUrl) ?>" <?= $activeAttendanceTab === 'history' ? 'aria-current="page"' : '' ?>>Previous Attendance Records</a>
</nav>
