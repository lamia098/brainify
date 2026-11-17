/* Brainify front-end — no build step, no dependencies. */
(() => {
  const B = window.Brainify || {};
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  const csrf = $('meta[name="csrf-token"]')?.content || '';
  const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- toast ---------- */
  const toastEl = $('[data-toast]');
  let toastTimer;
  function toast(msg) {
    if (!toastEl) return;
    $('[data-toast-text]', toastEl).textContent = msg;
    toastEl.classList.remove('is-hidden');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toastEl.classList.add('is-hidden'), 3200);
  }
  if (toastEl && !toastEl.classList.contains('is-hidden')) toastTimer = setTimeout(() => toastEl.classList.add('is-hidden'), 3800);

  /* ---------- http ---------- */
  async function send(url, method, body) {
    if (B.demo) throw new Error('هذه معاينة للتصميم فقط. شغّل الموقع مع خدمة الذكاء الاصطناعي لتجربة هذه الخطوة.');
    const res = await fetch(url, {
      method,
      headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
      body: body ? JSON.stringify(body) : undefined,
    });
    if (res.status === 401 || res.status === 419) { location.reload(); throw new Error('انتهت الجلسة. سجّل الدخول مرة أخرى.'); }
    const data = await res.json().catch(() => ({}));
    if (!res.ok || data.ok === false) {
      const first = data.errors ? Object.values(data.errors)[0]?.[0] : null;
      if (data.upgrade) setTimeout(() => { location.href = data.upgrade; }, 2400);
      throw new Error(first || data.message || 'حدث خطأ غير متوقع. حاول مرة أخرى.');
    }
    return data;
  }

  /* ---------- navigation ---------- */
  const siteMenu = $('[data-site-menu]');
  siteMenu?.addEventListener('click', () => {
    const open = $('#site-nav').classList.toggle('is-open');
    siteMenu.setAttribute('aria-expanded', String(open));
  });
  const header = $('[data-site-header]');
  if (header) {
    const onScroll = () => header.classList.toggle('is-scrolled', scrollY > 8);
    addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }
  const sideToggles = $$('[data-sidebar-toggle]');
  const sidebar = $('[data-sidebar]');
  let scrim;
  function setSidebar(open) {
    sidebar.classList.toggle('is-open', open);
    sideToggles.forEach((t) => t.setAttribute('aria-expanded', String(open)));
    if (open) {
      scrim = document.createElement('div');
      scrim.className = 'scrim';
      scrim.addEventListener('click', () => setSidebar(false));
      document.body.appendChild(scrim);
    } else scrim?.remove();
  }
  sideToggles.forEach((t) => t.addEventListener('click', () => setSidebar(!sidebar.classList.contains('is-open'))));
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && sidebar?.classList.contains('is-open')) setSidebar(false); });

  const brandSelect = $('[data-brand-select]');
  brandSelect?.addEventListener('change', () => {
    const f = brandSelect.closest('form');
    f.action = brandSelect.value;
    if (B.demo) return toast('تم تغيير العلامة الحالية');
    f.submit();
  });

  /* ---------- sign-in: phone / email tabs (no reload) ---------- */
  const tabs = $('[data-tabs]');
  if (tabs) {
    $$('[data-tab]', tabs).forEach((t) => t.addEventListener('click', (e) => {
      e.preventDefault();
      $$('[data-tab]', tabs).forEach((x) => x.setAttribute('aria-selected', String(x === t)));
      $$('[data-panel]').forEach((p) => (p.hidden = p.dataset.panel !== t.dataset.tab));
      history.replaceState(null, '', t.href);
      $(`[data-panel="${t.dataset.tab}"] input:not([type=hidden])`)?.focus();
    }));
  }

  /* ---------- 6-digit code boxes ---------- */
  const otp = $('[data-otp]');
  if (otp) {
    const boxes = $$('.otp__box', otp);
    const hidden = $('[data-otp-value]');
    const form = otp.closest('form');
    const toLatin = (v) => v.replace(/[٠-٩]/g, (d) => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/\D/g, '');
    const sync = () => {
      hidden.value = boxes.map((b) => b.value).join('');
      if (hidden.value.length === 6) form.requestSubmit();
    };
    boxes.forEach((b, i) => {
      b.addEventListener('input', () => {
        const v = toLatin(b.value);
        if (v.length > 1) {                       // pasted or autofilled the whole code
          v.slice(0, 6).split('').forEach((d, k) => { if (boxes[k]) boxes[k].value = d; });
          boxes[Math.min(v.length, 6) - 1].focus();
        } else {
          b.value = v;
          if (v && boxes[i + 1]) boxes[i + 1].focus();
        }
        sync();
      });
      b.addEventListener('keydown', (e) => {
        if (e.key === 'Backspace' && !b.value && boxes[i - 1]) { boxes[i - 1].focus(); boxes[i - 1].value = ''; }
      });
    });
    form.addEventListener('submit', () => { hidden.value = boxes.map((b) => b.value).join(''); });
  }
  const resend = $('[data-resend]');
  if (resend) {
    let left = Number(resend.dataset.wait || 60);
    const label = resend.textContent;
    resend.disabled = true;
    const tick = () => {
      if (left <= 0) { resend.disabled = false; resend.textContent = label; return; }
      resend.textContent = `${label} (${left--})`;
      setTimeout(tick, 1000);
    };
    tick();
  }

  /* ---------- confirm forms ---------- */
  document.addEventListener('submit', (e) => {
    const msg = e.target.dataset?.confirm;
    if (msg && !confirm(msg)) e.preventDefault();
  });

  /* ---------- post renderer (DOM only; server text never goes through innerHTML) ---------- */
  const el = (tag, cls, text) => {
    const n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text != null) n.textContent = text;
    return n;
  };
  const icon = (id, size) => {
    const s = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    s.setAttribute('aria-hidden', 'true');
    if (size) { s.setAttribute('class', 'i'); s.style.width = s.style.height = size + 'px'; }
    const u = document.createElementNS('http://www.w3.org/2000/svg', 'use');
    u.setAttribute('href', '#' + id);
    s.appendChild(u);
    return s;
  };
  const QUICK = [
    ['اختصار', 'اختصر المنشور'],
    ['نبرة أقوى', 'اجعل النبرة أقوى وأكثر حماسًا'],
    ['إضافة عرض', 'أضف عرض خصم 15% لفترة محدودة'],
    ['ترجمة للإنجليزية', 'Translate it to English and keep the same style'],
  ];
  const fmt = (n) => Number(n).toLocaleString('en');

  function renderPost(item) {
    const p = (B.platforms || {})[item.platform] || { label: item.platform, limit: item.limit };
    const limit = item.limit || p.limit;
    const card = el('article', 'post');
    card.dataset.platform = item.platform;
    card.dataset.contentId = item.id;

    const head = el('header', 'post__head');
    const plat = el('span', 'post__platform');
    plat.append(icon('p-' + item.platform), document.createTextNode(p.label));
    const badges = el('span', 'badges');
    badges.append(el('span', 'badge ' + (item.valid ? 'badge--ok' : 'badge--warn'), item.valid ? 'مطابق للمنصة' : 'يتجاوز الحد'));
    if (item.provider) { const b = el('span', 'badge', B.providers?.[item.provider]?.label || item.provider); b.dir = 'ltr'; badges.append(b); }
    head.append(plat, badges);

    const body = el('div', 'post__body');
    if (item.hook) body.append(el('p', 'post__hook', item.hook));
    const text = el('p', 'post__text', item.body);
    text.dataset.body = '';
    body.append(text);
    if (item.cta) body.append(el('p', 'post__cta', item.cta));

    const tags = el('div', 'post__tags');
    tags.dataset.tags = '';
    fillTags(tags, item.hashtags);

    const foot = el('footer', 'post__foot');
    const meter = el('span', 'meter' + (item.valid ? '' : ' is-over'));
    const bar = el('i');
    bar.style.setProperty('--w', Math.min(100, Math.round(item.chars * 100 / limit)) + '%');
    meter.append(bar);
    const count = el('span', 'post__count', `${item.chars} / ${fmt(limit)} حرف`);
    count.dataset.count = '';
    const actions = el('span', 'post__actions');
    const copy = el('button', 'btn btn--secondary btn--sm');
    copy.type = 'button';
    copy.dataset.copy = '';
    copy.append(icon('i-copy', 15), document.createTextNode('نسخ'));
    actions.append(copy);
    foot.append(meter, count, actions);

    const refine = el('div', 'refine');
    const quick = el('div', 'refine__quick');
    QUICK.forEach(([label, cmd]) => { const b = el('button', null, label); b.type = 'button'; b.dataset.quick = cmd; quick.append(b); });
    const form = el('form');
    form.dataset.refineForm = '';
    const input = el('input', 'input');
    Object.assign(input, { name: 'instruction', placeholder: 'اكتب التعديل المطلوب', maxLength: 600, autocomplete: 'off' });
    input.setAttribute('aria-label', 'التعديل المطلوب');
    const go = el('button', 'btn btn--sm', 'تعديل');
    go.type = 'submit';
    form.append(input, go);
    refine.append(quick, form);

    card.append(head, body, tags, foot, refine);
    return card;
  }

  function fillTags(box, hashtags) {
    box.replaceChildren(...String(hashtags || '').split(/\s+/).filter(Boolean).map((t) => el('span', 'tag', t)));
  }

  function errorNote(platform, msg) {
    const n = el('p', 'alert alert--error', `${B.platforms?.[platform]?.label || platform}: ${msg}`);
    n.setAttribute('role', 'alert');
    return n;
  }

  /* ---------- studio ---------- */
  const form = $('[data-studio-form]');
  if (form) {
    const results = $('[data-results]');
    const errorEl = $('[data-form-error]');
    const submit = $('[data-submit]');
    const submitLabel = $('span', submit);

    const setMode = (mode) => {
      const inputs = $$('[data-platform-input]', form);
      inputs.forEach((inp, k) => {
        const was = inp.checked;
        inp.type = mode === 'multi' ? 'checkbox' : 'radio';
        inp.name = mode === 'multi' ? 'platforms' : 'platform';
        inp.checked = mode === 'multi' ? (was || k < 3) : was;
      });
      if (mode === 'single') {
        const on = inputs.filter((i) => i.checked);
        if (!on.length) inputs[0].checked = true;
        on.slice(1).forEach((i) => (i.checked = false));
      }
      submitLabel.textContent = mode === 'multi' ? 'كتابة منشور لكل منصة' : 'كتابة المنشور';
    };
    $$('input[name="mode"]', form).forEach((r) => r.addEventListener('change', () => setMode(r.value)));

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      errorEl.hidden = true;
      const fd = new FormData(form);
      const multi = fd.get('mode') === 'multi';
      const payload = {
        brand_id: Number(fd.get('brand_id')),
        product: (fd.get('product') || '').trim(),
        language: fd.get('language'),
        provider: fd.get('provider'),
        goal: fd.get('goal'),
        tone: fd.get('tone') || null,
      };
      if (multi) payload.platforms = fd.getAll('platforms'); else payload.platform = fd.get('platform');

      if (payload.product.length < 2) return showError('اكتب وصف المنتج أو الفكرة.');
      if (multi && !payload.platforms.length) return showError('اختر منصة واحدة على الأقل.');

      $$('[data-empty]', results).forEach((n) => n.remove());
      const thinking = $('#tpl-thinking').content.firstElementChild.cloneNode(true);
      results.prepend(thinking);
      submit.disabled = true;
      try {
        const data = await send(multi ? B.routes.multi : B.routes.post, 'POST', payload);
        thinking.remove();
        const items = multi ? data.items : [data.item];
        [...items].reverse().forEach((it) => results.prepend(it.error ? errorNote(it.platform, it.error) : renderPost(it)));
        if (innerWidth < 1080) results.firstElementChild?.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'start' });
        toast(items.length > 1 ? `تمت كتابة ${items.length} منشورات وحفظها في المكتبة` : 'تمت كتابة المنشور وحفظه في المكتبة');
      } catch (err) {
        thinking.remove();
        showError(err.message);
      } finally {
        submit.disabled = false;
      }
    });

    function showError(msg) { errorEl.textContent = msg; errorEl.hidden = false; }
  }

  /* ---------- delegated actions: copy, quick refine, favorite, print ---------- */
  document.addEventListener('click', async (e) => {
    const copyBtn = e.target.closest('[data-copy]');
    if (copyBtn) {
      const card = copyBtn.closest('.post');
      const text = [$('.post__hook', card)?.textContent, $('[data-body]', card)?.textContent, $('.post__cta', card)?.textContent,
        $$('.tag', card).map((t) => t.textContent).join(' ')].filter(Boolean).join('\n\n');
      try { await navigator.clipboard.writeText(text); toast('تم نسخ المنشور'); } catch { toast('تعذّر النسخ. حدّد النص وانسخه يدويًا.'); }
      return;
    }
    const quick = e.target.closest('[data-quick]');
    if (quick) {
      const f = $('[data-refine-form]', quick.closest('.post'));
      f.instruction.value = quick.dataset.quick;
      f.requestSubmit();
      return;
    }
    const copyText = e.target.closest('[data-copy-text]');
    if (copyText) {
      try { await navigator.clipboard.writeText($(copyText.dataset.copyText).value); toast('تم نسخ الوصف'); } catch { toast('تعذّر النسخ. حدّد النص وانسخه يدويًا.'); }
      return;
    }
    const fav = e.target.closest('[data-fav]');
    if (fav) {
      try {
        const data = await send(fav.dataset.fav, 'PATCH');
        const on = B.demo ? fav.getAttribute('aria-pressed') !== 'true' : data.favorite;
        fav.setAttribute('aria-pressed', String(on));
        const svg = $('svg', fav);
        $('use', svg).setAttribute('href', on ? '#i-star-fill' : '#i-star');
        svg.style.color = on ? 'var(--accent)' : 'currentColor';
        toast(on ? 'تمت الإضافة إلى المفضلة' : 'تمت الإزالة من المفضلة');
      } catch (err) { toast(err.message); }
    }
  });

  document.addEventListener('submit', async (e) => {
    const f = e.target.closest('[data-refine-form]');
    if (!f) return;
    e.preventDefault();
    const card = f.closest('.post');
    const instruction = f.instruction.value.trim();
    if (!instruction) { f.instruction.focus(); return; }
    const btn = $('button[type="submit"]', f);
    btn.disabled = true;
    btn.textContent = 'جارٍ التعديل...';
    try {
      const { item } = await send(B.routes.refine, 'POST', { content_id: Number(card.dataset.contentId), instruction });
      $('[data-body]', card).textContent = item.body;
      $('.post__hook', card)?.remove();
      $('.post__cta', card)?.remove();
      fillTags($('[data-tags]', card), item.hashtags);
      $('[data-count]', card).textContent = `${item.chars} / ${fmt(item.limit)} حرف`;
      const meter = $('.meter', card);
      meter.classList.toggle('is-over', !item.valid);
      $('i', meter).style.setProperty('--w', Math.min(100, Math.round(item.chars * 100 / item.limit)) + '%');
      f.reset();
      toast('تم تعديل المنشور');
    } catch (err) {
      toast(err.message);
    } finally {
      btn.disabled = false;
      btn.textContent = 'تعديل';
    }
  });

  /* ---------- planner ---------- */
  $$('[data-busy-form]').forEach((f) => f.addEventListener('submit', () => {
    const b = $('[data-busy-text]', f);
    if (b) { b.disabled = true; b.textContent = b.dataset.busyText; }
  }));
  $$('[data-status-url]').forEach((s) => s.addEventListener('change', async () => {
    try {
      await send(s.dataset.statusUrl, 'PATCH', { status: s.value });
      s.dataset.v = s.value;
      toast('تم تحديث الحالة');
    } catch (err) { toast(err.message); }
  }));

  /* ---------- onboarding tour: one step per section, with Next and Skip ---------- */
  const tourData = $('#tour-steps');
  const demoToured = B.demo && (() => { try { return sessionStorage.getItem('bf_toured'); } catch { return null; } })();
  if (tourData && !demoToured) {
    const steps = JSON.parse(tourData.textContent);
    if (B.demo) {
      const n = (() => { try { return (sessionStorage.getItem('bf_name') || '').trim().split(/\s+/)[0]; } catch { return ''; } })();
      if (n) steps[0].title = `أهلًا ${n}، هذا Brainify`;
    }
    const visible = (el) => {
      if (!el || !el.getClientRects().length || getComputedStyle(el).visibility === 'hidden') return false;
      const r = el.getBoundingClientRect();
      return r.right > 0 && r.left < innerWidth && r.bottom > 0 && r.top < innerHeight;   // not the off-screen drawer
    };
    const findTarget = (key) => {
      if (!key) return null;
      const all = $$(`[data-tour="${key}"]`).filter(visible);
      return all[0] || $$('[data-tour="more"]').filter(visible)[0] || null;
    };
    let i = 0;
    const root = el('div', 'tour');
    root.setAttribute('role', 'dialog');
    root.setAttribute('aria-modal', 'true');
    root.setAttribute('aria-labelledby', 'tour-title');
    const hole = el('div', 'tour__hole');
    const tip = el('div', 'tour__tip');
    const count = el('p', 'tour__count');
    const title = el('h2', 'tour__title'); title.id = 'tour-title';
    const text = el('p', 'tour__text');
    const dots = el('div', 'tour__dots');
    const actions = el('div', 'tour__actions');
    const skip = el('button', 'btn btn--ghost btn--sm', 'تخطي'); skip.type = 'button';
    const next = el('button', 'btn btn--sm', 'التالي'); next.type = 'button';
    actions.append(skip, next);
    tip.append(count, title, text, dots, actions);
    root.append(hole, tip);
    steps.forEach(() => dots.append(el('i')));

    const finish = () => {
      root.remove();
      document.removeEventListener('keydown', onKey);
      removeEventListener('resize', place);
      if (B.demo) { try { sessionStorage.setItem('bf_toured', '1'); } catch {} }
      if (!B.demo) fetch(BrainifyTour.done, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' } }).catch(() => {});
    };
    const place = () => {
      const s = steps[i];
      const t = findTarget(s.target);
      const vw = innerWidth, vh = innerHeight;
      tip.style.removeProperty('top'); tip.style.removeProperty('left');
      if (!t) {                                   // centred welcome card
        hole.style.cssText = `top:${vh / 2}px;left:${vw / 2}px;width:0;height:0`;
        root.classList.add('is-center');
        return;
      }
      root.classList.remove('is-center');
      t.scrollIntoView({ block: 'nearest' });
      const r = t.getBoundingClientRect();
      const pad = 6;
      hole.style.cssText = `top:${r.top - pad}px;left:${r.left - pad}px;width:${r.width + pad * 2}px;height:${r.height + pad * 2}px`;
      const tw = tip.offsetWidth, th = tip.offsetHeight, gap = 16;
      let top, left;
      if (r.left - tw - gap > 8) { left = r.left - tw - gap; top = r.top + r.height / 2 - th / 2; }      // to the left (sidebar)
      else if (r.top - th - gap > 8) { top = r.top - th - gap; left = r.left + r.width / 2 - tw / 2; }    // above (bottom tabs)
      else { top = r.bottom + gap; left = r.left + r.width / 2 - tw / 2; }
      tip.style.top = Math.max(8, Math.min(top, vh - th - 8)) + 'px';
      tip.style.left = Math.max(8, Math.min(left, vw - tw - 8)) + 'px';
    };
    const show = () => {
      const s = steps[i];
      count.textContent = i === 0 ? 'جولة التعريف' : `${i} من ${steps.length - 1}`;
      title.textContent = s.title;
      text.textContent = s.text;
      $$('i', dots).forEach((d, k) => d.classList.toggle('is-on', k === i));
      next.textContent = i === 0 ? 'ابدأ الجولة' : (i === steps.length - 1 ? 'ابدأ الاستخدام' : 'التالي');
      skip.hidden = i === steps.length - 1;
      requestAnimationFrame(place);
      next.focus({ preventScroll: true });
    };
    const onKey = (e) => {
      if (e.key === 'Escape') finish();
      if (e.key === 'Enter' && document.activeElement !== skip) next.click();
    };
    next.addEventListener('click', () => { if (i < steps.length - 1) { i++; show(); } else finish(); });
    skip.addEventListener('click', finish);
    document.addEventListener('keydown', onKey);
    addEventListener('resize', place);
    setTimeout(() => { document.body.append(root); show(); }, 500);
  }

  /* ---------- landing: the pre-flight check (one orchestrated moment) ---------- */
  const scoreCard = $('[data-score-card]');
  if (scoreCard) {
    const ring = $('[data-ring]', scoreCard);
    const value = $('[data-ring-value]', scoreCard);
    const checks = $$('[data-check]', scoreCard);
    const target = Number(ring.dataset.target);
    const finish = () => { ring.style.setProperty('--p', target); value.textContent = target; checks.forEach((c) => c.classList.add('is-in')); };
    if (reduced) finish();
    else {
      scoreCard.closest('.lift__stage')?.classList.add('is-scanning');
      checks.forEach((c, k) => setTimeout(() => c.classList.add('is-in'), 900 + k * 420));
      const t0 = performance.now() + 700;
      const dur = 2200;
      requestAnimationFrame(function tick(now) {
        const p = Math.max(0, Math.min(1, (now - t0) / dur));
        const eased = 1 - Math.pow(1 - p, 3);
        const v = Math.round(target * eased);
        ring.style.setProperty('--p', v);
        value.textContent = v;
        if (p < 1) requestAnimationFrame(tick);
      });
    }
  }

  /* ---------- video upload with progress ---------- */
  const upForm = $('[data-upload-form]');
  if (upForm) {
    const zone = $('[data-dropzone]', upForm);
    const file = $('[data-file]', upForm);
    const name = $('[data-file-name]', upForm);
    const meta = $('[data-file-meta]', upForm);
    const bar = $('[data-progress]', upForm);
    const btn = $('[data-upload-btn]', upForm);
    const mb = (n) => (n / 1048576).toFixed(1);
    file.addEventListener('change', () => {
      const f = file.files[0];
      if (!f) return;
      zone.classList.add('has-file');
      name.textContent = f.name;
      meta.textContent = `${mb(f.size)} ميجابايت`;
    });
    ['dragenter', 'dragover'].forEach((ev) => zone.addEventListener(ev, () => zone.classList.add('is-over')));
    ['dragleave', 'drop'].forEach((ev) => zone.addEventListener(ev, () => zone.classList.remove('is-over')));

    upForm.addEventListener('submit', (e) => {
      e.preventDefault();
      if (!file.files[0]) { toast('اختر مقطع الفيديو أولًا.'); return; }
      if (B.demo) { location.href = 'video-report.html'; return; }
      const xhr = new XMLHttpRequest();
      xhr.open('POST', upForm.action);
      xhr.setRequestHeader('Accept', 'application/json');
      xhr.setRequestHeader('X-CSRF-TOKEN', csrf);
      bar.hidden = false;
      btn.disabled = true;
      $('span', btn).textContent = 'جارٍ الرفع...';
      xhr.upload.onprogress = (ev) => { if (ev.lengthComputable) $('i', bar).style.setProperty('--w', Math.round(ev.loaded * 100 / ev.total) + '%'); };
      xhr.onload = () => {
        let data = {};
        try { data = JSON.parse(xhr.responseText); } catch {}
        if (xhr.status < 300 && data.redirect) { location.href = data.redirect; return; }
        const first = data.errors ? Object.values(data.errors)[0]?.[0] : null;
        if (data.upgrade) setTimeout(() => { location.href = data.upgrade; }, 2400);
        toast(first || data.message || (xhr.status === 413 ? 'حجم الملف أكبر من المسموح على الخادم.' : 'تعذّر رفع المقطع.'));
        btn.disabled = false; bar.hidden = true;
        $('span', btn).textContent = 'ارفع وافحص المقطع';
      };
      xhr.onerror = () => { toast('انقطع الاتصال أثناء الرفع.'); btn.disabled = false; bar.hidden = true; };
      xhr.send(new FormData(upForm));
    });
  }

  /* ---------- video review (runs right after upload) ---------- */
  const reviewBox = $('[data-review]');
  if (reviewBox) {
    const steps = $$('[data-steps] li', reviewBox);
    const errorEl = $('[data-review-error]', reviewBox);
    const retry = $('[data-review-retry]', reviewBox);
    let timer;
    const run = async () => {
      errorEl.hidden = true; retry.hidden = true;
      let k = 0;
      steps.forEach((li, i) => li.className = i === 0 ? 'is-on' : '');
      timer = setInterval(() => {
        if (k < steps.length - 1) { steps[k].className = 'is-done'; steps[++k].className = 'is-on'; }
      }, 7000);
      try {
        await send(reviewBox.dataset.review, 'POST', {});
        steps.forEach((li) => li.className = 'is-done');
        if (B.demo) { location.href = 'video-report.html'; return; }
        location.reload();
      } catch (err) {
        errorEl.textContent = err.message; errorEl.hidden = false; retry.hidden = false;
      } finally { clearInterval(timer); }
    };
    retry.addEventListener('click', run);
    run();
  }

  /* ---------- publish form ---------- */
  $$('[data-counted]').forEach((ta) => {
    const out = $(`[data-count-for="${ta.id}"]`);
    const max = Number(ta.dataset.max || 2200);
    const upd = () => out && (out.textContent = `${ta.value.length} / ${max.toLocaleString('en')}`);
    ta.addEventListener('input', upd); upd();
  });
  $$('[data-use-suggested]').forEach((b) => b.addEventListener('click', () => {
    const ta = $('#caption'); ta.value = b.dataset.useSuggested; ta.dispatchEvent(new Event('input')); ta.focus();
  }));
  const disclose = $('[data-disclose]');
  if (disclose) {
    const body = $('[data-disclose-body]');
    const branded = $('[data-branded]');
    const bc = $('[data-bc-consent]');
    const sync = () => { body.hidden = !disclose.checked; bc.hidden = !(disclose.checked && branded.checked); };
    disclose.addEventListener('change', sync); branded.addEventListener('change', sync); sync();
  }
  $$('[data-publish-form]').forEach((f) => f.addEventListener('submit', (e) => {
    const b = $('[data-publish-btn]', f); b.disabled = true; b.lastChild.textContent = 'جارٍ الإرسال إلى تيك توك...';
    if (B.demo) { e.preventDefault(); setTimeout(() => (location.href = 'video-publishing.html'), 700); }
  }));

  /* ---------- publish tracker polling ---------- */
  const tracker = $('[data-tracker]');
  if (tracker && tracker.dataset.done !== '1' && !B.demo) {
    let last = tracker.dataset.status;
    const poll = async () => {
      try {
        const res = await fetch(tracker.dataset.tracker, { headers: { Accept: 'application/json' } });
        const s = await res.json();
        if (s.status !== last) { location.reload(); return; }
        if (!s.done) setTimeout(poll, 4000);
      } catch { setTimeout(poll, 8000); }
    };
    poll();
  }

  /* ---------- demo mode for the static preview (no server) ---------- */
  if (B.demo) {
    // Preview only (no server): keep the name typed at sign-up so the boarding pass and the app show it.
    const store = (() => { try { return sessionStorage; } catch { return null; } })();
    document.addEventListener('submit', (e) => {
      const f = e.target;
      const a = f.getAttribute('action') || '';
      const demoRoutes = { 'phone.send': 'login-otp.html', 'phone.verify': 'profile.html', 'phone.change': 'login.html' };
      const hit = Object.keys(demoRoutes).find((k) => a.includes(k));
      if (hit) {
        e.preventDefault();
        if (hit === 'phone.send') {
          const n = (f.elements.namedItem('phone')?.value || '').replace(/\D/g, '').replace(/^0+/, '');
          const cc = f.elements.namedItem('country')?.value || '';
          if (n) store?.setItem('bf_phone', `+${cc}${n}`);
        }
        location.href = demoRoutes[hit];
        return;
      }
      if (/login|register|auth\.profile/.test(a)) {
        e.preventDefault();
        const name = f.elements.namedItem('name')?.value?.trim();
        const email = f.elements.namedItem('email')?.value?.trim() || '';
        store?.setItem('bf_name', name || store?.getItem('bf_name') || email.split('@')[0] || '');
        store?.setItem('bf_email', email);
        store?.setItem('bf_kind', /register|auth\.profile/.test(a) ? 'new' : 'back');
        location.href = 'welcome.html';
      } else if ((f.method || '').toLowerCase() === 'post' && !f.matches('[data-refine-form],[data-studio-form],[data-upload-form]')) {
        e.preventDefault();
        toast('هذه معاينة للتصميم فقط، لا تُحفظ فيها بيانات.');
      }
    }, true);
    const name = store?.getItem('bf_name') || '';
    const email = store?.getItem('bf_email') || '';
    $$('[data-user-name]').forEach((el) => (el.textContent = name || el.dataset.userName || 'ضيف'));
    $$('[data-user-initial]').forEach((el) => (el.textContent = (name || 'ض').trim().charAt(0)));
    $$('[data-user-email]').forEach((el) => (el.textContent = email));
    $$('[data-fill="name"]').forEach((el) => (el.value = name));
    const ph = store?.getItem('bf_phone');
    if (ph) $$('[data-masked-phone]').forEach((el) => (el.textContent = ph.slice(0, 4) + '•'.repeat(Math.max(0, ph.length - 7)) + ph.slice(-3)));
    $$('[data-fill="email"]').forEach((el) => (el.value = email));
    if (store?.getItem('bf_kind') === 'back') {
      $$('[data-kind-new]').forEach((el) => (el.hidden = true));
      $$('[data-kind-back]').forEach((el) => (el.hidden = false));
    }
  }

})();

