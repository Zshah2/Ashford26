<?php

declare(strict_types=1);

// Attendance and grade submission windows.

// Utility for checking whether the current New York time falls inside one of a
// section's scheduled meeting periods.
function section_is_meeting_now(PDO $pdo, int $crn): bool
{
	if (!function_exists('ashford_attendance_window')) {
		require_once dirname(__DIR__, 2) . '/faculty/attendance-window.php';
	}
	[$allowed] = ashford_attendance_window($pdo, $crn);
	return $allowed;
}

// Exact scheduled session window in the application timezone.
function attendance_window_status(PDO $pdo, int $crn): array
{
	if (!function_exists('ashford_attendance_window')) {
		require_once dirname(__DIR__, 2) . '/faculty/attendance-window.php';
	}
	return ashford_attendance_window($pdo, $crn);
}

/*
 * Is attendance allowed for a specific date on this section?
 *
 * Rules:
 *   - The section must not be cancelled.
 *   - The date must fall within the semester start and end dates.
 *   - The date must be one of the section's meeting days.
 *   - The date must not be in the future.
 *
 * @return array{ok: bool, message: string}
 */
function attendance_date_allowed(
	PDO $pdo,
	int $crn,
	string $date,
	?DateTimeImmutable $now = null
): array {

	if (section_is_cancelled($pdo, $crn)) {
		return [false, 'This section has been cancelled.'];
	}

	$section = one(
		$pdo,
		'SELECT semester_ID, time_Slot_ID, time_Slot_ID_2 FROM Course_Section WHERE CRN = ?',
		[$crn]
	);

	if (!$section) {
		return [false, 'Section not found.'];
	}

	$semester = one(
		$pdo,
		'SELECT s.semester_Start, s.semester_End, s.last_instructional_day, s.attendance_calendar_confirmed,
		        (SELECT COUNT(*) FROM Semester_No_Class_Period n WHERE n.semester_ID=s.semester_ID AND ? BETWEEN n.period_Start AND n.period_End) closure_count,
		        (SELECT COALESCE(MAX(n.allows_makeup),0) FROM Semester_No_Class_Period n WHERE n.semester_ID=s.semester_ID AND ? BETWEEN n.period_Start AND n.period_End) closure_allows_makeup
		 FROM Semester s WHERE s.semester_ID = ?',
		[$date, $date, (int) $section['semester_ID']]
	);

	if (!$semester || $semester['semester_Start'] === null) {
		return [false, 'Semester start date not configured.'];
	}

	$timezone = new DateTimeZone('America/New_York');
	$requested = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $timezone);
	if (!$requested || $requested->format('Y-m-d') !== $date) {
		return [false, 'Invalid attendance date.'];
	}
	if (empty($semester['semester_End']) || empty($semester['last_instructional_day']) || (int) ($semester['attendance_calendar_confirmed'] ?? 0) !== 1) {
		return [false, 'Attendance is unavailable because this semester calendar has not been verified.'];
	}
	$semesterStart = new DateTimeImmutable((string) $semester['semester_Start'], $timezone);
	$semesterEnd = new DateTimeImmutable((string) $semester['semester_End'], $timezone);
	$now ??= new DateTimeImmutable('now', $timezone);
	$now = $now->setTimezone($timezone);
	$today = $now->setTime(0, 0);

	if ($requested < $semesterStart) {
		return [false, 'Date is before the semester start.'];
	}
	if ($requested > $semesterEnd) {
		return [false, 'Date is after the semester end.'];
	}

	if ($requested > $today) {
		return [false, 'Cannot record attendance for a future date.'];
	}
	$makeup = one($pdo,
		'SELECT start_Time, end_Time FROM Course_Section_Makeup_Session WHERE CRN=? AND session_Date=?',
		[$crn, $date]
	);
	if ((int) ($semester['closure_count'] ?? 0) > 0
		&& ((int) ($semester['closure_allows_makeup'] ?? 0) !== 1 || !$makeup)) {
		return [false, 'No class is scheduled during this academic break or holiday.'];
	}
	if ($requested->format('Y-m-d') > (string) $semester['last_instructional_day'] && !$makeup) {
		return [false, 'Regular class attendance has ended for this semester.'];
	}
	if ($makeup) return [true, 'Approved make-up session.'];

	// The date must be one of the section's meeting days
	$dayOfWeek = $requested->format('l'); // e.g. "Monday"

	$slotIDs = array_values(array_filter([(int) $section['time_Slot_ID'], (int) ($section['time_Slot_ID_2'] ?? 0)]));
	$slotMarks = implode(',', array_fill(0, count($slotIDs), '?'));
	$meetingDay = one(
		$pdo,
		"SELECT 1
		FROM Time_Slot_Day tsd
		JOIN Day d ON d.day_ID = tsd.day_ID
		WHERE tsd.time_Slot_ID IN ({$slotMarks})
		  AND d.day_Of_Week = ?
		LIMIT 1",
		array_merge($slotIDs, [$dayOfWeek])
	);

	if (!$meetingDay) {
		return [false, 'The section does not meet on ' . $dayOfWeek . 's.'];
	}

	return [true, 'OK'];
}

