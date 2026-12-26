# Prescription Module

এই module-এ **General Prescription** ও **Glass Prescription** দুটি আলাদা CRUD আছে।
Prescription Dose ও Prescription Option-এর tenant-wide catalog CRUD-ও আছে।
দুটি একই module-এর menu, tenant context ও print layout ব্যবহার করে; তাদের form এবং সংরক্ষণের কাজ আলাদা।
পুরো project-এর নিয়মের জন্য [AGENTS.md](../../AGENTS.md) ও [ARCHITECTURE.md](../../ARCHITECTURE.md) দেখুন।
Medicine entry-এর function ও event ধরে বিস্তারিত প্রবাহ: [Medicine JS Lifecycle](MEDICINE-JS-LIFECYCLE.md)।

## কোন URL-এ কী আছে

| URL | কাজ |
| --- | --- |
| `/prescription` | আজকের সংখ্যা, সর্বশেষ ছয়টি General/Glass prescription ও অনুমতিভিত্তিক New বাটন |
| `/prescription/prescriptions` | General Prescription তালিকা ও CRUD |
| `/prescription/glass-prescriptions` | Glass Prescription তালিকা ও CRUD |
| `/prescription/options` | Clinical preset, medicine unit ও instruction-এর inline CRUD |
| `/prescription/prescription-dose` | Dose preset-এর সাধারণ CRUD |
| `/prescription/settings` | Feature, optional section, Rx number ও print settings |

সব route [routes/web.php](routes/web.php)-তে আছে। সাধারণ middleware ওই group-এ দেওয়া আছে।
Dashboard এবং দুই prescription CRUD-এ selected branch প্রয়োজন; prescription options, dose presets ও settings tenant-wide।

## CRUD-এর মূল প্রবাহ

```text
Route → Resource Request → Resource Controller → Core BaseController → Model
General aggregate save → PrescriptionService → Prescription + PrescriptionMedicine
Glass save            → BaseController → GlassPrescription
```

Controller-এর `index()` shared `listData()` এবং `store()` shared `saveData()` ব্যবহার করে।
Core [BaseController](../Core/app/Http/Controllers/BaseController.php) সাধারণ create/edit/destroy, authorization ও redirect সামলায়।
Resource Request-গুলো Core [BaseRequest](../Core/app/Http/Requests/BaseRequest.php) অনুসরণ করে।
General-এর header ও medicine একসঙ্গে সংরক্ষণ করতে service আছে; Glass-এর আলাদা aggregate service নেই।

Show/print-এ Patient ও Doctor সরাসরি Eloquent model এবং medicine rows Collection হিসেবে Blade-এ যায়।
Blade `->` দিয়ে field পড়ে; `only()`/`toArray()` করে অনুলিপি তৈরি করা হয় না। প্রয়োজনীয় relations আগে eager load হয়।
Medicine-এর Generic সরাসরি `PrescriptionMedicine::generic()` relation-এ পাওয়া যায়।
Show action clinical JSON-কে native object cast-এ পড়ে; তার print formatting থাকে `prints`-এর Blade partial-এ।
`Setting::values()`-এর config তার স্বাভাবিক array-ই থাকে।
Section enable/disable অনুযায়ী data Controller-এ প্রস্তুত হয়; Blade শুধু উপস্থিত data দেখায়।

## গুরুত্বপূর্ণ PHP ও Blade ফাইল

