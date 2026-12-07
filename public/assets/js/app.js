(() => {
  const sidebar = document.getElementById('sidebar');
  const backdrop = document.getElementById('sidebarBackdrop');
  const toggle = document.getElementById('menuToggle');
  const closeMenu = () => { sidebar?.classList.remove('open'); backdrop?.classList.remove('show'); };
  toggle?.addEventListener('click', () => { sidebar?.classList.toggle('open'); backdrop?.classList.toggle('show'); });
  backdrop?.addEventListener('click', closeMenu);
  document.addEventListener('keydown', e => { if (e.key === 'Escape') closeMenu(); });

  const themeButton = document.getElementById('themeToggle');
  const setTheme = mode => {
    document.body.classList.toggle('dark-mode', mode === 'dark');
    if (themeButton) themeButton.innerHTML = mode === 'dark' ? '<i class="bi bi-sun"></i>' : '<i class="bi bi-moon-stars"></i>';
  };
  try { setTheme(localStorage.getItem('siakad-theme') || 'light'); } catch (_) { setTheme('light'); }
  themeButton?.addEventListener('click', () => {
    const next = document.body.classList.contains('dark-mode') ? 'light' : 'dark';
    setTheme(next); try { localStorage.setItem('siakad-theme', next); } catch (_) {}
  });

  document.getElementById('passwordToggle')?.addEventListener('click', () => {
    const input = document.getElementById('passwordInput'); if (!input) return;
    input.type = input.type === 'password' ? 'text' : 'password';
    document.getElementById('passwordToggle').innerHTML = input.type === 'password' ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
  });

  const courseSelect = document.getElementById('courseSelect');
  const selectedSks = document.getElementById('selectedSks');
  const updateSks = () => { if (!courseSelect || !selectedSks) return; const option = courseSelect.selectedOptions[0]; selectedSks.textContent = `${option?.dataset.sks || 0} SKS`; };
  courseSelect?.addEventListener('change', updateSks); updateSks();

  const roleSelect = document.getElementById('newUserRole');
  const lecturerField = document.getElementById('lecturerUserField');
  const updateRole = () => { if (lecturerField && roleSelect) lecturerField.hidden = roleSelect.value !== 'dosen'; };
  roleSelect?.addEventListener('change', updateRole); updateRole();
  document.querySelectorAll('[data-user-role]').forEach(select => {
    const modal = select.closest('.modal-content');
    const nidnField = modal?.querySelector('select[name="nidn"]')?.closest('.mb-3');
    const sync = () => { if (nidnField) nidnField.hidden = select.value !== 'dosen'; };
    select.addEventListener('change', sync); sync();
  });

  document.querySelectorAll('.app-alert').forEach(el => { if (window.bootstrap) window.setTimeout(() => bootstrap.Alert.getOrCreateInstance(el).close(), 6000); });

  document.querySelectorAll('form.needs-validation').forEach(form => form.addEventListener('submit', event => {
    if (!form.checkValidity()) { event.preventDefault(); event.stopPropagation(); }
    form.classList.add('was-validated');
  }));
})();

// Client-side search and pagination for compact report result tables.
document.querySelectorAll('[data-smart-table]').forEach(table => {
  const id = table.id;
  const search = document.querySelector(`[data-table-search="${id}"]`);
  const pager = document.querySelector(`[data-table-pager="${id}"]`);
  const allRows = Array.from(table.querySelectorAll('tbody tr'));
  const perPage = 10;
  let page = 1;
  const render = () => {
    const term = (search?.value || '').trim().toLocaleLowerCase('id');
    const filtered = allRows.filter(row => row.textContent.toLocaleLowerCase('id').includes(term));
    const pages = Math.max(1, Math.ceil(filtered.length / perPage));
    page = Math.min(page, pages);
    const start = (page - 1) * perPage;
    allRows.forEach(row => { row.hidden = true; });
    filtered.slice(start, start + perPage).forEach(row => { row.hidden = false; });
    if (pager) {
      pager.innerHTML = `<span>${filtered.length ? start + 1 : 0}–${Math.min(start + perPage, filtered.length)} dari ${filtered.length}</span><button type="button" class="btn btn-light btn-sm" data-move="-1" ${page <= 1 ? 'disabled' : ''}><i class="bi bi-chevron-left"></i></button><button type="button" class="btn btn-light btn-sm" data-move="1" ${page >= pages ? 'disabled' : ''}><i class="bi bi-chevron-right"></i></button>`;
      pager.querySelectorAll('button').forEach(button => button.addEventListener('click', () => { page += Number(button.dataset.move); render(); }));
    }
  };
  search?.addEventListener('input', () => { page = 1; render(); });
  render();
});
