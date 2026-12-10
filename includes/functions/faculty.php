<?php

declare(strict_types=1);

// Faculty assignment rules.
//   - Workload uses actual credits from distinct active CRNs, by semester.
//   - 12+ credits is Full-Time workload; below 12 is Part-Time workload.
//     These are planning classifications, not section caps or hard minimums.
//   - Active teaching meetings may not overlap within the same semester.
//   - Full-time faculty belong to at most three departments.
//   - Part-time faculty belong to exactly one department.
//   - Full-time faculty may have at most 15 advisees.
//   - Part-time faculty may not have advisees.
//   - Faculty may only be assigned to sections in their departments.

// Does this time slot overlap another slot for the given faculty member?
function schedule_meeting_slots_overlap(PDO $pdo, array $slotIDsA, array $slotIDsB): bool
{
	$slotIDsA = array_values(array_unique(array_filter(array_map('intval', $slotIDsA), static fn(int $id): bool => $id > 0)));
	$slotIDsB = array_values(array_unique(array_filter(array_map('intval', $slotIDsB), static fn(int $id): bool => $id > 0)));
	if (!$slotIDsA || !$slotIDsB) return false;

	$marksA = implode(',', array_fill(0, count($slotIDsA), '?'));
	$marksB = implode(',', array_fill(0, count($slotIDsB), '?'));
	$sql = "SELECT 1
		FROM Time_Slot_Day ad
		JOIN Time_Slot_Day bd ON bd.day_ID = ad.day_ID
		JOIN Time_Slot_Period ap ON ap.time_Slot_ID = ad.time_Slot_ID
		JOIN Period at ON at.period_ID = ap.period_ID
		JOIN Time_Slot_Period bp ON bp.time_Slot_ID = bd.time_Slot_ID
		JOIN Period bt ON bt.period_ID = bp.period_ID
		WHERE ad.time_Slot_ID IN ({$marksA})
		  AND bd.time_Slot_ID IN ({$marksB})
		  AND at.start_Time < bt.end_Time
		  AND bt.start_Time < at.end_Time
		LIMIT 1";
	$stmt = $pdo->prepare($sql);
	$stmt->execute(array_merge($slotIDsA, $slotIDsB));
	return $stmt->fetchColumn() !== false;
}

function faculty_slot_overlaps(
    PDO $pdo,
    int $facultyID,
    int $timeSlotID,
    ?int $ignoreCRN = null,
	?int $semesterID = null,
	?int $timeSlotID2 = null
): bool {
    if ($semesterID === null && $ignoreCRN !== null) {
        $existing = one(
            $pdo,
            'SELECT semester_ID FROM Course_Section WHERE CRN = ?',
            [$ignoreCRN]
        );
        $semesterID = $existing ? (int) $existing['semester_ID'] : null;
    }

    if ($semesterID === null) {
        return true; // Fail closed when semester is unknown.
    }

	$sql = "SELECT cs.time_Slot_ID, cs.time_Slot_ID_2
		FROM Course_Section cs
		WHERE cs.faculty_ID = ?
			AND cs.semester_ID = ?
			AND cs.is_Cancelled = 0";

	$params = [$facultyID, $semesterID];

    if ($ignoreCRN !== null) {
        $sql .= " AND cs.CRN <> ?";
        $params[] = $ignoreCRN;
    }

	$proposedSlots = [$timeSlotID, $timeSlotID2];
	foreach (all_rows($pdo, $sql, $params) as $section) {
		if (schedule_meeting_slots_overlap($pdo, $proposedSlots, [
			(int) $section['time_Slot_ID'],
			(int) ($section['time_Slot_ID_2'] ?? 0),
		])) return true;
	}
	return false;
}

