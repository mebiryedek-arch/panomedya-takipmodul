(() => {
  'use strict';
  const $ = (selector) => document.querySelector(selector);
  const money = (value) => new Intl.NumberFormat('tr-TR', { style: 'currency', currency: 'TRY' }).format(Number(value || 0));
  const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
  async function api(path, options = {}) {
    const response = await fetch(PanoMedya.api + path, {
      ...options, credentials: 'same-origin',
      headers: { 'X-WP-Nonce': PanoMedya.nonce, 'Accept': 'application/json', 'Content-Type': 'application/json', ...(options.headers || {}) }
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(data.message || `İstek başarısız (${response.status})`);
    return data;
  }
  const post = (path, data) => api(path, { method: 'POST', body: JSON.stringify(data) });
  const mysqlDate = (value) => value ? value.replace('T', ' ') + (value.length === 16 ? ':00' : '') : '';
  function message(text, error = false) {
    const node = $('#pano-form-message');
    if (node) { node.textContent = text; node.classList.toggle('is-error', error); }
  }
  async function loadLists() {
    const [clients, crew] = await Promise.all([api('clients'), api('crew')]);
    const clientSelect = $('#pano-client-select');
    if (clientSelect) clientSelect.innerHTML = '<option value="0">Müşteri seçin</option>' + clients.map(c => `<option value="${Number(c.id)}">${escapeHtml(c.name)}</option>`).join('');
    const crewSelect = $('#pano-crew-select');
    if (crewSelect) crewSelect.innerHTML = crew.map(c => `<option value="${Number(c.id)}">${escapeHtml(c.name)} — ${escapeHtml(c.role)}</option>`).join('');
  }
  async function refresh() {
    const body = $('#pano-jobs');
    body.innerHTML = '<tr><td colspan="5">Yükleniyor…</td></tr>';
    try {
      const jobs = await api('jobs');
      $('#pano-job-count').textContent = jobs.filter(j => ['planned', 'in_progress'].includes(j.status)).length;
      $('#pano-calendar-count').textContent = jobs.length;
      body.innerHTML = jobs.length ? jobs.map(job => `<tr><td><strong>${escapeHtml(job.title)}</strong></td><td>${escapeHtml(job.client_name || '—')}</td><td>${escapeHtml(job.location || '—')}</td><td>${escapeHtml(job.starts_at)}</td><td><span class="pano-status">${escapeHtml(job.status)}</span></td></tr>`).join('') : '<tr><td colspan="5">Henüz iş kaydı bulunmuyor.</td></tr>';
      if (PanoMedya.canFinance) {
        const finance = await api('finance/summary');
        $('#pano-balance').textContent = money(finance.balance);
      } else {
        $('#pano-balance').textContent = 'Finans yetkisi gerekli';
      }
    } catch (error) { body.innerHTML = `<tr><td colspan="5">${escapeHtml(error.message)}</td></tr>`; }
  }
  function bindForm(selector, handler) {
    const form = $(selector);
    if (!form) return;
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const button = form.querySelector('button[type="submit"]');
      button.disabled = true;
      try {
        await handler(new FormData(form));
        form.reset();
        message('Kayıt başarıyla oluşturuldu.');
        await Promise.all([loadLists(), refresh()]);
      } catch (error) { message(error.message, true); }
      finally { button.disabled = false; }
    });
  }
  document.addEventListener('DOMContentLoaded', () => {
    $('#pano-refresh')?.addEventListener('click', refresh);
    bindForm('#pano-client-form', (fd) => post('clients', Object.fromEntries(fd.entries())));
    bindForm('#pano-crew-form', (fd) => post('crew', Object.fromEntries(fd.entries())));
    bindForm('#pano-transaction-form', (fd) => post('transactions', Object.fromEntries(fd.entries())));
    bindForm('#pano-job-form', (fd) => {
      const crewSelect = $('#pano-crew-select');
      const crew_ids = Array.from(crewSelect?.selectedOptions || []).map(option => Number(option.value));
      return post('jobs', {
        title: fd.get('title'), client_id: Number(fd.get('client_id') || 0),
        starts_at: mysqlDate(fd.get('starts_at')), ends_at: mysqlDate(fd.get('ends_at')),
        location: fd.get('location'), budget: Number(fd.get('budget') || 0),
        notes: fd.get('notes'), crew_ids
      });
    });
    loadLists().catch(error => message(error.message, true));
    refresh();
  });
})();
