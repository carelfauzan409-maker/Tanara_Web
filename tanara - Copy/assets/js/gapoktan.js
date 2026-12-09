document.addEventListener('DOMContentLoaded', () => {
  const $ = (id) => document.getElementById(id);

  // ============ TOAST ============
  let toastTimer;
  function toast(msg) {
    const t = $('toast');
    if (!t) return;
    t.textContent = msg;
    t.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => t.classList.remove('show'), 2600);
  }

  // ============ LOGIN PASSWORD TOGGLE ============
  const togglePassBtn = $('togglePasswordBtn');
  if (togglePassBtn) {
    togglePassBtn.addEventListener('click', () => {
      const p = $('passwordInput');
      if (p) p.type = p.type === 'password' ? 'text' : 'password';
    });
  }

  // ============ SIDEBAR MOBILE ============
  const sidebar = $('sidebar');
  const asideBackdrop = $('asideBackdrop');
  const menuToggle = $('menuToggle');
  function closeSidebar() {
    if (sidebar) sidebar.classList.remove('open');
    if (asideBackdrop) asideBackdrop.classList.remove('show');
  }
  if (menuToggle && sidebar && asideBackdrop) {
    menuToggle.addEventListener('click', () => {
      sidebar.classList.toggle('open');
      asideBackdrop.classList.toggle('show');
    });
    asideBackdrop.addEventListener('click', closeSidebar);
  }

  // ============ DASHBOARD LIVE SEARCH ============
  const searchCandidateInput = $('searchCandidateInput');
  if (searchCandidateInput) {
    searchCandidateInput.addEventListener('input', (e) => {
      const kw = e.target.value.toLowerCase();
      document.querySelectorAll('#poktanTable tbody tr[data-row]').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(kw) ? '' : 'none';
      });
    });
  }

  // ============ COPY BUTTONS ============
  document.querySelectorAll('[data-copy]').forEach(btn => {
    btn.addEventListener('click', () => {
      const targetId = btn.dataset.copyTarget;
      const txt = targetId && $(targetId) ? $(targetId).textContent.trim() : (btn.dataset.copy || '').trim();
      if (!txt) return;
      if (navigator.clipboard) navigator.clipboard.writeText(txt).catch(() => {});
      toast('Disalin: ' + txt);
    });
  });

  // ============ DRAWER BACKDROP & ESC ============
  const drawerBg = document.querySelector('.drawer-backdrop.show');
  if (drawerBg && drawerBg.dataset.close) {
    drawerBg.addEventListener('click', () => {
      location.href = drawerBg.dataset.close;
    });
  }

  // ============ VERIFIKASI CHECKBOX & TOLAK VALIDATION ============
  document.querySelectorAll('[data-needs]').forEach(b => {
    const c = $(b.dataset.needs);
    if (!c) return;
    const sync = () => { b.disabled = !c.checked; };
    c.addEventListener('change', sync);
    sync();
  });

  document.querySelectorAll('[data-tolak]').forEach(b => {
    b.addEventListener('click', (e) => {
      const t = $(b.dataset.tolak);
      if (t && t.value.trim().length < 5) {
        e.preventDefault();
        t.classList.add('warn');
        t.focus();
        t.placeholder = 'Wajib diisi alasan penolakan (minimal 5 karakter)';
        toast('Isi catatan alasan penolakan minimal 5 karakter.');
      }
    });
  });

  // ============ DETAIL POKTAN: FILTER RIWAYAT HAMA ============
  const pdFilter = $('pdFilter');
  if (pdFilter) {
    pdFilter.addEventListener('change', () => {
      const val = pdFilter.value;
      const rows = document.querySelectorAll('#pdHamaBody tr[data-status]');
      let shown = 0;
      rows.forEach(r => {
        const match = !val || r.dataset.status === val;
        r.style.display = match ? '' : 'none';
        if (match) shown++;
      });
      const emptyEl = $('pdEmptyFilter');
      if (emptyEl) emptyEl.style.display = shown === 0 ? '' : 'none';
    });
  }

  // ============ EDIT PROFIL VALIDASI & PREVIEW FOTO ============
  const avatarFile = $('avatarFile');
  if (avatarFile) {
    avatarFile.addEventListener('change', (e) => {
      const file = e.target.files[0];
      const err = $('avatarError');
      if (err) err.textContent = '';
      if (!file) return;
      if (!['image/jpeg', 'image/png'].includes(file.type)) {
        if (err) err.textContent = 'Format harus JPG atau PNG.';
        e.target.value = '';
        return;
      }
      if (file.size > 2 * 1024 * 1024) {
        if (err) err.textContent = 'Ukuran file maksimal 2MB.';
        e.target.value = '';
        return;
      }
      const url = URL.createObjectURL(file);
      const avatarBigImg = $('avatarBigImg');
      const avatarBig = $('avatarBig');
      if (avatarBigImg) {
        avatarBigImg.src = url;
        avatarBigImg.style.display = 'block';
        const iniEl = avatarBig ? avatarBig.querySelector('.avatar-big-ini') : null;
        if (iniEl) iniEl.style.display = 'none';
      } else if (avatarBig) {
        avatarBig.style.backgroundImage = `url('${url}')`;
      }
      toast('Pratinjau foto profil diperbarui.');
    });
  }

  const profilForm = $('profilForm');
  if (profilForm) {
    const fNama = $('fNama'), fUsia = $('fUsia'), fHp = $('fHp'), fNpwp = $('fNpwp');
    const setErr = (input, errEl, msg) => {
      if (errEl) errEl.textContent = msg || '';
      if (input && input.closest('.field-input')) {
        input.closest('.field-input').classList.toggle('invalid', !!msg);
      }
      return !msg;
    };
    profilForm.addEventListener('submit', (e) => {
      let ok = true;
      if (fNama) ok = setErr(fNama, $('errNama'), fNama.value.trim().length < 3 ? 'Nama lengkap minimal 3 karakter.' : '') && ok;
      if (fUsia) {
        const usia = Number(fUsia.value);
        ok = setErr(fUsia, $('errUsia'), !Number.isInteger(usia) || usia < 17 || usia > 99 ? 'Usia harus 17 - 99 tahun.' : '') && ok;
      }
      if (fHp) {
        const hp = fHp.value.replace(/\D/g, '');
        ok = setErr(fHp, $('errHp'), hp.length < 9 || hp.length > 13 ? 'Nomor handphone tidak valid (9 - 13 digit, tanpa 0 di depan).' : '') && ok;
      }
      if (fNpwp) {
        const npwp = fNpwp.value.replace(/\D/g, '');
        ok = setErr(fNpwp, $('errNpwp'), npwp && ![15, 16].includes(npwp.length) ? 'NPWP harus 15 atau 16 digit.' : '') && ok;
      }
      if (!ok) e.preventDefault();
    });
  }

  // ============ LIGHTBOX ZOOM FOTO HAMA ============
  const lightbox = $('lightbox');
  const dhFoto = $('dhFoto');
  const dhZoom = $('dhZoom');
  if (lightbox && dhFoto) {
    let lbScale = 1;
    const lbImg = $('lbImg'), lbPct = $('lbPct'), lbStage = $('lbStage');
    const lbApply = () => {
      lbImg.style.width = (lbScale * 100) + '%';
      lbPct.textContent = Math.round(lbScale * 100) + '%';
      lbStage.classList.toggle('zoomed', lbScale > 1);
    };
    const lbSet = (v) => { lbScale = Math.min(4, Math.max(1, +v.toFixed(2))); lbApply(); };
    const openLightbox = () => {
      lbImg.src = dhFoto.src;
      lbScale = 1; lbApply();
      lightbox.classList.add('show');
      lightbox.setAttribute('aria-hidden', 'false');
    };
    const closeLightbox = () => {
      lightbox.classList.remove('show');
      lightbox.setAttribute('aria-hidden', 'true');
    };
    dhFoto.addEventListener('click', openLightbox);
    if (dhZoom) dhZoom.addEventListener('click', openLightbox);
    if ($('lbIn')) $('lbIn').addEventListener('click', () => lbSet(lbScale + 0.5));
    if ($('lbOut')) $('lbOut').addEventListener('click', () => lbSet(lbScale - 0.5));
    if ($('lbReset')) $('lbReset').addEventListener('click', () => lbSet(1));
    if ($('lbClose')) $('lbClose').addEventListener('click', closeLightbox);
    if (lbImg) lbImg.addEventListener('click', () => lbSet(lbScale > 1 ? 1 : 2.5));
    if (lbStage) lbStage.addEventListener('wheel', (e) => { e.preventDefault(); lbSet(lbScale + (e.deltaY < 0 ? 0.25 : -0.25)); }, { passive: false });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        if (lightbox.classList.contains('show')) { closeLightbox(); return; }
        if (drawerBg && drawerBg.dataset.close) location.href = drawerBg.dataset.close;
      }
    });
  } else if (drawerBg && drawerBg.dataset.close) {
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') location.href = drawerBg.dataset.close;
    });
  }
});
