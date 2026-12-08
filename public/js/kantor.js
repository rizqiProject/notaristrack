(() => {
  'use strict';
  const toggle = document.querySelector('[data-nx-sidebar]');
  const sidebar = document.getElementById('sidebar');
  const scrim = document.querySelector('[data-nx-scrim]');
  const shell = document.querySelector('.nx-shell');
  const mobile = window.matchMedia('(max-width: 1023px)');
  const setAccessibility = (open) => {
    if (!sidebar) return;
    sidebar.inert = mobile.matches && !open;
    if (mobile.matches) sidebar.setAttribute('aria-hidden', String(!open));
    else sidebar.removeAttribute('aria-hidden');
    if (shell) shell.inert = mobile.matches && open;
  };
  const setSidebar = (open) => {
    if (!sidebar || !toggle) return;
    document.body.classList.toggle('nx-sidebar-open', open);
    toggle.setAttribute('aria-expanded', String(open));
    toggle.setAttribute('aria-label', open ? 'Tutup menu portal' : 'Buka menu portal');
    if (scrim) scrim.hidden = !open;
    setAccessibility(open);
    if (open) sidebar.querySelector('a,button')?.focus();
    else toggle.focus();
  };
  toggle?.addEventListener('click', () => setSidebar(!document.body.classList.contains('nx-sidebar-open')));
  scrim?.addEventListener('click', () => setSidebar(false));
  setAccessibility(false);
  mobile.addEventListener('change', () => {
    if (document.body.classList.contains('nx-sidebar-open')) setSidebar(false);
    else setAccessibility(false);
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      if (document.body.classList.contains('nx-sidebar-open')) setSidebar(false);
      document.querySelectorAll('.nx-mobile-menu[open],.sx-mobile-menu[open]').forEach(menu => {
        menu.removeAttribute('open');
        menu.querySelector('summary')?.focus();
      });
    }
    if (event.key === 'Tab' && document.body.classList.contains('nx-sidebar-open') && sidebar) {
      const controls = [...sidebar.querySelectorAll('a,button,input,select,textarea')].filter(el => !el.disabled && el.offsetParent !== null);
      const first = controls[0], last = controls.at(-1);
      if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
      else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
    }
  });
  document.addEventListener('click', event => {
    document.querySelectorAll('.nx-mobile-menu[open],.sx-mobile-menu[open]').forEach(menu => { if (!menu.contains(event.target)) menu.removeAttribute('open'); });
  });
  document.querySelectorAll('[data-nx-password],[data-lihat]').forEach(button => {
    button.addEventListener('click', () => {
      const field = document.getElementById(button.dataset.nxPassword || button.dataset.lihat);
      if (!field) return;
      const visible = field.type === 'password';
      field.type = visible ? 'text' : 'password';
      button.textContent = visible ? 'Sembunyikan' : 'Tampilkan';
      button.setAttribute('aria-pressed', String(visible));
    });
  });
  document.querySelectorAll('[data-nx-print]').forEach(button => button.addEventListener('click', () => window.print()));
  document.querySelectorAll('[data-confirm]').forEach(element => {
    element.addEventListener(element.tagName === 'FORM' ? 'submit' : 'click', event => {
      if (!window.confirm(element.dataset.confirm)) event.preventDefault();
    });
  });
  document.querySelectorAll('form[data-nx-save]').forEach(form => {
    let dirty = false;
    form.addEventListener('input', () => { dirty = true; });
    form.addEventListener('submit', () => { dirty = false; });
    window.addEventListener('beforeunload', event => { if (dirty) { event.preventDefault(); event.returnValue = ''; } });
  });
})();


// Pencarian panduan memakai formulir GET agar mencakup seluruh katalog dan
// padanan istilah di server, termasuk panduan di luar pratinjau tiap kelompok.

