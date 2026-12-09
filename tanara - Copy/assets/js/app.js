document.querySelectorAll('[data-pw]').forEach(b=>b.addEventListener('click',()=>{const i=document.getElementById(b.dataset.pw);i.type=i.type==='password'?'text':'password'}));
document.querySelectorAll('.dd>button').forEach(b=>b.addEventListener('click',e=>{e.stopPropagation();b.parentNode.classList.toggle('open')}));
document.addEventListener('click',()=>document.querySelectorAll('.dd.open').forEach(d=>d.classList.remove('open')));
document.addEventListener('keydown',e=>{if(e.key==='Escape'){const c=document.querySelector('[data-close]');if(c)location.href=c.dataset.close}});
document.querySelectorAll('input[type=file][data-preview]').forEach(i=>i.addEventListener('change',()=>{const o=document.getElementById(i.dataset.preview);o.textContent=[...i.files].map(f=>f.name+' • '+(f.size/1048576).toFixed(1)+' MB').join(', ')}));
// Tutup panel/modal bila klik area gelap di luar kotak
document.querySelectorAll('.drawer-bg,.mbg').forEach(bg=>bg.addEventListener('click',e=>{if(e.target===bg&&bg.dataset.close)location.href=bg.dataset.close}));
// Tombol yang baru aktif setelah kotak centang dicentang (server tetap memeriksa ulang)
document.querySelectorAll('[data-needs]').forEach(b=>{const c=document.getElementById(b.dataset.needs);if(!c)return;const f=()=>{b.disabled=!c.checked};c.addEventListener('change',f);f()});
// Tombol Tolak: alasan wajib diisi
document.querySelectorAll('[data-tolak]').forEach(b=>b.addEventListener('click',e=>{const t=document.getElementById(b.dataset.tolak);if(t&&t.value.trim().length<5){e.preventDefault();t.parentNode.classList.add('warn');t.focus();t.placeholder='Isi alasan penolakan (minimal 5 karakter)'}}));
const toast = (msg, ms = 3000) => {
  let t = document.getElementById('toast');
  if (!t) {
    t = document.createElement('div');
    t.id = 'toast';
    t.className = 'toast';
    document.body.appendChild(t);
  }
  t.textContent = msg;
  t.classList.add('show');
  clearTimeout(t._tm);
  t._tm = setTimeout(() => t.classList.remove('show'), ms);
};

// Salin nomor telepon / teks target
document.querySelectorAll('[data-copy]').forEach(b => b.addEventListener('click', () => {
  const targetId = b.getAttribute('data-copy-target');
  const val = targetId ? (document.getElementById(targetId)?.innerText || '') : (b.getAttribute('data-copy') || '');
  if (!val) return;
  const done = () => {
    b.classList.add('ok');
    setTimeout(() => b.classList.remove('ok'), 1200);
    toast('Disalin ke papan klip');
  };
  if (navigator.clipboard) {
    navigator.clipboard.writeText(val.trim()).then(done).catch(() => {
      const ta = document.createElement('textarea');
      ta.value = val.trim();
      document.body.appendChild(ta);
      ta.select();
      document.execCommand('copy');
      document.body.removeChild(ta);
      done();
    });
  } else {
    done();
  }
}));

