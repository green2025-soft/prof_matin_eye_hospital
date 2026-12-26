import $ from './jquery';
import JsBarcode from 'jsbarcode';
import { banglaDosage, englishDosage } from './prescription-directions';

// Render the Patient ID as CODE128; hide its container when the value cannot be encoded.
function renderPatientBarcodes() {
    $('.app-prescription-barcode').each(function () {
        const $barcode = $(this);
        const patientId = $barcode.attr('data-patient-id');
        if (!patientId) return;

        JsBarcode(this, patientId, {
            format: 'CODE128',
            width: 2,
            height: 38,
            displayValue: false,
            margin: 0,
            marginLeft: 20,
            marginRight: 20,
            valid: valid => $barcode.closest('.app-prescription-patient-barcode').prop('hidden', !valid),
        });
    });
}

// Padding belongs to the local printer. Store no patient or prescription data.
function initializePaperMode() {
    const form = document.querySelector('.rx-paper-options');
    if (!form) return;

    const key = form.dataset.paddingKey;
    const mode = form.querySelector('#rx-preprinted');
    const space = form.querySelector('#rx-top-padding');
    const pad = form.closest('.rx-pad');

    function preview() {
        form.querySelector('#rx-paper-padding').hidden = !mode.checked;
        space.disabled = !mode.checked;
        pad.classList.toggle('is-preprinted', mode.checked);
        if (space.validity.valid) pad.style.setProperty('--rx-header-space', space.value + 'mm');
    }

    try {
        const saved = JSON.parse(localStorage.getItem(key));
        if (saved && Number.isFinite(saved.top) && saved.top >= 0 && saved.top <= 100) {
            space.value = saved.top;
            mode.checked = saved.enabled === true;
        }
    } catch {
        // Keep the preview available when browser storage is blocked.
    }

    preview();
    form.addEventListener('input', preview);
    form.addEventListener('submit', event => {
        event.preventDefault();
        try {
            localStorage.setItem(key, JSON.stringify({ enabled: mode.checked, top: space.valueAsNumber }));
            window.showToast('Print padding saved in this browser.', 'success');
        } catch {
            window.showToast('This browser could not save the print padding.', 'error');
        }
    });
}

// Apply the selected paper size, margins and printable height to the existing CSS rules.
function applyPrintRules(rules, settings) {
    $.each(rules, (_, rule) => {
        if (rule.type === CSSRule.PAGE_RULE && rule.selectorText === settings.page) {
            rule.style.margin = settings.margins;
            rule.style.size = settings.paperSize;
        }

        if (rule.selectorText === '.app-prescription-paper-custom' && !rule.parentRule) {
            rule.style.maxWidth = settings.paperWidth;
            rule.style.minHeight = settings.paperHeight;
        }

        if (rule.selectorText === settings.documentSelector && rule.parentRule?.conditionText === 'print') {
            rule.style.minHeight = settings.minHeight;
        }

        if (rule.cssRules) {
            applyPrintRules(rule.cssRules, settings);
        }
    });
}

// Configure barcode and paper geometry on the prescription's existing print page.
$(function initializePrescriptionPrint() {
    initializePaperMode();
    renderPatientBarcodes();

    // Older prescriptions may have an English dose and only a Bangla instruction.
    $('.rx-medicine-lines [data-english-dose]').each(function () {
        const translation = banglaDosage(this.dataset.englishDose);
        if (translation) this.textContent = [translation, this.textContent].filter(Boolean).join(' — ');
    });
    $('.rx-medicine-lines [data-bangla-dose]').each(function () {
        const translation = englishDosage(this.dataset.banglaDose);
        if (translation) this.textContent = [translation, this.textContent].filter(Boolean).join(' • ');
    });

    const $printButton = $('[data-print-config]').first();
    if (!$printButton.length) return;

    const settings = JSON.parse($printButton.attr('data-print-config'));

    $.each(document.styleSheets, (_, sheet) => {
        let rules;
        try {
            rules = sheet.cssRules;
        } catch {
            // Browsers prevent reading stylesheets hosted on another origin.
            return;
        }

        applyPrintRules(rules, settings);
    });
});
