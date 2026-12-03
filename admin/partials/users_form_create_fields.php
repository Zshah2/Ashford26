<?php

declare(strict_types=1);
require_once __DIR__ . '/../internal_access_guard.php';
admin_block_direct_include(__FILE__);

$createValues = is_array($usersCreateValues ?? null) ? $usersCreateValues : [];
$createValue = static fn(string $key, string $fallback = ''): string => (string) ($createValues[$key] ?? $fallback);
$selectedDepartments = array_map('strval', (array) ($createValues['department_ids'] ?? []));
?>
<fieldset class="user-create-section user-create-role-fields" id="student-fields" data-role-fields="Student" hidden disabled aria-labelledby="student-fields-heading">
  <legend class="user-create-section-heading"><span id="student-fields-heading">Student Information</span></legend>
  <div class="user-create-grid user-create-grid-three">
    <div class="user-create-field">
      <label for="major_id">Primary Major <span class="user-create-required" aria-hidden="true">*</span></label>
      <select name="major_id" id="major_id" required>
        <option value="">Select a major</option>
        <?php foreach ($majors as $major): ?><option value="<?= e($major['major_ID']) ?>" <?= $createValue('major_id') === (string) $major['major_ID'] ? 'selected' : '' ?>><?= e($major['major_Name']) ?></option><?php endforeach; ?>
      </select>
      <small id="major-id-message" class="user-create-message" aria-live="polite"></small>
    </div>
    <div class="user-create-field">
      <label for="student_type">Academic Level <span class="user-create-required" aria-hidden="true">*</span></label>
      <select name="student_type" id="student_type" required>
        <option value="Undergraduate" <?= $createValue('student_type', 'Undergraduate') === 'Undergraduate' ? 'selected' : '' ?>>Undergraduate</option>
        <option value="Graduate" <?= $createValue('student_type') === 'Graduate' ? 'selected' : '' ?>>Graduate</option>
      </select>
    </div>
    <div class="user-create-field" id="undergraduate-type-field">
      <label for="undergraduate_student_type">Enrollment Type <span class="user-create-required" aria-hidden="true">*</span></label>
      <select name="undergraduate_student_type" id="undergraduate_student_type" required>
        <option value="Full-Time" <?= $createValue('undergraduate_student_type', 'Full-Time') === 'Full-Time' ? 'selected' : '' ?>>Full-Time</option>
        <option value="Part-Time" <?= $createValue('undergraduate_student_type') === 'Part-Time' ? 'selected' : '' ?>>Part-Time</option>
      </select>
    </div>
  </div>
</fieldset>