// Tabs are an enhancement: without JavaScript every section and form stays available.
(() => {
  document.querySelectorAll('[data-ux-tabs]').forEach((root, groupIndex) => {
    const list = root.querySelector('[data-ux-tablist]');
    if (!list) return;
    const tabs = [...list.querySelectorAll('a[href^="#"]')];
    const panels = tabs.map(tab => document.getElementById(tab.hash.slice(1)));
    if (!tabs.length || panels.some(panel => !panel || !root.contains(panel))) return;
    list.setAttribute('role', 'tablist');
    root.dataset.uxEnhanced = 'true';
    tabs.forEach((tab, index) => {
      tab.id = tab.id || `ux-tab-${groupIndex}-${index}`;
      tab.setAttribute('role', 'tab');
      tab.setAttribute('aria-controls', panels[index].id);
      panels[index].setAttribute('role', 'tabpanel');
      panels[index].setAttribute('aria-labelledby', tab.id);
      panels[index].tabIndex = 0;
    });
    const activate = (index, focus = false, updateHash = false) => {
      tabs.forEach((tab, i) => {
        const selected = i === index;
        tab.setAttribute('aria-selected', String(selected));
        tab.tabIndex = selected ? 0 : -1;
        panels[i].hidden = !selected;
      });
      if (focus) { tabs[index].focus({ preventScroll: true }); tabs[index].scrollIntoView({block:'nearest',inline:'nearest'}); }
      if (updateHash) history.replaceState(null, '', tabs[index].hash);
    };
    const indexFor = target => panels.findIndex(panel => panel === target || panel.contains(target));
    const reveal = target => {
      if (!target) return false;
      const index = indexFor(target);
      if (index < 0) return false;
      activate(index);
      // Expand nested details before focusing a validation error or following a deep link.
      let parent = target.closest('details');
      while (parent && root.contains(parent)) { parent.open = true; parent = parent.parentElement?.closest('details'); }
      if (target.tagName === 'DETAILS') target.open = true;
      return true;
    };
    const hashTarget = () => {
      try { return document.getElementById(decodeURIComponent(location.hash.slice(1))); }
      catch (_) { return null; }
    };
    const invalid = root.querySelector('[aria-invalid="true"]');
    if (!reveal(invalid) && !reveal(hashTarget())) {
      const preferred = panels.findIndex(panel => panel.id === root.dataset.uxDefault);
      activate(preferred >= 0 ? preferred : 0);
    }
    const forms = root.tagName === 'FORM' ? [root] : [...root.querySelectorAll('form')];
    forms.forEach(form => {
      let field = form.querySelector('input[name="_ux_panel"]');
      if (!field) { field = document.createElement('input'); field.type = 'hidden'; field.name = '_ux_panel'; form.append(field); }
      form.addEventListener('submit', () => {
        const panel = form.closest('[data-ux-panel]');
        field.value = panel?.id || panels.find(item => !item.hidden)?.id || '';
      });
    });
    tabs.forEach((tab, index) => {
      tab.addEventListener('click', event => { event.preventDefault(); activate(index, true, true); });
      tab.addEventListener('keydown', event => {
        let next;
        if (event.key === 'ArrowRight') next = (index + 1) % tabs.length;
        if (event.key === 'ArrowLeft') next = (index + tabs.length - 1) % tabs.length;
        if (event.key === 'Home') next = 0;
        if (event.key === 'End') next = tabs.length - 1;
        if (next !== undefined) { event.preventDefault(); activate(next, true, true); }
      });
    });
    window.addEventListener('hashchange', () => reveal(hashTarget()));
    let invalidTarget = null;
    root.addEventListener('invalid', event => {
      // A browser validates all fields in one submission. Keep the first invalid
      // field visible instead of successively opening every invalid section.
      if (invalidTarget) { event.preventDefault(); return; }
      invalidTarget = event.target;
      reveal(invalidTarget);
      setTimeout(() => { invalidTarget?.focus(); invalidTarget = null; }, 0);
    }, true);
  });
  // An in-page action may point into a panel (for example a missing document).
  document.addEventListener('click', event => {
    const link = event.target.closest('a[href^="#"]');
    if (!link || link.getAttribute('role') === 'tab') return;
    let target;
    try { target = document.getElementById(decodeURIComponent(link.hash.slice(1))); } catch (_) { return; }
    if (!target) return;
    const panel = target.closest('[data-ux-panel]');
    if (panel?.hidden) {
      const tab = document.querySelector(`[role="tab"][aria-controls="${panel.id}"]`);
      tab?.click();
    }
    let detail = target.closest('details');
    while (detail) { detail.open = true; detail = detail.parentElement?.closest('details'); }
  });
})();

// Tabel data di ponsel ditampilkan bertumpuk; setiap sel butuh nama kolomnya.
// Isi data-label dari judul kolom bila belum ada, supaya markup tabel tetap ringkas.
(() => {
  document.querySelectorAll('table.data-table').forEach(table => {
    // Judul yang hanya untuk pembaca layar (.sr-only) tidak dijadikan label.
    const judul = [...table.querySelectorAll('thead th')].map(th => th.querySelector('.sr-only') ? '' : th.textContent.trim());
    if (!judul.length) return;
    table.querySelectorAll('tbody tr').forEach(tr => {
      [...tr.children].forEach((td, i) => {
        if (td.tagName === 'TD' && !td.hasAttribute('data-label') && !td.hasAttribute('colspan') && judul[i]) {
          td.setAttribute('data-label', judul[i]);
        }
      });
    });
  });
})();

