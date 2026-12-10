<?php

declare(strict_types=1);
require_once __DIR__ . '/internal_access_guard.php';
admin_block_direct_include(__FILE__);


// Data for the academic management page.

$departments = all_rows(
	$pdo,
	"SELECT d.*, CONCAT(u.first_Name, ' ', u.last_Name) AS chair_Name
	FROM Department d
	LEFT JOIN User u ON u.user_ID = d.chair_ID
	ORDER BY d.dept_ID ASC"
);

require_once __DIR__ . '/academic_course_helpers.php';
require_once __DIR__ . '/academic_prerequisite_helpers.php';
$departmentPrefixes = academic_department_prefixes($pdo);

$facultyChairs = all_rows(
	$pdo,
	"SELECT f.faculty_ID, CONCAT(u.first_Name, ' ', u.last_Name) AS name
	FROM Faculty f
	JOIN User u ON u.user_ID = f.faculty_ID
	ORDER BY name"
);
$departmentChairRows = all_rows($pdo, "
    SELECT DISTINCT
        fd.dept_ID,
        f.faculty_ID,
        CONCAT_WS(' ', u.first_Name, u.last_Name) AS name,
        fd.percent_Time
    FROM Faculty_Department fd
    JOIN Faculty f ON f.faculty_ID = fd.faculty_ID
    JOIN User u ON u.user_ID = f.faculty_ID
    WHERE fd.percent_Time > 0
    ORDER BY fd.dept_ID, name, f.faculty_ID
");

$facultyChairsByDepartment = [];

foreach ($departmentChairRows as $chairRow) {
    $facultyChairsByDepartment[(int)$chairRow['dept_ID']][] = $chairRow;
}

$departmentOffices = all_rows($pdo, "SELECT o.office_ID, r.room_Number, b.Bldg_Name FROM Office o JOIN Room r ON r.room_ID=o.office_ID JOIN Building b ON b.Bldg_ID=r.Bldg_ID ORDER BY b.Bldg_Name,r.room_Number");

$courses = all_rows(
	$pdo,
	"SELECT c.*, d.dept_Name, restriction.course_ID AS restricted_course_ID, restriction.alternative_course_ID
	FROM Course c
	JOIN Department d ON d.dept_ID = c.dept_ID
	LEFT JOIN Academic_Course_Offering_Restriction restriction ON restriction.course_ID=c.course_ID AND restriction.is_active=1
	ORDER BY
        CASE
            WHEN c.course_ID REGEXP '^[A-Za-z]{2}'
            THEN 0
            ELSE 1
        END,
        c.course_ID ASC"
);


// Display prefixed course IDs first.
usort($courses, static function (array $a, array $b): int {
    $idA = (string) $a['course_ID'];
    $idB = (string) $b['course_ID'];

    $validA = preg_match('/^[A-Za-z]{2}/', $idA) === 1;
    $validB = preg_match('/^[A-Za-z]{2}/', $idB) === 1;

    if ($validA !== $validB) {
        return $validA ? -1 : 1;
    }

    return strnatcasecmp($idA, $idB);
});

$academicCounts = [
	'departments' => (int) one($pdo, 'SELECT COUNT(*) AS total FROM Department')['total'],
	'courses' => (int) one($pdo, 'SELECT COUNT(*) AS total FROM Course')['total'],
	'majors' => (int) one($pdo, 'SELECT COUNT(*) AS total FROM Major')['total'],
	'minors' => (int) one($pdo, 'SELECT COUNT(*) AS total FROM Minor')['total'],
];

$prerequisites = all_rows(
	$pdo,
	"SELECT cp.course_ID, cp.prerequisite_course_ID, cp.min_Grade_Req,
			c1.course_Name AS course_Name, c2.course_Name AS prereq_Name, COALESCE(g.group_Operator,'AND') AS group_Operator, COALESCE(g.group_Order,1) AS group_Order
	FROM Course_Prerequisite cp
	LEFT JOIN Course_Prerequisite_Group g ON g.course_ID=cp.course_ID
	LEFT JOIN Course_Prerequisite_Group_Member gm ON gm.group_ID=g.group_ID AND gm.prerequisite_course_ID=cp.prerequisite_course_ID
	JOIN Course c1 ON c1.course_ID = cp.course_ID
	JOIN Course c2 ON c2.course_ID = cp.prerequisite_course_ID
	ORDER BY cp.course_ID ASC, cp.prerequisite_course_ID ASC"
);

$courseOptions = all_rows(
	$pdo,
	"SELECT c.course_ID, c.course_Name, c.course_Type, c.dept_ID, d.dept_Name
	FROM Course c
	JOIN Department d ON d.dept_ID = c.dept_ID
	ORDER BY d.dept_Name, c.course_ID"
);

$selectedPrereqCourseID = get_str('course_id', 10);
if ($selectedPrereqCourseID === '' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
	$selectedPrereqCourseID = post_str('return_course_id', 10);
}
if ($selectedPrereqCourseID !== '' && !in_array($selectedPrereqCourseID, array_column($courseOptions, 'course_ID'), true)) {
	$selectedPrereqCourseID = '';
}
if ($selectedPrereqCourseID === '' && $courseOptions) {
	$selectedPrereqCourseID = (string) ($prerequisites[0]['course_ID'] ?? $courseOptions[0]['course_ID']);
}
$selectedPrereqCourse = $selectedPrereqCourseID !== ''
	? one($pdo, 'SELECT course_ID, course_Name, course_Type FROM Course WHERE course_ID = ?', [$selectedPrereqCourseID])
	: null;
$selectedPrerequisites = $selectedPrereqCourseID !== ''
	? all_rows($pdo, "SELECT cp.course_ID, cp.prerequisite_course_ID, cp.min_Grade_Req,
		c.course_Name, p.course_Name AS prereq_Name, COALESCE(g.group_Operator,'AND') AS group_Operator, COALESCE(g.group_Order,1) AS group_Order
		FROM Course_Prerequisite cp
		LEFT JOIN Course_Prerequisite_Group g ON g.course_ID=cp.course_ID
		LEFT JOIN Course_Prerequisite_Group_Member gm ON gm.group_ID=g.group_ID AND gm.prerequisite_course_ID=cp.prerequisite_course_ID
		JOIN Course c ON c.course_ID = cp.course_ID
		JOIN Course p ON p.course_ID = cp.prerequisite_course_ID
		WHERE cp.course_ID = ?
		ORDER BY cp.course_ID ASC, cp.prerequisite_course_ID ASC", [$selectedPrereqCourseID])
	: [];
$prerequisiteContext = academic_prerequisite_context($pdo);
$prerequisiteCandidates = $selectedPrereqCourseID !== ''
	? academic_prerequisite_candidates($prerequisiteContext, $selectedPrereqCourseID)
	: [];
$pendingPrerequisiteReviews = [];
if ($selectedPrereqCourseID !== '' && !empty($prerequisiteContext['review_table_available'])) {
	$pendingPrerequisiteReviews = all_rows(
		$pdo,
		"SELECT r.course_ID,r.prerequisite_course_ID,r.min_Grade_Req,
		        target.course_Name AS course_Name, prereq.course_Name AS prereq_Name
		 FROM Prerequisite_Review r
	 JOIN Course target ON target.course_ID=r.course_ID
	 JOIN Course prereq ON prereq.course_ID=r.prerequisite_course_ID
	 WHERE r.course_ID=? AND r.review_Status='Pending'
	 ORDER BY r.prerequisite_course_ID",
		[$selectedPrereqCourseID]
	);
}

$editCourseID = get_str('edit_course', 10);

$editCourse = null;

if ($editCourseID !== '') {
	$editCourse = one(
		$pdo,
		'SELECT * FROM Course WHERE course_ID = ?',
		[$editCourseID]
	);
}

$editRelationshipCounts = $editCourse !== null
	? academic_course_relationship_counts($pdo, (string) $editCourse['course_ID'])
	: [];

require_once __DIR__ . '/academic_program_data.php';