/* ---------- landing demo: upload → review → caption → publish, looping ---------- */
(() => {
  const demo = document.querySelector('[data-demo]');
  if (!demo) return;
  const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const q = (s) => demo.querySelector(s);
  const qa = (s) => [...demo.querySelectorAll(s)];
  const pct = q('[data-demo-pct]'), bar = q('.demo__progress'), score = q('[data-demo-score]');
  const typed = q('[data-demo-type]'), tags = q('.demo__tags');
  const full = typed?.dataset.text || '';
  let timers = [];
  const at = (ms, fn) => timers.push(setTimeout(fn, ms));
  const reset = () => {
    timers.forEach(clearTimeout); timers = [];
    qa('.is-in').forEach((el) => el.classList.remove('is-in'));
    if (typed) typed.textContent = '';
    if (score) score.textContent = '0';
    if (pct) pct.textContent = '0';
    bar?.style.setProperty('--pct', '0%');
  };
  const showFinal = () => {
    demo.dataset.stage = '4';
    qa('.demo__checks li, .demo__pub li').forEach((el) => el.classList.add('is-in'));
    tags?.classList.add('is-in');
    if (typed) typed.textContent = full;
    if (score) score.textContent = '87';
  };
  if (reduced) { showFinal(); return; }

  function run() {
    reset();
    demo.dataset.stage = '1';
    for (let i = 0; i <= 20; i++) at(120 + i * 90, () => { const v = i * 5; if (pct) pct.textContent = v; bar?.style.setProperty('--pct', v + '%'); });
    at(2300, () => { demo.dataset.stage = '2'; });
    qa('.demo__checks li').forEach((li, i) => at(2700 + i * 650, () => li.classList.add('is-in')));
    at(5600, () => { demo.dataset.stage = '3'; });
    for (let v = 0; v <= 87; v += 3) at(5700 + v * 12, () => { if (score) score.textContent = v; });
    at(5700 + 87 * 12 + 20, () => { if (score) score.textContent = '87'; });
    [...full].forEach((ch, i) => at(5900 + i * 38, () => { typed.textContent = full.slice(0, i + 1); }));
    at(5900 + full.length * 38 + 150, () => tags?.classList.add('is-in'));
    const pubStart = 5900 + full.length * 38 + 1300;
    at(pubStart, () => { demo.dataset.stage = '4'; });
    qa('.demo__pub li').forEach((li, i) => at(pubStart + 450 + i * 550, () => li.classList.add('is-in')));
    at(pubStart + 4200, run);
  }
  // only animate while visible
  let started = false;
  new IntersectionObserver((entries) => {
    entries.forEach((e) => {
      if (e.isIntersecting && !started) { started = true; run(); }
      if (!e.isIntersecting && started) { started = false; reset(); timers.forEach(clearTimeout); }
    });
  }, { threshold: .25 }).observe(demo);
})();

