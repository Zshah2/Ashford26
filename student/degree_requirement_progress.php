<?php

declare(strict_types=1);

/** Use the Degree Audit's allocation for portal-wide class standing. */
function student_degree_requirement_progress(PDO $pdo, int $studentID, bool $includeCompletedRequirements = false): array
{
    require __DIR__ . '/degree_audit_student_data.php';
    $progress = $studentAuditAcademicProgress + ['degree_credits_remaining' => $studentAuditDegreeCreditsRemaining];
    if (!$includeCompletedRequirements) {
        return $progress;
    }

    $completed = [];
    foreach ($studentAuditGeneralEducationAreas as $area) {
        if ($area['completed_courses']) {
            $completed['General Education — ' . $area['name']] = $area['completed_courses'];
        }
    }
    foreach ($studentAuditPrograms as $program) {
        $courses = array_filter($program['rows'], static fn(array $row): bool => $row['met']);
        if ($courses) {
            $role = $program['type'] === 'Minor' ? 'Minor' : 'Major';
            $completed[$role . ' — ' . $program['name']] = $courses;
        }
    }
    foreach ($studentAuditMinorElectiveGroups as $group) {
        foreach ($group['rows'] as $row) {
            if ($row['status'] === 'Completed') {
                $completed['Minor electives — ' . $group['name']][] = $row;
            }
        }
    }
    foreach ($studentAuditElectiveRows as $row) {
        if ($row['status'] === 'Completed') {
            $completed['Program electives'][] = $row;
        }
    }
    foreach ($studentAuditGraduateProgramCourses as $row) {
        if ($row['status'] === 'Completed') {
            $role = ucwords(strtolower(str_replace('_', ' ', $row['program_course_role'])));
            $completed['Graduate program — ' . $role][] = $row;
        }
    }
    $progress['completed_requirements'] = $completed;
    return $progress;
}
