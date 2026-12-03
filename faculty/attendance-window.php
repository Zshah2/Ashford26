<?php
declare(strict_types=1);

/**
 * Attendance calendar and session window rules. All application time decisions
 * use America/New_York so behavior is stable across local and AWS host zones.
 */
function ashford_attendance_now(?DateTimeImmutable $now = null): DateTimeImmutable
{
	$zone = new DateTimeZone('America/New_York');
	return ($now ?? new DateTimeImmutable('now', $zone))->setTimezone($zone);
}

/** @return array{0:bool,1:string,2?:array{start_utc:string,end_utc:string}} */
function ashford_attendance_window(PDO $pdo, int $crn, ?DateTimeImmutable $now = null): array
{
	$now = ashford_attendance_now($now);
	[$validDate, $dateMessage] = attendance_date_allowed($pdo, $crn, $now->format('Y-m-d'), $now);
	if (!$validDate) return [false, $dateMessage, null];

	$section = one($pdo,
		"SELECT cs.time_Slot_ID, cs.time_Slot_ID_2
		 FROM Course_Section cs WHERE cs.CRN = ? AND cs.is_Cancelled = 0",
		[$crn]
	);
	if (!$section) return [false, 'This active course section was not found.', null];
	$window = attendance_section_session_window($pdo, $crn, $now->format('Y-m-d'));
	if ($window === null) {
		return [false, 'This section does not meet today.', null];
	}
	$start = $window['start']->setTimezone($now->getTimezone());
	$end = $window['end']->setTimezone($now->getTimezone());
	if ($end <= $start) return [false, 'The configured class time is invalid.', null];
	$utc = new DateTimeZone('UTC');
	$session = [
		'start_utc' => $start->setTimezone($utc)->format('Y-m-d\\TH:i:s\\Z'),
		'end_utc' => $end->setTimezone($utc)->format('Y-m-d\\TH:i:s\\Z'),
	];
	if ($now < $start) return [false, 'Attendance opens at ' . $start->format('g:i A T') . '.', $session];
	if ($now >= $end) return [false, 'Attendance closed at ' . $end->format('g:i A T') . '.', $session];
	return [true, 'Attendance is open until ' . $end->format('g:i A T') . '. Saved attendance remains editable during class.', $session];
}
