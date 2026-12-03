<?php

declare(strict_types=1);

require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/helpers.php';

require_role(['StatStaff']);

// This page intentionally performs SELECT-only reads. Every graph and report
// uses aggregates or catalog/schedule data; student identities are never sent
// to the browser.
$semesters = all_rows(
	$pdo,
	'SELECT semester_ID, semester_Name, semester_Start, semester_End,
	        registration_Start, registration_End, drop_Deadline, grade_Deadline
	 FROM Semester
	 WHERE semester_Name IN (\'Fall 2026\', \'Spring 2027\')
	 ORDER BY CASE semester_Name WHEN \'Fall 2026\' THEN 0 ELSE 1 END, semester_Start'
);
$departments = all_rows($pdo, 'SELECT dept_ID, dept_Name FROM Department ORDER BY dept_Name');

$semesterID = get_int('semester');
$semesterIDs = array_map(static fn(array $row): int => (int) $row['semester_ID'], $semesters);
if ($semesterID === null || !in_array($semesterID, $semesterIDs, true)) {
	$semesterID = 0;
	foreach ($semesters as $semester) {
		if ((string) $semester['semester_Name'] === 'Fall 2026') {
			$semesterID = (int) $semester['semester_ID'];
			break;
		}
	}
	if ($semesterID === 0) {
		foreach ($semesters as $semester) {
			if ((string) $semester['semester_Name'] === 'Spring 2027') {
				$semesterID = (int) $semester['semester_ID'];
				break;
			}
		}
	}
}
$deptID = get_int('dept');
$departmentIDs = array_map(static fn(array $row): int => (int) $row['dept_ID'], $departments);
if ($deptID !== null && !in_array($deptID, $departmentIDs, true)) $deptID = null;

$selectedSemester = null;
foreach ($semesters as $semester) {
	if ((int) $semester['semester_ID'] === $semesterID) {
		$selectedSemester = $semester;
		break;
	}
}
$semesterName = (string) ($selectedSemester['semester_Name'] ?? 'No semester selected');
$courseDeptSql = $deptID === null ? '' : ' AND c.dept_ID = ?';
$courseDeptParams = $deptID === null ? [] : [$deptID];
$gradePointsSql = static function (string $column): string {
	return "CASE UPPER(TRIM($column)) WHEN 'A' THEN 4.0 WHEN 'A-' THEN 3.7 WHEN 'B+' THEN 3.3
	 WHEN 'B' THEN 3.0 WHEN 'B-' THEN 2.7 WHEN 'C+' THEN 2.3 WHEN 'C' THEN 2.0
	 WHEN 'C-' THEN 1.7 WHEN 'D+' THEN 1.3 WHEN 'D' THEN 1.0 WHEN 'F' THEN 0.0 ELSE NULL END";
};

$chartData = [];
$chartErrors = [];
$loadChart = static function (string $key, callable $loader) use (&$chartData, &$chartErrors): void {
	try {
		$chartData[$key] = $loader();
	} catch (Throwable $error) {
		$chartData[$key] = [];
		$chartErrors[$key] = true;
		error_log('Statistics dashboard metric unavailable [' . $key . ']: ' . $error->getMessage());
	}
};

// Student level, undergraduate standing, and recorded FT/PT classifications.
$loadChart('student_level', static fn(): array => all_rows(
	$pdo,
	"SELECT student_Type AS label, COUNT(*) AS value
	 FROM Student GROUP BY student_Type ORDER BY student_Type"
));
$loadChart('student_year', static function () use ($pdo, $gradePointsSql): array {
	$historyPoints = $gradePointsSql('sh.Grade');
	$overallPoints = $gradePointsSql('og.overall_Grade');
	return all_rows($pdo,
		"WITH official_rows AS (
		 SELECT sh.student_ID,sh.course_ID,$historyPoints AS points,c.course_Credits
		 FROM Student_History sh JOIN Course c ON c.course_ID=sh.course_ID
		 WHERE NOT EXISTS (SELECT 1 FROM Overall_Grade published
		   WHERE published.student_ID=sh.student_ID AND published.CRN=sh.CRN AND published.is_Published=1)
		 UNION ALL
		 SELECT og.student_ID,cs.course_ID,$overallPoints,c.course_Credits
		 FROM Overall_Grade og JOIN Course_Section cs ON cs.CRN=og.CRN
		 JOIN Course c ON c.course_ID=cs.course_ID
		 WHERE og.is_Published=1 AND og.overall_Grade IS NOT NULL
		), best_course AS (
		 SELECT student_ID,course_ID,MAX(points) AS points,MAX(course_Credits) AS credits
		 FROM official_rows GROUP BY student_ID,course_ID
		), earned AS (
		 SELECT student_ID,SUM(credits) AS credits FROM best_course WHERE points>=1.0 GROUP BY student_ID
		), standing AS (
		 SELECT st.student_ID,CASE
		   WHEN COALESCE(earned.credits,0)<30 THEN 'Freshman · Year 1'
		   WHEN earned.credits<60 THEN 'Sophomore · Year 2'
		   WHEN earned.credits<90 THEN 'Junior · Year 3'
		   ELSE 'Senior · Year 4' END AS label
		 FROM Student st LEFT JOIN earned ON earned.student_ID=st.student_ID
		 WHERE st.student_Type='Undergraduate'
		)
		SELECT label,COUNT(*) AS value FROM standing GROUP BY label
		ORDER BY FIELD(label,'Freshman · Year 1','Sophomore · Year 2','Junior · Year 3','Senior · Year 4')"
	);
});
$loadChart('student_load', static fn(): array => all_rows(
	$pdo,
	"SELECT COALESCE(CASE
	          WHEN st.student_Type = 'Undergraduate' THEN ug.undergraduate_student_Type
	          WHEN st.student_Type = 'Graduate' THEN gs.graduate_Student_Type
	        END, 'Not recorded') AS label, COUNT(*) AS value
	 FROM Student st
	 LEFT JOIN Undergraduate ug ON ug.student_ID = st.student_ID
	 LEFT JOIN Graduate_Student gs ON gs.student_ID = st.student_ID
	 GROUP BY label ORDER BY label"
));