// Lupa password: validasi nomor HP (centang hijau bila valid) + format 812-3456-7890
(function(){const hp=document.getElementById('hp'),bx=document.getElementById('phbox');if(!hp||!bx)return;
const fmt=()=>{let d=hp.value.replace(/\D/g,'');if(d.startsWith('62'))d=d.slice(2);d=d.replace(/^0+/,'').slice(0,12);
hp.value=d.length>7?d.slice(0,3)+'-'+d.slice(3,7)+'-'+d.slice(7):d.length>3?d.slice(0,3)+'-'+d.slice(3):d;bx.classList.toggle('v',d.length>=9&&d[0]==='8')};
hp.addEventListener('input',fmt);fmt()})();
// Lupa password: kotak OTP 6 digit (auto-pindah, backspace, tempel) + hitung mundur kirim ulang
(function(){const w=document.getElementById('otp');if(!w)return;const bs=[...w.querySelectorAll('input')],hv=document.getElementById('otpv'),f=document.getElementById('otpf');
const sync=()=>{hv.value=bs.map(b=>b.value).join('');bs.forEach(b=>b.classList.toggle('f',b.value!==''))};
bs.forEach((b,i)=>{b.addEventListener('input',()=>{b.value=b.value.replace(/\D/g,'').slice(-1);sync();if(b.value&&bs[i+1])bs[i+1].focus()});
b.addEventListener('keydown',e=>{if(e.key==='Backspace'&&!b.value&&bs[i-1]){bs[i-1].value='';bs[i-1].focus();sync()}else if(e.key==='ArrowLeft'&&bs[i-1])bs[i-1].focus();else if(e.key==='ArrowRight'&&bs[i+1])bs[i+1].focus()});
b.addEventListener('focus',()=>b.select());
b.addEventListener('paste',e=>{e.preventDefault();const d=(e.clipboardData.getData('text')||'').replace(/\D/g,'').slice(0,6);d.split('').forEach((c,k)=>bs[k].value=c);sync();(bs[Math.min(d.length,5)]).focus()})});
f.addEventListener('submit',e=>{sync();if(e.submitter&&e.submitter.value==='ulang')return;if(hv.value.length<6){e.preventDefault();w.classList.add('err');bs[hv.value.length].focus();setTimeout(()=>w.classList.remove('err'),900)}});
const tv=document.getElementById('tmv'),rb=document.getElementById('rsb'),tt=document.getElementById('tmt');let s=parseInt(tv.dataset.s,10)||0;
const tick=()=>{if(s<=0){tt.textContent='Tidak menerima kode?';rb.disabled=false;return}tv.textContent=String(Math.floor(s/60)).padStart(2,'0')+':'+String(s%60).padStart(2,'0');s--;setTimeout(tick,1000)};tick()})();

// Edit Profil: Validasi foto & Pratinjau langsung
(function () {
  const avatarFile = document.getElementById('avatarFile') || document.getElementById('avuFile');
  if (!avatarFile) return;
  avatarFile.addEventListener('change', (e) => {
    const file = e.target.files[0];
    const err = document.getElementById('avatarError') || document.getElementById('avuErr');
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
    const avatarBigImg = document.getElementById('avatarBigImg');
    const avatarBig = document.getElementById('avatarBig') || document.getElementById('avuBig');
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
})();

// Edit Profil: Validasi form submit
(function () {
  const profilForm = document.getElementById('profilForm');
  if (!profilForm) return;
  const fNama = document.getElementById('fNama'), fUsia = document.getElementById('fUsia'), fHp = document.getElementById('fHp'), fNpwp = document.getElementById('fNpwp');
  const setErr = (input, errEl, msg) => {
    if (errEl) errEl.textContent = msg || '';
    if (input && input.closest('.field-input')) {
      input.closest('.field-input').classList.toggle('invalid', !!msg);
    }
    return !msg;
  };
  profilForm.addEventListener('submit', (e) => {
    let ok = true;
    if (fNama) ok = setErr(fNama, document.getElementById('errNama'), fNama.value.trim().length < 3 ? 'Nama lengkap minimal 3 karakter.' : '') && ok;
    if (fUsia) {
      const usia = Number(fUsia.value);
      ok = setErr(fUsia, document.getElementById('errUsia'), !Number.isInteger(usia) || usia < 17 || usia > 99 ? 'Usia harus 17 - 99 tahun.' : '') && ok;
    }
    if (fHp) {
      const hp = fHp.value.replace(/\D/g, '');
      ok = setErr(fHp, document.getElementById('errHp'), hp.length < 9 || hp.length > 13 ? 'Nomor handphone tidak valid (9 - 13 digit, tanpa 0 di depan).' : '') && ok;
    }
    if (fNpwp) {
      const npwp = fNpwp.value.replace(/\D/g, '');
      ok = setErr(fNpwp, document.getElementById('errNpwp'), npwp && ![15, 16].includes(npwp.length) ? 'NPWP harus 15 atau 16 digit.' : '') && ok;
    }
    if (!ok) e.preventDefault();
  });
})();