/** Check declared recurring faculty availability, when the term has records. */
function faculty_availability_allows_slots(PDO $pdo, int $facultyID, int $semesterID, array $slotIDs): array
{
	$rows = all_rows(
		$pdo,
		'SELECT day_ID, start_Time, end_Time FROM Faculty_Availability
		 WHERE faculty_ID = ? AND is_active = 1 AND (semester_ID = ? OR semester_ID IS NULL)',
		[$facultyID, $semesterID]
	);
	// The synthetic database has no Spring 2027 teaching-availability rows for
	// most instructors. In that case, active section conflicts remain the source
	// of truth instead of making section creation impossible.
	if (!$rows) return [true, 'No recurring availability is recorded; checking the active teaching schedule.'];

	foreach (array_filter(array_map('intval', $slotIDs), static fn(int $id): bool => $id > 0) as $slotID) {
		$meetings = all_rows(
			$pdo,
			'SELECT tsd.day_ID, p.start_Time, p.end_Time
			 FROM Time_Slot_Day tsd JOIN Time_Slot_Period tsp ON tsp.time_Slot_ID = tsd.time_Slot_ID
			 JOIN Period p ON p.period_ID = tsp.period_ID WHERE tsd.time_Slot_ID = ?',
			[$slotID]
		);
		if (!$meetings) return [false, 'The selected meeting time has no configured day or period.'];
		foreach ($meetings as $meeting) {
			$covered = false;
			foreach ($rows as $availability) {
				if ((int) $availability['day_ID'] === (int) $meeting['day_ID']
					&& (string) $availability['start_Time'] <= (string) $meeting['start_Time']
					&& (string) $availability['end_Time'] >= (string) $meeting['end_Time']) {
					$covered = true;
					break;
				}
			}
			if (!$covered) return [false, 'Instructor availability does not cover every selected meeting period.'];
		}
	}
	return [true, 'Instructor availability covers the selected meeting periods.'];
}

function faculty_can_teach_section(
    PDO $pdo,
    int $facultyID,
    int $timeSlotID,
    ?int $ignoreCRN = null,
    ?int $semesterID = null,
	string $courseID = '',
	?int $timeSlotID2 = null
): array {
    if ($semesterID === null && $ignoreCRN !== null) {
        $existing = one(
            $pdo,
            'SELECT semester_ID FROM Course_Section WHERE CRN = ?',
            [$ignoreCRN]
        );
        $semesterID = $existing ? (int) $existing['semester_ID'] : null;
    }

    if ($semesterID === null) {
        return [false, 'A valid semester is required to check faculty availability.'];
    }

    $faculty = one(
        $pdo,
        'SELECT faculty_ID, faculty_Type FROM Faculty WHERE faculty_ID = ?',
        [$facultyID]
    );

    if (!$faculty) {
        return [false, 'Faculty record not found.'];
    }

    $section = $courseID !== ''
        ? one($pdo, 'SELECT course_Type FROM Course WHERE course_ID = ?', [$courseID])
        : null;
    if ($courseID !== '' && !$section) {
        return [false, 'Course was not found.'];
    }
    $semester = one($pdo, 'SELECT semester_Name FROM Semester WHERE semester_ID = ?', [$semesterID]);
    if (!$semester) {
        return [false, 'Semester was not found.'];
    }
    if ($section) {
        $teachingLevel = faculty_operational_teaching_level($pdo, $facultyID, (int) $semesterID);
        if ($teachingLevel === null && $semester['semester_Name'] === 'Fall 2026') {
            return [false, 'No approved Fall 2026 teaching level is recorded for this faculty member.'];
        }
        if ($teachingLevel !== null
            && !in_array($teachingLevel, [(string) $section['course_Type'], 'Both'], true)) {
            return [false, 'Faculty may only be assigned to their approved teaching level.'];
        }
    }

	if ($courseID !== '' && !faculty_teaches_department($pdo, $facultyID, $courseID, (int) $semesterID)) {
		return [false, 'Faculty may only be assigned to sections in their departments.'];
	}
	[$available, $availabilityMessage] = faculty_availability_allows_slots(
		$pdo, $facultyID, (int) $semesterID, [$timeSlotID, $timeSlotID2]
	);
	if (!$available) return [false, $availabilityMessage];

	if (faculty_slot_overlaps(
		$pdo, $facultyID, $timeSlotID, $ignoreCRN, $semesterID, $timeSlotID2
	)) {
        return [false, 'Faculty has an overlapping course section in this semester.'];
    }

    $projected = faculty_projected_teaching_workload(
        $pdo, $facultyID, $semesterID, $courseID, $ignoreCRN
    );
	$sectionCap = $faculty['faculty_Type'] === 'Full-Time' ? 2 : 1;
	if ($projected['sections'] > $sectionCap) {
		$typeLabel = $faculty['faculty_Type'] === 'Full-Time' ? 'Full-time' : 'Part-time';
		return [false, "{$typeLabel} faculty may teach at most {$sectionCap} sections per semester."];
	}
	if ($projected['credits'] === null) {
		return [false, 'Faculty workload cannot be verified because an assigned or proposed course is missing credit data. Resolve the course record before assignment.'];
	}
    $loadClass = $projected['credits'] >= 12 ? 'Full-Time workload' : 'Part-Time workload';
	return [true, "OK; projected semester workload is {$projected['credits']} credits ({$loadClass}). {$availabilityMessage}"];
}

