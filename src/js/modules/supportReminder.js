import { showError } from '@nextcloud/dialogs';
import { baseUrl } from './mainFunction.js';
import { csrfHeaders } from './csrf.js';

async function updateReminder(disable) {
    const response = await fetch(baseUrl + '/announcements/support', {
        method: 'POST',
        headers: csrfHeaders({'Content-Type': 'application/json'}),
        body: JSON.stringify({disable}),
    });
    if (!response.ok) throw new Error();
    return (await response.json()).messageIndex;
}

export async function initializeSupportReminder() {
    const card = document.getElementById('gestion-coffee');
    if (!card) return;

    let index;
    try {
        index = await updateReminder(false);
    } catch {
        return;
    }
    if (index === null) return;

    const dismiss = () => { card.hidden = true; };
    card.querySelector('h2').children[index].hidden = false;
    card.querySelector('a').addEventListener('click', dismiss);
    card.querySelector('.coffee-later').addEventListener('click', dismiss);
    card.addEventListener('keydown', event => {
        if (event.key === 'Escape') dismiss();
    });
    const disable = card.querySelector('.coffee-disable');
    disable.addEventListener('click', async () => {
        disable.disabled = true;
        try {
            await updateReminder(true);
            dismiss();
        } catch {
            disable.disabled = false;
            showError(t('gestion', 'The operation could not be completed.'));
        }
    });
    card.hidden = false;
}
