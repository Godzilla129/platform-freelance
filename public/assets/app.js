'use strict';
const $ = (selector) => document.querySelector(selector);
let toastTimer;
function notify(message) {
  clearTimeout(toastTimer);
  $('#toast').textContent = message;
  $('#toast').hidden = false;
  toastTimer = setTimeout(() => { $('#toast').hidden = true; }, 2400);
}
function getSaved() {
  const value = document.cookie.split('; ').find(v => v.startsWith('saved='))?.slice(6) || '';
  return new Set(value.split(',').filter(id => /^\d+$/.test(id)));
}
function syncSaved() {
  const saved = getSaved();
  document.querySelectorAll('.fav').forEach(el => el.setAttribute('aria-pressed', String(saved.has(el.dataset.id))));
}
window.addEventListener('pageshow', syncSaved);
document.addEventListener('click', async event => {
  const el = event.target.closest('button');
  const menu = $('.account');
  if (menu && !menu.contains(event.target)) menu.open = false;
  if (!el) return;
  if (el.dataset.confirm && !window.confirm(el.dataset.confirm)) event.preventDefault();
  if (el.dataset.open) document.getElementById(el.dataset.open).showModal();
  if (el.hasAttribute('data-close')) el.closest('dialog').close();
  if (el.dataset.photo) {
    $('#main-photo').src = el.dataset.photo;
    document.querySelectorAll('[data-photo]').forEach(b => b.setAttribute('aria-pressed', String(b === el)));
  }
  if (el.matches('.fav')) {
    const list = getSaved();
    const id = el.dataset.id;
    const remove = list.has(id);
    if (!remove && list.size >= 100) return notify('Maksimum 100 jasa. Hapus salah satu dulu.');
    if (remove) list.delete(id); else list.add(id);
    document.cookie = 'saved=' + [...list].join(',') + '; Path=/; Max-Age=31536000; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
    if (getSaved().has(id) === remove) return notify('Aktifkan cookie untuk menyimpan jasa.');
    syncSaved();
    if (location.pathname === '/tersimpan' && remove) return location.reload();
    notify(remove ? 'Dihapus dari tersimpan' : 'Jasa disimpan');
  }
  if (el.matches('.share')) {
    try {
      if (navigator.share) await navigator.share({ title: document.title, url: location.href });
      else {
        await navigator.clipboard.writeText(location.href);
        notify('Tautan disalin');
      }
    } catch (error) {
      if (error.name !== 'AbortError') window.prompt('Salin tautan ini', location.href);
    }
  }
});
$('.sort select')?.addEventListener('change', () => $('#search').requestSubmit());
const chips = $('.chips');
if (chips && $('.chips [aria-current]')) {
  const active = $('.chips [aria-current]');
  if (active.offsetLeft + active.offsetWidth > chips.clientWidth) chips.scrollLeft = active.offsetLeft - chips.clientWidth / 2;
}
const search = $('.hero input[type=search]');
if (search) {
  const placeholder = search.placeholder;
  const updateHint = () => { search.placeholder = window.innerWidth <= 600 ? 'Cari jasa...' : placeholder; };
  updateHint();
  window.addEventListener('resize', updateHint);
}
const filters = $('#filters');
if (filters) {
  filters.addEventListener('close', () => {
    for (const field of filters.querySelectorAll('input')) {
      field.value = field.defaultValue;
      field.checked = field.defaultChecked;
    }
  });
  filters.addEventListener('click', e => {

    const rect = filters.getBoundingClientRect();
    if (e.clientX && (e.clientX < rect.left || e.clientX > rect.right || e.clientY < rect.top || e.clientY > rect.bottom)) filters.close();
  });
}
document.querySelectorAll('input[type=file]').forEach(input => input.addEventListener('change', () => {
  input.setCustomValidity(input.files[0]?.size > 2097152 ? 'Ukuran gambar maksimal 2 MB.' : '');
  input.reportValidity();
}));
