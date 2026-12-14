(function () {
  const toggleBtn = document.getElementById('an-toggle-add-form');
  const addForm = document.getElementById('an-quick-add-form');
  if (toggleBtn && addForm) {
    toggleBtn.addEventListener('click', () => {
      const hidden = addForm.style.display === 'none';
      addForm.style.display = hidden ? '' : 'none';
      toggleBtn.setAttribute('aria-expanded', hidden ? 'true' : 'false');
    });
  }

  const runner = document.querySelector('.an-import-runner');
  if (!runner || !window.AbouNakhraAdmin) return;

  const btn = document.getElementById('an-start-import-btn');
  const progress = document.getElementById('an-import-progress');
  const bar = progress ? progress.querySelector('.an-progress-bar') : null;
  const statusEl = document.getElementById('an-import-status');
  const jobKey = runner.getAttribute('data-job-key');

  async function runNextBatch() {
    const res = await fetch(window.AbouNakhraAdmin.restUrl + '/admin/import-batch', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': window.AbouNakhraAdmin.nonce
      },
      body: JSON.stringify({ job_key: jobKey, batch_size: 25 })
    });
    return await res.json();
  }

  if (btn) {
    btn.addEventListener('click', async () => {
      btn.disabled = true;
      if (progress) progress.style.display = 'block';
      try {
        while (true) {
          const data = await runNextBatch();
          if (!data || !data.ok) {
            statusEl.textContent = data && data.error ? data.error : 'حدث خطأ أثناء الاستيراد.';
            btn.disabled = false;
            return;
          }
          const pct = data.total_rows > 0 ? Math.min(100, Math.round((data.processed_rows / data.total_rows) * 100)) : 100;
          if (bar) bar.style.width = pct + '%';
          statusEl.textContent = `تمت معالجة ${data.processed_rows} من ${data.total_rows} (جديد: ${data.created_count}، محدث: ${data.updated_count}، أخطاء: ${data.error_count})`;
          if (data.done) {
            statusEl.textContent += ' — اكتمل الاستيراد بنجاح!';
            setTimeout(() => window.location.reload(), 1200);
            return;
          }
        }
      } catch (err) {
        statusEl.textContent = 'فشل الاتصال بالخادم أثناء الاستيراد.';
        btn.disabled = false;
      }
    });
  }
})();
