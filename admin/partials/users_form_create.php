<?php

declare(strict_types=1);
require_once __DIR__ . '/../internal_access_guard.php';
admin_block_direct_include(__FILE__);

$createValues = is_array($usersCreateValues ?? null) ? $usersCreateValues : [];
$createValue = static fn(string $key, string $fallback = ''): string => (string) ($createValues[$key] ?? $fallback);
$selectedDepartments = array_map('strval', (array) ($createValues['department_ids'] ?? []));
$showAccountResult = is_array($usersCreateResult ?? null);
?>
<link rel="stylesheet" href="<?= e(url('assets/css/admin-user-create.css')) ?>">

<section class="card user-create-card" aria-labelledby="user-create-title">
  <header class="user-create-heading">
    <div>
      <p class="dashboard-eyebrow">Accounts</p>
      <h2 id="user-create-title">Create Account</h2>
      <p>Choose an account role to begin.</p>
    </div>
  </header>

  <?php if ($showAccountResult): ?>
    <div class="user-create-result <?= ($usersCreateResult['type'] ?? '') === 'error' ? 'is-error' : 'is-success' ?>" role="<?= ($usersCreateResult['type'] ?? '') === 'error' ? 'alert' : 'status' ?>" data-users-result="<?= e((string) ($usersCreateResult['type'] ?? 'success')) ?>">
    <p><?= e((string) ($usersCreateResult['message'] ?? '')) ?></p>
    </div>
  <?php endif; ?>

  <?php if (($usersCreateError ?? '') !== ''): ?>
    <div class="user-create-summary-error" role="alert" data-users-result="error"><?= e($usersCreateError) ?></div>
  <?php endif; ?>

  <form method="post" action="<?= e(url('admin/users.php')) ?>" id="users-create-form" class="user-create-form" novalidate data-server-errors="<?= ($usersCreateError ?? '') !== '' ? '1' : '0' ?>" data-email-check-url="<?= e(url('admin/actions/user_email_check.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create">

    <section class="user-create-section" aria-labelledby="user-account-heading">
      <div class="user-create-section-heading"><h3 id="user-account-heading">Account Information</h3><p>Select the portal role for this account.</p></div>
      <div class="user-create-grid user-create-grid-two">
        <div class="user-create-field" data-field="user_role">
          <label for="user_role">Account Role <span class="user-create-required" aria-hidden="true">*</span></label>
          <select id="user_role" name="user_role" required aria-describedby="role-message">
            <option value="">Select an account role</option>
            <option value="Student" <?= $createValue('user_role') === 'Student' ? 'selected' : '' ?>>Student</option>
            <option value="Faculty" <?= $createValue('user_role') === 'Faculty' ? 'selected' : '' ?>>Faculty</option>
            <option value="StatStaff" <?= $createValue('user_role') === 'StatStaff' ? 'selected' : '' ?>>Statistics Staff</option>
            <?php if ($isLockManager): ?><option value="Admin" <?= $createValue('user_role') === 'Admin' ? 'selected' : '' ?>>Administrator</option><?php endif; ?>
          </select>
          <small id="role-message" class="user-create-message" aria-live="polite"></small>
        </div>
      </div>
    </section>

    <section class="user-create-section" aria-labelledby="user-personal-heading" data-after-role hidden>
      <div class="user-create-section-heading"><h3 id="user-personal-heading">Personal Information</h3><p>Use the name and birth date shown on the person's university records.</p></div>
      <div class="user-create-grid user-create-grid-three">
        <div class="user-create-field" data-field="first_name">
          <label for="first_name">First Name <span class="user-create-required" aria-hidden="true">*</span></label>
          <input id="first_name" name="first_name" type="text" maxlength="50" autocomplete="given-name" placeholder="e.g. John" value="<?= e($createValue('first_name')) ?>" required aria-describedby="first-name-message">
          <small id="first-name-message" class="user-create-message" aria-live="polite"></small>
        </div>
        <div class="user-create-field" data-field="last_name">
          <label for="last_name">Last Name <span class="user-create-required" aria-hidden="true">*</span></label>
          <input id="last_name" name="last_name" type="text" maxlength="50" autocomplete="family-name" placeholder="e.g. Smith" value="<?= e($createValue('last_name')) ?>" required aria-describedby="last-name-message">
          <small id="last-name-message" class="user-create-message" aria-live="polite"></small>
        </div>
        <div class="user-create-field" data-field="dob">
          <span class="user-create-field-label">Date of Birth <span class="user-create-required" aria-hidden="true">*</span></span>
          <?php $savedDob = $createValue('dob'); ?>
          <div class="user-create-dob-control">
            <div class="user-create-dob-parts" role="group" aria-label="Date of birth" aria-describedby="dob-help dob-message">
              <label class="user-create-sr-only" for="dob-month">Month</label>
              <input id="dob-month" name="dob_month" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="2" placeholder="MM" autocomplete="bday-month" value="<?= e($createValue('dob_month', substr($savedDob, 5, 2))) ?>" required aria-describedby="dob-help dob-message">
              <span aria-hidden="true">/</span>
              <label class="user-create-sr-only" for="dob-day">Day</label>
              <input id="dob-day" name="dob_day" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="2" placeholder="DD" autocomplete="bday-day" value="<?= e($createValue('dob_day', substr($savedDob, 8, 2))) ?>" required aria-describedby="dob-help dob-message">
              <span aria-hidden="true">/</span>
              <label class="user-create-sr-only" for="dob-year">Year</label>
              <input id="dob-year" name="dob_year" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="4" placeholder="YYYY" autocomplete="bday-year" value="<?= e($createValue('dob_year', substr($savedDob, 0, 4))) ?>" required aria-describedby="dob-help dob-message">
            </div>
            <label class="user-create-calendar-control" for="dob-calendar" title="Choose date using calendar">
              <svg aria-hidden="true" viewBox="0 0 20 20" focusable="false"><rect x="3" y="4.5" width="14" height="13" rx="2"></rect><path d="M6.5 2.5v4M13.5 2.5v4M3 8h14M6.5 11h.01M10 11h.01M13.5 11h.01M6.5 14h.01M10 14h.01"></path></svg>
              <span class="user-create-sr-only">Choose date using calendar</span>
              <input id="dob-calendar" class="user-create-calendar-input" type="date" aria-label="Choose date of birth using calendar" min="1000-01-01" max="<?= e((new DateTimeImmutable('today'))->format('Y-m-d')) ?>" tabindex="0">
            </label>
          </div>
          <input id="dob" name="dob" type="hidden" value="<?= e($savedDob) ?>">
          <small id="dob-help" class="user-create-hint">Enter MM / DD / YYYY, or use the calendar icon.</small>
          <small id="dob-message" class="user-create-message" aria-live="polite"></small>
        </div>
      </div>
    </section>

    <?php require __DIR__ . '/users_form_create_fields.php'; ?>

    <section class="user-create-section" aria-labelledby="user-credentials-heading" data-after-role hidden>
      <div class="user-create-section-heading"><h3 id="user-credentials-heading">Account Credentials</h3><p>Set the email and initial password used to sign in.</p></div>
      <div class="user-create-grid user-create-grid-two">
        <div class="user-create-field" data-field="user_email">
          <label for="user_email">Email Address <span class="user-create-required" aria-hidden="true">*</span></label>
          <div class="user-create-input-status"><input id="user_email" name="user_email" type="email" maxlength="255" autocomplete="email" placeholder="e.g. jsmith@ashford.edu" value="<?= e($createValue('user_email')) ?>" required aria-describedby="email-message"><span id="email-status-icon" class="user-create-status-icon" aria-hidden="true"></span></div>
          <small id="email-message" class="user-create-message" aria-live="polite"></small>
        </div>
        <div class="user-create-field" data-field="password">
          <label for="user_password">Password <span class="user-create-required" aria-hidden="true">*</span></label>
          <input id="user_password" name="password" type="password" autocomplete="new-password" minlength="8" required aria-describedby="password-help password-message">
          <small id="password-help" class="user-create-hint">Use at least 8 characters.</small>
          <small id="password-message" class="user-create-message" aria-live="polite"></small>
        </div>
        <div class="user-create-field" data-field="confirm_password">
          <label for="user_password_confirm">Confirm Password <span class="user-create-required" aria-hidden="true">*</span></label>
          <input id="user_password_confirm" name="confirm_password" type="password" autocomplete="new-password" minlength="8" required aria-describedby="confirm-password-message">
          <small id="confirm-password-message" class="user-create-message" aria-live="polite"></small>
        </div>
      </div>
      <label class="user-create-password-toggle" for="user-password-visibility"><input id="user-password-visibility" type="checkbox" aria-controls="user_password user_password_confirm">Show passwords</label>
    </section>


    <footer class="user-create-actions">
      <a class="user-create-cancel" href="<?= e(url('admin/users.php')) ?>">Cancel</a>
      <button type="submit" id="users-create-submit" class="user-create-submit" hidden disabled>Create Account</button>
    </footer>
    <p id="users-create-form-status" class="user-create-form-status" role="status" aria-live="polite"></p>
  </form>