// Faculty semester workload is calculated from active assigned section credits.
$loadChart('faculty_workload', static function () use ($pdo, $semesterID): array {
	if ($semesterID < 1) return [];
	$sql = "SELECT CASE WHEN COALESCE(loads.credits, 0) >= 12 THEN 'Full-Time (12+ credits)'
	                     WHEN COALESCE(loads.credits, 0) BETWEEN 1 AND 11 THEN 'Part-Time (1–11 credits)'
	                     ELSE 'Unassigned (0 credits)' END AS label,
	                COUNT(*) AS value
	         FROM Faculty f
	         LEFT JOIN (
	           SELECT cs.faculty_ID, SUM(c.course_Credits) AS credits
	           FROM Course_Section cs JOIN Course c ON c.course_ID = cs.course_ID
	           WHERE cs.semester_ID = ? AND cs.is_Cancelled = 0 AND cs.faculty_ID IS NOT NULL";
	$params = [$semesterID];
	$sql .= ' GROUP BY cs.faculty_ID) loads ON loads.faculty_ID = f.faculty_ID GROUP BY label ORDER BY label';
	return all_rows($pdo, $sql, $params);
});

// Enrollment by semester is a trend (therefore not narrowed by the semester
// selector); the department filter applies to course offerings in the trend.
$loadChart('enrollment_semester', static function () use ($pdo, $deptID): array {
	$sql = "SELECT s.semester_Name AS label, COUNT(e.student_ID) AS value
	        FROM Enrollment e
	        JOIN Course_Section cs ON cs.CRN=e.CRN AND cs.semester_ID=e.semester_ID
	        JOIN Course c ON c.course_ID=cs.course_ID
	        JOIN Semester s ON s.semester_ID=e.semester_ID
	        WHERE 1=1";
	$params = [];
	if ($deptID !== null) { $sql .= ' AND c.dept_ID=?'; $params[] = $deptID; }
	$sql .= ' AND cs.is_Cancelled=0 GROUP BY s.semester_ID,s.semester_Name,s.semester_Start ORDER BY s.semester_Start DESC LIMIT 12';
	return all_rows($pdo, $sql, $params);
});
$loadChart('enrollment_department', static function () use ($pdo, $semesterID): array {
	if ($semesterID < 1) return [];
	return all_rows($pdo,
		"SELECT d.dept_Name AS label, COUNT(e.student_ID) AS value
		 FROM Enrollment e
		 JOIN Course_Section cs ON cs.CRN=e.CRN AND cs.semester_ID=e.semester_ID
		 JOIN Course c ON c.course_ID=cs.course_ID JOIN Department d ON d.dept_ID=c.dept_ID
		 WHERE e.semester_ID=? AND cs.is_Cancelled=0
		 GROUP BY d.dept_ID,d.dept_Name ORDER BY value DESC,d.dept_Name LIMIT 20",
		[$semesterID]
	);
});
$loadChart('enrollment_major', static function () use ($pdo, $semesterID, $deptID): array {
	if ($semesterID < 1) return [];
	$sql = "SELECT m.major_Name AS label, COUNT(*) AS value FROM (
	          SELECT e.student_ID,cs.CRN,declared.major_ID
	          FROM Enrollment e JOIN Course_Section cs ON cs.CRN=e.CRN AND cs.semester_ID=e.semester_ID
	          JOIN Course c ON c.course_ID=cs.course_ID
	          JOIN (SELECT student_ID,major_ID FROM Student WHERE major_ID IS NOT NULL
	                UNION SELECT student_ID,major_ID FROM Student_Major) declared ON declared.student_ID=e.student_ID
	          WHERE e.semester_ID=? AND cs.is_Cancelled=0";
	$params = [$semesterID];
	if ($deptID !== null) { $sql .= ' AND c.dept_ID=?'; $params[] = $deptID; }
	$sql .= ") scoped JOIN Major m ON m.major_ID=scoped.major_ID
	        GROUP BY m.major_ID,m.major_Name ORDER BY value DESC,m.major_Name LIMIT 18";
	return all_rows($pdo, $sql, $params);
});
$loadChart('enrollment_minor', static function () use ($pdo, $semesterID, $deptID): array {
	if ($semesterID < 1) return [];
	$sql = "SELECT m.minor_Name AS label, COUNT(*) AS value FROM (
	          SELECT e.student_ID,cs.CRN,sm.minor_ID
	          FROM Enrollment e JOIN Course_Section cs ON cs.CRN=e.CRN AND cs.semester_ID=e.semester_ID
	          JOIN Course c ON c.course_ID=cs.course_ID
	          JOIN Student_Minor sm ON sm.student_ID=e.student_ID
	          WHERE e.semester_ID=? AND cs.is_Cancelled=0";
	$params = [$semesterID];
	if ($deptID !== null) { $sql .= ' AND c.dept_ID=?'; $params[] = $deptID; }
	$sql .= ") scoped JOIN Minor m ON m.minor_ID=scoped.minor_ID
	        GROUP BY m.minor_ID,m.minor_Name ORDER BY value DESC,m.minor_Name LIMIT 18";
	return all_rows($pdo, $sql, $params);
});

// Only published grade records are counted. Midterms and finals remain
// separate and anonymous.
$loadChart('midterm_grades', static function () use ($pdo, $semesterID, $courseDeptSql, $courseDeptParams): array {
	if ($semesterID < 1) return [];
	return all_rows($pdo,
		"SELECT mg.midterm_Grade AS label,COUNT(*) AS value
		 FROM Midterm_Grade mg JOIN Course_Section cs ON cs.CRN=mg.CRN
		 JOIN Course c ON c.course_ID=cs.course_ID
		 WHERE cs.semester_ID=? AND mg.is_Published=1 AND mg.midterm_Grade IS NOT NULL" . $courseDeptSql .
		' GROUP BY mg.midterm_Grade ORDER BY mg.midterm_Grade',
		array_merge([$semesterID], $courseDeptParams)
	);
});
$loadChart('final_grades', static function () use ($pdo, $semesterID, $courseDeptSql, $courseDeptParams): array {
	if ($semesterID < 1) return [];
	return all_rows($pdo,
		"SELECT fg.final_Grade AS label,COUNT(*) AS value
		 FROM Final_Grade fg JOIN Course_Section cs ON cs.CRN=fg.CRN
		 JOIN Course c ON c.course_ID=cs.course_ID
		 WHERE cs.semester_ID=? AND fg.is_Published=1 AND fg.final_Grade IS NOT NULL" . $courseDeptSql .
		' GROUP BY fg.final_Grade ORDER BY fg.final_Grade',
		array_merge([$semesterID], $courseDeptParams)
	);
});
$loadChart('section_status', static function () use ($pdo, $semesterID, $courseDeptSql, $courseDeptParams): array {
	if ($semesterID < 1) return [];
	return all_rows($pdo,
		"SELECT CASE WHEN cs.is_Cancelled=1 THEN 'Cancelled' ELSE 'Active' END AS label,COUNT(*) AS value
		 FROM Course_Section cs JOIN Course c ON c.course_ID=cs.course_ID
		 WHERE cs.semester_ID=?" . $courseDeptSql . ' GROUP BY cs.is_Cancelled ORDER BY cs.is_Cancelled',
		array_merge([$semesterID], $courseDeptParams)
	);
});
$loadChart('holds', static fn(): array => all_rows(
	$pdo,
	"SELECT h.hold_Type AS label,COUNT(*) AS value
	 FROM Student_Hold sh JOIN Hold h ON h.hold_ID=sh.hold_ID
	 GROUP BY h.hold_ID,h.hold_Type ORDER BY value DESC,h.hold_Type"
));

// Exact course-level program mappings are compared with official history or
// published overall grades. Enrolled mapped courses are In Progress. GE areas
// are measured as areas (rather than treating every eligible option as a
// mandatory course).
$loadChart('program_audit', static function () use ($pdo, $semesterID, $gradePointsSql): array {
	if ($semesterID < 1) return [];
	$officialHistoryPoints = $gradePointsSql('sh.Grade');
	$publishedOverallPoints = $gradePointsSql('og.overall_Grade');
	$requiredPoints = $gradePointsSql('r.min_Grade_Req');
	$sql = "WITH declarations AS (
	 SELECT st.student_ID,st.student_Type,st.major_ID AS program_ID,'Major' AS program_type
	 FROM Student st WHERE st.major_ID IS NOT NULL
	 UNION SELECT st.student_ID,st.student_Type,sm.major_ID,'Major'
	 FROM Student_Major sm JOIN Student st ON st.student_ID=sm.student_ID
	 UNION SELECT st.student_ID,st.student_Type,sn.minor_ID,'Minor'
	 FROM Student_Minor sn JOIN Student st ON st.student_ID=sn.student_ID
	), requirements AS (
	 SELECT d.student_ID,d.student_Type,mr.course_ID,mr.min_Grade_Req
	 FROM declarations d JOIN Major_Requirement mr ON d.program_type='Major' AND mr.major_ID=d.program_ID
	 JOIN Course c ON c.course_ID=mr.course_ID AND c.course_Type=d.student_Type
	 UNION ALL
	 SELECT d.student_ID,d.student_Type,mr.course_ID,mr.min_Grade_Req
	 FROM declarations d JOIN Minor_Requirement mr ON d.program_type='Minor' AND mr.minor_ID=d.program_ID
	 JOIN Course c ON c.course_ID=mr.course_ID AND c.course_Type=d.student_Type
	), official_rows AS (
	 SELECT sh.student_ID,sh.course_ID,$officialHistoryPoints AS points
	 FROM Student_History sh WHERE NOT EXISTS (
	   SELECT 1 FROM Overall_Grade published
	   WHERE published.student_ID=sh.student_ID AND published.CRN=sh.CRN AND published.is_Published=1)
	 UNION ALL
	 SELECT og.student_ID,cs.course_ID,$publishedOverallPoints
	 FROM Overall_Grade og JOIN Course_Section cs ON cs.CRN=og.CRN
	 WHERE og.is_Published=1 AND og.overall_Grade IS NOT NULL
	), completed AS (
	 SELECT student_ID,course_ID,MAX(points) AS points FROM official_rows GROUP BY student_ID,course_ID
	), active AS (
	 SELECT DISTINCT e.student_ID,cs.course_ID
	 FROM Enrollment e JOIN Course_Section cs ON cs.CRN=e.CRN AND cs.semester_ID=e.semester_ID
	 WHERE e.semester_ID=? AND cs.is_Cancelled=0
	)
	SELECT CASE WHEN done.points >= $requiredPoints THEN 'Completed'
	            WHEN active.course_ID IS NOT NULL THEN 'In Progress'
	            ELSE 'Outstanding' END AS label,COUNT(*) AS value
	FROM requirements r LEFT JOIN completed done ON done.student_ID=r.student_ID AND done.course_ID=r.course_ID
	LEFT JOIN active ON active.student_ID=r.student_ID AND active.course_ID=r.course_ID
	GROUP BY label ORDER BY FIELD(label,'Completed','In Progress','Outstanding')";
	return all_rows($pdo, $sql, [$semesterID]);
});

