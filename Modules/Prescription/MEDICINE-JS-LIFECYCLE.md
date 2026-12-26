# Prescription Medicine JS lifecycle

এই নথি General Prescription-এর Rx medicine editor-এর জন্য। Entry কোথা থেকে শুরু হয়,
কোন field আসল data রাখে, এবং পরিবর্তনের সময় কোন function দেখতে হবে—সেগুলো এখানে আছে।
Glass Prescription-এর আলাদা form এই editor ব্যবহার করে না।

## 1. Entry ও file ownership

[Core layout](../Core/resources/views/layouts/app.blade.php) থেকে Vite asset আসে।
[`app.js`](../../resources/js/app.js) → [`prescription.js`](../../resources/js/prescription.js)
→ `initializePrescriptionForm()` → `initializePrescriptionMedicines()` এই entry chain।
`#prescription-form` না থাকলে General editor initialize হয় না।

| File | কাজ |
| --- | --- |
| [prescription-medicines.js](../../resources/js/prescription-medicines.js) | Search, medicine row, dose presets, duration, unit |
| [prescription-application-dose.js](../../resources/js/prescription-application-dose.js) | Dosage group, Drop/Gel quantity ও daily-use entry |
| [prescription-instructions.js](../../resources/js/prescription-instructions.js) | Food buttons, instruction search ও inline instruction save |
| [prescription-keyboard.js](../../resources/js/prescription-keyboard.js) | Shortcut ও field-to-field focus |
| [prescription-palette.js](../../resources/js/prescription-palette.js) | Unit picker-এর positioning, trigger keyboard, Escape ও open/close |
| [select2-empty-search.js](../../resources/js/select2-empty-search.js) | Search-এ মিল না পাওয়ার পরই নতুন নাম যোগের অনুমতি |

```mermaid
flowchart TD
    A[app.js → prescription.js] --> B[initializePrescriptionMedicines]
    B --> C[Saved rows → attachRow]
    B --> D[Select2 search ও event binding]
    D --> E[Catalog choice অথবা empty-search manual name]
    E --> F[addMedicine → attachRow]
    C --> G[Frequency / Type / Duration / Instructions]
    F --> G
    G --> H[Named form fields]
    H --> I[Normal form submit → Request → Service]
```

## 2. Blade ও DOM contract

মূল form হলো [`form.blade.php`](resources/views/prescriptions/form.blade.php)-এর
`#prescription-form`। [medicines.blade.php](resources/views/prescriptions/medicines.blade.php) এখন এই ফর্মের ভেতরেই থাকে।

| Selector | ব্যবহার |
| --- | --- |
| `#prescription-rx-section` | ওষুধ সার্চ ও সম্পাদনার অংশ |
| `#prescription-medicine-search` | Medicine বাছাইয়ের unnamed Select2 search |
| `#prescription-medicines` | Medicine row-এর বর্তমান DOM order |
| `#prescription-medicine-template` | নতুন row-এর Blade template; `__INDEX__` replace হয় |
| `.prescription-medicine-row` | একটি medicine-এর সব control ও row state |
| `.prescription-frequency-mode` | Dose preset dropdown for the row's Dose field |
| `#prescription-unit-palette` | Reusable floating Unit choices |

Row markup এক জায়গায়: [`medicine-row.blade.php`](resources/views/prescriptions/medicine-row.blade.php)।
একই partial saved row এবং `<template>`-এর জন্য ব্যবহৃত হয়।

### আসল submitted values

প্রতিটি row-এর নাম `medicines[index][field]`; নিচের নয়টি field server-এ যায়।

| Field | অর্থ |
| --- | --- |
| `product_id` | Catalog medicine ID; manual name হলে blank |
| `medicine_name` | Medicine name; catalog link থাকলে server catalog name ব্যবহার করে |
| `dosage_type` | `PrescriptionMedicine::dosageTypes()` থেকে নির্বাচিত ফর্ম |
| `administration_route` | ব্যবহারকারী নির্বাচিত চোখ বা প্রয়োগপথ |
| `directions_bn` | বাংলায় ডোজ |
| `frequency` | `1+0+1` অথবা application directions-এর মতো মূল Dose text |
| `dose` | UI-এর Unit label; যেমন `টা`, `ফোটা`, `চামচ` |
| `duration` | `5 দিন`, `চলবে` অথবা Custom text |
| `instructions` | সরাসরি লেখা নির্দেশনা বা ক্যাটালগের প্রিসেট |