| ফাইল | দায়িত্ব |
| --- | --- |
| [PrescriptionController](app/Http/Controllers/PrescriptionController.php) | General form/list/show-এর data প্রস্তুত এবং shared CRUD-এ delegation |
| [PrescriptionRequest](app/Http/Requests/PrescriptionRequest.php) | General header, clinical details ও medicine payload validation |
| [Prescription](app/Models/Prescription.php) | Header fields, casts, Patient/Doctor/Medicine relations ও query metadata |
| [PrescriptionMedicine](app/Models/PrescriptionMedicine.php) | প্রতিটি Rx medicine-এর তথ্য, Product relation ও dosage group |
| [PrescriptionService](app/Services/PrescriptionService.php) | Transaction, fresh permission check, branch checks এবং header/medicine persistence |
| [GlassPrescriptionController](app/Http/Controllers/GlassPrescriptionController.php) | Glass CRUD এবং form/show data |
| [GlassPrescriptionRequest](app/Http/Requests/GlassPrescriptionRequest.php) | Glass values, Patient/Doctor ও optional field validation |
| [GlassPrescription](app/Models/GlassPrescription.php) | Right/Left DV/NV values, PD, lens options ও relations |
| [PrescriptionPolicy](app/Policies/PrescriptionPolicy.php) | Shared CRUD authority-এর সঙ্গে Doctor update ownership check |
| [PrescriptionServiceProvider](app/Providers/PrescriptionServiceProvider.php) | Routes/views, composers, Rx pattern validation ও created event registration |
| [PrescriptionDoseController](app/Http/Controllers/PrescriptionDoseController.php) | Dose preset-এর standard CRUD delegation |
| [PrescriptionDose](app/Models/PrescriptionDose.php) | Tenant-wide Dose catalog এবং query contract |
| [PrescriptionDoseRequest](app/Http/Requests/PrescriptionDoseRequest.php) | Dose নাম validation |
| [General views](resources/views/prescriptions) | `index`, shared `form`, `show` ও inline editor |
| [Glass views](resources/views/glass-prescriptions) | Glass-এর নিজস্ব `index`, shared `form` ও `show` |

## কোন table-এ কোন data

| Tenant table | তথ্য |
| --- | --- |
| `prescriptions` | General header, Patient/Doctor, clinical text/JSON এবং follow-up |
| `prescription_medicines` | `prescription_id` অনুযায়ী ordered medicine rows |
| `glass_prescriptions` | Glass header ও দুই চোখের DV/NV values |
| `prescription_options` | `section`, ইংরেজি `name`, ঐচ্ছিক বাংলা `name_bn` ও `ordering` অনুযায়ী টেন্যান্টের নিজস্ব তালিকা |
| `prescription_doses` | Prescription medicine-এর tenant-wide dose presets |

General ও Glass branch-scoped; module [BaseModel](app/Models/BaseModel.php) native tenant connection ব্যবহার করে।
Medicine row-এ optional `product_id` এবং `medicine_name` snapshot থাকে। হাতে লেখা medicine-এ Product link থাকে না।
Schema-এর মূল ও পরবর্তী পরিবর্তনগুলো [database/migrations](database/migrations)-এ আছে।
Settings module-এর আলাদা prescription table নেই; Core `Setting`-এর `prescription` group-এ থাকে।

## General Prescription save হলে

1. [form.blade.php](resources/views/prescriptions/form.blade.php)-এ বামে ক্লিনিক্যাল তথ্য, ডানে Treatment Plan এবং Rx থাকে।
2. Controller edit-এর saved medicine এবং সংশ্লিষ্ট Product/Generic/Dosage data প্রস্তুত করে।
3. প্যাডেই সারি যোগ, সম্পাদনা ও বাদ দেওয়া যায়। ✓ সারি গুটিয়ে দেখায়। Save চাপলে ফর্ম জমা হয়।
   C/C, O/E, Investigations, Diagnosis ও Advice-এ নতুন selection শেষে যোগ হয়, তাই preview ও saved order প্রথমে যোগ করা item আগে দেখায়।
4. Submit হলে `PrescriptionRequest` বর্তমান settings এবং branch অনুযায়ী payload যাচাই করে।
5. `PrescriptionService::save()` tenant transaction-এ permission এবং নির্বাচিত Patient/Doctor আবার যাচাই করে।
6. Catalog-linked medicine-এর নাম Product থেকে নেয়; manual medicine-এর entered name নেয়।
7. সরাসরি নির্বাচিত ফলো-আপ তারিখ ও অন্যান্য তথ্য সেভ হয়। ওষুধের সারিগুলো ফর্মের ক্রমে সংরক্ষিত হয়।
8. View permission থাকলে save-এর পরে General show/print page-এ যায়; failure-এ input ও field errors ফেরত আসে।

General create-এ `?copy=<id>` থাকলে অনুমোদিত source থেকে শুধু Doctor নেওয়া হয়।
Doctor account দিয়ে login করলে নিজের Doctor selection Request-এও নির্ধারিত হয়।

## Glass Prescription save হলে