$loadChart('general_education', static function () use ($pdo, $semesterID, $gradePointsSql): array {
	if ($semesterID < 1) return [];
	$areas = all_rows($pdo,
		"SELECT a.area_code,a.area_name,a.minimum_courses,a.minimum_credits,
		        c.course_ID,c.course_Credits
		 FROM Academic_General_Education_Area a
		 JOIN Academic_General_Education_Course map ON map.area_code=a.area_code
		 JOIN Course c ON c.course_ID=map.course_ID AND c.course_Type='Undergraduate'
		 ORDER BY a.area_code,c.course_ID"
	);
	if (!$areas) return [];
	$areaMap = [];
	foreach ($areas as $row) {
		$code = (string) $row['area_code'];
		$areaMap[$code] ??= ['name'=>(string)$row['area_name'],'min_courses'=>(int)$row['minimum_courses'],'min_credits'=>(int)$row['minimum_credits'],'courses'=>[]];
		$areaMap[$code]['courses'][(string)$row['course_ID']] = (int)$row['course_Credits'];
	}
	$students = array_map('intval', array_column(all_rows($pdo, "SELECT student_ID FROM Student WHERE student_Type='Undergraduate'"), 'student_ID'));
	$officialPoints = $gradePointsSql('official.Grade');
	$completedRows = all_rows($pdo,
		"SELECT official.student_ID,official.course_ID,MAX($officialPoints) AS points
		 FROM (
		   SELECT sh.student_ID,sh.CRN,sh.course_ID,sh.Grade FROM Student_History sh
		   WHERE NOT EXISTS (SELECT 1 FROM Overall_Grade og WHERE og.student_ID=sh.student_ID AND og.CRN=sh.CRN AND og.is_Published=1)
		   UNION ALL
		   SELECT og.student_ID,og.CRN,cs.course_ID,og.overall_Grade
		   FROM Overall_Grade og JOIN Course_Section cs ON cs.CRN=og.CRN
	   WHERE og.is_Published=1 AND og.overall_Grade IS NOT NULL
		 ) official JOIN Academic_General_Education_Course map ON map.course_ID=official.course_ID
		 GROUP BY official.student_ID,official.course_ID"
	);
	$completedByStudent = [];
	foreach ($completedRows as $row) {
		if ((float) ($row['points'] ?? -1) >= 1.7) $completedByStudent[(int)$row['student_ID']][] = (string)$row['course_ID'];
	}
	$activeRows = all_rows($pdo,
		"SELECT DISTINCT e.student_ID,cs.course_ID
		 FROM Enrollment e JOIN Course_Section cs ON cs.CRN=e.CRN AND cs.semester_ID=e.semester_ID
		 JOIN Academic_General_Education_Course map ON map.course_ID=cs.course_ID
		 WHERE e.semester_ID=? AND cs.is_Cancelled=0
		 AND NOT EXISTS (SELECT 1 FROM Student_History sh WHERE sh.student_ID=e.student_ID AND sh.CRN=e.CRN)
		 AND NOT EXISTS (SELECT 1 FROM Overall_Grade og WHERE og.student_ID=e.student_ID AND og.CRN=e.CRN AND og.is_Published=1)",
		[$semesterID]
	);
	$activeByStudent = [];
	foreach ($activeRows as $row) $activeByStudent[(int)$row['student_ID']][] = (string)$row['course_ID'];
	$totals = ['Completed'=>0,'In Progress'=>0,'Outstanding'=>0];
	foreach ($students as $studentID) {
		$state = [];
		$allocatedCourses = [];
		foreach ($areaMap as $code=>$area) $state[$code] = ['completed'=>[],'active'=>[]];
		foreach ($completedByStudent[$studentID] ?? [] as $courseID) {
			foreach ($areaMap as $code=>$area) {
				if (!isset($area['courses'][$courseID])) continue;
				$creditCount = array_sum(array_map(static fn($id): int => $area['courses'][$id] ?? 0, array_keys($state[$code]['completed'])));
				if (count($state[$code]['completed']) < $area['min_courses'] || $creditCount < $area['min_credits']) {
					$state[$code]['completed'][$courseID] = true;
					$allocatedCourses[$courseID] = true;
					break;
				}
			}
		}
		foreach ($activeByStudent[$studentID] ?? [] as $courseID) {
			if (isset($allocatedCourses[$courseID])) continue;
			foreach ($areaMap as $code=>$area) {
				if (!isset($area['courses'][$courseID]) || isset($state[$code]['completed'][$courseID])) continue;
				$creditKeys = array_merge(array_keys($state[$code]['completed']), array_keys($state[$code]['active']));
				$creditCount = array_sum(array_map(static fn($id): int => $area['courses'][$id] ?? 0, $creditKeys));
				if (count($state[$code]['completed']) + count($state[$code]['active']) < $area['min_courses'] || $creditCount < $area['min_credits']) {
					$state[$code]['active'][$courseID] = true;
					$allocatedCourses[$courseID] = true;
					break;
				}
			}
		}
		foreach ($areaMap as $code=>$area) {
			$completeCount = count($state[$code]['completed']);
			$activeCount = count($state[$code]['active']);
			$completeCredits = array_sum(array_map(static fn($id): int => $area['courses'][$id] ?? 0, array_keys($state[$code]['completed'])));
			$activeCredits = array_sum(array_map(static fn($id): int => $area['courses'][$id] ?? 0, array_keys($state[$code]['active'])));
			if ($completeCount >= $area['min_courses'] && $completeCredits >= $area['min_credits']) $totals['Completed']++;
			elseif ($completeCount + $activeCount >= $area['min_courses'] && $completeCredits + $activeCredits >= $area['min_credits']) $totals['In Progress']++;
			else $totals['Outstanding']++;
		}
	}
	return array_map(static fn(string $label,int $value): array => ['label'=>$label,'value'=>$value], array_keys($totals), array_values($totals));
});

