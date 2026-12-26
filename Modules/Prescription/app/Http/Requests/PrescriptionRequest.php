<?php

namespace Modules\Prescription\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Core\Http\Requests\BaseRequest;
use Modules\Core\Models\Setting;
use Modules\Hospital\Models\Doctor;
use Modules\Prescription\Models\Prescription;
use Modules\Prescription\Models\PrescriptionMedicine;

class PrescriptionRequest extends BaseRequest
{
    protected bool $partialUpdates = false;

    protected function prepareForValidation(): void
    {
        $actor = $this->user('web');
        if ($actor instanceof Doctor) {
            $this->merge(['doctor_id' => $actor->getKey()]);
        }

        $this->mergeIfMissing(['medicines' => []]);

        $sectionDetails = $this->input('section_details') ?? [];
        if (is_array($sectionDetails)) {
            $this->merge(['section_details' => $sectionDetails + [
                'chief_complaints' => [],
                'examination' => [],
                'diagnosis' => [],
                'investigations' => [],
                'advice' => [],
            ]]);
        }

        // The pad uses one BP field, but saved prescriptions store the two values separately.
        $examination = $this->input('examination_details', []);
        if ($this->has('blood_pressure') && is_array($examination)) {
            $pressure = $this->input('blood_pressure');
            $parts = is_string($pressure) ? explode('/', $pressure, 2) : [];
            $examination['bp_systolic'] = filled($parts[0] ?? null) ? trim($parts[0]) : null;
            $examination['bp_diastolic'] = filled($parts[1] ?? null) ? trim($parts[1]) : null;
            $this->merge(['examination_details' => $examination]);
        }
    }

    public function rules(): array
    {
        $branchId = (int) $this->attributes->get('branch_id', 0);
        $settings = Setting::values('prescription');

        return [
            'patient_id' => ['bail', 'required', 'integer', $this->existsIn('patients')->where('branch_id', $branchId)],
            'doctor_id' => ['bail', 'required', 'integer', $this->existsIn('doctors')->where('branch_id', $branchId)],
            'prescription_date' => ['required', 'date_format:Y-m-d'],
            'chief_complaints' => [Rule::excludeIf(! $settings['general_chief_complaints_enabled']), 'nullable', 'string', 'max:5000'],
            'examination' => [Rule::excludeIf(! $settings['general_examination_enabled']), 'nullable', 'string', 'max:5000'],
            'examination_details' => [
                Rule::excludeIf(! $settings['general_measurements_enabled']),
                Rule::array(['bcva_od', 'bcva_os', 'rbs', 'bp_systolic', 'bp_diastolic', 'visual_acuity', 'iop']),
            ],
            'examination_details.bcva_od' => ['nullable', 'string', 'max:50'],
            'examination_details.bcva_os' => ['nullable', 'string', 'max:50'],
            'examination_details.rbs' => ['nullable', 'string', 'max:50'],
            'examination_details.bp_systolic' => ['nullable', 'string', 'max:50'],
            'examination_details.bp_diastolic' => ['nullable', 'string', 'max:50'],
            'examination_details.visual_acuity' => [Rule::array(['od_without_glasses', 'os_without_glasses'])],
            'examination_details.visual_acuity.od_without_glasses' => ['nullable', 'string', 'max:50'],
            'examination_details.visual_acuity.os_without_glasses' => ['nullable', 'string', 'max:50'],
            'examination_details.iop' => [Rule::array(['od', 'os'])],
            'examination_details.iop.od' => ['nullable', 'string', 'max:50'],
            'examination_details.iop.os' => ['nullable', 'string', 'max:50'],
            'diagnosis' => [Rule::excludeIf(! $settings['general_diagnosis_enabled']), 'nullable', 'string', 'max:5000'],
            'investigations' => [Rule::excludeIf(! $settings['general_investigations_enabled']), 'nullable', 'string', 'max:5000'],
            'advice' => [Rule::excludeIf(! $settings['general_advice_enabled']), 'nullable', 'string', 'max:5000'],
            'surgery_advice' => [Rule::excludeIf(! $settings['general_surgery_advice_enabled']), 'nullable', 'string', 'max:5000'],
            'treatment_title' => [Rule::excludeIf(! $settings['general_treatment_plan_enabled']), 'nullable', 'string', 'max:255'],
            'treatment_value' => [Rule::excludeIf(! $settings['general_treatment_plan_enabled']), 'nullable', 'string', 'max:5000'],
            'follow_up_date' => [
                Rule::excludeIf(! $settings['general_follow_up_enabled']),
                'nullable', 'date_format:Y-m-d', 'after_or_equal:prescription_date',
            ],
            'section_details' => [
                'nullable',
                Rule::array(['chief_complaints', 'examination', 'diagnosis', 'investigations', 'advice']),
            ],
            'section_details.chief_complaints' => [Rule::excludeIf(! $settings['general_chief_complaints_enabled']), 'array', 'max:100'],
            'section_details.examination' => [Rule::excludeIf(! $settings['general_examination_enabled']), 'array', 'max:100'],
            'section_details.diagnosis' => [Rule::excludeIf(! $settings['general_diagnosis_enabled']), 'array', 'max:100'],
            'section_details.investigations' => [Rule::excludeIf(! $settings['general_investigations_enabled']), 'array', 'max:100'],
            'section_details.advice' => [Rule::excludeIf(! $settings['general_advice_enabled']), 'array', 'max:100'],
            'section_details.chief_complaints.*' => ['array:name,duration,duration_unit,notes'],
            'section_details.examination.*' => ['array:name,duration,duration_unit,notes'],
            'section_details.diagnosis.*' => ['array:name,duration,duration_unit,notes'],
            'section_details.advice.*' => ['array:name,name_bn,duration,duration_unit,notes'],
            'section_details.advice.*.name_bn' => ['nullable', 'string', 'max:255'],
            'section_details.investigations.*' => ['array:name,eye,duration,duration_unit,notes'],
            'section_details.investigations.*.eye' => ['nullable', Rule::in(Prescription::INVESTIGATION_EYES)],
            'section_details.*.*.name' => ['required', 'string', 'max:255'],
            'section_details.*.*.duration' => ['nullable', 'string', 'max:30'],
            'section_details.*.*.duration_unit' => [
                'nullable',
                Rule::in(['hours', 'days', 'weeks', 'months', 'years', 'long_ago']),
            ],
            'section_details.*.*.notes' => ['nullable', 'string', 'max:1000'],
            'medicines' => [Rule::excludeIf(! $settings['general_medicines_enabled']), 'array', 'max:100'],
            'medicines.*' => ['array:product_id,medicine_name,dosage_type,administration_route,dose,frequency,duration,directions_bn,instructions'],
            // PrescriptionService checks catalog IDs together in its locked medicine query.
            'medicines.*.product_id' => ['bail', 'nullable', 'integer', 'min:1'],
            'medicines.*.medicine_name' => ['nullable', 'required_without:medicines.*.product_id', 'string', 'max:255'],
            'medicines.*.dosage_type' => ['nullable', Rule::in(array_keys(PrescriptionMedicine::dosageTypes()))],
            'medicines.*.administration_route' => ['nullable', Rule::in(PrescriptionMedicine::ADMINISTRATION_ROUTES)],
            'medicines.*.directions_bn' => ['nullable', 'string', 'max:255'],
            'medicines.*.dose' => ['nullable', 'string', 'max:100'],
            'medicines.*.frequency' => ['nullable', 'string', 'max:100'],
            'medicines.*.duration' => ['nullable', 'string', 'max:100'],
            'medicines.*.instructions' => ['nullable', 'string', 'max:255'],
        ];
    }
}