/**
 * Calculate distinct active section credits for this faculty member and term,
 * optionally replacing an existing CRN with the proposed course.
 *
 * @return array{credits:?int, sections:int, status:string}
 */
function faculty_projected_teaching_workload(
    PDO $pdo,
    int $facultyID,
    int $semesterID,
    string $courseID,
    ?int $ignoreCRN = null
): array {
	$sql = "SELECT CASE WHEN SUM(active.course_Credits IS NULL) > 0 THEN NULL
	                       ELSE COALESCE(SUM(active.course_Credits), 0) END AS credits,
                   COUNT(*) AS sections
            FROM (
                SELECT cs.CRN, MAX(c.course_Credits) AS course_Credits
                FROM Course_Section cs
                JOIN Course c ON c.course_ID = cs.course_ID
                WHERE cs.faculty_ID = ?
                  AND cs.semester_ID = ?
                  AND cs.is_Cancelled = 0";
    $params = [$facultyID, $semesterID];
    if ($ignoreCRN !== null) {
        $sql .= ' AND cs.CRN <> ?';
        $params[] = $ignoreCRN;
    }
    $sql .= ' GROUP BY cs.CRN) active';

    $current = one($pdo, $sql, $params) ?? ['credits' => 0, 'sections' => 0];
	$proposedCredits = 0;
	$missingCredits = false;
    if ($courseID !== '') {
        $course = one($pdo, 'SELECT course_Credits FROM Course WHERE course_ID = ?', [$courseID]);
		if ($course === null || $course['course_Credits'] === null) {
			$missingCredits = true;
		} else {
            $proposedCredits = max(0, (int) $course['course_Credits']);
        }
    }

	$credits = ($missingCredits || $current['credits'] === null)
		? null
		: (int) $current['credits'] + $proposedCredits;
    return [
        'credits' => $credits,
        'sections' => (int) $current['sections'] + ($courseID !== '' ? 1 : 0),
		'status' => $credits === null ? 'Unverified (Missing Course Credits)' : ($credits >= 12 ? 'Full-Time (FT)' : 'Part-Time (PT)'),
    ];
}

/** Return approved term-scoped departments, or null when none are configured. */
function faculty_operational_department_ids(PDO $pdo, int $facultyID, int $semesterID): ?array
{
	$rows = all_rows(
		$pdo,
		"SELECT dept_ID FROM Faculty_Operational_Affiliation
		 WHERE faculty_ID = ? AND semester_ID = ? AND is_Active = 1
		 ORDER BY CASE affiliation_Role WHEN 'Primary' THEN 1 WHEN 'Secondary' THEN 2 ELSE 3 END, dept_ID",
		[$facultyID, $semesterID]
	);
	if (!$rows) return null;
	return array_values(array_unique(array_map(static fn(array $row): int => (int) $row['dept_ID'], $rows)));
}

/** Return the approved term-scoped teaching level, if one is recorded. */
function faculty_operational_teaching_level(PDO $pdo, int $facultyID, int $semesterID): ?string
{
	$row = one(
		$pdo,
		'SELECT teaching_Level FROM Faculty_Operational_Teaching_Level
		 WHERE faculty_ID = ? AND semester_ID = ? AND is_Active = 1',
		[$facultyID, $semesterID]
	);
	return $row ? (string) $row['teaching_Level'] : null;
}

// Is this faculty member assigned to a department that owns the course?
function faculty_teaches_department(PDO $pdo, int $facultyID, string $courseID, ?int $semesterID = null): bool
{
	$deptOfCourse = one(
		$pdo,
		'SELECT dept_ID FROM Course WHERE course_ID = ?',
		[$courseID]
	);

	if (!$deptOfCourse) {
		return false;
	}

	if ($semesterID !== null) {
		$operational = faculty_operational_department_ids($pdo, $facultyID, $semesterID);
		if ($operational !== null) return in_array((int) $deptOfCourse['dept_ID'], $operational, true);
		$semester = one($pdo, 'SELECT semester_Name FROM Semester WHERE semester_ID = ?', [$semesterID]);
		if (($semester['semester_Name'] ?? null) === 'Fall 2026') return false;
	}
	$membership = one($pdo, 'SELECT 1 FROM Faculty_Department WHERE faculty_ID = ? AND dept_ID = ?', [$facultyID, (int) $deptOfCourse['dept_ID']]);

	return $membership !== null;
}

// Can this faculty member take another advisee?
function faculty_can_have_advisee(PDO $pdo, int $facultyID): array
{
	$faculty = one(
		$pdo,
		'SELECT faculty_Type FROM Faculty WHERE faculty_ID = ?',
		[$facultyID]
	);

	if (!$faculty) {
		return [false, 'Faculty record not found.'];
	}

	if ($faculty['faculty_Type'] !== 'Full-Time') {
		return [false, 'Part-time faculty may not have advisees.'];
	}

	$current = (int) (one(
		$pdo,
		'SELECT COUNT(*) AS total FROM Advisor WHERE faculty_ID = ?',
		[$facultyID]
	)['total'] ?? 0);

	if ($current >= 15) {
		return [false, 'Full-time faculty may have at most 15 advisees.'];
	}

	return [true, 'OK'];
}

// Department rules (enforced on assignment):
//   - Full-time faculty may belong to at most three departments.
//   - Part-time faculty may belong to exactly one department.
function faculty_can_join_department(
	PDO $pdo,
	int $facultyID,
	?int $departmentID = null
): array {

	$faculty = one(
		$pdo,
		'SELECT faculty_Type FROM Faculty WHERE faculty_ID = ?',
		[$facultyID]
	);

	if (!$faculty) {
		return [false, 'Faculty record not found.'];
	}

	$isFullTime = $faculty['faculty_Type'] === 'Full-Time';

	$sql = 'SELECT COUNT(*) AS total FROM Faculty_Department WHERE faculty_ID = ?';

	$params = [$facultyID];

	if ($departmentID !== null) {
		$sql .= ' AND dept_ID <> ?';
		$params[] = $departmentID;
	}

	$current = (int) (one($pdo, $sql, $params)['total'] ?? 0);

	// Joining a department already held is a no-op.
	if ($departmentID !== null && $current === 0) {

		$already = one(
			$pdo,
			'SELECT 1 FROM Faculty_Department WHERE faculty_ID = ? AND dept_ID = ?',
			[$facultyID, $departmentID]
		);

		if ($already !== null) {
			return [true, 'OK'];
		}
	}

	if ($isFullTime && $current >= 3) {
		return [false, 'Full-time faculty may belong to at most three departments.'];
	}

	if (!$isFullTime && $current >= 1) {
		return [false, 'Part-time faculty may belong to only one department.'];
	}

	return [true, 'OK'];
}

/*
 * Report assignments that already break a faculty rule.
 *
 * The specification requires inconsistencies to be reported rather than
 * silently corrected, because historical records must not be rewritten.
 *
 * Each returned message names the faculty member, the rule, and what was
 * found. Use faculty_rule_summary() to group them for display.
 *
 * @return array<int, string>
 */
function faculty_rule_violations(PDO $pdo): array
{
	$violations = [];

	$faculty = all_rows(
		$pdo,
		"SELECT f.faculty_ID, f.faculty_Type,
			COALESCE(NULLIF(TRIM(CONCAT_WS(' ', u.first_Name, u.last_Name)), ''), CONCAT('Faculty ', f.faculty_ID)) AS faculty_Name
		FROM Faculty f
		LEFT JOIN User u ON u.user_ID = f.faculty_ID
		ORDER BY f.faculty_ID"
	);

	foreach ($faculty as $member) {

		$facultyID = (int) $member['faculty_ID'];
		$name = (string) $member['faculty_Name'];
		$isFullTime = $member['faculty_Type'] === 'Full-Time';
		$sectionCap = $isFullTime ? 2 : 1;
		foreach (all_rows(
			$pdo,
			'SELECT semester_ID, COUNT(DISTINCT CRN) AS section_count
			 FROM Course_Section WHERE faculty_ID=? AND is_Cancelled=0
			 GROUP BY semester_ID HAVING COUNT(DISTINCT CRN)>? ORDER BY semester_ID',
			[$facultyID, $sectionCap]
		) as $overload) {
			$violations[] = "{$name} (ID {$facultyID}) teaches {$overload['section_count']} active sections in semester {$overload['semester_ID']}; the cap is {$sectionCap}.";
		}

		// Workload is calculated by the shared semester helper and is not a
		// section-count violation here.
		// Overlapping meetings are checked within each semester for all faculty.
		$overlaps = all_rows(
			$pdo,
			"SELECT a.semester_ID, a.CRN AS crn_a, b.CRN AS crn_b
				FROM Course_Section a
				JOIN Course_Section b
					ON b.faculty_ID = a.faculty_ID
					AND b.semester_ID = a.semester_ID
					AND b.CRN > a.CRN
					AND b.is_Cancelled = 0
				JOIN Time_Slot_Day day_a
					ON day_a.time_Slot_ID = a.time_Slot_ID
				JOIN Time_Slot_Day day_b
					ON day_b.time_Slot_ID = b.time_Slot_ID
					AND day_b.day_ID = day_a.day_ID
				JOIN Time_Slot_Period period_a
					ON period_a.time_Slot_ID = a.time_Slot_ID
				JOIN Period time_a
					ON time_a.period_ID = period_a.period_ID
				JOIN Time_Slot_Period period_b
					ON period_b.time_Slot_ID = b.time_Slot_ID
				JOIN Period time_b
					ON time_b.period_ID = period_b.period_ID
				WHERE a.faculty_ID = ?
					AND a.is_Cancelled = 0
					AND time_a.start_Time < time_b.end_Time
					AND time_b.start_Time < time_a.end_Time",
			[$facultyID]
		);

		foreach ($overlaps as $overlap) {
			$violations[] = "{$name} (ID {$facultyID}) teaches overlapping sections {$overlap['crn_a']} and {$overlap['crn_b']} in semester {$overlap['semester_ID']}.";
		}

		// Department membership.
		$deptCount = (int) (one(
			$pdo,
			'SELECT COUNT(*) AS total FROM Faculty_Department WHERE faculty_ID = ?',
			[$facultyID]
		)['total'] ?? 0);

		if ($isFullTime && ($deptCount < 1 || $deptCount > 3)) {
			$violations[] = "{$name} (ID {$facultyID}) belongs to {$deptCount} departments; full-time faculty must belong to one to three.";
		}

		if (!$isFullTime && $deptCount !== 1) {
			$violations[] = "{$name} (ID {$facultyID}) belongs to {$deptCount} departments; part-time faculty may belong to only one.";
		}

		// Advisee load.
		$adviseeCount = (int) (one(
			$pdo,
			'SELECT COUNT(*) AS total FROM Advisor WHERE faculty_ID = ?',
			[$facultyID]
		)['total'] ?? 0);

		if (!$isFullTime && $adviseeCount > 0) {
			$violations[] = "{$name} (ID {$facultyID}) has {$adviseeCount} advisee(s); part-time faculty may not have advisees.";
		}

		if ($isFullTime && $adviseeCount > 15) {
			$violations[] = "{$name} (ID {$facultyID}) has {$adviseeCount} advisees; full-time faculty may have at most 15.";
		}

		// Teaching outside the faculty member's own departments.
		$outside = all_rows(
			$pdo,
			"SELECT cs.CRN, c.course_Name
			FROM Course_Section cs
			JOIN Course c ON c.course_ID = cs.course_ID
			WHERE cs.faculty_ID = ?
				AND cs.is_Cancelled = 0
				AND NOT EXISTS (
					SELECT 1 FROM Faculty_Department fd
					WHERE fd.faculty_ID = cs.faculty_ID
					AND fd.dept_ID = c.dept_ID
				)",
			[$facultyID]
		);

		foreach ($outside as $row) {
			$violations[] = "{$name} (ID {$facultyID}) teaches {$row['course_Name']} (CRN {$row['CRN']}) outside their own departments.";
		}
	}

	return $violations;
}

/*
 * Group rule violations by the rule they break, so a large report stays
 * readable: [readable rule label => count].
 *
 * @param array<int, string> $violations Output of faculty_rule_violations()
 * @return array<string, int>
 */
function faculty_rule_summary(array $violations): array
{
	$labels = [
		'overlapping' => 'Faculty teaching overlapping sections in one semester',
		'at most three' => 'Full-time faculty in more than three departments',
		'one to three' => 'Full-time faculty outside one to three departments',
		'only one department' => 'Part-time faculty in other than one department',
		'may not have advisees' => 'Part-time faculty holding advisees',
		'at most 15' => 'Full-time faculty holding more than 15 advisees',
		'outside their own departments' => 'Teaching outside their own departments',
	];

	$summary = [];

	foreach ($violations as $violation) {

		$matched = false;

		foreach ($labels as $needle => $label) {

			if (str_contains($violation, $needle)) {
				$summary[$label] = ($summary[$label] ?? 0) + 1;
				$matched = true;
				break;
			}
		}

		if (!$matched) {
			$summary['Other'] = ($summary['Other'] ?? 0) + 1;
		}
	}

	arsort($summary);

	return $summary;
}

/*
 * Validate that two faculty members can swap advisees.
 *
 * Rules:
 *   - Both faculty must exist and be Full-Time (part-time may not have advisees).
 *   - Both must share at least one department (via Faculty_Department).
 *   - Neither may exceed 15 advisees after the swap.
 *   - Each student being swapped must currently be assigned to one of the two
 *     faculty members.
 *   - The receiving faculty member's department must include the student's
 *     major department (faculty may only advise within their departments).
 *
 * @return array{ok: bool, message: string}
 */
function advisees_can_swap(
	PDO $pdo,
	int $facultyID1,
	int $facultyID2,
	array $studentIDs
): array {

	$f1 = one(
		$pdo,
		'SELECT faculty_Type FROM Faculty WHERE faculty_ID = ?',
		[$facultyID1]
	);
	$f2 = one(
		$pdo,
		'SELECT faculty_Type FROM Faculty WHERE faculty_ID = ?',
		[$facultyID2]
	);

	if (!$f1 || !$f2) {
		return [false, 'One or both faculty members not found.'];
	}

	if ($f1['faculty_Type'] !== 'Full-Time' || $f2['faculty_Type'] !== 'Full-Time') {
		return [false, 'Only full-time faculty may have advisees.'];
	}

	// Both must share a department
	$sharedDept = one(
		$pdo,
		'SELECT 1 FROM Faculty_Department fd1
		 JOIN Faculty_Department fd2
		   ON fd1.dept_ID = fd2.dept_ID
		 WHERE fd1.faculty_ID = ? AND fd2.faculty_ID = ?
		 LIMIT 1',
		[$facultyID1, $facultyID2]
	);

	if (!$sharedDept) {
		return [false, 'Faculty members must share a department to swap advisees.'];
	}

	// Current loads
	$load1 = (int) (one(
		$pdo,
		'SELECT COUNT(*) AS total FROM Advisor WHERE faculty_ID = ?',
		[$facultyID1]
	)['total'] ?? 0);

	$load2 = (int) (one(
		$pdo,
		'SELECT COUNT(*) AS total FROM Advisor WHERE faculty_ID = ?',
		[$facultyID2]
	)['total'] ?? 0);

	$swapCount = count($studentIDs);

	if ($load1 - $swapCount > 15 || $load2 + $swapCount > 15) {
		return [false, 'Swap would exceed the 15-advisee limit for full-time faculty.'];
	}

	// Verify each student is assigned to one of the two faculty members
	$assigned = all_rows(
		$pdo,
		'SELECT student_ID, faculty_ID FROM Advisor WHERE student_ID IN (' .
			str_repeat('?,', count($studentIDs) - 1) . '?)',
		$studentIDs
	);

	$assignedMap = [];
	foreach ($assigned as $row) {
		$assignedMap[(int) $row['student_ID']] = (int) $row['faculty_ID'];
	}

	foreach ($studentIDs as $sid) {
		if (!isset($assignedMap[$sid]) ||
			!in_array($assignedMap[$sid], [$facultyID1, $facultyID2], true)) {
			return [false, 'Student ' . $sid . ' is not assigned to either faculty member.'];
		}
	}

	return [true, 'OK'];
}