// Gerak halaman publik: muncul saat digulir, menu layanan, kepala kaca, kontak cepat.
// Semuanya tambahan: tanpa JavaScript isi tetap tampil dan tautan tetap berfungsi.
(() => {
  window.nxGerak = true;
  const tenang = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const header = document.querySelector('.site-header');

  // 1. Muncul saat digulir, berurutan di antara saudara sejenis
  const items = [...document.querySelectorAll('[data-reveal]')];
  items.forEach(el => {
    const saudara = [...el.parentElement.children].filter(c => c.hasAttribute('data-reveal'));
    if (saudara.length > 1) el.style.setProperty('--i', String(Math.min(saudara.indexOf(el), 6)));
  });
  // Setelah muncul, penanda dicabut agar transisi hover kartu tidak ikut tertunda.
  const lepas = el => { el.removeAttribute('data-reveal'); el.classList.remove('is-in'); el.style.removeProperty('--i'); };
  if (tenang || !('IntersectionObserver' in window)) items.forEach(lepas);
  else {
    const io = new IntersectionObserver(entries => entries.forEach(entry => {
      if (!entry.isIntersecting) return;
      entry.target.classList.add('is-in');
      io.unobserve(entry.target);
      setTimeout(() => lepas(entry.target), 1100);
    }), { rootMargin: '0px 0px -5% 0px', threshold: .04 });
    items.forEach(el => io.observe(el));
  }

  // 2. Bayangan kepala dan kontak cepat mengikuti posisi gulir
  const quickbar = document.querySelector('[data-quickbar]');
  const menuPonsel = document.querySelector('.sx-mobile-menu');
  let sedangMengetik = false, antre = false;
  const perbarui = () => {
    antre = false;
    const y = window.scrollY;
    header?.classList.toggle('is-scrolled', y > 8);
    if (!quickbar) return;
    const pendek = document.documentElement.scrollHeight <= window.innerHeight + 240;
    const tampil = (y > 240 || pendek) && !menuPonsel?.open && !sedangMengetik;
    quickbar.classList.toggle('is-shown', tampil);
    if (getComputedStyle(quickbar).display !== 'none') quickbar.inert = !tampil;
  };
  window.addEventListener('scroll', () => { if (!antre) { antre = true; requestAnimationFrame(perbarui); } }, { passive: true });
  window.addEventListener('resize', perbarui);
  menuPonsel?.addEventListener('toggle', perbarui);
  // Papan ketik ponsel: sembunyikan kontak cepat selama mengisi formulir
  document.addEventListener('focusin', e => { if (e.target.matches('input,textarea,select')) { sedangMengetik = true; perbarui(); } });
  document.addEventListener('focusout', e => { if (e.target.matches('input,textarea,select')) { sedangMengetik = false; perbarui(); } });
  perbarui();

  // 3. Menu jenis layanan
  const pemicu = document.querySelector('[data-mega]');
  const panel = document.querySelector('[data-mega-panel]');
  const scrim = document.querySelector('[data-mega-scrim]');
  const tombol = pemicu?.querySelector('.mega-toggle');
  if (pemicu && panel && tombol) {
    const bisaHover = window.matchMedia('(hover: hover) and (pointer: fine)');
    let jeda;
    const terbuka = () => panel.classList.contains('is-open');
    const atur = (buka, fokus = false) => {
      clearTimeout(jeda);
      panel.classList.toggle('is-open', buka);
      scrim?.classList.toggle('is-open', buka);
      header?.classList.toggle('is-mega', buka);
      panel.inert = !buka;
      tombol.setAttribute('aria-expanded', String(buka));
      tombol.setAttribute('aria-label', buka ? 'Tutup jenis layanan' : 'Tampilkan jenis layanan');
      if (buka && fokus) panel.querySelector('a')?.focus({ preventScroll: true });
    };
    const nanti = (buka, ms) => { clearTimeout(jeda); jeda = setTimeout(() => atur(buka), ms); };
    // detail === 0 berarti dipicu papan ketik: fokus dipindah ke tautan pertama
    tombol.addEventListener('click', e => { const buka = !terbuka(); atur(buka, buka && e.detail === 0); });
    [pemicu, panel].forEach(el => {
      el.addEventListener('pointerenter', e => { if (e.pointerType === 'mouse' && bisaHover.matches) nanti(true, terbuka() ? 0 : 120); });
      el.addEventListener('pointerleave', e => { if (e.pointerType === 'mouse' && bisaHover.matches) nanti(false, 220); });
    });
    scrim?.addEventListener('click', () => atur(false));
    panel.addEventListener('focusout', e => {
      if (e.relatedTarget && !panel.contains(e.relatedTarget) && !pemicu.contains(e.relatedTarget)) atur(false);
    });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && terbuka()) { atur(false); tombol.focus(); } });
    window.matchMedia('(max-width: 920px)').addEventListener('change', () => atur(false));
  }

  // 4. Cahaya lembut pada kartu layanan yang mengikuti kursor
  if (!tenang) document.querySelectorAll('[data-spotlight]').forEach(grid => {
    grid.addEventListener('pointermove', e => {
      const kartu = e.target.closest('.svc-tile');
      if (!kartu) return;
      const r = kartu.getBoundingClientRect();
      kartu.style.setProperty('--mx', `${e.clientX - r.left}px`);
      kartu.style.setProperty('--my', `${e.clientY - r.top}px`);
    });
  });
})();

