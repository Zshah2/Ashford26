<?php
declare(strict_types=1);

require_once '../config/database.php';
require_once '../includes/layout.php';
require_once '../includes/functions.php';
require_once '../includes/helpers.php';

require_role(['Faculty']);
require_once __DIR__ . '/attendance-window.php';
require_once __DIR__ . '/attendance-support.php';

$facultyID = (int) $_SESSION['user_id'];
$semesterOptions = faculty_attendance_semesters($pdo, $facultyID);
$semesterId = faculty_attendance_selected_semester(
    $semesterOptions,
    $_GET['semester_ID'] ?? null
);
$semesterName = '';
foreach ($semesterOptions as $option) {
    if ((int) $option['semester_ID'] === $semesterId) {
        $semesterName = (string) $option['semester_Name'];
        break;
    }
}
$today = new DateTimeImmutable('today', new DateTimeZone('America/New_York'));
$weekStart = $today->modify('Monday this week');
$weekEnd = $weekStart->modify('+6 days');

$isHistoricalSemester = !in_array($semesterName, ['Fall 2026', 'Spring 2027'], true);
$sections = $isHistoricalSemester
    ? faculty_attendance_history_sections($pdo, $facultyID, $semesterId)
    : faculty_attendance_sections($pdo, $facultyID, $semesterId);

$selectedCRNValue = filter_var($_GET['crn'] ?? null, FILTER_VALIDATE_INT);
$selectedCRN = $selectedCRNValue === false ? 0 : (int) $selectedCRNValue;
$section = null;

foreach ($sections as $item) {
    if ((int) $item['CRN'] === $selectedCRN) {
        $section = $item;
        break;
    }
}

if (!$section && $selectedCRN === 0 && $sections) {
    $section = $sections[0];
}

$crn = $section ? (int) $section['CRN'] : 0;
$attendanceSubmission = $section ? faculty_attendance_submission($pdo, $crn, $semesterId, $today->format('Y-m-d')) : null;

$attendanceOpen = false;
$attendanceSession = null;
$attendanceMessage = $section ? 'Attendance is available for the full scheduled class date.' : 'No course selected.';

if ($crn) {
	[$attendanceOpen, $attendanceMessage, $attendanceSession] = ashford_attendance_window($pdo, $crn);
}


$meetingSchedule = $section ? time_slot_label($pdo, (int) $section['time_Slot_ID']) : '';
if ($section && (int) ($section['time_Slot_ID_2'] ?? 0) > 0) {
	$meetingSchedule .= ' + ' . time_slot_label($pdo, (int) $section['time_Slot_ID_2']);
}
$classTime = $meetingSchedule !== '' ? $meetingSchedule : 'See course schedule';

$roster = [];
$meetingDays = [];
$attendance = [];

if ($section && !$isHistoricalSemester) {
    $section['faculty_ID'] = $facultyID;
    $attendanceDate = $today->format('Y-m-d');
    $roster = $attendanceSubmission
        ? faculty_attendance_history_roster($pdo, $section, $attendanceDate)
        : faculty_attendance_roster($pdo, $section, $attendanceDate);

    // Use the same meeting window as submission, including makeup dates.
    if ($attendanceSession !== null) {
        $meetingDays[] = [
            'date' => $attendanceDate,
            'label' => $today->format('D, M j'),
            'editable' => $attendanceOpen,
            'reason' => $attendanceMessage,
        ];
    }

    $records = all_rows(
        $pdo,
        "SELECT student_ID, attendance_Date, Present_Absent
         FROM Attendance
         WHERE CRN = ?
           AND attendance_Date <= ?
           AND student_ID IN (
               SELECT student_ID
               FROM Enrollment
               WHERE CRN = ? AND semester_ID = ?
           )
           AND attendance_Date BETWEEN ? AND ?",
        [
            $crn,
            $today->format('Y-m-d'),
            $crn,
            (int)$section['semester_ID'],
            $weekStart->format('Y-m-d'),
            $weekEnd->format('Y-m-d')
        ]
    );

    foreach ($records as $record) {
        $attendance[(int)$record['student_ID']]
                   [$record['attendance_Date']] =
                   $record['Present_Absent'];
    }
}


