const banglaDigits = '০১২৩৪৫৬৭৮৯';

export function englishDigits(value) {
    return value.replace(/[০-৯]/g, digit => banglaDigits.indexOf(digit));
}

function localizeDigits(value) {
    return value.replace(/\d/g, digit => banglaDigits[digit]);
}

// Translate only explicit schedules. Preserve the exact positions in a numeric preset.
export function banglaDosage(text) {
    const schedule = englishDigits(String(text || '')).trim().toLowerCase().replace(/\s+/g, ' ');
    if (/^\d+(?: *\+ *\d+)+$/.test(schedule)) return localizeDigits(schedule);

    const match = schedule.match(/^(\d+(?:\.\d+)?) (drops?|tabs?|tablets?|caps?|capsules?) (once|twice|\d+ times?) (?:daily|a day|per day)(?: (before|after) meals?)?\.?$/);
    if (!match) return '';

    const [, quantity, unit, frequency, meal] = match;
    const count = { once: '1', twice: '2' }[frequency] || frequency.split(' ')[0];
    const timing = { before: ' (খাবারের আগে)', after: ' (খাবারের পরে)' };
    let amount = quantity + ' ফোঁটা করে';
    if (unit.startsWith('tab')) amount = quantity + 'টি করে ট্যাবলেট';
    if (unit.startsWith('cap')) amount = quantity + 'টি করে ক্যাপসুল';

    const result = amount + ' দিনে ' + count + ' বার' + (timing[meal] || '');
    return localizeDigits(result);
}

export function englishDosage(text) {
    const schedule = englishDigits(String(text || '')).trim().replace(/\s+/g, ' ');
    if (/^\d+(?: *\+ *\d+)+$/.test(schedule)) return schedule;

    const match = schedule.match(/^(\d+(?:\.\d+)?)(?:টি|টা)? (?:করে )?(ফোঁটা|ফোটা|ট্যাবলেট|ক্যাপসুল)(?: করে)? দিনে (\d+) বার(?: \((খাবারের আগে|খাবারের পরে)\))?[।.]?$/);
    if (!match) return '';

    const [, quantity, unit, count, meal] = match;
    const units = { 'ফোঁটা': 'drop', 'ফোটা': 'drop', 'ট্যাবলেট': 'tablet', 'ক্যাপসুল': 'capsule' };
    const timing = { 'খাবারের আগে': ' before meals', 'খাবারের পরে': ' after meals' };
    const amount = quantity + ' ' + units[unit] + (quantity === '1' ? '' : 's');
    const frequency = count === '1' ? 'once' : count + ' times';
    return amount + ' ' + frequency + ' daily' + (timing[meal] || '');
}

// Only update the companion field while it is blank or automatically generated.
export function initializeMedicineDirections($row) {
    const $english = $row.find('.prescription-frequency-value');
    const $bangla = $row.find('[name$="[directions_bn]"]');
    let autoEnglish = !$english.val();
    let autoBangla = !$bangla.val() || $bangla.val() === banglaDosage($english.val());

    if (autoEnglish) $english.val(englishDosage($bangla.val()));
    if (autoBangla) $bangla.val(banglaDosage($english.val()));
    $english.on('input change', () => {
        autoEnglish = !$english.val().trim();
        if (autoBangla) $bangla.val(banglaDosage($english.val()));
    });
    $bangla.on('input change', () => {
        autoBangla = !$bangla.val().trim();
        if (autoEnglish) $english.val(englishDosage($bangla.val()));
    });
}