// Ilustrasi bergerak alur pengurusan: adegan diputar bergantian satu kali saat
// bagian itu terlihat, lalu berhenti pada gambar akhir. Karena tidak berulang,
// tidak diperlukan tombol jeda. Di ponsel tiap adegan diputar saat masuk layar.
(() => {
  const flow = document.querySelector('[data-mg-flow]');
  if (!flow) return;
  const steps = [...flow.children];
  const stages = steps.map(li => li.querySelector('[data-mg-stage]'));
  if (stages.some(s => !s)) return;
  const toggle = document.querySelector('[data-mg-toggle]');
  const label = toggle?.querySelector('[data-mg-label]');
  const LANGKAH = 3600, TAHAN = 3000;
  flow.style.setProperty('--mg-step', `${LANGKAH}ms`);

  const semuaSelesai = () => {
    stages.forEach(s => s.classList.add('is-play'));
    steps.forEach(li => { li.classList.remove('is-active'); li.classList.add('is-done'); });
  };
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
    semuaSelesai();
    return;
  }

  // Ponsel: satu kolom, putar per adegan ketika terlihat
  if (window.matchMedia('(max-width: 640px)').matches) {
    const io = new IntersectionObserver(entries => entries.forEach(entry => {
      if (!entry.isIntersecting) return;
      const i = steps.indexOf(entry.target);
      steps[i].classList.add('is-active');
      stages[i].classList.add('is-play');
      setTimeout(() => { steps[i].classList.remove('is-active'); steps[i].classList.add('is-done'); }, LANGKAH);
      io.unobserve(entry.target);
    }), { threshold: .5 });
    steps.forEach(li => io.observe(li));
    return;
  }

  let indeks = -1, jeda = null, terlihat = false, dijeda = false, selesai = false;
  const henti = () => { clearTimeout(jeda); jeda = null; };
  const kosongkan = () => {
    steps.forEach(li => li.classList.remove('is-active', 'is-done'));
    stages.forEach(s => s.classList.remove('is-play'));
    indeks = -1;
  };
  const lanjut = () => {
    if (indeks >= 0) { steps[indeks].classList.remove('is-active'); steps[indeks].classList.add('is-done'); }
    indeks++;
    if (indeks < steps.length) {
      steps[indeks].classList.add('is-active');
      stages[indeks].classList.add('is-play');
      jeda = setTimeout(lanjut, LANGKAH);
      return;
    }
    // Semua adegan selesai: berhenti pada gambar akhir
    selesai = true;
    jeda = null;
  };
  const jalan = () => { if (terlihat && !dijeda && !jeda && !selesai) jeda = setTimeout(lanjut, indeks < 0 ? 250 : 600); };

  new IntersectionObserver(([entry]) => {
    terlihat = entry.isIntersecting;
    if (terlihat) jalan(); else henti();
  }, { threshold: .35 }).observe(flow);

  // Tombol jeda hanya dipakai bila markup-nya masih ada di halaman
  if (toggle) {
    toggle.addEventListener('click', () => {
      dijeda = !dijeda;
      toggle.setAttribute('aria-pressed', String(dijeda));
      if (label) label.textContent = dijeda ? 'Putar animasi' : 'Jeda animasi';
      henti();
      flow.classList.remove('is-fading');
      if (dijeda) semuaSelesai();
      else { selesai = false; kosongkan(); jalan(); }
    });
  }
})();

