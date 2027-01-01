import { translate as t } from '@nextcloud/l10n';
import { escapeHtml } from './text.js';

export function taxLabel(code) {
    const labels = {
        inherit: t('gestion', 'Use default'),
        both: t('gestion', 'GST and QST'),
        gst: t('gestion', 'GST'),
        qst: t('gestion', 'QST'),
        zero: t('gestion', 'Zero-rated'),
        exempt: t('gestion', 'Exempt'),
    };
    return labels[code];
}

export const taxCodes = ['inherit', 'both', 'gst', 'qst', 'zero', 'exempt'];

export function taxOptions(selected) {
    return taxCodes.map(code => `<option value="${code}"${code === selected ? ' selected' : ''}>${escapeHtml(taxLabel(code))}</option>`).join('');
}
