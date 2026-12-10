<?php

declare(strict_types=1);

/** Shared, semester-scoped helpers for Faculty attendance pages and actions. */
function faculty_attendance_semesters(PDO $pdo, int $facultyID = 0): array
{
    return semester_sort_order(
        $pdo,
        "semester_Name IN ('Fall 2026', 'Spring 2027')
         OR (semester_Name IN ('Fall 2024', 'Spring 2025') AND ? > 0 AND EXISTS (
             SELECT 1 FROM Faculty_Roster_History fh
             WHERE fh.faculty_ID=? AND fh.semester_ID=Semester.semester_ID
         ))",
        [$facultyID, $facultyID]
    );
}

function faculty_attendance_selected_semester(array $semesters, $requested): int
{
    $byName = [];
    $validIds = [];
    foreach ($semesters as $semester) {
        $id = (int) $semester['semester_ID'];
        $byName[(string) $semester['semester_Name']] = $id;
        $validIds[$id] = true;
    }

    $requestedId = filter_var($requested, FILTER_VALIDATE_INT);
    if ($requestedId !== false && isset($validIds[(int) $requestedId])) {
        return (int) $requestedId;
    }

    return $byName['Fall 2026'] ?? (int) ($semesters[0]['semester_ID'] ?? 0);
}

function faculty_attendance_sections(PDO $pdo, int $facultyId, int $semesterId): array
{
    if ($semesterId <= 0) {
        return [];
    }

    return all_rows(
        $pdo,
		"SELECT cs.CRN, cs.course_ID, c.course_Name, c.course_Credits,
                cs.semester_ID, cs.time_Slot_ID, cs.time_Slot_ID_2, cs.section_No, cs.faculty_ID,
			    s.semester_Name, s.semester_Start, s.semester_End, s.last_instructional_day, s.attendance_calendar_confirmed,
                (SELECT COUNT(DISTINCT e.student_ID) FROM Enrollment e
                 WHERE e.CRN=cs.CRN AND e.semester_ID=cs.semester_ID) actual_enrollment,
                LEAST(10,COALESCE(l.avail_Seats,lab.no_Of_Workstations,0)) maximum_capacity
         FROM Course_Section cs
         JOIN Course c ON c.course_ID = cs.course_ID
         JOIN Semester s ON s.semester_ID = cs.semester_ID
         LEFT JOIN Lecture l ON l.lecture_ID=cs.lecture_ID
         LEFT JOIN Lab lab ON lab.lab_ID=cs.lab_ID
         WHERE cs.faculty_ID = ?
           AND cs.semester_ID = ?
           AND cs.is_Cancelled = 0
         ORDER BY c.course_ID, cs.section_No, cs.CRN",
        [$facultyId, $semesterId]
    );
}

