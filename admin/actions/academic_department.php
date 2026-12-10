<?php

declare(strict_types=1);
require_once __DIR__ . '/../internal_access_guard.php';
admin_block_direct_include(__FILE__);


// Academic actions: create a department and update department contact details.
//
// Uses $pdo, $error from the entry point.
//
// Read-only users (StatStaff) are blocked from all write operations.
require_write_access();

if ($action === 'create_department') {
	$name = trim((string) ($_POST['dept_name'] ?? ''));
	$email = strtolower(post_str('email', 255));
	$phone = post_str('phone', 20);
	$manager = trim((string) ($_POST['dept_manager'] ?? ''));
	$officeID = post_int('office_id') ?? 0;
	$chairID = post_int('chair_id') ?? 0;
	$validOffice = $officeID > 0 && one($pdo, 'SELECT office_ID FROM Office WHERE office_ID = ?', [$officeID]);
	$validChair = $chairID > 0 && one($pdo, 'SELECT faculty_ID FROM Faculty WHERE faculty_ID = ?', [$chairID]);
	if ($name === '' || mb_strlen($name, 'UTF-8') > 100 || preg_match('/[\x00-\x1F\x7F]/', $name)
		|| !valid_email($email) || mb_strlen($email, 'UTF-8') > 255
		|| $phone === '' || !preg_match('/^[0-9+(). x-]{7,20}$/', $phone)
		|| $manager === '' || mb_strlen($manager, 'UTF-8') > 100 || preg_match('/[\x00-\x1F\x7F]/', $manager)
		|| !$validOffice || !$validChair) {
		$error = 'Complete the department name, valid contact details, manager, office, and existing faculty chair.';
		return;
	}
	$lockName = 'ashford_department_create';
	$lock = one($pdo, 'SELECT GET_LOCK(?, 5) AS acquired', [$lockName]);
	if ((int) ($lock['acquired'] ?? 0) !== 1) {
		$error = 'Department creation is busy. Please try again.';
		return;
	}
	try {
		$duplicate = one($pdo, 'SELECT dept_ID FROM Department WHERE LOWER(TRIM(dept_Name)) = LOWER(TRIM(?)) OR LOWER(Email) = LOWER(?) LIMIT 1', [$name, $email]);
		if ($duplicate) {
			$error = 'A department with this name or email already exists.';
			return;
		}
		$pdo->beginTransaction();
		$nextID = (int) (one($pdo, 'SELECT COALESCE(MAX(dept_ID), 0) + 1 AS next_id FROM Department FOR UPDATE')['next_id'] ?? 0);
		if ($nextID < 1) throw new RuntimeException('A department ID could not be allocated.');
		$pdo->prepare('INSERT INTO Department (dept_ID, dept_Name, office_ID, Email, Phone_No, chair_ID, dept_Manager) VALUES (?, ?, ?, ?, ?, ?, ?)')->execute([$nextID, $name, $officeID, $email, $phone, $chairID, $manager]);
		audit_log($pdo, 'Create', 'Department', (string) $nextID, 'Department created');
		$pdo->commit();
		redirect_with_flash(url('admin/academic.php?tab=departments'), 'success', 'Department created.');
	} catch (Throwable $e) {
		if ($pdo->inTransaction()) $pdo->rollBack();
		if ($e instanceof PDOException && $e->getCode() === '23000') $error = 'A department with this name or email already exists, or a selected relationship is invalid.';
		else $error = 'Department creation failed. No changes were saved.';
	} finally {
		$pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$lockName]);
	}
	return;
}

$deptID = post_int('dept_id') ?? 0;
$email = post_str('email', 255);
$phone = post_str('phone', 20);
$chairID = post_int('chair_id');

if ($deptID <= 0 || $email === '' || $phone === '') {
	$error = 'Department email and phone are required.';
	return;
}

$validChair = $chairID > 0 && one(
    $pdo,
    "SELECT fd.faculty_ID
     FROM Faculty_Department fd
     JOIN Faculty f ON f.faculty_ID = fd.faculty_ID
     WHERE fd.faculty_ID = ?
       AND fd.dept_ID = ?
       AND fd.percent_Time > 0",
    [$chairID, $deptID]
);

if (!$validChair) {
    $error = 'The selected faculty chair must be affiliated with this department.';
    return;
}

$pdo->prepare(
	'UPDATE Department SET Email = ?, Phone_No = ?, chair_ID = ? WHERE dept_ID = ?'
)->execute([$email, $phone, $chairID, $deptID]);

audit_log($pdo, 'Update', 'Department', (string) $deptID, 'Department updated');

redirect_with_flash(url('admin/academic.php?tab=departments'), 'success', 'Department updated.');