$canEdit = $attendanceOpen && !$attendanceSubmission && count($roster) > 0;

$statusLabel = $attendanceSubmission
    ? 'Attendance Submitted'
    : ($attendanceOpen ? 'Attendance Open' : 'Attendance Locked');

page_start("Attendance", 'Faculty', 'attendance-weekly.php');

flash();

$attendanceTabSemester = $semesterId;
$attendanceTabCrn = $crn;
$activeAttendanceTab = 'today';

require __DIR__ . '/partials/attendance_tabs.php';
?>

<style>
.wa-card {
    background:#fff;
    border:1px solid #dce3ed;
    border-radius:12px;
    padding:20px;
}
.wa-filters {
    display:grid;
    grid-template-columns:1fr 2fr;
    gap:16px;
    margin-bottom:18px;
}
.wa-filters label {
    display:block;
    font-size:13px;
    font-weight:600;
    margin-bottom:6px;
    color:#475569;
}
.wa-filters select {
    width:100%;
    min-width:0;
    padding:10px 12px;
    border:1px solid #cbd5e1;
    border-radius:7px;
    background:#fff;
    font-size:14px;
}
.wa-course {
    border-top:1px solid #e2e8f0;
    padding-top:16px;
}
.wa-course h3 {
    margin:0 0 6px;
    font-size:18px;
    color:#173b66;
}
.wa-meta {
    font-size:13px;
    color:#64748b;
    line-height:1.6;
}
.wa-toolbar {
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    margin:16px 0 12px;
}
.ash-attendance-state {
    display:inline-flex;
    align-items:center;
    gap:7px;
    font-size:13px;
    font-weight:600;
    color:#64748b;
}
.ash-attendance-state.open {
    color:#166534;
}
.ash-attendance-state.submitted {
    color:#166534;
}
.ash-attendance-state svg {
    width:16px;
    height:16px;
}
.wa-scroll {
    overflow-x:auto;
    border:1px solid #dce3ed;
    border-radius:8px;
}
.wa-table {
    width:100%;
    border-collapse:collapse;
    min-width:550px;
}
.wa-table th {
    background:#f1f5f9;
    color:#334155;
    font-size:13px;
    font-weight:650;
}
.wa-table th,
.wa-table td {
    padding:11px 14px;
    border-bottom:1px solid #e2e8f0;
    text-align:left;
}
.wa-table td {
    font-size:14px;
}
.wa-table tr:last-child td {
    border-bottom:0;
}
.wa-table th.wa-center,
.wa-table td.wa-center {
    text-align:center;
    width:100px;
}
.wa-table tbody tr:hover {
    background:#f8fafc;
}
.wa-check {
    width:18px !important;
    height:18px !important;
    margin:0;
    cursor:pointer;
    vertical-align:middle;
    accent-color:#174d91;
}
.wa-check:disabled {
    cursor:not-allowed;
    opacity:.55;
}
.wa-check[value="Present"] {
    accent-color:#15803d;
}
.wa-check[value="Absent"] {
    accent-color:#dc2626;
}
.wa-check[value="Late"] {
    accent-color:#d97706;
}
.wa-footer {
    display:flex;
    justify-content:flex-end;
    margin-top:16px;
}
.wa-card button:disabled {
    opacity:.45;
    cursor:not-allowed;
}
.wa-empty {
    padding:20px 0;
    color:#64748b;
    font-size:14px;
}
@media(max-width:650px) {
    .wa-filters {
        grid-template-columns:1fr;
    }
    .wa-card {
        padding:12px;
    }
    .wa-toolbar {
        flex-wrap:wrap;
    }
}
</style>

