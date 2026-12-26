<?php

namespace Modules\Prescription\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Core\Http\Controllers\BaseController;
use Modules\Core\Http\Requests\ListRequest;
use Modules\Core\Models\Account;
use Modules\Core\Models\Setting;
use Modules\Hospital\Models\Doctor;
use Modules\Hospital\Models\Patient;
use Modules\Prescription\Http\Requests\GlassPrescriptionRequest;
use Modules\Prescription\Models\GlassPrescription;
use Modules\Prescription\Models\Prescription;

class GlassPrescriptionController extends BaseController
{
    protected string $model = GlassPrescription::class;

    protected string $title = 'Glass Prescription';

    protected string $views = 'prescription::glass-prescriptions';

    protected string $parameter = 'glass_prescription';

    public function index(ListRequest $request): View
    {
        $actor = $request->user('web');
        $glassPrescriptions = new GlassPrescription;
        $records = $glassPrescriptions->listQuery();

        if ($actor instanceof Doctor) {
            $records->where('doctor_id', $actor->getKey());
        }

        $data = [
            'records' => $glassPrescriptions->paginateRecords($request->validated(), $records),
            'filterOptions' => $glassPrescriptions->queryContract()['filterable'],
        ];

        return $this->listData($request, $data);
    }

    public function store(GlassPrescriptionRequest $request): RedirectResponse
    {
        return $this->saveData($request);
    }

      protected function redirectAfterWrite(?Model $record = null): RedirectResponse
    {
        if ($record !== null && ! request()->isMethod('DELETE') && Gate::allows('view', $record)) {
            return redirect()->route($this->routePrefix().'.show', [
                $this->parameter => $record,
            ] + $this->routeParameters($record));
        }

        return parent::redirectAfterWrite($record);
    }

    public function show(Request $request, GlassPrescription $glassPrescription): View
    {
        $actor = $request->user('web');

        Gate::forUser($actor)
            ->authorize('view', $glassPrescription);

        $glassPrescription->load([
            'patient:id,patient_id,name,mobile_no,age,gender',
            'doctor:id,name,bn_name,designation,specialist,bn_specialist,'
                .'education_degree,bn_education_degree,current_employment,bn_current_employment,'
                .'bmdc_reg,bn_bmdc_reg,pad_footer_text',
        ]);
        $settings = Setting::values('prescription', $glassPrescription->getConnectionName());
        $routePrefix = $this->routePrefix();

        $customPaperSize = [
            'width' => $settings['glass_custom_width'],
            'height' => $settings['glass_custom_height'],
        ];
        $printMargins = [
            'top' => $settings['glass_margin_top'],
            'right' => $settings['glass_margin_right'],
            'bottom' => $settings['glass_margin_bottom'],
            'left' => $settings['glass_margin_left'],
        ];

        $data = [
            'record'        => $glassPrescription,
            'prescription'  => $glassPrescription,
            'patient' => $glassPrescription->patient,
            'patientAge' => $glassPrescription->patient?->age ?? '--',
            'doctor' => $glassPrescription->doctor,
            'entryDate' => $glassPrescription->prescription_date->format('d-m-Y'),
            'referenceNumber' => $glassPrescription->rx_number ?? '#'.$glassPrescription->id,
            'documentTitle' => 'Glass Prescription',
            'backUrl' => route($routePrefix.'.index'),
            'canEdit' => Gate::forUser($actor)->allows('update', $glassPrescription),
            'editUrl' => route($routePrefix.'.edit', $glassPrescription),
            'paperSize' => $settings['glass_paper'],
            'customPaperSize' => $customPaperSize,
            'showHeader' => $settings['glass_header_enabled'],
            'printMargins' => $printMargins,
            'settings' => $settings,
            'lensOptions' => GlassPrescription::lensOptions(),
        ];

        return view('prescription::glass-prescriptions.show', $data);
    }

    protected function formData(Account $actor, Model $record): array
    {
        $request = request();
        $branchId = max(0, (int) $request->attributes->get('branch_id', 0));
        if (! $record->exists && $request->query->has('from_prescription')) {
            $values = $request->validate(['from_prescription' => ['required', 'integer', 'min:1']]);
            $source = Prescription::where('branch_id', $branchId)
                ->findOrFail($values['from_prescription'], ['id', 'branch_id', 'patient_id', 'doctor_id', 'prescription_date']);
            Gate::forUser($actor)->authorize('view', $source);

            $record->patient_id = $source->patient_id;
            $record->doctor_id = $source->doctor_id;
            $record->prescription_date = $source->prescription_date;
        }

        $patientQuery = Patient::where('branch_id', $branchId);
        $doctorQuery = Doctor::where('branch_id', $branchId);
        $doctorLocked = $actor instanceof Doctor;
        $doctorId = $doctorLocked ? $actor->getKey() : getValue('doctor_id', $record);

        $selectedPatient = $this->selectedOption(
            $patientQuery,
            getValue('patient_id', $record),
            ['id', 'patient_id', 'name', 'mobile_no', 'age', 'gender', 'address'],
        );
        $selectedDoctor = $this->selectedOption($doctorQuery, $doctorId, ['id', 'doctor_id', 'name']);
        $permissions = request()->attributes->get('navigation_permissions', []);

        return [
            'record' => $record,
            'selectedPatient' => $selectedPatient,
            'selectedDoctor' => $selectedDoctor,
            'doctorLocked' => $doctorLocked,
            'canCreatePatient' => isset($permissions['glass-prescriptions.create']),
            'patientModalUrl' => route('prescription.glass-patients.modal'),
            'patientStoreUrl' => route('prescription.glass-patients.store'),
            'entryDate' => getValue('prescription_date', null, $record->prescription_date?->toDateString() ?? now()->toDateString()),
            'settings' => Setting::values('prescription', $record->getConnectionName()),
            'lensOptions' => GlassPrescription::lensOptions(),
        ];
    }
}
