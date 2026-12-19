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

  // Unified Product Importer Helpers (URL Importer & Amazon Importer)
  const setImpVal = (id, val) => {
    const el = document.getElementById(id);
    if (el && typeof val === 'string') el.value = val;
  };

  const renderImportedImages = (images) => {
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

  const populateImportedProduct = (data, statusEl, fallbackUrl) => {
    setImpVal('an-imp-source-url', data.source_url || fallbackUrl || '');
    setImpVal('an-imp-name', data.name || '');
    setImpVal('an-imp-reg', data.regular_price || '');
    setImpVal('an-imp-sale', data.sale_price || '');
    setImpVal('an-imp-sku', data.sku || '');
    setImpVal('an-imp-brand', data.brand || '');
    setImpVal('an-imp-short', data.short_description || '');
    setImpVal('an-imp-desc', data.description || '');
    renderImportedImages(data.images || []);
    if (typeof window.AbouNakhraSetColors === 'function') {
      window.AbouNakhraSetColors('url', data.colors || []);
    }
    if (statusEl) {
      const imgCount = Array.isArray(data.images) ? data.images.length : 0;
      const colCount = Array.isArray(data.colors) ? data.colors.length : 0;
      const colNote = colCount > 0 ? `، ${colCount} ألوان` : '';
      statusEl.textContent = `تم جلب البيانات بنجاح (${imgCount} صورة${colNote}). راجع البيانات والألوان بالأسفل واختر القسم ثم اضغط إضافة ونشر.`;
    }
  };

  const urlBtn = document.getElementById('an-url-fetch-btn');
  const urlInput = document.getElementById('an-url-input');
  const urlStatus = document.getElementById('an-url-fetch-status');
  if (urlBtn && urlInput && window.AbouNakhraAdmin) {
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
        populateImportedProduct(data, urlStatus, targetUrl);
      } catch (err) {
        if (urlStatus) urlStatus.textContent = 'حدث خطأ أثناء الاتصال بالخادم.';
      } finally {
        urlBtn.disabled = false;
      }
    });
  }

  // Amazon Dedicated Importer (URL, ASIN, or pasted Page HTML fallback)
  const amzBtn = document.getElementById('an-amz-fetch-btn');
  const amzHtmlBtn = document.getElementById('an-amz-parse-html-btn');
  const amzInput = document.getElementById('an-amz-input');
  const amzMarket = document.getElementById('an-amz-market');
  const amzHtmlInput = document.getElementById('an-amz-html');
  const amzHtmlWrap = document.getElementById('an-amz-html-wrap');
  const amzStatus = document.getElementById('an-amz-status');
  if ((amzBtn || amzHtmlBtn) && window.AbouNakhraAdmin) {
    async function runAmazonFetch(useRawHtml) {
      const target = amzInput ? amzInput.value.trim() : '';
      const market = amzMarket ? amzMarket.value : 'amazon.eg';
      const rawHtml = (useRawHtml && amzHtmlInput) ? amzHtmlInput.value.trim() : '';
      if (!useRawHtml && !target) {
        if (amzStatus) amzStatus.textContent = 'يرجى لصق رابط Amazon أو رمز ASIN أولاً.';
        return;
      }
      if (useRawHtml && !rawHtml) {
        if (amzStatus) amzStatus.textContent = 'يرجى لصق كود صفحة المنتج HTML أولاً.';
        return;
      }
      if (amzBtn) amzBtn.disabled = true;
      if (amzHtmlBtn) amzHtmlBtn.disabled = true;
      if (amzStatus) amzStatus.textContent = useRawHtml ? 'جاري تحليل كود صفحة Amazon...' : 'جاري سحب بيانات المنتج من Amazon...';

      try {
        const res = await fetch(window.AbouNakhraAdmin.restUrl + '/admin/fetch-amazon-product', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-WP-Nonce': window.AbouNakhraAdmin.nonce
          },
          body: JSON.stringify({
            url_or_asin: target,
            marketplace: market,
            raw_html: rawHtml
          })
        });
        const data = await res.json();
        if (!data || !data.ok) {
          if (amzStatus) amzStatus.textContent = (data && data.error) || 'تعذر سحب المنتج من Amazon.';
          if (data && data.captcha_gate && amzHtmlWrap) {
            amzHtmlWrap.open = true;
          }
          return;
        }
        populateImportedProduct(data, amzStatus, target);
      } catch (err) {
        if (amzStatus) amzStatus.textContent = 'حدث خطأ أثناء الاتصال بالخادم.';
      } finally {
        if (amzBtn) amzBtn.disabled = false;
        if (amzHtmlBtn) amzHtmlBtn.disabled = false;
      }
    }

    if (amzBtn) amzBtn.addEventListener('click', () => runAmazonFetch(false));
    if (amzHtmlBtn) amzHtmlBtn.addEventListener('click', () => runAmazonFetch(true));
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

  const colorRegistry = {};

  function initColorWidget(widget) {
    const scope = widget.getAttribute('data-scope') || 'default';
    const tbody = widget.querySelector('[data-color-tbody]');
    const table = widget.querySelector('[data-color-table]');
    const countBadge = widget.querySelector('[data-color-count]');
    const varOpt = widget.querySelector('[data-color-var-opt]');
    const customName = widget.querySelector('[data-custom-color-name]');
    const customHex = widget.querySelector('[data-custom-color-hex]');
    const addCustomBtn = widget.querySelector('[data-add-custom-color]');
    const presetBtns = Array.from(widget.querySelectorAll('[data-color-preset]'));
    if (!tbody || !table) return;

    function normKey(str) {
      return String(str || '').trim().toLowerCase();
    }

    function syncState() {
      const rows = Array.from(tbody.querySelectorAll('tr'));
      const activeNames = new Set();

      rows.forEach((tr, idx) => {
        const nameInput = tr.querySelector('[data-field="name"]');
        if (nameInput) {
          activeNames.add(normKey(nameInput.value));
        }
        tr.querySelectorAll('[data-field]').forEach((inp) => {
          const field = inp.getAttribute('data-field');
          inp.name = `colors[${idx}][${field}]`;
        });
      });

      const n = rows.length;
      table.style.display = n > 0 ? '' : 'none';
      if (varOpt) varOpt.style.display = n > 0 ? '' : 'none';
      if (countBadge) {
        countBadge.textContent = n === 0 ? 'بدون ألوان' : (n === 1 ? 'لون واحد محدد' : `${n} ألوان محددة`);
        countBadge.classList.toggle('is-active', n > 0);
      }

      presetBtns.forEach((pbtn) => {
        const pname = normKey(pbtn.getAttribute('data-name'));
        pbtn.classList.toggle('is-selected', activeNames.has(pname));
      });
    }

    function findRowByName(name) {
      const target = normKey(name);
      return Array.from(tbody.querySelectorAll('tr')).find((tr) => {
        const inp = tr.querySelector('[data-field="name"]');
        return inp && normKey(inp.value) === target;
      }) || null;
    }

    function addColorRow(item) {
      const cname = String((item && item.name) || '').trim();
      if (!cname || findRowByName(cname)) return;

      const chex = /^#[0-9a-f]{6}$/i.test(String((item && item.hex) || '')) ? item.hex : '#9c958e';
      const tr = document.createElement('tr');

      const tdHex = document.createElement('td');
      const hexInp = document.createElement('input');
      hexInp.type = 'color';
      hexInp.value = chex;
      hexInp.setAttribute('data-field', 'hex');
      hexInp.title = 'درجة اللون';
      tdHex.appendChild(hexInp);

      const tdName = document.createElement('td');
      const nameInp = document.createElement('input');
      nameInp.type = 'text';
      nameInp.value = cname;
      nameInp.required = true;
      nameInp.setAttribute('data-field', 'name');
      nameInp.style.width = '100%';
      nameInp.addEventListener('input', syncState);
      tdName.appendChild(nameInp);

      const tdReg = document.createElement('td');
      const regInp = document.createElement('input');
      regInp.type = 'number';
      regInp.step = '0.01';
      regInp.min = '0';
      regInp.placeholder = 'الافتراضي';
      regInp.value = (item && item.regular_price) ? String(item.regular_price) : '';
      regInp.setAttribute('data-field', 'regular_price');
      regInp.style.width = '100%';
      tdReg.appendChild(regInp);

      const tdSale = document.createElement('td');
      const saleInp = document.createElement('input');
      saleInp.type = 'number';
      saleInp.step = '0.01';
      saleInp.min = '0';
      saleInp.placeholder = '—';
      saleInp.value = (item && item.sale_price) ? String(item.sale_price) : '';
      saleInp.setAttribute('data-field', 'sale_price');
      saleInp.style.width = '100%';
      tdSale.appendChild(saleInp);

      const tdStock = document.createElement('td');
      const stockInp = document.createElement('input');
      stockInp.type = 'number';
      stockInp.step = '1';
      stockInp.min = '0';
      stockInp.placeholder = 'الافتراضي';
      stockInp.value = (item && item.stock_qty !== undefined && item.stock_qty !== null && String(item.stock_qty) !== '') ? String(item.stock_qty) : '';
      stockInp.setAttribute('data-field', 'stock_qty');
      stockInp.style.width = '100%';
      tdStock.appendChild(stockInp);

      const tdImg = document.createElement('td');
      const imgInp = document.createElement('input');
      imgInp.type = 'url';
      imgInp.dir = 'ltr';
      imgInp.placeholder = 'https://... (اختياري)';
      imgInp.value = (item && item.image) ? String(item.image) : '';
      imgInp.setAttribute('data-field', 'image');
      imgInp.style.width = '100%';
      tdImg.appendChild(imgInp);

      const tdDel = document.createElement('td');
      const delBtn = document.createElement('button');
      delBtn.type = 'button';
      delBtn.className = 'button button-small an-color-del-btn';
      delBtn.textContent = 'حذف';
      delBtn.addEventListener('click', () => {
        tr.remove();
        syncState();
      });
      tdDel.appendChild(delBtn);

      tr.append(tdHex, tdName, tdReg, tdSale, tdStock, tdImg, tdDel);
      tbody.appendChild(tr);
      syncState();
    }

    presetBtns.forEach((pbtn) => {
      pbtn.addEventListener('click', () => {
        const cname = pbtn.getAttribute('data-name') || '';
        const chex = pbtn.getAttribute('data-hex') || '#9c958e';
        const existing = findRowByName(cname);
        if (existing) {
          existing.remove();
          syncState();
        } else {
          addColorRow({ name: cname, hex: chex });
        }
      });
    });

    function commitCustomColor() {
      if (!customName) return;
      const cname = customName.value.trim();
      if (!cname) {
        customName.focus();
        return;
      }
      addColorRow({ name: cname, hex: customHex ? customHex.value : '#07518A' });
      customName.value = '';
      customName.focus();
    }

    if (addCustomBtn) {
      addCustomBtn.addEventListener('click', commitCustomColor);
    }
    if (customName) {
      customName.addEventListener('keydown', (ev) => {
        if (ev.key === 'Enter') {
          ev.preventDefault();
          commitCustomColor();
        }
      });
    }

    colorRegistry[scope] = function setColors(colors) {
      tbody.innerHTML = '';
      if (Array.isArray(colors)) {
        colors.forEach(addColorRow);
      }
      syncState();
    };
  }

  document.querySelectorAll('.an-color-widget[data-scope]').forEach(initColorWidget);
  window.AbouNakhraSetColors = function (scopeId, colors) {
    if (typeof colorRegistry[scopeId] === 'function') {
      colorRegistry[scopeId](colors);
    }
  };

  const tickerEditor = document.querySelector('[data-ticker-editor]');
  if (tickerEditor) {
    const textInput = document.getElementById('an-ticker-text');
    const badgeInput = document.getElementById('an-ticker-badge');
    const themeSel = tickerEditor.querySelector('[data-ticker-theme]');
    const previewBox = tickerEditor.querySelector('[data-ticker-preview]');
    const previewBadge = tickerEditor.querySelector('[data-preview-badge]');
    const previewText = tickerEditor.querySelector('[data-preview-text]');
    let activeInput = textInput;

    [textInput, badgeInput].forEach((inp) => {
      if (!inp) return;
      inp.addEventListener('focus', () => {
        activeInput = inp;
      });
      inp.addEventListener('input', refreshTickerPreview);
    });
    if (themeSel) {
      themeSel.addEventListener('change', refreshTickerPreview);
    }

    function refreshTickerPreview() {
      if (previewText && textInput) {
        previewText.textContent = textInput.value.trim() || 'اكتب نص الشريط المتحرك...';
      }
      if (previewBadge && badgeInput) {
        const bVal = badgeInput.value.trim();
        previewBadge.textContent = bVal;
        previewBadge.style.display = bVal ? '' : 'none';
      }
      if (previewBox && themeSel) {
        previewBox.className = `an-ticker-preview an-ticker-preview--${themeSel.value}`;
      }
    }

    tickerEditor.querySelectorAll('[data-emoji-insert]').forEach((ebtn) => {
      ebtn.addEventListener('click', () => {
        const emoji = ebtn.getAttribute('data-emoji-insert') || '';
        const target = activeInput || textInput;
        if (!target || !emoji) return;
        const start = typeof target.selectionStart === 'number' ? target.selectionStart : target.value.length;
        const end = typeof target.selectionEnd === 'number' ? target.selectionEnd : start;
        const before = target.value.slice(0, start);
        const after = target.value.slice(end);
        const padLeft = before && !/\s$/.test(before) ? ' ' : '';
        const padRight = after && !/^\s/.test(after) ? ' ' : '';
        const insertStr = padLeft + emoji + padRight;
        target.value = before + insertStr + after;
        const caret = before.length + insertStr.length;
        target.focus();
        if (typeof target.setSelectionRange === 'function') {
          target.setSelectionRange(caret, caret);
        }
        refreshTickerPreview();
      });
    });
  }

  document.querySelectorAll('[data-perm-preset]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const scope = btn.getAttribute('data-target-scope');
      const raw = btn.getAttribute('data-perm-preset') || '';
      const selected = new Set(raw.split(',').map((s) => s.trim()).filter(Boolean));
      const container = scope ? document.querySelector(`.an-perm-groups[data-perm-scope="${scope}"]`) : null;
      if (!container) return;
      container.querySelectorAll('input[type="checkbox"][name="perms[]"]').forEach((cb) => {
        cb.checked = selected.has(cb.value);
      });
    });
  });
})();
