<?php

declare(strict_types=1);
require_once __DIR__ . '/../internal_access_guard.php';
admin_block_direct_include(__FILE__);


$firstRecord = $totalRows === 0 ? 0 : (($page - 1) * $perPage) + 1;
$lastRecord = min($page * $perPage, $totalRows);
$scheduleSortLabels = [
    'crn' => 'CRN', 'course_id' => 'Course ID', 'credits' => 'Credits', 'course_name' => 'Course Name',
    'section' => 'Section #', 'instructor' => 'Instructor', 'building' => 'Building', 'room' => 'Room', 'days' => 'Days',
    'time' => 'Meeting Time', 'department' => 'Department', 'minimum' => 'Minimum Enrollment',
    'available' => 'Available Seats', 'capacity' => 'Seat Capacity', 'enrolled' => 'Actual Enrollment',
    'mode' => 'Mode', 'status' => 'Schedule Status', 'enrollment_status' => 'Enrollment Status',
];
$scheduleColumns = [
    ['crn', 'CRN'], ['course_id', 'Course ID'], ['credits', 'Credits'], ['course_name', 'Course Name'],
    ['section', 'Section #'], ['instructor', 'Instructor'], ['building', 'Building'], ['room', 'Room'], ['days', 'Days'],
    ['time', 'Meeting Time'], ['department', 'Department'], ['minimum', 'Minimum Enrollment'],
    ['available', 'Available Seats'], ['capacity', 'Seat Capacity'], ['enrolled', 'Actual Enrollment'],
    ['mode', 'Mode'], ['status', 'Schedule Status'], ['enrollment_status', 'Enrollment Status'],
];
$buildScheduleUrl = static function (array $changes = []): string {
    $query = array_merge($_GET, $changes);
    return '?' . http_build_query($query);
};
?>
<div id="ashford-schedule-results" class="ms-results" aria-busy="false">
    <section class="card ms-table-card" aria-labelledby="ms-results-heading">
        <div class="ms-table-heading">
            <h2 id="ms-results-heading"><svg class="ms-list-mark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13"/><circle cx="3.5" cy="6" r=".8"/><circle cx="3.5" cy="12" r=".8"/><circle cx="3.5" cy="18" r=".8"/></svg> Course Sections <span class="ms-semester-context">(<?= e((string) ($semester['semester_Name'] ?? '')) ?>)</span></h2>
            <span class="ms-record-total"><?= number_format($totalRows) ?> <?= $totalRows === 1 ? 'section' : 'sections' ?></span>
        </div>
        <div class="ms-table-scroll admin-course-sections-scroll" role="region" aria-label="Course section results" tabindex="0">
            <table class="ms-schedule-table admin-course-sections-table" data-as-ui-ready="1" data-ashford-enhanced="1">
                <caption class="visually-hidden">Course sections for <?= e((string) ($semester['semester_Name'] ?? 'the selected semester')) ?></caption>
                <thead><tr>
                    <?php foreach ($scheduleColumns as [$key, $label]):
                        $nextDirection = $sort === $key && $direction === 'asc' ? 'desc' : 'asc';
                        $arrow = $sort === $key ? ($direction === 'asc' ? '↑' : '↓') : '↕';
                    ?>
                        <th scope="col" class="sort-<?= e($key) ?>" <?= $key === 'mode' ? 'title="The schema has no per-section mode field; In-Person is derived from an assigned physical classroom."' : '' ?>><?php if ($key === "building"): ?><?= e($label) ?><?php else: ?><a href="<?= e($buildScheduleUrl(['sort' => $key, 'direction' => $nextDirection, 'page' => 1])) ?>" aria-label="Sort by <?= e($label) ?> <?= $nextDirection === 'asc' ? 'ascending' : 'descending' ?>"><?= e($label) ?><span class="ms-sort-arrow" aria-hidden="true"><?= $arrow ?></span></a><?php endif; ?></th>
                    <?php endforeach; ?>
                </tr></thead>
                <tbody>
                <?php if ($pageRows === []): ?>
                    <tr><td colspan="18" class="ms-empty-cell"><strong>No sections match these filters.</strong><span>Adjust the search or filter selections and try again.</span></td></tr>
                <?php else: foreach ($pageRows as $row):
                    $scheduleStatus = (string)($row['schedule_Status'] ?? 'Attention');
                    $isScheduled = $scheduleStatus === 'Scheduled';
                    $isCanceled = $scheduleStatus === 'Canceled';
                    $meeting = (string) ($row['meeting_Label'] ?? '') ?: format_time_range(isset($row['start_Time']) ? (string) $row['start_Time'] : null, isset($row['end_Time']) ? (string) $row['end_Time'] : null);
                    $roomText = (string) ($row['room_Label'] ?? 'Unassigned');
                ?>
                    <tr>
                        <td class="ms-crn-cell"><span><?= e((string) $row['CRN']) ?></span></td>
                        <td><button type="button" class="ash-course-prereq-link" data-course-prereq="<?= e((string) $row['course_ID']) ?>" aria-label="View prerequisites for <?= e((string) $row['course_ID']) ?>"><?= e((string) $row['course_ID']) ?></button></td>
                        <td class="ms-numeric"><?= e((string) ($row['course_Credits'] ?? '—')) ?></td>
                        <td class="ms-course-name" title="<?= e((string) $row['course_Name']) ?>"><?= e((string) $row['course_Name']) ?></td>
                        <td class="ms-nowrap"><?= e((string) $row['section_No']) ?></td>
                        <td class="ms-instructor" title="<?= e((string) $row['faculty_Name']) ?>"><?= e((string) $row['faculty_Name']) ?></td>

