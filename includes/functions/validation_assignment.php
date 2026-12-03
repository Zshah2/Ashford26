<?php

declare(strict_types=1);

// Assignment validation for a single section (create or update).
// Employment type never sets a section-count ceiling. The assignment helper
// calculates projected term credits and blocks overlapping meeting times.

// Validate the room choice: exactly one room, it exists, seats fit.
function validate_room_choice(PDO $pdo, array $proposed, array &$errors): ?int
{
	$lectureID = $proposed['lecture_ID'] !== null ? (int) $proposed['lecture_ID'] : null;
	$labID = $proposed['lab_ID'] !== null ? (int) $proposed['lab_ID'] : null;

	if ($lectureID === null && $labID === null) {
		$errors[] = 'A lecture room or laboratory must be assigned.';
		return null;
	}

	if ($lectureID !== null && $labID !== null) {
		$errors[] = 'Assign either a lecture room or a laboratory, not both.';
		return null;
	}

	$capacity = 0;

	if ($lectureID !== null) {

		$room = one(
			$pdo,
			'SELECT avail_Seats FROM Lecture WHERE lecture_ID = ?',
			[$lectureID]
		);

		if (!$room) {
			$errors[] = 'The selected lecture room was not found.';
		} else {
			$capacity = (int) $room['avail_Seats'];
		}

	} else {

		$room = one(
			$pdo,
			'SELECT no_Of_Workstations FROM Lab WHERE lab_ID = ?',
			[$labID]
		);

		if (!$room) {
			$errors[] = 'The selected laboratory was not found.';
		} else {
			$capacity = (int) $room['no_Of_Workstations'];
		}
	}

	if ($capacity > 0 && (int) $proposed['seats'] > $capacity) {
		$errors[] = "Seats exceed room capacity ({$capacity}).";
	}

	if ((int) $proposed['seats'] > 10) {
        $errors[] = 'Section total seats exceed 10 students.';
    }

    if ($lectureID !== null && $capacity > 10) {
        $errors[] = 'Lecture room capacity exceeds 10 seats.';
    }

    if ((int) $proposed['seats'] < 0) {
        $errors[] = 'Available seats cannot be negative.';
    }

    return $capacity;
}

// The CRN of another section booking the same room at an overlapping time.
function room_conflict_crn(
	PDO $pdo,
	int $timeSlotID,
	int $semesterID,
	int $roomID,
	string $roomColumn,
	?int $ignoreCRN = null,
	?int $timeSlotID2 = null
): ?int {

	$sql = "SELECT cs.CRN, cs.time_Slot_ID, cs.time_Slot_ID_2
		FROM Course_Section cs
		WHERE cs.semester_ID = :semester
			AND cs.is_Cancelled = 0
			AND cs.{$roomColumn} = :room
			AND (:ignore IS NULL OR cs.CRN <> :ignore2)
		ORDER BY cs.CRN";

	$stmt = $pdo->prepare($sql);

	$stmt->execute([
		'semester' => $semesterID,
		'room' => $roomID,
		'ignore' => $ignoreCRN,
		'ignore2' => $ignoreCRN,
	]);
	$proposedSlots = [$timeSlotID, $timeSlotID2];
	while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
		if (schedule_meeting_slots_overlap($pdo, $proposedSlots, [
			(int) $row['time_Slot_ID'],
			(int) ($row['time_Slot_ID_2'] ?? 0),
		])) return (int) $row['CRN'];
	}
	return null;
}

// The time slot must exist and define a valid meeting interval.
function validate_time_slot(PDO $pdo, int $timeSlotID, array &$errors): void
{
	$slot = one(
		$pdo,
		"SELECT MIN(p.start_Time) AS start_Time, MAX(p.end_Time) AS end_Time
		FROM Time_Slot_Period tsp
		JOIN Period p ON p.period_ID = tsp.period_ID
		WHERE tsp.time_Slot_ID = ?",
		[$timeSlotID]
	);

	if (!$slot || $slot['start_Time'] === null) {
		$errors[] = 'The selected time slot has no defined meeting period.';
		return;
	}

	if (time_to_minutes((string) $slot['start_Time']) >= time_to_minutes((string) $slot['end_Time'])) {
		$errors[] = 'The time slot ends before it starts.';
	}
}

/**
 * Enforce the Fall 2026-and-later Friday/Saturday scheduling policy.
 * Unchanged legacy assignments are grandfathered so unrelated edits do not
 * require an unapproved migration.
 *
 * @return array<int, string>
 */