/** Whether a date matches one of a section's configured weekly meeting days. */
function attendance_date_is_scheduled_meeting(PDO $pdo, int $crn, string $date): bool
{
	if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) return false;
	$requested = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('America/New_York'));
	if (!$requested || $requested->format('Y-m-d') !== $date) return false;
	$section = one($pdo,
		'SELECT cs.time_Slot_ID, cs.time_Slot_ID_2, s.semester_ID, s.semester_Start, s.semester_End,
		        s.last_instructional_day, s.attendance_calendar_confirmed,
		        (SELECT COUNT(*) FROM Semester_No_Class_Period n WHERE n.semester_ID=s.semester_ID AND ? BETWEEN n.period_Start AND n.period_End) closure_count,
		        (SELECT COALESCE(MAX(n.allows_makeup),0) FROM Semester_No_Class_Period n WHERE n.semester_ID=s.semester_ID AND ? BETWEEN n.period_Start AND n.period_End) closure_allows_makeup
		 FROM Course_Section cs JOIN Semester s ON s.semester_ID=cs.semester_ID WHERE cs.CRN=?',
		[$date, $date, $crn]
	);
	if (!$section) return false;
	if ($section['semester_Start'] !== null && $date < (string) $section['semester_Start']) return false;
	if ($section['semester_End'] !== null && $date > (string) $section['semester_End']) return false;
	if (empty($section['last_instructional_day']) || (int) $section['attendance_calendar_confirmed'] !== 1) return false;
	$makeup = one($pdo, 'SELECT 1 FROM Course_Section_Makeup_Session WHERE CRN=? AND session_Date=?', [$crn, $date]);
	if ((int) ($section['closure_count'] ?? 0) > 0
		&& ((int) ($section['closure_allows_makeup'] ?? 0) !== 1 || !$makeup)) return false;
	if ($date > (string) $section['last_instructional_day'] && !$makeup) return false;
	if ($makeup) return true;
	$slots = array_values(array_unique(array_filter([(int) $section['time_Slot_ID'], (int) ($section['time_Slot_ID_2'] ?? 0)])));
	if (!$slots) return false;
	$marks = implode(',', array_fill(0, count($slots), '?'));
	$params = array_merge($slots, [$requested->format('l')]);
	return one($pdo, "SELECT 1 FROM Time_Slot_Day tsd JOIN Day d ON d.day_ID=tsd.day_ID WHERE tsd.time_Slot_ID IN ($marks) AND d.day_Of_Week=? LIMIT 1", $params) !== null;
}

/** A record is historical for today's date only after the scheduled session ends. */
function attendance_date_is_past_session(PDO $pdo, int $crn, string $date, ?DateTimeImmutable $now = null): bool
{
	$zone = new DateTimeZone('America/New_York');
	$now = ($now ?? new DateTimeImmutable('now', $zone))->setTimezone($zone);
	$requested = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $zone);
	if (!$requested || $requested->format('Y-m-d') !== $date || $requested->format('Y-m-d') > $now->format('Y-m-d')) return false;
	if ($date < $now->format('Y-m-d')) return true;
	if (!attendance_date_is_scheduled_meeting($pdo, $crn, $date)) return false;
	$window = attendance_section_session_window($pdo, $crn, $date);
	return $window !== null && $now >= $window['end'];
}