Glass-এর [form](resources/views/glass-prescriptions/form.blade.php) General-এর Rx medicine editor ব্যবহার করে না।
`GlassPrescriptionRequest` validated values পাঠায় এবং BaseController সরাসরি `GlassPrescription` save করে।
Right/Left Sphere, Cylinder, Axis, Acuity-এর DV/NV values নিজস্ব table-এ থাকে।
PD, disclaimer ও lens options settings অনুযায়ী form/request-এ নিয়ন্ত্রিত হয়।
Glass show [print layout](resources/views/prints/layout.blade.php) ব্যবহার করে, content নিজস্ব view-তে থাকে।

## ফর্মের তথ্য কোথায় যায়

মূল ফর্মের আইডি `prescription-form`। Treatment Plan ও Surgery / OT Advice আলাদা ফিল্ডে থাকে।
Select2 search এবং suggestion button নিজেরা prescription-এর saved payload নয়।

| Field/name | সংরক্ষিত অর্থ |
| --- | --- |
| `patient_id`, `doctor_id`, `prescription_date` | Header identity |
| `chief_complaints`, `examination`, `diagnosis`, `investigations`, `advice` | নির্বাচিত নাম বা text |
| `section_details[section][index]` | প্রতিটি আইটেমের `name`, Advice-এর `name_bn` এবং Investigations-এর `eye`। পুরোনো আইটেমের সময়কাল ও নোট সংরক্ষিত থাকে। |
| `examination_details[...]` | VA, BCVA, IOP ও RBS। `blood_pressure` থেকে systolic ও diastolic আলাদা করা হয়। |
| `medicines[index][...]` | ওষুধ, ধরন, প্রয়োগপথ, ডোজ, ইউনিট, সময়কাল, বাংলা ডোজ ও নির্দেশনা |
| `treatment_title`, `treatment_value`, `surgery_advice` | চিকিৎসা পরিকল্পনার শিরোনাম, বিবরণ ও আলাদা অস্ত্রোপচারের পরামর্শ |
| `follow_up_date` | পরবর্তী ফলো-আপের তারিখ |

পুরোনো প্রেসক্রিপশন এডিট করলে আগের ইতিহাস, অতিরিক্ত মাপ ও ফলো-আপ নোট সংরক্ষিত থাকে। তারিখ পরিবর্তন করলে আগের ফলো-আপের সময়সীমা সরিয়ে দেওয়া হয়।

General prescription save সাধারণ HTML form submission। Preset/medicine-instruction তৈরি আলাদা authorized AJAX operation।
[Pharmacy Medicine](../Pharmacy/resources/views/products/form.blade.php)-এর Duration, Dosage (EN), Dosage (BN) ও Instruction (BN) নতুন ওষুধ নির্বাচনের সময় একবার কপি হয়।
`+ Custom Medicine` চাপলে সম্পাদনাযোগ্য Eye Drop সারি খোলে। ওষুধের নাম লিখতে হয়। পুরোনো প্রেসক্রিপশন খুললে আগের ডোজ ও নির্দেশনাই থাকে।

### ডিফল্ট অপশন

টেন্যান্ট মাইগ্রেশনে একবার ৯টি C/C, ২৬টি O/E, ১১টি Dx ও ৫টি Advice যোগ হয়। একই ইংরেজি নামের অপশন থাকলে তার ক্রম ও আগের অনুবাদ রাখা হয়। পরবর্তী সময়ে `/prescription/options` থেকে তালিকা বদলানো যায়। বাংলা ও ইংরেজি দুই নামেই খোঁজা যায়।

O/E এডিটে চোখ ও অংশের নাম আলাদা লেবেলে থাকে। Advice-এর দুই ভাষার লেখা এবং টেস্টের জন্য বাছাই করা চোখ প্রেসক্রিপশনের সঙ্গে সেভ হয়। টেস্টের নাম, ক্যাটাগরি ও এক বা দুই চোখের রেট Hospital-এর তালিকা থেকে আসে। নতুন টেস্টে প্রাথমিকভাবে BE/OU দেখায়। পুরোনো টেস্টে চোখ উল্লেখ না থাকলে সেই ঘর খালি থাকে।

## Prescription-এর ১৩টি JS ফাইল

Root [app.js](../../resources/js/app.js) থেকে [prescription.js](../../resources/js/prescription.js) load হয়।
সব ফাইল ESM এবং একই [jquery.js](../../resources/js/jquery.js) instance ব্যবহার করে।