// Tata rupa halaman publik: motif guilloche, angka menghitung naik, akordeon halus,
// peraga tahap berkas, dan bilah kemajuan gulir. Semuanya hiasan tambahan:
// tanpa JavaScript isi halaman tetap lengkap.
(() => {
  if (!document.body.classList.contains('sx-public')) return;
  const tenang = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const NS = 'http://www.w3.org/2000/svg';
  const buat = (nama, attr = {}) => {
    const el = document.createElementNS(NS, nama);
    Object.entries(attr).forEach(([k, v]) => el.setAttribute(k, v));
    return el;
  };
  const saatTerlihat = (el, fn, opsi = { threshold: .2 }) => {
    if (!('IntersectionObserver' in window)) { fn(); return; }
    const io = new IntersectionObserver(entries => {
      if (entries.some(e => e.isIntersecting)) { io.disconnect(); fn(); }
    }, opsi);
    io.observe(el);
  };

  // 1. Guilloche. Roset: beberapa cincin gelombang yang saling menjalin,
  //    r(t) = R + A sin(k t + fase). Pita: gelombang mendatar berlapis.
  const BAN = [[88, 6, 30, 5], [70, 9, 18, 6], [50, 10, 12, 6], [30, 9, 8, 5]];
  const roset = wadah => {
    const svg = buat('svg', { viewBox: '-100 -100 200 200', focusable: 'false' });
    const dalam = buat('g', { class: 'gl-balik' });
    let urut = 0;
    BAN.forEach(([R, A, k, n], iBan) => {
      const induk = iBan % 2 ? dalam : svg;
      const langkah = (Math.PI * 2) / (k * 14);
      for (let j = 0; j < n; j++) {
        const fase = (Math.PI * 2 * j) / n;
        let d = '';
        for (let t = 0; t <= Math.PI * 2 + langkah / 2; t += langkah) {
          const r = R + A * Math.sin(k * t + fase);
          d += (d ? 'L' : 'M') + (r * Math.cos(t)).toFixed(2) + ' ' + (r * Math.sin(t)).toFixed(2);
        }
        const jalur = buat('path', { d: d + 'Z', pathLength: '1', class: 'gl-jalur' });
        jalur.style.setProperty('--n', String(urut++));
        induk.append(jalur);
      }
    });
    [97.5, 79.5, 60.5, 39.5, 19].forEach(r => svg.append(buat('circle', { r })));
    svg.append(dalam);
    wadah.replaceChildren(svg);
  };
  const pita = wadah => {
    const w = Math.max(320, Math.ceil(wadah.clientWidth)), h = 26, pj = 56, n = 4;
    const svg = buat('svg', { viewBox: `0 0 ${w} ${h}`, preserveAspectRatio: 'none', focusable: 'false' });
    for (let j = 0; j < n; j++) {
      let d = '';
      for (let x = 0; x <= w + 4; x += 4) {
        const y = h / 2 + 9 * Math.sin((Math.PI * 2 * x) / pj + (Math.PI * 2 * j) / n);
        d += (d ? 'L' : 'M') + x + ' ' + y.toFixed(2);
      }
      svg.append(buat('path', { d }));
    }
    svg.append(buat('path', { d: `M0 1H${w}M0 ${h - 1}H${w}` }));
    wadah.replaceChildren(svg);
  };
  const wadahPita = [];
  document.querySelectorAll('[data-guilloche]').forEach(wadah => {
    if (wadah.dataset.guilloche === 'pita') { wadah.classList.add('gl', 'gl-pita'); pita(wadah); wadahPita.push(wadah); return; }
    wadah.classList.add('gl', 'gl-roset');
    roset(wadah);
    if (tenang) wadah.classList.add('is-drawn');
    else saatTerlihat(wadah, () => requestAnimationFrame(() => wadah.classList.add('is-drawn')), { threshold: .05 });
  });
  let jedaUkur;
  window.addEventListener('resize', () => { clearTimeout(jedaUkur); jedaUkur = setTimeout(() => wadahPita.forEach(pita), 200); });

  // 2. Angka menghitung naik saat pertama terlihat
  document.querySelectorAll('[data-count]').forEach(el => {
    const teks = el.textContent.trim();
    if (!/^\d+$/.test(teks) || tenang) return;
    const akhir = Number(teks), lama = 1300;
    el.textContent = '0';
    saatTerlihat(el, () => {
      const mulai = performance.now();
      const maju = kini => {
        const p = Math.min(1, (kini - mulai) / lama);
        el.textContent = String(Math.round(akhir * (1 - Math.pow(1 - p, 4))));
        if (p < 1) requestAnimationFrame(maju);
      };
      requestAnimationFrame(maju);
    }, { threshold: .6 });
  });

  // 3. Akordeon membuka dan menutup dengan tinggi yang bergerak halus
  if (!tenang && 'animate' in Element.prototype) document.querySelectorAll('.accordion details').forEach(d => {
    const ringkas = d.querySelector('summary');
    if (!ringkas) return;
    let anim = null;
    ringkas.addEventListener('click', e => {
      e.preventDefault();
      const membuka = !d.open || d.dataset.menutup === '1';
      anim?.cancel();
      const awal = d.offsetHeight;
      if (membuka) { d.open = true; delete d.dataset.menutup; }
      else d.dataset.menutup = '1';
      const garis = d.offsetHeight - d.clientHeight;
      const akhir = membuka ? d.scrollHeight + garis : ringkas.offsetHeight + garis;
      anim = d.animate({ height: [awal + 'px', akhir + 'px'] }, { duration: 380, easing: 'cubic-bezier(.16,1,.3,1)' });
      anim.onfinish = () => { if (!membuka) { d.open = false; delete d.dataset.menutup; } anim = null; };
    });
  });

  // 4. Ilustrasi tunggal: diputar sekali saat terlihat, diputar ulang saat disorot
  document.querySelectorAll('[data-mg-solo]').forEach(wadah => {
    const panggung = wadah.querySelector('[data-mg-stage]');
    if (!panggung) return;
    if (tenang) { panggung.classList.add('is-play'); return; }
    saatTerlihat(panggung, () => panggung.classList.add('is-play'), { threshold: .45 });
    wadah.addEventListener('pointerenter', e => {
      if (e.pointerType !== 'mouse' || !panggung.classList.contains('is-play')) return;
      panggung.classList.remove('is-play');
      void panggung.getBoundingClientRect();
      panggung.classList.add('is-play');
    });
  });

  // 6. Saran saat mengetik di kotak cari beranda. Hasil diambil dari halaman
  //    pencarian panduan yang sudah ada, jadi tanpa JavaScript formulir tetap berfungsi.
  const cari = document.querySelector('.home-search');
  const kotak = cari?.querySelector('input[type="search"]');
  if (cari && kotak && 'fetch' in window && 'DOMParser' in window) {
    const daftar = document.createElement('div');
    daftar.className = 'home-saran';
    daftar.hidden = true;
    daftar.setAttribute('aria-label', 'Saran panduan');
    cari.querySelector('.home-search-box').after(daftar);
    let jeda, batal;
    const tutup = () => { daftar.hidden = true; daftar.replaceChildren(); };
    const muat = async () => {
      const q = kotak.value.trim();
      if (q.length < 2) { tutup(); return; }
      batal?.abort();
      batal = new AbortController();
      try {
        const res = await fetch(cari.action + '?q=' + encodeURIComponent(q), { signal: batal.signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        if (!res.ok) return;
        const dok = new DOMParser().parseFromString(await res.text(), 'text/html');
        const hasil = [...dok.querySelectorAll('.record-main h2 a')].slice(0, 6);
        if (kotak.value.trim() !== q) return;
        daftar.replaceChildren(...hasil.map(a => {
          const link = document.createElement('a');
          link.href = a.href;
          link.textContent = a.textContent.trim();
          return link;
        }));
        if (!hasil.length) {
          const kosong = document.createElement('p');
          kosong.textContent = 'Belum ada panduan yang cocok. Tekan Cari untuk melihat semua hasil.';
          daftar.append(kosong);
        }
        daftar.hidden = false;
      } catch (_) { /* permintaan dibatalkan atau jaringan terputus: biarkan formulir biasa */ }
    };
    kotak.addEventListener('input', () => { clearTimeout(jeda); jeda = setTimeout(muat, 260); });
    kotak.addEventListener('keydown', e => { if (e.key === 'Escape') tutup(); });
    document.addEventListener('click', e => { if (!cari.contains(e.target)) tutup(); });
  }

  // 7. Peta kantor: bingkai peta baru dibuat setelah pengunjung menekan tombol
  document.querySelectorAll('[data-peta]').forEach(wadah => {
    wadah.querySelector('[data-peta-muat]')?.addEventListener('click', e => {
      const bingkai = document.createElement('iframe');
      bingkai.src = wadah.dataset.peta;
      bingkai.title = 'Peta lokasi kantor';
      bingkai.loading = 'lazy';
      bingkai.referrerPolicy = 'no-referrer-when-downgrade';
      bingkai.setAttribute('allowfullscreen', '');
      wadah.classList.add('is-terbuka');
      wadah.append(bingkai);
      e.currentTarget.remove();
    });
  });

  // 8. Kode QR lokasi kantor. Pustaka qrcode.js dimuat hanya di halaman Kantor,
  //    sesudah berkas ini, sehingga pembuatannya menunggu seluruh skrip selesai dimuat.
  document.addEventListener('DOMContentLoaded', () => {
    if (typeof window.qrcode !== 'function') return;
    document.querySelectorAll('[data-qr]').forEach(wadah => {
      const alamat = wadah.dataset.qr;
      if (!/^https?:\/\//.test(alamat)) return;
      try {
        const kode = window.qrcode(0, 'M');
        kode.addData(alamat);
        kode.make();
        wadah.querySelector('.peta-qr-gambar').innerHTML = kode.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
        wadah.hidden = false;
      } catch (_) { /* tautan terlalu panjang atau tidak sah: kode QR tidak ditampilkan */ }
    });
  });

  // 9. Daftar istilah: saring saat mengetik
  const cariIstilah = document.querySelector('[data-istilah-cari]');
  if (cariIstilah) {
    const butir = [...document.querySelectorAll('[data-istilah]')];
    const jumlah = document.querySelector('[data-istilah-jumlah]');
    const kosong = document.querySelector('[data-istilah-kosong]');
    cariIstilah.addEventListener('input', () => {
      const q = cariIstilah.value.trim().toLowerCase();
      let tampil = 0;
      butir.forEach(b => { const cocok = !q || b.dataset.istilah.includes(q); b.hidden = !cocok; if (cocok) tampil++; });
      if (jumlah) jumlah.textContent = String(tampil);
      if (kosong) kosong.hidden = tampil > 0;
    });
  }

  // 10. Judul besar dipecah per kata agar naik berurutan. Teks utuh tetap dibacakan
  //     pembaca layar lewat aria-label; tanpa JavaScript judul tampil biasa.
  if (!tenang) document.querySelectorAll('.home-hero h1, .page-head h1').forEach(judul => {
    const teks = judul.textContent.trim().replace(/\s+/g, ' ');
    if (!teks || judul.children.length) return;
    judul.setAttribute('aria-label', teks);
    judul.textContent = '';
    teks.split(' ').forEach((kata, i) => {
      const luar = document.createElement('span');
      luar.className = 'kata';
      luar.setAttribute('aria-hidden', 'true');
      const dalam = document.createElement('span');
      dalam.textContent = kata;
      dalam.style.setProperty('--k', String(i));
      luar.append(dalam);
      judul.append(luar, ' ');
    });
    judul.classList.add('is-pecah');
  });

  // 11. Kepala beranda: cahaya mengikuti kursor dan kartu kantor sedikit miring
  const hero = document.querySelector('.home-hero');
  const kartu = hero?.querySelector('[data-miring]');
  if (hero && !tenang && window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
    kartu?.addEventListener('animationend', e => { if (e.target === kartu) kartu.classList.add('is-siap'); });
    let antreGerak = false, titik = null;
    hero.addEventListener('pointermove', e => {
      titik = e;
      if (antreGerak) return;
      antreGerak = true;
      requestAnimationFrame(() => {
        antreGerak = false;
        const r = hero.getBoundingClientRect();
        const x = (titik.clientX - r.left) / r.width, y = (titik.clientY - r.top) / r.height;
        hero.style.setProperty('--gx', (x * 100).toFixed(1) + '%');
        hero.style.setProperty('--gy', (y * 100).toFixed(1) + '%');
        hero.classList.add('is-sorot');
        if (kartu) {
          kartu.style.setProperty('--ry', ((x - .5) * 7).toFixed(2) + 'deg');
          kartu.style.setProperty('--rx', ((.5 - y) * 5).toFixed(2) + 'deg');
        }
      });
    });
    hero.addEventListener('pointerleave', () => {
      hero.classList.remove('is-sorot');
      kartu?.style.setProperty('--ry', '0deg');
      kartu?.style.setProperty('--rx', '0deg');
    });
  }

  // 12. Roset bergeser lebih lambat daripada halaman saat digulir (paralaks ringan)
  const rosetGeser = !tenang ? document.querySelector('.hero-art, .page-head [data-guilloche="roset"]') : null;
  if (rosetGeser) {
    let antreGeser = false;
    window.addEventListener('scroll', () => {
      if (antreGeser || window.scrollY > 1200) return;
      antreGeser = true;
      requestAnimationFrame(() => { antreGeser = false; rosetGeser.style.setProperty('--geser', (window.scrollY * .14).toFixed(1) + 'px'); });
    }, { passive: true });
  }

  // 13. Nomor urut untuk kartu dalam daftar, dipakai jeda muncul berurutan
  document.querySelectorAll('.record-list[data-reveal], .istilah[data-reveal]').forEach(daftar => {
    [...daftar.children].forEach((butir, i) => butir.style.setProperty('--n', String(Math.min(i, 11))));
  });

  // 5. Bilah kemajuan gulir di tepi bawah kepala situs
  const kepala = document.querySelector('.site-header');
  if (kepala) {
    const bilah = document.createElement('span');
    bilah.className = 'gulir-maju';
    bilah.setAttribute('aria-hidden', 'true');
    kepala.append(bilah);
    let antre = false;
    const ukur = () => {
      antre = false;
      const maks = document.documentElement.scrollHeight - window.innerHeight;
      bilah.style.setProperty('--maju', maks > 0 ? Math.min(1, window.scrollY / maks).toFixed(4) : '0');
    };
    window.addEventListener('scroll', () => { if (!antre) { antre = true; requestAnimationFrame(ukur); } }, { passive: true });
    ukur();
  }
})();

// Ruang kerja: roset pada panel "meja kerja" dan angka ringkas yang menghitung naik.
// Hiasan saja; tanpa JavaScript isi dasbor tetap lengkap.
(() => {
  if (!document.body.classList.contains('nx-workspace')) return;
  const tenang = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const NS = 'http://www.w3.org/2000/svg';
  const buat = (nama, attr = {}) => {
    const el = document.createElementNS(NS, nama);
    Object.entries(attr).forEach(([k, v]) => el.setAttribute(k, v));
    return el;
  };
  document.querySelectorAll('[data-guilloche="roset"]').forEach(wadah => {
    const svg = buat('svg', { viewBox: '-100 -100 200 200', focusable: 'false' });
    const dalam = buat('g', { class: 'gl-balik' });
    let urut = 0;
    [[88, 6, 30, 5], [70, 9, 18, 6], [50, 10, 12, 6], [30, 9, 8, 5]].forEach(([R, A, k, n], iBan) => {
      const induk = iBan % 2 ? dalam : svg;
      const langkah = (Math.PI * 2) / (k * 14);
      for (let j = 0; j < n; j++) {
        const fase = (Math.PI * 2 * j) / n;
        let d = '';
        for (let t = 0; t <= Math.PI * 2 + langkah / 2; t += langkah) {
          const r = R + A * Math.sin(k * t + fase);
          d += (d ? 'L' : 'M') + (r * Math.cos(t)).toFixed(2) + ' ' + (r * Math.sin(t)).toFixed(2);
        }
        const jalur = buat('path', { d: d + 'Z', pathLength: '1', class: 'gl-jalur' });
        jalur.style.setProperty('--n', String(urut++));
        induk.append(jalur);
      }
    });
    [97.5, 79.5, 60.5, 39.5, 19].forEach(r => svg.append(buat('circle', { r })));
    svg.append(dalam);
    wadah.replaceChildren(svg);
    wadah.classList.add('gl', 'gl-roset');
    if (tenang) wadah.classList.add('is-drawn');
    else requestAnimationFrame(() => requestAnimationFrame(() => wadah.classList.add('is-drawn')));
  });
  // Menu samping: ciut/lebar (diingat peramban), penanda yang meluncur mengikuti kursor,
  // kelompok menu membuka halus, dan geser jari di ponsel.
  const menu = document.querySelector('.app-nav');
  const samping = document.getElementById('sidebar');
  if (menu && samping) {
    menu.querySelectorAll('.app-link').forEach(a => { a.dataset.label = a.textContent.trim(); });

    const tombolCiut = document.querySelector('[data-rk-ciut]');
    const kelompok = [...menu.querySelectorAll('details')];
    const terapkanCiut = ciut => {
      document.body.classList.toggle('rk-ciut', ciut);
      tombolCiut?.setAttribute('aria-pressed', String(ciut));
      tombolCiut?.setAttribute('aria-label', ciut ? 'Lebarkan menu samping' : 'Ciutkan menu samping');
      kelompok.forEach(d => {
        if (ciut) { if (d.dataset.asal === undefined) d.dataset.asal = d.open ? '1' : '0'; d.open = true; }
        else if (d.dataset.asal !== undefined) { d.open = d.dataset.asal === '1'; delete d.dataset.asal; }
      });
    };
    if (document.body.classList.contains('rk-ciut')) terapkanCiut(true);
    tombolCiut?.addEventListener('click', () => {
      const ciut = !document.body.classList.contains('rk-ciut');
      document.body.classList.add('rk-gerak');
      terapkanCiut(ciut);
      setTimeout(() => document.body.classList.remove('rk-gerak'), 450);
      try { localStorage.setItem('rk-ciut', ciut ? '1' : '0'); } catch (e) { /* penyimpanan tidak tersedia */ }
    });

    if (!tenang && window.matchMedia('(hover: hover)').matches) {
      const geser = document.createElement('span');
      geser.className = 'app-nav-geser';
      geser.setAttribute('aria-hidden', 'true');
      menu.prepend(geser);
      const ke = a => {
        const k = a.getBoundingClientRect(), n = menu.getBoundingClientRect();
        geser.style.transform = `translate(${k.left - n.left}px, ${k.top - n.top + menu.scrollTop}px)`;
        geser.style.width = k.width + 'px';
        geser.style.height = k.height + 'px';
        geser.classList.add('is-ada');
      };
      menu.addEventListener('pointerover', e => { const a = e.target.closest('.app-link, summary'); if (a) ke(a); });
      menu.addEventListener('pointerleave', () => geser.classList.remove('is-ada'));
      menu.addEventListener('focusin', e => { const a = e.target.closest('.app-link, summary'); if (a) ke(a); });
      menu.addEventListener('focusout', () => geser.classList.remove('is-ada'));
    }

    if (!tenang && 'animate' in Element.prototype) kelompok.forEach(d => {
      const ringkas = d.querySelector('summary');
      let anim = null;
      ringkas?.addEventListener('click', e => {
        if (document.body.classList.contains('rk-ciut')) { e.preventDefault(); return; }
        e.preventDefault();
        const membuka = !d.open || d.dataset.menutup === '1';
        anim?.cancel();
        const awal = d.offsetHeight;
        if (membuka) { d.open = true; delete d.dataset.menutup; } else d.dataset.menutup = '1';
        const akhir = membuka ? d.scrollHeight : ringkas.offsetHeight + (d.offsetHeight - d.clientHeight) + 6;
        d.style.overflow = 'hidden';
        anim = d.animate({ height: [awal + 'px', akhir + 'px'] }, { duration: 320, easing: 'cubic-bezier(.16,1,.3,1)' });
        anim.onfinish = () => { if (!membuka) { d.open = false; delete d.dataset.menutup; } d.style.overflow = ''; anim = null; };
      });
    });

    // Ponsel: geser dari tepi kiri untuk membuka, geser ke kiri untuk menutup
    const pembuka = document.querySelector('[data-nx-sidebar]');
    let x0 = null, y0 = 0;
    document.addEventListener('touchstart', e => { const t = e.touches[0]; x0 = t.clientX; y0 = t.clientY; }, { passive: true });
    document.addEventListener('touchend', e => {
      if (x0 === null || window.innerWidth > 1023) return;
      const t = e.changedTouches[0], dx = t.clientX - x0, dy = Math.abs(t.clientY - y0);
      const terbuka = document.body.classList.contains('nx-sidebar-open');
      if (dy < 50 && ((terbuka && dx < -70) || (!terbuka && x0 < 28 && dx > 70))) pembuka?.click();
      x0 = null;
    }, { passive: true });
  }

  // Jam pada panel meja kerja, mengikuti waktu Jakarta
  const jam = document.querySelector('[data-jam]');
  if (jam) {
    const fmt = new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false, timeZone: 'Asia/Jakarta' });
    const setel = () => { jam.textContent = fmt.format(new Date()).replace(':', '.'); };
    setel();
    setInterval(setel, 20000);
  }

  // Cahaya lembut mengikuti kursor di panel meja kerja
  const meja = document.querySelector('.meja');
  if (meja && !tenang && window.matchMedia('(hover: hover)').matches) {
    let tunda = 0;
    meja.addEventListener('pointermove', e => {
      if (tunda) return;
      tunda = requestAnimationFrame(() => {
        const k = meja.getBoundingClientRect();
        meja.style.setProperty('--mx', (e.clientX - k.left) + 'px');
        meja.style.setProperty('--my', (e.clientY - k.top) + 'px');
        tunda = 0;
      });
    });
  }

  // Panel di bawah lipatan muncul saat digulir
  if (!tenang && 'IntersectionObserver' in window) {
    const io = new IntersectionObserver(entries => entries.forEach(en => {
      if (!en.isIntersecting) return;
      en.target.classList.remove('rk-tunggu');
      io.unobserve(en.target);
    }), { rootMargin: '0px 0px -8% 0px' });
    document.querySelectorAll('.app-main .panel-box, .app-main .kb-panel, .app-main .action-band, .app-main .fold, .app-main .booking-card').forEach(el => {
      if (el.getBoundingClientRect().top < window.innerHeight * .92) return;
      el.classList.add('rk-tunggu');
      io.observe(el);
    });
  }

  // Bilah tipis di puncak layar saat berpindah halaman atau menyimpan formulir
  const muat = document.querySelector('[data-rk-muat]');
  if (muat) {
    const nyala = () => muat.classList.add('is-jalan');
    document.addEventListener('click', e => {
      const a = e.target.closest('a[href]');
      if (!a || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return;
      if (a.target === '_blank' || a.hasAttribute('download')) return;
      const u = new URL(a.href, location.href);
      if (u.origin !== location.origin) return;
      if (u.pathname === location.pathname && u.search === location.search) return;
      nyala();
    });
    document.addEventListener('submit', e => { if (!e.defaultPrevented) nyala(); });
    window.addEventListener('pageshow', () => muat.classList.remove('is-jalan'));
  }

  if (!tenang) document.querySelectorAll('[data-count]').forEach(el => {
    const teks = el.textContent.trim();
    if (!/^\d+$/.test(teks) || teks === '0') return;
    const akhir = Number(teks), lama = 900, mulai = performance.now() + 250;
    el.textContent = '0';
    const maju = kini => {
      const p = Math.max(0, Math.min(1, (kini - mulai) / lama));
      el.textContent = String(Math.round(akhir * (1 - Math.pow(1 - p, 4))));
      if (p < 1) requestAnimationFrame(maju);
    };
    requestAnimationFrame(maju);
  });
})();