/** Read-only history includes prior instructors and cancelled sections with saved attendance. */
function faculty_attendance_history_sections(PDO $pdo, int $facultyId, int $semesterId): array
{
	if ($semesterId <= 0) return [];
	return all_rows(
		$pdo,
		"SELECT COALESCE(fh.is_demo_access,0) AS is_demo_access,
		        EXISTS (SELECT 1 FROM Archived_Demo_Attendance ada
		                WHERE ada.CRN=cs.CRN AND ada.semester_ID=cs.semester_ID) AS has_demo_attendance,
		        EXISTS (SELECT 1 FROM Attendance official_a
		                WHERE official_a.CRN=cs.CRN) AS has_official_attendance,
		        cs.CRN, cs.course_ID, c.course_Name, c.course_Credits,
		        cs.semester_ID, cs.time_Slot_ID, cs.time_Slot_ID_2, cs.section_No, cs.faculty_ID,
			        cs.is_Cancelled, s.semester_Name, s.semester_Start, s.semester_End, s.last_instructional_day, s.attendance_calendar_confirmed,
		        CASE WHEN cs.is_Cancelled=1 THEN COALESCE(
		          (SELECT MAX(sc.created_At) FROM Section_Cancellation sc WHERE sc.CRN=cs.CRN),
		          (SELECT CONCAT(MAX(a.attendance_Date),' 23:59:59') FROM Attendance a WHERE a.CRN=cs.CRN),
		          (SELECT MAX(asub.submitted_At) FROM Attendance_Submission asub WHERE asub.CRN=cs.CRN)
	        ) ELSE NULL END cancelled_at,
		         (SELECT COUNT(DISTINCT h.student_ID) FROM Student_History h
		         WHERE h.CRN=cs.CRN AND h.semester_ID=cs.semester_ID
	         AND h.course_ID=cs.course_ID) actual_enrollment
		 FROM Course_Section cs
		 JOIN Course c ON c.course_ID = cs.course_ID
		 JOIN Semester s ON s.semester_ID = cs.semester_ID
		 LEFT JOIN Faculty_Roster_History fh ON fh.CRN=cs.CRN
		  AND fh.semester_ID=cs.semester_ID AND fh.faculty_ID=?
		 WHERE cs.semester_ID = ?
		   AND (cs.faculty_ID = ? OR fh.faculty_ID IS NOT NULL OR EXISTS (
		     SELECT 1 FROM Academic_Faculty_Assignment_Repair_Archive ar
             JOIN Faculty prior_faculty ON prior_faculty.faculty_ID=ar.prior_faculty_ID
		     WHERE ar.CRN=cs.CRN AND ar.semester_ID=cs.semester_ID
		       AND ar.course_ID COLLATE utf8mb4_unicode_ci=cs.course_ID AND TRIM(ar.reason)<>''
		       AND ar.prior_faculty_ID=?
		   ))
		   AND (cs.is_Cancelled = 0
		     OR EXISTS (SELECT 1 FROM Attendance a WHERE a.CRN = cs.CRN)
		     OR EXISTS (SELECT 1 FROM Archived_Demo_Attendance a WHERE a.CRN=cs.CRN AND a.semester_ID=cs.semester_ID))
		 ORDER BY c.course_ID, cs.section_No, cs.CRN",
		[$facultyId, $semesterId, $facultyId, $facultyId]
	);
}

function faculty_attendance_section(PDO $pdo, int $facultyId, int $semesterId, int $crn): ?array
{
    if ($semesterId <= 0 || $crn <= 0) {
        return null;
    }

    return one(
        $pdo,
        "SELECT cs.CRN, cs.course_ID, c.course_Name, c.course_Credits,
                cs.semester_ID, cs.time_Slot_ID, cs.time_Slot_ID_2, cs.section_No, cs.faculty_ID,
			    s.semester_Name, s.semester_Start, s.semester_End,
                (SELECT COUNT(DISTINCT e.student_ID) FROM Enrollment e
                 WHERE e.CRN=cs.CRN AND e.semester_ID=cs.semester_ID) actual_enrollment,
                LEAST(10,COALESCE(l.avail_Seats,lab.no_Of_Workstations,0)) maximum_capacity
         FROM Course_Section cs
         JOIN Course c ON c.course_ID = cs.course_ID
         JOIN Semester s ON s.semester_ID = cs.semester_ID
         LEFT JOIN Lecture l ON l.lecture_ID=cs.lecture_ID
         LEFT JOIN Lab lab ON lab.lab_ID=cs.lab_ID
         WHERE cs.CRN = ?
           AND cs.faculty_ID = ?
           AND cs.semester_ID = ?
           AND cs.is_Cancelled = 0",
        [$crn, $facultyId, $semesterId]
    ) ?: null;
}

function faculty_attendance_submission(PDO $pdo, int $crn, int $semesterId, string $date): ?array
{
	return one($pdo,
		"SELECT submitted_By_Faculty_ID, submitted_At
		 FROM Attendance_Submission
		 WHERE CRN = ? AND semester_ID = ? AND attendance_Date = ?",
		[$crn, $semesterId, $date]
	) ?: null;
}

function faculty_attendance_roster(PDO $pdo, array $section, string $date): array
{
    return all_rows(
        $pdo,
        "SELECT e.student_ID, u.first_Name, u.last_Name,
                a.Present_Absent
         FROM Enrollment e
         JOIN Course_Section cs
           ON cs.CRN = e.CRN AND cs.semester_ID = e.semester_ID
         JOIN User u ON u.user_ID = e.student_ID
         LEFT JOIN Attendance a
           ON a.student_ID = e.student_ID
          AND a.CRN = e.CRN
          AND a.attendance_Date = ?
          AND a.attendance_Date <= ?
         WHERE e.CRN = ?
           AND e.semester_ID = ?
           AND cs.faculty_ID = ?
           AND cs.is_Cancelled = 0
         ORDER BY u.last_Name, u.first_Name, e.student_ID",
        [
            $date,
            (new DateTimeImmutable('today', new DateTimeZone('America/New_York')))->format('Y-m-d'),
            (int) $section['CRN'],
            (int) $section['semester_ID'],
            (int) $section['faculty_ID'],
        ]
    );
}

