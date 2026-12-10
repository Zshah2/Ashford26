<?php

declare(strict_types=1);
require_once __DIR__ . '/../internal_access_guard.php';
admin_block_direct_include(__FILE__);

require_write_access();
require_once __DIR__ . '/users_create_records.php';

$values = [
	'first_name' => trim(post_str('first_name', 50)),
	'last_name' => trim(post_str('last_name', 50)),
	'user_email' => trim(post_str('user_email', 255)),
	'user_role' => post_str('user_role', 20),
	'dob' => trim((string) ($_POST['dob'] ?? '')),
	'dob_month' => post_str('dob_month', 2),
	'dob_day' => post_str('dob_day', 2),
	'dob_year' => post_str('dob_year', 4),
	'major_id' => post_str('major_id', 20),
	'student_type' => post_str('student_type', 20),
	'undergraduate_student_type' => post_str('undergraduate_student_type', 20),
	'faculty_type' => post_str('faculty_type', 20),
	'faculty_rank' => trim(post_str('faculty_rank', 50)),
	'office_id' => post_str('office_id', 20),
	'department_ids' => array_values(array_map('strval', (array) ($_POST['department_ids'] ?? []))),
	'security_level' => post_str('security_level', 20),
	'employment_type' => post_str('employment_type', 20),
];
$submittedPassword = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
$confirmedPassword = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';
$fail = static function (string $message) use ($values): never {
	$_SESSION['users_create_values'] = $values;
	$_SESSION['users_create_error'] = $message;
	header('Location: ' . url('admin/users.php?tab=create'));
	exit;
};

$allowedRoles = ['Student', 'Faculty', 'StatStaff'];
if ($isLockManager) $allowedRoles[] = 'Admin';
if (!$isFullAccess || !in_array($values['user_role'], $allowedRoles, true)) $fail('You are not permitted to create that account role.');
foreach (['first_name', 'last_name'] as $field) {
	if ($values[$field] === '' || mb_strlen($values[$field], 'UTF-8') > 50 || !preg_match("/^[\p{L}\p{M}]+(?:[ '\u{2019}-][\p{L}\p{M}]+)*$/u", $values[$field])) $fail('Enter a valid first and last name.');
}
$email = $values['user_email'];
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255 || strtolower(substr(strrchr($email, '@') ?: '', 1)) !== 'ashford.edu') $fail('Enter a valid @ashford.edu university email address.');
$dob = DateTimeImmutable::createFromFormat('!Y-m-d', $values['dob']);
$dobErrors = DateTimeImmutable::getLastErrors();
if (!$dob || ($dobErrors && ($dobErrors['warning_count'] || $dobErrors['error_count'])) || $dob->format('Y-m-d') !== $values['dob'] || $dob > new DateTimeImmutable('today')) $fail('Enter a valid date of birth that is not in the future.');
if ($values['user_role'] === 'Faculty' && $dob > new DateTimeImmutable('today -25 years')) $fail('Faculty members must be at least 25 years old.');

if (!mb_check_encoding($submittedPassword, 'UTF-8') || !mb_check_encoding($confirmedPassword, 'UTF-8')) $fail('Enter a valid password.');
if (mb_strlen($submittedPassword, 'UTF-8') < 8) $fail('Password must be at least 8 characters.');
if (!hash_equals($submittedPassword, $confirmedPassword)) $fail('Password and Confirm Password must match.');

$duplicate = one($pdo, 'SELECT user_ID FROM Login WHERE LOWER(user_Email) = LOWER(?) LIMIT 1', [$email]);
if ($duplicate) $fail('An account with this email already exists.');

