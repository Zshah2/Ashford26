<?php
require_once __DIR__ . '/../internal_access_guard.php';
admin_block_direct_include(__FILE__);

$sectionListQuery = http_build_query(['semester' => $filterSemester, 'dept' => $filterDept, 'search' => $search]);
?>
<section class="sections-create-card" aria-labelledby="sections-create-title">
  <div class="sections-create-heading"><h2 id="sections-create-title">Create Section</h2><span>New sections are scheduled in Spring 2027.</span></div>
  <?php
  $savedSectionDrafts = all_rows($pdo, 'SELECT draft_ID, course_ID, section_No FROM Course_Section_Draft WHERE semester_ID = ? ORDER BY draft_ID DESC', [$spring2027SemesterID]);
  ?>
  <?php if ($savedSectionDrafts): ?>
    <h3>Spring 2027 drafts</h3>
    <ul>
      <?php foreach ($savedSectionDrafts as $savedDraft): ?>
        <li><a href="sections.php?draft=<?= (int) $savedDraft['draft_ID'] ?>#sections-panel-create">
          Assign and finalize <?= e($savedDraft['course_ID']) ?> section <?= e(str_pad((string) $savedDraft['section_No'], 3, '0', STR_PAD_LEFT)) ?>
        </a></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
  <form method="post" action="sections.php?<?= e($sectionListQuery . ($selectedSectionDraft ? '&draft=' . (int) $selectedSectionDraft['draft_ID'] : '')) ?>#sections-panel-create" id="ashford-create-section-form" class="form-grid section-create-form" data-workload-preview>
    <?= csrf_field() ?><input type="hidden" name="action" value="create">
    <?php require __DIR__ . '/sections_form_fields.php'; ?>
    <div class="section-create-actions">
      <button type="submit" class="btn" disabled><?= $selectedSectionDraft ? 'Finalize Section' : 'Create Section' ?></button>
      <?php if (!$selectedSectionDraft): ?>
        <button type="submit" name="draft_intent" value="save" class="btn light" formnovalidate>Save Unassigned Draft</button>
      <?php else: ?>
        <a href="sections.php#sections-panel-create">New Section</a>
      <?php endif; ?>
      <button type="reset" class="btn light">Reset</button>
    </div>
  </form>
</section>
<?php
$ashfordTaken = all_rows($pdo, 'SELECT course_ID, semester_ID, section_No FROM Course_Section WHERE semester_ID = ?', [$spring2027SemesterID]);
$ashfordAssignments = all_rows($pdo, 'SELECT semester_ID, time_Slot_ID, time_Slot_ID_2, faculty_ID, lecture_ID, lab_ID FROM Course_Section WHERE semester_ID = ? AND is_Cancelled = 0', [$spring2027SemesterID]);
$ashfordDepartments = all_rows($pdo, 'SELECT course_ID, dept_ID FROM Course');
$ashfordFacultyDepts = all_rows($pdo, 'SELECT faculty_ID, dept_ID FROM Faculty_Department');
$ashfordSlotDays = all_rows($pdo, 'SELECT tsd.time_Slot_ID, tsd.day_ID, d.day_Of_Week FROM Time_Slot_Day tsd JOIN Day d ON d.day_ID = tsd.day_ID');
$ashfordSlotPeriods = all_rows($pdo, 'SELECT tsp.time_Slot_ID, p.start_Time, p.end_Time FROM Time_Slot_Period tsp JOIN Period p ON p.period_ID = tsp.period_ID');
$ashfordAvailability = all_rows($pdo, 'SELECT faculty_ID, semester_ID, day_ID, start_Time, end_Time, is_active FROM Faculty_Availability WHERE is_active=1 AND (semester_ID=? OR semester_ID IS NULL)', [$spring2027SemesterID]);
$ashfordSlotLabels = [];
foreach ($timeSlots as $slotRow) $ashfordSlotLabels[(int) $slotRow['time_Slot_ID']] = time_slot_label($pdo, (int) $slotRow['time_Slot_ID']);
$ashfordCreateWorkloads = [];
foreach ($facultyWorkloadsBySemester[$spring2027SemesterID] ?? [] as $facultyID => $load) $ashfordCreateWorkloads[$facultyID][$spring2027SemesterID] = $load;
$ashfordCreateData = [
  'taken' => $ashfordTaken, 'assignments' => $ashfordAssignments,
  'courses' => $courses, 'coursesEndpoint' => 'sections_courses.php', 'facultyDepartments' => $ashfordFacultyDepts,
  'days' => $ashfordSlotDays, 'periods' => $ashfordSlotPeriods,
  'slots' => array_map(static fn(array $slot): array => ['time_Slot_ID'=>(int)$slot['time_Slot_ID'],'label'=>$ashfordSlotLabels[(int)$slot['time_Slot_ID']] ?? ''], $timeSlots),
  'availability' => $ashfordAvailability, 'workloads' => $ashfordCreateWorkloads,
  'faculty' => array_map(static fn(array $row): array => ['faculty_ID'=>(int)$row['faculty_ID'],'name'=>(string)$row['name'],'recorded_type'=>(string)$row['faculty_Type']], $faculty),
  'rooms' => array_merge(
    array_map(static fn(array $room): array => ['value'=>(int)$room['lecture_ID'],'capacity'=>(int)$room['avail_Seats'],'type'=>'lecture','label'=>$room['Bldg_Name'].' '.$room['room_Number']], $lectureRooms),
    array_map(static fn(array $room): array => ['value'=>(int)$room['lab_ID'],'capacity'=>(int)$room['no_Of_Workstations'],'type'=>'lab','label'=>$room['Bldg_Name'].' '.$room['room_Number']], $labRooms)
  ),
];
?>
<script>window.ashfordCreateSectionData = <?= json_encode($ashfordCreateData, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;</script>
<script src="../assets/js/admin-section-scheduling.js" defer></script>