function validate_friday_saturday_schedule_rule(
	PDO $pdo,
	string $courseID,
	int $timeSlotID,
	int $semesterID,
	?int $ignoreCRN = null,
	?int $timeSlotID2 = null
): array {
	$semester = one(
		$pdo,
		'SELECT semester_Name FROM Semester WHERE semester_ID = ?',
		[$semesterID]
	);
	if (!$semester || preg_match('/^(Spring|Summer|Fall|Winter)\s+(\d{4})$/i', (string) $semester['semester_Name'], $matches) !== 1) {
		return [];
	}

	$seasonOrder = ['spring' => 1, 'summer' => 2, 'fall' => 3, 'winter' => 4];
	$termKey = ((int) $matches[2] * 10) + $seasonOrder[strtolower($matches[1])];
	if ($termKey < (2026 * 10 + 3)) {
		return [];
	}

	$days = all_rows(
		$pdo,
		'SELECT d.day_Of_Week
		 FROM Time_Slot_Day tsd
		 JOIN Day d ON d.day_ID = tsd.day_ID
		 WHERE tsd.time_Slot_ID = ?',
		[$timeSlotID]
	);
	$dayNames = array_column($days, 'day_Of_Week');
	if (!$dayNames) {
		return [];
	}
	$secondDays = ($timeSlotID2 ?? 0) > 0
		? array_column(all_rows($pdo, 'SELECT d.day_Of_Week FROM Time_Slot_Day tsd JOIN Day d ON d.day_ID=tsd.day_ID WHERE tsd.time_Slot_ID=?', [(int) $timeSlotID2]), 'day_Of_Week')
		: [];

	// Do not block unrelated edits to an existing legacy assignment.
	if ($ignoreCRN !== null) {
		$current = one(
			$pdo,
			'SELECT course_ID, time_Slot_ID, time_Slot_ID_2, semester_ID FROM Course_Section WHERE CRN = ?',
			[$ignoreCRN]
		);
		if (
			$current
			&& (int) $current['semester_ID'] === $semesterID
			&& (string) $current['course_ID'] === $courseID
			&& (int) $current['time_Slot_ID'] === $timeSlotID
			&& (int) ($current['time_Slot_ID_2'] ?? 0) === (int) ($timeSlotID2 ?? 0)
		) {
			return [];
		}
	}

	$errors = [];
	if (in_array('Saturday', $dayNames, true)) {
		$errors[] = 'Saturday sections are not allowed from Fall 2026 onward.';
	}
	if (in_array('Saturday', $secondDays, true)) {
		$errors[] = 'Saturday sections are not allowed from Fall 2026 onward.';
	}
	if (!in_array('Friday', $dayNames, true)) {
		if (($timeSlotID2 ?? 0) > 0) $errors[] = 'A second meeting slot is only allowed for Friday sections.';
		return $errors;
	}
	if (count($secondDays) !== 1 || $secondDays[0] !== 'Friday') {
		$errors[] = 'Friday sections require a second Friday time slot.';
		return $errors;
	}
	if (!in_array([$timeSlotID, (int) $timeSlotID2], [[17, 18], [19, 20], [21, 22], [23, 24]], true)) {
		$errors[] = 'Friday sessions must be consecutive pairs: periods 1+2, 3+4, 5+6, or 7+8.';
		return $errors;
	}

	$course = one(
		$pdo,
		'SELECT course_Credits FROM Course WHERE course_ID = ?',
		[$courseID]
	);
	if (!$course || (int) $course['course_Credits'] !== 4) {
		return $errors;
	}

	$meetingMinutes = static function (int $slotID) use ($pdo): int {
		$periods = all_rows($pdo, 'SELECT p.start_Time,p.end_Time FROM Time_Slot_Period tsp JOIN Period p ON p.period_ID=tsp.period_ID WHERE tsp.time_Slot_ID=?', [$slotID]);
		return array_sum(array_map(static fn(array $period): int => time_to_minutes((string) $period['end_Time']) - time_to_minutes((string) $period['start_Time']), $periods));
	};
	$firstMinutes = $meetingMinutes($timeSlotID);
	$secondMinutes = $meetingMinutes((int) $timeSlotID2);
	if ($firstMinutes !== 100 || $secondMinutes !== 100) {
		$errors[] = 'Consecutive Friday sessions must each contain 100 meeting minutes.';
	}
	if ((int) $course['course_Credits'] === 4 && $firstMinutes + $secondMinutes !== 200) {
		$errors[] = 'Four-credit Friday sections require exactly 200 meeting minutes from Fall 2026 onward.';
	}

	return $errors;
}

/**
 * Validate a proposed section assignment before create or update.
 * Reuses the same rules as the schedule validator plus DB lookups.
 *
 * @param array{faculty_ID: int, time_Slot_ID: int, lecture_ID: ?int,
 *              lab_ID: ?int, seats: int, course_ID: string, semester_ID: int} $proposed
 * @return array{ok: bool, errors: array<int, string>}
 */