<fieldset class="user-create-section user-create-role-fields" id="faculty-fields" data-role-fields="Faculty" hidden disabled aria-labelledby="faculty-fields-heading">
  <legend class="user-create-section-heading"><span id="faculty-fields-heading">Faculty Information</span><small>Faculty must be at least 25 years old.</small></legend>
  <div class="user-create-grid user-create-grid-three">
    <div class="user-create-field">
      <label for="faculty_type">Faculty Type <span class="user-create-required" aria-hidden="true">*</span></label>
      <select name="faculty_type" id="faculty_type" required>
        <option value="">Select employment type</option>
        <option value="Full-Time" <?= $createValue('faculty_type', 'Full-Time') === 'Full-Time' ? 'selected' : '' ?>>Full-Time</option>
        <option value="Part-Time" <?= $createValue('faculty_type') === 'Part-Time' ? 'selected' : '' ?>>Part-Time</option>
      </select>
      <small id="faculty-type-message" class="user-create-message" aria-live="polite"></small>
    </div>
    <div class="user-create-field">
      <label for="faculty_rank">Faculty Rank <span class="user-create-required" aria-hidden="true">*</span></label>
      <input type="text" name="faculty_rank" id="faculty_rank" maxlength="50" placeholder="e.g. Assistant Professor" value="<?= e($createValue('faculty_rank')) ?>" required>
      <small id="faculty-rank-message" class="user-create-message" aria-live="polite"></small>
    </div>
    <div class="user-create-field">
      <label for="specialty">Specialty <span class="user-create-required" aria-hidden="true">*</span></label>
      <input type="text" name="specialty" id="specialty" maxlength="100" placeholder="e.g. Software Engineering" value="<?= e($createValue('specialty')) ?>" required>
      <small id="specialty-message" class="user-create-message" aria-live="polite"></small>
    </div>
    <div class="user-create-field">
      <label for="office_id">Office <span class="user-create-required" aria-hidden="true">*</span></label>
      <select name="office_id" id="office_id" required>
        <option value="">Select an available office</option>
        <?php foreach ($offices as $office): ?><option value="<?= e($office['office_ID']) ?>" <?= $createValue('office_id') === (string) $office['office_ID'] ? 'selected' : '' ?>><?= e($office['Bldg_Name']) ?> · <?= e($office['room_Number']) ?></option><?php endforeach; ?>
      </select>
      <small id="office-message" class="user-create-message" aria-live="polite"></small>
    </div>
    <div class="user-create-field user-create-department-field">
      <label for="department-search">Teaching Departments <span class="user-create-required" aria-hidden="true">*</span></label>
      <input id="department-search" type="search" autocomplete="off" placeholder="Search and select departments" aria-describedby="department-count department-message">
      <div id="department-options" class="user-create-department-options" role="group" aria-label="Teaching departments">
        <?php foreach ($facultyDepartments as $department): $departmentID = (string) $department['dept_ID']; ?>
          <label class="user-create-department-option" data-department-option data-search="<?= e(mb_strtolower((string) $department['dept_Name'], 'UTF-8')) ?>">
            <input type="checkbox" name="department_ids[]" value="<?= e($departmentID) ?>" data-department-name="<?= e((string) $department['dept_Name']) ?>" <?= in_array($departmentID, $selectedDepartments, true) ? 'checked' : '' ?>>
            <span><?= e((string) $department['dept_Name']) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
      <div id="selected-departments" class="user-create-department-tags" aria-label="Selected teaching departments"></div>
      <small id="department-count" class="user-create-hint" role="status" aria-live="polite">0 of 3 departments selected.</small>
      <small id="department-message" class="user-create-message" aria-live="polite"></small>
    </div>
  </div>
</fieldset>

<fieldset class="user-create-section user-create-role-fields" id="admin-fields" data-role-fields="Admin" hidden disabled aria-labelledby="admin-fields-heading">
  <legend class="user-create-section-heading"><span id="admin-fields-heading">Administrator Information</span></legend>
  <div class="user-create-grid user-create-grid-three">
    <div class="user-create-field">
      <label for="security_level">Access Level <span class="user-create-required" aria-hidden="true">*</span></label>
      <select name="security_level" id="security_level" required>
        <option value="Full-Access" <?= $createValue('security_level', 'Full-Access') === 'Full-Access' ? 'selected' : '' ?>>Full-Access</option>
        <option value="Read-Only" <?= $createValue('security_level') === 'Read-Only' ? 'selected' : '' ?>>Read-Only</option>
      </select>
    </div>
  </div>
</fieldset>

<fieldset class="user-create-section user-create-role-fields" id="statstaff-fields" data-role-fields="StatStaff" hidden disabled aria-labelledby="statstaff-fields-heading">
  <legend class="user-create-section-heading"><span id="statstaff-fields-heading">Statistics Staff Information</span></legend>
  <div class="user-create-grid user-create-grid-three">
    <div class="user-create-field">
      <label for="employment_type">Employment Type <span class="user-create-required" aria-hidden="true">*</span></label>
      <select name="employment_type" id="employment_type" required>
        <option value="Full-Time" <?= $createValue('employment_type', 'Full-Time') === 'Full-Time' ? 'selected' : '' ?>>Full-Time</option>
        <option value="Part-Time" <?= $createValue('employment_type') === 'Part-Time' ? 'selected' : '' ?>>Part-Time</option>
      </select>
    </div>
  </div>
</fieldset>