$loadChart('course_capacity', static function () use ($pdo, $semesterID, $courseDeptSql, $courseDeptParams): array {
	if ($semesterID < 1) return [];
	return all_rows($pdo,
		"SELECT c.course_ID AS label,
		        SUM(COALESCE(l.avail_Seats,b.no_Of_Workstations,cs.available_Seats,0)) AS capacity,
		        SUM(GREATEST(0,COALESCE(l.avail_Seats,b.no_Of_Workstations,cs.available_Seats,0)-COALESCE(enrolled.total,0))) AS available
		 FROM Course_Section cs JOIN Course c ON c.course_ID=cs.course_ID
		 LEFT JOIN Lecture l ON l.lecture_ID=cs.lecture_ID LEFT JOIN Lab b ON b.lab_ID=cs.lab_ID
		 LEFT JOIN (SELECT CRN,semester_ID,COUNT(DISTINCT student_ID) AS total FROM Enrollment GROUP BY CRN,semester_ID) enrolled
		   ON enrolled.CRN=cs.CRN AND enrolled.semester_ID=cs.semester_ID
		 WHERE cs.semester_ID=? AND cs.is_Cancelled=0" . $courseDeptSql .
		' GROUP BY c.course_ID ORDER BY capacity DESC,c.course_ID LIMIT 12',
		array_merge([$semesterID], $courseDeptParams)
	);
});