UI-এর **Dose** label আসলে `frequency` field সম্পাদনা করে; dropdown-এর saved preset একই field-এ কপি হয়।
**Unit** label `dose` field লেখে। Drop/Gel quantity, duration count/unit এবং instruction search
নিজে আলাদা medicine column পাঠায় না; এগুলো উপরের canonical field-গুলো update করে।

## 3. Browser state কোথায় থাকে

`initializePrescriptionMedicines()`-এর state তার closure-এ থাকে; কোনো global Rx store নেই।

| State | কেন দরকার |
| --- | --- |
| `nextIndex` | নতুন input name-এর index; saved index-এর সর্বোচ্চ মানের পর থেকে বাড়ে |
| `rowsByChoice` | Choice ID → matching jQuery rows; আগে থেকে থাকা একাধিক matching row-ও ধরে |
| `optionsByChoice` | Choice ID → Select2 `<option>`; একই option বারবার বানায় না |
| `unitNames` | Preset, loaded ও saved Unit label-এর Set |
| `unitButtons` | Label → current palette button; duplicate button ঠেকায় |
| `$activeUnit` | খোলা Unit palette কোন control-এর জন্য কাজ করছে |
| `unitOptionsRequest`, `unitOptionsLoaded` | একসঙ্গে এক Unit request এবং loaded state |

প্রতি row-এর `choiceId` দিয়ে Select2-এর সঙ্গে সংযোগ রাখা হয়।
Row delete হলে অন্য row-এর index নতুন করে সাজানো হয় না। Save order DOM-এর order থেকে আসে।

Instruction module-এর আলাদা `pendingInstructionWrites` counter এবং selector-এর
`instructionCreateRequest` আছে। Inline save চললে সেই row removal এবং
Prescription submit অপেক্ষা করে; ব্যর্থ হলেও completion handler control আবার চালু করে।

## 4. Page initialize হওয়ার ধাপ

1. `PrescriptionController::formData()` saved/old medicine values ও প্রয়োজনীয় catalog metadata প্রস্তুত করে।
2. Blade saved row render করে; validation failure হলে old input অগ্রাধিকার পায়।
3. `initializePrescriptionMedicines()` DOM handles, Unit palette, instruction manager ও maps তৈরি করে।
4. Saved row-এর input name পড়ে `nextIndex` নির্ধারণ করে এবং প্রতিটিতে `attachRow()` চালায়।
5. `attachRow()` frequency, duration, Unit, instructions, dosage mode, choice link প্রস্তুত করে।
6. Medicine Select2 configure হয়; তারপর selection/row events bind হয়।
7. শেষে `initializePrescriptionKeyboard()` shortcuts ও focus order connect করে।

সেভ করা বাংলা ডোজ ফাঁকা থাকলে পরিচিত ইংরেজি ডোজ থেকে বাংলা দেখায়।
Saved Dose preset মিললে dropdown-এ সেটি দেখা যায়; না মিললে Custom dose দেখায়।

### কোন function কোথা থেকে call হয়

| শুরু | Call flow |
| --- | --- |
| Page ready | `initializePrescriptionForm` → `initializePrescriptionMedicines` |
| Saved row / নতুন row | Saved-row iteration / `addMedicine` → `attachRow` → editors + `registerChoice` |
| Search selection | `select2:select` → `addMedicine` → `.prescription-frequency-value` |
| Dose preset / custom choice | `selectDosePreset` / `selectCustomDose` → `frequency` input → `initializeFrequency` |
| Type change | `changeDosageType` → `initializeFrequency` → `refreshUnitToggle` → `updatePrescriptionDoseType` |
| Duration change | `updateDuration` → duration-value `input` |
| Invalid input | `revealField` |

Maps ও Unit palette-এর state-নির্ভর functions `initializePrescriptionMedicines()` closure-এর ভিতরে থাকে।

## 5. Search থেকে medicine যোগ হওয়া