function validate_section_assignment(
	PDO $pdo,
	array $proposed,
	?int $ignoreCRN = null
): array {

	$errors = [];

	$course = one(
		$pdo,
		'SELECT course_ID, dept_ID FROM Course WHERE course_ID = ?',
		[$proposed['course_ID']]
	);

	if (!$course) {
		return [false, ['Course not found.']];
	}

	// Faculty must exist and may only teach in its own departments
	$faculty = one(
		$pdo,
		'SELECT faculty_ID, faculty_Type FROM Faculty WHERE faculty_ID = ?',
		[$proposed['faculty_ID']]
	);

	if (!$faculty) {

		$errors[] = 'Faculty record not found.';

	} else {

		$membership = one(
			$pdo,
			'SELECT 1 FROM Faculty_Department WHERE faculty_ID = ? AND dept_ID = ?',
			[$proposed['faculty_ID'], (int) $course['dept_ID']]
		);

		if (!$membership) {
			$errors[] = 'Faculty may only be assigned to sections in their departments.';
		}

		// Faculty workload and overlap rules
		[$canTeach, $teachMessage] = faculty_can_teach_section(
			$pdo,
			$proposed['faculty_ID'],
			$proposed['time_Slot_ID'],
			$ignoreCRN,
			(int) $proposed['semester_ID'],
			(string) $proposed['course_ID'],
			(int) ($proposed['time_Slot_ID_2'] ?? 0)
		);

		if (!$canTeach) {
			$errors[] = $teachMessage;
		}
	}

	// Room: existence, one-of rule, capacity
	validate_room_choice($pdo, $proposed, $errors);

	// Time slot interval
	validate_time_slot($pdo, (int) $proposed['time_Slot_ID'], $errors);
	$errors = array_merge(
		$errors,
		validate_friday_saturday_schedule_rule(
			$pdo,
			(string) $proposed['course_ID'],
			(int) $proposed['time_Slot_ID'],
			(int) $proposed['semester_ID'],
				$ignoreCRN,
				(int) ($proposed['time_Slot_ID_2'] ?? 0)
		)
	);

	// Room conflicts against other sections in the same semester
	$lectureID = $proposed['lecture_ID'] !== null ? (int) $proposed['lecture_ID'] : null;
	$labID = $proposed['lab_ID'] !== null ? (int) $proposed['lab_ID'] : null;

	if ($lectureID !== null || $labID !== null) {

		$roomColumn = $lectureID !== null ? 'lecture_ID' : 'lab_ID';
		$roomID = $lectureID ?? $labID;

		$conflictCRN = room_conflict_crn(
			$pdo,
			(int) $proposed['time_Slot_ID'],
			(int) $proposed['semester_ID'],
			(int) $roomID,
			$roomColumn,
			$ignoreCRN,
			(int) ($proposed['time_Slot_ID_2'] ?? 0)
		);

		if ($conflictCRN !== null) {
			$errors[] = 'Room conflict with CRN ' . $conflictCRN . '.';
		}
	}


    // Check lecture capacity against the professor's 10-seat limit.
    if (($proposed['lecture_ID'] ?? null) !== null) {
        $lecture = one(
            $pdo,
            'SELECT avail_Seats FROM Lecture WHERE lecture_ID = ?',
            [(int) $proposed['lecture_ID']]
        );

        if ($lecture && (int) $lecture['avail_Seats'] > 10) {
            $errors[] = 'Lecture room capacity exceeds 10 seats.';
        }
    }

    // Check meeting duration for four-credit, twice-weekly courses.
    $credits = one(
        $pdo,
        'SELECT course_Credits FROM Course WHERE course_ID = ?',
		[(string) $proposed['course_ID']]
    );

    if ($credits && (int) $credits['course_Credits'] === 4) {
        $days = all_rows(
            $pdo,
            'SELECT day_ID FROM Time_Slot_Day WHERE time_Slot_ID = ?',
            [(int) $proposed['time_Slot_ID']]
        );

        if (count($days) === 2) {
            $period = one(
                $pdo,
                'SELECT MIN(p.start_Time) AS start_Time,
                        MAX(p.end_Time) AS end_Time
                 FROM Time_Slot_Period tsp
                 JOIN Period p ON p.period_ID = tsp.period_ID
                 WHERE tsp.time_Slot_ID = ?',
                [(int) $proposed['time_Slot_ID']]
            );

            if (
                $period
                && $period['start_Time'] !== null
                && $period['end_Time'] !== null
                && time_to_minutes((string) $period['end_Time'])
                   - time_to_minutes((string) $period['start_Time']) < 100
            ) {
                $errors[] = 'Four-credit twice-weekly courses require at least 100 minutes per meeting.';
            }
        }
    }


	return [count($errors) === 0, $errors];
}