// Bounded read-only detail data for expandable operational sections.
$detailData = [];
$loadDetail = static function (string $key, callable $loader) use (&$detailData): void {
	try { $detailData[$key] = $loader(); }
	catch (Throwable $error) { $detailData[$key] = null; error_log('Statistics dashboard detail unavailable ['.$key.']: '.$error->getMessage()); }
};
$loadDetail('master_schedule', static function () use ($pdo, $semesterID, $deptID): array {
	if ($semesterID < 1) return [];
	$rows = schedule_section_rows($pdo, $semesterID, true);
	if ($deptID !== null) $rows = array_values(array_filter($rows, static fn(array $row): bool => (int) $row['dept_ID'] === $deptID));
	return array_slice($rows, 0, 60);
});
$loadDetail('rosters', static function () use ($pdo, $semesterID, $courseDeptSql, $courseDeptParams): array {
	if ($semesterID < 1) return [];
	return all_rows($pdo,
		"SELECT cs.CRN,c.course_ID,c.course_Name,COUNT(DISTINCT e.student_ID) AS enrolled,
		        CASE WHEN cs.is_Cancelled=1 THEN 'Cancelled' ELSE 'Active' END AS status
		 FROM Course_Section cs JOIN Course c ON c.course_ID=cs.course_ID
		 LEFT JOIN Enrollment e ON e.CRN=cs.CRN AND e.semester_ID=cs.semester_ID
		 WHERE cs.semester_ID=?" . $courseDeptSql .
		' GROUP BY cs.CRN,c.course_ID,c.course_Name,cs.is_Cancelled ORDER BY c.course_ID,cs.CRN LIMIT 100',
		array_merge([$semesterID], $courseDeptParams)
	);
});
$loadDetail('grades', static function () use ($pdo, $semesterID, $courseDeptSql, $courseDeptParams): array {
	if ($semesterID < 1) return [];
	return all_rows($pdo,
		"SELECT c.course_ID,c.course_Name,grade_rows.component,grade_rows.grade,COUNT(*) AS students
		 FROM (
		   SELECT mg.CRN,mg.midterm_Grade AS grade,'Published midterm' AS component FROM Midterm_Grade mg WHERE mg.is_Published=1
		   UNION ALL SELECT fg.CRN,fg.final_Grade,'Published final' FROM Final_Grade fg WHERE fg.is_Published=1
		 ) grade_rows JOIN Course_Section cs ON cs.CRN=grade_rows.CRN JOIN Course c ON c.course_ID=cs.course_ID
		 WHERE cs.semester_ID=? AND grade_rows.grade IS NOT NULL" . $courseDeptSql .
		' GROUP BY c.course_ID,c.course_Name,grade_rows.component,grade_rows.grade ORDER BY c.course_ID,grade_rows.component,grade_rows.grade LIMIT 150',
		array_merge([$semesterID], $courseDeptParams)
	);
});
$loadDetail('audit', static fn(): array => $chartData['program_audit'] ?? []);
$loadDetail('holds', static fn(): array => all_rows($pdo,
	"SELECT h.hold_Type AS category,COUNT(*) AS count
	 FROM Student_Hold sh JOIN Hold h ON h.hold_ID=sh.hold_ID GROUP BY h.hold_ID,h.hold_Type ORDER BY count DESC"
));
$loadDetail('calendar', static fn(): array => $semesters);
$loadDetail('catalog', static function () use ($pdo, $deptID): array {
	$sql = 'SELECT c.course_ID,c.course_Name,c.course_Credits,c.course_Type,d.dept_Name FROM Course c JOIN Department d ON d.dept_ID=c.dept_ID';
	$params=[];
	if ($deptID !== null) { $sql .= ' WHERE c.dept_ID=?'; $params[]=$deptID; }
	$sql .= ' ORDER BY c.course_ID LIMIT 80';
	return all_rows($pdo,$sql,$params);
});

