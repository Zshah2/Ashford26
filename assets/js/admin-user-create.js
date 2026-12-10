(() => {
  const form = document.getElementById('users-create-form');
  if (!form) return;

  const role = form.querySelector('#user_role');
  const dob = form.querySelector('#dob');
  const dobMonth = form.querySelector('#dob-month');
  const dobDay = form.querySelector('#dob-day');
  const dobYear = form.querySelector('#dob-year');
  const dobCalendar = form.querySelector('#dob-calendar');
  const dobFields = [dobMonth, dobDay, dobYear];
  const email = form.querySelector('#user_email');
  const password = form.querySelector('#user_password');
  const confirmPassword = form.querySelector('#user_password_confirm');
  const passwordVisibility = form.querySelector('#user-password-visibility');
  const submit = form.querySelector('#users-create-submit');
  const status = form.querySelector('#users-create-form-status');
  const checkURL = form.dataset.emailCheckUrl;
  const touched = new WeakSet();
  const messages = new Map();
  const controls = [...form.querySelectorAll('input:not([type=hidden]), select')];
  const roleFields = [...form.querySelectorAll('[data-role-fields]')];
  const emailState = {value: '', state: 'idle', message: ''};
  let emailTimer = null;
  let emailController = null;
  let emailRequest = 0;

  const errorNode = element => {
    const id = element.id;
    const candidates = {
      first_name: 'first-name-message', last_name: 'last-name-message',
      dob: 'dob-message', 'dob-month': 'dob-message', 'dob-day': 'dob-message', 'dob-year': 'dob-message',
      'dob-calendar': 'dob-message', user_email: 'email-message', user_role: 'role-message',
      user_password: 'password-message', user_password_confirm: 'confirm-password-message',
      major_id: 'major-id-message', faculty_type: 'faculty-type-message',
      faculty_rank: 'faculty-rank-message',
      office_id: 'office-message'
    };
    return form.querySelector('#' + (candidates[id] || (id ? id.replaceAll('_','-') + '-message' : '')));
  };

  function setState(element, message, valid = false, loading = false) {
    const wrapper = element.closest('.user-create-field');
    const node = errorNode(element);
    element.classList.toggle('is-invalid', !!message);
    element.classList.toggle('is-valid', valid && !loading);
    if (message) element.setAttribute('aria-invalid', 'true');
    else element.removeAttribute('aria-invalid');
    if (wrapper) wrapper.classList.toggle('is-pending', loading);
    if (node) node.textContent = message || (valid ? 'Looks good.' : '');
  }

  function nameError(value, label) {
    const clean = value.trim();
    if (!clean) return `${label} is required.`;
    if (Array.from(clean).length > 50 || !/^[\p{L}\p{M}]+(?:[ '\u2019-][\p{L}\p{M}]+)*$/u.test(clean)) {
      return `Please enter a valid ${label.toLowerCase()}.`;
    }
    return '';
  }

  function emailFormatError(value) {
    const clean = value.trim();
    if (!clean) return 'University email is required.';
    if (clean.length > 255 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(clean)) return 'Enter a valid university email address.';
    if (clean.slice(clean.lastIndexOf('@') + 1).toLowerCase() !== 'ashford.edu') return 'Email must end with @ashford.edu.';
    return '';
  }

  function passwordError() {
    if (password.value.length === 0) return 'Enter an initial password.';
    if (Array.from(password.value).length < 8) return 'Password must be at least 8 characters.';
    return '';
  }

  function confirmPasswordError() {
    if (confirmPassword.value.length === 0) return 'Confirm the password.';
    if (password.value !== confirmPassword.value) return 'Passwords do not match.';
    return '';
  }

  function validateCredentials(show = false) {
    const passwordMessage = passwordError();
    const confirmMessage = confirmPasswordError();
    if (show || touched.has(password)) setState(password, passwordMessage, !passwordMessage);
    if (show || touched.has(confirmPassword)) setState(confirmPassword, confirmMessage, !confirmMessage);
    return !passwordMessage && !confirmMessage;
  }

  function isoDate(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
  }

  function refreshDateLimit() {
    const today = new Date();
    const cutoff = new Date(today.getFullYear() - (role.value === 'Faculty' ? 25 : 0), today.getMonth(), today.getDate());
    dobCalendar.min = '1000-01-01';
    dobCalendar.max = isoDate(cutoff);
  }

  function dobIsoFromParts() {
    const month = dobMonth.value.trim();
    const day = dobDay.value.trim();
    const year = dobYear.value.trim();
    if (!/^\d{2}$/.test(month) || !/^\d{2}$/.test(day) || !/^\d{4}$/.test(year)) return '';
    return `${year}-${month}-${day}`;
  }

  function syncDobValue() {
    const iso = dobIsoFromParts();
    dob.value = iso;
    dobCalendar.value = iso && !datePartsError(iso) ? iso : '';
    return iso;
  }

  function datePartsError(iso) {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso);
    if (!match) return 'Please enter a valid date.';
    const [, yearText, monthText, dayText] = match;
    const year = Number(yearText), month = Number(monthText), day = Number(dayText);
    if (year < 1000 || month < 1 || month > 12 || day < 1 || day > 31) return 'Please enter a valid date.';
    const parsed = new Date(Date.UTC(year, month - 1, day));
    if (parsed.getUTCFullYear() !== year || parsed.getUTCMonth() !== month - 1 || parsed.getUTCDate() !== day) return 'Please enter a valid date.';

    const now = new Date();
    const today = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
    if (iso > today) return 'Date of birth cannot be in the future.';
    if (role.value === 'Faculty') {
      let age = now.getFullYear() - year;
      if (now.getMonth() + 1 < month || (now.getMonth() + 1 === month && now.getDate() < day)) age--;
      if (age < 25) return 'Faculty members must be at least 25 years old.';
    }
    return '';
  }

  function dateError() {
    const allEmpty = dobFields.every(field => field.value.trim() === '');
    if (allEmpty) return 'Date of birth is required.';
    if (dobMonth.value.trim() === '' || dobDay.value.trim() === '' || dobYear.value.trim() === '') return 'Enter month, day, and year.';
    const iso = dobIsoFromParts();
    if (!iso) return 'Enter month, day, and year using MM / DD / YYYY.';
    return datePartsError(iso);
  }

  function validateDob(show = false) {
    syncDobValue();
    const shouldShow = show || dobFields.some(field => touched.has(field));
    const message = dateError();
    if (shouldShow) dobFields.forEach(field => setState(field, message, !message));
    return message;
  }

  function syncDepartments() {
    const search = form.querySelector('#department-search');
    const boxes = [...form.querySelectorAll('[name="department_ids[]"]')];
    const selected = boxes.filter(box => box.checked);
    const facultyType = form.querySelector('#faculty_type')?.value || '';
    const departmentLimit = facultyType === 'Part-Time' ? 1 : 3;
    const query = (search?.value || '').trim().toLocaleLowerCase();
    boxes.forEach(box => {
      const row = box.closest('[data-department-option]');
      row.hidden = !!query && !row.dataset.search.includes(query);
      box.disabled = !box.checked && selected.length >= departmentLimit;
    });
    const count = form.querySelector('#department-count');
    if (count) count.textContent = `${selected.length} of ${departmentLimit} departments selected.`;
    const allocationPreview = form.querySelector('#department-allocation-preview');
    if (allocationPreview) {
      if (selected.length === 0) {
        allocationPreview.textContent = 'Department shares will be split evenly across selected departments.';
      } else {
        const baseShare = Math.round((100 / selected.length) * 100) / 100;
        let assignedShare = 0;
        allocationPreview.textContent = selected.map((box, index) => {
          const share = index === selected.length - 1
            ? Math.round((100 - assignedShare) * 100) / 100
            : baseShare;
          assignedShare += share;
          return `${box.dataset.departmentName || box.value} ${share.toFixed(2)}%`;
        }).join(' · ');
      }
    }
    const tags = form.querySelector('#selected-departments');
    if (tags) {
      tags.replaceChildren();
      selected.forEach(box => {
        const tag = document.createElement('span');
        const label = document.createElement('span');
        label.textContent = box.dataset.departmentName || box.value;
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.textContent = '×';
        remove.setAttribute('aria-label', `Remove ${label.textContent}`);
        remove.addEventListener('click', () => { box.checked = false; syncDepartments(); updateForm(); });
        tag.append(label, remove);
        tags.append(tag);
      });
    }
    const message = form.querySelector('#department-message');
    if (message) {
      const facultyActive = role.value === 'Faculty';
      const touchedDept = touched.has(search) || boxes.some(box => touched.has(box));
      message.textContent = facultyActive && touchedDept && facultyType === 'Part-Time' && selected.length !== 1
        ? 'Part-time faculty must have exactly one teaching department.'
        : facultyActive && touchedDept && facultyType === 'Full-Time' && selected.length === 0
          ? 'Select at least one teaching department.'
          : facultyActive && selected.length > 3
            ? 'A maximum of three teaching departments is allowed.'
            : '';
    }
  }

  function setRoleFields() {
    const roleSelected = role.value !== '';
    form.querySelectorAll('[data-after-role]').forEach(section => {
      section.hidden = !roleSelected;
    });
    submit.hidden = !roleSelected;
    roleFields.forEach(fieldset => {
      const active = fieldset.dataset.roleFields === role.value;
      fieldset.hidden = !active;
      fieldset.disabled = !active;
    });
    const studentType = form.querySelector('#student_type');
    const undergradType = form.querySelector('#undergraduate_student_type');
    const undergradWrap = form.querySelector('#undergraduate-type-field');
    if (undergradWrap && studentType) {
      const isUndergrad = role.value === 'Student' && studentType.value === 'Undergraduate';
      undergradWrap.hidden = !isUndergrad;
      undergradType.disabled = !isUndergrad;
    }
    refreshDateLimit();
    if (dobFields.some(field => touched.has(field))) validateDob();
    syncDepartments();
    updateForm();
  }

  function setEmailFeedback(message = '', stateName = 'idle') {
    emailState.state = stateName;
    emailState.message = message;
    const node = form.querySelector('#email-message');
    const icon = form.querySelector('#email-status-icon');
    if (node) node.textContent = message;
    email.classList.toggle('is-invalid', stateName === 'invalid');
    email.classList.toggle('is-valid', stateName === 'available');
    if (stateName === 'invalid') email.setAttribute('aria-invalid', 'true');
    else email.removeAttribute('aria-invalid');
    if (icon) {
      icon.className = 'user-create-status-icon' + (stateName === 'pending' ? ' is-loading' : stateName === 'available' ? ' is-valid' : stateName === 'invalid' ? ' is-invalid' : '');
      icon.setAttribute('aria-label', stateName === 'pending' ? 'Checking email availability' : stateName === 'available' ? 'Email available' : stateName === 'invalid' ? 'Email unavailable' : '');
    }
  }

  function checkEmailRemote(value, immediate = false) {
    window.clearTimeout(emailTimer);
    if (emailController) emailController.abort();
    emailController = null;
    const formatError = emailFormatError(value);
    if (formatError) {
      emailState.value = value;
      setEmailFeedback(formatError, touched.has(email) ? 'invalid' : 'idle');
      return;
    }
    emailState.value = value;
    const requestID = ++emailRequest;
    setEmailFeedback('Checking email availability…', 'pending');
    const run = async () => {
      emailController = new AbortController();
      try {
        const url = new URL(checkURL, window.location.href);
        url.searchParams.set('email', value.trim());
        const response = await fetch(url, {credentials:'same-origin', headers:{Accept:'application/json'}, signal:emailController.signal});
        const result = await response.json();
        if (requestID !== emailRequest || email.value.trim().toLowerCase() !== value.trim().toLowerCase()) return;
        if (!response.ok || typeof result.available !== 'boolean') throw new Error('Email check failed.');
        setEmailFeedback(result.message || (result.available ? 'Email address is available.' : 'This email address is already registered.'), result.available ? 'available' : 'invalid');
      } catch (error) {
        if (error.name === 'AbortError') return;
        if (requestID === emailRequest) setEmailFeedback('Email availability could not be checked. Try again.', 'invalid');
      }
      updateForm();
    };
    if (immediate) run(); else emailTimer = window.setTimeout(run, 350);
  }

  function visibleRequiredControls() {
    return controls.filter(control => control.required && !control.disabled && !control.closest('[hidden]'));
  }

  function updateForm() {
    if (!submit) return;
    const required = visibleRequiredControls();
    const missing = required.some(control => control.type === 'password'
      ? control.value.length === 0
      : !String(control.value || '').trim());
    const validNames = !nameError(form.querySelector('#first_name').value, 'First name') && !nameError(form.querySelector('#last_name').value, 'Last name');
    const validDate = !dateError();
    const validEmail = emailFormatError(email.value) === '' && emailState.state === 'available' && emailState.value.trim().toLowerCase() === email.value.trim().toLowerCase();
    const validCredentials = !passwordError() && !confirmPasswordError();
    let roleValid = !!role.value;
    if (role.value === 'Student') roleValid = roleValid && !!form.querySelector('#major_id').value && ['Undergraduate','Graduate'].includes(form.querySelector('#student_type').value) && (form.querySelector('#student_type').value !== 'Undergraduate' || ['Full-Time','Part-Time'].includes(form.querySelector('#undergraduate_student_type').value));
    if (role.value === 'Faculty') {
      const facultyType = form.querySelector('#faculty_type').value;
      const departmentCount = form.querySelectorAll('[name="department_ids[]"]:checked').length;
      const validDepartmentCount = facultyType === 'Part-Time'
        ? departmentCount === 1
        : departmentCount >= 1 && departmentCount <= 3;
      roleValid = roleValid
        && ['Full-Time','Part-Time'].includes(facultyType)
        && !!form.querySelector('#faculty_rank').value.trim()
        && !!form.querySelector('#office_id').value
        && validDepartmentCount;
    }
    if (role.value === 'Admin') roleValid = roleValid && ['Full-Access','Read-Only'].includes(form.querySelector('#security_level').value);
    if (role.value === 'StatStaff') roleValid = roleValid && ['Full-Time','Part-Time'].includes(form.querySelector('#employment_type').value);
    const emailBusy = emailState.state === 'pending';
    submit.disabled = missing || !validNames || !validDate || !validEmail || !validCredentials || !roleValid || emailBusy;
    if (status) status.textContent = emailBusy ? 'Checking email address…' : '';
  }

  function validateName(input, label) {
    if (!touched.has(input)) return;
    const message = nameError(input.value, label);
    setState(input, message, !message);
  }

  form.querySelector('#first_name').addEventListener('input', event => { touched.add(event.currentTarget); validateName(event.currentTarget, 'First name'); updateForm(); });
  form.querySelector('#first_name').addEventListener('blur', event => { touched.add(event.currentTarget); validateName(event.currentTarget, 'First name'); updateForm(); });
  form.querySelector('#last_name').addEventListener('input', event => { touched.add(event.currentTarget); validateName(event.currentTarget, 'Last name'); updateForm(); });
  form.querySelector('#last_name').addEventListener('blur', event => { touched.add(event.currentTarget); validateName(event.currentTarget, 'Last name'); updateForm(); });
  email.addEventListener('input', () => { touched.add(email); checkEmailRemote(email.value); updateForm(); });
  email.addEventListener('blur', () => { touched.add(email); checkEmailRemote(email.value, true); updateForm(); });
  password.addEventListener('input', () => { touched.add(password); validateCredentials(); updateForm(); });
  password.addEventListener('blur', () => { touched.add(password); validateCredentials(); updateForm(); });
  confirmPassword.addEventListener('input', () => { touched.add(confirmPassword); validateCredentials(); updateForm(); });
  confirmPassword.addEventListener('blur', () => { touched.add(confirmPassword); validateCredentials(); updateForm(); });
  passwordVisibility.addEventListener('change', () => {
    const type = passwordVisibility.checked ? 'text' : 'password';
    password.type = type;
    confirmPassword.type = type;
  });
  role.addEventListener('change', () => { touched.add(role); setState(role, role.value ? '' : 'Select an account role.', !!role.value); setRoleFields(); });
  function handleDobInput(field) {
    const maxLength = field === dobYear ? 4 : 2;
    const cleaned = field.value.replace(/\D/g, '').slice(0, maxLength);
    if (field.value !== cleaned) field.value = cleaned;
    touched.add(field);
    validateDob(true);
    updateForm();

    if (field === dobMonth && cleaned.length === 2 && Number(cleaned) >= 1 && Number(cleaned) <= 12) dobDay.focus();
    if (field === dobDay && cleaned.length === 2 && Number(cleaned) >= 1 && Number(cleaned) <= 31) dobYear.focus();
  }

  dobFields.forEach((field, index) => {
    field.addEventListener('input', () => handleDobInput(field));
    field.addEventListener('blur', () => { touched.add(field); validateDob(true); updateForm(); });
    field.addEventListener('keydown', event => {
      if (event.key === 'Backspace' && field.value === '' && index > 0) dobFields[index - 1].focus();
    });
  });

  dobCalendar.addEventListener('change', () => {
    if (!dobCalendar.value) return;
    const [year, month, day] = dobCalendar.value.split('-');
    dobMonth.value = month;
    dobDay.value = day;
    dobYear.value = year;
    dobFields.forEach(field => touched.add(field));
    validateDob(true);
    updateForm();
  });

  const search = form.querySelector('#department-search');
  const departmentBoxes = [...form.querySelectorAll('[name="department_ids[]"]')];
  search?.addEventListener('input', () => { syncDepartments(); });
  departmentBoxes.forEach(box => box.addEventListener('change', () => { touched.add(box); syncDepartments(); updateForm(); }));
  form.querySelector('#faculty_type')?.addEventListener('change', () => { syncDepartments(); updateForm(); });

  form.querySelector('#student_type')?.addEventListener('change', () => { const undergrad = form.querySelector('#student_type').value === 'Undergraduate'; form.querySelector('#undergraduate-type-field').hidden = !undergrad; form.querySelector('#undergraduate_student_type').disabled = !undergrad; updateForm(); });
  roleFields.forEach(fieldset => fieldset.addEventListener('input', updateForm));
  roleFields.forEach(fieldset => fieldset.addEventListener('change', updateForm));
  form.addEventListener('submit', event => {
    updateForm();
    if (submit.disabled) {
      event.preventDefault();
      validateCredentials(true);
      status.textContent = 'Complete all required fields, enter matching passwords, and wait for email validation before creating the account.';
    }
  });

  refreshDateLimit();
  setRoleFields();
  syncDepartments();
  if (form.dataset.serverErrors === '1') {
    controls.filter(control => !control.disabled).forEach(control => touched.add(control));
    validateName(form.querySelector('#first_name'), 'First name');
    validateName(form.querySelector('#last_name'), 'Last name');
    dobFields.forEach(field => touched.add(field));
    validateDob(true);
    checkEmailRemote(email.value, true);
  }
  syncDobValue();
  updateForm();
})();