<td class="ms-building"><?= e((string) ($row['building_Name'] ?? 'Unassigned')) ?></td>
<td class="ms-room"><?= e((string) ($row['room_Number'] ?? '—')) ?></td>

                        <td class="ms-nowrap"><?= e(implode(' / ', $row['days'] ?? [])) ?></td>
                        <td class="ms-nowrap"><?= e(implode(' + ', array_map(static fn(array $m): string => (count($row['meeting_Intervals'] ?? []) > 1 ? implode(' / ', $m['days'] ?? []) . ': ' : '') . format_time_range($m['start_Time'], $m['end_Time']), $row['meeting_Intervals'] ?? [])) ?: '—') ?></td>
                        <td class="ms-nowrap"><?= e((string) ($row['dept_Name'] ?? '—')) ?></td>
                        <td class="ms-numeric">5</td>
                        <td class="ms-numeric"><?= e((string) ($row['remaining_Seats'] ?? 0)) ?></td>
                        <td class="ms-numeric"><?= e((string) ($row['maximum_enrollment'] ?? 0)) ?></td>
                        <td class="ms-numeric"><?= e((string) ($row['enrolled'] ?? 0)) ?></td>
                        <td class="ms-nowrap" title="In-Person is derived from an assigned physical classroom; no per-section mode field is stored."><?= e((string) ($row['instruction_Mode'] ?? '—')) ?></td>
                        <td><span class="ms-section-status <?= $isCanceled ? 'is-canceled' : ($isScheduled ? 'is-scheduled' : 'needs-attention') ?>"><?= e($scheduleStatus) ?></span></td>
                        <td><span class="ms-enrollment-status is-<?= e(strtolower(str_replace(' ', '-', (string) ($row['enrollment_Status'] ?? 'Empty')))) ?>"><?= e((string) ($row['enrollment_Status'] ?? 'Empty')) ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <footer class="ms-table-footer">
            <p>Showing <?= number_format($firstRecord) ?>–<?= number_format($lastRecord) ?> of <?= number_format($totalRows) ?> sections</p>
            <div class="ms-pagination-tools">
                <form method="get" class="ms-page-size-form" aria-label="Results per page">
                    <?php foreach ($_GET as $key => $value) {
                        if (in_array((string) $key, ['page', 'per_page'], true)) continue;
                        if (is_array($value)) {
                            foreach ($value as $item) { ?>
                                <input type="hidden" name="<?= e((string) $key) ?>[]" value="<?= e((string) $item) ?>">
                            <?php }
                        } elseif (is_scalar($value)) { ?>
                            <input type="hidden" name="<?= e((string) $key) ?>" value="<?= e((string) $value) ?>">
                        <?php }
                    } ?>
                    <label for="ms-per-page">Rows</label>
                    <select id="ms-per-page" name="per_page" onchange="this.form.submit()">
                        <?php foreach ([25, 50, 100] as $size): ?><option value="<?= $size ?>" <?= $perPage === $size ? 'selected' : '' ?>><?= $size ?></option><?php endforeach; ?>
                    </select>
                    <span>per page</span>
                </form>
                <nav class="ms-pagination" aria-label="Course section pages">
                    <?php
                    $visiblePages = array_unique(array_filter([1, $page - 1, $page, $page + 1, $page + 2, $totalPages], static fn(int $n): bool => $n >= 1 && $n <= $totalPages));
                    sort($visiblePages);
                    ?>
                    <a href="<?= e($buildScheduleUrl(['page' => 1])) ?>" aria-label="First page" <?= $page <= 1 ? 'aria-disabled="true" tabindex="-1"' : '' ?>>«</a>
                    <a href="<?= e($buildScheduleUrl(['page' => max(1, $page - 1)])) ?>" aria-label="Previous page" <?= $page <= 1 ? 'aria-disabled="true" tabindex="-1"' : '' ?>>‹</a>
                    <?php $lastShown = 0; foreach ($visiblePages as $pageNumber): if ($lastShown && $pageNumber > $lastShown + 1): ?><span class="ms-pagination-ellipsis" aria-hidden="true">…</span><?php endif; ?>
                        <a href="<?= e($buildScheduleUrl(['page' => $pageNumber])) ?>" aria-label="Page <?= $pageNumber ?>" <?= $pageNumber === $page ? 'aria-current="page"' : '' ?>><?= $pageNumber ?></a>
                    <?php $lastShown = $pageNumber; endforeach; ?>
                    <a href="<?= e($buildScheduleUrl(['page' => min($totalPages, $page + 1)])) ?>" aria-label="Next page" <?= $page >= $totalPages ? 'aria-disabled="true" tabindex="-1"' : '' ?>>›</a>
                    <a href="<?= e($buildScheduleUrl(['page' => $totalPages])) ?>" aria-label="Last page" <?= $page >= $totalPages ? 'aria-disabled="true" tabindex="-1"' : '' ?>>»</a>
                </nav>
            </div>
        </footer>
    </section>
</div>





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