| JS ফাইল | দায়িত্ব |
| --- | --- |
| [prescription.js](../../resources/js/prescription.js) | ফর্ম চালু করা, ইনলাইন সম্পাদনা ও ভুল ইনপুট দেখানো |
| [prescription-directions.js](../../resources/js/prescription-directions.js) | পরিচিত ইংরেজি ডোজের বাংলা অনুবাদ এবং হাতে লেখা বাংলা সংরক্ষণ |
| [prescription-medicines.js](../../resources/js/prescription-medicines.js) | Rx search, add/remove, saved rows, dose preset/unit/duration ও সারি নিশ্চিত করা |
| [prescription-application-dose.js](../../resources/js/prescription-application-dose.js) | Medicine অনুযায়ী dosage group, Drop/Gel controls ও existing frequency text |
| [prescription-keyboard.js](../../resources/js/prescription-keyboard.js) | F2/F4/F8, Enter navigation এবং palette keyboard movement |
| [prescription-instructions.js](../../resources/js/prescription-instructions.js) | Food instruction, instruction search/create, badge ও pending-save state |
| [prescription-picker.js](../../resources/js/prescription-picker.js) | Clinical preset ও Investigation picker-এর একই selection/search operation |
| [prescription-clinical-items.js](../../resources/js/prescription-clinical-items.js) | নির্বাচিত আইটেমের নাম সম্পাদনা ও সারি সরানো |
| [prescription-examination.js](../../resources/js/prescription-examination.js) | সার্চ থেকে মাপ বেছে ইনপুট দেখানো |
| [prescription-palette.js](../../resources/js/prescription-palette.js) | Unit picker-এর positioning, trigger keyboard, Escape ও open/close operation |
| [prescription-print.js](../../resources/js/prescription-print.js) | Patient ID barcode এবং print paper/margin CSS rules প্রয়োগ |
| [prescription-settings.js](../../resources/js/prescription-settings.js) | General/Glass Custom paper dimensions দেখানো এবং input enable/disable |

### General form-এর initialization order

`prescription.js` form উপস্থিত থাকলে নিচের ক্রমে কাজ করে:

1. `initializePrescriptionPickers()` — clinical ও investigation selection প্রস্তুত করে।
2. `initializePrescriptionMedicines()` ওষুধের সারি, সার্চ এবং শর্টকাট প্রস্তুত করে।
3. `initializeEntries()` মাপ, অস্ত্রোপচারের পরামর্শ ও ফলো-আপ তারিখের বোতামগুলো সক্রিয় করে।
4. `initializePrescriptionClinicalItems()` — clinical item-এর নাম পুনরুদ্ধার করে।
5. `initializePrescriptionExamination()` — optional measurement controls bind করে।
6. `initializeHeaderSearches()` সার্চের ইঙ্গিত রাখে।
7. `revealField()` ভুল ইনপুটের সারি খুলে দেখায়।

Print ও Settings scripts নিজের document-ready handler-এ তাদের page-এর controls খুঁজে কাজ করে।
Medicine-এর search result থেকে row এবং submitted fields তৈরির বিস্তারিত [Medicine JS Lifecycle](MEDICINE-JS-LIFECYCLE.md)-এ আছে।
Dose CRUD-এর route, permission, persistence এবং medicine picker-এর data flow [CRUD.md](CRUD.md)-এ আছে।

### Event code পড়ার নিয়ম

প্রতিটি editor-এ imports ও প্রয়োজনীয় state আগে, কাজের named functions পরে, এবং ছোট jQuery event bindings শেষে রাখা হয়।
একই আচরণ একবার লেখা হয়; Dose preset ও Unit-এর আলাদা value/focus rule থাকে medicine editor-এ।
`createPrescriptionPalette().bindToggle()` শুধু Unit picker-এর click/arrow/Escape operation চালায়;
Dose preset-এর জন্য Bootstrap dropdown ব্যবহৃত হয়।
এখানে কোনো medicine/resource type দেখে shared behavior বদলানো হয় না।

