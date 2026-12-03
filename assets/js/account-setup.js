(() => {
  const form = document.getElementById('account-setup-form');
  const status = document.getElementById('account-setup-link-status');
  const tokenInput = form?.querySelector('[name="token"]');
  if (!form || !status || !tokenInput) return;

  // A server-rendered token means this is a validation-error response after a
  // previously verified POST. On the first GET, read the secret from the URL
  // fragment, then erase it from browser history before making any request.
  if (tokenInput.value) return;
  const token = new URLSearchParams(window.location.hash.slice(1)).get('token') || '';
  window.history.replaceState(null, '', window.location.pathname + window.location.search);
  if (!/^[a-f0-9]{64}$/.test(token)) {
    status.textContent = 'This setup link is missing or invalid. Ask an administrator to resend it.';
    status.classList.add('account-setup-error');
    status.setAttribute('role', 'alert');
    return;
  }

  tokenInput.value = token;
  const body = new URLSearchParams({
    csrf_token: form.querySelector('[name="csrf_token"]').value,
    action: 'validate_token',
    token
  });
  fetch(window.location.pathname + window.location.search, {
    method: 'POST',
    credentials: 'same-origin',
    cache: 'no-store',
    headers: {
      'Accept': 'application/json',
      'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'
    },
    body
  }).then(async response => {
    const result = await response.json();
    if (!response.ok || result.valid !== true) throw new Error('Invalid setup link.');
    status.hidden = true;
    form.hidden = false;
    form.querySelector('#password')?.focus();
  }).catch(() => {
    status.textContent = 'This setup link is invalid, expired, or already used. Ask an administrator to resend it.';
    status.classList.add('account-setup-error');
    status.setAttribute('role', 'alert');
  });
})();
