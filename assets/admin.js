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
      body.innerHTML = jobs.length ? jobs.map(job => `<tr><td><strong>${escapeHtml(job.title)}</strong></td><td>${escapeHtml(job.client_name || '—')}</td><td>${escapeHtml(job.location || '—')}</td><td>${escapeHtml(job.starts_at)}</td><td><select class="pano-job-status" data-id="${Number(job.id)}" aria-label="İş durumu">${[['planned','Planlandı'],['in_progress','Devam ediyor'],['completed','Tamamlandı'],['cancelled','İptal edildi']].map(([v,l]) => `<option value="${v}" ${job.status===v?'selected':''}>${l}</option>`).join('')}</select> <button type="button" class="button pano-job-edit" data-id="${Number(job.id)}">Düzenle</button> <button type="button" class="button pano-job-delete" data-id="${Number(job.id)}">Sil</button></td></tr>`).join('') : '<tr><td colspan="5">Henüz iş kaydı bulunmuyor.</td></tr>';
      body.querySelectorAll('.pano-job-status').forEach(el => el.addEventListener('change', async () => { try { await api('jobs/'+Number(el.dataset.id),{method:'PATCH',body:JSON.stringify({status:el.value})}); message('İş durumu güncellendi.'); await renderCalendar(); } catch(e) { message(e.message,true); await refresh(); } }));
      body.querySelectorAll('.pano-job-edit').forEach(el => el.addEventListener('click', async () => { const job=jobs.find(x=>Number(x.id)===Number(el.dataset.id)); const title=prompt('İş adı:',job.title); if(title===null)return; const location=prompt('Konum:',job.location||''); if(location===null)return; const notes=prompt('Notlar:',job.notes||''); if(notes===null)return; try { await api('jobs/'+Number(job.id),{method:'PATCH',body:JSON.stringify({title,location,notes})}); message('İş bilgileri güncellendi.'); await refresh(); await renderCalendar(); } catch(e) { message(e.message,true); } }));
      body.querySelectorAll('.pano-job-delete').forEach(el => el.addEventListener('click', async () => { if(!confirm('Bu işi silmek istediğinize emin misiniz? İşe bağlı ekip atamaları ve finans hareketleri de silinir.'))return; try { await api('jobs/'+Number(el.dataset.id),{method:'DELETE'}); message('İş kaydı silindi.'); await refresh(); await renderCalendar(); } catch(e) { message(e.message,true); } }));
      if (PanoMedya.canFinance) {
        const finance = await api('finance/summary');
        $('#pano-balance').textContent = money(finance.balance);
      } else {
        $('#pano-balance').textContent = 'Finans yetkisi gerekli';
      }
    } catch (error) { body.innerHTML = `<tr><td colspan="5">${escapeHtml(error.message)}</td></tr>`; }
  }
  let calendarMonth = new Date(new Date().getFullYear(), new Date().getMonth(), 1);
  const dateKey = (date) => [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'), String(date.getDate()).padStart(2, '0')].join('-');
  const sqlDate = (date) => dateKey(date) + ' 00:00:00';
  async function renderCalendar() {
    const root = $('#pano-calendar');
    const title = $('#pano-calendar-title');
    if (!root || !title) return;
    title.textContent = new Intl.DateTimeFormat('tr-TR', { month: 'long', year: 'numeric' }).format(calendarMonth);
    const first = new Date(calendarMonth.getFullYear(), calendarMonth.getMonth(), 1);
    const offset = (first.getDay() + 6) % 7;
    const gridStart = new Date(first.getFullYear(), first.getMonth(), 1 - offset);
    const gridEnd = new Date(gridStart.getFullYear(), gridStart.getMonth(), gridStart.getDate() + 42);
    root.innerHTML = '<div class="pano-calendar-weekdays">' + ['Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt', 'Paz'].map(day => '<div>' + day + '</div>').join('') + '</div><div class="pano-calendar-days"></div>';
    const daysRoot = root.querySelector('.pano-calendar-days');
    try {
      const events = await api('calendar?from=' + encodeURIComponent(sqlDate(gridStart)) + '&to=' + encodeURIComponent(sqlDate(gridEnd)));
      const today = dateKey(new Date());
      for (let i = 0; i < 42; i++) {
        const day = new Date(gridStart.getFullYear(), gridStart.getMonth(), gridStart.getDate() + i);
        const key = dateKey(day);
        const dayEvents = events.filter(event => String(event.starts_at || '').slice(0, 10) === key);
        const cell = document.createElement('div');
        cell.className = 'pano-calendar-day' + (day.getMonth() !== calendarMonth.getMonth() ? ' is-outside' : '') + (key === today ? ' is-today' : '');
        cell.innerHTML = '<span class="pano-calendar-date">' + day.getDate() + '</span>' + dayEvents.slice(0, 3).map(event => '<div class="pano-calendar-event" title="' + escapeHtml(event.title) + '">' + escapeHtml(String(event.starts_at).slice(11, 16)) + ' ' + escapeHtml(event.title) + '</div>').join('') + (dayEvents.length > 3 ? '<small class="pano-calendar-more">+' + (dayEvents.length - 3) + ' iş daha</small>' : '');
        daysRoot.appendChild(cell);
      }
    } catch (error) {
      root.innerHTML = '<p class="pano-calendar-error">' + escapeHtml(error.message) + '</p>';
    }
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
    $('#pano-calendar-prev')?.addEventListener('click', () => { calendarMonth = new Date(calendarMonth.getFullYear(), calendarMonth.getMonth() - 1, 1); renderCalendar(); });
    $('#pano-calendar-next')?.addEventListener('click', () => { calendarMonth = new Date(calendarMonth.getFullYear(), calendarMonth.getMonth() + 1, 1); renderCalendar(); });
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
    renderCalendar();
  });
})();