try {
	if ($values['user_role'] === 'Student') {
		$majorID = filter_var($values['major_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		$major = $majorID ? one($pdo, 'SELECT major_ID, dept_ID FROM Major WHERE major_ID = ?', [$majorID]) : null;
		if (!$major || !in_array($values['student_type'], ['Undergraduate', 'Graduate'], true) || ($values['student_type'] === 'Undergraduate' && !in_array($values['undergraduate_student_type'], ['Full-Time', 'Part-Time'], true))) $fail('Select a valid major, academic level, and enrollment type.');
	}
	if ($values['user_role'] === 'Faculty') {
		$officeID = filter_var($values['office_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		if (!$officeID || !one($pdo, 'SELECT o.office_ID FROM Office o WHERE o.office_ID = ? AND NOT EXISTS (SELECT 1 FROM Faculty f WHERE f.office_ID=o.office_ID)', [$officeID])) $fail('Select an available office that is not assigned to another faculty member.');
		if (!in_array($values['faculty_type'], ['Full-Time', 'Part-Time'], true) || $values['faculty_rank'] === '') $fail('Complete all required faculty information.');
		$departmentIDs = array_map(static fn($id) => filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0, $values['department_ids']);
		$departmentCount = count($departmentIDs);
		$validDepartmentCount = $values['faculty_type'] === 'Part-Time'
			? $departmentCount === 1
			: $departmentCount >= 1 && $departmentCount <= 3;
		if (!$validDepartmentCount || count(array_unique($departmentIDs)) !== $departmentCount || in_array(0, $departmentIDs, true)) {
			$fail($values['faculty_type'] === 'Part-Time'
				? 'Assign exactly one teaching department to part-time faculty.'
				: 'Assign one to three teaching departments to full-time faculty.');
		}
		$marks = implode(',', array_fill(0, count($departmentIDs), '?'));
		if (count(all_rows($pdo, "SELECT dept_ID FROM Department WHERE dept_ID IN ($marks)", $departmentIDs)) !== count($departmentIDs)) $fail('One or more selected teaching departments are invalid.');
	}
	if ($values['user_role'] === 'Admin' && !in_array($values['security_level'], ['Full-Access', 'Read-Only'], true)) $fail('Select a valid administrator access level.');
	if ($values['user_role'] === 'StatStaff' && !in_array($values['employment_type'], ['Full-Time', 'Part-Time'], true)) $fail('Select a valid employment type.');

	$pdo->beginTransaction();
	$duplicate = one($pdo, 'SELECT user_ID FROM Login WHERE LOWER(user_Email) = LOWER(?) LIMIT 1 FOR UPDATE', [$email]);
	if ($duplicate) {
		$pdo->rollBack();
		$fail('An account with this email already exists.');
	}
	$userID = next_user_id($pdo, $values['user_role']);
	$pdo->prepare('INSERT INTO User (user_ID, first_Name, middle_Name, last_Name, gender, DOB, street, city, state, zip_Code, user_Type, is_active) VALUES (?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, 1)')->execute([
		$userID, $values['first_name'], $values['last_name'], 'Other', $dob->format('Y-m-d'), 'N/A', 'N/A', 'N/A', '00000', $values['user_role'],
	]);
	$passwordHash = password_hash($submittedPassword, PASSWORD_DEFAULT);
	if (!is_string($passwordHash) || $passwordHash === '') throw new RuntimeException('Password hashing failed.');
	$pdo->prepare('INSERT INTO Login (user_ID, user_Email, user_Password, no_Of_Tries, lock_var, user_Type) VALUES (?, ?, ?, 0, 0, ?)')->execute([$userID, $email, $passwordHash, $values['user_role']]);
	if ($values['user_role'] === 'Student') create_student_record($pdo, $userID);
	elseif ($values['user_role'] === 'Faculty') create_faculty_record($pdo, $userID);
	else create_staff_record($pdo, $userID, $values['user_role']);
	audit_log($pdo, 'Create', $values['user_role'], (string) $userID, 'Admin portal account creation; initial password assigned');
	$pdo->commit();
	$_SESSION['users_create_result'] = [
		'type' => 'success',
		'message' => "Account {$userID} created successfully. The account is active, unlocked, and ready for immediate sign-in.",
		'user_id' => $userID,
	];
	unset($_SESSION['users_create_values']);
} catch (Throwable $e) {
	if ($pdo->inTransaction()) $pdo->rollBack();
	error_log('User creation failed: ' . $e->getMessage());
	$_SESSION['users_create_values'] = $values;
	$_SESSION['users_create_error'] = 'The account could not be created. No account records were kept; check the details and try again.';
}
