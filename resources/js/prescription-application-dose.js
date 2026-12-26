import $ from './jquery';
import { englishDigits } from './prescription-directions';

// Identify the quick-entry mode for the selected dosage group.
function applicationType($row) {
    const type = $row.find('.prescription-dosage-type').val();

    if (type === 'drop') return 'drop';
    if (['gel_ointment', 'gel', 'ointment'].includes(type)) return 'gel';

    return '';
}

// Group explicit catalog dosage labels; unknown medicine names remain Other.
function dosageGroup(type) {
    const words = String(type || '').replace(/_/g, ' ').replace(/([a-z0-9])([A-Z])/g, '$1 $2');

    if (/\bdrops?\b|\b[EN]\s*\/\s*D\b|ড্রপ|ফোঁ?টা/i.test(words)) return 'drop';
    if (/\bgel\b|জেল/i.test(words)) return 'gel';
    if (/\b(?:ointment|oint|cream)\b|মলম/i.test(words)) return 'ointment';
    if (/\b(?:tablet|tab)s?\b|ট্যাবলেট/i.test(words)) return 'tablet';
    if (/\b(?:capsule|cap)s?\b|ক্যাপসুল/i.test(words)) return 'capsule';

    return 'other';
}

// Restore quantity and daily uses only from this editor's saved quick-entry format.
function readApplicationDose(frequency, type) {
    if (type === 'drop') {
        const daily = frequency.match(/^(\d+(?:\.\d+)?) drops? (\d+) times? daily$/i);
        if (daily) return daily;
    }

    const expression = type === 'drop'
        ? /^(.+?) ফোঁটা করে ([0-9০-৯]+) বার$/
        : /^(?:(.+?) করে )?([0-9০-৯]+) বার লাগাবেন$/;

    return String(frequency || '').match(expression);
}

// Keep quick-entry values in the existing frequency field used by save and preview.
function updateApplicationDose($row) {
    const type = applicationType($row);
    const amount = String($row.find('.prescription-application-amount').val() || '').trim();
    const times = String($row.find('.prescription-application-times').val() || '').trim();
    const hasValues = Boolean(amount || times);
    let frequency = '';

    $row.find('.prescription-application-amount').prop('required', type === 'drop' && hasValues);
    $row.find('.prescription-application-times').prop('required', hasValues);

    if (type === 'drop' && amount && times) {
        const amountEn = englishDigits(amount);
        const timesEn = englishDigits(times);
        if (/^\d+(?:\.\d+)?$/.test(amountEn) && /^\d+$/.test(timesEn)) {
            const drops = amountEn === '1' ? 'drop' : 'drops';
            const uses = timesEn === '1' ? 'time' : 'times';
            frequency = `${amountEn} ${drops} ${timesEn} ${uses} daily`;
        } else {
            frequency = amount + ' ফোঁটা করে ' + times + ' বার';
        }
    }
    if (type === 'gel' && times) {
        frequency = (amount ? amount + ' করে ' : '') + times + ' বার লাগাবেন';
    }

    $row.find('[name$="[dose]"]').val('').trigger('input');
    $row.find('.prescription-frequency-value').val(frequency).trigger('change');
}

// Switch dose controls while preserving any saved directions that use a custom format.
export function updatePrescriptionDoseType($row) {
    const type = applicationType($row);
    const application = Boolean(type);
    const frequency = String($row.find('.prescription-frequency-value').val() || '');
    const saved = application ? readApplicationDose(frequency, type) : null;

    $row.toggleClass('prescription-application-entry', application);
    $row.find('.prescription-application-dose').prop('hidden', !application);
    $row.find('.prescription-application-dose :input').prop('disabled', !application).prop('required', false);
    $row.find('.prescription-dose-menu, .app-prescription-food-options, .prescription-dose-field')
        .prop('hidden', application);
    $row.find('.prescription-food-instruction').prop('disabled', application);
    $row.find('.prescription-application-unit').text(type === 'drop' ? 'ফোঁটা করে' : 'করে');
    $row.find('.prescription-application-amount').val(saved?.[1] || '')
        .attr('inputmode', type === 'drop' ? 'decimal' : 'text');
    $row.find('.prescription-application-times').val(saved?.[2] || '');
}

// Select the saved or catalog dosage group and connect its quick-entry fields.
export function initializePrescriptionDosage($row, medicine) {
    const $type = $row.find('.prescription-dosage-type');
    const type = String($type.val() || medicine.dosage?.name || medicine.name || '');

    if ($type.find('option:selected').prop('hidden')) $type.val(dosageGroup(type));
    $type.find('option[hidden]').remove();
    updatePrescriptionDoseType($row);

    $row.find('.prescription-frequency-value').on('input', () => updatePrescriptionDoseType($row));
    $row.find('.prescription-application-amount, .prescription-application-times')
        .on('input.prescriptionApplication change.prescriptionApplication', () => updateApplicationDose($row));
}