$graphErrorKeys = [
	'Undergraduate vs Graduate'=>'student_level', 'Undergraduate classification'=>'student_year',
	'Full-Time vs Part-Time students'=>'student_load', 'Faculty workload classification'=>'faculty_workload',
	'Enrollment by semester'=>'enrollment_semester', 'Enrollment by department'=>'enrollment_department',
	'Enrollment by major'=>'enrollment_major', 'Enrollment by minor'=>'enrollment_minor',
	'Published midterm grade distribution'=>'midterm_grades', 'Published final grade distribution'=>'final_grades',
	'Mapped major and minor requirements'=>'program_audit', 'General Education areas'=>'general_education',
	'Active vs cancelled sections'=>'section_status', 'Student holds by category'=>'holds',
	'Course capacity and available seats'=>'course_capacity',
];
$graph = static function (string $title, string $description, array $rows, array $series = [['key'=>'value','label'=>'Count']]) use ($chartErrors, $graphErrorKeys): void {
	$key = $graphErrorKeys[$title] ?? '';
	?>
	<article class="stat-graph" aria-label="<?= e($title) ?> bar graph">
		<header><h2><?= e($title) ?></h2><p><?= e($description) ?></p></header>
		<?php if (isset($chartErrors[$key])): ?>
			<p class="stat-state stat-error" role="alert">This metric could not be loaded. Other dashboard data remains available.</p>
		<?php elseif (!$rows): ?>
			<p class="stat-state">No matching data for the selected filters.</p>
		<?php else:
			$maximum = 0;
			foreach ($rows as $row) foreach ($series as $item) $maximum = max($maximum, (int) ($row[$item['key']] ?? 0));
			$axisMaximum = max(4, (int) (ceil($maximum / 4) * 4));
			$ticks = [];
			for ($tick = 4; $tick >= 0; $tick--) $ticks[] = ($axisMaximum / 4) * $tick;
			$minimumItemWidth = count($series) > 1 ? 126 : 100;
			$chartDescriptionId = 'stat-chart-desc-' . substr(hash('sha256', $title), 0, 10);
			$chartDescription = $title . '. Vertical bars show counts. ';
			foreach ($rows as $row) {
				$chartDescription .= (string) ($row['label'] ?? 'Unlabeled category') . ': ';
				$chartValues = [];
				foreach ($series as $item) $chartValues[] = $item['label'] . ' ' . number_format((int) ($row[$item['key']] ?? 0));
				$chartDescription .= implode(', ', $chartValues) . '. ';
			}
			?>
			<?php if (count($series) > 1): ?>
				<div class="stat-chart-legend" aria-label="Chart series">
					<?php foreach ($series as $index => $item): ?><span><i class="stat-chart-legend-mark stat-legend-series-<?= $index ?>" aria-hidden="true"></i><?= e($item['label']) ?></span><?php endforeach; ?>
				</div>
			<?php endif; ?>
			<div class="stat-chart-scroll" role="region" tabindex="0" aria-label="<?= e($title) ?> chart; scroll horizontally to view all categories" aria-describedby="<?= e($chartDescriptionId) ?>">
				<div class="stat-chart-layout" style="--stat-chart-min-width:<?= 46 + count($rows) * $minimumItemWidth ?>px;--stat-chart-items:<?= count($rows) ?>">
					<div class="stat-chart-y-axis" aria-hidden="true"><div class="stat-chart-scale">
						<?php foreach ($ticks as $tick): $position = 100 - (($tick / $axisMaximum) * 100); ?>
							<span style="top:<?= e((string) $position) ?>%"> <?= e(number_format((int) $tick)) ?></span>
						<?php endforeach; ?>
					</div></div>
					<div class="stat-chart-plot" aria-hidden="true">
						<div class="stat-chart-gridlines"><?php for ($line = 0; $line <= 4; $line++): ?><span style="top:<?= $line * 25 ?>%"></span><?php endfor; ?></div>
						<div class="stat-chart-bars">
							<?php foreach ($rows as $row): ?>
								<div class="stat-chart-bar-group">
									<?php foreach ($series as $index => $item):
										$value = (int) ($row[$item['key']] ?? 0);
										$height = min(100, ($value / $axisMaximum) * 100);
									?>
										<div class="stat-chart-bar-item" style="--stat-bar-height:<?= e((string) $height) ?>%">
											<strong class="stat-chart-value"><?= number_format($value) ?></strong>
											<span class="stat-chart-bar stat-series-<?= $index ?>" title="<?= e(($row['label'] ?? '') . ': ' . $item['label'] . ' ' . number_format($value)) ?>"></span>
										</div>
									<?php endforeach; ?>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
					<div class="stat-chart-x-axis" aria-hidden="true">
						<?php foreach ($rows as $row): $category = (string) ($row['label'] ?? 'Unlabeled category'); ?>
							<div title="<?= e($category) ?>"><?= e($category) ?></div>
						<?php endforeach; ?>
					</div>
				</div>
				<p class="stat-sr-only" id="<?= e($chartDescriptionId) ?>"><?= e($chartDescription) ?></p>
			</div>
		<?php endif; ?>
	</article>
	<?php
};

$table = static function (array $headers, array $rows): void { ?>
	<div class="stat-table-scroll" role="region" tabindex="0" aria-label="Read-only report results">
	<table class="stat-table"><thead><tr><?php foreach ($headers as $heading): ?><th scope="col"><?= e($heading) ?></th><?php endforeach; ?></tr></thead>
	<tbody><?php if (!$rows): ?><tr><td colspan="<?= count($headers) ?>" class="stat-empty">No rows match the selected semester or department.</td></tr>
	<?php else: foreach ($rows as $row): ?><tr><?php foreach ($row as $value): ?><td><?= e((string)$value) ?></td><?php endforeach; ?></tr><?php endforeach; endif; ?></tbody></table></div>
	<?php };

$profileName = trim((string) ($_SESSION['name'] ?? 'Statistics Staff'));
$profileEmail = trim((string) ($_SESSION['email'] ?? ''));
?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Institutional Analytics | Ashford University</title>
	<link rel="stylesheet" href="<?= e(url('assets/css/statstaff-dashboard.css?v=' . (string) filemtime(__DIR__ . '/../assets/css/statstaff-dashboard.css'))) ?>">