/** Return the New York start and end of a regular or approved make-up session. */
function attendance_section_session_window(PDO $pdo, int $crn, string $date): ?array
{
	$zone = new DateTimeZone('America/New_York');
	$requested = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $zone);
	if (!$requested || $requested->format('Y-m-d') !== $date) return null;
	$makeup = one($pdo, 'SELECT start_Time,end_Time FROM Course_Section_Makeup_Session WHERE CRN=? AND session_Date=?', [$crn, $date]);
	if ($makeup) {
		$start = new DateTimeImmutable($date . ' ' . $makeup['start_Time'], $zone);
		$end = new DateTimeImmutable($date . ' ' . $makeup['end_Time'], $zone);
		return $end > $start ? ['start' => $start, 'end' => $end] : null;
	}
	$section = one($pdo, 'SELECT time_Slot_ID,time_Slot_ID_2 FROM Course_Section WHERE CRN=?', [$crn]);
	if (!$section) return null;
	$slots = array_values(array_unique(array_filter([(int) $section['time_Slot_ID'], (int) ($section['time_Slot_ID_2'] ?? 0)])));
	if (!$slots) return null;
	$marks = implode(',', array_fill(0, count($slots), '?'));
	$params = array_merge($slots, [$requested->format('l')]);
	$times = one($pdo,
		"SELECT MIN(p.start_Time) starts, MAX(p.end_Time) ends FROM Time_Slot_Day tsd
		 JOIN Day d ON d.day_ID=tsd.day_ID JOIN Time_Slot_Period tsp ON tsp.time_Slot_ID=tsd.time_Slot_ID
		 JOIN Period p ON p.period_ID=tsp.period_ID WHERE tsd.time_Slot_ID IN ($marks) AND d.day_Of_Week=?",
		$params
	);
	if (empty($times['starts']) || empty($times['ends'])) return null;
	$start = new DateTimeImmutable($date . ' ' . $times['starts'], $zone);
	$end = new DateTimeImmutable($date . ' ' . $times['ends'], $zone);
	return $end > $start ? ['start' => $start, 'end' => $end] : null;
}

// May a faculty member submit or change a grade for this student in this
// section right now?
//
// Rules:
//   - The semester grade deadline must not have passed, or
//   - an administrator-approved Grade_Exception must exist for the student
//     and section.
//   - Missing semester start/deadline dates fail closed.
function grade_submission_status(
	PDO $pdo,
	int $studentID,
	int $crn,
	?DateTimeImmutable $now = null
): array {

	$section = one(
		$pdo,
		"SELECT cs.semester_ID, s.semester_Start, s.grade_Deadline
		FROM Course_Section cs
		JOIN Semester s ON s.semester_ID = cs.semester_ID
		WHERE cs.CRN = ?",
		[$crn]
	);

	if (!$section) {
		return [false, 'Section not found.'];
	}

	$semesterStart = calendar_parse_date($section['semester_Start'] === null ? null : (string) $section['semester_Start']);
	$deadline = $section['grade_Deadline'] === null ? null : calendar_parse_datetime((string) $section['grade_Deadline']);
	if (!$semesterStart || !$deadline) {
		return [false, 'Grade submission is closed because required semester dates are not configured.'];
	}
	$now ??= new DateTimeImmutable('now', calendar_timezone());
	if ($now < $semesterStart) {
		return [false, 'Grade submission opens after the semester begins.'];
	}

	if ($now > $deadline) {

			// Only an administrator-approved exception reopens submission.
			// A row with no approving user is still pending, so it does not
			// qualify.
			$exception = one(
				$pdo,
				"SELECT 1
				FROM Grade_Exception
				WHERE student_ID = ?
				AND CRN = ?
				AND approved_By_User_ID IS NOT NULL
				LIMIT 1",
				[$studentID, $crn]
			);

		if ($exception) return [true, 'Approved grade exception.'];

		return [false, 'The grade submission deadline for this semester has passed.'];
	}

	return [true, 'Open'];
}