Medicine search URL Blade-এর `data-url` থেকে আসে: `pharmacy.products.options`, `type=medicine`।
এটি existing Pharmacy catalog পড়ে; Rx editor থেকে নতুন Pharmacy Product তৈরি হয় না।
Search debounce `250 ms`; request-এ `search` ও `page` যায়।

`createEmptySearchGuard()`-এর `begin()` প্রতিটি search/page-এর identity রাখে।
`complete()` শুধু বর্তমান request-এর result গ্রহণ করে; আগের search-এর late response বাদ যায়।
`canCreate()` সত্য হয় যখন **বর্তমান প্রথম page সফলভাবে zero result দিয়েছে এবং আর page নেই**।
ফলে নিচে matching item থাকলে বা request এখনো শেষ না হলে typed name নতুন item হয় না।

`createTag()` eligible name-কে `manual:<name>` choice ID দেয়। Catalog choice-এ actual product ID থাকে।
`select2:select` → search close → `addMedicine()` → প্রথম dose control-এ focus।

## 6. Add, edit ও remove lifecycle

- `addMedicine()` আগে `rowsByChoice` দেখে; একই selected choice থাকলে নতুন row না বানিয়ে সেটিই দেয়।
- নতুন row template থেকে আসে, `nextIndex` বসে, product/name fill হয় এবং list-এর শুরুতে prepend হয়।
- `attachRow()` ডোজ, সময়কাল ও নির্দেশনার ইনপুট প্রস্তুত করে।
- Name সরাসরি বদলালে `detachRenamedMedicine()` → `detachChoice()` চলে; `product_id` ও Generic display clear হয়ে manual হয়।
- `removeRow()` pending instruction save পরীক্ষা করে, Unit palette ও Select2 বন্ধ/destroy করে,
  তারপর choice link এবং row সরায়।
- Search unselect-এ `removeChoice()` matching rows সরানোর চেষ্টা করে।
  Pending save-এর কারণে row থাকলে search choice আবার selected রাখা হয়।

নতুন row উপরে আসে; saved rows-এর input index এবং visible order একই বিষয় নয়।
একটি row-এর input names বদলালে template, validation error IDs ও index parsing একসঙ্গে দেখতে হবে।

নতুন ওষুধ বাছলে `addMedicine()` একবার Pharmacy-র ডিফল্টগুলো বসায়। `dosage_en` যায় `frequency`-তে,
`dosage_bn` যায় `directions_bn`-এ, `duration` যায় `duration`-এ এবং `instruction_bn` যায় `instructions`-এ।
ক্যাটালগে পরে পরিবর্তন হলেও আগের প্রেসক্রিপশনের মান অপরিবর্তিত থাকে।

[prescription-directions.js](../../resources/js/prescription-directions.js) ওষুধের ধরন, পরিমাণ ও দৈনিক ব্যবহার স্পষ্ট থাকলে পরিচিত drop, tablet ও capsule-এর ডোজ বাংলা ও ইংরেজির মধ্যে অনুবাদ করে। সংখ্যার প্রিসেটে শুধু অঙ্কের ভাষা বদলায়। অপরিচিত নির্দেশনার ক্ষেত্রে Dosage (EN) ও Dosage (BN) আলাদাভাবে লেখা যায়। হাতে লেখা অনুবাদ অক্ষত থাকে। ফর্ম ও প্রিন্টে ওষুধের ধরন ও নাম, ইংরেজি ডোজ ও সময়কাল, তারপর বাংলা ডোজ ও নির্দেশনা আলাদা লাইনে থাকে। প্রিন্টে অনুবাদ দেখানো ডেটাবেস পরিবর্তন করে না।

## 7. Type, frequency, duration, food ও Unit

### Tablet / Capsule ও Other

`PrescriptionController::formData()` tenant-এর dose presets ID order-এ আনে।
`medicine-row.blade.php` একই options menu saved ও নতুন row-তে render করে।
Preset click → `selectDosePreset()` → canonical `frequency`; Custom dose-এর text সরাসরি edit হয়।

### Drop ও Gel / Ointment

