/* ============================================================
   api.js — Helpers partagés par les 3 fronts PIX Pub.
   - Résolution de l'URL de base de l'API (configurable en prod).
   - apiGet / apiPost / apiDelete (cookies inclus pour la session manager).
   - toasts, échappement HTML.
   ============================================================ */

// En dev (tout sur localhost) : '/api'. En prod, surcharger AVANT le chargement
// de ce script :  <script>window.API_BASE='https://pixpub.fr/tournoi/api'</script>
const API_BASE = (window.API_BASE || '/api').replace(/\/$/, '');

async function apiRequest(method, path, body) {
  const opts = {
    method,
    credentials: 'include',           // envoie/reçoit le cookie de session manager
    headers: {},
  };
  if (body !== undefined) {
    opts.headers['Content-Type'] = 'application/json';
    opts.body = JSON.stringify(body);
  }
  const res = await fetch(API_BASE + path, opts);
  const txt = await res.text();
  let data = null;
  try { data = txt ? JSON.parse(txt) : null; } catch (_) { data = { raw: txt }; }
  if (!res.ok) {
    const msg = (data && data.error) ? data.error : `Erreur ${res.status}`;
    const err = new Error(msg);
    err.status = res.status;
    err.data = data;
    throw err;
  }
  return data;
}

const apiGet    = (p)      => apiRequest('GET', p);
const apiPost   = (p, b)   => apiRequest('POST', p, b || {});
const apiDelete = (p)      => apiRequest('DELETE', p);

/* --- Échappement HTML (sécurité affichage des noms d'équipe) --- */
function esc(s) {
  if (s === null || s === undefined) return '';
  return String(s)
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

/* --- Toasts --- */
function toast(message, type = 'ok') {
  let zone = document.querySelector('.toast-zone');
  if (!zone) {
    zone = document.createElement('div');
    zone.className = 'toast-zone';
    document.body.appendChild(zone);
  }
  const el = document.createElement('div');
  el.className = 'toast ' + (type === 'err' ? 'err' : 'ok');
  el.textContent = message;
  zone.appendChild(el);
  setTimeout(() => el.remove(), 4000);
}