| কাজ | Function |
| --- | --- |
| Rx সারি নিশ্চিত করা বা ভুল ইনপুট দেখানো | `confirmMedicine`, `revealField` |
| Dose preset বা custom direction | `selectDosePreset`, `selectCustomDose`, `initializeFrequency` |
| Unit, manual medicine name ও dosage group বদলানো | `selectUnit`, `detachRenamedMedicine`, `changeDosageType` |
| Food/Unit choices-এর একই arrow/Home/End movement | `moveChoiceFocus` |
| ডোজ থেকে Duration, Food থেকে Unit | `moveFromFrequency`, `moveFromFood` |
| Preset search request ও save result | `transportSearch`, `presetSaved`, `presetFailed` |
| Instruction save শেষে controls ও focus ফেরানো | `finishInstructionSave` |
| V/A, IOP, BP ও RBS | `initializePrescriptionExamination` |
| Print ও custom paper initialization | `initializePrescriptionPrint`, `initializePrescriptionPaperSettings` |

Search-এর latest-response guard, inline save চলাকালীন lock এবং native plugin state প্রয়োজনীয় workflow guard।
এগুলো server validation-এর অনুলিপি নয়। বারকোড, Select2, Flatpickr, Popper ও CSSOM-এর নিজস্ব API প্রয়োজন অনুযায়ী ব্যবহার হয়;
DOM নির্বাচন, পরিবর্তন ও events jQuery-তেই থাকে।

### JS পরিবর্তনের নিয়ম

- Existing ESM ও jQuery pattern ব্যবহার করুন; field-এর কাজ তার নিজস্ব handler-এ রাখুন।
- প্রতিটি named function-এর আগে ১–২ লাইনে তার উদ্দেশ্য লিখুন; function ও variable-এর নাম কাজ বোঝাবে।
- একই কাজের handler এক জায়গায় রাখুন; ভিন্ন resource-এর কাজ condition দিয়ে জোর করে share করবেন না।
- Field validation-এর মূল দায়িত্ব Request-এর; browser-এ অপ্রয়োজনীয় দ্বিতীয় validation যোগ করবেন না।
- Current search, duplicate selection ও pending save-এর state guards বজায় রাখুন—এগুলো editor-এর lifecycle সামলায়।

## Catalog, Patient ও Doctor-এর সীমানা

- Medicine ও Generic/Dosage metadata আসে Pharmacy-এর existing Product relations থেকে; Prescription stock বা sales post করে না।
- Investigation আসে Hospital catalog থেকে; prescription selection কোনো Patient Investigation invoice তৈরি করে না।
- বাকি clinical নাম, medicine unit ও instruction থাকে `prescription_options`-এ; [Option Controller](app/Http/Controllers/PrescriptionOptionController.php) সাধারণ inline CRUD ব্যবহার করে।
- মিল থাকা search result থাকলে নতুন নাম তৈরির সুযোগ দেওয়া হয় না; সফল empty search-এর পরে manual entry/create পাওয়া যায়।
- Patient ও Doctor Hospital-এর records; নির্বাচিত branch এবং permission checks বজায় থাকে।
- New Patient modal Hospital-এর existing route/service ব্যবহার করে; Prescription নিজের service থেকে Hospital table লেখে না।

## Settings, Rx number ও print

[SettingController](app/Http/Controllers/SettingController.php), [SettingRequest](app/Http/Requests/SettingRequest.php) ও [settings view](resources/views/settings/index.blade.php) settings page পরিচালনা করে।
Defaults ও validation-এর সংজ্ঞা [config/settings.php](../../config/settings.php)-তে আছে।