<section class="wa-card">

    <form method="get" class="wa-filters">

        <div>
            <label for="attendance-semester">Semester</label>

            <select name="semester_ID"
                    id="attendance-semester"
                    onchange="this.form.elements.crn.value='';this.form.submit()">

                <?php foreach ($semesterOptions as $option): ?>

                    <option value="<?= e($option['semester_ID']) ?>"
                        <?= (int)$option['semester_ID'] === $semesterId ? 'selected' : '' ?>>

                        <?= e($option['semester_Name']) ?>

                    </option>

                <?php endforeach; ?>

            </select>
        </div>

        <div>
            <label for="attendance-crn">Assigned Course</label>

            <select name="crn"
                    id="attendance-crn"
                    onchange="this.form.submit()">

                <option value="">Select Course</option>

                <?php foreach ($sections as $item): ?>

                    <option value="<?= e($item['CRN']) ?>"
                        <?= (int)$item['CRN'] === $crn ? 'selected' : '' ?>>

                        <?= e($item['course_ID'] . ' — ' .
                              $item['course_Name'] .
                              ' (CRN ' . $item['CRN'] . ')') ?>

                    </option>

                <?php endforeach; ?>

            </select>
        </div>

        <noscript>
            <button type="submit" class="btn">View Course</button>
        </noscript>

    </form>

    <?php if (!$section): ?>

        <div class="wa-empty">
            <?= $sections ? 'Select an assigned course.' : 'No assigned courses.' ?>
        </div>

    <?php else: ?>

        <div class="wa-course">

            <h3>
                <?= e($section['course_ID'] . ' — ' . $section['course_Name']) ?>
            </h3>

            <div class="wa-meta">
                CRN <?= e($crn) ?>
                · Section <?= e($section['section_No']) ?>
                · <?php if ($isHistoricalSemester): ?>
                    <?= (int)($section['actual_enrollment'] ?? 0) ?> historical roster students
                <?php elseif ($attendanceSubmission): ?>
                    <?= count($roster) ?> students on the submitted record
                <?php else: ?>
                    <?= count($roster) ?> currently enrolled
                    · <a href="<?= e(url('faculty/attendance-history.php?' . http_build_query([
                        'semester_ID' => $semesterId, 'crn' => $crn,
                    ]))) ?>">View previous attendance</a>
                <?php endif; ?>
            </div>

            <div class="wa-meta">
                <?= e($classTime) ?>
                · <?= $isHistoricalSemester ? e($semesterName) : e($today->format('M j, Y')) ?>
            </div>

        </div>

        <?php if ($isHistoricalSemester): ?>

            <div class="wa-empty">
                Historical sections are read-only here.
                <a class="btn" href="<?= e(url('faculty/attendance-history.php?' . http_build_query([
                    'semester_ID' => $semesterId,
                    'crn' => $crn,
                ]))) ?>">View attendance records and request a change</a>
            </div>

        <?php else: ?>

        <form method="post"
              action="attendance-weekly_actions.php"
              id="wa-attendance-form">

            <?= csrf_field() ?>

            <input type="hidden"
                   name="semester_ID"
                   value="<?= e($semesterId) ?>">

            <input type="hidden"
                   name="crn"
                   value="<?= e($crn) ?>">

            <div class="wa-toolbar">

                <span id="wa-session-status"
                      class="ash-attendance-state <?= $attendanceSubmission ? 'submitted' : ($attendanceOpen ? 'open' : '') ?>"
                      data-start="<?= e($attendanceSession['start_utc'] ?? '') ?>"
                      data-end="<?= e($attendanceSession['end_utc'] ?? '') ?>"
                      data-submitted="<?= $attendanceSubmission ? '1' : '0' ?>"
                      aria-live="polite">

                    <svg viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="2"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         aria-hidden="true">

                        <rect x="5" y="11" width="14" height="10" rx="2"/>

                        <?php if ($attendanceOpen && !$attendanceSubmission): ?>

                            <path d="M8 11V7a4 4 0 0 1 8 0"/>

                        <?php else: ?>

                            <path d="M8 11V7a4 4 0 0 1 8 0v4"/>

                        <?php endif; ?>

                    </svg>

                    <span id="ash-attendance-state-label">
                        <?= e($statusLabel) ?>
                    </span>

                </span>

                <button type="button"
                        class="btn light"
                        id="mark-all-present"
                        <?= !$canEdit ? 'disabled' : '' ?>>

                    Mark All Present

                </button>

            </div>

            <?php if (!$attendanceOpen && !$attendanceSubmission): ?>
                <p class="muted"><?= e($attendanceMessage) ?></p>
            <?php endif; ?>
            <div class="wa-scroll">

                <table class="wa-table">

                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Full Name</th>
                            <th class="wa-center">Present</th>
                            <th class="wa-center">Absent</th>
                            <th class="wa-center">Late</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($roster as $student): ?>

                        <?php
                        $studentId = (int)$student['student_ID'];
                        $value = (string)($student['Present_Absent'] ?? '');
                        ?>

                        <tr data-student="<?= e($studentId) ?>">

                            <td><?= e($studentId) ?></td>

                            <td>
                                <a class="ash-attendance-student"
    href="<?= e(url('faculty/degree-audit.php?student_id=' .
        $studentId . '&crn=' . $crn .
        '&semester_id=' . $semesterId)) ?>">
    <?= e(trim($student['first_Name'] . ' ' .
               $student['last_Name'])) ?>
