(() => {
  'use strict';
  const $ = (selector) => document.querySelector(selector);
  const money = (value) => new Intl.NumberFormat('tr-TR', { style: 'currency', currency: 'TRY' }).format(Number(value || 0));
  async function api(path) {
    const response = await fetch(PanoMedya.api + path, {
      credentials: 'same-origin',
      headers: { 'X-WP-Nonce': PanoMedya.nonce, 'Accept': 'application/json' }
    });
    if (!response.ok) throw new Error(`İstek başarısız (${response.status})`);
    return response.json();
  }
  async function refresh() {
    const body = $('#pano-jobs');
    body.innerHTML = '<tr><td colspan="5">Yükleniyor…</td></tr>';
    try {
      const jobs = await api('jobs');
      $('#pano-job-count').textContent = jobs.filter(j => ['planned', 'in_progress'].includes(j.status)).length;
      $('#pano-calendar-count').textContent = jobs.length;
      body.innerHTML = jobs.length ? jobs.map(job => `<tr>
        <td><strong>${escapeHtml(job.title)}</strong></td>
        <td>${escapeHtml(job.client_name || '—')}</td>
        <td>${escapeHtml(job.location || '—')}</td>
        <td>${escapeHtml(job.starts_at)}</td>
        <td><span class="pano-status">${escapeHtml(job.status)}</span></td>
      </tr>`).join('') : '<tr><td colspan="5">Henüz iş kaydı bulunmuyor.</td></tr>';
      if (PanoMedya.canFinance) {
        const finance = await api('finance/summary');
        $('#pano-balance').textContent = money(finance.balance);
      }
    } catch (error) {
      body.innerHTML = `<tr><td colspan="5">${escapeHtml(error.message)}</td></tr>`;
    }
  }
  function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, (char) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
  }
  document.addEventListener('DOMContentLoaded', () => {
    $('#pano-refresh')?.addEventListener('click', refresh);
    refresh();
  });
})();
