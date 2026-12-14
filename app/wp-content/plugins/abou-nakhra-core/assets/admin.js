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

  // URL Product Importer (Fetch Preview into Editable Form)
  const urlBtn = document.getElementById('an-url-fetch-btn');
  const urlInput = document.getElementById('an-url-input');
  const urlStatus = document.getElementById('an-url-fetch-status');
  if (urlBtn && urlInput && window.AbouNakhraAdmin) {
    const setVal = (id, val) => {
      const el = document.getElementById(id);
      if (el && typeof val === 'string') el.value = val;
    };

    const renderImages = (images) => {
      const grid = document.getElementById('an-imp-images-grid');
      if (!grid) return;
      grid.innerHTML = '';
      if (!Array.isArray(images) || !images.length) {
        grid.innerHTML = '<p class="description">لم يتم العثور على صور قابلة للاستيراد في الرابط، يمكنك لصق رابط صورة أو رفع ملف من جهازك.</p>';
        return;
      }
      images.forEach((src, idx) => {
        const card = document.createElement('div');
        card.className = 'an-imp-img-card';

        const img = document.createElement('img');
        img.src = src;
        img.alt = '';
        img.loading = 'lazy';
        card.appendChild(img);

        const mainLbl = document.createElement('label');
        const radio = document.createElement('input');
        radio.type = 'radio';
        radio.name = 'main_image_url';
        radio.value = src;
        if (idx === 0) radio.checked = true;
        mainLbl.appendChild(radio);
        mainLbl.appendChild(document.createTextNode(' صورة رئيسية'));
        card.appendChild(mainLbl);

        const galLbl = document.createElement('label');
        const chk = document.createElement('input');
        chk.type = 'checkbox';
        chk.name = 'gallery_image_urls[]';
        chk.value = src;
        if (idx > 0 && idx <= 5) chk.checked = true;
        galLbl.appendChild(chk);
        galLbl.appendChild(document.createTextNode(' للمعرض'));
        card.appendChild(galLbl);

        grid.appendChild(card);
      });
    };

    urlBtn.addEventListener('click', async () => {
      const targetUrl = urlInput.value.trim();
      if (!targetUrl) {
        if (urlStatus) urlStatus.textContent = 'يرجى لصق رابط المنتج أولاً.';
        return;
      }
      urlBtn.disabled = true;
      if (urlStatus) urlStatus.textContent = 'جاري جلب وتحليل بيانات المنتج من الرابط...';
      try {
        const res = await fetch(window.AbouNakhraAdmin.restUrl + '/admin/fetch-product-url', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-WP-Nonce': window.AbouNakhraAdmin.nonce
          },
          body: JSON.stringify({ url: targetUrl })
        });
        const data = await res.json();
        if (!data || !data.ok) {
          if (urlStatus) urlStatus.textContent = (data && data.error) || 'تعذر جلب البيانات من هذا الرابط.';
          return;
        }
        setVal('an-imp-source-url', data.source_url || targetUrl);
        setVal('an-imp-name', data.name || '');
        setVal('an-imp-reg', data.regular_price || '');
        setVal('an-imp-sale', data.sale_price || '');
        setVal('an-imp-sku', data.sku || '');
        setVal('an-imp-brand', data.brand || '');
        setVal('an-imp-short', data.short_description || '');
        setVal('an-imp-desc', data.description || '');
        renderImages(data.images || []);
        if (urlStatus) {
          const imgCount = Array.isArray(data.images) ? data.images.length : 0;
          urlStatus.textContent = `تم جلب البيانات بنجاح (${imgCount} صورة). راجع البيانات بالأسفل واختر القسم ثم اضغط إضافة ونشر.`;
        }
      } catch (err) {
        if (urlStatus) urlStatus.textContent = 'حدث خطأ أثناء الاتصال بالخادم.';
      } finally {
        urlBtn.disabled = false;
      }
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