`initializePrescriptionDosage()` saved Type, catalog dosage অথবা explicit medicine-name token থেকে group নেয়।
Doctor Type বদলাতে পারেন; অচেনা brand name থেকে dosage অনুমান না করে `other` থাকে।
`updatePrescriptionDoseType()` application inputs দেখায়, oral Unit/food/Dose preset লুকায় ও food disable করে।
শুধু Type পাল্টানোর সময় আগের saved directions মুছে দেওয়া হয় না।

Quick field edit হলে `updateApplicationDose()` existing `frequency` লেখে এবং `dose` blank করে:

| Mode | Entry example | `frequency` example |
| --- | --- | --- |
| Drop | Amount `4`, দিনে `4` | `4 drops 4 times daily` |
| Gel | Amount `অল্প`, দিনে `4` | `অল্প করে 4 বার লাগাবেন` |

এগুলো entry-format example; JS medicine-এর clinical amount/times নিজে নির্ধারণ করে না।
`readApplicationDose()` শুধু editor-এর নিজের পরিচিত format থেকে quick inputs restore করে।

### Duration ও instructions

`initializeDuration()` পরিচিত English/Bengali unit restore করে; unmatched text Custom রাখে।
`updateDuration()` count + selected Bengali label লেখে; Continue → `চলবে`; Custom text সরাসরি থাকে।
`displayDurationMode()` প্রয়োজনমতো count hide/disable করে। Duration সরাসরি লেখা যায়।

Food button → `selectInstruction()` → `instructions` → `updateInstructionRow()`।
নির্দেশনার লেখা সরাসরি পরিবর্তন করা যায়।
Instruction search-এও একই empty-search guard চলে। Create URL শুধু অনুমোদিত form-এ থাকে।
Explicit Create choice → AJAX `prescription.options.store`; success হলে সব row-এর local choices update হয়।
Field error input-এর কাছে থাকে; workflow/network message Toastr-এ যায়।

Unit button `dose` field-এর palette খোলে। `renderUnitPalette()` preset/saved labels দেখায়;
`loadUnitOptions()` catalog থেকে paginated extra labels আনে, failure হলে পুনরায় খোলায় retry করা যায়।
Unit select → hidden `dose` update → palette close → Duration focus।

### Unit palette-এর একই operation এক জায়গায়

`createPrescriptionPalette()` থেকে `open`, `close`, `bindToggle`, `update` পাওয়া যায়।
Medicine editor `bindToggle($rows, selector, openPalette)` দিয়ে Unit-এর trigger bind করে।
Click, ArrowUp/Down, Enter/Space, প্রথম selected choice focus এবং Escape-এর নিয়ম একবারই লেখা আছে।
`closeOnEscape()` menu বন্ধ করে opener-এ focus দেয়; `closeOutside()` বাইরের click/focus-এ menu বন্ধ করে।
Dose preset-গুলো row-এর Bootstrap dropdown ব্যবহার করে; এই palette helper-এর অংশ নয়।

## 8. সরাসরি সম্পাদনা

ওষুধের নাম, ডোজ বা সময়কাল বদলাতে প্যাডের একই সারিতে লিখুন। সার্চ খুললে `closeMedicineControls()` অন্য খোলা সিলেক্ট ও ইউনিট তালিকা বন্ধ করে।

## 9. Keyboard flow

| Key / action | ফল |
| --- | --- |
| `F2` / `Alt+M` | Rx খুলে medicine search focus |
| `F4` | Active row-এর Unit palette; application mode হলে প্রথম quantity field |
| `F8` | সার্চ বন্ধ করে Save বাটনে ফোকাস নেয়। সেভ করতে আলাদা করে বাটন চাপুন। |
| Medicine name / Type-এ `Enter` | প্রথম applicable dose input |
| Dose text-এ `Enter` / forward `Tab` | Duration, বাংলা ডোজ ও নির্দেশনা |
| Dose text-এ `ArrowDown` | Preset dropdown focus; preset বাছলে Dose field update হয় |
| Unit palette-এ arrows, `Home`, `End` | Visible enabled choice navigation |
| Food button select | Instruction বসিয়ে Unit focus |
| Drop/Gel quantity-এ `Enter` | Times → Duration count → Duration unit → instruction search |

