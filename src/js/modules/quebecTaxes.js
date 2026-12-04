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

export function taxOptions(selected) {
    const codes = ['inherit', 'both', 'gst', 'qst', 'zero', 'exempt'];
    return codes.map(code => `<option value="${code}"${code === selected ? ' selected' : ''}>${escapeHtml(taxLabel(code))}</option>`).join('');
}
