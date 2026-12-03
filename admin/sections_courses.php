<?php
declare(strict_types=1);

require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/helpers.php';

require_role(['Admin']);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$courses = all_rows(
	$pdo,
	"SELECT c.course_ID, c.course_Name, c.course_Type, c.course_Credits, c.dept_ID, d.dept_Name
	FROM Course c
	JOIN Department d ON d.dept_ID = c.dept_ID
	ORDER BY CASE WHEN c.course_ID REGEXP '^[A-Za-z]{2}' THEN 0 ELSE 1 END, c.course_ID ASC"
);
usort($courses, static function (array $a, array $b): int {
	$idA = (string) $a['course_ID'];
	$idB = (string) $b['course_ID'];
	$validA = preg_match('/^[A-Za-z]{2}/', $idA) === 1;
	$validB = preg_match('/^[A-Za-z]{2}/', $idB) === 1;
	if ($validA !== $validB) return $validA ? -1 : 1;
	return strnatcasecmp($idA, $idB);
});

echo json_encode(['courses' => $courses], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
