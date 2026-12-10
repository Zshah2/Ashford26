<?php

declare(strict_types=1);
require_once __DIR__ . '/../internal_access_guard.php';
admin_block_direct_include(__FILE__);
require_write_access();

$courseID = trim(post_str('course_id', 10));
$semesterID = post_int('semester_id') ?? 0;
$sectionNo = post_int('section_no') ?? 0;
if ($sectionDraftID > 0 || $spring2027SemesterID <= 0 || $semesterID !== $spring2027SemesterID ||
    $sectionNo < 1 || $sectionNo > 999 || !one($pdo, 'SELECT course_ID FROM Course WHERE course_ID = ?', [$courseID])) {
    $error = 'Choose a course, Spring 2027, and a section number before saving the draft.';
    return;
}

$lockName = 'ashford_section_form_write';
$lock = one($pdo, 'SELECT GET_LOCK(?, 5) AS acquired', [$lockName]);
if ((int) ($lock['acquired'] ?? 0) !== 1) {
    $error = 'Section scheduling is busy. Please try again.';
    return;
}

$draftID = 0;
try {
    $pdo->beginTransaction();
    $key = [$courseID, $semesterID, $sectionNo];
    if (one($pdo, 'SELECT CRN FROM Course_Section WHERE course_ID = ? AND semester_ID = ? AND section_No = ?', $key)) {
        throw new DomainException('This section number is already used for the selected course and semester.');
    }
    $existing = one($pdo, 'SELECT draft_ID FROM Course_Section_Draft WHERE course_ID = ? AND semester_ID = ? AND section_No = ?', $key);
    if ($existing) {
        $draftID = (int) $existing['draft_ID'];
    } else {
        $pdo->prepare('INSERT INTO Course_Section_Draft (course_ID, semester_ID, section_No) VALUES (?, ?, ?)')->execute($key);
        $draftID = (int) $pdo->lastInsertId();
        audit_log($pdo, 'Create', 'Course_Section_Draft', (string) $draftID, 'Unassigned section draft saved');
    }
    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $draftID = 0;
    $error = $exception instanceof DomainException
        ? $exception->getMessage()
        : 'The draft could not be saved.';
    if (!$exception instanceof DomainException) error_log('Section draft creation failed: ' . $exception->getMessage());
} finally {
    one($pdo, 'SELECT RELEASE_LOCK(?) AS released', [$lockName]);
}

if ($draftID > 0) {
    redirect_with_flash(url('admin/sections.php?draft=' . $draftID . '#sections-panel-create'), 'success', 'Draft saved. Assign an instructor, meeting time, and room when ready to finalize.');
}