function faculty_attendance_date_is_today(string $date): bool
{
    return $date === (new DateTimeImmutable('today', new DateTimeZone('America/New_York')))->format('Y-m-d');
}

function faculty_attendance_date_is_valid(string $date): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }

	$parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('America/New_York'));
    return $parsed !== false && $parsed->format('Y-m-d') === $date;
}

/** Build every regular or approved make-up meeting date from the live calendar. */
function faculty_attendance_session_list(PDO $pdo, array $section, ?DateTimeImmutable $now = null): array
{
	if (empty($section['semester_Start']) || empty($section['last_instructional_day'])
		|| (int) ($section['attendance_calendar_confirmed'] ?? 0) !== 1) return [];
	$zone = new DateTimeZone('America/New_York');
	$now = ($now ?? new DateTimeImmutable('now', $zone))->setTimezone($zone);
	$start = new DateTimeImmutable((string) $section['semester_Start'], $zone);
	$last = new DateTimeImmutable((string) $section['last_instructional_day'], $zone);
	$semesterEnd = new DateTimeImmutable((string) ($section['semester_End'] ?? $section['last_instructional_day']), $zone);
	if ($semesterEnd < $start) return [];
	$regularEnd = $semesterEnd < $last ? $semesterEnd : $last;

	$slotIds = array_values(array_unique(array_filter([
		(int) ($section['time_Slot_ID'] ?? 0), (int) ($section['time_Slot_ID_2'] ?? 0)
	], static fn(int $id): bool => $id > 0)));
	$weekdaySlots = [];
	if ($slotIds !== []) {
		$marks = implode(',', array_fill(0, count($slotIds), '?'));
		foreach (all_rows($pdo,
			"SELECT d.day_Of_Week weekday, MIN(p.start_Time) starts, MAX(p.end_Time) ends
			 FROM Time_Slot_Day tsd JOIN Day d ON d.day_ID=tsd.day_ID
			 JOIN Time_Slot_Period tsp ON tsp.time_Slot_ID=tsd.time_Slot_ID
			 JOIN Period p ON p.period_ID=tsp.period_ID
			 WHERE tsd.time_Slot_ID IN ($marks) GROUP BY d.day_Of_Week", $slotIds) as $row) {
			$weekdaySlots[(string) $row['weekday']] = [(string) $row['starts'], (string) $row['ends']];
		}
	}
	$closures = all_rows($pdo,
		' SELECT period_Start, period_End, allows_makeup FROM Semester_No_Class_Period WHERE semester_ID=? AND period_End>=? AND period_Start<=?',
		[(int) $section['semester_ID'], $start->format('Y-m-d'), $semesterEnd->format('Y-m-d')]);
	$makeups = all_rows($pdo,
		' SELECT session_Date, start_Time, end_Time, reason FROM Course_Section_Makeup_Session WHERE CRN=? AND session_Date BETWEEN ? AND ?',
		[(int) $section['CRN'], $start->format('Y-m-d'), $semesterEnd->format('Y-m-d')]);
	$makeupByDate = [];
	foreach ($makeups as $row) $makeupByDate[(string) $row['session_Date']] = $row;
	$cancelledAt = trim((string) ($section['cancelled_at'] ?? ''));
	$sessions = [];
	foreach (new DatePeriod($start, new DateInterval('P1D'), $semesterEnd->modify('+1 day')) as $day) {
		$date = $day->format('Y-m-d');
		$closure = null;
		foreach ($closures as $candidate) {
			if ($date >= (string) $candidate['period_Start'] && $date <= (string) $candidate['period_End']) { $closure = $candidate; break; }
		}
		$isMakeup = isset($makeupByDate[$date]);
		if ($closure !== null && ((int) $closure['allows_makeup'] !== 1 || !$isMakeup)) continue;
		if (!$isMakeup && $day > $regularEnd) continue;
		if ($closure === null && $isMakeup) {
			// An explicit make-up meeting is a real session even when it is not a usual weekday.
		} elseif (!isset($weekdaySlots[$day->format('l')])) {
			continue;
		}
		$meeting = $isMakeup ? $makeupByDate[$date] : null;
		$times = $meeting
			? [(string) $meeting['start_Time'], (string) $meeting['end_Time']]
			: $weekdaySlots[$day->format('l')];
		$sessionStart = new DateTimeImmutable($date . ' ' . $times[0], $zone);
		$sessionEnd = new DateTimeImmutable($date . ' ' . $times[1], $zone);
		if ($sessionEnd <= $sessionStart) continue;
		if ($cancelledAt !== '' && $sessionStart > new DateTimeImmutable($cancelledAt, $zone)) continue;
		$sessions[] = [
			'attendance_Date' => $date, 'start' => $sessionStart, 'end' => $sessionEnd,
			'is_completed' => $now >= $sessionEnd, 'is_makeup' => $isMakeup,
			'reason' => $meeting ? (string) $meeting['reason'] : null,
		];
	}
	return $sessions;
}

/** Roster from current enrollments, cancellation snapshots, and saved history. */
function faculty_attendance_history_roster(PDO $pdo, array $section, string $date, bool $demoAttendance = false): array
{
	if ($demoAttendance) {
		return all_rows($pdo,
			"SELECT h.student_ID, u.first_Name, u.middle_Name, u.last_Name,
			        a.Present_Absent
			 FROM Student_History h
			 JOIN User u ON u.user_ID=h.student_ID AND u.user_Type='Student'
			 LEFT JOIN Archived_Demo_Attendance a ON a.student_ID=h.student_ID
			  AND a.CRN=h.CRN AND a.semester_ID=h.semester_ID
			  AND a.attendance_Date=?
			 WHERE h.CRN=? AND h.semester_ID=? AND h.course_ID=?
			 ORDER BY u.last_Name,u.first_Name,h.student_ID",
			[$date,(int)$section['CRN'],(int)$section['semester_ID'],(string)$section['course_ID']]
		);
	}
	// Use the students actually marked on this date. Current enrollments can
	// differ after adds or drops, and older saved marks may lack a submission row.
	$savedRows = all_rows($pdo,
		"SELECT a.student_ID, u.first_Name, u.middle_Name, u.last_Name, a.Present_Absent
		 FROM Attendance a JOIN User u ON u.user_ID=a.student_ID AND u.user_Type='Student'
		 WHERE a.CRN=? AND a.attendance_Date=?
		 ORDER BY u.last_Name,u.first_Name,a.student_ID",
		[(int)$section['CRN'], $date]);
	if ($savedRows !== [] || faculty_attendance_submission($pdo, (int)$section['CRN'], (int)$section['semester_ID'], $date)) {
		return $savedRows;
	}
	if (empty($section['is_Cancelled']) && in_array($section['semester_Name'], ['Fall 2026', 'Spring 2027'], true)) {
		return faculty_attendance_roster($pdo, $section, $date);
	}
	return all_rows($pdo,
		"SELECT r.student_ID, u.first_Name, u.middle_Name, u.last_Name, a.Present_Absent
		 FROM (
		   SELECT e.student_ID FROM Enrollment e WHERE e.CRN=? AND e.semester_ID=?
		   UNION SELECT x.student_ID FROM Cancelled_Enrollment_Archive x WHERE x.CRN=? AND x.semester_ID=?
		   UNION SELECT h.student_ID FROM Student_History h WHERE h.CRN=? AND h.semester_ID=?
		   UNION SELECT a2.student_ID FROM Attendance a2 WHERE a2.CRN=?
		 ) r JOIN User u ON u.user_ID=r.student_ID AND u.user_Type='Student'
		 LEFT JOIN Attendance a ON a.student_ID=r.student_ID AND a.CRN=? AND a.attendance_Date=?
		 ORDER BY u.last_Name,u.first_Name,r.student_ID",
		[(int) $section['CRN'], (int) $section['semester_ID'], (int) $section['CRN'], (int) $section['semester_ID'], (int) $section['CRN'], (int) $section['semester_ID'], (int) $section['CRN'], (int) $section['CRN'], $date]);
}
