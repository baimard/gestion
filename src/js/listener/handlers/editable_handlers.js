import { translate as t } from '@nextcloud/l10n';
import { updateEditable } from "../../modules/ajaxRequest.js";
import { updateNumerical } from "../../modules/mainFunction.js";

const EDITABLE_CLASSES = [
    "editableNumber",
    "editableNumeric",
    "editableComment",
    "editable",
];

const NON_INLINE_EDITABLE_CLASSES = [
    "editableSelect",
    "editableConfiguration",
    "editableConfigurationSelect",
];

const IGNORED_SAVE_CLASSES = [
    ...NON_INLINE_EDITABLE_CLASSES,
    "editableComment",
];

export function isInlineEditable(element) {
    return EDITABLE_CLASSES.some(className => element.classList.contains(className));
}

export function shouldSkipInlineEdit(element) {
    return NON_INLINE_EDITABLE_CLASSES.some(className => element.classList.contains(className));
}

export function enableInlineEdit(element) {
    if (element.isContentEditable) return;
    if (element.hasAttribute('data-raw-value')) element.textContent = element.dataset.rawValue;
    element.setAttribute('contenteditable', 'plaintext-only');
    element.focus();
    const oldClientHint = element.dataset.table === 'client' ? {
        legal_one: t('gestion', 'Limited company'),
        city_name: t('gestion', 'city_name'),
        zip_code: t('gestion', 'zip_code'),
    }[element.dataset.column] : undefined;
    if (element.textContent && (element.textContent === element.dataset.placeholder || element.textContent === oldClientHint)) {
        element.dataset.originalHint = element.textContent;
        element.textContent = '';
    }
}

export function saveEditableElement(element, ignoreComment = false) {
    if (element.hasAttribute('data-original-hint')) {
        const original = element.dataset.originalHint;
        delete element.dataset.originalHint;
        if (!element.textContent) {
            element.textContent = original;
            element.removeAttribute('contenteditable');
            return;
        }
    }
    const targetClass = element.className;

    if (targetClass.includes("editableNumber") || targetClass.includes("editableNumeric")) {
        const formatAsCurrency = element.dataset.column !== "quantite";
        updateNumerical(element, formatAsCurrency);
        return;
    }

    const ignoredClasses = ignoreComment ? IGNORED_SAVE_CLASSES : NON_INLINE_EDITABLE_CLASSES;

    if (ignoredClasses.some(className => targetClass.includes(className))) {
        return;
    }

    if (targetClass.includes("editable")) {
        updateEditable(element);
    }
}
