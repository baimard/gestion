import { generateUrl } from '@nextcloud/router';
import { csrfHeaders } from './csrf.js';
import { showError } from '@nextcloud/dialogs';

const pending = new Map();
const sending = new Map();
let cache;
function navigation() { return document.querySelector('.gestion-nav[data-table-preferences]'); }
export function preferences(name) {
    if (!cache) cache = {...JSON.parse(navigation()?.dataset.tablePreferences || '{}')};
    return cache[name] || {};
}

function flush(name, leaving = false) {
    if (!leaving && sending.has(name)) return sending.get(name);
    if (!pending.has(name)) return;
    const body = pending.get(name);
    pending.delete(name);
    const write = fetch(generateUrl('/apps/gestion/table-preferences'), {
        method: 'POST', headers: csrfHeaders({'Content-Type': 'application/json'}), body, keepalive: true,
    }).then(response => {
        if (!response.ok) throw Error();
    }).catch(() => {
        if (!leaving) showError(t('gestion', 'Could not save your table preferences.'));
        if (!pending.has(name)) pending.set(name, body);
    }).then(() => {
        if (sending.get(name) !== write) return;
        sending.delete(name);
        if (pending.has(name) && pending.get(name) !== body) return flush(name);
    });
    sending.set(name, write);
    return write;
}

export function remember(name, changes) {
    const nav = navigation();
    if (!nav?.dataset.company) return;
    const old = preferences(name);
    const state = {...old, ...changes};
    if (JSON.stringify(old) === JSON.stringify(state)) return flush(name);
    cache[name] = state;
    pending.set(name, JSON.stringify({company: Number(nav.dataset.company), mode: nav.dataset.companyMode, name, state}));
    return flush(name);
}
window.addEventListener('pagehide', () => { for (const name of pending.keys()) flush(name, true); });