</a>
                            </td>

                            <?php foreach (['Present', 'Absent', 'Late'] as $status): ?>

                                <td class="wa-center">

                                    <input type="checkbox"
                                           class="wa-check"
                                           name="attendance[<?= e($studentId) ?>][<?= e($today->format('Y-m-d')) ?>]"
                                           value="<?= e($status) ?>"
                                           aria-label="<?= e($student['first_Name'] . ' ' . $student['last_Name'] . ': ' . $status) ?>"
                                           <?= $value === $status ? 'checked' : '' ?>
                                           <?= !$canEdit ? 'disabled' : '' ?>>

                                </td>

                            <?php endforeach; ?>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (!$roster): ?>

                        <tr>
                            <td colspan="5" class="wa-empty">
                                No students enrolled.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <div class="wa-footer">

                <button type="submit"
                        class="btn"
                        id="wa-submit"
                        disabled>

                    <?= $attendanceSubmission
                        ? 'Attendance Submitted'
                        : 'Submit Attendance' ?>

                </button>

            </div>

        </form>

        <?php endif; ?>

    <?php endif; ?>

</section>

<script>
(function () {

    const form = document.getElementById('wa-attendance-form');
    if (!form) return;

    const status = document.getElementById('wa-session-status');
    const label = document.getElementById('ash-attendance-state-label');
    const submit = document.getElementById('wa-submit');
    const markAll = document.getElementById('mark-all-present');

    const rows = Array.from(
        form.querySelectorAll('tr[data-student]')
    );

    const checks = Array.from(
        form.querySelectorAll('.wa-check')
    );

    let editable = <?= $canEdit ? 'true' : 'false' ?>;

    const submitted = status.dataset.submitted === '1';
    const start = Date.parse(status.dataset.start);
    const end = Date.parse(status.dataset.end);

    function complete() {
        return rows.length > 0 && rows.every(row =>
            row.querySelectorAll('.wa-check:checked').length === 1
        );
    }

    function updateSubmit() {
        submit.disabled = !editable || !complete();
    }

    function lockAttendance() {

        editable = false;

        checks.forEach(input => input.disabled = true);

        markAll.disabled = true;
        submit.disabled = true;

        status.classList.remove('open');

        label.textContent = submitted
            ? 'Attendance Submitted'
            : 'Attendance Locked';

        const path = status.querySelector('svg path');

        if (path) {
            path.setAttribute(
                'd',
                'M8 11V7a4 4 0 0 1 8 0v4'
            );
        }
    }

    checks.forEach(input => {

        input.addEventListener('change', () => {

            if (!editable) return;

            if (input.checked) {

                input.closest('tr')
                    .querySelectorAll('.wa-check')
                    .forEach(other => {

                        if (other !== input) {
                            other.checked = false;
                        }

                    });

            }

            updateSubmit();

        });

    });

    markAll.addEventListener('click', () => {

        if (!editable) return;

        checks.forEach(input => {
            input.checked = input.value === 'Present';
        });

        updateSubmit();

    });

    form.addEventListener('submit', event => {

        if (!editable || !complete()) {
            event.preventDefault();
            return;
        }

        if (Number.isFinite(end) && Date.now() >= end) {
            event.preventDefault();
            lockAttendance();
            return;
        }

        if (!confirm('Submit attendance for this class?')) {
            event.preventDefault();
            return;
        }

        submit.disabled = true;

    });

    function checkWindow() {

        if (submitted) return;

        const now = Date.now();

        if (Number.isFinite(end) && now >= end) {
            lockAttendance();
            return;
        }

        if (!editable &&
            rows.length > 0 &&
            Number.isFinite(start) &&
            Number.isFinite(end) &&
            now >= start &&
            now < end) {

            window.location.reload();

        }

    }

    updateSubmit();

    setInterval(checkWindow, 5000);

})();
</script>