- General/Glass আলাদাভাবে enable/disable করা যায়; model-এর `isCrudEnabled()` shared authorization pipeline-এ ব্যবহৃত হয়।
- General ফর্মের বাম পাশের আটটি সেকশন, Treatment Plan ও Rx আলাদাভাবে চালু বা বন্ধ করা যায়। V/A, IOP, BP ও RBS একসঙ্গে একটি সুইচে থাকে। O/E-এর সুইচ আলাদা।
- General Prescription · Chamber Footer-এ Old Chamber ও New Chamber-এর নাম, ফোন, ঠিকানা ও সময়সূচি এবং একটি ওয়েবসাইট ও ইমেইল রাখা যায়। প্রতিটি সময়সূচি আলাদা লাইনে লিখুন। একই হাসপাতালের সব General Prescription-এ এই তথ্য ব্যবহার হয়। Print Chamber Footer বন্ধ করলে বা Pre-Printed Paper Mode চালু করলে ফুটার লুকানো থাকে।
- বন্ধ সেকশন ফর্ম ও প্রিন্টে দেখা যায় না। অন্য তথ্য এডিট করলে ওই সেকশনের সংরক্ষিত তথ্য অক্ষত থাকে। History সুইচ পুরোনো প্রেসক্রিপশনের প্রিন্টে প্রযোজ্য।
- Glass-এর PD, disclaimer ও lens options-এর সুইচ আলাদা।
- দুইটির A4/A5/Custom paper, header এবং top/right/bottom/left margin আলাদা।
- Default pattern General-এর `RX-{SEQ:6}` এবং Glass-এর `GL-{SEQ:6}`।
- [RxNumberService](app/Services/RxNumberService.php) created event-এ নতুন record-এর primary ID থেকে sequence অংশ বসায়; পুরোনো Rx number edit-এ পাল্টায় না।
- [RxNumberPattern](app/Validation/RxNumberPattern.php) supported sequence/date/branch tokens যাচাই করে।
- [PrintComposer](app/View/Composers/PrintComposer.php) কাগজের মাপ, মার্জিন, লোগো ও প্রতিষ্ঠানের তথ্য দেয়।
- General প্যাডের [লেআউট](resources/views/prints/consultation.blade.php) ও [বিষয়বস্তু](resources/views/prescriptions/show.blade.php) আলাদা। Glass-এর [লেআউট](resources/views/prints/layout.blade.php) আগের মতোই আছে।
- Pre-Printed Paper Mode-এ হেডার লুকানো যায়। Save Padding শুধু বর্তমান ব্রাউজারে শাখা, ডাক্তার ও কাগজের মাপ অনুযায়ী মোড ও ফাঁকা জায়গার পরিমাণ রাখে।
- হাসপাতাল ও অ্যাপয়েন্টমেন্ট দেখার অনুমতি থাকলে Chamber Queue সংশ্লিষ্ট ডাক্তারের অ্যাপয়েন্টমেন্ট তালিকা খোলে। একই শাখা, রোগী, ডাক্তার ও তারিখে একটি অ্যাপয়েন্টমেন্ট মিললে সিরিয়াল দেখায়।
- Switch to Pad 2 অনুমোদিত প্রেসক্রিপশন থেকে রোগী, ডাক্তার ও তারিখ নিয়ে Glass Rx ফর্ম খোলে। Save চাপলে নতুন রেকর্ড তৈরি হয়।

Clinical name/duration-এর একই rendering থাকে [clinical-lines](resources/views/prints/clinical-lines.blade.php)-এ;
[History](resources/views/prints/history.blade.php), [Examination](resources/views/prints/examination.blade.php) ও
[Follow-up](resources/views/prints/follow-up.blade.php) তাদের নিজস্ব display সামলায়।
সব style root [app.css](../../resources/css/app.css)-তে; Bootstrap দিয়ে একই কাজ হলে দ্বিতীয় custom style যোগ করবেন না।

## পরিবর্তন করার আগে কোথা থেকে শুরু করবেন

| প্রয়োজন | প্রথমে দেখুন |
| --- | --- |
| Rx medicine add/edit/dose flow | `prescription-medicines.js`, `medicine-row.blade.php`, lifecycle guide |
| Clinical preset selection | `prescription-picker.js`, `picker.blade.php`, `PrescriptionOption` |
| Clinical item | `prescription-clinical-items.js` |
| Save/validation বা missing persisted value | সংশ্লিষ্ট Request, General হলে `PrescriptionService` |
| Header/barcode/signature বা page size | `prints/layout.blade.php`, `PrintComposer`, `prescription-print.js` |
| Feature visibility/default | `SettingRequest`, `config/settings.php`, সংশ্লিষ্ট form/request |
| Dashboard/menu | `DashboardController`, `MenuComposer`, [menu partial](resources/views/partials/menu.blade.php) |

নতুন field হলে তার Blade `name`, Request rule, model fillable/cast এবং persistence path একসঙ্গে মিলিয়ে দেখুন।
ফর্মের পুরোনো মান এবং disabled/hidden input-এর submission আচরণ বজায় রাখুন।
একই operation সত্যিই একই হলে share করুন; resource/type দেখে আলাদা কাজ বেছে নেওয়া generic dispatcher বানাবেন না।
Database migration browser request-এ চালাবেন না; deployment-এর tenant migration command [DEPLOYMENT.md](../../DEPLOYMENT.md)-তে আছে।