/* ---------- Designer: brand templates on canvas, motion graphics, Sora videos ---------- */
(() => {
  const root = document.querySelector('[data-designer]');
  if (!root) return;
  const $ = (s, el = root) => el.querySelector(s);
  const $$ = (s, el = root) => [...el.querySelectorAll(s)];
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const boot = JSON.parse(document.getElementById('designer-data').textContent);
  const NAVY = '#1E2240', CREAM = '#F6F1E7';
  const HEAD = '"Baloo Bhaijaan 2", "IBM Plex Sans Arabic", sans-serif';
  const BODY = '"IBM Plex Sans Arabic", sans-serif';
  const canvas = $('[data-d-canvas]'), ctx = canvas.getContext('2d'), video = $('[data-d-video]');
  let tab = 'image', current = null, anim = null, poll = null;

  const toast = (m) => { const t = document.querySelector('[data-toast]'); if (!t) return alert(m); t.querySelector('[data-toast-text]').textContent = m; t.classList.remove('is-hidden'); setTimeout(() => t.classList.add('is-hidden'), 3400); };
  async function send(url, method, body) {
    if (window.Brainify?.demo) throw new Error('هذه معاينة فقط.');
    const res = await fetch(url, { method, headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: body ? JSON.stringify(body) : undefined });
    if (res.status === 401 || res.status === 419) { location.reload(); throw new Error('انتهت الجلسة.'); }
    const data = await res.json().catch(() => ({}));
    if (!res.ok || data.ok === false) {
      if (data.upgrade) setTimeout(() => { location.href = data.upgrade; }, 2600);
      throw new Error((data.errors && Object.values(data.errors)[0]?.[0]) || data.message || 'صار خطأ، جربي مرة ثانية.');
    }
    return data;
  }

  /* ----- colour helpers ----- */
  const hex = (h) => { h = (h || '#26294A').replace('#', ''); if (h.length === 3) h = [...h].map((c) => c + c).join(''); return [0, 2, 4].map((i) => parseInt(h.slice(i, i + 2), 16)); };
  const lum = (h) => { const [r, g, b] = hex(h).map((v) => { v /= 255; return v <= .03928 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4; }); return .2126 * r + .7152 * g + .0722 * b; };
  const inkOn = (bg) => (lum(bg) > .35 ? NAVY : CREAM);
  const mix = (a, b, t) => { const x = hex(a), y = hex(b); return `rgb(${x.map((v, i) => Math.round(v + (y[i] - v) * t)).join(',')})`; };

  /* ----- text helpers (RTL wrapping) ----- */
  function wrap(text, maxW, font) {
    ctx.font = font; const words = String(text || '').split(/\s+/).filter(Boolean); const lines = []; let line = '';
    for (const w of words) { const t = line ? line + ' ' + w : w; if (ctx.measureText(t).width > maxW && line) { lines.push(line); line = w; } else line = t; }
    if (line) lines.push(line); return lines;
  }
  function fitText(text, maxW, maxLines, size, weight, family, min = 40) {
    let s = size, lines;
    do { lines = wrap(text, maxW, `${weight} ${s}px ${family}`); if (lines.length <= maxLines) break; s -= 6; } while (s > min);
    return { lines, size: s, font: `${weight} ${s}px ${family}` };
  }
  function drawLines(lines, x, y, lh, font, color, align = 'right') {
    ctx.font = font; ctx.fillStyle = color; ctx.textAlign = align; ctx.direction = 'rtl'; ctx.textBaseline = 'alphabetic';
    lines.forEach((l, i) => ctx.fillText(l, x, y + i * lh)); return y + lines.length * lh;
  }
  function pill(text, x, y, bg, fg, size = 40, align = 'right') {
    ctx.font = `700 ${size}px ${HEAD}`; const w = ctx.measureText(text).width + size * 1.4, h = size * 1.7;
    const left = align === 'right' ? x - w : align === 'center' ? x - w / 2 : x;
    ctx.fillStyle = bg; ctx.beginPath(); ctx.roundRect(left, y, w, h, h / 2); ctx.fill();
    ctx.fillStyle = fg; ctx.textAlign = 'center'; ctx.direction = 'rtl'; ctx.fillText(text, left + w / 2, y + h * .66);
  }
  function cover(img, x, y, w, h) {
    const r = Math.max(w / img.width, h / img.height), iw = img.width * r, ih = img.height * r;
    ctx.save(); ctx.beginPath(); ctx.rect(x, y, w, h); ctx.clip(); ctx.drawImage(img, x + (w - iw) / 2, y + (h - ih) / 2, iw, ih); ctx.restore();
  }
  const loadImg = (src) => new Promise((ok) => { if (!src) return ok(null); const i = new Image(); i.onload = () => ok(i); i.onerror = () => ok(null); i.src = src; });
  const fontsReady = () => Promise.all([document.fonts.load(`800 60px "Baloo Bhaijaan 2"`), document.fonts.load(`500 30px "IBM Plex Sans Arabic"`), document.fonts.load(`40px "Pinyon Script"`)]).catch(() => {});

  /* ----- post templates ----- */
  async function renderDesign(d) {
    await fontsReady();
    const W = 1080, H = d.format === 'story' ? 1920 : 1080; canvas.width = W; canvas.height = H;
    const color = d.brand.color || '#26294A', img = await loadImg(d.image), pad = 72;
    ctx.clearRect(0, 0, W, H); ctx.direction = 'rtl';
    const bgFill = () => { const g = ctx.createLinearGradient(0, 0, W, H); g.addColorStop(0, mix(color, '#FFFFFF', .25)); g.addColorStop(1, mix(color, NAVY, .55)); ctx.fillStyle = g; ctx.fillRect(0, 0, W, H); };

    if (d.template === 'split') {
      const top = Math.round(H * .58);
      if (img) cover(img, 0, 0, W, top); else { bgFill(); }
      ctx.fillStyle = color; ctx.fillRect(0, top, W, H - top);
      ctx.fillStyle = NAVY; ctx.fillRect(0, top, W, 10);
      const ink = inkOn(color);
      const h1 = fitText(d.headline, W - pad * 2, 2, d.format === 'story' ? 100 : 74, 800, HEAD, 44);
      let y = drawLines(h1.lines, W - pad, top + pad * .8 + h1.size, h1.size * 1.12, h1.font, ink);
      if (d.subline) { const s = wrap(d.subline, W - pad * 2, `500 34px ${BODY}`).slice(0, 2); y = drawLines(s, W - pad, y + 6, 46, `500 34px ${BODY}`, ink); }
      if (d.cta) pill(d.cta, W - pad, y + 4, ink, color, 34);
      ctx.font = `700 32px ${HEAD}`; ctx.textAlign = 'right'; ctx.fillStyle = '#fff'; ctx.shadowColor = 'rgba(0,0,0,.5)'; ctx.shadowBlur = 10; ctx.fillText(d.brand.name, W - pad, pad + 20); ctx.shadowBlur = 0;
    } else if (d.template === 'badge') {
      if (img) cover(img, 0, 0, W, H); else bgFill();
      const r = W * .34, cx = W * .62, cy = H - r - pad * 1.2;
      ctx.fillStyle = 'rgba(0,0,0,.18)'; ctx.beginPath(); ctx.arc(cx + 10, cy + 14, r, 0, Math.PI * 2); ctx.fill();
      ctx.fillStyle = color; ctx.beginPath(); ctx.arc(cx, cy, r, 0, Math.PI * 2); ctx.fill();
      ctx.strokeStyle = inkOn(color); ctx.lineWidth = 4; ctx.setLineDash([2, 12]); ctx.beginPath(); ctx.arc(cx, cy, r - 22, 0, Math.PI * 2); ctx.stroke(); ctx.setLineDash([]);
      const ink = inkOn(color), h1 = fitText(d.headline, r * 1.5, 3, 76, 800, HEAD, 36);
      const total = h1.lines.length * h1.size * 1.1; let y = cy - total / 2 + h1.size * .85;
      y = drawLines(h1.lines, cx, y, h1.size * 1.1, h1.font, ink, 'center');
      if (d.cta) { ctx.font = `600 32px ${BODY}`; ctx.fillStyle = ink; ctx.textAlign = 'center'; ctx.fillText(d.cta, cx, y + 16); }
      ctx.font = `700 34px ${HEAD}`; ctx.textAlign = 'right'; ctx.fillStyle = '#fff'; ctx.shadowColor = 'rgba(0,0,0,.45)'; ctx.shadowBlur = 12; ctx.fillText(d.brand.name, W - pad, pad + 20); ctx.shadowBlur = 0;
    } else { // frame
      if (img) cover(img, 0, 0, W, H); else bgFill();
      const g = ctx.createLinearGradient(0, H * .35, 0, H); g.addColorStop(0, 'rgba(10,12,28,0)'); g.addColorStop(1, 'rgba(10,12,28,.86)'); ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
      ctx.strokeStyle = color; ctx.lineWidth = 10; ctx.strokeRect(34, 34, W - 68, H - 68);
      const h1 = fitText(d.headline, W - pad * 2.2, 3, d.format === 'story' ? 112 : 92, 800, HEAD);
      const sub = d.subline ? wrap(d.subline, W - pad * 2.2, `500 38px ${BODY}`).slice(0, 2) : [];
      let y = H - pad * 1.7 - (d.cta ? 130 : 0) - sub.length * 52 - (h1.lines.length - 1) * h1.size * 1.1;
      y = drawLines(h1.lines, W - pad * 1.1, y, h1.size * 1.1, h1.font, '#FFFFFF');
      if (sub.length) y = drawLines(sub, W - pad * 1.1, y + 6, 52, `500 38px ${BODY}`, 'rgba(255,255,255,.88)');
      if (d.cta) pill(d.cta, W - pad * 1.1, y + 18, color, inkOn(color), 38);
      ctx.font = `700 32px ${HEAD}`; ctx.textAlign = 'right'; ctx.fillStyle = '#fff'; ctx.shadowColor = 'rgba(0,0,0,.5)'; ctx.shadowBlur = 10; ctx.fillText(d.brand.name, W - pad * 1.1, pad + 40); ctx.shadowBlur = 0;
    }
  }

  /* ----- motion graphics ----- */
  const ease = (t) => 1 - (1 - Math.min(1, Math.max(0, t))) ** 3;
  function motionTimeline(d) {
    const scenes = (d.script?.scenes || []).slice(0, 5), per = 2.6, end = 3.2;
    return { scenes, per, end, total: scenes.length * per + end };
  }
  function drawMotionFrame(d, t) {
    const W = 1080, H = 1920, color = d.brand.color || '#26294A', tl = motionTimeline(d);
    // background: drifting gradient + rings
    const g = ctx.createLinearGradient(0, 0, W * (1 + .2 * Math.sin(t * .6)), H);
    g.addColorStop(0, mix(color, NAVY, .82)); g.addColorStop(1, mix(color, NAVY, .35)); ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
    for (let i = 0; i < 6; i++) {
      const a = t * (.25 + i * .07) + i * 1.3, x = W / 2 + Math.cos(a) * (200 + i * 70), y = H / 2 + Math.sin(a * 1.2) * (380 + i * 60);
      ctx.strokeStyle = mix(color, '#FFFFFF', .3); ctx.globalAlpha = .18; ctx.lineWidth = 3 + i; ctx.beginPath(); ctx.arc(x, y, 60 + i * 34, 0, Math.PI * 2); ctx.stroke();
    }
    ctx.globalAlpha = 1;
    // progress bar
    ctx.fillStyle = 'rgba(255,255,255,.18)'; ctx.fillRect(80, 120, W - 160, 8); ctx.fillStyle = color; ctx.fillRect(W - 80 - (W - 160) * Math.min(1, t / tl.total), 120, (W - 160) * Math.min(1, t / tl.total), 8);
    ctx.font = `700 40px ${HEAD}`; ctx.fillStyle = 'rgba(255,255,255,.85)'; ctx.textAlign = 'right'; ctx.direction = 'rtl'; ctx.fillText(d.brand.name, W - 80, 210);

    const i = Math.floor(t / tl.per);
    if (i < tl.scenes.length) {
      const s = tl.scenes[i], lt = t - i * tl.per, out = lt > tl.per - .35 ? ease((lt - (tl.per - .35)) / .35) : 0;
      const h1 = fitText(s.text, W - 200, 4, 110, 800, HEAD, 60); const lh = h1.size * 1.15;
      const total = h1.lines.length * lh; let y = H / 2 - total / 2 + h1.size * .8;
      h1.lines.forEach((line, k) => {
        const p = ease((lt - k * .14) / .5); ctx.globalAlpha = p * (1 - out);
        ctx.font = h1.font; ctx.fillStyle = '#FFFFFF'; ctx.textAlign = 'center'; ctx.fillText(line, W / 2, y + k * lh + (1 - p) * 60 - out * 40);
      });
      // accent bar
      const pb = ease((lt - .25) / .5); ctx.globalAlpha = 1 - out; ctx.fillStyle = color; ctx.fillRect(W / 2 - 120 * pb, y + total - h1.size * .3, 240 * pb, 12);
      if (s.sub) { ctx.globalAlpha = ease((lt - .6) / .5) * (1 - out); ctx.font = `500 46px ${BODY}`; ctx.fillStyle = 'rgba(255,255,255,.85)'; ctx.fillText(s.sub, W / 2, y + total + 70); }
      ctx.globalAlpha = 1;
    } else {
      const lt = t - tl.scenes.length * tl.per, p = ease(lt / .6);
      ctx.globalAlpha = p; ctx.fillStyle = color; ctx.beginPath(); ctx.arc(W / 2, H / 2 - 120, 250 * (.6 + .4 * p), 0, Math.PI * 2); ctx.fill();
      const ink = inkOn(color), name = fitText(d.brand.name, 420, 2, 90, 800, HEAD, 44);
      drawLines(name.lines, W / 2, H / 2 - 120 - (name.lines.length - 1) * name.size * .55 + name.size * .35, name.size * 1.1, name.font, ink, 'center');
      if (d.script?.cta) { const q = ease((lt - .5) / .5); ctx.globalAlpha = q; pill(d.script.cta, W / 2, H / 2 + 230 + (1 - q) * 40, '#FFFFFF', NAVY, 54, 'center'); }
      ctx.globalAlpha = 1;
    }
  }
  async function playMotion(d, loop = true) {
    await fontsReady(); stopMotion(); canvas.width = 1080; canvas.height = 1920;
    const tl = motionTimeline(d), start = performance.now();
    return new Promise((done) => {
      const frame = (now) => {
        let t = Math.max(0, (now - start) / 1000);
        if (t >= tl.total) { if (!loop) { drawMotionFrame(d, tl.total - .01); anim = null; return done(); } t %= tl.total; }
        drawMotionFrame(d, t); anim = requestAnimationFrame(frame);
      };
      anim = requestAnimationFrame(frame);
    });
  }
  function stopMotion() { if (anim) cancelAnimationFrame(anim); anim = null; }
  async function exportMotion(d) {
    if (!canvas.captureStream || !window.MediaRecorder) return toast('متصفحك ما يدعم تصدير الفيديو. جربي Chrome أو Safari الحديث.');
    const type = ['video/mp4;codecs=avc1', 'video/mp4', 'video/webm;codecs=vp9', 'video/webm'].find((m) => MediaRecorder.isTypeSupported(m));
    const rec = new MediaRecorder(canvas.captureStream(30), { mimeType: type, videoBitsPerSecond: 6_000_000 }); const chunks = [];
    rec.ondataavailable = (e) => e.data.size && chunks.push(e.data);
    const btn = $('[data-d-export]'); btn.disabled = true; btn.querySelector('span').textContent = 'يسجّل الفيديو…';
    rec.start(); await playMotion(d, false); rec.stop();
    await new Promise((r) => { rec.onstop = r; });
    const ext = type.includes('mp4') ? 'mp4' : 'webm';
    download(new Blob(chunks, { type }), `brainify-motion.${ext}`);
    btn.disabled = false; btn.querySelector('span').textContent = 'تصدير الفيديو'; playMotion(d);
  }
  function download(blob, name) { const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = name; document.body.append(a); a.click(); setTimeout(() => { URL.revokeObjectURL(a.href); a.remove(); }, 1000); }

  /* ----- stage ----- */
  function showStage(d) {
    current = d; stopMotion(); clearInterval(poll);
    $('[data-d-empty]').hidden = true; $('[data-d-busy]').hidden = true; $('[data-d-actions]').hidden = false;
    canvas.hidden = d.kind === 'sora'; video.hidden = d.kind !== 'sora';
    $('[data-d-replay]').hidden = d.kind !== 'motion'; $('[data-d-export]').hidden = d.kind !== 'motion';
    $('[data-d-download]').hidden = d.kind === 'motion' || (d.kind === 'sora' && !d.video);
    $('[data-d-stage]').dataset.format = d.kind === 'image' ? d.format : 'story';
    if (d.kind === 'image') renderDesign(d);
    else if (d.kind === 'motion') playMotion(d);
    else soraStage(d);
  }
  function soraStage(d) {
    if (d.video) { video.src = d.video; video.hidden = false; $('[data-d-busy]').hidden = true; $('[data-d-download]').hidden = false; return; }
    if (d.status === 'failed') { video.hidden = true; busy(false); showError(d.error || 'تعذّر إنشاء الفيديو.'); return; }
    video.hidden = true; busy(true, `يولّد الفيديو… ${d.progress || 0}٪`);
    poll = setInterval(async () => {
      try { const r = await send(d.status_url, 'GET'); upsert(r.item); if (current?.id === r.item.id) { if (r.item.video || r.item.status === 'failed') { clearInterval(poll); showStage(r.item); } else $('[data-d-busy-text]').textContent = `يولّد الفيديو… ${r.item.progress || 0}٪`; } }
      catch (e) { /* keep polling */ }
    }, 6000);
  }
  function busy(on, text = 'يصمّم Brainify…') { $('[data-d-busy]').hidden = !on; $('[data-d-busy-text]').textContent = text; if (on) { $('[data-d-empty]').hidden = true; canvas.hidden = true; video.hidden = true; $('[data-d-actions]').hidden = true; } }
  function showError(m) { const e = $('[data-d-error]'); e.textContent = m; e.hidden = !m; }

  /* ----- gallery ----- */
  const items = boot.designs || [];
  function upsert(item) { const i = items.findIndex((x) => x.id === item.id); if (i >= 0) items[i] = item; else items.unshift(item); drawGallery(); }
  function drawGallery() {
    const ul = $('[data-d-gallery]'); ul.innerHTML = ''; $('[data-d-gallery-empty]').hidden = items.length > 0;
    items.forEach((d) => {
      const li = document.createElement('li'); li.className = 'dthumb';
      const label = { image: 'تصميم', motion: 'موشن', sora: 'فيديو AI' }[d.kind];
      li.innerHTML = `<button type="button" class="dthumb__open"><span class="dthumb__img" style="--c:${d.brand.color}">${d.image ? `<img src="${d.image}" alt="" loading="lazy">` : ''}</span><b></b><small>${label} · ${d.date || ''}</small></button><button type="button" class="icon-btn dthumb__del" aria-label="حذف"><svg class="i"><use href="#i-trash"/></svg></button>`;
      li.querySelector('b').textContent = d.headline || d.idea;
      li.querySelector('.dthumb__open').onclick = () => { showStage(d); root.querySelector('.designer__stage').scrollIntoView({ behavior: 'smooth', block: 'start' }); };
      li.querySelector('.dthumb__del').onclick = async () => { if (!confirm('حذف هذا التصميم؟')) return; try { await send(d.delete_url, 'DELETE'); items.splice(items.indexOf(d), 1); drawGallery(); if (current?.id === d.id) location.reload(); } catch (e) { toast(e.message); } };
      ul.append(li);
    });
  }
  drawGallery();

  /* ----- tabs + actions ----- */
  $$('[data-tab]').forEach((b) => b.onclick = () => {
    tab = b.dataset.tab; $$('[data-tab]').forEach((x) => x.setAttribute('aria-selected', x === b));
    $$('[data-pane]').forEach((p) => p.hidden = p.dataset.pane !== tab);
    $('[data-d-idea-label]').textContent = tab === 'image' ? 'فكرة التصميم' : 'فكرة الفيديو';
    showError('');
  });
  $$('[data-d-go]').forEach((btn) => btn.onclick = async () => {
    const idea = $('[data-d-idea]').value.trim(); if (idea.length < 2) return showError('اكتبي الفكرة أول.');
    const kind = btn.dataset.dGo, body = { brand_id: +$('[data-d-brand]').value, idea };
    if (kind === 'image') Object.assign(body, { format: $('input[name="d-format"]:checked').value, template: $('input[name="d-template"]:checked').value, with_image: $('[data-d-with-image]').checked });
    if (kind === 'sora') body.seconds = +$('[data-d-seconds]').value;
    showError(''); btn.disabled = true; stopMotion();
    busy(true, kind === 'image' ? ($('[data-d-with-image]').checked ? 'يكتب ويرسم… (حوالي دقيقة)' : 'يكتب التصميم…') : kind === 'motion' ? 'يكتب مشاهد الموشن…' : 'يجهّز الفيديو…');
    try { const r = await send(boot.urls[kind], 'POST', body); upsert(r.item); showStage(r.item); }
    catch (e) { busy(false); $('[data-d-empty]').hidden = false; showError(e.message); }
    finally { btn.disabled = false; }
  });
  $('[data-d-download]').onclick = () => {
    if (!current) return;
    if (current.kind === 'sora' && current.video) { const a = document.createElement('a'); a.href = current.video; a.download = 'brainify-video.mp4'; a.click(); return; }
    canvas.toBlob((b) => download(b, 'brainify-design.png'), 'image/png');
  };
  $('[data-d-replay]').onclick = () => current && playMotion(current);
  $('[data-d-export]').onclick = () => current && exportMotion(current);
  if (items[0]) showStage(items[0]);
})();

/* ---------- welcome: the typewriter types the greeting, then the name ---------- */
(() => {
  const tw = document.querySelector('.tw');
  if (!tw) return;
  const lines = [...tw.querySelectorAll('[data-type]')];
  const texts = lines.map((el) => el.textContent.trim());
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) { tw.classList.add('is-done'); return; }
  lines.forEach((el) => { el.textContent = ''; });
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  (async () => {
    await sleep(1100);
    for (let i = 0; i < lines.length; i++) {
      const el = lines[i]; el.classList.add('is-typing');
      for (const ch of [...texts[i]]) {
        el.textContent += ch;
        tw.classList.remove('is-striking'); void tw.offsetWidth; tw.classList.add('is-striking');
        await sleep(ch === ' ' ? 40 : 55 + Math.random() * 60);
      }
      el.classList.remove('is-typing'); await sleep(260);
    }
    tw.classList.add('is-done');
  })();
})();