</section>
<script>
(() => {
  const form = document.getElementById('users-create-form');
  if (!form) return;
  const role = form.querySelector('#user_role');
  const submit = form.querySelector('#users-create-submit');
  const updateRoleStep = () => {
    const selected = role.value !== '';
    form.querySelectorAll('[data-after-role]').forEach(section => { section.hidden = !selected; });
    form.querySelectorAll('[data-role-fields]').forEach(fieldset => {
      const active = fieldset.dataset.roleFields === role.value;
      fieldset.hidden = !active;
      fieldset.disabled = !active;
    });
    const studentType = form.querySelector('#student_type');
    const undergraduateType = form.querySelector('#undergraduate_student_type');
    const undergraduateWrap = form.querySelector('#undergraduate-type-field');
    if (studentType && undergraduateType && undergraduateWrap) {
      const isUndergraduate = role.value === 'Student' && studentType.value === 'Undergraduate';
      undergraduateWrap.hidden = !isUndergraduate;
      undergraduateType.disabled = !isUndergraduate;
    }
    submit.hidden = !selected;
    // Server-side validation remains authoritative if the main validator script fails to load.
    if (selected) submit.disabled = false;
  };
  role.addEventListener('change', updateRoleStep);
  form.querySelector('#student_type')?.addEventListener('change', updateRoleStep);
  updateRoleStep();
})();
</script>
<script src="<?= e(url('assets/js/admin-user-create.js')) ?>?v=20261209-role-step" defer></script>