<link rel="stylesheet"
      href="<?= e(url('assets/ashford-enhancements/enhancements.css')) ?>">


<style id="ash-attendance-final-style">

.wa-card .wa-toolbar {
    display:flex !important;
    align-items:center !important;
    justify-content:space-between !important;
    width:100% !important;
    gap:12px !important;
    margin:14px 0 !important;
}

#wa-session-status {
    display:inline-flex !important;
    visibility:visible !important;
    opacity:1 !important;
    align-items:center !important;
    gap:8px !important;
    color:#475569 !important;
    font-size:14px !important;
    font-weight:600 !important;
    position:static !important;
    width:auto !important;
    height:auto !important;
    overflow:visible !important;
}

#wa-session-status.open,
#wa-session-status.submitted {
    color:#166534 !important;
}

#wa-session-status svg {
    display:inline-block !important;
    visibility:visible !important;
    width:18px !important;
    height:18px !important;
    flex-shrink:0 !important;
}

#ash-attendance-state-label {
    display:inline !important;
    visibility:visible !important;
    opacity:1 !important;
}

#mark-all-present {
    margin-left:auto !important;
}

.wa-card .wa-table {
    width:100% !important;
    table-layout:auto !important;
}

.wa-card .wa-table td,
.wa-card .wa-table th {
    padding:9px 12px !important;
    height:38px !important;
    min-height:0 !important;
    line-height:1.3 !important;
    vertical-align:middle !important;
}

.wa-card .wa-table th:first-child {
    width:20% !important;
}

.wa-card .wa-table th:nth-child(2) {
    width:44% !important;
}

.wa-card .wa-table th.wa-center,
.wa-card .wa-table td.wa-center {
    width:12% !important;
    text-align:center !important;
}

.wa-card .wa-filters select {
    height:38px !important;
    padding:7px 10px !important;
}

.wa-card .wa-table input[type="checkbox"] {
    width:17px !important;
    height:17px !important;
}

.ash-attendance-student {
    color:#174d91 !important;
    font-weight:600 !important;
    text-decoration:underline !important;
    cursor:pointer !important;
}

.ash-attendance-student:hover {
    color:#0d3265 !important;
}

.wa-card button:disabled {
    opacity:.5 !important;
    cursor:not-allowed !important;
}

</style>

<script id="ash-attendance-final-script">
(function () {

    function cleanAttendanceTable() {

        const card = document.querySelector('.wa-card');
        if (!card) return;

        card.querySelectorAll('input').forEach(input => {

            const placeholder = input.placeholder || '';

            if (placeholder.toLowerCase().includes(
                'search displayed rows'
            )) {

                const wrapper = input.closest('div');

                if (wrapper && !wrapper.querySelector('table')) {
                    wrapper.style.display = 'none';
                }

                input.style.display = 'none';
            }

        });

        card.querySelectorAll('button').forEach(button => {

            const label = button.textContent.trim();

            if (label === 'Reset' || label === 'Export CSV') {
                button.style.display = 'none';
            }

        });

        card.querySelectorAll('.wa-scroll div').forEach(div => {

            const search = div.querySelector(
                'input[placeholder="Search displayed rows..."]'
            );

            if (search && !div.querySelector('table')) {
                div.style.display = 'none';
            }

        });

    }

    window.addEventListener('load', cleanAttendanceTable);

    const card = document.querySelector('.wa-card');

    if (card) {

        new MutationObserver(cleanAttendanceTable).observe(card, {
            childList:true,
            subtree:true
        });

    }

    cleanAttendanceTable();

})();
</script>

<?php page_end(); ?>