Food buttons-এ Left/Right/Home/End কাজ করে; forward Tab Unit-এ যায়।
Dose dropdown-এর Arrow/Enter/Space keys Bootstrap-এর native menu behavior ব্যবহার করে।
Unit palette-এ Escape menu বন্ধ করে focus ফেরায়।
Shortcut handler অন্য modal open থাকলে কাজ করে না; modified Enter/IME typing বাধা দেয় না।

## 10. Submit থেকে server save

Medicine rows normal `#prescription-form` submit-এর অংশ; Rx medicine save-এর জন্য আলাদা AJAX endpoint নেই।
Inline instruction catalog creation-এর AJAX request এই form submission থেকে আলাদা।
Native input constraints এবং pending-save guard immediate feedback দেয়; final authority server।
[app.js](../../resources/js/app.js)-এর shared submit guard duplicate in-flight form submit ঠেকায়।

[PrescriptionRequest](app/Http/Requests/PrescriptionRequest.php) medicine array/fields, Type ও catalog ID validate করে।
[PrescriptionController::store()](app/Http/Controllers/PrescriptionController.php) →
[BaseController::saveData()](../Core/app/Http/Controllers/BaseController.php) →
[PrescriptionService::save()](app/Services/PrescriptionService.php) transaction চালায়।
Service fresh authorization, branch Patient/Doctor ও Medicine catalog link পরীক্ষা করে,
header save করে এবং submitted order-এ medicine rows replace করে। `ordering` server নির্ধারণ করে।
সফল write-এর পরে view permission থাকলে show/print page-এ redirect হয়; অন্যথায় normal list redirect থাকে।

## 11. Function reference ও change guide

| কাজ | আগে যে functions দেখবেন |
| --- | --- |
| Row lifecycle | `addMedicine`, `attachRow`, `removeRow`, `removeChoice` |
| Selection state | `registerChoice`, `detachChoice`, `selectChoice`, `deselectChoice`, `syncSearchChecks` |
| Search display | `medicineResult`, Select2 `createTag`/`data`/`processResults` |
| Dose | `initializeFrequency`, `selectDosePreset`, `selectCustomDose` |
| Duration | `initializeDuration`, `displayDurationMode`, `updateDuration` |
| Application | `dosageGroup`, `applicationType`, `readApplicationDose`, `updateApplicationDose`, `updatePrescriptionDoseType` |
| Focus | `revealField`, `.prescription-frequency-value` |
| Unit palette | `refreshUnitToggle`, `appendUnitChoice`, `renderUnitPalette`, `loadUnitOptions`, `openUnitPalette`, `closeUnitPalette`, `selectUnit` |
| Instruction | `initializeRow`, `initializeInstructionSearch`, `selectInstruction`, `createInstruction`, `updateInstructionRow` |
| Instruction failure/pending | `showInstructionFailure`, `clearInstructionError`, `finishInstructionSave`, `preventWhileSaving`, `canRemoveRow` |
| Search eligibility | `setTerm`, `begin`, `complete`, `canCreate`, `bindSearch` |
| Keyboard | `initializePrescriptionKeyboard` |
| Name/type events | `closeMedicineControls`, `detachRenamedMedicine`, `changeDosageType` |

- Layout/field change: `medicine-row.blade.php` ও `medicines.blade.php`; selector ও `form` binding বজায় রাখুন।
- Dose format change: application/frequency functions-এর সঙ্গে saved-text restore দেখুন।
- নতুন persisted field: Blade → `PrescriptionRequest` → `PrescriptionService::medicineRows()` →
  [PrescriptionMedicine](app/Models/PrescriptionMedicine.php) এবং প্রয়োজনীয় migration একসঙ্গে পরিবর্তন করুন।
- নতুন shortcut: `prescription-keyboard.js`; normal Enter/Tab, Type override ও F8 focus মিলিয়ে দেখুন।
- Search change: `select2-empty-search.js`-এর current-request/zero-match নিয়ম বজায় রাখুন।
- UI hide/show: `[hidden]` control-এর ওপর Bootstrap display utility বসালে hiding override হচ্ছে কি না দেখুন।
- Verification: source JS syntax, `npm run build`, existing saved Rx restore, manual search, Type/duration,
  keyboard ও failed instruction save recovery দেখুন; এর জন্য নতুন business record save প্রয়োজন নেই।
