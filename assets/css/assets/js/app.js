// Toast helper
function showToast(msg, type = 'success') {
  const box = document.getElementById('toastBox');
  const id = 't' + Date.now();
  box.insertAdjacentHTML('beforeend', `
    <div id="${id}" class="toast align-items-center text-bg-${type} border-0">
      <div class="d-flex">
        <div class="toast-body">${msg}</div>
        <button class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
      </div>
    </div>`);
  const el = document.getElementById(id);
  new bootstrap.Toast(el, { delay: 3000 }).show();
  el.addEventListener('hidden.bs.toast', () => el.remove());
}

// Dark mode toggle
function toggleDark() {
  const html = document.documentElement;
  const now = html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
  html.setAttribute('data-theme', now);
  fetch(window.BASE_URL + '/ajax/dashboard_stats.php?dark=' + (now === 'dark' ? 1 : 0));
}

// Generic AJAX post (used by all forms that want dynamic submit)
async function postForm(url, formEl) {
  const fd = new FormData(formEl);
  const res = await fetch(url, { method: 'POST', body: fd });
  return res.json();
}