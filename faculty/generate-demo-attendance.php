<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

chdir(__DIR__);

require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/helpers.php';
require_once __DIR__ . '/attendance-support.php';

$apply = in_array('--apply', $argv, true);
$semesterId = 1;

$today = new DateTimeImmutable(
    'now',
    new DateTimeZone('America/New_York')
);

$db = $pdo->query('SELECT DATABASE()')->fetchColumn();

if ($db !== 'ashford_university_v3') {
    exit("ERROR: Incorrect database.\n");
}

$semester = all_rows(
    $pdo,
    "SELECT semester_Name
     FROM Semester
     WHERE semester_ID = ?",
    [$semesterId]
);

if (($semester[0]['semester_Name'] ?? '') !== 'Fall 2026') {
    exit("ERROR: Incorrect semester.\n");
}

$facultyRows = all_rows(
    $pdo,
    "SELECT DISTINCT faculty_ID
     FROM Course_Section
     WHERE semester_ID = ?
       AND is_Cancelled = 0
       AND faculty_ID IS NOT NULL",
    [$semesterId]
);

$records = [];
$processed = [];
$sectionCount = 0;
$presentCount = 0;
$absentCount = 0;
$protectedCount = 0;
$selectedCount = 0;

foreach ($facultyRows as $faculty) {

    $sections = faculty_attendance_history_sections(
        $pdo,
        (int)$faculty['faculty_ID'],
        $semesterId
    );

    foreach ($sections as $section) {

        $crn = (int)$section['CRN'];

        if (isset($processed[$crn])) continue;
        if ((int)($section['is_Cancelled'] ?? 0) === 1) continue;

        $processed[$crn] = true;

        $sessions = faculty_attendance_session_list(
            $pdo,
            $section,
            $today
        );

        $dates = [];

        foreach ($sessions as $session) {
            if (!empty($session['is_completed'])) {
                $dates[] = (string)$session['attendance_Date'];
            }
        }

        $dates = array_values(array_unique($dates));
        sort($dates);

        if (!$dates) continue;

        $students = all_rows(
            $pdo,
            "SELECT DISTINCT student_ID
             FROM Enrollment
             WHERE CRN = ?
               AND semester_ID = ?
             ORDER BY student_ID",
            [$crn, $semesterId]
        );

        if (!$students) continue;

        $existing = all_rows(
            $pdo,
            "SELECT DISTINCT student_ID
             FROM Attendance
             WHERE CRN = ?",
            [$crn]
        );

        $protected = [];

        foreach ($existing as $row) {
            $protected[(int)$row['student_ID']] = true;
        }

        // Build the eligible roster for each completed date.
        $studentDates = [];

        foreach ($dates as $date) {

            $roster = faculty_attendance_history_roster(
                $pdo,
                $section,
                $date
            );

            foreach ($roster as $row) {
                $sid = (int)$row['student_ID'];
                $studentDates[$sid][] = $date;
            }
        }

        $eligible = [];
        $absenceCandidates = [];

        foreach ($students as $student) {

            $sid = (int)$student['student_ID'];

            if (isset($protected[$sid])) {
                $protectedCount++;
                continue;
            }

            if (empty($studentDates[$sid])) continue;

            $eligible[] = $sid;

            if (count($studentDates[$sid]) >= 2) {
                $absenceCandidates[] = $sid;
            }
        }

        if (!$eligible) continue;

        // Deterministic random selection.
        mt_srand((int)sprintf(
            '%u',
            crc32("ASHFORD-ATTENDANCE-2026-" . $crn)
        ));

        shuffle($absenceCandidates);

        $numberAbsent = min(
            (int)round(count($eligible) / 3),
            count($absenceCandidates)
        );

        $selected = array_fill_keys(
            array_slice(
                $absenceCandidates,
                0,
                $numberAbsent
            ),
            true
        );

        $selectedCount += $numberAbsent;
        $sectionCount++;

        foreach ($eligible as $sid) {

            $validDates = array_values(
                array_unique($studentDates[$sid])
            );

            $absenceDates = [];

            if (isset($selected[$sid])) {

                $randomDates = $validDates;
                shuffle($randomDates);

                $absenceDates = array_slice(
                    $randomDates,
                    0,
                    2
                );
            }

            foreach ($validDates as $date) {

                $status = in_array(
                    $date,
                    $absenceDates,
                    true
                ) ? 'Absent' : 'Present';

                $records[] = [
                    $sid,
                    $crn,
                    $section['course_ID'],
                    $date,
                    $status
                ];

                if ($status === 'Present') {
                    $presentCount++;
                } else {
                    $absentCount++;
                }
            }
        }
    }
}

echo "\nFALL 2026 ATTENDANCE PREVIEW\n";
echo "================================\n";
echo "Sections: $sectionCount\n";
echo "Present records: $presentCount\n";
echo "Absent records: $absentCount\n";
echo "Students selected per section: $selectedCount\n";
echo "Protected student-section records: $protectedCount\n";
echo "Total new records: " . count($records) . "\n";

if ($absentCount !== $selectedCount * 2) {
    exit("ERROR: Absence validation failed.\n");
}

if (!$records) {
    exit("No new attendance records required.\n");
}

if (!$apply) {
    exit("\nPREVIEW ONLY. Database unchanged.\n");
}

// Track synthetic records separately.
$pdo->exec("
    CREATE TABLE IF NOT EXISTS Academic_Synthetic_Attendance_Log (
        student_ID INT NOT NULL,
        CRN INT NOT NULL,
        attendance_Date DATE NOT NULL,
        attendance_Status VARCHAR(15) NOT NULL,
        generation_rule VARCHAR(100) NOT NULL,
        generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (
            student_ID,
            CRN,
            attendance_Date
        )
    ) ENGINE=InnoDB
");

try {

    $pdo->beginTransaction();

    $insert = $pdo->prepare("
        INSERT INTO Attendance (
            student_ID,
            CRN,
            course_ID,
            attendance_Date,
            Present_Absent
        ) VALUES (?, ?, ?, ?, ?)
    ");

    $log = $pdo->prepare("
        INSERT INTO Academic_Synthetic_Attendance_Log (
            student_ID,
            CRN,
            attendance_Date,
            attendance_Status,
            generation_rule
        ) VALUES (?, ?, ?, ?, ?)
    ");

    foreach ($records as $record) {

        $insert->execute($record);

        $log->execute([
            $record[0],
            $record[1],
            $record[3],
            $record[4],
            'V3-DEMO-ONE-THIRD-TWO-ABSENCES'
        ]);
    }

    $pdo->commit();

    echo "\nATTENDANCE GENERATION COMPLETE\n";
    echo "Inserted: " . count($records) . "\n";
    echo "Existing attendance preserved.\n";
    echo "Synthetic records logged.\n";

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    exit("\nROLLED BACK: " . $e->getMessage() . "\n");
}
