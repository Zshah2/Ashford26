<?php

declare(strict_types=1);

function faculty_operational_information(
    PDO $pdo,
    int $facultyID,
    int $semesterID
): array {

    $stmt = $pdo->prepare("
        SELECT
            f.faculty_ID,
            f.faculty_Type,
            ot.teaching_Level,
            u.first_Name,
            u.middle_Name,
            u.last_Name,
            l.user_Email
        FROM Faculty f
        JOIN User u
            ON u.user_ID = f.faculty_ID
        JOIN Login l
            ON l.user_ID = f.faculty_ID
            AND l.user_Type = 'Faculty'
        LEFT JOIN Faculty_Operational_Teaching_Level ot
            ON ot.faculty_ID = f.faculty_ID
            AND ot.semester_ID = ?
            AND ot.is_Active = 1
        WHERE f.faculty_ID = ?
    ");

    $stmt->execute([$semesterID, $facultyID]);

    $faculty = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$faculty) {
        return [];
    }

    $stmt = $pdo->prepare("
        SELECT
            d.dept_ID,
            d.dept_Name,
            a.affiliation_Role
        FROM Faculty_Operational_Affiliation a
        JOIN Department d
            ON d.dept_ID = a.dept_ID
        WHERE a.faculty_ID = ?
          AND a.semester_ID = ?
          AND a.is_Active = 1
        ORDER BY FIELD(
            a.affiliation_Role,
            'Primary',
            'Secondary',
            'Tertiary'
        )
    ");

    $stmt->execute([$facultyID, $semesterID]);

    $faculty['departments'] =
        $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT CRN)
        FROM Course_Section
        WHERE faculty_ID = ?
          AND semester_ID = ?
          AND is_Cancelled = 0
    ");

    $stmt->execute([$facultyID, $semesterID]);

    $faculty['assigned_sections'] =
        (int) $stmt->fetchColumn();

    $faculty['maximum_sections'] =
        $faculty['faculty_Type'] === 'Full-Time'
        ? 2 : 1;

    $faculty['workload_status'] =
        $faculty['assigned_sections'] === 0
        ? 'No teaching assignments'
        : (
            $faculty['assigned_sections']
            > $faculty['maximum_sections']
            ? 'Overloaded'
            : 'Assigned'
        );

    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT student_ID)
        FROM Advisor
        WHERE faculty_ID = ?
    ");

    $stmt->execute([$facultyID]);

    $faculty['advisee_count'] =
        (int) $stmt->fetchColumn();

    return $faculty;
}
