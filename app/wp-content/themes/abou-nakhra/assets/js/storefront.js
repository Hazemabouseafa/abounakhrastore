(function () {
  const cfg = window.AbouNakhraConfig || {};

  // 1. Header scroll pin & elevation
  const header = document.querySelector('.header');
  let lastY = window.scrollY || 0;
  window.addEventListener('scroll', () => {
    const y = window.scrollY || 0;
    if (header) {
      header.classList.toggle('is-scrolled', y > 10);
      if (!document.documentElement.classList.contains('scroll-locked')) {
        const unpinned = y > 140 && y > lastY;
        header.classList.toggle('is-unpinned', unpinned);
        document.documentElement.classList.toggle('header-unpinned', unpinned);
      }
    }
    lastY = y;
  }, { passive: true });

  // 2. Scroll reveal (non-blocking)
  const reveals = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && reveals.length) {
    const io = new IntersectionObserver((entries) => {
      for (const e of entries) {
        if (e.isIntersecting) {
          e.target.classList.add('is-visible');
          io.unobserve(e.target);
        }
      }
    }, { rootMargin: '80px 0px' });
    reveals.forEach((el) => io.observe(el));
  } else {
    reveals.forEach((el) => el.classList.add('is-visible'));
  }

  // 3. Toast notification helper
  const toaster = document.getElementById('an-toaster');
  function showToast(msg, imgUrl, actionLabel, actionUrl) {
    if (!toaster) return;
    const toast = document.createElement('div');
    toast.className = 'toast';
    toast.setAttribute('role', 'status');
    toast.innerHTML =
      (imgUrl ? '<img class="toast__img" src="' + imgUrl + '" alt="">' : '') +
      '<span class="toast__msg"></span>' +
      (actionLabel ? '<a class="toast__action" href="' + (actionUrl || cfg.cartUrl || '#') + '">' + actionLabel + '</a>' : '') +
      '<button type="button" class="toast__close" aria-label="إغلاق">×</button>';
    toast.querySelector('.toast__msg').textContent = msg;
    toast.querySelector('.toast__close').addEventListener('click', () => toast.remove());
    toaster.appendChild(toast);
    setTimeout(() => toast.remove(), 4200);
  }

  // 4. Native <dialog> drawers controller
  function openDialog(id) {
    const dlg = document.getElementById(id);
    if (!dlg || typeof dlg.showModal !== 'function') return;
    document.documentElement.classList.add('scroll-locked');
    dlg.showModal();
    dlg.classList.add('is-open');
    const auto = dlg.querySelector('[autofocus], input[type="search"], button');
    if (auto) auto.focus();
  }

  function closeDialog(dlg) {
    if (!dlg) return;
    dlg.classList.remove('is-open');
    dlg.close();
    document.documentElement.classList.remove('scroll-locked');
  }

  document.querySelectorAll('dialog.drawer-dialog').forEach((dlg) => {
    dlg.addEventListener('close', () => {
      dlg.classList.remove('is-open');
      document.documentElement.classList.remove('scroll-locked');
    });
    dlg.addEventListener('click', (e) => {
      const panel = dlg.querySelector('.drawer__panel');
      if (panel && !panel.contains(e.target)) {
        closeDialog(dlg);
      }
    });
  });

  document.querySelectorAll('[data-open-dialog]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const id = btn.getAttribute('data-open-dialog');
      if (id === 'an-cart-dialog') refreshMiniCart();
      openDialog(id);
    });
  });

  document.querySelectorAll('[data-close-dialog]').forEach((btn) => {
    btn.addEventListener('click', () => closeDialog(btn.closest('dialog')));
  });

  // 5. Cart badges & mini-cart drawer rendering
  function syncCartBadges(count) {
    document.querySelectorAll('.js-cart-count').forEach((badge) => {
      badge.textContent = String(count);
      badge.classList.toggle('is-empty', count === 0);
      badge.classList.remove('bump');
      void badge.offsetWidth;
      badge.classList.add('bump');
    });
  }

  function renderMiniCart(data) {
    const body = document.getElementById('an-mini-cart-body');
    const foot = document.getElementById('an-mini-cart-foot');
    const countPill = document.getElementById('an-mini-cart-count');
    if (countPill) countPill.textContent = (data.count || 0) + ' قطعة';
    syncCartBadges(data.count || 0);
    if (!body || !foot) return;

    if (!data.items || !data.items.length) {
      body.innerHTML = '<div class="empty"><div class="empty__icon" aria-hidden="true">🛍️</div><h3 class="empty__title">السلة فارغة حالياً</h3><p class="empty__text">أضف منتجاتك المفضلة للبدء في الطلب.</p><a class="btn btn--primary" href="' + (cfg.shopUrl || '/shop/') + '">تصفح المنتجات</a></div>';
      foot.style.display = 'none';
      return;
    }

    foot.style.display = 'block';
    const subEl = document.getElementById('an-mini-cart-subtotal');
    if (subEl) subEl.textContent = data.subtotal_html || '';

    const list = document.createElement('div');
    list.className = 'cdrawer__list';
    data.items.forEach((item) => {
      const row = document.createElement('div');
      row.className = 'cline cline--compact';
      row.innerHTML =
        '<div class="cline__media"><img src="' + item.image + '" alt="" width="72" height="72"></div>' +
        '<div class="cline__info">' +
          '<a class="cline__name" href="' + item.url + '"></a>' +
          '<span class="cline__unit">سعر القطعة: ' + item.unit_price + '</span>' +
          '<div class="cline__row">' +
            '<div class="qty qty--sm">' +
              '<button type="button" class="qty__btn" data-cart-qty="' + item.key + '" data-next="' + (item.qty - 1) + '" aria-label="إنقاص الكمية">-</button>' +
              '<span class="qty__value">' + item.qty + '</span>' +
              '<button type="button" class="qty__btn" data-cart-qty="' + item.key + '" data-next="' + (item.qty + 1) + '" aria-label="زيادة الكمية">+</button>' +
            '</div>' +
            '<strong class="cline__total">' + item.line_total + '</strong>' +
          '</div>' +
        '</div>' +
        '<button type="button" class="cline__remove" data-cart-qty="' + item.key + '" data-next="0" aria-label="حذف المنتج">×</button>';
      row.querySelector('.cline__name').textContent = item.name;
      list.appendChild(row);
    });
    body.innerHTML = '';
    body.appendChild(list);
  }

  async function refreshMiniCart() {
    if (!cfg.restUrl) return;
    try {
      const r = await fetch(cfg.restUrl + '/cart', { credentials: 'same-origin' });
      const data = await r.json();
      if (data && data.ok) renderMiniCart(data);
    } catch (err) {}
  }

  document.addEventListener('click', async (e) => {
    const qtyBtn = e.target.closest('[data-cart-qty]');
    if (qtyBtn && cfg.restUrl) {
      e.preventDefault();
      const key = qtyBtn.getAttribute('data-cart-qty');
      const next = parseInt(qtyBtn.getAttribute('data-next') || '0', 10);
      const res = await fetch(cfg.restUrl + '/cart/update', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
        body: JSON.stringify({ key, quantity: next })
      });
      const data = await res.json();
      if (data && data.ok) renderMiniCart(data);
      else if (data && data.error) showToast(data.error);
      return;
    }

    const addBtn = e.target.closest('[data-add-to-cart]');
    if (addBtn && cfg.restUrl) {
      e.preventDefault();
      const pid = parseInt(addBtn.getAttribute('data-add-to-cart'), 10);
      const qtyInput = document.getElementById('an-pdp-qty');
      const varInput = document.getElementById('an-pdp-variation');
      const qty = (addBtn.hasAttribute('data-pdp-add') && qtyInput) ? parseInt(qtyInput.value || '1', 10) : 1;
      const vid = (addBtn.hasAttribute('data-pdp-add') && varInput) ? parseInt(varInput.value || '0', 10) : 0;

      addBtn.disabled = true;
      try {
        const res = await fetch(cfg.restUrl + '/cart/add', {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
          body: JSON.stringify({ product_id: pid, variation_id: vid, quantity: qty })
        });
        const data = await res.json();
        if (data && data.ok) {
          addBtn.classList.add('is-added');
          renderMiniCart(data);
          const pname = (data.added && data.added.name) ? data.added.name : 'المنتج';
          showToast('تمت إضافة "' + pname + '" إلى السلة', data.added ? data.added.image : '', 'عرض السلة', cfg.cartUrl);
          if (addBtn.hasAttribute('data-buy-now')) {
            window.location.href = cfg.checkoutUrl;
          }
          setTimeout(() => addBtn.classList.remove('is-added'), 1500);
        } else {
          showToast((data && data.error) || 'تعذر إضافة المنتج للسلة.');
        }
      } finally {
        addBtn.disabled = false;
      }
      return;
    }

    const wishBtn = e.target.closest('[data-wishlist-toggle]');
    if (wishBtn && cfg.restUrl) {
      e.preventDefault();
      const pid = parseInt(wishBtn.getAttribute('data-wishlist-toggle'), 10);
      const res = await fetch(cfg.restUrl + '/wishlist/toggle', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
        body: JSON.stringify({ product_id: pid })
      });
      const data = await res.json();
      if (data && data.ok) {
        wishBtn.classList.toggle('is-wished', !!data.added);
        wishBtn.setAttribute('aria-pressed', data.added ? 'true' : 'false');
        showToast(data.added ? 'تمت الإضافة إلى قائمة المفضلة' : 'تمت الإزالة من المفضلة');
      }
    }
  });

  // 6. Live search inside Search Dialog
  const searchInput = document.getElementById('an-live-search-input');
  const searchResults = document.getElementById('an-live-search-results');
  let searchTimer = null;
  if (searchInput && searchResults && cfg.restUrl) {
    searchInput.addEventListener('input', () => {
      clearTimeout(searchTimer);
      const q = searchInput.value.trim();
      if (!q) {
        searchResults.innerHTML = '';
        return;
      }
      searchTimer = setTimeout(async () => {
        const res = await fetch(cfg.restUrl + '/search?q=' + encodeURIComponent(q));
        const data = await res.json();
        if (!data || !data.ok || !data.items.length) {
          searchResults.innerHTML = '<p class="search__empty">لا توجد نتائج مطابقة لـ "' + q.replace(/[<>"&]/g, '') + '"</p>';
          return;
        }
        const wrap = document.createElement('div');
        wrap.className = 'search__results';
        data.items.forEach((it) => {
          const a = document.createElement('a');
          a.className = 'search__item';
          a.href = it.url;
          a.innerHTML = '<img src="' + it.image + '" alt="" width="56" height="56"><span class="search__name"></span><span class="search__price"></span>';
          a.querySelector('.search__name').textContent = it.name;
          a.querySelector('.search__price').textContent = it.price_html;
          wrap.appendChild(a);
        });
        const allLink = document.createElement('a');
        allLink.className = 'search__all';
        allLink.href = (cfg.shopUrl || '/shop/') + '?s=' + encodeURIComponent(q) + '&post_type=product';
        allLink.textContent = 'عرض كل نتائج البحث عن "' + q + '" (' + data.total + ')';
        wrap.appendChild(allLink);
        searchResults.innerHTML = '';
        searchResults.appendChild(wrap);
      }, 220);
    });
  }

  // 7. Promo Carousel
  const promo = document.querySelector('.promo');
  if (promo) {
    const slides = Array.from(promo.querySelectorAll('.promo__slide'));
    const dots = Array.from(promo.querySelectorAll('.promo__dot'));
    let idx = 0;
    let paused = false;
    function setSlide(next) {
      idx = (next + slides.length) % slides.length;
      slides.forEach((s, i) => s.classList.toggle('is-active', i === idx));
      dots.forEach((d, i) => d.classList.toggle('is-active', i === idx));
    }
    const prevBtn = promo.querySelector('.promo__prev');
    const nextBtn = promo.querySelector('.promo__next');
    if (prevBtn) prevBtn.addEventListener('click', () => setSlide(idx - 1));
    if (nextBtn) nextBtn.addEventListener('click', () => setSlide(idx + 1));
    dots.forEach((d, i) => d.addEventListener('click', () => setSlide(i)));
    const pauseBtn = promo.querySelector('.promo__pause');
    if (pauseBtn) {
      pauseBtn.addEventListener('click', () => {
        paused = !paused;
        pauseBtn.textContent = paused ? '▶' : '⏸';
        pauseBtn.setAttribute('aria-pressed', paused ? 'true' : 'false');
      });
    }
    setInterval(() => {
      if (!paused && slides.length > 1) setSlide(idx + 1);
    }, 5500);
  }

  // 8. Rail scroll arrows
  document.querySelectorAll('.rail').forEach((rail) => {
    const track = rail.querySelector('.rail__track');
    const prev = rail.querySelector('.rail__btn--prev');
    const next = rail.querySelector('.rail__btn--next');
    if (!track) return;
    const step = () => Math.max(280, track.clientWidth * 0.72);
    const dir = document.documentElement.dir === 'rtl' ? -1 : 1;
    if (prev) prev.addEventListener('click', () => track.scrollBy({ left: -step() * dir, behavior: 'smooth' }));
    if (next) next.addEventListener('click', () => track.scrollBy({ left: step() * dir, behavior: 'smooth' }));
  });

  // 9. PDP Gallery, Qty stepper & Variation swatches
  const pdpGallery = document.querySelector('.gallery');
  if (pdpGallery) {
    const track = pdpGallery.querySelector('.gallery__track');
    const thumbs = Array.from(pdpGallery.querySelectorAll('.gallery__thumb'));
    const countEl = pdpGallery.querySelector('.gallery__count');
    let gIdx = 0;
    function goSlide(next) {
      if (!track || !thumbs.length) return;
      gIdx = (next + thumbs.length) % thumbs.length;
      const slide = track.children[gIdx];
      if (slide) slide.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
      thumbs.forEach((t, i) => t.classList.toggle('is-active', i === gIdx));
      if (countEl) countEl.textContent = (gIdx + 1) + ' / ' + thumbs.length;
    }
    thumbs.forEach((t, i) => t.addEventListener('click', () => goSlide(i)));
    const gp = pdpGallery.querySelector('.gallery__arrow--prev');
    const gn = pdpGallery.querySelector('.gallery__arrow--next');
    if (gp) gp.addEventListener('click', () => goSlide(gIdx - 1));
    if (gn) gn.addEventListener('click', () => goSlide(gIdx + 1));
  }

  document.querySelectorAll('.js-qty-stepper').forEach((box) => {
    const input = box.querySelector('input');
    const valEl = box.querySelector('.qty__value');
    const dec = box.querySelector('[data-qty-dec]');
    const inc = box.querySelector('[data-qty-inc]');
    if (!input || !valEl) return;
    const update = (v) => {
      const next = Math.max(1, v);
      input.value = String(next);
      valEl.textContent = String(next);
    };
    if (dec) dec.addEventListener('click', () => update(parseInt(input.value || '1', 10) - 1));
    if (inc) inc.addEventListener('click', () => update(parseInt(input.value || '1', 10) + 1));
  });

  // Variation swatch click on PDP
  document.querySelectorAll('[data-var-option]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const group = btn.closest('.swatches');
      if (group) group.querySelectorAll('[data-var-option]').forEach((b) => b.classList.remove('is-active'));
      btn.classList.add('is-active');
      const vid = btn.getAttribute('data-var-id');
      const vprice = btn.getAttribute('data-var-price');
      const vimg = btn.getAttribute('data-var-img');
      const varInput = document.getElementById('an-pdp-variation');
      const priceNow = document.querySelector('.pdp__price .price__now');
      if (varInput && vid) varInput.value = vid;
      if (priceNow && vprice) priceNow.textContent = vprice;
      if (vimg && pdpGallery) {
        const slides = Array.from(pdpGallery.querySelectorAll('.gallery__slide img'));
        const idx = slides.findIndex((im) => im.getAttribute('src') === vimg);
        if (idx >= 0) {
          const thumbs = Array.from(pdpGallery.querySelectorAll('.gallery__thumb'));
          if (thumbs[idx]) thumbs[idx].click();
        }
      }
    });
  });

  // 10. WhatsApp Order Creation on Checkout (saves real HPOS order first, prevents duplicate orders)
  const waCheckoutBtn = document.getElementById('an-whatsapp-order-btn');
  if (waCheckoutBtn && cfg.restUrl) {
    let idemKey = 'wa_' + Date.now() + '_' + Math.random().toString(36).slice(2, 10);
    waCheckoutBtn.addEventListener('click', async () => {
      const form = waCheckoutBtn.closest('form.woocommerce-checkout') || document.querySelector('form.woocommerce-checkout');
      if (!form) return;
      const getVal = (name) => {
        const el = form.querySelector('[name="' + name + '"]');
        return el ? el.value.trim() : '';
      };
      const targetEl = document.getElementById('an-wa-target-select');
      const shipEl = form.querySelector('input[name^="shipping_method"]:checked') || form.querySelector('input[name^="shipping_method"]');
      let zoneId = '';
      if (shipEl && shipEl.value && shipEl.value.includes(':')) {
        zoneId = shipEl.value.split(':')[1];
      }

      waCheckoutBtn.disabled = true;
      const statusBox = document.getElementById('an-wa-order-status');
      if (statusBox) statusBox.textContent = 'جاري إنشاء الطلب وحجز الكمية...';

      try {
        const res = await fetch(cfg.restUrl + '/whatsapp/order', {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
          body: JSON.stringify({
            name: getVal('billing_first_name'),
            phone: getVal('billing_phone'),
            whatsapp: getVal('billing_whatsapp'),
            governorate: getVal('billing_state'),
            city: getVal('billing_city'),
            address: getVal('billing_address_1'),
            landmark: getVal('billing_landmark'),
            notes: getVal('order_comments'),
            target_whatsapp: targetEl ? targetEl.value : cfg.whatsappDef,
            shipping_zone_id: zoneId,
            idempotency_key: idemKey
          })
        });
        const data = await res.json();
        if (data && data.ok) {
          if (statusBox) {
            statusBox.innerHTML = 'تم تسجيل طلبك المرجعي <strong>#' + data.order_number + '</strong> بحالة "قيد التأكيد". <a href="' + data.whatsapp_url + '" target="_blank" rel="noopener" class="btn btn--whatsapp btn--sm" style="margin-top:8px;">فتح محادثة واتساب الآن</a>';
          }
          window.open(data.whatsapp_url, '_blank', 'noopener');
        } else {
          if (statusBox) statusBox.textContent = (data && data.error) || 'يرجى التأكد من استكمال الحقول المطلوبة.';
          waCheckoutBtn.disabled = false;
        }
      } catch (err) {
        if (statusBox) statusBox.textContent = 'حدث خطأ أثناء الاتصال بالخادم.';
        waCheckoutBtn.disabled = false;
      }
    });
  }

  document.querySelectorAll('[data-hero-ticker]').forEach((ticker) => {
    const toggle = ticker.querySelector('[data-ticker-toggle]');
    const ico = toggle ? toggle.querySelector('.hticker__toggle-ico') : null;
    const track = ticker.querySelector('[data-ticker-track]');
    const motion = ticker.getAttribute('data-motion') || 'auto';
    const isSticky = ticker.getAttribute('data-sticky') === '1';
    const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const nativeScrollSupported = typeof CSS !== 'undefined' && typeof CSS.supports === 'function'
      && CSS.supports('(animation-timeline: scroll()) and (animation-range: 0% 100%)');
    const scrollStateSupported = typeof CSS !== 'undefined' && typeof CSS.supports === 'function'
      && CSS.supports('container-type: scroll-state');

    if (isSticky && !scrollStateSupported && 'IntersectionObserver' in window) {
      let stuckObs = null;
      const attachStuckObserver = () => {
        if (stuckObs) stuckObs.disconnect();
        const topOffset = parseFloat(getComputedStyle(ticker).top) || 0;
        stuckObs = new IntersectionObserver(
          ([e]) => {
            ticker.classList.toggle('is-stuck', e.intersectionRatio < 1 && ticker.getBoundingClientRect().top <= topOffset + 2);
          },
          {
            root: null,
            threshold: [1],
            rootMargin: `-${Math.round(topOffset) + 1}px 0px 0px 0px`,
          }
        );
        stuckObs.observe(ticker);
      };
      attachStuckObserver();
      window.addEventListener('resize', attachStuckObserver, { passive: true });
    }

    function syncScrollFallback() {
      if (!track || ticker.classList.contains('is-paused') || reduced) return;
      const docEl = document.documentElement;
      const maxScroll = Math.max(1, (docEl.scrollHeight || 0) - window.innerHeight);
      const progress = Math.min(1, Math.max(0, window.scrollY / maxScroll));
      track.style.transform = `translate3d(${(progress * 66.6667).toFixed(4)}%, 0, 0)`;
    }

    if (motion === 'scroll' && !nativeScrollSupported && !reduced && track) {
      let ticking = false;
      const onScroll = () => {
        if (ticking) return;
        ticking = true;
        window.requestAnimationFrame(() => {
          syncScrollFallback();
          ticking = false;
        });
      };
      if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
          entries.forEach((entry) => {
            if (entry.isIntersecting) {
              window.addEventListener('scroll', onScroll, { passive: true });
              syncScrollFallback();
            } else {
              window.removeEventListener('scroll', onScroll);
            }
          });
        }, { threshold: 0 });
        io.observe(ticker);
      } else {
        window.addEventListener('scroll', onScroll, { passive: true });
      }
      syncScrollFallback();
    }

    if (!toggle) return;
    toggle.addEventListener('click', () => {
      const paused = ticker.classList.toggle('is-paused');
      toggle.setAttribute('aria-label', paused ? 'تشغيل الشريط المتحرك' : 'إيقاف الشريط المتحرك مؤقتاً');
      if (ico) ico.textContent = paused ? '▶' : '⏸';
      if (!paused && motion === 'scroll' && !nativeScrollSupported) {
        syncScrollFallback();
      }
    });
  });
})();