</head>
<body class="stat-body">
	<a class="stat-skip" href="#main-content">Skip to analytics</a>
	<header class="stat-header">
		<a class="stat-brand" href="<?= e(url('statstaff/dashboard.php')) ?>" aria-label="Ashford University Statistics dashboard">
			<span class="stat-mark" aria-hidden="true">A</span>
			<span><strong>Ashford University</strong><small>Institutional Analytics</small></span>
		</a>
		<div class="stat-account">
			<details class="stat-profile">
				<summary aria-label="Profile access"><?= e($profileName) ?><span aria-hidden="true">⌄</span></summary>
				<div class="stat-profile-pop"><strong><?= e($profileName) ?></strong><span>Statistics Staff</span><?php if ($profileEmail !== ''): ?><small><?= e($profileEmail) ?></small><?php endif; ?></div>
			</details>
			<a class="stat-logout" href="<?= e(url('logout.php')) ?>">Log out</a>
		</div>
	</header>

	<main id="main-content" class="stat-main">
		<section class="stat-page-heading">
			<div><p class="stat-kicker">Statistics Staff · Read only</p><h1>Institutional analytics</h1><p>Anonymous enrollment, academic progress and capacity measures from the live database.</p></div>
			<form class="stat-filters" method="get" action="<?= e(url('statstaff/dashboard.php')) ?>">
				<div><label for="semester">Semester</label><select id="semester" name="semester"><?php foreach ($semesters as $semester): ?><option value="<?= (int)$semester['semester_ID'] ?>" <?= $semesterID===(int)$semester['semester_ID']?'selected':'' ?>><?= e($semester['semester_Name']) ?></option><?php endforeach; ?></select></div>
				<div><label for="dept">Department</label><select id="dept" name="dept"><option value="">All departments</option><?php foreach ($departments as $department): ?><option value="<?= (int)$department['dept_ID'] ?>" <?= $deptID===(int)$department['dept_ID']?'selected':'' ?>><?= e($department['dept_Name']) ?></option><?php endforeach; ?></select></div>
				<button type="submit">Apply filters</button>
			</form>
		</section>

		<?php if ($semesterID < 1): ?><p class="stat-state stat-empty-state">No semester records are available for this dashboard.</p><?php endif; ?>
		<section class="stat-section" aria-labelledby="population-heading">
			<div class="stat-section-title"><div><p class="stat-kicker">Student and faculty population</p><h2 id="population-heading">Academic profile</h2></div><span><?= e($semesterName) ?></span></div>
			<div class="stat-grid">
				<?php $graph('Undergraduate vs Graduate', 'Student records grouped by academic level.', $chartData['student_level'] ?? [], [['key'=>'value','label'=>'Students']]); ?>
				<?php $graph('Undergraduate classification', 'Freshman through senior status calculated from official earned credits; no academic records are changed.', $chartData['student_year'] ?? [], [['key'=>'value','label'=>'Students']]); ?>
				<?php $graph('Full-Time vs Part-Time students', 'Recorded subtype classification across both academic levels.', $chartData['student_load'] ?? [], [['key'=>'value','label'=>'Students']]); ?>
				<?php $graph('Faculty workload classification', 'Calculated from active assigned course credits for the selected semester.', $chartData['faculty_workload'] ?? [], [['key'=>'value','label'=>'Faculty']]); ?>
			</div>
		</section>

		<section class="stat-section" aria-labelledby="enrollment-heading">
			<div class="stat-section-title"><div><p class="stat-kicker">Registration</p><h2 id="enrollment-heading">Enrollment patterns</h2></div><span>Selected term: <?= e($semesterName) ?></span></div>
			<div class="stat-grid">
				<?php $graph('Enrollment by semester', 'Enrollment rows across the 12 most recent terms; semester filter does not narrow this trend.', $chartData['enrollment_semester'] ?? [], [['key'=>'value','label'=>'Registrations']]); ?>
				<?php $graph('Enrollment by department', 'Active section registrations grouped by course department.', $chartData['enrollment_department'] ?? [], [['key'=>'value','label'=>'Registrations']]); ?>
				<?php $graph('Enrollment by major', 'Registrations grouped across declared primary and additional majors.', $chartData['enrollment_major'] ?? [], [['key'=>'value','label'=>'Registrations']]); ?>
				<?php $graph('Enrollment by minor', 'Registrations grouped by declared minors.', $chartData['enrollment_minor'] ?? [], [['key'=>'value','label'=>'Registrations']]); ?>
			</div>
		</section>

		<section class="stat-section" aria-labelledby="academic-heading">
			<div class="stat-section-title"><div><p class="stat-kicker">Academic progress</p><h2 id="academic-heading">Grades and requirements</h2></div><span>Published grades only</span></div>
			<div class="stat-grid">
				<?php $graph('Published midterm grade distribution', 'Midterms marked published in the selected term.', $chartData['midterm_grades'] ?? [], [['key'=>'value','label'=>'Grades']]); ?>
				<?php $graph('Published final grade distribution', 'Final grades marked published in the selected term.', $chartData['final_grades'] ?? [], [['key'=>'value','label'=>'Grades']]); ?>
				<?php $graph('Mapped major and minor requirements', 'Course requirement rows evaluated against official grades and current enrollments; every declared mapping is counted.', $chartData['program_audit'] ?? [], [['key'=>'value','label'=>'Requirement rows']]); ?>
				<?php $graph('General Education areas', 'Area status uses its configured minimum course and credit totals; eligible course options are not treated as separate required courses.', $chartData['general_education'] ?? [], [['key'=>'value','label'=>'Student-area records']]); ?>
			</div>
		</section>

		<section class="stat-section" aria-labelledby="operations-heading">
			<div class="stat-section-title"><div><p class="stat-kicker">Operations</p><h2 id="operations-heading">Sections, holds and seats</h2></div></div>
			<div class="stat-grid">
				<?php $graph('Active vs cancelled sections', 'Section records in the selected term.', $chartData['section_status'] ?? [], [['key'=>'value','label'=>'Sections']]); ?>
				<?php $graph('Student holds by category', 'Hold records grouped by their configured category.', $chartData['holds'] ?? [], [['key'=>'value','label'=>'Holds']]); ?>
				<?php $graph('Course capacity and available seats', 'Top 12 active courses by scheduled room capacity; available seats are capacity less distinct registrations.', $chartData['course_capacity'] ?? [], [['key'=>'capacity','label'=>'Capacity'],['key'=>'available','label'=>'Available']]); ?>
			</div>
		</section>

		<section class="stat-section stat-details-section" aria-labelledby="reports-heading">
			<div class="stat-section-title"><div><p class="stat-kicker">Supporting tools</p><h2 id="reports-heading">Read-only reports and records</h2></div><span>Student identities are omitted</span></div>
			<div class="stat-details-grid">
				<details class="stat-detail"><summary>Master Schedule</summary><p>At most 60 sections are shown. Use the existing full schedule for searching, sorting and CSV export.</p>
					<?php $rows=[]; foreach (($detailData['master_schedule']??[]) as $r) $rows[]=[(string)$r['CRN'],(string)$r['course_ID'],(string)$r['course_Name'],implode(', ',array_map(static fn($d)=>substr((string)$d,0,3),$r['days']??[])),implode('; ',$r['meeting_Labels']??[]),(string)($r['faculty_Name']??'Unassigned'),(string)($r['enrolled']??0),((int)($r['is_Cancelled']??0)===1?'Cancelled':'Active')]; $table(['CRN','Course','Name','Days','Meeting','Instructor','Enrolled','Status'],$rows); ?>
					<p><a href="<?= e(url('statstaff/master-schedule.php?'.http_build_query(['semester'=>$semesterID,'dept'=>$deptID]))) ?>">Open full Master Schedule</a></p>
				</details>
				<details class="stat-detail"><summary>Anonymous section rosters</summary><p>Enrollment counts only; no student names or IDs are included.</p>
					<?php $rows=[]; foreach (($detailData['rosters']??[]) as $r) $rows[]=[(string)$r['CRN'],(string)$r['course_ID'],(string)$r['course_Name'],(string)$r['enrolled'],(string)$r['status']]; $table(['CRN','Course','Name','Enrolled','Status'],$rows); ?>
				</details>
				<details class="stat-detail"><summary>Published grade detail</summary><p>Published grade counts grouped by course. Individual grades are never displayed.</p>
					<?php $rows=[]; foreach (($detailData['grades']??[]) as $r) $rows[]=[(string)$r['course_ID'],(string)$r['course_Name'],(string)$r['component'],(string)$r['grade'],(string)$r['students']]; $table(['Course','Name','Component','Grade','Count'],$rows); ?>
				</details>
				<details class="stat-detail"><summary>Degree Audit summary</summary><p>Aggregate requirement rows by audit status.</p>
					<?php $rows=[]; foreach (($detailData['audit']??[]) as $r) $rows[]=[(string)$r['label'],(string)$r['value']]; $table(['Status','Requirement rows'],$rows); ?>
				</details>
				<details class="stat-detail"><summary>Student holds</summary><p>Only hold categories and totals are shown.</p>
					<?php $rows=[]; foreach (($detailData['holds']??[]) as $r) $rows[]=[(string)$r['category'],(string)$r['count']]; $table(['Category','Count'],$rows); ?>
				</details>
				<details class="stat-detail"><summary>Academic Calendar</summary><p>Semester dates and stored academic deadlines.</p>
					<?php $rows=[]; foreach (($detailData['calendar']??[]) as $r) $rows[]=[(string)$r['semester_Name'],(string)($r['semester_Start']??''),(string)($r['semester_End']??''),(string)($r['registration_Start']??''),(string)($r['registration_End']??''),(string)($r['drop_Deadline']??''),(string)($r['grade_Deadline']??'')]; $table(['Semester','Start','End','Registration opens','Registration closes','Drop deadline','Grade deadline'],$rows); ?>
				</details>
				<details class="stat-detail"><summary>Course Catalog</summary><p>At most 80 courses are shown; filter by department above.</p>
					<?php $rows=[]; foreach (($detailData['catalog']??[]) as $r) $rows[]=[(string)$r['course_ID'],(string)$r['course_Name'],(string)$r['course_Credits'],(string)$r['course_Type'],(string)$r['dept_Name']]; $table(['Course ID','Name','Credits','Level','Department'],$rows); ?>
				</details>
				<details class="stat-detail"><summary>Existing anonymous reports and CSV exports</summary><p>The established read-only report module remains available with its CSV exports. Its results are aggregate and do not expose student identities.</p><ul class="stat-report-links">
					<li><a href="<?= e(url('statstaff/reports.php?'.http_build_query(['report'=>'course_enrollment','semester'=>$semesterID,'dept'=>$deptID]))) ?>">Course enrollment totals</a></li>
					<li><a href="<?= e(url('statstaff/reports.php?'.http_build_query(['report'=>'grade_summary','semester'=>$semesterID,'dept'=>$deptID]))) ?>">Published grade summary</a></li>
					<li><a href="<?= e(url('statstaff/reports.php?'.http_build_query(['report'=>'level_totals','semester'=>$semesterID]))) ?>">Undergraduate and graduate totals</a></li>
					<li><a href="<?= e(url('statstaff/reports.php?'.http_build_query(['report'=>'section_utilization','semester'=>$semesterID,'dept'=>$deptID]))) ?>">Section utilization</a></li>
					<li><a href="<?= e(url('statstaff/reports.php?'.http_build_query(['report'=>'enrollment_trends','dept'=>$deptID]))) ?>">Enrollment trends</a></li>
					<li><a href="<?= e(url('statstaff/reports.php?'.http_build_query(['report'=>'department_summary','semester'=>$semesterID,'dept'=>$deptID]))) ?>">Department summary</a></li>
				</ul></details>
			</div>
		</section>
		<footer class="stat-footer">Statistics Staff access is read-only. Values are queried from the selected live database; no student-level records appear on this page.</footer>
	</main>
</body>
</html>
