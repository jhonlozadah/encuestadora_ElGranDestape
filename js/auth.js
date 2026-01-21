document.addEventListener('click', (e) => {
  const btn = e.target.closest('[data-toggle-pass]');
  if (!btn) return;

  const selector = btn.getAttribute('data-toggle-pass');
  const input = document.querySelector(selector);
  if (!input) return;

  input.type = (input.type === 'password') ? 'text' : 'password';
  btn.textContent = (input.type === 'password') ? 'Ver' : 'Ocultar';
});

document.querySelectorAll('form[novalidate]').forEach(form => {
  form.addEventListener('submit', (e) => {
    const required = form.querySelectorAll('input[required]');
    for (const el of required) {
      if (!el.value.trim()) {
        e.preventDefault();
        el.focus();
        alert('Completa todos los campos.');
        return;
      }
    }
  });
});
