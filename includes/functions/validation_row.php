<?php

declare(strict_types=1);

// Per-section validation of one enriched schedule row.

/**
 * @param array<string, mixed> $row
 * @return array<int, string> validation messages (empty when valid)
 */
function validate_schedule_row(array $row): array
{
	$errors = [];

	// Missing room assignment
	if ($row['room_Key'] === null) {
		$errors[] = 'No room assigned (lecture room or lab required).';
	}

	// Missing faculty assignment
	if ((int) $row['faculty_ID'] <= 0) {
		$errors[] = 'No faculty assigned.';
	}

	// Faculty must belong to the course's department
	if (
		(int) $row['faculty_ID'] > 0 &&
		!in_array((int) $row['dept_ID'], $row['faculty_Departments'] ?? [], true)
	) {
		$errors[] = 'Faculty member is not in the course department.';
	}

	// Employment type is not a schedule-validity rule. Semester workload is
	// calculated from distinct active CRNs in schedules.php and classified at
	// 12 credits, but planning targets do not block otherwise-valid assignments.

	// Room capacity: available seats must fit the room
	if (
		$row['room_Key'] !== null &&
		(int) ($row['enrolled'] ?? 0) > (int) ($row['room_Capacity'] ?? 0)
	) {
		$errors[] = 'Enrollment exceeds physical room capacity ('
			. (int) ($row['room_Capacity'] ?? 0) . ').';
	}

	if ((int)($row['enrolled'] ?? 0) > 10) $errors[] = 'Enrollment exceeds 10-student section limit.';
	if ((int)($row['enrolled'] ?? 0) < 5) $errors[] = 'Active sections must have at least five enrolled students.';
	$facultyType = (string) ($row['faculty_Type'] ?? '');
	$facultyCap = $facultyType === 'Full-Time' ? 2 : ($facultyType === 'Part-Time' ? 1 : null);
	if ($facultyCap !== null && (int) ($row['faculty_Section_Count'] ?? 0) > $facultyCap) {
		$errors[] = ($facultyType === 'Full-Time' ? 'Full-time' : 'Part-time')
			. " faculty may teach at most {$facultyCap} sections per semester.";
	}

	// Meeting times must exist and be a positive interval
	if (empty($row['start_Time']) || empty($row['end_Time'])) {
		$errors[] = 'No meeting time defined for the assigned time slot.';
	} elseif (time_to_minutes((string) $row['start_Time']) >= time_to_minutes((string) $row['end_Time'])) {
		$errors[] = 'Meeting time ends before it starts.';
	}
	if ((int) ($row['time_Slot_ID_2'] ?? 0) > 0 && count($row['meeting_Intervals'] ?? []) < 2) {
		$errors[] = 'The secondary meeting slot has no configured day or period.';
	}
	foreach ($row['meeting_Intervals'] ?? [] as $interval) {
		if (empty($interval['start_Time']) || empty($interval['end_Time']) || time_to_minutes((string) $interval['start_Time']) >= time_to_minutes((string) $interval['end_Time'])) {
			$errors[] = 'A meeting slot has no valid positive time interval.';
			break;
		}
	}

	return $errors;
}
