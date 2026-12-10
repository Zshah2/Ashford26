<?php declare(strict_types=1);
$columns = [
    'crn'=>'CRN','course_id'=>'Course ID','credits'=>'Credits','course_name'=>'Course Name','section'=>'Section #',
    'instructor'=>'Instructor','building'=>'Building','room'=>'Room','days'=>'Days','time'=>'Meeting Time','department'=>'Department',
    'minimum'=>'Minimum Enrollment','available'=>'Available Seats','capacity'=>'Seat Capacity','enrolled'=>'Actual Enrollment',
    'mode'=>'Mode','status'=>'Schedule Status','enrollment_status'=>'Enrollment Status',
];
$sortHref = static function(string $key) use ($sort,$direction): string {
    $query=$_GET; $query['sort']=$key; $query['direction']=($sort===$key && $direction==='asc')?'desc':'asc'; $query['page']=1;
    return 'master-schedule.php?'.http_build_query($query);
};
$exportQuery=$_GET; $exportQuery['export']='csv';
?>
<style>
.fm{--navy:#102c54;--blue:#0d4e91;--line:#c9d8ea;min-width:0;color:#142a4b}.fm *{box-sizing:border-box}.fm-card{margin:0 0 14px;border:1px solid var(--line);border-radius:13px;background:#fff;box-shadow:0 2px 6px #102c540f;overflow:hidden}.fm-toolbar{display:grid;grid-template-columns:minmax(210px,2fr) minmax(150px,1fr) minmax(150px,1fr) minmax(145px,1fr) auto;gap:10px;align-items:end;padding:12px}.fm-field{min-width:0}.fm-field label{display:block;margin:0 0 4px;font-size:12px;font-weight:700}.fm-field input,.fm-field select{width:100%;height:38px;min-width:0;padding:6px 9px;border:1px solid #b7c9df;border-radius:7px;background:#fff;color:#142b4d;font:inherit;font-size:13px}.fm-actions{display:flex;gap:7px}.fm-btn{display:inline-flex;min-height:38px;align-items:center;justify-content:center;padding:7px 12px;border:1px solid var(--blue);border-radius:7px;background:var(--blue);color:#fff;text-decoration:none;font-size:13px;font-weight:700;white-space:nowrap;cursor:pointer}.fm-btn.light{background:#fff;border-color:#b7c9df;color:#174875}.fm-heading{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:10px 13px;border-bottom:1px solid #d9e4f1;background:#f1f6fc}.fm-heading h2{margin:0;color:var(--navy);font-size:17px}.fm-count{padding:4px 9px;border:1px solid #a9c6e7;border-radius:99px;background:#edf5ff;font-size:12px;font-weight:700}.fm-scroll{max-width:100%;overflow:auto;max-height:70vh}.fm-table{width:100%;min-width:1450px;table-layout:fixed;border-collapse:collapse;font-size:12px}.fm-table th,.fm-table td{padding:7px 8px;border-bottom:1px solid #e0e7f0;text-align:left;vertical-align:middle;line-height:1.25}.fm-table th{position:sticky;top:0;background:#e6eef8;color:#112c52;z-index:1;font-size:11px}.fm-table th a{color:inherit;text-decoration:none}.fm-table th a:hover{text-decoration:underline}.fm-table tbody tr:nth-child(even){background:#f7f9fc}.fm-table tbody tr:hover{background:#edf4fc}.fm-table td.num{text-align:center;font-variant-numeric:tabular-nums}.fm-table td.nowrap{white-space:nowrap}.fm-table .truncate{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.fm-table .crn{white-space:nowrap;font-weight:700}.fm-copy{width:20px;height:20px;margin-left:2px;padding:2px;border:0;background:transparent;color:#537296;cursor:pointer;vertical-align:middle}.fm-copy svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:1.8}.fm-badge{display:inline-block;padding:2px 7px;border:1px solid #adc4e0;border-radius:999px;background:#f4f8fd;color:#24466f;font-size:10px;font-weight:700;white-space:nowrap}.fm-badge.scheduled,.fm-badge.open{border-color:#9bc7aa;background:#eef8f0;color:#1c6838}.fm-badge.attention,.fm-badge.below-minimum{border-color:#e3b5a7;background:#fff2ed;color:#9a3923}.fm-badge.full{border-color:#e3b5a7;background:#fff2ed;color:#9a3923}.fm-badge.canceled,.fm-badge.empty{border-color:#cad5e3;background:#f2f5f9;color:#596b82}.fm-empty{text-align:center!important;padding:28px!important;color:#526985}.fm-footer{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:10px 13px;color:#526985;font-size:12px}.fm-pager{display:flex;gap:6px}.fm-pager a{padding:6px 10px;border:1px solid #b7c9df;border-radius:6px;color:#174875;text-decoration:none}.fm-table .c-crn{width:83px}.fm-table .c-id{width:83px}.fm-table .c-credits{width:53px}.fm-table .c-name{width:160px}.fm-table .c-section{width:62px}.fm-table .c-instructor{width:125px}.fm-table .c-room{width:90px}.fm-table .c-days{width:86px}.fm-table .c-time{width:122px}.fm-table .c-dept{width:120px}.fm-table .c-min,.fm-table .c-avail,.fm-table .c-cap,.fm-table .c-enrolled{width:80px}.fm-table .c-mode{width:82px}.fm-table .c-status{width:94px}.fm-table .c-enroll-status{width:110px}@media(max-width:850px){.fm-toolbar{grid-template-columns:repeat(2,minmax(0,1fr))}.fm-actions{grid-column:1/-1}}@media(max-width:520px){.fm-toolbar{grid-template-columns:1fr}.fm-actions{grid-column:auto}.fm-actions .fm-btn{flex:1;min-height:43px}.fm-heading,.fm-footer{align-items:flex-start;flex-direction:column}}
</style>
<div class="fm">
  <section class="fm-card" aria-label="Master Schedule filters">
    <form class="fm-toolbar" method="get" action="master-schedule.php" role="search">
      <div class="fm-field"><label for="q">Course, instructor, or CRN</label><input id="q" name="q" type="search" value="<?= e($filterCourse) ?>" placeholder="Search course, instructor, or CRN"></div>
      <div class="fm-field"><label for="semester">Semester</label><select id="semester" name="semester"><?php foreach($semesters as $term): ?><option value="<?= (int)$term['semester_ID'] ?>" <?= $semesterID===(int)$term['semester_ID']?'selected':'' ?>><?= e($term['semester_Name']) ?></option><?php endforeach; ?></select></div>
      <div class="fm-field"><label for="dept">Department</label><select id="dept" name="dept"><option value="">All departments</option><?php foreach($departments as $d): ?><option value="<?= (int)$d['dept_ID'] ?>" <?= $filterDepartment===(int)$d['dept_ID']?'selected':'' ?>><?= e($d['dept_Name']) ?></option><?php endforeach; ?></select></div>
      <div class="fm-field"><label for="enrollment_status">Enrollment status</label><select id="enrollment_status" name="enrollment_status"><option value="">All statuses</option><?php foreach(['Empty','Below Minimum','Open','Full','Canceled'] as $statusOption): ?><option value="<?= e($statusOption) ?>" <?= $filterEnrollmentStatus===$statusOption?'selected':'' ?>><?= e($statusOption) ?></option><?php endforeach; ?></select></div>
      <div class="fm-actions"><button class="fm-btn" type="submit">Search</button><a class="fm-btn light" href="master-schedule.php">Reset</a><a class="fm-btn light" href="master-schedule.php?<?= e(http_build_query($exportQuery)) ?>">Export CSV</a></div>
    </form>
  </section>
  <section class="fm-card" aria-labelledby="fm-title">
    <header class="fm-heading"><h2 id="fm-title">Course Sections · <?= e($semesterName) ?></h2><span class="fm-count"><?= number_format($totalRows) ?> sections</span></header>
    <div class="fm-scroll" role="region" aria-label="Master Schedule results; scroll horizontally to view all columns" tabindex="0">
      <table class="fm-table" data-as-ui-ready="1" data-ashford-enhanced="1"><caption class="visually-hidden">Course sections, instructors, rooms, times, enrollment, and status</caption>
      <thead><tr><?php foreach($columns as $key=>$label): $arrow=$sort===$key?($direction==='asc'?'↑':'↓'):'↕'; ?><th scope="col" class="c-<?= e(match($key){'crn'=>'crn','course_id'=>'id','credits'=>'credits','course_name'=>'name','section'=>'section','instructor'=>'instructor','building'=>'building','room'=>'room','days'=>'days','time'=>'time','department'=>'dept','minimum'=>'min','available'=>'avail','capacity'=>'cap','enrolled'=>'enrolled','mode'=>'mode','status'=>'status',default=>'enroll-status'}) ?>"><?php if ($key === "building"): ?><?= e($label) ?><?php else: ?><a href="<?= e($sortHref($key)) ?>"><?= e($label) ?> <span aria-hidden="true"><?= $arrow ?></span></a><?php endif; ?></th><?php endforeach; ?></tr></thead>
      <tbody><?php if(!$pageRows): ?><tr><td class="fm-empty" colspan="18">No sections match these filters.</td></tr><?php else: foreach($pageRows as $r): $meeting=(string)($r['meeting_Label']??'') ?: format_time_range($r['start_Time']??null,$r['end_Time']??null); $statusClass=strtolower(str_replace(' ','-',(string)$r['schedule_Status'])); $enrollmentClass=strtolower(str_replace(' ','-',(string)$r['enrollment_Status'])); ?>
      <tr>
        <td class="crn c-crn"><?= e((string)$r['CRN']) ?></td>
        <td class="nowrap c-id"><?= e((string)$r['course_ID']) ?></td><td class="num c-credits"><?= e((string)$r['course_Credits']) ?></td><td class="c-name"><div class="truncate" title="<?= e((string)$r['course_Name']) ?>"><?= e((string)$r['course_Name']) ?></div></td>
        <td class="num nowrap c-section"><?= e((string)$r['section_No']) ?></td><td class="c-instructor"><div class="truncate" title="<?= e((string)$r['faculty_Name']) ?>"><?= e((string)$r['faculty_Name']) ?></div></td>
        <td class="c-building"><?= e((string)($r['building_Name']??'Unassigned')) ?></td><td class="c-room"><?= e((string)($r['room_Number']??'—')) ?></td><td class="nowrap c-days"><?= e(implode(' / ',$r['days']??[])) ?></td><td class="nowrap c-time"><?= e(implode(' + ', array_map(static fn(array $m): string => (count($r['meeting_Intervals'] ?? []) > 1 ? implode(' / ', $m['days'] ?? []) . ': ' : '') . format_time_range($m['start_Time'], $m['end_Time']), $r['meeting_Intervals'] ?? [])) ?: '—') ?></td>
        <td class="c-dept"><div class="truncate" title="<?= e((string)$r['dept_Name']) ?>"><?= e((string)$r['dept_Name']) ?></div></td><td class="num c-min">5</td><td class="num c-avail"><?= (int)$r['remaining_Seats'] ?></td><td class="num c-cap"><?= (int)$r['maximum_enrollment'] ?></td><td class="num c-enrolled"><?= (int)$r['enrolled'] ?></td><td class="c-mode"><?= e((string)$r['instruction_Mode']) ?></td>
        <td class="c-status"><span class="fm-badge <?= e($statusClass) ?>"><?= e((string)$r['schedule_Status']) ?></span></td><td class="c-enroll-status"><span class="fm-badge <?= e($enrollmentClass) ?>"><?= e((string)$r['enrollment_Status']) ?></span></td>
      </tr><?php endforeach; endif; ?></tbody></table>
    </div>
    <footer class="fm-footer"><span>Showing <?= $totalRows ? (($page-1)*$perPage+1) : 0 ?>–<?= min($page*$perPage,$totalRows) ?> of <?= (int)$totalRows ?> sections</span><span>Page <?= (int)$page ?> of <?= (int)$totalPages ?></span><?php if($totalPages>1): ?><nav class="fm-pager" aria-label="Master Schedule pages"><?php if($page>1): ?><a href="<?= e($pageUrl($page-1)) ?>">Previous</a><?php endif; ?><?php if($page<$totalPages): ?><a href="<?= e($pageUrl($page+1)) ?>">Next</a><?php endif; ?></nav><?php endif; ?></footer>
  </section>
</div>
<script>
document.querySelectorAll('.fm-copy[data-copy-crn]').forEach(button=>button.addEventListener('click',async()=>{try{await navigator.clipboard.writeText(button.dataset.copyCrn);button.title='Copied';setTimeout(()=>button.title='Copy CRN',1200)}catch(_){button.title='Copy failed'}}));
</script>





<style id="ashford-ms-final-spacing">

:is(.st-ms-table,.fm-table,.ms-schedule-table) {
    width: 100% !important;
    min-width: 1550px !important;
    table-layout: auto !important;
    border-collapse: collapse !important;
    font-size: 12px !important;
}

:is(.st-ms-table,.fm-table,.ms-schedule-table) th,
:is(.st-ms-table,.fm-table,.ms-schedule-table) td {
    padding: 4px 6px !important;
    line-height: 1.15 !important;
    vertical-align: middle !important;
    letter-spacing: normal !important;
    word-break: normal !important;
    overflow-wrap: normal !important;
}

:is(.st-ms-table,.fm-table,.ms-schedule-table) th {
    font-size: 12px !important;
    font-weight: 700 !important;
    text-transform: none !important;
    white-space: nowrap !important;
    height: 32px !important;
}

:is(.st-ms-table,.fm-table,.ms-schedule-table) th a {
    white-space: nowrap !important;
    letter-spacing: normal !important;
}

:is(.st-ms-table,.fm-table,.ms-schedule-table) tbody tr {
    height: 32px !important;
}

:is(.st-ms-table,.fm-table,.ms-schedule-table) th::before,
:is(.st-ms-table,.fm-table,.ms-schedule-table) th::after,
:is(.st-ms-table,.fm-table,.ms-schedule-table) th a::after {
    content: none !important;
    display: none !important;
}

/* CRN */
:is(.st-ms-table,.fm-table,.ms-schedule-table)
:is(.c-crn,.sort-crn) {
    width: 66px !important;
    white-space: nowrap !important;
}

/* Course ID */
:is(.st-ms-table,.fm-table,.ms-schedule-table)
:is(.c-id,.sort-course_id) {
    width: 85px !important;
    white-space: nowrap !important;
}

/* Course name */
:is(.st-ms-table,.fm-table,.ms-schedule-table)
:is(.c-name,.sort-course_name) {
    min-width: 150px !important;
    white-space: normal !important;
}

/* Credits and section */
:is(.st-ms-table,.fm-table,.ms-schedule-table)
:is(.c-credits,.c-section,.sort-credits,.sort-section) {
    width: 65px !important;
    text-align: center !important;
    white-space: nowrap !important;
}

/* Instructor */
:is(.st-ms-table,.fm-table,.ms-schedule-table)
:is(.c-instructor,.sort-instructor) {
    min-width: 110px !important;
}

/* Building */
:is(.st-ms-table,.fm-table,.ms-schedule-table)
:is(.c-building,.sort-building,.ms-building) {
    min-width: 140px !important;
    max-width: 195px !important;
    white-space: normal !important;
}

/* Room */
:is(.st-ms-table,.fm-table,.ms-schedule-table)
:is(.c-room,.sort-room,.ms-room) {
    width: 55px !important;
    text-align: center !important;
    white-space: nowrap !important;
}

/* Days */
:is(.st-ms-table,.fm-table,.ms-schedule-table)
:is(.c-days,.sort-days) {
    min-width: 125px !important;
    white-space: normal !important;
}

/* Meeting time */
:is(.st-ms-table,.fm-table,.ms-schedule-table)
:is(.c-time,.sort-time) {
    min-width: 140px !important;
    white-space: nowrap !important;
}

/* Preserve complete names */
:is(.st-ms-table,.fm-table,.ms-schedule-table)
.truncate {
    white-space: normal !important;
    overflow: visible !important;
    text-overflow: clip !important;
}

/* Remove copy controls */
:is(.st-ms-table,.fm-table,.ms-schedule-table)
:is(.as-copy-crn,.fm-copy,.ms-copy-crn,[data-copy-crn]) {
    display: none !important;
}

/* Hide visual caption while retaining accessibility */
:is(.st-ms-table,.fm-table,.ms-schedule-table)
caption.visually-hidden {
    position: absolute !important;
    width: 1px !important;
    height: 1px !important;
    padding: 0 !important;
    overflow: hidden !important;
    clip-path: inset(50%) !important;
    white-space: nowrap !important;
}

/* Scroll only inside the schedule container */
.st-ms-scroll,
.fm-scroll,
.ms-table-scroll {
    max-width: 100% !important;
    overflow-x: auto !important;
}

.st-ms-toolbar,
.fm-toolbar {
    gap: 8px !important;
    padding: 10px 12px !important;
}

.st-ms-heading,
.fm-heading {
    padding: 9px 12px !important;
}


:is(.st-ms-table,.fm-table,.ms-schedule-table) th {
    padding: 5px 6px !important;
    font-size: 11px !important;
}

:is(.st-ms-table,.fm-table,.ms-schedule-table)
:is(.st-ms-badge,.fm-badge,.ms-badge) {
    padding: 2px 5px !important;
    font-size: 10px !important;
    line-height: 1.1 !important;
}
</style>
